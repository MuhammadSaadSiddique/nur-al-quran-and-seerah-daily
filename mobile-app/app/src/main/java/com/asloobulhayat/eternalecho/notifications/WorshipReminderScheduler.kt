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
import com.asloobulhayat.eternalecho.data.DueWorshipReminder
import com.asloobulhayat.eternalecho.data.WorshipReminderStore
import com.asloobulhayat.eternalecho.data.nextWorshipReminder
import com.asloobulhayat.eternalecho.data.worshipReminderStillEnabled
import com.asloobulhayat.eternalecho.util.DeepLinkHelper

/**
 * Azkar, Surah, and personal reminders. Only the next one is scheduled;
 * when it fires, [WorshipReminderReceiver] queues the one after.
 */
object WorshipReminderScheduler {
    const val CHANNEL_ID = "worship_reminders"
    private const val CHANNEL_NAME = "Worship reminders"
    private const val CHANNEL_DESC = "Reminders for azkar, Surah reading, and personal goals"

    const val ACTION_REMIND = "com.asloobulhayat.eternalecho.action.WORSHIP_REMINDER"
    const val EXTRA_ID = "worship_id"
    const val EXTRA_KIND = "worship_kind"
    const val EXTRA_TITLE = "worship_title"
    const val EXTRA_BODY = "worship_body"
    const val EXTRA_PATH = "worship_path"
    const val EXTRA_CUSTOM_ID = "worship_custom_id"
    const val EXTRA_NOTIFY_AT = "worship_notify_at"

    private const val ALARM_REQUEST_CODE = 0xA2A2
    private const val NOTIFICATION_ID_BASE = 0xA2A200
    private const val STALE_AFTER_MILLIS = 45 * 60_000L

    fun createChannel(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val channel = NotificationChannel(CHANNEL_ID, CHANNEL_NAME, NotificationManager.IMPORTANCE_HIGH).apply {
            description = CHANNEL_DESC
            enableVibration(true)
            setShowBadge(true)
        }
        (context.getSystemService(Context.NOTIFICATION_SERVICE) as? NotificationManager)
            ?.createNotificationChannel(channel)
    }

    fun reschedule(context: Context, nowMillis: Long = System.currentTimeMillis()) {
        val app = context.applicationContext
        WorshipReminderStore.init(app)
        val alarms = app.getSystemService(AlarmManager::class.java) ?: return
        val next = nextWorshipReminder(nowMillis, WorshipReminderStore.settings.value)

        if (next == null) {
            existingAlarm(app)?.let {
                alarms.cancel(it)
                it.cancel()
            }
            return
        }

        val intent = Intent(app, WorshipReminderReceiver::class.java).apply {
            action = ACTION_REMIND
            putExtra(EXTRA_ID, next.id)
            putExtra(EXTRA_KIND, next.kind.key)
            putExtra(EXTRA_TITLE, next.title)
            putExtra(EXTRA_BODY, next.body)
            putExtra(EXTRA_PATH, next.deepLinkPath)
            putExtra(EXTRA_CUSTOM_ID, next.customId)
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

    fun show(context: Context, due: DueWorshipReminder, nowMillis: Long = System.currentTimeMillis()) {
        if (nowMillis - due.notifyAtMillis > STALE_AFTER_MILLIS) return
        if (!NotificationHelper.hasNotificationPermission(context)) return
        if (!worshipReminderStillEnabled(WorshipReminderStore.settings.value, due)) return
        createChannel(context)

        val open = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
            action = Intent.ACTION_VIEW
            data = Uri.parse(DeepLinkHelper.getAppSchemeUrl(due.deepLinkPath))
        }
        val notifyId = NOTIFICATION_ID_BASE + (due.id.hashCode() and 0x0FFF)
        val contentIntent = PendingIntent.getActivity(
            context,
            notifyId,
            open,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )

        val notification = NotificationCompat.Builder(context, CHANNEL_ID)
            .setSmallIcon(R.drawable.eternal)
            .setContentTitle(due.title)
            .setContentText(due.body)
            .setStyle(NotificationCompat.BigTextStyle().bigText(due.body))
            .setPriority(NotificationCompat.PRIORITY_HIGH)
            .setCategory(NotificationCompat.CATEGORY_REMINDER)
            .setAutoCancel(true)
            .setContentIntent(contentIntent)
            .setDefaults(NotificationCompat.DEFAULT_ALL)
            .build()

        try {
            NotificationManagerCompat.from(context).notify(notifyId, notification)
        } catch (e: SecurityException) {
            android.util.Log.e("WorshipReminder", "Couldn't post reminder: ${e.message}", e)
        }
    }

    private fun existingAlarm(context: Context): PendingIntent? = PendingIntent.getBroadcast(
        context,
        ALARM_REQUEST_CODE,
        Intent(context, WorshipReminderReceiver::class.java).setAction(ACTION_REMIND),
        PendingIntent.FLAG_NO_CREATE or PendingIntent.FLAG_IMMUTABLE
    )
}
