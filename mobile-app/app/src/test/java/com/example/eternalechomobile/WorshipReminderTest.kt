package com.asloobulhayat.eternalecho

import com.asloobulhayat.eternalecho.data.CustomAlert
import com.asloobulhayat.eternalecho.data.CustomAlertKind
import com.asloobulhayat.eternalecho.data.SurahCatalog
import com.asloobulhayat.eternalecho.data.WorshipReminderKind
import com.asloobulhayat.eternalecho.data.WorshipReminderSettings
import com.asloobulhayat.eternalecho.data.nextWorshipReminder
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test
import java.util.Calendar
import java.util.TimeZone

class WorshipReminderTest {
    private val karachi = TimeZone.getTimeZone("Asia/Karachi")

    private fun at(year: Int, month: Int, day: Int, hour: Int, minute: Int = 0): Long =
        Calendar.getInstance(karachi).apply {
            clear()
            set(year, month, day, hour, minute, 0)
        }.timeInMillis

    private fun next(now: Long, settings: WorshipReminderSettings) =
        nextWorshipReminder(now, settings, karachi)

    @Test
    fun catalogHasEverySurah() {
        assertEquals(114, SurahCatalog.names.size)
        assertEquals("Al-Kahf", SurahCatalog.name(18))
        assertEquals("Al-Mulk", SurahCatalog.name(67))
    }

    @Test
    fun nothingScheduledWhenAllOff() {
        assertNull(next(at(2026, Calendar.DECEMBER, 19, 10), WorshipReminderSettings()))
    }

    @Test
    fun picksTheNextAzkarToday() {
        val settings = WorshipReminderSettings(
            morningAzkar = WorshipReminderSettings().morningAzkar.copy(enabled = true),
            eveningAzkar = WorshipReminderSettings().eveningAzkar.copy(enabled = true)
        )
        val due = next(at(2026, Calendar.DECEMBER, 19, 10), settings)!!
        assertEquals(WorshipReminderKind.EVENING_AZKAR, due.kind)
        assertEquals(at(2026, Calendar.DECEMBER, 19, 16, 45), due.notifyAtMillis)
    }

    @Test
    fun wrapsToTomorrowAfterTheLastAlert() {
        val settings = WorshipReminderSettings(
            nightAzkar = WorshipReminderSettings().nightAzkar.copy(enabled = true)
        )
        val due = next(at(2026, Calendar.DECEMBER, 19, 22), settings)!!
        assertEquals(WorshipReminderKind.NIGHT_AZKAR, due.kind)
        assertEquals(at(2026, Calendar.DECEMBER, 20, 21, 0), due.notifyAtMillis)
    }

    @Test
    fun kahfWaitsUntilFriday() {
        val settings = WorshipReminderSettings(
            surahKahf = WorshipReminderSettings().surahKahf.copy(enabled = true)
        )
        // Saturday 19 Dec 2026
        val due = next(at(2026, Calendar.DECEMBER, 19, 10), settings)!!
        assertEquals(WorshipReminderKind.SURAH_KAHF, due.kind)
        assertEquals("lens/18", due.deepLinkPath)
        val friday = Calendar.getInstance(karachi).apply { timeInMillis = due.notifyAtMillis }
        assertEquals(Calendar.FRIDAY, friday.get(Calendar.DAY_OF_WEEK))
        assertEquals(25, friday.get(Calendar.DAY_OF_MONTH))
        assertEquals(9, friday.get(Calendar.HOUR_OF_DAY))
    }

    @Test
    fun mulkOpensSurah67() {
        val settings = WorshipReminderSettings(
            surahMulk = WorshipReminderSettings().surahMulk.copy(enabled = true)
        )
        val due = next(at(2026, Calendar.DECEMBER, 19, 10), settings)!!
        assertEquals(WorshipReminderKind.SURAH_MULK, due.kind)
        assertEquals("lens/67", due.deepLinkPath)
        assertEquals(at(2026, Calendar.DECEMBER, 19, 21, 30), due.notifyAtMillis)
    }

    @Test
    fun customAlertHonoursChosenDays() {
        val settings = WorshipReminderSettings(
            custom = listOf(
                CustomAlert(
                    id = "goal-1",
                    kind = CustomAlertKind.GOAL,
                    title = "Read 2 pages",
                    hour = 20,
                    minute = 0,
                    days = setOf(Calendar.MONDAY),
                    enabled = true
                )
            )
        )
        val due = next(at(2026, Calendar.DECEMBER, 19, 10), settings)!!
        assertEquals(WorshipReminderKind.CUSTOM, due.kind)
        assertEquals("Read 2 pages", due.title)
        val monday = Calendar.getInstance(karachi).apply { timeInMillis = due.notifyAtMillis }
        assertEquals(Calendar.MONDAY, monday.get(Calendar.DAY_OF_WEEK))
        assertEquals(21, monday.get(Calendar.DAY_OF_MONTH))
    }

    @Test
    fun firingTimeItselfAdvancesToTheFollowingAlert() {
        val settings = WorshipReminderSettings(
            morningAzkar = WorshipReminderSettings().morningAzkar.copy(enabled = true)
        )
        val first = next(at(2026, Calendar.DECEMBER, 19, 6, 0), settings)!!
        val second = next(first.notifyAtMillis, settings)!!
        assertEquals(at(2026, Calendar.DECEMBER, 20, 6, 30), second.notifyAtMillis)
    }
}
