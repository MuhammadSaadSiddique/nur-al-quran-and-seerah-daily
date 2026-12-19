package com.asloobulhayat.eternalecho.notifications

import android.app.AlarmManager
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import androidx.core.app.NotificationCompat
import androidx.core.app.NotificationManagerCompat
import com.asloobulhayat.eternalecho.MainActivity
import com.asloobulhayat.eternalecho.R
import com.asloobulhayat.eternalecho.data.AppOpenReminderStore
import com.asloobulhayat.eternalecho.data.DueAppOpenReminder
import com.asloobulhayat.eternalecho.data.appOpenReminderCopy
import com.asloobulhayat.eternalecho.data.nextAppOpenReminder
import com.asloobulhayat.eternalecho.util.DeepLinkHelper

/**
 * Come-back reminders after 3 days, 7 days, and later gaps without opening the app.
 * Opening the app resets the count.
 */
object AppOpenReminderScheduler {
    const val CHANNEL_ID = "app_open_reminders"
    private const val CHANNEL_NAME = "Come back reminders"
    private const val CHANNEL_DESC = "A reminder if the app has not been opened for a few days"

    const val ACTION_REMIND = "com.asloobulhayat.eternalecho.action.APP_OPEN_REMINDER"
    const val EXTRA_STAGE = "app_open_stage"
    const val EXTRA_DAYS = "app_open_days"
    const val EXTRA_NOTIFY_AT = "app_open_notify_at"

    private const val ALARM_REQUEST_CODE = 0x0A0E
    private const val NOTIFICATION_ID = 0x0A0E00
    private const val STALE_AFTER_MILLIS = 36 * 60 * 60_000L

    fun createChannel(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val channel = NotificationChannel(CHANNEL_ID, CHANNEL_NAME, NotificationManager.IMPORTANCE_DEFAULT).apply {
            description = CHANNEL_DESC
            enableVibration(true)
        }
        (context.getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager)
            ?.createNotificationChannel(channel)
    }

    fun onAppOpened(context: Context, nowMillis: Long = System.currentTimeMillis()) {
        val app = context.applicationContext
        AppOpenReminderStore.init(app)
        AppOpenReminderStore.markOpened(nowMillis)
        reschedule(app, nowMillis)
    }

    fun reschedule(context: Context, nowMillis: Long = System.currentTimeMillis()) {
        val app = context.applicationContext
        AppOpenReminderStore.init(app)
        val alarms = app.getSystemService(AlarmManager::class.java) ?: return
        val next = nextAppOpenReminder(nowMillis, AppOpenReminderStore.state.value)

        if (next == null) {
            existingAlarm(app)?.let {
                alarms.cancel(it)
                it.cancel()
            }
            return
        }

        val intent = Intent(app, AppOpenReminderReceiver::class.java).apply {
            action = ACTION_REMIND
            putExtra(EXTRA_STAGE, next.stage)
            putExtra(EXTRA_DAYS, next.daysAway)
            putExtra(EXTRA_NOTIFY_AT, next.notifyAtMillis)
        }
        val pending = PendingIntent.getBroadcast(
            app,
            ALARM_REQUEST_CODE,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        try {
            if (PrayerReminderScheduler.canScheduleExact(app)) {
                alarms.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, next.notifyAtMillis, pending)
            } else {
                alarms.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, next.notifyAtMillis, pending)
            }
        } catch (_: SecurityException) {
            alarms.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, next.notifyAtMillis, pending)
        }
    }

    fun show(context: Context, due: DueAppOpenReminder, nowMillis: Long = System.currentTimeMillis()) {
        if (nowMillis - due.notifyAtMillis > STALE_AFTER_MILLIS) return
        if (!NotificationHelper.hasNotificationPermission(context)) return
        if (!AppOpenReminderStore.state.value.enabled) return
        createChannel(context)

        val (title, body) = appOpenReminderCopy(due.daysAway)
        val open = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
            action = Intent.ACTION_VIEW
            data = Uri.parse(DeepLinkHelper.getAppSchemeUrl("home"))
        }
        val contentIntent = PendingIntent.getActivity(
            context,
            NOTIFICATION_ID,
            open,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val notification = NotificationCompat.Builder(context, CHANNEL_ID)
            .setSmallIcon(R.drawable.eternal)
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(body))
            .setPriority(NotificationCompat.PRIORITY_DEFAULT)
            .setCategory(NotificationCompat.CATEGORY_REMINDER)
            .setAutoCancel(true)
            .setContentIntent(contentIntent)
            .setDefaults(NotificationCompat.DEFAULT_ALL)
            .build()
        try {
            NotificationManagerCompat.from(context).notify(NOTIFICATION_ID, notification)
        } catch (e: SecurityException) {
            android.util.Log.e("AppOpenReminder", "Couldn't post come-back reminder: ${e.message}", e)
        }
    }

    private fun existingAlarm(context: Context): PendingIntent? = PendingIntent.getBroadcast(
        context,
        ALARM_REQUEST_CODE,
        Intent(context, AppOpenReminderReceiver::class.java).setAction(ACTION_REMIND),
        PendingIntent.FLAG_NO_CREATE or PendingIntent.FLAG_IMMUTABLE
    )
}
