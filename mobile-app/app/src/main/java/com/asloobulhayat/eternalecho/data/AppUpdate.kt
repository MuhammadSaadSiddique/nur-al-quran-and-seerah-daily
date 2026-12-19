package com.asloobulhayat.eternalecho.data

import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import org.json.JSONObject
import java.net.HttpURLConnection

data class AppUpdateInfo(
    val updateAvailable: Boolean,
    val forceUpdate: Boolean,
    val latestVersionCode: Int,
    val latestVersionName: String,
    val minVersionCode: Int,
    val currentVersionCode: Int,
    val currentVersionName: String,
    val storeUrl: String,
    val message: String,
)

object AppVersion {
    const val STORE_URL = "https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho"
    private const val PREFS = "app_update"
    private const val KEY_DISMISSED_CODE = "dismissed_latest_version_code"

    @Volatile
    var versionCode: Int = 0
        private set

    @Volatile
    var versionName: String = ""
        private set

    fun bind(context: Context) {
        val packageInfo = if (Build.VERSION.SDK_INT >= 33) {
            context.packageManager.getPackageInfo(context.packageName, PackageManager.PackageInfoFlags.of(0))
        } else {
            @Suppress("DEPRECATION")
            context.packageManager.getPackageInfo(context.packageName, 0)
        }
        versionCode = if (Build.VERSION.SDK_INT >= 28) {
            packageInfo.longVersionCode.toInt()
        } else {
            @Suppress("DEPRECATION")
            packageInfo.versionCode
        }
        versionName = packageInfo.versionName.orEmpty()
        ApiClient.appVersionCode = versionCode
        ApiClient.appVersionName = versionName
    }

    fun applyHeaders(conn: HttpURLConnection) {
        if (versionCode > 0) {
            conn.setRequestProperty("X-App-Version-Code", versionCode.toString())
        }
        if (versionName.isNotBlank()) {
            conn.setRequestProperty("X-App-Version-Name", versionName)
        }
    }

    fun dismissedLatestCode(context: Context): Int {
        return context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
            .getInt(KEY_DISMISSED_CODE, 0)
    }

    fun dismissOptionalUpdate(context: Context, latestVersionCode: Int) {
        context.getSharedPreferences(PREFS, Context.MODE_PRIVATE)
            .edit()
            .putInt(KEY_DISMISSED_CODE, latestVersionCode)
            .apply()
    }

    fun openStore(context: Context, storeUrl: String = STORE_URL) {
        val packageName = context.packageName
        val market = Intent(Intent.ACTION_VIEW, Uri.parse("market://details?id=$packageName")).apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        try {
            context.startActivity(market)
        } catch (_: Exception) {
            val fallback = storeUrl.ifBlank { STORE_URL }
            context.startActivity(
                Intent(Intent.ACTION_VIEW, Uri.parse(fallback)).apply {
                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                }
            )
        }
    }
}

object AppUpdateBus {
    var forcePrompt by mutableStateOf<AppUpdateInfo?>(null)
}

object AppUpdateParser {
    fun parse(json: JSONObject, fallbackVersionCode: Int, fallbackVersionName: String): AppUpdateInfo {
        val data = json.optJSONObject("data") ?: json
        return AppUpdateInfo(
            updateAvailable = data.optBoolean("update_available") || json.optBoolean("update_available"),
            forceUpdate = data.optBoolean("force_update") || json.optBoolean("force_update"),
            latestVersionCode = data.optInt("latest_version_code"),
            latestVersionName = data.optString("latest_version_name"),
            minVersionCode = data.optInt("min_version_code"),
            currentVersionCode = data.optInt("current_version_code", fallbackVersionCode),
            currentVersionName = data.optString("current_version_name").ifBlank { fallbackVersionName },
            storeUrl = data.optString("store_url").ifBlank { AppVersion.STORE_URL },
            message = data.optString("message").ifBlank {
                json.optString("message").ifBlank {
                    "Please update The Eternal Echo from the Play Store."
                }
            },
        )
    }

    fun shouldPrompt(info: AppUpdateInfo, dismissedLatestCode: Int): Boolean {
        if (info.forceUpdate) return true
        if (!info.updateAvailable) return false
        return info.latestVersionCode > dismissedLatestCode
    }
}

object AppUpdateChecker {
    suspend fun check(context: Context): AppUpdateInfo? {
        AppVersion.bind(context)
        return try {
            val info = ApiClient.fetchAppUpdate(AppVersion.versionCode, AppVersion.versionName)
            if (info.forceUpdate) {
                AppUpdateBus.forcePrompt = info
            }
            info
        } catch (e: Exception) {
            android.util.Log.w("AppUpdate", "Update check failed: ${e.message}")
            AppUpdateBus.forcePrompt
        }
    }

    fun rememberForceFromResponse(response: String) {
        try {
            val info = AppUpdateParser.parse(JSONObject(response), AppVersion.versionCode, AppVersion.versionName)
            if (info.forceUpdate) {
                AppUpdateBus.forcePrompt = info
            }
        } catch (_: Exception) {
            AppUpdateBus.forcePrompt = AppUpdateInfo(
                updateAvailable = true,
                forceUpdate = true,
                latestVersionCode = 0,
                latestVersionName = "",
                minVersionCode = 0,
                currentVersionCode = AppVersion.versionCode,
                currentVersionName = AppVersion.versionName,
                storeUrl = AppVersion.STORE_URL,
                message = "This version of The Eternal Echo can no longer use the latest server features. Please update from the Play Store to continue.",
            )
        }
    }
}
