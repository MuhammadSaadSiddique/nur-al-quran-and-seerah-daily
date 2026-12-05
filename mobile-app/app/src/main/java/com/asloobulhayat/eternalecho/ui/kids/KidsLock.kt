package com.asloobulhayat.eternalecho.ui.kids

import android.content.Context
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.setValue
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.ChildSession
import com.asloobulhayat.eternalecho.security.SecurePreferences

object KidsLock {
    var sessionEpoch by mutableIntStateOf(0)

    fun active(context: Context): Boolean {
        return !SecurePreferences.getInstance(context).getString("parent_api_token", null).isNullOrBlank()
    }

    fun enter(context: Context, session: ChildSession) {
        val prefs = SecurePreferences.getInstance(context)
        if (prefs.getString("parent_api_token", null).isNullOrBlank()) {
            prefs.putString("parent_api_token", prefs.getString("api_token", "") ?: "")
            prefs.putInt("parent_user_id", prefs.getInt("user_id", -1))
            prefs.putString("parent_user_name", prefs.getString("user_name", "") ?: "")
            prefs.putString("parent_user_email", prefs.getString("user_email", "") ?: "")
        }
        prefs.putString("api_token", session.token)
        prefs.putInt("user_id", session.userId)
        prefs.putString("user_name", session.name)
        prefs.putInt("child_age", session.age)
        prefs.putString("user_email", "")
        ApiClient.authToken = session.token
        KidsProfileStore.forAccount(context, session.name)
        sessionEpoch++
    }

    fun restore(context: Context) {
        val prefs = SecurePreferences.getInstance(context)
        val token = prefs.getString("parent_api_token", null)
        if (!token.isNullOrBlank()) {
            prefs.putString("api_token", token)
            prefs.putInt("user_id", prefs.getInt("parent_user_id", -1))
            prefs.putString("user_name", prefs.getString("parent_user_name", "") ?: "")
            prefs.putString("user_email", prefs.getString("parent_user_email", "") ?: "")
            ApiClient.authToken = token
        }
        prefs.remove("parent_api_token")
        prefs.remove("parent_user_id")
        prefs.remove("parent_user_name")
        prefs.remove("parent_user_email")
        prefs.remove("child_age")
        sessionEpoch++
    }
}
