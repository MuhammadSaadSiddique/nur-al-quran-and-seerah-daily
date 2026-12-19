package com.asloobulhayat.eternalecho.data

import android.content.Context
import com.asloobulhayat.eternalecho.security.SecurePreferences
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import org.json.JSONArray
import org.json.JSONObject

/** On-device azkar, Surah, and personal reminder settings. */
object WorshipReminderStore {
    private const val KEY = "worship_reminders_v1"
    const val MAX_CUSTOM = 20

    @Volatile
    private var prefs: SecurePreferences? = null

    private val _settings = MutableStateFlow(WorshipReminderSettings())
    val settings: StateFlow<WorshipReminderSettings> = _settings.asStateFlow()

    fun init(context: Context) {
        if (prefs != null) return
        val p = SecurePreferences.getInstance(context.applicationContext)
        prefs = p
        _settings.value = decode(p.getString(KEY, null))
    }

    fun setSettings(settings: WorshipReminderSettings) {
        val cleaned = settings.copy(
            morningAzkar = settings.morningAzkar.clamped(),
            eveningAzkar = settings.eveningAzkar.clamped(),
            nightAzkar = settings.nightAzkar.clamped(),
            surahMulk = settings.surahMulk.clamped(),
            surahKahf = settings.surahKahf.clamped(),
            custom = settings.custom.map { it.clamped() }.take(MAX_CUSTOM)
        )
        _settings.value = cleaned
        prefs?.putString(KEY, encode(cleaned))
    }

    fun update(transform: (WorshipReminderSettings) -> WorshipReminderSettings) {
        setSettings(transform(_settings.value))
    }

    private fun encode(settings: WorshipReminderSettings): String {
        val custom = JSONArray()
        settings.custom.forEach { alert ->
            custom.put(
                JSONObject()
                    .put("id", alert.id)
                    .put("kind", alert.kind.key)
                    .put("title", alert.title)
                    .put("surah", alert.surahNumber ?: JSONObject.NULL)
                    .put("hour", alert.hour)
                    .put("minute", alert.minute)
                    .put("days", alert.days.joinToString(","))
                    .put("on", alert.enabled)
            )
        }
        return JSONObject()
            .put("morning", encodeClock(settings.morningAzkar))
            .put("evening", encodeClock(settings.eveningAzkar))
            .put("night", encodeClock(settings.nightAzkar))
            .put("mulk", encodeClock(settings.surahMulk))
            .put("kahf", encodeClock(settings.surahKahf))
            .put("custom", custom)
            .toString()
    }

    private fun encodeClock(clock: ClockReminder): JSONObject =
        JSONObject().put("on", clock.enabled).put("h", clock.hour).put("m", clock.minute)

    private fun decode(raw: String?): WorshipReminderSettings {
        val defaults = WorshipReminderSettings()
        if (raw.isNullOrBlank()) return defaults
        return try {
            val o = JSONObject(raw)
            WorshipReminderSettings(
                morningAzkar = decodeClock(o.optJSONObject("morning"), defaults.morningAzkar),
                eveningAzkar = decodeClock(o.optJSONObject("evening"), defaults.eveningAzkar),
                nightAzkar = decodeClock(o.optJSONObject("night"), defaults.nightAzkar),
                surahMulk = decodeClock(o.optJSONObject("mulk"), defaults.surahMulk),
                surahKahf = decodeClock(o.optJSONObject("kahf"), defaults.surahKahf),
                custom = decodeCustom(o.optJSONArray("custom"))
            )
        } catch (_: Exception) {
            defaults
        }
    }

    private fun decodeClock(o: JSONObject?, fallback: ClockReminder): ClockReminder {
        if (o == null) return fallback
        return ClockReminder(
            enabled = o.optBoolean("on", false),
            hour = o.optInt("h", fallback.hour),
            minute = o.optInt("m", fallback.minute)
        ).clamped()
    }

    private fun decodeCustom(arr: JSONArray?): List<CustomAlert> {
        if (arr == null) return emptyList()
        val out = mutableListOf<CustomAlert>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            val days = o.optString("days")
                .split(',')
                .mapNotNull { it.trim().toIntOrNull() }
                .toSet()
            val surah = if (o.isNull("surah")) null else o.optInt("surah").takeIf { it in 1..114 }
            out += CustomAlert(
                id = o.optString("id").ifBlank { java.util.UUID.randomUUID().toString() },
                kind = CustomAlertKind.fromKey(o.optString("kind")),
                title = o.optString("title"),
                surahNumber = surah,
                hour = o.optInt("hour", 8),
                minute = o.optInt("minute", 0),
                days = days,
                enabled = o.optBoolean("on", true)
            ).clamped()
        }
        return out.take(MAX_CUSTOM)
    }
}
