<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\QuranicLensAnalysis;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Support\GuestReadingGate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ResearchApiController extends Controller
{
    /**
     * Issue an API token to an existing user via email/password.
     */
    public function token(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        if (!$user || empty($user->password) || !Hash::check($request->password, $user->password)) {
            return response()->json(['error' => 'Invalid email or password.'], 401);
        }

        $tokenName = (string) $request->input('token_name', 'api-token');
        $user->tokens()->where('name', $tokenName)->delete();

        $minutes = (int) (config('sanctum.expiration') ?: 60 * 24 * 30);
        $token = $user->createToken($tokenName, ['*'], now()->addMinutes(max(60, $minutes)))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_researcher' => $user->is_researcher,
                'is_admin' => $user->is_admin,
            ]
        ]);
    }

    /**
     * Retrieve research content (approved/pending Quranic Lens Analyses).
     */
    public function index(Request $request)
    {
        $user = Auth::guard('sanctum')->user();
        $isModerator = $user && ($user->is_researcher || $user->is_admin);

        $userFields = $isModerator
            ? 'user:id,name,display_name,email'
            : 'user:id,name,display_name';
        $moderatorFields = $isModerator
            ? 'moderator:id,name,display_name,email'
            : 'moderator:id,name,display_name';

        $query = QuranicLensAnalysis::with([$userFields, 'theme:id,title,slug', $moderatorFields]);

        // Status filter: defaults to approved unless moderator specifies otherwise
        if ($isModerator && $request->has('status')) {
            $status = $request->input('status');
            if (in_array($status, ['approved', 'pending', 'rejected'])) {
                $query->where('status', $status);
            }
        } else {
            $query->where('status', 'approved');
        }

        // Apply filters
        if ($request->has('lens_type')) {
            $query->where('lens_type', $request->input('lens_type'));
        }

        if ($request->has('chapter_number')) {
            $query->where('chapter_number', (int) $request->input('chapter_number'));
        }

        if ($request->has('verse_number')) {
            $query->where('verse_number', (int) $request->input('verse_number'));
        }

        if ($request->has('theme_id')) {
            $query->where('theme_id', (int) $request->input('theme_id'));
        }

        // Sort by newest
        $query->orderBy('created_at', 'desc');

        $perPage = min((int) $request->input('per_page', 15), 100);
        $analyses = $query->paginate($perPage);
        $fullReading = GuestReadingGate::canReadFull($user);

        $analyses->setCollection(
            $analyses->getCollection()->map(function (QuranicLensAnalysis $analysis) use ($fullReading) {
                if ($fullReading) {
                    $analysis->setAttribute('requires_login', false);

                    return $analysis;
                }

                $analysis->content = Str::limit(strip_tags((string) $analysis->content), 220);
                $analysis->reference_link = null;
                $analysis->setAttribute('requires_login', true);

                return $analysis;
            })->values()
        );

        return response()->json($analyses);
    }

    /**
     * Submit a new research analysis.
     */
    public function store(Request $request)
    {
        $validLensTypes = ['tafsir', 'hadith', 'seerat', 'science', 'maths', 'history', 'bible', 'torah', 'psychology'];
        try {
            $dbSlugs = \App\Models\ScienceCategory::pluck('slug')->toArray();
            $validLensTypes = array_merge($validLensTypes, $dbSlugs);
        } catch (\Exception $e) {}

        $validator = Validator::make($request->all(), [
            'chapter_number' => 'required|integer|min:1|max:114',
            'verse_number' => 'required|integer|min:1',
            'lens_type' => 'required|string|in:' . implode(',', array_unique($validLensTypes)),
            'science_category' => 'nullable|string|in:' . implode(',', array_unique($dbSlugs ?? [])),
            'title' => 'required|string|max:255',
            'content' => 'required|string|min:10',
            'reference_link' => 'nullable|url|max:2048',
            'theme_id' => 'nullable|integer|exists:themes,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $isModerator = $user->is_researcher || $user->is_admin;
        $status = $isModerator ? 'approved' : 'pending';

        $lensType = $request->lens_type;
        if ($lensType === 'science' && $request->filled('science_category')) {
            $lensType = $request->science_category;
        }

        $analysis = QuranicLensAnalysis::create([
            'user_id' => $user->id,
            'chapter_number' => $request->chapter_number,
            'verse_number' => $request->verse_number,
            'lens_type' => $lensType,
            'title' => $request->title,
            'content' => $request->content,
            'reference_link' => $request->reference_link,
            'theme_id' => $request->theme_id,
            'status' => $status,
        ]);

        $points = app(\App\Services\ContributionPoints::class)->forLensAnalysis($user, $analysis->id);

        return response()->json([
            'success' => true,
            'message' => ($status === 'approved'
                ? 'Your research analysis has been published successfully.'
                : 'Your research analysis has been submitted and is currently pending review by a researcher.')
                . \App\Services\ContributionPoints::note($points),
            'points_awarded' => $points,
            'total_score' => (int) $user->total_score,
            'contribution_points' => (int) $user->contribution_points,
            'data' => $analysis->load(['user:id,name,display_name', 'theme:id,title,slug'])
        ], 201);
    }
}
