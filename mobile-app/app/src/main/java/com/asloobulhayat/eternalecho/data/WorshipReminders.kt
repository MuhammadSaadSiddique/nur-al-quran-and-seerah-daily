package com.asloobulhayat.eternalecho.data

import java.util.Calendar
import java.util.TimeZone
import java.util.UUID

enum class CustomAlertKind(val key: String) {
    SURAH("surah"),
    GOAL("goal");

    companion object {
        fun fromKey(key: String?): CustomAlertKind =
            entries.firstOrNull { it.key == key?.trim()?.lowercase() } ?: GOAL
    }
}

enum class WorshipReminderKind(val key: String) {
    MORNING_AZKAR("morning_azkar"),
    EVENING_AZKAR("evening_azkar"),
    NIGHT_AZKAR("night_azkar"),
    SURAH_MULK("surah_mulk"),
    SURAH_KAHF("surah_kahf"),
    CUSTOM("custom");

    companion object {
        fun fromKey(key: String?): WorshipReminderKind? =
            entries.firstOrNull { it.key == key?.trim()?.lowercase() }
    }
}

data class ClockReminder(
    val enabled: Boolean = false,
    val hour: Int,
    val minute: Int
) {
    fun clamped(): ClockReminder = copy(
        hour = hour.coerceIn(0, 23),
        minute = minute.coerceIn(0, 59)
    )
}

data class CustomAlert(
    val id: String = UUID.randomUUID().toString(),
    val kind: CustomAlertKind,
    val title: String,
    val surahNumber: Int? = null,
    val hour: Int,
    val minute: Int,
    /** [Calendar.DAY_OF_WEEK] values. Empty means every day. */
    val days: Set<Int> = emptySet(),
    val enabled: Boolean = true
) {
    fun clamped(): CustomAlert = copy(
        title = title.trim().ifBlank { defaultTitle() },
        surahNumber = surahNumber?.takeIf { it in 1..114 },
        hour = hour.coerceIn(0, 23),
        minute = minute.coerceIn(0, 59),
        days = days.filter { it in Calendar.SUNDAY..Calendar.SATURDAY }.toSet()
    )

    fun defaultTitle(): String = when (kind) {
        CustomAlertKind.SURAH -> surahNumber?.let { "Read Surah ${SurahCatalog.name(it)}" } ?: "Surah reminder"
        CustomAlertKind.GOAL -> "Personal goal"
    }

    fun appliesOn(dayOfWeek: Int): Boolean = days.isEmpty() || dayOfWeek in days
}

data class WorshipReminderSettings(
    val morningAzkar: ClockReminder = ClockReminder(hour = 6, minute = 30),
    val eveningAzkar: ClockReminder = ClockReminder(hour = 16, minute = 45),
    val nightAzkar: ClockReminder = ClockReminder(hour = 21, minute = 0),
    val surahMulk: ClockReminder = ClockReminder(hour = 21, minute = 30),
    val surahKahf: ClockReminder = ClockReminder(hour = 9, minute = 0),
    val custom: List<CustomAlert> = emptyList()
) {
    fun anyEnabled(): Boolean =
        morningAzkar.enabled || eveningAzkar.enabled || nightAzkar.enabled ||
            surahMulk.enabled || surahKahf.enabled || custom.any { it.enabled }
}

data class DueWorshipReminder(
    val id: String,
    val kind: WorshipReminderKind,
    val title: String,
    val body: String,
    val notifyAtMillis: Long,
    val deepLinkPath: String,
    val customId: String? = null
)

/**
 * The next enabled worship reminder strictly after [nowMillis].
 * Looks eight days ahead so a Friday-only Surah Kahf alert still schedules.
 */
fun nextWorshipReminder(
    nowMillis: Long,
    settings: WorshipReminderSettings,
    timeZone: TimeZone = TimeZone.getDefault()
): DueWorshipReminder? {
    if (!settings.anyEnabled()) return null
    var best: DueWorshipReminder? = null
    for (offset in 0..7) {
        val day = Calendar.getInstance(timeZone).apply {
            timeInMillis = nowMillis
            add(Calendar.DAY_OF_YEAR, offset)
        }
        val dayOfWeek = day.get(Calendar.DAY_OF_WEEK)
        candidatesForDay(settings, dayOfWeek).forEach { candidate ->
            val at = (day.clone() as Calendar).apply {
                set(Calendar.HOUR_OF_DAY, candidate.hour)
                set(Calendar.MINUTE, candidate.minute)
                set(Calendar.SECOND, 0)
                set(Calendar.MILLISECOND, 0)
            }.timeInMillis
            val currentBest = best
            if (at > nowMillis && (currentBest == null || at < currentBest.notifyAtMillis)) {
                best = candidate.toDue(at)
            }
        }
    }
    return best
}

private data class DayCandidate(
    val id: String,
    val kind: WorshipReminderKind,
    val title: String,
    val body: String,
    val hour: Int,
    val minute: Int,
    val deepLinkPath: String,
    val customId: String? = null
) {
    fun toDue(at: Long) = DueWorshipReminder(id, kind, title, body, at, deepLinkPath, customId)
}

private fun candidatesForDay(settings: WorshipReminderSettings, dayOfWeek: Int): List<DayCandidate> {
    val out = mutableListOf<DayCandidate>()
    if (settings.morningAzkar.enabled) {
        out += DayCandidate(
            id = WorshipReminderKind.MORNING_AZKAR.key,
            kind = WorshipReminderKind.MORNING_AZKAR,
            title = "Morning azkar",
            body = "Take a few minutes for the morning remembrances.",
            hour = settings.morningAzkar.hour,
            minute = settings.morningAzkar.minute,
            deepLinkPath = "duas/morning"
        )
    }
    if (settings.eveningAzkar.enabled) {
        out += DayCandidate(
            id = WorshipReminderKind.EVENING_AZKAR.key,
            kind = WorshipReminderKind.EVENING_AZKAR,
            title = "Evening azkar",
            body = "Take a few minutes for the evening remembrances.",
            hour = settings.eveningAzkar.hour,
            minute = settings.eveningAzkar.minute,
            deepLinkPath = "duas/evening"
        )
    }
    if (settings.nightAzkar.enabled) {
        out += DayCandidate(
            id = WorshipReminderKind.NIGHT_AZKAR.key,
            kind = WorshipReminderKind.NIGHT_AZKAR,
            title = "Night azkar",
            body = "Close the day with the night remembrances.",
            hour = settings.nightAzkar.hour,
            minute = settings.nightAzkar.minute,
            deepLinkPath = "duas/night"
        )
    }
    if (settings.surahMulk.enabled) {
        out += DayCandidate(
            id = WorshipReminderKind.SURAH_MULK.key,
            kind = WorshipReminderKind.SURAH_MULK,
            title = "Surah Al-Mulk",
            body = "The night is a good time to recite Surah Al-Mulk.",
            hour = settings.surahMulk.hour,
            minute = settings.surahMulk.minute,
            deepLinkPath = "lens/67"
        )
    }
    if (settings.surahKahf.enabled && dayOfWeek == Calendar.FRIDAY) {
        out += DayCandidate(
            id = WorshipReminderKind.SURAH_KAHF.key,
            kind = WorshipReminderKind.SURAH_KAHF,
            title = "Surah Al-Kahf",
            body = "Friday reminder: recite Surah Al-Kahf.",
            hour = settings.surahKahf.hour,
            minute = settings.surahKahf.minute,
            deepLinkPath = "lens/18"
        )
    }
    settings.custom.filter { it.enabled && it.appliesOn(dayOfWeek) }.forEach { alert ->
        val path = when (alert.kind) {
            CustomAlertKind.SURAH -> alert.surahNumber?.let { "lens/$it" } ?: "reminders"
            CustomAlertKind.GOAL -> "reminders"
        }
        val title = alert.title.ifBlank { alert.defaultTitle() }
        val body = when (alert.kind) {
            CustomAlertKind.SURAH -> alert.surahNumber?.let { "Time to read Surah ${SurahCatalog.name(it)}." }
                ?: "Time for your Surah reminder."
            CustomAlertKind.GOAL -> "Reminder for your goal: $title"
        }
        out += DayCandidate(
            id = "custom_${alert.id}",
            kind = WorshipReminderKind.CUSTOM,
            title = title,
            body = body,
            hour = alert.hour,
            minute = alert.minute,
            deepLinkPath = path,
            customId = alert.id
        )
    }
    return out
}

fun worshipReminderStillEnabled(settings: WorshipReminderSettings, due: DueWorshipReminder): Boolean {
    return when (due.kind) {
        WorshipReminderKind.MORNING_AZKAR -> settings.morningAzkar.enabled
        WorshipReminderKind.EVENING_AZKAR -> settings.eveningAzkar.enabled
        WorshipReminderKind.NIGHT_AZKAR -> settings.nightAzkar.enabled
        WorshipReminderKind.SURAH_MULK -> settings.surahMulk.enabled
        WorshipReminderKind.SURAH_KAHF -> settings.surahKahf.enabled
        WorshipReminderKind.CUSTOM -> settings.custom.any { it.id == due.customId && it.enabled }
    }
}
