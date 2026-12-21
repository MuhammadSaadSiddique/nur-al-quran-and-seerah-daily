package com.asloobulhayat.eternalecho

import android.content.Context
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.safeDrawingPadding
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.navigation3.runtime.entryProvider
import androidx.navigation3.runtime.rememberNavBackStack
import androidx.navigation3.ui.NavDisplay
import com.asloobulhayat.eternalecho.ui.main.MainScreen
import com.asloobulhayat.eternalecho.ui.surah.SurahScreen
import com.asloobulhayat.eternalecho.ui.quiz.*
import com.asloobulhayat.eternalecho.ui.auth.*
import com.asloobulhayat.eternalecho.ui.onboarding.OnboardingScreen
import com.asloobulhayat.eternalecho.ui.duas.DuasScreen
import com.asloobulhayat.eternalecho.ui.duas.DuaDetailScreen
import com.asloobulhayat.eternalecho.ui.insights.InsightQuizScreen
import com.asloobulhayat.eternalecho.data.SurahNavKey
import com.asloobulhayat.eternalecho.security.SecurePreferences
import com.asloobulhayat.eternalecho.ui.kids.KidsExitDialog
import com.asloobulhayat.eternalecho.ui.kids.KidsFajrScreen
import com.asloobulhayat.eternalecho.ui.kids.KidsLeaderboardScreen
import com.asloobulhayat.eternalecho.ui.kids.KidsLock
import com.asloobulhayat.eternalecho.ui.kids.KidsPlayScreen
import com.asloobulhayat.eternalecho.ui.kids.KidsShelfScreen
import com.asloobulhayat.eternalecho.ui.books.BookPdfReaderScreen
import com.asloobulhayat.eternalecho.ui.books.BooksScreen
import com.asloobulhayat.eternalecho.ui.lectures.LecturesScreen
import com.asloobulhayat.eternalecho.ui.main.CirclesScreen
import com.asloobulhayat.eternalecho.ui.profile.ProfileScreen
import com.asloobulhayat.eternalecho.ui.search.WordSearchScreen
import com.asloobulhayat.eternalecho.ui.update.AppUpdateHost

import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import com.asloobulhayat.eternalecho.analytics.ScreenAnalytics
import com.asloobulhayat.eternalecho.util.DeepLinkDestination

@Composable
fun MainNavigation(
    deepLinkDestination: DeepLinkDestination? = null,
    onDeepLinkHandled: () -> Unit = {},
    announcementsRequest: Int = 0
) {
  val context = LocalContext.current
  val prefs = remember { SecurePreferences.getInstance(context) }
  val hasCompletedOnboarding = remember { prefs.getBoolean("has_completed_onboarding", false) }

  val initialKey = if (hasCompletedOnboarding) Main else OnboardingRoute
  val backStack = rememberNavBackStack(initialKey)
  var mainTab by remember { mutableIntStateOf(0) }
  var tabRequestId by remember { mutableIntStateOf(0) }
  var openHomeFeedback by remember { mutableStateOf(false) }
  var kidsLocked by remember { mutableStateOf(KidsLock.active(context)) }
  var askKidsPin by remember { mutableStateOf(false) }

  fun ensureMainUnderneath() {
    if (backStack.isEmpty() || backStack.lastOrNull() == OnboardingRoute) {
      backStack.clear()
      backStack.add(Main)
    }
  }

  fun showMainTab(tab: Int) {
    if (backStack.isEmpty() || backStack.lastOrNull() == OnboardingRoute) {
      backStack.clear()
      backStack.add(Main)
    } else {
      while (backStack.size > 1) {
        backStack.removeLastOrNull()
      }
    }
    mainTab = tab
    tabRequestId += 1
  }

  val kidsEpoch = KidsLock.sessionEpoch
  val kidsSession = kidsLocked || KidsLock.active(context)
  LaunchedEffect(kidsEpoch) {
    val active = KidsLock.active(context)
    kidsLocked = active
    if (!active) return@LaunchedEffect
    val top = backStack.lastOrNull()
    if (!top.allowedDuringKids()) {
      backStack.add(KidsRoute)
    }
  }

  LaunchedEffect(deepLinkDestination, kidsLocked) {
    deepLinkDestination?.let { destination ->
      if (kidsSession) {
        when (destination) {
          is DeepLinkDestination.Surah -> backStack.add(SurahNavKey(destination.surahNumber, destination.verseNumber))
          is DeepLinkDestination.Quiz -> backStack.add(ThemeQuizSelection)
          is DeepLinkDestination.Salah -> if (backStack.lastOrNull() != SalahRoute) backStack.add(SalahRoute)
          is DeepLinkDestination.Reminders -> if (backStack.lastOrNull() != RemindersRoute) backStack.add(RemindersRoute)
          is DeepLinkDestination.Books -> {
            val bid = destination.bookId
            if (bid != null && bid > 0) backStack.add(BookPdfReaderRoute(bid)) else backStack.add(BooksRoute)
          }
          is DeepLinkDestination.Lectures -> if (backStack.lastOrNull() != LecturesRoute) backStack.add(LecturesRoute)
          is DeepLinkDestination.Profile -> if (backStack.lastOrNull() != ProfileRoute) backStack.add(ProfileRoute)
          is DeepLinkDestination.Kids -> if (backStack.lastOrNull() != KidsRoute) backStack.add(KidsRoute)
          is DeepLinkDestination.KidsPlay -> backStack.add(KidsPlayRoute(destination.slug))
          is DeepLinkDestination.KidsLeaderboard -> if (backStack.lastOrNull() != KidsLeaderboardRoute) backStack.add(KidsLeaderboardRoute)
          is DeepLinkDestination.KidsFajr -> backStack.add(KidsFajrRoute(parent = destination.parent))
          else -> Unit
        }
        onDeepLinkHandled()
        return@LaunchedEffect
      }
      when (destination) {
        is DeepLinkDestination.Surah -> {
          ensureMainUnderneath()
          backStack.add(SurahNavKey(destination.surahNumber, destination.verseNumber))
        }
        is DeepLinkDestination.Duas -> {
          ensureMainUnderneath()
          backStack.add(DuasRoute(destination.category))
        }
        is DeepLinkDestination.DuaDetail -> {
          ensureMainUnderneath()
          val numId = destination.idOrSlug.toIntOrNull() ?: 0
          val slug = if (numId == 0) destination.idOrSlug else ""
          backStack.add(DuaDetailRoute(numId, slug))
        }
        is DeepLinkDestination.Quiz -> {
          ensureMainUnderneath()
          backStack.add(ThemeQuizSelection)
        }
        is DeepLinkDestination.Seerah -> showMainTab(2)
        is DeepLinkDestination.History -> showMainTab(3)
        is DeepLinkDestination.Leaderboard -> showMainTab(1)
        is DeepLinkDestination.Home -> showMainTab(0)
        is DeepLinkDestination.Salah -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != SalahRoute) backStack.add(SalahRoute)
        }
        is DeepLinkDestination.Reminders -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != RemindersRoute) backStack.add(RemindersRoute)
        }
        is DeepLinkDestination.Survey -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != SurveyRoute) backStack.add(SurveyRoute)
        }
        is DeepLinkDestination.Competition -> {
          ensureMainUnderneath()
          backStack.add(CompetitionRoute(destination.slug))
        }
        is DeepLinkDestination.Auth -> {
          if (destination.referralCode.isNotBlank()) {
            prefs.putString("pending_affiliate_code", destination.referralCode)
          }
          val token = prefs.getString("api_token", null)
          val loggedIn = prefs.getInt("user_id", -1) > 0 && !token.isNullOrBlank()
          if (loggedIn) {
            showMainTab(0)
          } else {
            ensureMainUnderneath()
            if (backStack.lastOrNull() != AuthRoute) backStack.add(AuthRoute)
          }
        }
        is DeepLinkDestination.QuranResearch -> {
          ensureMainUnderneath()
          backStack.add(QuranResearchRoute(destination.tab, destination.contribute, destination.category))
        }
        is DeepLinkDestination.Books -> {
          ensureMainUnderneath()
          val bid = destination.bookId
          if (bid != null && bid > 0) backStack.add(BookPdfReaderRoute(bid)) else backStack.add(BooksRoute)
        }
        is DeepLinkDestination.Lectures -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != LecturesRoute) backStack.add(LecturesRoute)
        }
        is DeepLinkDestination.Profile -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != ProfileRoute) backStack.add(ProfileRoute)
        }
        is DeepLinkDestination.Circles -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != CirclesRoute) backStack.add(CirclesRoute)
        }
        is DeepLinkDestination.Kids -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != KidsRoute) backStack.add(KidsRoute)
        }
        is DeepLinkDestination.KidsPlay -> {
          ensureMainUnderneath()
          backStack.add(KidsPlayRoute(destination.slug))
        }
        is DeepLinkDestination.KidsLeaderboard -> {
          ensureMainUnderneath()
          if (backStack.lastOrNull() != KidsLeaderboardRoute) backStack.add(KidsLeaderboardRoute)
        }
        is DeepLinkDestination.KidsFajr -> {
          ensureMainUnderneath()
          backStack.add(KidsFajrRoute(parent = destination.parent))
        }
        is DeepLinkDestination.Search -> {
          ensureMainUnderneath()
          backStack.add(WordSearchRoute(destination.query))
        }
      }
      onDeepLinkHandled()
    }
  }

  // When returning to Main from Surah / Quiz / Insight / Dua, force home stats to reload.
  val topRoute = backStack.lastOrNull()
  LaunchedEffect(topRoute) {
    if (topRoute == Main) {
      com.asloobulhayat.eternalecho.data.EngagementBus.requestRefresh()
    }
  }

  LaunchedEffect(topRoute, mainTab) {
    ScreenAnalytics.logVisibleScreen(context, topRoute, mainTab)
  }

  NavDisplay(
    backStack = backStack,
    onBack = {
      if (kidsSession && backStack.lastOrNull() is KidsRoute) askKidsPin = true
      else backStack.removeLastOrNull()
    },
    entryProvider =
      entryProvider {
        entry<OnboardingRoute> {
          OnboardingScreen(
            onFinished = {
              backStack.clear()
              backStack.add(Main)
            },
            // Survey sits on top of Main, so leaving it lands on the home screen.
            onTakeSurvey = {
              backStack.clear()
              backStack.add(Main)
              backStack.add(SurveyRoute)
            }
          )
        }
        entry<Main> {
          MainScreen(
            onItemClick = { navKey -> backStack.add(navKey) },
            onOpenFajr = { backStack.add(KidsFajrRoute(parent = true)) },
            initialTab = mainTab,
            tabRequestId = tabRequestId,
            openHomeFeedback = openHomeFeedback,
            onHomeFeedbackConsumed = { openHomeFeedback = false },
            onTabSelected = { mainTab = it },
            announcementsRequest = announcementsRequest,
            onRequestParentReturn = { askKidsPin = true },
            modifier = Modifier
          )
        }
        entry<DuasRoute> { route ->
          DuasScreen(
            onBackClick = { backStack.removeLastOrNull() },
            onDuaClick = { dua -> backStack.add(DuaDetailRoute(dua.id, dua.slug)) },
            initialCategory = route.category,
            modifier = Modifier.safeDrawingPadding().padding(4.dp)
          )
        }
        entry<DuaDetailRoute> { routeKey ->
          DuaDetailScreen(
            duaId = routeKey.duaId,
            duaSlug = routeKey.duaSlug,
            onBackClick = { backStack.removeLastOrNull() },
            onNavigateToDua = { nextId, nextSlug ->
              backStack.removeLastOrNull()
              backStack.add(DuaDetailRoute(nextId, nextSlug))
            },
            onSurahClick = { surah, verse ->
              backStack.add(SurahNavKey(surah, verse))
            },
            onAuthClick = { backStack.add(AuthRoute) },
            modifier = Modifier.safeDrawingPadding().padding(4.dp)
          )
        }
        entry<QuranResearchRoute> { route ->
          com.asloobulhayat.eternalecho.ui.research.QuranResearchScreen(
            onBackClick = { backStack.removeLastOrNull() },
            onAuthClick = { backStack.add(AuthRoute) },
            initialTab = route.tab,
            openContribute = route.contribute,
            initialCategory = route.category,
            modifier = Modifier.safeDrawingPadding().padding(4.dp)
          )
        }
        entry<SalahRoute> {
          com.asloobulhayat.eternalecho.ui.salah.SalahScreen(
            onBackClick = { backStack.removeLastOrNull() },
            onAuthClick = { backStack.add(AuthRoute) },
            onOpenReminders = { backStack.add(RemindersRoute) },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<RemindersRoute> {
          com.asloobulhayat.eternalecho.ui.reminders.RemindersScreen(
            onBackClick = { backStack.removeLastOrNull() },
            onOpenSalah = { backStack.add(SalahRoute) },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<KidsFajrRoute> { route ->
          KidsFajrScreen(
            parentReview = route.parent,
            onBack = { backStack.removeLastOrNull() },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<KidsRoute> {
          KidsShelfScreen(
            onBack = {
              if (kidsSession) askKidsPin = true else backStack.removeLastOrNull()
            },
            onPlay = { slug -> backStack.add(KidsPlayRoute(slug)) },
            onLeaderboard = { backStack.add(KidsLeaderboardRoute) },
            onQuiz = { backStack.add(ThemeQuizSelection) },
            onSalah = { backStack.add(SalahRoute) },
            onQuran = { backStack.add(QuranReadRoute) },
            onFajr = { backStack.add(KidsFajrRoute(parent = false)) },
            kidsLocked = kidsSession,
            onEntered = { kidsLocked = true },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<QuranReadRoute> {
          val quranViewModel: com.asloobulhayat.eternalecho.ui.main.MainScreenViewModel =
            androidx.lifecycle.viewmodel.compose.viewModel { com.asloobulhayat.eternalecho.ui.main.MainScreenViewModel(com.asloobulhayat.eternalecho.data.DefaultDataRepository()) }
          androidx.compose.material3.Scaffold(
            modifier = Modifier.safeDrawingPadding(),
            topBar = {
              androidx.compose.foundation.layout.Row(
                verticalAlignment = androidx.compose.ui.Alignment.CenterVertically,
                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
              ) {
                androidx.compose.material3.TextButton(onClick = { backStack.removeLastOrNull() }) {
                  androidx.compose.material3.Text("Back")
                }
                androidx.compose.material3.Text("Read Quran")
              }
            },
          ) { padding ->
            androidx.compose.foundation.layout.Box(Modifier.padding(padding)) {
              com.asloobulhayat.eternalecho.ui.main.SurahsTab(
                viewModel = quranViewModel,
                onSurahClick = { surah -> backStack.add(SurahNavKey(surah.number)) },
                onThemeQuizClick = { backStack.add(ThemeQuizSelection) },
                onAuthClick = { backStack.add(AuthRoute) },
              )
            }
          }
        }
        entry<KidsLeaderboardRoute> {
          KidsLeaderboardScreen(
            onBack = { backStack.removeLastOrNull() },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<KidsPlayRoute> { route ->
          KidsPlayScreen(
            slug = route.slug,
            onBack = { backStack.removeLastOrNull() },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<CompetitionRoute> { route ->
          com.asloobulhayat.eternalecho.ui.competitions.CompetitionScreen(
            slug = route.slug.ifBlank { null },
            onBack = { backStack.removeLastOrNull() },
            onOpenTask = { key ->
              when (key) {
                "app_feedback" -> {
                  openHomeFeedback = true
                  showMainTab(0)
                }
                "quran_review_feedback", "quran_review_vote" -> backStack.add(QuranResearchRoute(tab = "pending"))
                "quran_video" -> backStack.add(QuranResearchRoute(contribute = true, category = "video"))
                "quran_connection" -> backStack.add(QuranResearchRoute(contribute = true, category = "other"))
                "mosque_added" -> backStack.add(SalahRoute)
                "affiliate_signup" -> {
                  if (prefs.getInt("user_id", -1) <= 0) {
                    backStack.add(AuthRoute)
                  }
                }
                "daily_streak", "streak_milestone_7", "streak_milestone_14" -> showMainTab(0)
                else -> Unit
              }
            },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<SurveyRoute> {
          com.asloobulhayat.eternalecho.ui.survey.SurveyScreen(
            onBack = { backStack.removeLastOrNull() },
            onOpenFeature = { feature ->
              // Each survey feature card names its screen in the app; anything else opens on the web.
              when (feature.app) {
                "quiz" -> backStack.add(ThemeQuizSelection)
                "duas" -> backStack.add(DuasRoute())
                "salah" -> backStack.add(SalahRoute)
                "reminders" -> backStack.add(RemindersRoute)
                "research" -> backStack.add(QuranResearchRoute())
                "quran" -> showMainTab(10)
                "seerah" -> showMainTab(2)
                "leaderboard" -> showMainTab(1)
                "home" -> showMainTab(0)
                else -> com.asloobulhayat.eternalecho.util.BrowserHelper.open(context, feature.url)
              }
            }
          )
        }
        entry<SurahNavKey> { surahKey ->
          val surahNumber = surahKey.surahNumber
          val verseNumber = surahKey.verseNumber
          SurahScreen(
            surahNumber = surahNumber,
            initialVerseNumber = verseNumber,
            onBackClick = { backStack.removeLastOrNull() },
            onAuthClick = { backStack.add(AuthRoute) },
            modifier = Modifier.safeDrawingPadding().padding(4.dp)
          )
        }
        entry<ThemeQuizSelection> {
          ThemeSelectionScreen(
            onBackClick = { backStack.removeLastOrNull() },
            onThemeSelect = { theme, difficulty, quantity ->
                backStack.add(PlayThemeQuiz(theme.id, theme.name, difficulty, quantity, "THEME", System.currentTimeMillis()))
            },
            onGrandQuizLaunch = { quizType, title, difficulty, quantity ->
                backStack.add(PlayThemeQuiz(0, title, difficulty, quantity, quizType, System.currentTimeMillis()))
            },
            onAuthClick = { backStack.add(AuthRoute) },
            modifier = Modifier.safeDrawingPadding().padding(16.dp)
          )
        }
        entry<PlayThemeQuiz> { key ->
          PlayThemeQuizScreen(
            themeId = key.themeId,
            themeName = key.themeName,
            difficulty = key.difficulty,
            quantity = key.quantity,
            quizType = key.quizType,
            sessionId = key.sessionId,
            onBackClick = { backStack.removeLastOrNull() },
            onAuthClick = { backStack.add(AuthRoute) },
            modifier = Modifier.fillMaxSize()
          )
        }
        entry<AuthRoute> {
          AuthScreen(
            onBackClick = { backStack.removeLastOrNull() },
            modifier = Modifier.padding(horizontal = 16.dp)
          )
        }
        entry<InsightQuizRoute> { key ->
          InsightQuizScreen(
            markType = key.markType,
            questionId = key.questionId,
            insightTitle = key.insightTitle,
            questionText = key.questionText,
            options = key.options,
            onBackClick = { backStack.removeLastOrNull() },
            onAuthClick = { backStack.add(AuthRoute) },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<BooksRoute> {
          val token = prefs.getString("api_token", null)
          val loggedIn = prefs.getInt("user_id", -1) > 0 && !token.isNullOrBlank()
          BooksScreen(
            onBack = { backStack.removeLastOrNull() },
            onRead = { bookId -> backStack.add(BookPdfReaderRoute(bookId)) },
            onAuthClick = { backStack.add(AuthRoute) },
            isLoggedIn = loggedIn,
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<LecturesRoute> {
          LecturesScreen(
            onBack = { backStack.removeLastOrNull() },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<ProfileRoute> {
          ProfileScreen(
            onBack = { backStack.removeLastOrNull() },
            onSignInClick = { backStack.add(AuthRoute) },
            onOpenBooks = { backStack.add(BooksRoute) },
            onOpenLectures = { backStack.add(LecturesRoute) },
            onOpenCircles = { backStack.add(CirclesRoute) },
            onSwitchToChild = { backStack.add(KidsRoute) },
            onExitChild = { askKidsPin = true },
            onLoggedOut = {
              while (backStack.size > 1) backStack.removeLastOrNull()
            },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<CirclesRoute> {
          val token = prefs.getString("api_token", null)
          val loggedIn = prefs.getInt("user_id", -1) > 0 && !token.isNullOrBlank()
          CirclesScreen(
            onBack = { backStack.removeLastOrNull() },
            onAccountSwitch = {
              while (backStack.size > 1) backStack.removeLastOrNull()
            },
            onOpenFajr = { backStack.add(KidsFajrRoute(parent = true)) },
            onSignInClick = { backStack.add(AuthRoute) },
            isLoggedIn = loggedIn,
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<BookPdfReaderRoute> { key ->
          BookPdfReaderScreen(
            bookId = key.bookId,
            onBack = { backStack.removeLastOrNull() },
            modifier = Modifier.safeDrawingPadding()
          )
        }
        entry<WordSearchRoute> { key ->
          WordSearchScreen(
            initialQuery = key.query,
            onBackClick = { backStack.removeLastOrNull() },
            onVerseClick = { surahNumber, verseNumber ->
              backStack.add(SurahNavKey(surahNumber, verseNumber))
            },
            onDuaClick = { duaId, duaSlug ->
              backStack.add(DuaDetailRoute(duaId, duaSlug))
            },
            modifier = Modifier.safeDrawingPadding()
          )
        }
      },
  )
  if (askKidsPin) {
    KidsExitDialog(
      onDismiss = { askKidsPin = false },
      onExited = {
        askKidsPin = false
        kidsLocked = false
        while (backStack.size > 1) backStack.removeLastOrNull()
      },
    )
  }
  AppUpdateHost()
}

private fun androidx.navigation3.runtime.NavKey?.allowedDuringKids(): Boolean {
  return this is KidsRoute || this is KidsPlayRoute || this is KidsLeaderboardRoute
    || this is KidsFajrRoute
    || this is SalahRoute || this is RemindersRoute || this is ThemeQuizSelection || this is PlayThemeQuiz
    || this is SurahNavKey || this is QuranReadRoute || this is BooksRoute || this is BookPdfReaderRoute
    || this is LecturesRoute || this is ProfileRoute
}

