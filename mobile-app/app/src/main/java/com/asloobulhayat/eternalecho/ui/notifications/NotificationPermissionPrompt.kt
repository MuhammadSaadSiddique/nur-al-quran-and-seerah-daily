package com.asloobulhayat.eternalecho.ui.notifications

import android.Manifest
import android.app.Activity
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.Settings
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.compose.LifecycleResumeEffect
import com.asloobulhayat.eternalecho.notifications.EternalEchoMessagingService
import com.asloobulhayat.eternalecho.notifications.NotificationHelper
import com.asloobulhayat.eternalecho.notifications.NotificationSyncWorker
import com.asloobulhayat.eternalecho.security.SecurePreferences
import com.asloobulhayat.eternalecho.ui.home.HomeThemePalette
import com.asloobulhayat.eternalecho.ui.kids.KidsLock

private const val DISMISS_KEY = "notification_ask_dismissed_at"
private const val DISMISS_FOR_MILLIS = 3L * 24 * 60 * 60 * 1000

@Composable
fun NotificationPermissionPrompt(
    palette: HomeThemePalette,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    if (KidsLock.active(context)) return

    val prefs = remember { SecurePreferences.getInstance(context) }
    var resumeTick by remember { mutableIntStateOf(0) }
    var dismissedAt by remember { mutableStateOf(prefs.getLong(DISMISS_KEY, 0L)) }
    LifecycleResumeEffect(Unit) {
        resumeTick++
        onPauseOrDispose { }
    }

    val allowed = remember(resumeTick) { NotificationHelper.hasNotificationPermission(context) }
    val recentlyDismissed = dismissedAt > 0L && System.currentTimeMillis() - dismissedAt < DISMISS_FOR_MILLIS
    if (allowed || recentlyDismissed) return

    val permissionLauncher = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
        resumeTick++
        if (granted) {
            EternalEchoMessagingService.registerCurrentFcmToken(context)
            NotificationSyncWorker.triggerImmediateSync(context)
        }
    }

    fun turnOn() {
        if (NotificationHelper.needsRuntimePermission(context)) {
            permissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
        } else {
            openNotificationSettings(context)
        }
    }

    Card(
        modifier = modifier
            .fillMaxWidth()
            .padding(bottom = 14.dp),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = palette.cardBg),
        border = androidx.compose.foundation.BorderStroke(1.dp, palette.cardBorder)
    ) {
        Column(Modifier.padding(14.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(
                    Icons.Default.Notifications,
                    contentDescription = null,
                    tint = palette.primaryAccent,
                    modifier = Modifier.size(22.dp)
                )
                Text(
                    "Turn on notifications",
                    color = palette.textPrimary,
                    fontWeight = FontWeight.Bold,
                    fontSize = 15.sp,
                    modifier = Modifier.padding(start = 8.dp)
                )
            }
            Spacer(Modifier.height(6.dp))
            Text(
                "Keep your journey smooth. Allow notifications for prayer times, azkar, Surah reminders, personal goals, and a gentle reminder if you have been away for a few days.",
                color = palette.textMuted,
                fontSize = 13.sp
            )
            Spacer(Modifier.height(10.dp))
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Button(onClick = { turnOn() }) {
                    Text("Turn on")
                }
                TextButton(onClick = {
                    val now = System.currentTimeMillis()
                    prefs.putLong(DISMISS_KEY, now)
                    dismissedAt = now
                }) {
                    Text("Not now", color = palette.textSecondary)
                }
            }
        }
    }
}

fun openNotificationSettings(context: Context) {
    val intent = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
        Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, context.packageName)
    } else {
        Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:${context.packageName}"))
    }
    if (context !is Activity) intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    try {
        context.startActivity(intent)
    } catch (_: Exception) {
    }
}
