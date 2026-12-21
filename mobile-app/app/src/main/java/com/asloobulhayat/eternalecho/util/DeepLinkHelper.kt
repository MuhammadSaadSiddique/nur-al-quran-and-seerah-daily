package com.asloobulhayat.eternalecho.util

import android.net.Uri

/**
 * Destinations reachable via deep links.
 */
sealed interface DeepLinkDestination {
    data class Surah(val surahNumber: Int, val verseNumber: Int? = null) : DeepLinkDestination
    data class Duas(val category: String = "") : DeepLinkDestination
    data class DuaDetail(val idOrSlug: String) : DeepLinkDestination
    data object Seerah : DeepLinkDestination
    data object History : DeepLinkDestination
    data object Quiz : DeepLinkDestination
    data object Leaderboard : DeepLinkDestination
    data object Home : DeepLinkDestination
    data object Salah : DeepLinkDestination
    data object Reminders : DeepLinkDestination
    data object Survey : DeepLinkDestination
    data class Competition(val slug: String = "") : DeepLinkDestination
    data class Auth(val referralCode: String = "") : DeepLinkDestination
    data class QuranResearch(
        val tab: String = "published",
        val contribute: Boolean = false,
        val category: String = ""
    ) : DeepLinkDestination
    data class Books(val bookId: Int? = null) : DeepLinkDestination
    data object Lectures : DeepLinkDestination
    data object Profile : DeepLinkDestination
    data object Circles : DeepLinkDestination
    data object Kids : DeepLinkDestination
    data class KidsPlay(val slug: String) : DeepLinkDestination
    data object KidsLeaderboard : DeepLinkDestination
    data class KidsFajr(val parent: Boolean = false) : DeepLinkDestination
    data class Search(val query: String = "") : DeepLinkDestination
}

/**
 * Helper to generate and parse deep links across both web domain
 * (theeternalecho.asloobulhayat.com) and custom app scheme (eternalecho://).
 */
object DeepLinkHelper {

    const val WEB_HOST = "theeternalecho.asloobulhayat.com"
    const val BASE_WEB_URL = "https://$WEB_HOST"
    const val SCHEME_APP = "eternalecho"

    fun getHomeUrl(): String = "$BASE_WEB_URL/"

    fun getVerseUrl(surahNumber: Int, verseNumber: Int? = null): String {
        return if (verseNumber != null && verseNumber > 0) {
            "$BASE_WEB_URL/lens/$surahNumber/$verseNumber"
        } else {
            "$BASE_WEB_URL/lens/$surahNumber"
        }
    }

    fun getDuasUrl(): String = "$BASE_WEB_URL/duas"

    fun getDuaDetailUrl(idOrSlug: String): String = "$BASE_WEB_URL/duas/$idOrSlug"

    fun getSeerahUrl(): String = "$BASE_WEB_URL/seerah"

    fun getHistoryUrl(): String = "$BASE_WEB_URL/quran-history"

    fun getQuizUrl(): String = "$BASE_WEB_URL/quiz-learning"

    fun getLeaderboardUrl(): String = "$BASE_WEB_URL/leaderboard"

    fun getCompetitionsUrl(): String = "$BASE_WEB_URL/competitions"

    fun getReferralUrl(code: String): String = "$BASE_WEB_URL/a/${code.trim().lowercase()}"

    fun getResearchUrl(): String = "$BASE_WEB_URL/quran-research"

    fun getBooksUrl(): String = "$BASE_WEB_URL/books"

    fun getLecturesUrl(): String = "$BASE_WEB_URL/lectures"

    fun getProfileUrl(): String = "$BASE_WEB_URL/profile"

    fun getCirclesUrl(): String = "$BASE_WEB_URL/circles"

    fun getKidsUrl(): String = "$BASE_WEB_URL/kids"

    fun getKidsFajrUrl(): String = "$BASE_WEB_URL/kids-of-fajr"

    fun getSearchUrl(query: String = ""): String {
        val clean = query.trim()
        return if (clean.isEmpty()) "$BASE_WEB_URL/search"
        else "$BASE_WEB_URL/search?q=${java.net.URLEncoder.encode(clean, "UTF-8")}"
    }

    fun getAppSchemeUrl(path: String): String {
        val cleanPath = path.trim().trimStart('/')
        return "$SCHEME_APP://$cleanPath"
    }

    /**
     * Parses an Android Uri (from Intent.data).
     */
    fun parse(uri: Uri?): DeepLinkDestination? {
        if (uri == null) return null
        return parse(uri.toString())
    }

    fun parseUri(uri: Uri?): DeepLinkDestination? = parse(uri)

    /**
     * Turns site-relative paths (`/duas/ayat-al-kursi`, `lens/2/255`) into absolute https URLs.
     */
    fun toAbsoluteUrl(urlString: String): String {
        val trimmed = urlString.trim()
        if (trimmed.contains("://")) return trimmed
        if (trimmed.startsWith("//")) return "https:$trimmed"

        val hostPrefix = trimmed.substringBefore('/').substringBefore('?').substringBefore('#')
        if (hostPrefix.equals(WEB_HOST, ignoreCase = true) ||
            hostPrefix.equals("www.$WEB_HOST", ignoreCase = true)
        ) {
            return "https://$trimmed"
        }

        return "$BASE_WEB_URL/${trimmed.trimStart('/')}"
    }

    /**
     * An http(s) address that does not map to an in-app screen.
     * Returns null for app paths such as /duas or /lens/2/255.
     */
    fun externalWebUrl(urlString: String?): String? {
        if (urlString.isNullOrBlank()) return null
        if (parse(urlString) != null) return null

        val absolute = toAbsoluteUrl(urlString)
        val lower = absolute.lowercase()
        if (!lower.startsWith("https://") && !lower.startsWith("http://")) return null
        return absolute
    }

    private fun parseQueryParams(rawUrl: String): Map<String, String> {
        val queryPart = rawUrl.substringAfter('?', "").substringBefore('#')
        if (queryPart.isBlank()) return emptyMap()
        val result = mutableMapOf<String, String>()
        for (pair in queryPart.split('&')) {
            if (pair.isBlank()) continue
            val eqIdx = pair.indexOf('=')
            val rawKey = if (eqIdx >= 0) pair.substring(0, eqIdx) else pair
            val rawVal = if (eqIdx >= 0) pair.substring(eqIdx + 1) else ""
            val key = try {
                java.net.URLDecoder.decode(rawKey, "UTF-8").trim().lowercase()
            } catch (_: Throwable) {
                rawKey.trim().lowercase()
            }
            val value = try {
                java.net.URLDecoder.decode(rawVal, "UTF-8").trim()
            } catch (_: Throwable) {
                rawVal.trim()
            }
            if (key.isNotEmpty()) {
                result[key] = value
            }
        }
        return result
    }

    fun parse(urlString: String?): DeepLinkDestination? {
        if (urlString.isNullOrBlank()) return null

        val trimmed = toAbsoluteUrl(urlString)
        val queryParams = parseQueryParams(trimmed)
        val referralFromQuery = (queryParams["ref"] ?: queryParams["affiliate_code"] ?: "")
            .trim()
            .lowercase()
        val withoutQuery = trimmed.substringBefore('?').substringBefore('#')

        val (isSupported, pathString) = when {
            withoutQuery.startsWith("$SCHEME_APP://", ignoreCase = true) -> {
                true to withoutQuery.substring("$SCHEME_APP://".length)
            }
            withoutQuery.startsWith("https://$WEB_HOST", ignoreCase = true) -> {
                true to withoutQuery.substring("https://$WEB_HOST".length)
            }
            withoutQuery.startsWith("http://$WEB_HOST", ignoreCase = true) -> {
                true to withoutQuery.substring("http://$WEB_HOST".length)
            }
            withoutQuery.startsWith("https://www.$WEB_HOST", ignoreCase = true) -> {
                true to withoutQuery.substring("https://www.$WEB_HOST".length)
            }
            withoutQuery.startsWith("http://www.$WEB_HOST", ignoreCase = true) -> {
                true to withoutQuery.substring("http://www.$WEB_HOST".length)
            }
            else -> false to ""
        }

        if (!isSupported) return null

        val segments = pathString.split('/')
            .map { it.trim() }
            .filter { it.isNotEmpty() }

        if (segments.isEmpty()) {
            return if (referralFromQuery.isNotEmpty()) {
                DeepLinkDestination.Auth(referralFromQuery)
            } else {
                DeepLinkDestination.Home
            }
        }

        val first = segments[0].lowercase()
        return when (first) {
            "a", "ref", "referral", "invite" -> {
                val code = segments.getOrNull(1)?.trim()?.lowercase().orEmpty().ifBlank { referralFromQuery }
                DeepLinkDestination.Auth(code)
            }
            "login", "signin", "register", "signup" -> {
                DeepLinkDestination.Auth(referralFromQuery)
            }
            "lens", "surah", "quran" -> {
                val surahNumber = segments.getOrNull(1)?.toIntOrNull()
                if (surahNumber != null && surahNumber in 1..114) {
                    val verseNumber = segments.getOrNull(2)?.toIntOrNull()
                    DeepLinkDestination.Surah(surahNumber, verseNumber)
                } else {
                    DeepLinkDestination.Home
                }
            }
            "duas", "dua", "daily-dua" -> {
                val sub = segments.getOrNull(1)
                when {
                    sub.isNullOrBlank() -> DeepLinkDestination.Duas()
                    sub.equals("morning", true) || sub.equals("evening", true) || sub.equals("night", true) ->
                        DeepLinkDestination.Duas("Morning & Evening")
                    else -> DeepLinkDestination.DuaDetail(sub)
                }
            }
            "seerah", "seerah-daily" -> DeepLinkDestination.Seerah
            "quran-history", "history" -> DeepLinkDestination.History
            "quiz-learning", "quiz", "theme-quiz" -> DeepLinkDestination.Quiz
            "leaderboard" -> DeepLinkDestination.Leaderboard
            "home", "app" -> {
                if (referralFromQuery.isNotEmpty()) DeepLinkDestination.Auth(referralFromQuery)
                else DeepLinkDestination.Home
            }
            "salah", "prayer", "prayer-times" -> DeepLinkDestination.Salah
            "reminders", "reminder", "alerts" -> DeepLinkDestination.Reminders
            "survey" -> DeepLinkDestination.Survey
            "competitions", "competition" -> DeepLinkDestination.Competition(segments.getOrNull(1).orEmpty())
            "quran-research", "research" -> {
                val sub = segments.getOrNull(1)?.lowercase()
                val action = segments.getOrNull(2)?.lowercase()
                when {
                    sub == "contributions" && action == "create" ->
                        DeepLinkDestination.QuranResearch(tab = "published", contribute = true)
                    sub == "contributions" ->
                        DeepLinkDestination.QuranResearch(tab = "published", contribute = false)
                    else ->
                        DeepLinkDestination.QuranResearch()
                }
            }
            "books", "book" -> {
                val bookId = segments.getOrNull(1)?.toIntOrNull()?.takeIf { it > 0 }
                DeepLinkDestination.Books(bookId)
            }
            "lectures", "lecture" -> DeepLinkDestination.Lectures
            "profile" -> DeepLinkDestination.Profile
            "circles", "circle" -> DeepLinkDestination.Circles
            "kids" -> {
                val sub = segments.getOrNull(1)?.lowercase()
                when {
                    sub.isNullOrBlank() -> DeepLinkDestination.Kids
                    sub == "leaderboard" -> DeepLinkDestination.KidsLeaderboard
                    sub == "fajr" -> DeepLinkDestination.KidsFajr(parent = false)
                    else -> DeepLinkDestination.KidsPlay(segments[1])
                }
            }
            "kids-of-fajr" -> DeepLinkDestination.KidsFajr(parent = true)
            "search", "word-search" -> DeepLinkDestination.Search(queryParams["q"] ?: queryParams["query"] ?: "")
            else -> null
        }
    }
}
