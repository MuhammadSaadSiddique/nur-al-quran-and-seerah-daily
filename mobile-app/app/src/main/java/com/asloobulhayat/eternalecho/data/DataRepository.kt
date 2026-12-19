package com.asloobulhayat.eternalecho.data

import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.flow

interface DataRepository {
    suspend fun getSurahs(): List<Surah>
    suspend fun getVerses(surahNumber: Int): List<Verse>
    suspend fun withWebTranslations(surahNumber: Int, verses: List<Verse>): List<Verse> = verses
    suspend fun getVerseTranslations(surahNumber: Int, verseNumber: Int): List<VerseTranslation> = emptyList()
    suspend fun getConnections(surahNumber: Int, verseNumber: Int): ConnectionsData
    suspend fun getAllConnections(
        category: String = "all",
        search: String = "",
        page: Int = 1,
        limit: Int = 20,
        surahNumber: Int? = null
    ): AllConnectionsResponse
    suspend fun searchQuran(query: String, page: Int = 1, size: Int = 20): QuranSearchPage =
        QuranSearchPage(query, 0, 1, 1, emptyList())
    suspend fun getLeaderboard(): List<LeaderboardUser>
    suspend fun getCompetitionCurrent(slug: String? = null): Result<CompetitionSnapshot> =
        Result.failure(Exception("Competition is unavailable."))
    suspend fun getCompetitionLeaderboard(slug: String? = null): Result<List<CompetitionRank>> =
        Result.success(emptyList())
    suspend fun getInsights(
        seerahPage: Int = 0,
        historyPage: Int = 0,
        seerahCategory: String = "",
        historyCategory: String = ""
    ): InsightsData
    suspend fun getThemes(): List<Theme>
    suspend fun getThemeQuiz(themeId: Int, difficulty: String, quantity: Int = 20): QuizSession
    suspend fun getGrandQuiz(quizType: String, difficulty: String, quantity: Int = 20): QuizSession
    suspend fun login(email: String, password: String): UserSession
    suspend fun register(name: String, email: String, password: String): UserSession
    suspend fun requestOtp(email: String): Boolean
    suspend fun verifyOtp(email: String, otp: String): UserSessionOtpResponse
    suspend fun verifyOtp(email: String, otp: String, affiliateCode: String?): UserSessionOtpResponse =
        verifyOtp(email, otp)
    suspend fun setPassword(userId: Int, password: String): Boolean
    suspend fun changePassword(userId: Int, password: String, currentPassword: String = ""): Boolean
    suspend fun logout(): Boolean = true
    suspend fun deleteAccount(userId: Int, currentPassword: String = "", confirmDeletion: Boolean = false): Boolean = true
    suspend fun checkAnswer(
        questionId: String,
        selectedIndex: Int,
        options: List<String> = emptyList()
    ): AnswerReveal? = null
    suspend fun submitQuiz(
        userId: Int,
        type: String,
        title: String,
        score: Int,
        totalQuestions: Int,
        difficulty: String,
        questionsJson: String,
        userAnswersJson: String,
        attemptToken: String = ""
    ): Boolean
    suspend fun getDuas(category: String = "", search: String = "", sourceType: String = ""): List<Dua>
    suspend fun getDua(id: Int = 0, slug: String = ""): Dua? = null
    suspend fun submitDua(
        title: String,
        category: String,
        arabicText: String,
        translationEn: String,
        sourceType: String = "hadith",
        reference: String = "",
        transliteration: String = "",
        translationUr: String = "",
        submitterName: String = "",
        submitterEmail: String = "",
        userId: Int? = null
    ): Result<String> = Result.success("Dua submitted successfully for review.")
    suspend fun getStreakStatus(userId: Int): Result<StreakData> = Result.success(StreakData())
    suspend fun checkInDailyStreak(userId: Int): Result<StreakData> = Result.success(StreakData())
    suspend fun getDailyEngagement(userId: Int): Result<DailyEngagement> = Result.success(DailyEngagement())
    suspend fun markEngagement(userId: Int, activity: String): Result<DailyEngagement> = Result.success(DailyEngagement())
    suspend fun markInsight(userId: Int, type: String, insightId: String): Result<DailyEngagement?> = Result.success(null)
    suspend fun getLinkedLectures(
        surahNumber: Int? = null,
        verseNumber: Int? = null,
        query: String = ""
    ): List<LectureItem> = emptyList()
    suspend fun getResearchContributions(
        tab: String = "published",
        category: String = "all",
        surahNumber: Int? = null,
        search: String = "",
        page: Int = 1,
        userId: Int? = null
    ): List<ResearchContribution> = emptyList()
    suspend fun submitResearchContribution(
        title: String,
        surahNumber: Int,
        verseNumber: Int,
        category: String,
        videoUrl: String,
        description: String,
        submitterName: String = "",
        submitterEmail: String = "",
        userId: Int? = null,
        endSurahNumber: Int? = null,
        surahNumbers: String = "",
        endVerseNumber: Int? = null,
        isFullSurah: Boolean = false
    ): Result<String> = Result.success("Contribution submitted successfully.")
    suspend fun reviewResearchContribution(
        contributionId: Int,
        userId: Int,
        vote: String,
        feedback: String = ""
    ): Result<String> = Result.success("Review saved.")
    suspend fun submitAppFeedback(
        rating: Int,
        category: String = "app_experience",
        message: String = "",
        userId: Int? = null,
        userName: String? = null,
        userEmail: String? = null,
        deviceInfo: String? = null
    ): Result<String> = Result.success("Feedback submitted successfully.")
}

class DefaultDataRepository : DataRepository {
    override suspend fun getSurahs(): List<Surah> {
        return ApiClient.fetchSurahs()
    }

    override suspend fun getVerses(surahNumber: Int): List<Verse> {
        return ApiClient.fetchVerses(surahNumber)
    }

    override suspend fun getVerseTranslations(surahNumber: Int, verseNumber: Int): List<VerseTranslation> {
        return ApiClient.fetchVerseTranslations(surahNumber, verseNumber)
    }

    override suspend fun withWebTranslations(surahNumber: Int, verses: List<Verse>): List<Verse> {
        if (verses.isEmpty() || verses.any { it.translations.isNotEmpty() }) {
            return verses
        }
        val byVerse = ApiClient.fetchWebTranslations(surahNumber)
        if (byVerse.isEmpty()) return verses
        return verses.map { verse ->
            val translations = byVerse[verse.verseNumber].orEmpty()
            if (translations.isEmpty()) verse else verse.copy(translations = translations)
        }
    }

    override suspend fun getConnections(surahNumber: Int, verseNumber: Int): ConnectionsData {
        return ApiClient.fetchConnections(surahNumber, verseNumber)
    }

    override suspend fun getAllConnections(
        category: String,
        search: String,
        page: Int,
        limit: Int,
        surahNumber: Int?
    ): AllConnectionsResponse {
        return ApiClient.fetchAllConnections(category, search, page, limit, surahNumber)
    }

    override suspend fun searchQuran(query: String, page: Int, size: Int): QuranSearchPage {
        return ApiClient.searchQuran(query, page, size)
    }

    override suspend fun getLeaderboard(): List<LeaderboardUser> {
        return ApiClient.fetchLeaderboard()
    }

    override suspend fun getCompetitionCurrent(slug: String?): Result<CompetitionSnapshot> {
        return ApiClient.fetchCompetitionCurrent(slug)
    }

    override suspend fun getCompetitionLeaderboard(slug: String?): Result<List<CompetitionRank>> {
        return ApiClient.fetchCompetitionLeaderboard(slug)
    }

    override suspend fun getInsights(
        seerahPage: Int,
        historyPage: Int,
        seerahCategory: String,
        historyCategory: String
    ): InsightsData {
        return ApiClient.fetchInsights(seerahPage, historyPage, seerahCategory, historyCategory)
    }

    override suspend fun getThemes(): List<Theme> {
        return ApiClient.fetchThemes()
    }

    override suspend fun getThemeQuiz(themeId: Int, difficulty: String, quantity: Int): QuizSession {
        return ApiClient.fetchThemeQuiz(themeId, difficulty, quantity)
    }

    override suspend fun getGrandQuiz(quizType: String, difficulty: String, quantity: Int): QuizSession {
        return ApiClient.fetchGrandQuiz(quizType, difficulty, quantity)
    }

    override suspend fun login(email: String, password: String): UserSession {
        return ApiClient.login(email, password)
    }

    override suspend fun register(name: String, email: String, password: String): UserSession {
        return ApiClient.register(name, email, password)
    }

    override suspend fun requestOtp(email: String): Boolean {
        return ApiClient.requestOtp(email)
    }

    override suspend fun verifyOtp(email: String, otp: String): UserSessionOtpResponse {
        return ApiClient.verifyOtp(email, otp)
    }

    override suspend fun verifyOtp(email: String, otp: String, affiliateCode: String?): UserSessionOtpResponse {
        return ApiClient.verifyOtp(email, otp, affiliateCode)
    }

    override suspend fun setPassword(userId: Int, password: String): Boolean {
        return ApiClient.setPassword(userId, password)
    }

    override suspend fun changePassword(userId: Int, password: String, currentPassword: String): Boolean {
        return ApiClient.changePassword(userId, password, currentPassword)
    }

    override suspend fun logout(): Boolean {
        return ApiClient.logout()
    }

    override suspend fun deleteAccount(userId: Int, currentPassword: String, confirmDeletion: Boolean): Boolean {
        return ApiClient.deleteAccount(userId, currentPassword, confirmDeletion)
    }

    override suspend fun checkAnswer(
        questionId: String,
        selectedIndex: Int,
        options: List<String>
    ): AnswerReveal? {
        return ApiClient.checkAnswer(questionId, selectedIndex, options)
    }

    override suspend fun submitQuiz(
        userId: Int,
        type: String,
        title: String,
        score: Int,
        totalQuestions: Int,
        difficulty: String,
        questionsJson: String,
        userAnswersJson: String,
        attemptToken: String
    ): Boolean {
        // Habit checklist updates immediately; score sync may still be pending offline.
        DailyEngagementStore.markLocal("quiz")
        val ok = ApiClient.submitQuiz(
            userId, type, title, score, totalQuestions, difficulty,
            questionsJson, userAnswersJson, attemptToken
        )
        if (ok) {
            ApiClient.getDailyEngagement(userId).getOrNull()?.let {
                DailyEngagementStore.applyServer(it)
            }
        }
        return ok
    }

    override suspend fun getDuas(category: String, search: String, sourceType: String): List<Dua> {
        return try {
            ApiClient.fetchDuas(category, search, sourceType)
        } catch (_: Exception) {
            getFallbackDuas(category, search, sourceType)
        }
    }

    override suspend fun getDua(id: Int, slug: String): Dua? {
        return try {
            ApiClient.fetchDua(id, slug) ?: getFallbackDuas("", "", "").find {
                (id > 0 && it.id == id) || (slug.isNotBlank() && it.slug == slug)
            }
        } catch (_: Exception) {
            getFallbackDuas("", "", "").find {
                (id > 0 && it.id == id) || (slug.isNotBlank() && it.slug == slug)
            }
        }
    }

    override suspend fun getStreakStatus(userId: Int): Result<StreakData> {
        return ApiClient.getStreakStatus(userId)
    }

    override suspend fun checkInDailyStreak(userId: Int): Result<StreakData> {
        return ApiClient.checkInDailyStreak(userId)
    }

    override suspend fun getDailyEngagement(userId: Int): Result<DailyEngagement> {
        val cached = DailyEngagementStore.snapshot()
        val remote = ApiClient.getDailyEngagement(userId)
        return remote.fold(
            onSuccess = { Result.success(DailyEngagementStore.applyServer(it)) },
            onFailure = { Result.success(cached) }
        )
    }

    override suspend fun markEngagement(userId: Int, activity: String): Result<DailyEngagement> {
        val local = DailyEngagementStore.markLocal(activity)
        val remote = ApiClient.markEngagement(userId, activity)
        return remote.fold(
            onSuccess = { Result.success(DailyEngagementStore.applyServer(it)) },
            onFailure = { Result.success(local) }
        )
    }

    override suspend fun markInsight(userId: Int, type: String, insightId: String): Result<DailyEngagement?> {
        val local = DailyEngagementStore.markLocal("insight")
        val remote = ApiClient.markInsight(userId, type, insightId)
        return remote.fold(
            onSuccess = { engagement ->
                Result.success(engagement?.let { DailyEngagementStore.applyServer(it) } ?: local)
            },
            onFailure = { Result.success(local) }
        )
    }

    private fun getFallbackDuas(category: String, search: String, sourceType: String): List<Dua> {
        val all = listOf(
            Dua(
                id = 1,
                title = "Rabbana Atina fid-Dunya Hasanah",
                slug = "rabbana-atina-fid-dunya-hasanah",
                category = "Comprehensive & Success",
                description = "The most frequently recited prayer of Prophet Muhammad ﷺ asking for total good in this world and the hereafter.",
                arabicText = "رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الْآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ",
                transliteration = "Rabbanā ātinā fī l-dunyā ḥasanatan wa-fī l-ākhirati ḥasanatan wa-qinā ‘adhāba l-nār",
                translationEn = "Our Lord, give us in this world that which is good and in the Hereafter that which is good, and protect us from the punishment of the Fire.",
                translationUr = "اے ہمارے رب! ہمیں دنیا میں بھی بھلائی عطا فرما اور آخرت میں بھی بھلائی عطا فرما، اور ہمیں آگ کے عذاب سے بچا۔",
                wordByWord = listOf(
                    DuaWord("رَبَّنَا", "Rabbanā", "Our Lord", "اے ہمارے رب"),
                    DuaWord("آتِنَا", "ātinā", "Grant us", "ہمیں عطا فرما"),
                    DuaWord("فِي", "fī", "in", "میں"),
                    DuaWord("الدُّنْيَا", "l-dunyā", "the worldly life", "دنیا"),
                    DuaWord("حَسَنَةً", "ḥasanatan", "good / excellence", "بھلائی"),
                    DuaWord("وَفِي", "wa-fī", "and in", "اور میں"),
                    DuaWord("الْآخِرَةِ", "l-ākhirati", "the Hereafter", "آخرت"),
                    DuaWord("حَسَنَةً", "ḥasanatan", "good / paradise", "بھلائی"),
                    DuaWord("وَقِنَا", "wa-qinā", "and protect us", "اور ہمیں بچا"),
                    DuaWord("عَذَابَ", "‘adhāba", "from torment of", "عذاب سے"),
                    DuaWord("النَّارِ", "l-nār", "the Fire", "آگ کے")
                ),
                meaningExplanation = "Hasanah in the worldly context means lawful sustenance, a righteous family, and tranquility. In the hereafter, it means paradise and divine forgiveness.",
                benefitsAndVirtues = "Reported by Anas (RA) as the most frequent supplication of the Prophet ﷺ (Sahih al-Bukhari 4522).",
                whenToRecite = "During Tawaf, after prayers, and in daily remembrance",
                repeatCount = 3,
                sourceType = "both",
                quranReference = "Surah Al-Baqarah (2:201)",
                surahNumber = 2,
                verseNumber = 201,
                hadithReference = "Sahih al-Bukhari 4522",
                hadithBook = "Sahih al-Bukhari",
                hadithNumber = "4522",
                hadithGrading = "Sahih"
            ),
            Dua(
                id = 2,
                title = "Sayyid al-Istighfar (Master Supplication for Forgiveness)",
                slug = "sayyid-al-istighfar",
                category = "Forgiveness & Tawbah",
                description = "The supreme pinnacle of asking for forgiveness taught by the Prophet ﷺ.",
                arabicText = "اللَّهُمَّ أَنْتَ رَبِّي لَا إِلَهَ إِلَّا أَنْتَ، خَلَقْتَنِي وَأَنَا عَبْدُكَ، وَأَنَا عَلَى عَهْدِكَ وَوَعْدِكَ مَا اسْتَطَعْتُ، أَعُوذُ بِكَ مِنْ شَرِّ مَا صَنَعْتُ، أَبُوءُ لَكَ بِنِعْمَتِكَ عَلَيَّ، وَأَبُوءُ لَكَ بِذَنْبِي فَاغْفِرْ لِي فَإِنَّهُ لَا يَغْفِرُ الذُّنُوبَ إِلَّا أَنْتَ",
                transliteration = "Allāhumma anta Rabbī lā ilāha illā anta, khalaqtanī wa-anā ‘abduka, wa-anā ‘alā ‘ahdika wa-wa‘dika ma-staṭa‘tu, a‘ūdhu bika min sharri mā ṣana‘tu, abū’u laka bi-ni‘matika ‘alayya, wa-abū’u laka bi-dhanbī fa-ghfir lī fa-innahu lā yaghfiru l-dhunūba illā anta",
                translationEn = "O Allah, You are my Lord; there is no deity except You. You created me and I am Your servant, and I uphold Your covenant as much as I am able. Forgive me, for none forgives sins except You.",
                translationUr = "اے اللہ! تو ہی میرا رب ہے، تیرے سوا کوئی معبود نہیں۔ تو نے مجھے پیدا کیا اور میں تیرا بندہ ہوں۔ مجھے بخش دے، تیرے سوا کوئی گناہ معاف نہیں کر سکتا۔",
                meaningExplanation = "Combines monotheism, servantship, confession of blessings, and admission of sin.",
                benefitsAndVirtues = "Whoever recites it in the day/night with faith and passes away will be from the people of Paradise (Bukhari 6306).",
                whenToRecite = "Morning and Evening",
                repeatCount = 1,
                sourceType = "hadith",
                hadithReference = "Sahih al-Bukhari 6306",
                hadithBook = "Sahih al-Bukhari",
                hadithNumber = "6306",
                hadithGrading = "Sahih"
            ),
            Dua(
                id = 3,
                title = "Ayat e Karima — Dua of Prophet Yunus (AS)",
                slug = "ayat-e-karima-prophet-yunus",
                category = "Distress & Hardship",
                description = "The cry of Prophet Yunus AS from the depths of distress, guaranteed to be answered by Allah.",
                arabicText = "لَّا إِلَٰهَ إِلَّا أَنتَ سُبْحَانَكَ إِنِّي كُنتُ مِنَ الظَّالِمِينَ",
                transliteration = "Lā ilāha illā anta subḥānaka innī kuntu mina l-ẓālimīn",
                translationEn = "There is no deity except You; exalted are You. Indeed, I have been of the wrongdoers.",
                translationUr = "تیرے سوا کوئی معبود نہیں، تو پاک ہے، بے شک میں ہی قصورواروں میں سے تھا۔",
                meaningExplanation = "Purifies Allah from all injustice and brings immediate relief from distress.",
                benefitsAndVirtues = "No Muslim supplicates with this prayer for anything except that Allah answers him (Tirmidhi 3505).",
                whenToRecite = "During anxiety, hardship, and grief",
                repeatCount = 40,
                sourceType = "both",
                quranReference = "Surah Al-Anbiya (21:87)",
                surahNumber = 21,
                verseNumber = 87,
                hadithReference = "Jami‘ at-Tirmidhi 3505",
                hadithBook = "Jami‘ at-Tirmidhi",
                hadithNumber = "3505",
                hadithGrading = "Sahih"
            )
        )

        return all.filter { d ->
            val matchCat = category.isBlank() || category == "all" || d.category.equals(category, ignoreCase = true)
            val matchSource = sourceType.isBlank() || sourceType == "all" || d.sourceType.equals(sourceType, ignoreCase = true) || d.sourceType == "both"
            val matchSearch = search.isBlank() || d.title.contains(search, ignoreCase = true) ||
                    d.arabicText.contains(search) ||
                    d.translationEn.contains(search, ignoreCase = true) ||
                    (d.quranReference?.contains(search, ignoreCase = true) == true) ||
                    (d.hadithReference?.contains(search, ignoreCase = true) == true)
            matchCat && matchSource && matchSearch
        }
    }

    override suspend fun submitDua(
        title: String,
        category: String,
        arabicText: String,
        translationEn: String,
        sourceType: String,
        reference: String,
        transliteration: String,
        translationUr: String,
        submitterName: String,
        submitterEmail: String,
        userId: Int?
    ): Result<String> {
        return ApiClient.submitDua(
            title = title,
            category = category,
            arabicText = arabicText,
            translationEn = translationEn,
            sourceType = sourceType,
            reference = reference,
            transliteration = transliteration,
            translationUr = translationUr,
            submitterName = submitterName,
            submitterEmail = submitterEmail,
            userId = userId
        )
    }

    override suspend fun getLinkedLectures(
        surahNumber: Int?,
        verseNumber: Int?,
        query: String
    ): List<LectureItem> {
        return ApiClient.fetchLectures(
            query = query,
            surahNumber = surahNumber,
            verseNumber = verseNumber,
            linkedOnly = true
        ).first
    }

    override suspend fun getResearchContributions(
        tab: String,
        category: String,
        surahNumber: Int?,
        search: String,
        page: Int,
        userId: Int?
    ): List<ResearchContribution> {
        return ApiClient.fetchResearchContributions(
            tab = tab,
            category = category,
            surahNumber = surahNumber,
            search = search,
            page = page,
            userId = userId
        )
    }

    override suspend fun submitResearchContribution(
        title: String,
        surahNumber: Int,
        verseNumber: Int,
        category: String,
        videoUrl: String,
        description: String,
        submitterName: String,
        submitterEmail: String,
        userId: Int?,
        endSurahNumber: Int?,
        surahNumbers: String,
        endVerseNumber: Int?,
        isFullSurah: Boolean
    ): Result<String> {
        val result = ApiClient.submitResearchContribution(
            title = title,
            surahNumber = surahNumber,
            verseNumber = verseNumber,
            category = category,
            videoUrl = videoUrl,
            description = description,
            submitterName = submitterName,
            submitterEmail = submitterEmail,
            userId = userId,
            endSurahNumber = endSurahNumber,
            surahNumbers = surahNumbers,
            endVerseNumber = endVerseNumber,
            isFullSurah = isFullSurah
        )
        if (result.isSuccess) {
            // Server records today's "contribute" habit; mirror it locally and pull the synced checklist.
            DailyEngagementStore.markLocal("contribute")
            DailyEngagementStore.requestSync()
        }
        return result
    }

    override suspend fun reviewResearchContribution(
        contributionId: Int,
        userId: Int,
        vote: String,
        feedback: String
    ): Result<String> {
        return ApiClient.reviewResearchContribution(
            contributionId = contributionId,
            userId = userId,
            vote = vote,
            feedback = feedback
        )
    }

    override suspend fun submitAppFeedback(
        rating: Int,
        category: String,
        message: String,
        userId: Int?,
        userName: String?,
        userEmail: String?,
        deviceInfo: String?
    ): Result<String> {
        return ApiClient.submitAppFeedback(
            rating = rating,
            category = category,
            message = message,
            userId = userId,
            userName = userName,
            userEmail = userEmail,
            deviceInfo = deviceInfo
        )
    }
}

