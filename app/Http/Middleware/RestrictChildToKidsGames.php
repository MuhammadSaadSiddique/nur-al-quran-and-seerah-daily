<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictChildToKidsGames
{
    /**
     * A child can play games, take quizzes, save their own salah and Quran reading,
     * and add a Kids of Fajr story. Adding or editing a contribution stays closed.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->isChild()) {
            return $next($request);
        }

        $name = (string) $request->route()?->getName();
        if ($this->allowed($name, $user)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Kids cannot add or edit contributions.',
            ], 403);
        }

        return redirect()->route('kids.index');
    }

    private function allowed(string $name, \App\Models\User $user): bool
    {
        if (str_starts_with($name, 'quiz.') || str_starts_with($name, 'reading.') || str_starts_with($name, 'books.')) {
            return true;
        }

        if ($user->kidsBand() === 'teen' && $this->teenReading($name)) {
            return true;
        }

        return in_array($name, [
            'kids.index',
            'kids.play',
            'kids.leaderboard',
            'kids.exit',
            'kids.fajr',
            'kids.fajr.store',
            'kids.fajr.wall',
            'kids.fajr.show',
            'kids.fajr.photo',
            'home',
            'quiz.learning',
            'themes.index',
            'themes.show',
            'questions.index',
            'questions.show',
            'prayer',
            'welcome',
            'lens.landing',
            'lens.index',
            'lens.surah',
            'lens.verse',
            'engagement.today',
            'engagement.dua',
            'engagement.mark',
            'stats',
        ], true);
    }

    private function teenReading(string $name): bool
    {
        if (str_starts_with($name, 'duas.') && ! in_array($name, ['duas.create', 'duas.store'], true)) {
            return true;
        }
        if (str_starts_with($name, 'scholars.')) {
            return true;
        }

        return in_array($name, [
            'seerah',
            'quran.history',
            'insight.answer',
            'researchers.index',
            'leaderboard',
            'circles.index',
            'circles.show',
            'profile',
            'donate',
            'privacy',
            'terms',
            'survey.show',
        ], true);
    }
}
