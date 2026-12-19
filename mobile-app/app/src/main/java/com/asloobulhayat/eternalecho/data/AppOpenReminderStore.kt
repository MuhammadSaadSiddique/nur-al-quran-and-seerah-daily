package com.asloobulhayat.eternalecho.data

import android.content.Context
import com.asloobulhayat.eternalecho.security.SecurePreferences
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import org.json.JSONObject

object AppOpenReminderStore {
    private const val KEY = "app_open_reminders_v1"

    @Volatile
    private var prefs: SecurePreferences? = null

    private val _state = MutableStateFlow(AppOpenReminderState())
    val state: StateFlow<AppOpenReminderState> = _state.asStateFlow()

    fun init(context: Context) {
        if (prefs != null) return
        val p = SecurePreferences.getInstance(context.applicationContext)
        prefs = p
        _state.value = decode(p.getString(KEY, null))
    }

    fun markOpened(nowMillis: Long = System.currentTimeMillis()) {
        setState(_state.value.copy(lastOpenedAtMillis = nowMillis, nextStage = 0))
    }

    fun setEnabled(enabled: Boolean) {
        setState(_state.value.copy(enabled = enabled))
    }

    fun markStageSent(stage: Int) {
        setState(_state.value.copy(nextStage = stage + 1))
    }

    private fun setState(state: AppOpenReminderState) {
        _state.value = state
        prefs?.putString(
            KEY,
            JSONObject()
                .put("on", state.enabled)
                .put("opened", state.lastOpenedAtMillis)
                .put("stage", state.nextStage)
                .toString()
        )
    }

    private fun decode(raw: String?): AppOpenReminderState {
        if (raw.isNullOrBlank()) return AppOpenReminderState()
        return try {
            val o = JSONObject(raw)
            AppOpenReminderState(
                enabled = o.optBoolean("on", true),
                lastOpenedAtMillis = o.optLong("opened", 0L),
                nextStage = o.optInt("stage", 0).coerceAtLeast(0)
            )
        } catch (_: Exception) {
            AppOpenReminderState()
        }
    }
}
