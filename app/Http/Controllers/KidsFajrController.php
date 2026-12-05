<?php

namespace App\Http\Controllers;

use App\Exceptions\CircleException;
use App\Models\CircleMember;
use App\Models\FajrPost;
use App\Models\User;
use App\Services\CircleService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KidsFajrController extends Controller
{
    public function wall(): View
    {
        $approved = FajrPost::query()->where('status', FajrPost::STATUS_APPROVED);

        return view('kids.fajr.wall', [
            'posts' => (clone $approved)->with('child')->orderByDesc('activity_date')->orderByDesc('id')->simplePaginate(12),
            'childrenSharing' => (clone $approved)->distinct()->count('user_id'),
            'storyCount' => (clone $approved)->count(),
        ]);
    }

    public function show(FajrPost $post): View
    {
        abort_unless($this->canView($post), 404);
        $post->loadMissing('child');

        return view('kids.fajr.show', [
            'post' => $post,
        ]);
    }

    public function photo(FajrPost $post): StreamedResponse
    {
        abort_unless($post->photo_path && Storage::disk('local')->exists($post->photo_path), 404);
        abort_unless($this->canView($post), 404);

        $mime = str_ends_with(strtolower((string) $post->photo_path), '.png') ? 'image/png' : 'image/jpeg';

        return Storage::disk('local')->response($post->photo_path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => $post->isApproved() ? 'public, max-age=86400' : 'private, no-store',
        ]);
    }

    public function compose(): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user->isChild()) {
            return redirect()->route('kids.fajr.family');
        }
        if ($user->kidsBand() === 'little') {
            return redirect()->route('kids.index');
        }

        $today = FajrPost::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', FajrPost::activityToday())
            ->first();

        return view('kids.fajr.compose', [
            'today' => $today,
            'streak' => FajrPost::streakFor($user->id),
            'days' => FajrPost::query()->where('user_id', $user->id)->count(),
            'recent' => FajrPost::query()->where('user_id', $user->id)->orderByDesc('activity_date')->limit(7)->get(),
            'activities' => FajrPost::ACTIVITIES,
            'socials' => FajrPost::SOCIALS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()?->isChild() && $request->user()->kidsBand() === 'little') {
            return redirect()->route('kids.index');
        }

        try {
            $this->saveToday($request);
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('kids.fajr')->with('error', 'Today’s story was just saved. Open the page again to change it.');
        }

        return redirect()->route('kids.fajr')->with('success', 'Your post is submitted. A parent approves it before it shows on the website.');
    }

    public function apiWall(): JsonResponse
    {
        $approved = FajrPost::query()->where('status', FajrPost::STATUS_APPROVED);
        $posts = (clone $approved)->with('child')->orderByDesc('activity_date')->orderByDesc('id')->limit(30)->get();

        return response()->json([
            'children_sharing' => (clone $approved)->distinct()->count('user_id'),
            'story_count' => (clone $approved)->count(),
            'posts' => $posts->map(fn (FajrPost $post) => $this->payload($post))->values(),
        ]);
    }

    public function apiMine(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isChild(), 403);
        $today = FajrPost::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', FajrPost::activityToday())
            ->first();

        return response()->json([
            'streak' => FajrPost::streakFor($user->id),
            'days' => FajrPost::query()->where('user_id', $user->id)->count(),
            'today' => $today ? $this->payload($today, true) : null,
            'activities' => FajrPost::ACTIVITIES,
            'socials' => FajrPost::SOCIALS,
        ]);
    }

    public function apiStore(Request $request): JsonResponse
    {
        try {
            $post = $this->saveToday($request);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Today’s post was just saved. Open it again to change it.'], 409);
        }

        return response()->json([
            'message' => 'Your post is submitted. A parent approves it before it shows on the website.',
            'post' => $this->payload($post, true),
        ]);
    }

    public function apiFamily(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && ! $user->isChild(), 403);
        $pending = FajrPost::query()
            ->whereIn('user_id', $this->childIdsFor($user))
            ->where('status', FajrPost::STATUS_PENDING)
            ->with('child')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'pending' => $pending->map(fn (FajrPost $post) => $this->payload($post, true))->values(),
        ]);
    }

    private function saveToday(Request $request): FajrPost
    {
        $user = $request->user();
        abort_unless($user && $user->isChild(), 403);

        $data = $request->validate([
            'activity' => ['required', Rule::in(array_keys(FajrPost::ACTIVITIES))],
            'story' => ['required', 'string', 'min:12', 'max:800'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'social_platform' => ['nullable', Rule::in(array_keys(FajrPost::SOCIALS))],
            'social_url' => ['nullable', 'string', 'max:500'],
            'remove_social' => ['nullable', 'boolean'],
        ]);

        $story = $this->cleanStory($data['story']);
        $socialUrl = null;
        if (! empty($data['social_platform'])) {
            $socialUrl = FajrPost::cleanSocialUrl((string) $data['social_platform'], (string) ($data['social_url'] ?? ''));
            if ($socialUrl === null) {
                throw ValidationException::withMessages([
                    'social_url' => 'Paste an https link to the Facebook, Instagram, TikTok, YouTube, or X post.',
                ]);
            }
        }
        $today = FajrPost::activityToday();
        $post = FajrPost::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', $today)
            ->first() ?? new FajrPost([
                'user_id' => $user->id,
                'activity_date' => $today,
                'share_slug' => $this->uniqueSlug(),
            ]);

        $post->activity = $data['activity'];
        $post->story = $story;
        $post->status = FajrPost::STATUS_PENDING;
        $post->review_note = null;
        $post->reviewed_by = null;
        $post->reviewed_at = null;

        if ($request->hasFile('photo')) {
            $this->replacePhoto($post, $request->file('photo'));
        } elseif ($request->boolean('remove_photo') && $post->photo_path) {
            Storage::disk('local')->delete($post->photo_path);
            $post->photo_path = null;
        }

        if ($socialUrl !== null && ! $request->boolean('remove_social')) {
            $post->social_platform = $data['social_platform'];
            $post->social_url = $socialUrl;
        } else {
            $post->social_platform = null;
            $post->social_url = null;
        }

        $post->save();

        return $post;
    }

    public function family(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user->isChild()) {
            return redirect()->route('kids.fajr');
        }

        $childIds = $this->childIdsFor($user);

        return view('kids.fajr.family', [
            'pending' => FajrPost::query()
                ->whereIn('user_id', $childIds)
                ->where('status', FajrPost::STATUS_PENDING)
                ->with('child')
                ->orderByDesc('id')
                ->get(),
            'recent' => FajrPost::query()
                ->whereIn('user_id', $childIds)
                ->where('status', '!=', FajrPost::STATUS_PENDING)
                ->with('child')
                ->orderByDesc('activity_date')
                ->limit(8)
                ->get(),
        ]);
    }

    public function adminIndex(): View
    {
        return view('admin.fajr.index', [
            'pending' => FajrPost::query()->where('status', FajrPost::STATUS_PENDING)->with('child')->latest()->get(),
            'recent' => FajrPost::query()->where('status', FajrPost::STATUS_APPROVED)->with('child')->latest('reviewed_at')->limit(12)->get(),
        ]);
    }

    public function review(Request $request, FajrPost $post): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in([FajrPost::STATUS_APPROVED, FajrPost::STATUS_REJECTED])],
            'review_note' => ['nullable', 'string', 'max:240', 'required_if:decision,'.FajrPost::STATUS_REJECTED],
        ]);

        $reviewer = $request->user();
        abort_unless($reviewer && $this->canReview($reviewer, $post), 403);

        $post->forceFill([
            'status' => $data['decision'],
            'review_note' => isset($data['review_note']) ? trim($data['review_note']) : null,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ])->save();

        $message = $post->isApproved()
            ? 'The story is on the Kids of Fajr wall and can be shared.'
            : 'The story was sent back. The child can write it again today.';

        if ($request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'post' => $this->payload($post->fresh(), true),
            ]);
        }

        $home = $request->routeIs('admin.fajr.review') ? 'admin.fajr.index' : 'kids.fajr.family';

        return redirect()->route($home)->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FajrPost $post, bool $includePrivate = false): array
    {
        $post->loadMissing('child');
        $data = [
            'id' => $post->id,
            'slug' => $post->share_slug,
            'name' => $post->child?->publicLabel() ?: 'Child',
            'activity' => $post->activityLabel(),
            'activity_key' => $post->activity,
            'story' => $post->story,
            'date' => $post->activity_date->format('j M Y'),
            'photo' => $post->photo_path ? '/kids-of-fajr/'.$post->share_slug.'/photo' : null,
            'social_platform' => $post->social_platform,
            'social_label' => $post->social_url ? $post->socialLabel() : null,
            'social_url' => $post->social_url,
            'share_path' => '/kids-of-fajr/'.$post->share_slug,
        ];
        if ($includePrivate) {
            $data['status'] = $post->status;
            $data['review_note'] = $post->review_note;
        }

        return $data;
    }

    private function cleanStory(string $story): string
    {
        $story = trim(str_replace("\r\n", "\n", $story));
        $story = preg_replace("/[ \t]+/", ' ', $story) ?? $story;
        $story = preg_replace("/\n{3,}/", "\n\n", $story) ?? $story;

        if (preg_match('/\b[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}\b/', $story)
            || preg_match('/\b(?:\+?\d[\d\s\-()]{8,}\d)\b/', $story)
            || preg_match('/https?:\/\/|www\./i', $story)) {
            throw ValidationException::withMessages([
                'story' => 'Tell the story in your own words, without a phone number, email, or web link.',
            ]);
        }

        return $story;
    }

    private function replacePhoto(FajrPost $post, UploadedFile $file): void
    {
        $path = $this->storePhoto($file);
        if ($post->photo_path) {
            Storage::disk('local')->delete($post->photo_path);
        }
        $post->photo_path = $path;
    }

    private function storePhoto(UploadedFile $file): string
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $info = @getimagesizefromstring($bytes);
        $type = is_array($info) ? (int) ($info[2] ?? 0) : 0;
        $width = is_array($info) ? (int) ($info[0] ?? 0) : 0;
        $height = is_array($info) ? (int) ($info[1] ?? 0) : 0;
        if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000) {
            throw ValidationException::withMessages([
                'photo' => 'Use a JPG or PNG picture.',
            ]);
        }

        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $encoded = $this->reencodeWithGd($bytes);
            if (is_string($encoded) && $encoded !== '') {
                return $this->putPhoto($encoded, 'jpg');
            }
        }

        if ($type === IMAGETYPE_JPEG) {
            return $this->putPhoto($this->stripJpegMetadata($bytes), 'jpg');
        }
        if ($type === IMAGETYPE_PNG) {
            return $this->putPhoto($this->stripPngMetadata($bytes), 'png');
        }

        throw ValidationException::withMessages([
            'photo' => 'Use a JPG or PNG picture.',
        ]);
    }

    private function reencodeWithGd(string $bytes): ?string
    {
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $max = 1600;
        $scale = min(1, $max / max($width, 1), $max / max($height, 1));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($image);

        ob_start();
        imagejpeg($canvas, null, 82);
        $encoded = ob_get_clean();
        imagedestroy($canvas);

        return is_string($encoded) && $encoded !== '' ? $encoded : null;
    }

    private function stripJpegMetadata(string $bytes): string
    {
        if (! str_starts_with($bytes, "\xFF\xD8")) {
            throw ValidationException::withMessages(['photo' => 'Use a JPG or PNG picture.']);
        }

        $out = "\xFF\xD8";
        $i = 2;
        $length = strlen($bytes);
        while ($i < $length) {
            if ($bytes[$i] !== "\xFF") {
                break;
            }
            while ($i < $length && $bytes[$i] === "\xFF") {
                $i++;
            }
            if ($i >= $length) {
                break;
            }
            $marker = ord($bytes[$i]);
            $i++;
            if ($marker === 0xD9) {
                $out .= "\xFF\xD9";
                break;
            }
            if ($marker === 0xDA) {
                return $out."\xFF\xDA".substr($bytes, $i);
            }
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                $out .= "\xFF".chr($marker);
                continue;
            }
            if ($i + 1 >= $length) {
                break;
            }
            $segmentLength = (ord($bytes[$i]) << 8) + ord($bytes[$i + 1]);
            if ($segmentLength < 2 || $i + $segmentLength > $length) {
                break;
            }
            $segment = substr($bytes, $i, $segmentLength);
            $i += $segmentLength;
            if ($marker >= 0xE1 && $marker <= 0xEF) {
                continue;
            }
            $out .= "\xFF".chr($marker).$segment;
        }

        return $out;
    }

    private function stripPngMetadata(string $bytes): string
    {
        $signature = "\x89PNG\r\n\x1a\n";
        if (! str_starts_with($bytes, $signature)) {
            throw ValidationException::withMessages(['photo' => 'Use a JPG or PNG picture.']);
        }

        $out = $signature;
        $i = 8;
        $length = strlen($bytes);
        while ($i + 8 <= $length) {
            $chunkLength = unpack('N', substr($bytes, $i, 4))[1];
            $type = substr($bytes, $i + 4, 4);
            $total = 12 + $chunkLength;
            if ($i + $total > $length) {
                break;
            }
            $chunk = substr($bytes, $i, $total);
            $i += $total;
            if (! in_array($type, ['eXIf', 'tEXt', 'iTXt', 'zTXt', 'tIME'], true)) {
                $out .= $chunk;
            }
            if ($type === 'IEND') {
                break;
            }
        }

        return $out;
    }

    private function putPhoto(string $bytes, string $extension): string
    {
        $path = 'fajr-photos/'.Str::uuid().'.'.$extension;
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }

    private function uniqueSlug(): string
    {
        do {
            $slug = 'k'.Str::lower(Str::random(10));
        } while (FajrPost::query()->where('share_slug', $slug)->exists());

        return $slug;
    }

    private function canView(FajrPost $post): bool
    {
        if ($post->isApproved()) {
            return true;
        }

        $viewer = Auth::user();
        if (! $viewer && request()->bearerToken()) {
            $viewer = Auth::guard('sanctum')->user();
        }
        if (! $viewer) {
            return false;
        }
        if ((int) $viewer->id === (int) $post->user_id || $viewer->is_admin) {
            return true;
        }

        return $post->child && $this->manages($viewer, $post->child);
    }

    private function canReview(User $user, FajrPost $post): bool
    {
        if ($user->is_admin) {
            return true;
        }
        if ($user->isChild() || ! $post->child) {
            return false;
        }

        return $this->manages($user, $post->child);
    }

    private function manages(User $adult, User $child): bool
    {
        try {
            app(CircleService::class)->assertManagesChild($adult, $child);

            return true;
        } catch (CircleException) {
            return false;
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function childIdsFor(User $guardian)
    {
        $circleIds = $guardian->circleMemberships()
            ->whereIn('role', [CircleMember::ROLE_OWNER, CircleMember::ROLE_GUARDIAN])
            ->whereHas('circle', function ($query) {
                $query->where('kind', 'family');
            })
            ->pluck('circle_id');

        return CircleMember::query()
            ->whereIn('circle_id', $circleIds)
            ->where('role', CircleMember::ROLE_CHILD)
            ->pluck('user_id');
    }
}
