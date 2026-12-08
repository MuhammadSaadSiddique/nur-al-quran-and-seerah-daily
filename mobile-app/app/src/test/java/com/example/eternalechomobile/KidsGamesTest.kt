package com.asloobulhayat.eternalecho

import com.asloobulhayat.eternalecho.ui.kids.FajrLinks
import com.asloobulhayat.eternalecho.ui.kids.KidsAction
import com.asloobulhayat.eternalecho.ui.kids.KidsBoard
import com.asloobulhayat.eternalecho.ui.kids.KidsCatalog
import com.asloobulhayat.eternalecho.ui.kids.KidsPhase
import com.asloobulhayat.eternalecho.ui.kids.KidsType
import com.asloobulhayat.eternalecho.ui.kids.KidsClock
import com.asloobulhayat.eternalecho.ui.kids.kidsFormatTime
import com.asloobulhayat.eternalecho.ui.kids.kidsStars
import com.asloobulhayat.eternalecho.ui.kids.reduceKids
import com.asloobulhayat.eternalecho.ui.kids.startKids
import kotlin.random.Random
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class KidsGamesTest {

    @Test
    fun catalogMatchesTheQaidaAndQuizFacts() {
        assertEquals(31, KidsCatalog.games.size)
        assertEquals(31, KidsCatalog.games.map { it.slug }.distinct().size)

        val letters = KidsCatalog.letters
        assertEquals(28, letters.size)
        assertEquals("Alif", letters.first().name)
        assertEquals("Ya", letters.last().name)
        assertTrue(letters.indexOfFirst { it.id == "waw" } < letters.indexOfFirst { it.id == "heh" })

        val heavy = letters.filter { it.heavy == true }.map { it.name }
        assertEquals(listOf("Kha", "Sad", "Dad", "Taw", "Zaw", "Ghain", "Qaf"), heavy)
        assertNull(letters.first { it.id == "ra" }.heavy)
        assertNull(letters.first { it.id == "lam" }.heavy)

        assertEquals(
            listOf("Wash the hands", "Rinse the mouth", "Rinse the nose", "Wash the face", "Wash the arms", "Wipe the head", "Wash the feet"),
            KidsCatalog.wudu.map { it.name },
        )
        assertEquals("Takbir", KidsCatalog.salah.first().name)
        assertEquals("Salam", KidsCatalog.salah.last().name)
        assertEquals((105..114).toList(), KidsCatalog.surahs.map { it.number })
        assertEquals(12, KidsCatalog.months.size)
        assertEquals("Muharram", KidsCatalog.months.first().name)
        assertEquals("Dhul Hijjah", KidsCatalog.months.last().name)

        KidsCatalog.joins.forEach { join ->
            assertFalse(join.decoys.contains(join.joined))
        }
        assertTrue(KidsCatalog.facts.any { it.answer })
        assertTrue(KidsCatalog.facts.any { !it.answer })

        val muhammad = KidsCatalog.prophets.first { it.id == "muhammad" }
        assertTrue(muhammad.hint.contains("blessings"))
        KidsCatalog.prophets.filter { it.id != "muhammad" }.forEach { prophet ->
            assertFalse(prophet.hint.contains("blessings"))
        }

        val surahGame = KidsCatalog.find("surah-order")!!
        val rounds = KidsCatalog.sequences(surahGame)
        assertEquals(listOf(105, 106, 107, 108, 109), rounds[0].map { it.number })
        assertEquals(listOf(110, 111, 112, 113, 114), rounds[1].map { it.number })
        assertTrue(rounds.flatten().none { it.name.contains(Regex("\\d")) })

        assertEquals(listOf("Fajr", "Zuhr", "Asr", "Maghrib", "Isha"), KidsCatalog.prayers.map { it.name })
        assertEquals("http://192.168.1.81:8000/api/kids", FajrLinks.kidsRoot("http://192.168.1.81:8000/api/v2"))
        assertEquals("https://theeternalecho.asloobulhayat.com/api/kids", FajrLinks.kidsRoot("https://theeternalecho.asloobulhayat.com/api/v2"))
        assertEquals(listOf("Shahadah", "Salah", "Zakat", "Sawm", "Hajj"), KidsCatalog.pillars.map { it.name })
        assertEquals("Born in Makkah", KidsCatalog.seerahEarly.first().name)
        assertEquals("Entered Madinah", KidsCatalog.seerahHijrah.last().name)
        assertEquals(listOf("Ba", "Dal", "Jeem", "Qaf", "Taw"), KidsCatalog.qalqalah.filter { it.bounce }.map { it.name }.sorted())
        assertEquals(listOf("An", "In", "Un"), KidsCatalog.tanween.map { it.name })
        assertEquals(listOf("١", "٢", "٣", "٤", "٥", "٦", "٧", "٨", "٩", "١٠"), KidsCatalog.numbers.map { it.glyph })
        assertTrue(KidsCatalog.madd.any { it.long })
        assertTrue(KidsCatalog.madd.any { !it.long })
        assertTrue(KidsCatalog.manners.any { it.answer })
        assertTrue(KidsCatalog.manners.any { !it.answer })
        assertEquals("The Elephant", KidsCatalog.meanings.first { it.id == "fil" }.label)
        KidsCatalog.seerah.forEach { item ->
            assertTrue(item.why.contains("peace and blessings be upon him"))
        }
        val letterIds = letters.map { it.id }.toSet()
        KidsCatalog.families.forEach { family ->
            assertTrue(family.ids.size >= 2)
            assertEquals(family.ids.size, family.ids.toSet().size)
            assertTrue(letterIds.containsAll(family.ids))
        }
    }

    @Test
    fun newGamesDealTheBoardTheyTeach() {
        val family = startKids(KidsCatalog.find("lookalike-family")!!, Random(1)).board as KidsBoard.Prompt
        assertEquals(1, family.choices.count { it.correct })
        assertEquals("Which letter does not belong?", family.prompt)

        val madd = startKids(KidsCatalog.find("long-or-short")!!, Random(2)).board as KidsBoard.Prompt
        assertEquals(setOf("Short", "Long"), madd.choices.map { it.label }.toSet())
        assertEquals(1, madd.choices.count { it.correct })

        val bounce = startKids(KidsCatalog.find("bounce-letters")!!, Random(3)).board as KidsBoard.Prompt
        assertEquals(setOf("It bounces", "It stays quiet"), bounce.choices.map { it.label }.toSet())

        val tanween = startKids(KidsCatalog.find("an-in-un")!!, Random(4)).board as KidsBoard.Prompt
        assertEquals(setOf("An", "In", "Un"), tanween.choices.map { it.label }.toSet())

        val numbers = startKids(KidsCatalog.find("arabic-numbers")!!, Random(5)).board as KidsBoard.Memory
        assertEquals(4, numbers.pairs)
        assertTrue(numbers.doneLine.contains("number"))

        val clock = startKids(KidsCatalog.find("prayer-clock")!!, Random(7)).board as KidsBoard.Order
        assertEquals(KidsCatalog.prayers.map { it.id }, clock.items.map { it.id })

        val path = startKids(KidsCatalog.find("seerah-path")!!, Random(8)).board as KidsBoard.Prompt
        assertEquals(3, path.choices.size)
        assertEquals(1, path.choices.count { it.correct })
    }

    @Test
    fun balloonRoundScoresOnlyWhenEveryTargetIsPopped() {
        val game = KidsCatalog.find("balloon-pop")!!
        val random = Random(4)
        var play = startKids(game, random)
        val board = play.board as KidsBoard.Balloons
        assertEquals(3, board.balloons.count { it.letterId == board.target.id })

        val wrong = board.balloons.first { it.letterId != board.target.id }
        play = reduceKids(play, game, KidsAction.Tap(wrong.key), random)
        assertEquals(0, play.score)
        assertEquals(5_000L, play.penaltyMs)
        assertNull(play.feedback)
        assertTrue(play.note.contains(wrong.name))

        board.balloons.filter { it.letterId == board.target.id }.forEach { balloon ->
            play = reduceKids(play, game, KidsAction.Tap(balloon.key), random)
        }
        assertEquals(1, play.score)
        assertTrue(play.feedback!!.ok)
        assertTrue(play.feedback!!.text.contains(board.target.name))
    }

    @Test
    fun wuduKeepsTheOrderAndWithholdsAClearRoundAfterAnEarlyTap() {
        val game = KidsCatalog.find("wudu-steps")!!
        var play = startKids(game, Random(2))
        play = reduceKids(play, game, KidsAction.Tap("feet"), Random(2))
        assertTrue(play.note.contains("Wash the hands"))
        assertEquals(5_000L, play.penaltyMs)
        assertEquals(0, play.score)

        KidsCatalog.wudu.forEach { step ->
            play = reduceKids(play, game, KidsAction.Tap(step.id), Random(2))
        }
        val placed = (play.board as KidsBoard.Order).placed
        assertEquals(KidsCatalog.wudu.map { it.id }, placed.map { it.id })
        assertEquals(0, play.score)
        assertFalse(play.feedback!!.ok)

        play = reduceKids(play, game, KidsAction.Next, Random(2))
        assertEquals(2, play.round)
        assertEquals(KidsPhase.PLAY, play.phase)
        KidsCatalog.wudu.forEach { step ->
            play = reduceKids(play, game, KidsAction.Tap(step.id), Random(2))
        }
        assertEquals(1, play.score)
        assertTrue(play.feedback!!.ok)
    }

    @Test
    fun starsFollowClearRoundsAndMemoryTurns() {
        val balloon = KidsCatalog.find("balloon-pop")!!
        var play = startKids(balloon, Random(1))
        repeat(balloon.rounds) {
            val board = play.board as KidsBoard.Balloons
            board.balloons.filter { it.letterId == board.target.id }.forEach { balloonItem ->
                play = reduceKids(play, balloon, KidsAction.Tap(balloonItem.key), Random(1))
            }
            play = reduceKids(play, balloon, KidsAction.Next, Random(1))
        }
        assertEquals(KidsPhase.DONE, play.phase)
        assertEquals(balloon.rounds, play.score)
        assertEquals(3, kidsStars(balloon, play))

        val memory = KidsCatalog.games.first { it.type == KidsType.MEMORY }
        val finished = startKids(memory, Random(1)).copy(moves = memory.pairs * 2, score = memory.pairs, phase = KidsPhase.DONE)
        assertEquals(3, kidsStars(memory, finished))
        assertEquals(3, kidsStars(memory, finished.copy(moves = memory.pairs * 4)))
        assertEquals(3, kidsStars(memory, finished.copy(moves = memory.pairs * 4 + 1)))
        assertEquals(0, kidsStars(memory, finished.copy(phase = KidsPhase.PLAY)))
    }

    @Test
    fun solveTimePausesBetweenRoundsAndFormatsLikeTheBoard() {
        var now = 1_000L
        val clock = KidsClock { now }
        clock.reset()
        now = 6_000L
        clock.freeze()
        now = 20_000L
        clock.resume()
        now = 24_000L
        clock.freeze()
        assertEquals(9_000L, clock.now())
        assertEquals("20.0s", kidsFormatTime(20_000))
        assertEquals("1:05", kidsFormatTime(65_000))
    }

    @Test
    fun everyGameDealsAPlayableBoard() {
        KidsCatalog.games.forEach { game ->
            val play = startKids(game, Random(9))
            assertEquals(KidsPhase.PLAY, play.phase)
            assertNotNull(play.board)
            assertFalse(play.board is KidsBoard.Empty)
        }
    }

    @Test
    fun fajrLinksFollowTheSignedInServer() {
        val v2 = "http://192.168.1.80:8000/api/v2"
        assertEquals("http://192.168.1.80:8000/api/kids-of-fajr", FajrLinks.apiRoot(v2))
        assertEquals("http://192.168.1.80:8000", FajrLinks.siteRoot(v2))
        assertEquals(
            "http://192.168.1.80:8000/kids-of-fajr/kabc/photo",
            FajrLinks.absolute(v2, "/kids-of-fajr/kabc/photo"),
        )
    }
}
