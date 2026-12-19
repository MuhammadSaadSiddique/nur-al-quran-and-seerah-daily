<?php

namespace App\Http\Controllers;

use App\Models\GeneratedQuestion;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InsightController extends Controller
{
    protected function ensureCuratedSeerahInsights(GeminiService $gemini): void
    {
        if (GeneratedQuestion::where('type', 'SEERAH_INSIGHT')->count() > 0) {
            return;
        }

        foreach ($gemini->getCuratedSeerahInsights() as $item) {
            if (!isset($item['question'])) {
                continue;
            }
            GeneratedQuestion::updateOrCreate(
                ['question_id' => $item['question']['id'] ?? uniqid('q-seerah-')],
                [
                    'type' => 'SEERAH_INSIGHT',
                    'source_info' => 'Seerah Insight',
                    'difficulty' => $item['question']['difficulty'] ?? ($item['difficulty'] ?? 'Medium'),
                    'theme' => $item['question']['theme'] ?? 'Seerah',
                    'text' => $item['question']['text'],
                    'options' => $item['question']['options'],
                    'correct_answer_index' => $item['question']['correctAnswerIndex'],
                    'explanation' => $item['question']['explanation'] ?? null,
                    'reference' => $item['question']['reference'] ?? null,
                    'insight_title' => $item['title'],
                    'insight_content' => $item['content'],
                ]
            );
        }
    }

    protected function ensureCuratedQuranHistoryInsights(GeminiService $gemini): void
    {
        if (GeneratedQuestion::where('type', 'QURAN_HISTORY')->count() > 0) {
            return;
        }

        foreach ($gemini->getCuratedQuranHistoryInsights() as $item) {
            if (!isset($item['question'])) {
                continue;
            }
            GeneratedQuestion::updateOrCreate(
                ['question_id' => $item['question']['id'] ?? uniqid('q-qh-')],
                [
                    'type' => 'QURAN_HISTORY',
                    'source_info' => 'Quranic History',
                    'difficulty' => $item['question']['difficulty'] ?? ($item['difficulty'] ?? 'Medium'),
                    'theme' => $item['question']['theme'] ?? 'Quranic History',
                    'text' => $item['question']['text'],
                    'options' => $item['question']['options'],
                    'correct_answer_index' => $item['question']['correctAnswerIndex'],
                    'explanation' => $item['question']['explanation'] ?? null,
                    'reference' => $item['question']['reference'] ?? null,
                    'insight_title' => $item['title'],
                    'insight_content' => $item['content'],
                ]
            );
        }
    }

    public function seerah(Request $request, GeminiService $gemini)
    {
        $difficulty = $request->get('difficulty', 'Medium');
        if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'], true)) {
            $difficulty = 'Medium';
        }

        $this->ensureCuratedSeerahInsights($gemini);

        // Compute a user+date based page offset so each user sees a different insight per day.
        $user = Auth::user();
        $userId = $user ? $user->id : 0;
        $dateInt = (int) now()->format('Ymd');
        $totalCount = GeneratedQuestion::where('type', 'SEERAH_INSIGHT')
            ->where('difficulty', $difficulty)
            ->count();

        if ($request->has('page')) {
            // Allow explicit page navigation (Newer/Older links)
            $insights = GeneratedQuestion::where('type', 'SEERAH_INSIGHT')
                ->where('difficulty', $difficulty)
                ->orderBy('id')
                ->paginate(1);
        } else {
            // Derive a stable but per-user-per-day starting page from the pool
            $startPage = $totalCount > 0
                ? (abs(crc32($userId . '_' . $dateInt . '_seerah_' . $difficulty)) % $totalCount) + 1
                : 1;

            $insights = GeneratedQuestion::where('type', 'SEERAH_INSIGHT')
                ->where('difficulty', $difficulty)
                ->orderBy('id')
                ->paginate(1, ['*'], 'page', $startPage);
        }

        if (($request->has('generate') && Auth::check()) || $insights->isEmpty()) {
            $newInsight = $gemini->generateSeerahInsight($difficulty);

            if (!$newInsight) {
                return back()->with('error', 'Failed to load Seerah insight. Please try again.');
            }

            if (isset($newInsight['question'])) {
                $record = GeneratedQuestion::updateOrCreate(
                    ['question_id' => $newInsight['question']['id'] ?? uniqid('q-seerah-')],
                    [
                        'type' => 'SEERAH_INSIGHT',
                        'source_info' => 'Seerah Insight',
                        'difficulty' => $newInsight['question']['difficulty'] ?? $difficulty,
                        'theme' => $newInsight['question']['theme'] ?? null,
                        'text' => $newInsight['question']['text'],
                        'options' => $newInsight['question']['options'],
                        'correct_answer_index' => $newInsight['question']['correctAnswerIndex'],
                        'explanation' => $newInsight['question']['explanation'] ?? null,
                        'reference' => $newInsight['question']['reference'] ?? null,
                        'insight_title' => $newInsight['title'],
                        'insight_content' => $newInsight['content'],
                    ]
                );
                $record->touch();
            }

            if ($request->has('generate')) {
                return redirect()->route('seerah', ['difficulty' => $difficulty]);
            }

            $insights = GeneratedQuestion::where('type', 'SEERAH_INSIGHT')
                ->where('difficulty', $difficulty)
                ->orderBy('id')
                ->paginate(1);
        }

        $insightItem = $insights->first();
        $insight = [
            'title' => $insightItem->insight_title ?? 'Seerah Reflection',
            'content' => $insightItem->insight_content ?? 'Reflection context is not available for this older question.',
            'question' => [
                'id' => $insightItem->question_id,
                'text' => $insightItem->text,
                'options' => $insightItem->options,
                // Reveal only after answer via insight.answer / quiz.check-answer.
                'correctAnswerIndex' => -1,
                'explanation' => null,
                'theme' => $insightItem->theme,
                'reference' => $insightItem->reference,
                'difficulty' => $insightItem->difficulty,
            ]
        ];

        $insight = $this->previewInsightForGuest($insight);

        return view('seerah', [
            'insight' => $insight,
            'insights' => $insights,
            'difficulty' => $difficulty,
            'user' => $user,
        ]);
    }

    public function quranHistory(Request $request, GeminiService $gemini)
    {
        $difficulty = $request->get('difficulty', 'Medium');
        if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'], true)) {
            $difficulty = 'Medium';
        }

        $this->ensureCuratedQuranHistoryInsights($gemini);

        // Compute a user+date based page offset so each user sees a different insight per day.
        $user = Auth::user();
        $userId = $user ? $user->id : 0;
        $dateInt = (int) now()->format('Ymd');
        $totalCountQH = GeneratedQuestion::where('type', 'QURAN_HISTORY')
            ->where('difficulty', $difficulty)
            ->count();

        if ($request->has('page')) {
            $insights = GeneratedQuestion::where('type', 'QURAN_HISTORY')
                ->where('difficulty', $difficulty)
                ->orderBy('id')
                ->paginate(1);
        } else {
            $startPageQH = $totalCountQH > 0
                ? (abs(crc32($userId . '_' . $dateInt . '_quranhistory_' . $difficulty)) % $totalCountQH) + 1
                : 1;

            $insights = GeneratedQuestion::where('type', 'QURAN_HISTORY')
                ->where('difficulty', $difficulty)
                ->orderBy('id')
                ->paginate(1, ['*'], 'page', $startPageQH);
        }

        if (($request->has('generate') && Auth::check()) || $insights->isEmpty()) {
            $newInsight = $gemini->generateQuranHistoryInsight($difficulty);

            if (!$newInsight) {
                return back()->with('error', 'Failed to load Quranic history. Please try again.');
            }

            if (isset($newInsight['question'])) {
                $record = GeneratedQuestion::updateOrCreate(
                    ['question_id' => $newInsight['question']['id'] ?? uniqid('q-qh-')],
                    [
                        'type' => 'QURAN_HISTORY',
                        'source_info' => 'Quranic History',
                        'difficulty' => $newInsight['question']['difficulty'] ?? $difficulty,
                        'theme' => $newInsight['question']['theme'] ?? 'Quranic History',
                        'text' => $newInsight['question']['text'],
                        'options' => $newInsight['question']['options'],
                        'correct_answer_index' => $newInsight['question']['correctAnswerIndex'],
                        'explanation' => $newInsight['question']['explanation'] ?? null,
                        'reference' => $newInsight['question']['reference'] ?? null,
                        'insight_title' => $newInsight['title'],
                        'insight_content' => $newInsight['content'],
                    ]
                );
                $record->touch();
            }

            if ($request->has('generate')) {
                return redirect()->route('quran.history', ['difficulty' => $difficulty]);
            }

            $insights = GeneratedQuestion::where('type', 'QURAN_HISTORY')
                ->where('difficulty', $difficulty)
                ->orderBy('id')
                ->paginate(1);
        }

        $insightItem = $insights->first();
        $insight = [
            'title' => $insightItem->insight_title ?? 'Quranic History Reflection',
            'content' => $insightItem->insight_content ?? 'Reflection context is not available for this older question.',
            'question' => [
                'id' => $insightItem->question_id,
                'text' => $insightItem->text,
                'options' => $insightItem->options,
                // Reveal only after answer via insight.answer / quiz.check-answer.
                'correctAnswerIndex' => -1,
                'explanation' => null,
                'theme' => $insightItem->theme,
                'reference' => $insightItem->reference,
                'difficulty' => $insightItem->difficulty,
            ]
        ];

        $insight = $this->previewInsightForGuest($insight);

        $user = Auth::user();
        $isRead = ($user && $insightItem) ? $user->isInsightRead('QURAN_HISTORY', $insightItem->question_id ?? null) : false;

        return view('quran-history', [
            'insight' => $insight,
            'insights' => $insights,
            'difficulty' => $difficulty,
            'user' => $user,
            'isRead' => $isRead,
        ]);
    }

    /**
     * Guests see a short excerpt. The full article and quiz need an account.
     *
     * @param  array<string, mixed>  $insight
     * @return array<string, mixed>
     */
    protected function previewInsightForGuest(array $insight): array
    {
        if (Auth::check()) {
            return $insight;
        }

        $insight['content'] = \Illuminate\Support\Str::limit(strip_tags((string) ($insight['content'] ?? '')), 220);
        $insight['question'] = [
            'id' => null,
            'text' => '',
            'options' => [],
            'correctAnswerIndex' => -1,
            'explanation' => null,
            'theme' => null,
            'reference' => null,
            'difficulty' => $insight['question']['difficulty'] ?? null,
        ];

        return $insight;
    }

    public function submitInsightAnswer(Request $request)
    {
        $request->validate([
            'questionId' => 'required|string',
            'selectedIndex' => 'required|integer|min:0',
            'correct' => 'nullable|boolean', // ignored — kept for older clients
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'error' => 'Login required to record insight progress.'], 401);
        }

        $question = GeneratedQuestion::where('question_id', $request->questionId)->first();
        if (!$question) {
            return response()->json(['success' => false, 'error' => 'Question not found.'], 404);
        }

        $isCorrect = (int) $request->selectedIndex === (int) $question->correct_answer_index;

        $mastery = is_array($user->para_mastery) ? $user->para_mastery : [];
        $answered = $mastery['answered_insights'] ?? [];
        $answerKey = (string) $request->questionId;
        $alreadyAnswered = in_array($answerKey, $answered, true);

        if (!$alreadyAnswered) {
            $answered[] = $answerKey;
            // Cap stored IDs to avoid unbounded JSON growth.
            if (count($answered) > 500) {
                $answered = array_slice($answered, -500);
            }
            $mastery['answered_insights'] = $answered;
            $user->para_mastery = $mastery;

            $user->total_questions += 1;
            if ($isCorrect) {
                $user->total_score += 1;
            }
            $user->save();

            $question->increment('times_answered');
            if ($isCorrect) {
                $question->increment('times_correct');
            }
        }

        return response()->json([
            'success' => true,
            'correct' => $isCorrect,
            'already_answered' => $alreadyAnswered,
            'correctAnswerIndex' => (int) $question->correct_answer_index,
            'explanation' => (string) ($question->explanation ?? ''),
        ]);
    }
}
