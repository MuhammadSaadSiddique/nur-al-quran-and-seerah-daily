<?php

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Admin\QuranicLensApprovalController;
use App\Http\Controllers\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Admin\ThemeController as AdminThemeController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DuaController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\KidsFajrController;
use App\Http\Controllers\KidsGameController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionShowcaseController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuranicLensController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Android App Links verification. A static copy also lives in public/.well-known/.
Route::get('/.well-known/assetlinks.json', function () {
    $path = public_path('.well-known/assetlinks.json');
    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/json',
    ]);
})->name('assetlinks');

// Public routes
Route::get('/', [QuranicLensController::class, 'landing'])->name('lens.landing');

// Sadaqah Jariyah & Support
Route::get('/donate', [DonationController::class, 'index'])->name('donate');
Route::post('/donate/notify', [DonationController::class, 'storeNotification'])->name('donate.notify')->middleware('throttle:10,1');

// Authentic Duas & Meanings
Route::get('/duas', [DuaController::class, 'index'])->name('duas.index');
Route::get('/duas/create', [DuaController::class, 'create'])->name('duas.create');
Route::post('/duas', [DuaController::class, 'store'])->name('duas.store')->middleware('auth');
Route::get('/duas/{dua:slug}', [DuaController::class, 'show'])->middleware('reading.intent')->name('duas.show');
Route::get('/daily-dua', [DuaController::class, 'daily'])->name('daily.dua');
Route::get('/prayer', [\App\Http\Controllers\PrayerController::class, 'index'])->name('prayer');

Route::get('/kids-of-fajr', [KidsFajrController::class, 'wall'])->name('kids.fajr.wall');
Route::middleware('auth')->group(function () {
    Route::get('/kids-of-fajr/family', [KidsFajrController::class, 'family'])->name('kids.fajr.family');
    Route::post('/kids-of-fajr/{post}/review', [KidsFajrController::class, 'review'])->whereNumber('post')->name('kids.fajr.review');
});
Route::get('/kids-of-fajr/{post:share_slug}/photo', [KidsFajrController::class, 'photo'])->name('kids.fajr.photo');
Route::get('/kids-of-fajr/{post:share_slug}', [KidsFajrController::class, 'show'])->name('kids.fajr.show');

Route::get('/kids', [KidsGameController::class, 'index'])->name('kids.index');
Route::middleware('auth')->group(function () {
    Route::get('/kids/fajr', [KidsFajrController::class, 'compose'])->name('kids.fajr');
    Route::post('/kids/fajr', [KidsFajrController::class, 'store'])->name('kids.fajr.store')->middleware('throttle:20,1');
    Route::get('/kids/leaderboard', [KidsGameController::class, 'leaderboard'])->name('kids.leaderboard');
    Route::post('/kids/enter/{child}', [KidsGameController::class, 'enter'])->name('kids.enter');
    Route::post('/kids/exit', [KidsGameController::class, 'exitKids'])->name('kids.exit');
});
Route::get('/kids/{slug}', [KidsGameController::class, 'play'])->name('kids.play')->where('slug', '[a-z0-9\-]+');

// User & App Feedback Submission
Route::post('/app-feedback', [\App\Http\Controllers\AppFeedbackController::class, 'store'])->name('app-feedback.store')->middleware('throttle:10,1');

// "Help shape Eternal Echo" requirements survey (guests and signed-in users)
Route::get('/survey', [\App\Http\Controllers\SurveyController::class, 'show'])->name('survey.show');
Route::post('/survey', [\App\Http\Controllers\SurveyController::class, 'store'])->name('survey.store')->middleware('throttle:10,1');

Route::get('/quiz-learning', function () {
    $testimonials = \App\Models\Testimonial::where('is_active', true)->latest()->get();
    $quranThemes = \App\Models\Theme::where('is_active', true)->where('type', 'PARA')->has('questions', '>=', 5)->orderBy('name')->get();
    $seerahThemes = \App\Models\Theme::where('is_active', true)->where('type', 'SEERAH')->has('questions', '>=', 5)->orderBy('name')->get();

    return view('welcome', compact('testimonials', 'quranThemes', 'seerahThemes'));
})->name('quiz.learning');

Route::get('/quran-research', [QuranicLensController::class, 'index'])->name('welcome');

// Community Quran Research Contributions (Videos, verification, pending items)
Route::get('/quran-research/contributions', [\App\Http\Controllers\QuranResearchContributionController::class, 'index'])->name('research.contributions.index');
Route::get('/quran-research/contributions/create', [\App\Http\Controllers\QuranResearchContributionController::class, 'create'])->name('research.contributions.create')->middleware('auth');
Route::post('/quran-research/contributions', [\App\Http\Controllers\QuranResearchContributionController::class, 'store'])->name('research.contributions.store')->middleware('auth');
Route::post('/quran-research/contributions/{id}/review', [\App\Http\Controllers\QuranResearchContributionController::class, 'review'])->name('research.contributions.review')->middleware(['auth', 'throttle:30,1']);

// Add Dua or Quran Research Category (Users & Admins)
Route::post('/categories', [\App\Http\Controllers\CategoryController::class, 'store'])->name('categories.store')->middleware('auth');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::get('/a/{code}', [AuthController::class, 'affiliate'])->name('affiliate.visit')->where('code', '[A-Za-z0-9]{4,16}');
Route::post('/otp/request', [AuthController::class, 'requestOtp'])->middleware('throttle:5,1');
Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
Route::post('/login/password', [AuthController::class, 'loginWithPassword'])->name('login.password')->middleware('throttle:10,1');

Route::get('/auth/quran/redirect', [AuthController::class, 'redirectToQuran'])->name('quran.redirect')->middleware('adult');
Route::get('/oauth/callback', [AuthController::class, 'handleQuranCallback'])->name('quran.callback');

Route::get('/privacy-policy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('terms');

// Account Deletion & Data Erasure (Google Play & App Store Compliance)
Route::get('/delete-account', [AccountDeletionController::class, 'show'])->name('account.delete');
Route::get('/account-delete', function () {
    return redirect()->route('account.delete');
});
Route::post('/delete-account/request-otp', [AccountDeletionController::class, 'requestOtp'])->name('account.delete.request-otp')->middleware('throttle:5,1');
Route::post('/delete-account/verify-otp', [AccountDeletionController::class, 'verifyAndDeleteOtp'])->name('account.delete.verify-otp')->middleware('throttle:10,1');
Route::post('/delete-account/confirm', [AccountDeletionController::class, 'confirmDelete'])->name('account.delete.confirm')->middleware(['auth', 'adult']);

// Theme Showcase (Public for SEO)
Route::get('/themes', [\App\Http\Controllers\ThemeShowcaseController::class, 'index'])->name('themes.index');
Route::get('/themes/{theme:slug}', [\App\Http\Controllers\ThemeShowcaseController::class, 'show'])->middleware('reading.intent')->name('themes.show');

Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
Route::get('/competitions', [\App\Http\Controllers\CompetitionController::class, 'index'])->name('competitions.index');
Route::get('/competitions/{slug}', [\App\Http\Controllers\CompetitionController::class, 'show'])->name('competitions.show')->where('slug', '[a-z0-9\-]+');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/llms.txt', function () {
    $lines = [
        '# The Eternal Echo',
        '',
        '> Free Islamic learning for the Quran, Seerah, duas, salah, and kids games.',
        '',
        '## Kids games',
        '- [Islamic games for kids]('.route('kids.index').'): Free games for kids. Arabic letters, qaida, wudu, salah, duas, and short Quran quizzes.',
        '- [Balloon Pop]('.route('kids.play', 'balloon-pop').'): A kids game. Pop the balloon that shows the Arabic letter.',
        '',
        '## Also on this site',
        '- [Quran]('.route('welcome').')',
        '- [Seerah]('.route('seerah').')',
        '- [Duas]('.route('duas.index').')',
        '- [Prayer times]('.route('prayer').')',
        '- [Kids of Fajr]('.route('kids.fajr.wall').')',
    ];

    return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('llms');

// Scholars Directory. Onboarding is registered before the slug route.
Route::get('/scholars', [\App\Http\Controllers\ScholarsController::class, 'index'])->name('scholars.index');
Route::get('/scholars/onboarding', [\App\Http\Controllers\ScholarsController::class, 'onboarding'])->name('scholars.onboarding')->middleware(['auth', 'adult']);
Route::post('/scholars/onboarding', [\App\Http\Controllers\ScholarsController::class, 'storeOnboarding'])->name('scholars.onboarding.store')->middleware(['auth', 'adult']);
Route::get('/scholars/{scholar:slug}', [\App\Http\Controllers\ScholarsController::class, 'show'])->name('scholars.show');

// Researchers Directory
Route::get('/researchers', [\App\Http\Controllers\ResearchersController::class, 'index'])->name('researchers.index');
Route::get('/researchers/onboarding', [\App\Http\Controllers\ResearchersController::class, 'onboarding'])->name('researchers.onboarding')->middleware(['auth', 'adult']);
Route::post('/researchers/onboarding', [\App\Http\Controllers\ResearchersController::class, 'storeOnboarding'])->name('researchers.onboarding.store')->middleware(['auth', 'adult']);
Route::post('/researchers/join', [\App\Http\Controllers\ResearchersController::class, 'join'])->name('researchers.join')->middleware(['auth', 'adult']);
Route::post('/researchers/{user}/update-expert', [\App\Http\Controllers\ResearchersController::class, 'updateExpert'])->name('researchers.update-expert')->middleware(['auth', 'adult']);

// Quranic Lens public routes
Route::prefix('lens')->name('lens.')->group(function () {
    Route::get('/', function (\Illuminate\Http\Request $request) {
        return redirect()->route('welcome', $request->query());
    })->name('index');
    Route::get('/{chapter}', [QuranicLensController::class, 'surah'])->name('surah');
    Route::get('/{chapter}/{verse}', [QuranicLensController::class, 'verse'])->middleware('reading.intent')->name('verse');
});

// Insights (Publicly accessible; tracks progress when authenticated)
Route::get('/seerah', [InsightController::class, 'seerah'])->middleware('reading.intent')->name('seerah');
Route::get('/quran-history', [InsightController::class, 'quranHistory'])->middleware('reading.intent')->name('quran.history');
// Route::get('/daily-dua', [InsightController::class, 'dailyDua'])->name('daily.dua');
Route::post('/insight/answer', [InsightController::class, 'submitInsightAnswer'])->name('insight.answer')->middleware(['auth', 'throttle:60,1']);

Route::post('/circles/child-login', [\App\Http\Controllers\CircleController::class, 'childLogin'])->name('circles.child-login')->middleware('throttle:10,1');

Route::get('/books', [\App\Http\Controllers\BookController::class, 'index'])->name('books.index');
Route::get('/books/{book}', [\App\Http\Controllers\BookController::class, 'show'])->middleware('reading.intent')->name('books.show');

Route::get('/lectures', [\App\Http\Controllers\LectureController::class, 'index'])->name('lectures.index');
Route::get('/lectures/speakers/{speaker}', [\App\Http\Controllers\LectureController::class, 'speaker'])->name('lectures.speaker');
Route::get('/lectures/{slug}', [\App\Http\Controllers\LectureController::class, 'show'])->name('lectures.show');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('home');

    // Quizzes
    Route::post('/quiz/para', [QuizController::class, 'startParaQuiz'])->name('quiz.para');
    Route::post('/quiz/seerah', [QuizController::class, 'startSeerahQuiz'])->name('quiz.seerah');
    Route::post('/quiz/theme', [QuizController::class, 'startThemeQuiz'])->name('quiz.theme');
    Route::post('/quiz/grand', [QuizController::class, 'startGrandQuiz'])->name('quiz.grand');
    Route::post('/quiz/finish', [QuizController::class, 'finishQuiz'])->name('quiz.finish')->middleware('throttle:30,1');
    Route::post('/quiz/check-answer', [QuizController::class, 'checkAnswer'])->name('quiz.check-answer')->middleware('throttle:120,1');
    Route::get('/quiz/history', [QuizController::class, 'history'])->name('quiz.history');

    // Reading & Progress Tracking (Mark as Read)
    Route::post('/reading/toggle-surah', [ReadingController::class, 'toggleSurah'])->name('reading.toggle-surah');
    Route::post('/reading/toggle-para', [ReadingController::class, 'togglePara'])->name('reading.toggle-para');
    Route::post('/reading/mark-insight', [ReadingController::class, 'markInsight'])->name('reading.mark-insight');

    // Profile & Stats
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update')->middleware('adult');
    Route::get('/stats', [ProfileController::class, 'stats'])->name('stats');
    Route::get('/bookmarks', [ProfileController::class, 'bookmarks'])->name('bookmarks');
    Route::post('/bookmark/toggle', [ProfileController::class, 'toggleBookmark'])->name('bookmark.toggle');
    Route::post('/testimonials/submit', [ProfileController::class, 'submitTestimonial'])->name('testimonials.submit')->middleware('adult');
    Route::post('/streak/check-in', [\App\Http\Controllers\StreakController::class, 'checkIn'])->name('streak.check-in');
    Route::get('/streak/status', [\App\Http\Controllers\StreakController::class, 'status'])->name('streak.status');

    Route::post('/books', [\App\Http\Controllers\BookController::class, 'store'])->middleware('throttle:10,1')->name('books.store');
    Route::get('/books/{book}/read', [\App\Http\Controllers\BookController::class, 'read'])->name('books.read');
    Route::get('/books/{book}/file', [\App\Http\Controllers\BookController::class, 'file'])->name('books.file');
    Route::post('/books/{book}/join', [\App\Http\Controllers\BookController::class, 'join'])->name('books.join');
    Route::post('/books/{book}/goal', [\App\Http\Controllers\BookController::class, 'goal'])->name('books.goal');
    Route::post('/books/{book}/already-read', [\App\Http\Controllers\BookController::class, 'alreadyRead'])->name('books.already-read');
    Route::post('/books/{book}/leave', [\App\Http\Controllers\BookController::class, 'leave'])->name('books.leave');
    Route::post('/books/{book}/progress', [\App\Http\Controllers\BookController::class, 'progress'])->name('books.progress');
    Route::post('/books/{book}/bookmarks', [\App\Http\Controllers\BookController::class, 'bookmark'])->name('books.bookmark');
    Route::post('/books/{book}/review', [\App\Http\Controllers\BookController::class, 'review'])->name('books.review');
    Route::post('/books/{book}/notes', [\App\Http\Controllers\BookController::class, 'storeNote'])->middleware('throttle:20,1')->name('books.notes.store');
    Route::post('/books/{book}/notes/{note}/report', [\App\Http\Controllers\BookController::class, 'reportNote'])->middleware('throttle:20,1')->name('books.notes.report');
    Route::post('/books/{book}/report-url', [\App\Http\Controllers\BookController::class, 'reportUrl'])->middleware('throttle:10,1')->name('books.report-url');

    Route::get('/circles', [\App\Http\Controllers\CircleController::class, 'index'])->name('circles.index');
    Route::post('/circles', [\App\Http\Controllers\CircleController::class, 'store'])->name('circles.store')->middleware('adult');
    Route::post('/circles/join', [\App\Http\Controllers\CircleController::class, 'join'])->name('circles.join')->middleware('adult');
    Route::post('/circles/stop', [\App\Http\Controllers\CircleController::class, 'stop'])->name('circles.stop');
    Route::post('/circles/children/{child}/play', [\App\Http\Controllers\CircleController::class, 'play'])->name('circles.play')->middleware('adult');
    Route::post('/circles/children/{child}/pin', [\App\Http\Controllers\CircleController::class, 'resetPin'])->name('circles.pin')->middleware('adult');
    Route::post('/circles/children/{child}/age', [\App\Http\Controllers\CircleController::class, 'setAge'])->name('circles.age')->middleware('adult');
    Route::get('/circles/{circle}', [\App\Http\Controllers\CircleController::class, 'show'])->name('circles.show');
    Route::delete('/circles/{circle}', [\App\Http\Controllers\CircleController::class, 'destroy'])->name('circles.destroy')->middleware('adult');
    Route::post('/circles/{circle}/leave', [\App\Http\Controllers\CircleController::class, 'leave'])->name('circles.leave');
    Route::post('/circles/{circle}/regenerate', [\App\Http\Controllers\CircleController::class, 'regenerate'])->name('circles.regenerate')->middleware('adult');
    Route::post('/circles/{circle}/children', [\App\Http\Controllers\CircleController::class, 'addChild'])->name('circles.children.store')->middleware('adult');
    Route::post('/circles/{circle}/members/{member}/remove', [\App\Http\Controllers\CircleController::class, 'removeMember'])->name('circles.members.remove')->middleware('adult');

    // Daily engagement checklist
    Route::get('/engagement/today', [EngagementController::class, 'today'])->name('engagement.today');
    Route::post('/engagement/dua', [EngagementController::class, 'markDua'])->name('engagement.dua');
    Route::post('/engagement/mark', [EngagementController::class, 'mark'])->name('engagement.mark')->middleware('throttle:30,1');

    // Question Bank
    Route::get('/questions', [QuestionShowcaseController::class, 'index'])->name('questions.index');
    Route::get('/questions/{question}', [QuestionShowcaseController::class, 'show'])->name('questions.show');

    // Admin Routes
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', function () {
            return redirect()->route('admin.questions.index');
        })->name('dashboard');

        Route::get('/questions', [AdminQuestionController::class, 'index'])->name('questions.index');
        Route::get('/questions/create', [AdminQuestionController::class, 'create'])->name('questions.create');
        Route::post('/questions', [AdminQuestionController::class, 'store'])->name('questions.store');
        Route::get('/questions/{question}/edit', [AdminQuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/questions/{question}', [AdminQuestionController::class, 'update'])->name('questions.update');
        Route::delete('/questions/{question}', [AdminQuestionController::class, 'destroy'])->name('questions.destroy');

        Route::get('/fajr', [KidsFajrController::class, 'adminIndex'])->name('fajr.index');
        Route::post('/fajr/{post}/review', [KidsFajrController::class, 'review'])->name('fajr.review');

        Route::get('/books', [\App\Http\Controllers\Admin\BookAdminController::class, 'index'])->name('books.index');
        Route::get('/books/create', [\App\Http\Controllers\Admin\BookAdminController::class, 'create'])->name('books.create');
        Route::post('/books', [\App\Http\Controllers\Admin\BookAdminController::class, 'store'])->name('books.store');
        Route::get('/books/{book}/edit', [\App\Http\Controllers\Admin\BookAdminController::class, 'edit'])->name('books.edit');
        Route::put('/books/{book}', [\App\Http\Controllers\Admin\BookAdminController::class, 'update'])->name('books.update');
        Route::post('/book-reports/{report}/accept', [\App\Http\Controllers\Admin\BookAdminController::class, 'acceptReport'])->name('books.reports.accept');
        Route::post('/book-reports/{report}/dismiss', [\App\Http\Controllers\Admin\BookAdminController::class, 'dismissReport'])->name('books.reports.dismiss');
        Route::post('/book-notes/{note}/hide', [\App\Http\Controllers\Admin\BookAdminController::class, 'hideNote'])->name('books.notes.hide');

        Route::get('/lectures', [\App\Http\Controllers\Admin\LectureAdminController::class, 'index'])->name('lectures.index');
        Route::get('/lectures/create', [\App\Http\Controllers\Admin\LectureAdminController::class, 'create'])->name('lectures.create');
        Route::post('/lectures', [\App\Http\Controllers\Admin\LectureAdminController::class, 'store'])->name('lectures.store');
        Route::get('/lectures/{lecture}/edit', [\App\Http\Controllers\Admin\LectureAdminController::class, 'edit'])->name('lectures.edit');
        Route::put('/lectures/{lecture}', [\App\Http\Controllers\Admin\LectureAdminController::class, 'update'])->name('lectures.update');

        Route::get('/circle-limits', [\App\Http\Controllers\Admin\CircleLimitController::class, 'edit'])->name('circle-limits.edit');
        Route::put('/circle-limits', [\App\Http\Controllers\Admin\CircleLimitController::class, 'update'])->name('circle-limits.update');

        Route::get('/competitions', [\App\Http\Controllers\Admin\CompetitionAdminController::class, 'index'])->name('competitions.index');
        Route::get('/competitions/{competition}', [\App\Http\Controllers\Admin\CompetitionAdminController::class, 'edit'])->name('competitions.edit');
        Route::put('/competitions/{competition}', [\App\Http\Controllers\Admin\CompetitionAdminController::class, 'update'])->name('competitions.update');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/toggle-admin', [AdminUserController::class, 'toggleAdmin'])->name('users.toggle-admin');
        Route::patch('/users/{user}/toggle-researcher', [AdminUserController::class, 'toggleResearcher'])->name('users.toggle-researcher');

        Route::get('/feedback', [AdminQuestionController::class, 'feedbackIndex'])->name('feedback.index');
        Route::patch('/feedback/{feedback}/status', [AdminQuestionController::class, 'feedbackUpdateStatus'])->name('feedback.update-status');
        Route::get('/survey', [\App\Http\Controllers\SurveyController::class, 'adminIndex'])->name('survey.index');
        Route::get('/survey/export', [\App\Http\Controllers\SurveyController::class, 'export'])->name('survey.export');
        Route::get('/researchers', [\App\Http\Controllers\Admin\ResearcherController::class, 'index'])->name('researchers.index');
        Route::get('/scholars', [\App\Http\Controllers\Admin\ScholarController::class, 'index'])->name('scholars.index');
        Route::get('/scholars/{scholar}/edit', [\App\Http\Controllers\Admin\ScholarController::class, 'edit'])->name('scholars.edit');
        Route::put('/scholars/{scholar}', [\App\Http\Controllers\Admin\ScholarController::class, 'update'])->name('scholars.update');
        Route::patch('/scholars/{scholar}/publish', [\App\Http\Controllers\Admin\ScholarController::class, 'publish'])->name('scholars.publish');
        Route::delete('/scholars/{scholar}', [\App\Http\Controllers\Admin\ScholarController::class, 'destroy'])->name('scholars.destroy');
        Route::get('/app-feedback', [\App\Http\Controllers\AppFeedbackController::class, 'adminIndex'])->name('app-feedback.index');
        Route::patch('/app-feedback/{appFeedback}/status', [\App\Http\Controllers\AppFeedbackController::class, 'updateStatus'])->name('app-feedback.update-status');

        Route::get('/duplicates', [AdminQuestionController::class, 'duplicates'])->name('duplicates');
        Route::post('/duplicates/bulk-delete', [AdminQuestionController::class, 'bulkDelete'])->name('duplicates.bulk-delete');

        Route::post('/themes/merge', [AdminThemeController::class, 'merge'])->name('themes.merge');
        Route::resource('themes', AdminThemeController::class)->except(['create', 'edit', 'show']);
        Route::resource('testimonials', AdminTestimonialController::class)->except(['create', 'edit', 'show']);

        Route::get('/announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AdminAnnouncementController::class, 'send'])->name('announcements.send');

        Route::get('/duas', [\App\Http\Controllers\Admin\DuaController::class, 'index'])->name('duas.index');
        Route::get('/duas/create', [\App\Http\Controllers\Admin\DuaController::class, 'create'])->name('duas.create');
        Route::post('/duas', [\App\Http\Controllers\Admin\DuaController::class, 'store'])->name('duas.store');
        Route::get('/duas/{id}/edit', [\App\Http\Controllers\Admin\DuaController::class, 'edit'])->name('duas.edit');
        Route::put('/duas/{id}', [\App\Http\Controllers\Admin\DuaController::class, 'update'])->name('duas.update');
        Route::post('/duas/{id}/approve', [\App\Http\Controllers\Admin\DuaController::class, 'approve'])->name('duas.approve');
        Route::post('/duas/{id}/reject', [\App\Http\Controllers\Admin\DuaController::class, 'reject'])->name('duas.reject');
        Route::delete('/duas/{id}', [\App\Http\Controllers\Admin\DuaController::class, 'destroy'])->name('duas.destroy');

        // Videos & Quran Research Contributions Management
        Route::get('/videos', [\App\Http\Controllers\Admin\VideoController::class, 'index'])->name('videos.index');
        Route::get('/videos/create', [\App\Http\Controllers\Admin\VideoController::class, 'create'])->name('videos.create');
        Route::post('/videos', [\App\Http\Controllers\Admin\VideoController::class, 'store'])->name('videos.store');
        Route::get('/videos/{id}/edit', [\App\Http\Controllers\Admin\VideoController::class, 'edit'])->name('videos.edit');
        Route::put('/videos/{id}', [\App\Http\Controllers\Admin\VideoController::class, 'update'])->name('videos.update');
        Route::post('/videos/{id}/approve', [\App\Http\Controllers\Admin\VideoController::class, 'approve'])->name('videos.approve');
        Route::post('/videos/{id}/reject', [\App\Http\Controllers\Admin\VideoController::class, 'reject'])->name('videos.reject');
        Route::delete('/videos/{id}', [\App\Http\Controllers\Admin\VideoController::class, 'destroy'])->name('videos.destroy');

        // Manage Dua & Quran Research Categories
        Route::get('/categories', [\App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [\App\Http\Controllers\Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::post('/categories/merge', [\App\Http\Controllers\Admin\CategoryController::class, 'merge'])->name('categories.merge');
        Route::put('/categories/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::match(['post', 'patch'], '/categories/{category}/toggle-active', [\App\Http\Controllers\Admin\CategoryController::class, 'toggleActive'])->name('categories.toggle-active');
        Route::delete('/categories/{category}', [\App\Http\Controllers\Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

        // Donations & Sadaqah Jariyah Management
        Route::get('/donations', [DonationController::class, 'adminIndex'])->name('donations.index');
        Route::patch('/donations/{donation}/status', [DonationController::class, 'updateStatus'])->name('donations.update-status');

        // Community mosque directory moderation (Salah times)
        Route::get('/mosques', [\App\Http\Controllers\Admin\MosqueController::class, 'index'])->name('mosques.index');
        Route::post('/mosques/bulk', [\App\Http\Controllers\Admin\MosqueController::class, 'bulk'])->name('mosques.bulk');
        Route::post('/mosques/import-osm', [\App\Http\Controllers\Admin\MosqueController::class, 'importOsm'])->name('mosques.import-osm')->middleware('throttle:10,1');
        Route::get('/mosques/{mosque}/edit', [\App\Http\Controllers\Admin\MosqueController::class, 'edit'])->name('mosques.edit');
        Route::put('/mosques/{mosque}', [\App\Http\Controllers\Admin\MosqueController::class, 'update'])->name('mosques.update');
        Route::patch('/mosques/{mosque}/moderate', [\App\Http\Controllers\Admin\MosqueController::class, 'moderate'])->name('mosques.moderate');
        Route::delete('/mosques/{mosque}', [\App\Http\Controllers\Admin\MosqueController::class, 'destroy'])->name('mosques.destroy');

        // Website visitor analytics (locations, referring sites, landing pages)
        Route::get('/visitors', [\App\Http\Controllers\Admin\VisitorController::class, 'index'])->name('visitors.index');
    });

    // Quranic Lens approvals (accessible by Researchers and Admins)
    Route::middleware(['researcher', 'researcher.pledge'])->prefix('admin/lens')->name('admin.lens.')->group(function () {
        Route::get('/approvals', [QuranicLensApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/approvals/{type}/{id}/approve', [QuranicLensApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{type}/{id}/reject', [QuranicLensApprovalController::class, 'reject'])->name('approvals.reject');
        Route::post('/approvals/connection/{table}/{id}/approve', [QuranicLensApprovalController::class, 'approveConnection'])->name('approvals.connection.approve');
        Route::post('/approvals/connection/{table}/{id}/reject', [QuranicLensApprovalController::class, 'rejectConnection'])->name('approvals.connection.reject');
        Route::post('/approvals/create-link', [QuranicLensApprovalController::class, 'createConnectionLink'])->name('approvals.create-link');
        Route::delete('/approvals/analysis/{id}', [QuranicLensApprovalController::class, 'destroyAnalysis'])->name('approvals.analysis.destroy');
        Route::post('/approvals/science-category', [QuranicLensApprovalController::class, 'storeScienceCategory'])->name('approvals.science-category.store');
        Route::put('/approvals/science-category/{id}', [QuranicLensApprovalController::class, 'updateScienceCategory'])->name('approvals.science-category.update');
        Route::delete('/approvals/science-category/{id}', [QuranicLensApprovalController::class, 'destroyScienceCategory'])->name('approvals.science-category.destroy');
    });

    // Quiz Feedback
    Route::post('/quiz/feedback', [QuizController::class, 'submitFeedback'])->name('quiz.feedback');

    // Quranic Lens authenticated routes
    Route::prefix('lens')->name('lens.')->group(function () {
        Route::post('/analysis', [QuranicLensController::class, 'storeAnalysis'])->name('analysis.store');
        Route::post('/analysis/ai', [QuranicLensController::class, 'generateAiAnalysis'])->name('analysis.ai')->middleware('throttle:10,1');
        Route::post('/tag/word', [QuranicLensController::class, 'storeWordTag'])->name('tag.word.store');
        Route::post('/tag/verse', [QuranicLensController::class, 'storeVerseTag'])->name('tag.verse.store');
    });

    // Logout
    Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
});
