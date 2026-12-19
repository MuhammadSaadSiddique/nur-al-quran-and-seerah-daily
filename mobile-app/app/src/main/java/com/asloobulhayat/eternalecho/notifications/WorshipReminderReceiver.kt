package com.asloobulhayat.eternalecho.notifications

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import com.asloobulhayat.eternalecho.data.DueWorshipReminder
import com.asloobulhayat.eternalecho.data.WorshipReminderKind
import com.asloobulhayat.eternalecho.data.WorshipReminderStore

/**
 * Posts a due worship reminder and queues the next one. Also re-arms after
 * reboot, update, or a clock change.
 */
class WorshipReminderReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        WorshipReminderStore.init(context.applicationContext)
        val now = System.currentTimeMillis()

        if (intent.action == WorshipReminderScheduler.ACTION_REMIND) {
            val kind = WorshipReminderKind.fromKey(intent.getStringExtra(WorshipReminderScheduler.EXTRA_KIND))
            val notifyAt = intent.getLongExtra(WorshipReminderScheduler.EXTRA_NOTIFY_AT, now)
            if (kind != null) {
                val due = DueWorshipReminder(
                    id = intent.getStringExtra(WorshipReminderScheduler.EXTRA_ID) ?: kind.key,
                    kind = kind,
                    title = intent.getStringExtra(WorshipReminderScheduler.EXTRA_TITLE).orEmpty().ifBlank { "Reminder" },
                    body = intent.getStringExtra(WorshipReminderScheduler.EXTRA_BODY).orEmpty(),
                    notifyAtMillis = notifyAt,
                    deepLinkPath = intent.getStringExtra(WorshipReminderScheduler.EXTRA_PATH) ?: "reminders",
                    customId = intent.getStringExtra(WorshipReminderScheduler.EXTRA_CUSTOM_ID)
                )
                WorshipReminderScheduler.show(context, due, now)
            }
            WorshipReminderScheduler.reschedule(context, maxOf(now, notifyAt))
            return
        }

        WorshipReminderScheduler.reschedule(context, now)
    }
}
