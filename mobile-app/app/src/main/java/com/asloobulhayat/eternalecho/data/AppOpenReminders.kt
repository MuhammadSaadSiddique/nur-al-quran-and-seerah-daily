package com.asloobulhayat.eternalecho.data

import java.util.Calendar
import java.util.TimeZone

/** Days after the last app open when a come-back reminder is due. After the last step, every 30 days. */
val APP_OPEN_REMINDER_DAYS = listOf(3, 7, 14, 30)

data class AppOpenReminderState(
    val enabled: Boolean = true,
    val lastOpenedAtMillis: Long = 0L,
    val nextStage: Int = 0
)

data class DueAppOpenReminder(
    val stage: Int,
    val daysAway: Int,
    val notifyAtMillis: Long
)

fun daysForAppOpenStage(stage: Int): Int {
    if (stage < APP_OPEN_REMINDER_DAYS.size) return APP_OPEN_REMINDER_DAYS[stage]
    val extra = stage - APP_OPEN_REMINDER_DAYS.lastIndex
    return APP_OPEN_REMINDER_DAYS.last() + extra * 30
}

/**
 * Next come-back reminder strictly after [nowMillis], counted from the last open.
 * Fires at 10:00 local time on the due day so it does not land overnight.
 */
fun nextAppOpenReminder(
    nowMillis: Long,
    state: AppOpenReminderState,
    timeZone: TimeZone = TimeZone.getDefault()
): DueAppOpenReminder? {
    if (!state.enabled || state.lastOpenedAtMillis <= 0L) return null
    var stage = state.nextStage.coerceAtLeast(0)
    repeat(24) {
        val days = daysForAppOpenStage(stage)
        val notifyAt = appOpenNotifyAt(state.lastOpenedAtMillis, days, timeZone)
        if (notifyAt > nowMillis) {
            return DueAppOpenReminder(stage, days, notifyAt)
        }
        stage++
    }
    return null
}

fun appOpenNotifyAt(lastOpenedAtMillis: Long, daysAway: Int, timeZone: TimeZone = TimeZone.getDefault()): Long {
    val day = Calendar.getInstance(timeZone).apply {
        timeInMillis = lastOpenedAtMillis
        add(Calendar.DAY_OF_YEAR, daysAway)
        set(Calendar.HOUR_OF_DAY, 10)
        set(Calendar.MINUTE, 0)
        set(Calendar.SECOND, 0)
        set(Calendar.MILLISECOND, 0)
    }
    if (day.timeInMillis <= lastOpenedAtMillis) {
        day.add(Calendar.DAY_OF_YEAR, 1)
    }
    return day.timeInMillis
}

fun appOpenReminderCopy(daysAway: Int): Pair<String, String> {
    val title = if (daysAway == 1) "It's been a day" else "It's been $daysAway days"
    val body = "Come back and continue your Quran and Seerah journey. A few minutes today keeps it smooth."
    return title to body
}
