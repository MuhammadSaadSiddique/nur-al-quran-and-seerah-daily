package com.asloobulhayat.eternalecho

import androidx.navigation3.runtime.NavKey
import kotlinx.serialization.Serializable

@Serializable data object Main : NavKey
@Serializable data object ThemeQuizSelection : NavKey
@Serializable data class PlayThemeQuiz(
    val themeId: Int,
    val themeName: String,
    val difficulty: String,
    val quantity: Int = 20,
    val quizType: String = "THEME",
    val sessionId: Long = System.currentTimeMillis()
) : NavKey
@Serializable data object AuthRoute : NavKey
@Serializable data object OnboardingRoute : NavKey
@Serializable data class DuasRoute(val category: String = "") : NavKey
@Serializable data class DuaDetailRoute(
    val duaId: Int = 0,
    val duaSlug: String = ""
) : NavKey
@Serializable data class QuranResearchRoute(
    val tab: String = "published",
    val contribute: Boolean = false,
    val category: String = ""
) : NavKey
@Serializable data object SalahRoute : NavKey
@Serializable data object RemindersRoute : NavKey
@Serializable data object KidsRoute : NavKey
@Serializable data class KidsPlayRoute(val slug: String) : NavKey
@Serializable data object KidsLeaderboardRoute : NavKey
@Serializable data class KidsFajrRoute(val parent: Boolean = false) : NavKey
@Serializable data object QuranReadRoute : NavKey
@Serializable data object SurveyRoute : NavKey
@Serializable data class CompetitionRoute(val slug: String = "") : NavKey
@Serializable data class WordSearchRoute(val query: String = "") : NavKey
@Serializable data object BooksRoute : NavKey
@Serializable data object LecturesRoute : NavKey
@Serializable data object ProfileRoute : NavKey
@Serializable data object CirclesRoute : NavKey
@Serializable data class BookPdfReaderRoute(val bookId: Int) : NavKey
@Serializable data class InsightQuizRoute(
    val markType: String,
    val questionId: String,
    val insightTitle: String,
    val questionText: String,
    val options: List<String> = emptyList()
) : NavKey

