package com.asloobulhayat.eternalecho

import com.asloobulhayat.eternalecho.data.AppOpenReminderState
import com.asloobulhayat.eternalecho.data.daysForAppOpenStage
import com.asloobulhayat.eternalecho.data.nextAppOpenReminder
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test
import java.util.Calendar
import java.util.TimeZone

class AppOpenReminderTest {
    private val karachi = TimeZone.getTimeZone("Asia/Karachi")

    private fun at(day: Int, hour: Int, minute: Int = 0): Long =
        Calendar.getInstance(karachi).apply {
            clear()
            set(2026, Calendar.DECEMBER, day, hour, minute, 0)
        }.timeInMillis

    @Test
    fun stagesAreThreeSevenFourteenThirtyThenMonthly() {
        assertEquals(3, daysForAppOpenStage(0))
        assertEquals(7, daysForAppOpenStage(1))
        assertEquals(14, daysForAppOpenStage(2))
        assertEquals(30, daysForAppOpenStage(3))
        assertEquals(60, daysForAppOpenStage(4))
        assertEquals(90, daysForAppOpenStage(5))
    }

    @Test
    fun firstReminderIsThreeDaysLaterAtTen() {
        val opened = at(19, 7, 41)
        val due = nextAppOpenReminder(opened, AppOpenReminderState(lastOpenedAtMillis = opened), karachi)!!
        assertEquals(3, due.daysAway)
        assertEquals(at(22, 10), due.notifyAtMillis)
    }

    @Test
    fun afterTheThreeDayReminderTheNextIsDaySeven() {
        val opened = at(19, 7, 41)
        val afterThree = at(22, 10)
        val due = nextAppOpenReminder(
            afterThree,
            AppOpenReminderState(lastOpenedAtMillis = opened, nextStage = 1),
            karachi
        )!!
        assertEquals(7, due.daysAway)
        assertEquals(at(26, 10), due.notifyAtMillis)
    }

    @Test
    fun nothingScheduledWhenOffOrNeverOpened() {
        assertNull(nextAppOpenReminder(at(19, 8), AppOpenReminderState(enabled = false, lastOpenedAtMillis = at(19, 7)), karachi))
        assertNull(nextAppOpenReminder(at(19, 8), AppOpenReminderState(lastOpenedAtMillis = 0L), karachi))
    }
}
