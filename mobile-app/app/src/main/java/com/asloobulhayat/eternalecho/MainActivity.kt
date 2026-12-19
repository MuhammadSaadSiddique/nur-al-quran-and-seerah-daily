package com.asloobulhayat.eternalecho

import android.content.Intent
import android.graphics.Color
import android.net.Uri
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import com.asloobulhayat.eternalecho.notifications.EternalEchoMessagingService
import com.asloobulhayat.eternalecho.notifications.NotificationHelper
import com.asloobulhayat.eternalecho.notifications.NotificationRepository
import com.asloobulhayat.eternalecho.notifications.NotificationSyncWorker
import com.asloobulhayat.eternalecho.security.AppSecurity
import com.asloobulhayat.eternalecho.theme.EternalEchoMobileTheme
import com.asloobulhayat.eternalecho.util.DeepLinkDestination
import com.asloobulhayat.eternalecho.util.BrowserHelper
import com.asloobulhayat.eternalecho.util.DeepLinkHelper
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.semantics.semantics
import androidx.compose.ui.semantics.testTagsAsResourceId

class MainActivity : ComponentActivity() {

  private var currentDeepLink by mutableStateOf<DeepLinkDestination?>(null)
  private var announcementsRequest by mutableIntStateOf(0)

  override fun onCreate(savedInstanceState: Bundle?) {
    super.onCreate(savedInstanceState)
    // Avoid a Compose runtime crash when an AndroidView such as the mosque map
    // is added or removed and focus search walks beyond the current list.
    @OptIn(ExperimentalComposeUiApi::class)
    androidx.compose.ui.ComposeUiFlags.isBypassUnfocusableComposeViewEnabled = false
    // Transparent bars on every API. The default nav-bar scrim only disappears on Android 15+.
    enableEdgeToEdge(
      statusBarStyle = SystemBarStyle.auto(Color.TRANSPARENT, Color.TRANSPARENT),
      navigationBarStyle = SystemBarStyle.auto(Color.TRANSPARENT, Color.TRANSPARENT)
    )

    // Allow user for screenshot and screen recording across the app
    AppSecurity.disableScreenSecurity(this)

    // Parse deep link or notification tap extras from launch intent
    handleIncomingIntent(intent)

    // Initialize notification channels, FCM token registration & background sync worker
    NotificationHelper.createNotificationChannel(this)
    EternalEchoMessagingService.registerCurrentFcmToken(this)
    NotificationSyncWorker.schedulePeriodicSync(this)

    // Home asks first, with a reason, then requests permission if the user agrees.
    if (NotificationHelper.hasNotificationPermission(this)) {
      NotificationSyncWorker.triggerImmediateSync(this)
    }

    // Restore Sanctum token before any Compose/API work (daily engagement, streaks, etc.).
    val savedToken = com.asloobulhayat.eternalecho.security.SecurePreferences
      .getInstance(this)
      .getString("api_token", null)
    com.asloobulhayat.eternalecho.data.ApiClient.authToken = savedToken
    com.asloobulhayat.eternalecho.data.AppVersion.bind(this)
    com.asloobulhayat.eternalecho.data.DailyEngagementStore.init(this)
    com.asloobulhayat.eternalecho.data.LastReadStore.init(this)
    com.asloobulhayat.eternalecho.data.SalahStore.init(this)
    com.asloobulhayat.eternalecho.data.WorshipReminderStore.init(this)
    com.asloobulhayat.eternalecho.data.AppOpenReminderStore.init(this)
    com.asloobulhayat.eternalecho.notifications.PrayerReminderScheduler.reschedule(this)
    com.asloobulhayat.eternalecho.notifications.WorshipReminderScheduler.reschedule(this)
    com.asloobulhayat.eternalecho.notifications.WorshipReminderScheduler.createChannel(this)
    com.asloobulhayat.eternalecho.notifications.AppOpenReminderScheduler.createChannel(this)
    com.asloobulhayat.eternalecho.notifications.AppOpenReminderScheduler.onAppOpened(this)

    setContent {
      EternalEchoMobileTheme {
        Surface(
          modifier = Modifier
            .fillMaxSize()
            .semantics {
              @OptIn(ExperimentalComposeUiApi::class)
              testTagsAsResourceId = true
            },
          color = MaterialTheme.colorScheme.background
        ) {
          MainNavigation(
            deepLinkDestination = currentDeepLink,
            onDeepLinkHandled = { currentDeepLink = null },
            announcementsRequest = announcementsRequest
          )
        }
      }
    }
  }

  override fun onResume() {
    super.onResume()
    com.asloobulhayat.eternalecho.notifications.AppOpenReminderScheduler.onAppOpened(this)
  }

  override fun onNewIntent(intent: Intent) {
    super.onNewIntent(intent)
    setIntent(intent)
    handleIncomingIntent(intent)
    com.asloobulhayat.eternalecho.notifications.AppOpenReminderScheduler.onAppOpened(this)
  }

  private fun handleIncomingIntent(intent: Intent?) {
    if (intent == null) return

    // Mark notification as read if opened from system notification or FCM data payload
    val notificationId = intent.getLongExtra("EXTRA_NOTIFICATION_ID", -1L).takeIf { it > 0 }
      ?: intent.getStringExtra("notification_id")?.toLongOrNull()
    if (notificationId != null && notificationId > 0) {
      NotificationRepository.getInstance(this).markAsRead(notificationId)
    }

    if (intent.getBooleanExtra("EXTRA_SHOW_ANNOUNCEMENTS", false)) {
      announcementsRequest += 1
    }

    // Parse deep link from intent URI or notification action URL
    val actionUrl = intent.getStringExtra("EXTRA_ACTION_URL")
      ?: intent.getStringExtra("action_url")
    val targetUri = intent.data ?: actionUrl?.takeIf { it.isNotBlank() }?.let { Uri.parse(it) }
    val destination = targetUri?.let { DeepLinkHelper.parse(it) }
    if (destination != null) {
      currentDeepLink = destination
    } else {
      val external = DeepLinkHelper.externalWebUrl(actionUrl ?: targetUri?.toString())
      // Must go to a browser explicitly: we're a verified App Link for every path on our domain,
      // so a plain ACTION_VIEW for an unmapped page lands back here and loops forever.
      if (!external.isNullOrBlank()) {
        BrowserHelper.open(this, external)
      }
    }
  }
}
