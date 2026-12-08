package com.asloobulhayat.eternalecho.ui.kids

import android.content.Context
import com.asloobulhayat.eternalecho.security.SecurePreferences
import org.json.JSONObject

data class KidsProfile(
    val id: Long,
    val token: String,
    val name: String,
    val age: Int,
    val className: String,
    val classLabel: String,
)

object KidsProfileStore {
    private const val KEY = "kids_profile"

    fun read(context: Context): KidsProfile? {
        val raw = SecurePreferences.getInstance(context).getString(KEY, null) ?: return null
        return runCatching {
            val json = JSONObject(raw)
            KidsProfile(
                id = json.getLong("id"),
                token = json.getString("token"),
                name = json.getString("name"),
                age = json.getInt("age"),
                className = json.getString("class_name"),
                classLabel = json.optString("class_label", json.getString("class_name")),
            )
        }.getOrNull()
    }

    fun save(context: Context, profile: KidsProfile) {
        val json = JSONObject()
            .put("id", profile.id)
            .put("token", profile.token)
            .put("name", profile.name)
            .put("age", profile.age)
            .put("class_name", profile.className)
            .put("class_label", profile.classLabel)
        SecurePreferences.getInstance(context).putString(KEY, json.toString())
    }

    /** The switched child account already has a name, so games do not ask for it again. */
    fun forAccount(context: Context, accountName: String): KidsProfile {
        val name = accountName.trim().ifBlank { "Child" }
        val storedAge = SecurePreferences.getInstance(context).getInt("child_age", 0).takeIf { it in 4..16 }
        val existing = read(context)
        if (existing != null && existing.name.equals(name, ignoreCase = true) && existing.token.length == 48) {
            val years = storedAge ?: existing.age
            if (years == existing.age) return existing
            val updated = existing.copy(age = years)
            save(context, updated)
            return updated
        }
        val profile = KidsProfile(
            id = 0L,
            token = "",
            name = name,
            age = storedAge ?: existing?.age?.takeIf { it in 4..16 } ?: 8,
            className = "Family",
            classLabel = "Family",
        )
        save(context, profile)
        return profile
    }
}
