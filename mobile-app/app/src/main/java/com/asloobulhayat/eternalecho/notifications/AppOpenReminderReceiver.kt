package com.asloobulhayat.eternalecho.notifications

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import com.asloobulhayat.eternalecho.data.AppOpenReminderStore
import com.asloobulhayat.eternalecho.data.DueAppOpenReminder

class AppOpenReminderReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        AppOpenReminderStore.init(context.applicationContext)
        val now = System.currentTimeMillis()

        if (intent.action == AppOpenReminderScheduler.ACTION_REMIND) {
            val stage = intent.getIntExtra(AppOpenReminderScheduler.EXTRA_STAGE, 0)
            val days = intent.getIntExtra(AppOpenReminderScheduler.EXTRA_DAYS, 3)
            val notifyAt = intent.getLongExtra(AppOpenReminderScheduler.EXTRA_NOTIFY_AT, now)
            val due = DueAppOpenReminder(stage, days, notifyAt)
            val lastOpened = AppOpenReminderStore.state.value.lastOpenedAtMillis
            val stillAway = lastOpened <= 0L || now - lastOpened >= days * 24L * 60 * 60 * 1000 - 60_000L
            if (stillAway) {
                AppOpenReminderScheduler.show(context, due, now)
                AppOpenReminderStore.markStageSent(stage)
            }
            AppOpenReminderScheduler.reschedule(context, now)
            return
        }

        AppOpenReminderScheduler.reschedule(context, now)
    }
}
