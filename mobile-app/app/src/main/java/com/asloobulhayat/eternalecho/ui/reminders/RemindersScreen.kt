@file:OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)

package com.asloobulhayat.eternalecho.ui.reminders

import android.Manifest
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.provider.Settings
import android.text.format.DateFormat
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.NotificationsActive
import androidx.compose.material.icons.outlined.NotificationsOff
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.ExtendedFloatingActionButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TimePicker
import androidx.compose.material3.rememberTimePickerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.compose.LifecycleResumeEffect
import com.asloobulhayat.eternalecho.data.ClockReminder
import com.asloobulhayat.eternalecho.data.CustomAlert
import com.asloobulhayat.eternalecho.data.CustomAlertKind
import com.asloobulhayat.eternalecho.data.SalahReminders
import com.asloobulhayat.eternalecho.data.SalahStore
import com.asloobulhayat.eternalecho.data.SurahCatalog
import com.asloobulhayat.eternalecho.data.WorshipReminderSettings
import com.asloobulhayat.eternalecho.data.WorshipReminderStore
import com.asloobulhayat.eternalecho.notifications.NotificationHelper
import com.asloobulhayat.eternalecho.notifications.PrayerReminderScheduler
import com.asloobulhayat.eternalecho.notifications.WorshipReminderScheduler
import com.asloobulhayat.eternalecho.ui.components.EchoCard
import com.asloobulhayat.eternalecho.ui.components.EchoChip
import com.asloobulhayat.eternalecho.ui.components.EchoPrimaryButton
import com.asloobulhayat.eternalecho.ui.components.EchoScreenBackground
import com.asloobulhayat.eternalecho.ui.components.EchoTopBar
import kotlinx.coroutines.launch
import java.util.Calendar

private data class TimeEdit(
    val title: String,
    val hour: Int,
    val minute: Int,
    val onPicked: (Int, Int) -> Unit
)

@Composable
fun RemindersScreen(
    onBackClick: () -> Unit,
    onOpenSalah: () -> Unit,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    remember {
        WorshipReminderStore.init(context)
        SalahStore.init(context)
        com.asloobulhayat.eternalecho.data.AppOpenReminderStore.init(context)
        true
    }
    val snackbar = remember { SnackbarHostState() }
    val scope = rememberCoroutineScope()
    val settings by WorshipReminderStore.settings.collectAsState()
    val salahReminders by SalahStore.reminders.collectAsState()
    val location by SalahStore.location.collectAsState()
    val appOpen by com.asloobulhayat.eternalecho.data.AppOpenReminderStore.state.collectAsState()

    var resumeTick by remember { mutableIntStateOf(0) }
    LifecycleResumeEffect(Unit) {
        resumeTick++
        onPauseOrDispose { }
    }
    val canPost = remember(resumeTick) { NotificationHelper.hasNotificationPermission(context) }
    val onTime = remember(resumeTick) { PrayerReminderScheduler.canScheduleExact(context) }

    var timeEdit by remember { mutableStateOf<TimeEdit?>(null) }
    var editor by remember { mutableStateOf<CustomAlert?>(null) }
    var creating by remember { mutableStateOf(false) }
    var pendingEnable by remember { mutableStateOf<(() -> Unit)?>(null) }

    fun persist(next: WorshipReminderSettings) {
        WorshipReminderStore.setSettings(next)
        WorshipReminderScheduler.reschedule(context)
    }

    fun persistSalah(next: SalahReminders) {
        SalahStore.setReminders(next)
        PrayerReminderScheduler.reschedule(context)
    }

    val permissionLauncher = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
        resumeTick++
        if (granted) pendingEnable?.invoke()
        else scope.launch { snackbar.showSnackbar("Allow notifications for this app to get reminders.") }
        pendingEnable = null
    }

    fun message(text: String) {
        scope.launch { snackbar.showSnackbar(text) }
    }

    fun ensurePermissionThen(block: () -> Unit) {
        when {
            canPost -> block()
            NotificationHelper.needsRuntimePermission(context) -> {
                pendingEnable = block
                permissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
            }
            else -> {
                openAppNotificationSettings(context)
                message("Turn on notifications in settings to keep your journey smooth.")
            }
        }
    }

    Scaffold(
        modifier = modifier,
        containerColor = MaterialTheme.colorScheme.background,
        snackbarHost = { SnackbarHost(snackbar) },
        topBar = {
            EchoTopBar(
                title = "Reminders",
                onBackClick = onBackClick,
                navigationIcon = Icons.AutoMirrored.Filled.ArrowBack
            )
        },
        floatingActionButton = {
            ExtendedFloatingActionButton(
                onClick = {
                    if (settings.custom.size >= WorshipReminderStore.MAX_CUSTOM) {
                        message("You can keep up to ${WorshipReminderStore.MAX_CUSTOM} personal alerts.")
                    } else {
                        creating = true
                        editor = CustomAlert(
                            kind = CustomAlertKind.SURAH,
                            title = "",
                            surahNumber = 36,
                            hour = 20,
                            minute = 0
                        )
                    }
                },
                icon = { Icon(Icons.Default.Add, contentDescription = null) },
                text = { Text("Add alert") }
            )
        }
    ) { padding ->
        EchoScreenBackground(Modifier.padding(padding)) {
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 12.dp, bottom = 96.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                item(key = "intro") {
                    EchoCard {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(
                                if (settings.anyEnabled() || salahReminders.enabled) Icons.Default.NotificationsActive
                                else Icons.Outlined.NotificationsOff,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.primary,
                                modifier = Modifier.size(24.dp)
                            )
                            Column(Modifier.padding(start = 12.dp)) {
                                Text("Daily worship alerts", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                                Text(
                                    "Prayer, azkar, Surah Al-Mulk at night, Surah Al-Kahf on Friday, plus your own Surah or goal reminders.",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                        if (!canPost) {
                            Spacer(Modifier.height(8.dp))
                            Text(
                                "Turn on notifications to keep your journey smooth. Prayer, azkar, Surah, and goal reminders need this permission.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.tertiary
                            )
                            TextButton(onClick = {
                                if (NotificationHelper.needsRuntimePermission(context) && Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                                    permissionLauncher.launch(Manifest.permission.POST_NOTIFICATIONS)
                                } else {
                                    openAppNotificationSettings(context)
                                }
                            }) { Text("Turn on notifications") }
                        } else if (!onTime) {
                            Spacer(Modifier.height(8.dp))
                            Text(
                                "Your phone may delay reminders by a few minutes. Allow alarms for this app to get them on time.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.tertiary
                            )
                            TextButton(onClick = {
                                PrayerReminderScheduler.exactAlarmSettingsIntent(context)?.let {
                                    try { context.startActivity(it) } catch (_: Exception) {}
                                }
                            }) { Text("Allow on-time alarms") }
                        }
                    }
                }

                item(key = "prayer") {
                    EchoCard {
                        ReminderSwitchRow(
                            title = "Prayer times",
                            subtitle = if (salahReminders.enabled) salahSummary(salahReminders, location != null)
                            else "Notify when each adhan begins.",
                            checked = salahReminders.enabled,
                            onCheckedChange = { on ->
                                if (on) ensurePermissionThen { persistSalah(salahReminders.copy(enabled = true)) }
                                else persistSalah(salahReminders.copy(enabled = false))
                            }
                        )
                        TextButton(onClick = onOpenSalah) { Text("Choose salahs and timing") }
                    }
                }

                item(key = "app_open") {
                    EchoCard {
                        ReminderSwitchRow(
                            title = "Come back reminders",
                            subtitle = "If the app stays closed, remind after 3 days, 7 days, then 14, 30, and so on.",
                            checked = appOpen.enabled,
                            onCheckedChange = { on ->
                                if (on) ensurePermissionThen {
                                    com.asloobulhayat.eternalecho.data.AppOpenReminderStore.setEnabled(true)
                                    com.asloobulhayat.eternalecho.notifications.AppOpenReminderScheduler.reschedule(context)
                                } else {
                                    com.asloobulhayat.eternalecho.data.AppOpenReminderStore.setEnabled(false)
                                    com.asloobulhayat.eternalecho.notifications.AppOpenReminderScheduler.reschedule(context)
                                }
                            }
                        )
                    }
                }

                item(key = "azkar_label") {
                    Text("Azkar", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                }
                item(key = "morning") {
                    ClockReminderCard(
                        title = "Morning azkar",
                        subtitle = "After Fajr, start the day with remembrance.",
                        clock = settings.morningAzkar,
                        onToggle = { on ->
                            if (on) ensurePermissionThen { persist(settings.copy(morningAzkar = settings.morningAzkar.copy(enabled = true))) }
                            else persist(settings.copy(morningAzkar = settings.morningAzkar.copy(enabled = false)))
                        },
                        onPickTime = {
                            timeEdit = TimeEdit("Morning azkar", settings.morningAzkar.hour, settings.morningAzkar.minute) { h, m ->
                                persist(settings.copy(morningAzkar = settings.morningAzkar.copy(hour = h, minute = m)))
                            }
                        }
                    )
                }
                item(key = "evening") {
                    ClockReminderCard(
                        title = "Evening azkar",
                        subtitle = "A reminder for the evening remembrances.",
                        clock = settings.eveningAzkar,
                        onToggle = { on ->
                            if (on) ensurePermissionThen { persist(settings.copy(eveningAzkar = settings.eveningAzkar.copy(enabled = true))) }
                            else persist(settings.copy(eveningAzkar = settings.eveningAzkar.copy(enabled = false)))
                        },
                        onPickTime = {
                            timeEdit = TimeEdit("Evening azkar", settings.eveningAzkar.hour, settings.eveningAzkar.minute) { h, m ->
                                persist(settings.copy(eveningAzkar = settings.eveningAzkar.copy(hour = h, minute = m)))
                            }
                        }
                    )
                }
                item(key = "night") {
                    ClockReminderCard(
                        title = "Night azkar",
                        subtitle = "Before sleep, close the day with remembrance.",
                        clock = settings.nightAzkar,
                        onToggle = { on ->
                            if (on) ensurePermissionThen { persist(settings.copy(nightAzkar = settings.nightAzkar.copy(enabled = true))) }
                            else persist(settings.copy(nightAzkar = settings.nightAzkar.copy(enabled = false)))
                        },
                        onPickTime = {
                            timeEdit = TimeEdit("Night azkar", settings.nightAzkar.hour, settings.nightAzkar.minute) { h, m ->
                                persist(settings.copy(nightAzkar = settings.nightAzkar.copy(hour = h, minute = m)))
                            }
                        }
                    )
                }

                item(key = "surah_label") {
                    Text("Surah alerts", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                }
                item(key = "mulk") {
                    ClockReminderCard(
                        title = "Surah Al-Mulk",
                        subtitle = "Nightly reminder to recite Surah Al-Mulk.",
                        clock = settings.surahMulk,
                        onToggle = { on ->
                            if (on) ensurePermissionThen { persist(settings.copy(surahMulk = settings.surahMulk.copy(enabled = true))) }
                            else persist(settings.copy(surahMulk = settings.surahMulk.copy(enabled = false)))
                        },
                        onPickTime = {
                            timeEdit = TimeEdit("Surah Al-Mulk", settings.surahMulk.hour, settings.surahMulk.minute) { h, m ->
                                persist(settings.copy(surahMulk = settings.surahMulk.copy(hour = h, minute = m)))
                            }
                        }
                    )
                }
                item(key = "kahf") {
                    ClockReminderCard(
                        title = "Surah Al-Kahf",
                        subtitle = "Friday reminder to recite Surah Al-Kahf.",
                        clock = settings.surahKahf,
                        onToggle = { on ->
                            if (on) ensurePermissionThen { persist(settings.copy(surahKahf = settings.surahKahf.copy(enabled = true))) }
                            else persist(settings.copy(surahKahf = settings.surahKahf.copy(enabled = false)))
                        },
                        onPickTime = {
                            timeEdit = TimeEdit("Surah Al-Kahf", settings.surahKahf.hour, settings.surahKahf.minute) { h, m ->
                                persist(settings.copy(surahKahf = settings.surahKahf.copy(hour = h, minute = m)))
                            }
                        }
                    )
                }

                item(key = "custom_label") {
                    Text("Your alerts", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold)
                }
                if (settings.custom.isEmpty()) {
                    item(key = "custom_empty") {
                        EchoCard {
                            Text("Add a Surah reminder or a personal goal.", style = MaterialTheme.typography.bodyMedium)
                            Text(
                                "Example: Surah Ya-Sin after Maghrib, or a nightly reading goal.",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                } else {
                    items(settings.custom, key = { it.id }) { alert ->
                        EchoCard(onClick = {
                            creating = false
                            editor = alert
                        }) {
                            ReminderSwitchRow(
                                title = alert.title.ifBlank { alert.defaultTitle() },
                                subtitle = customSubtitle(alert),
                                checked = alert.enabled,
                                onCheckedChange = { on ->
                                    val updated = settings.custom.map { if (it.id == alert.id) it.copy(enabled = on) else it }
                                    if (on) ensurePermissionThen { persist(settings.copy(custom = updated)) }
                                    else persist(settings.copy(custom = updated))
                                }
                            )
                        }
                    }
                }
            }
        }
    }

    timeEdit?.let { edit ->
        TimePickerDialog(
            title = edit.title,
            hour = edit.hour,
            minute = edit.minute,
            onDismiss = { timeEdit = null },
            onConfirm = { h, m ->
                edit.onPicked(h, m)
                timeEdit = null
            }
        )
    }

    editor?.let { draft ->
        CustomAlertSheet(
            initial = draft,
            isNew = creating,
            onDismiss = {
                editor = null
                creating = false
            },
            onSave = { saved ->
                val nextCustom = if (creating) settings.custom + saved.clamped()
                else settings.custom.map { if (it.id == saved.id) saved.clamped() else it }
                ensurePermissionThen { persist(settings.copy(custom = nextCustom)) }
                editor = null
                creating = false
            },
            onDelete = if (creating) null else {
                {
                    persist(settings.copy(custom = settings.custom.filterNot { it.id == draft.id }))
                    editor = null
                }
            }
        )
    }
}

@Composable
private fun ClockReminderCard(
    title: String,
    subtitle: String,
    clock: ClockReminder,
    onToggle: (Boolean) -> Unit,
    onPickTime: () -> Unit
) {
    val context = LocalContext.current
    EchoCard {
        ReminderSwitchRow(
            title = title,
            subtitle = "$subtitle · ${formatClock(context, clock.hour, clock.minute)}",
            checked = clock.enabled,
            onCheckedChange = onToggle
        )
        TextButton(onClick = onPickTime) { Text("Change time") }
    }
}

@Composable
private fun ReminderSwitchRow(
    title: String,
    subtitle: String,
    checked: Boolean,
    onCheckedChange: (Boolean) -> Unit
) {
    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.weight(1f).padding(end = 12.dp)) {
            Text(title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
            Text(subtitle, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
        Switch(checked = checked, onCheckedChange = onCheckedChange)
    }
}

@Composable
private fun TimePickerDialog(
    title: String,
    hour: Int,
    minute: Int,
    onDismiss: () -> Unit,
    onConfirm: (Int, Int) -> Unit
) {
    val context = LocalContext.current
    val state = rememberTimePickerState(
        initialHour = hour,
        initialMinute = minute,
        is24Hour = DateFormat.is24HourFormat(context)
    )
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(title) },
        text = { TimePicker(state = state) },
        confirmButton = {
            TextButton(onClick = { onConfirm(state.hour, state.minute) }) { Text("Save") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Cancel") }
        }
    )
}

@Composable
private fun CustomAlertSheet(
    initial: CustomAlert,
    isNew: Boolean,
    onDismiss: () -> Unit,
    onSave: (CustomAlert) -> Unit,
    onDelete: (() -> Unit)?
) {
    var kind by remember { mutableStateOf(initial.kind) }
    var title by remember { mutableStateOf(initial.title) }
    var surah by remember { mutableIntStateOf(initial.surahNumber ?: 36) }
    var hour by remember { mutableIntStateOf(initial.hour) }
    var minute by remember { mutableIntStateOf(initial.minute) }
    var days by remember { mutableStateOf(initial.days) }
    var query by remember { mutableStateOf("") }
    var pickingTime by remember { mutableStateOf(false) }
    val context = LocalContext.current

    val filtered = remember(query) {
        val q = query.trim()
        SurahCatalog.names.mapIndexed { index, name -> (index + 1) to name }
            .filter { (n, name) ->
                q.isBlank() || name.contains(q, ignoreCase = true) || n.toString() == q
            }
    }

    ModalBottomSheet(onDismissRequest = onDismiss) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 20.dp)
                .padding(bottom = 24.dp)
                .navigationBarsPadding()
                .verticalScroll(rememberScrollState())
        ) {
            Text(
                if (isNew) "New alert" else "Edit alert",
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold
            )
            Spacer(Modifier.height(12.dp))
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                EchoChip("Surah", selected = kind == CustomAlertKind.SURAH, onClick = { kind = CustomAlertKind.SURAH })
                EchoChip("Personal goal", selected = kind == CustomAlertKind.GOAL, onClick = { kind = CustomAlertKind.GOAL })
            }
            Spacer(Modifier.height(12.dp))
            OutlinedTextField(
                value = title,
                onValueChange = { title = it },
                modifier = Modifier.fillMaxWidth(),
                label = { Text(if (kind == CustomAlertKind.GOAL) "Goal" else "Title (optional)") },
                singleLine = true
            )
            if (kind == CustomAlertKind.SURAH) {
                Spacer(Modifier.height(12.dp))
                Text("Surah ${SurahCatalog.label(surah)}", fontWeight = FontWeight.SemiBold)
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = query,
                    onValueChange = { query = it },
                    modifier = Modifier.fillMaxWidth(),
                    label = { Text("Find a Surah") },
                    singleLine = true
                )
                Spacer(Modifier.height(8.dp))
                filtered.take(8).forEach { (n, name) ->
                    Text(
                        "$n. $name",
                        modifier = Modifier
                            .fillMaxWidth()
                            .clickable(role = Role.Button) {
                                surah = n
                                query = ""
                                if (title.isBlank()) title = "Read Surah $name"
                            }
                            .padding(vertical = 8.dp),
                        fontWeight = if (n == surah) FontWeight.Bold else FontWeight.Normal,
                        color = if (n == surah) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface
                    )
                }
            }
            Spacer(Modifier.height(12.dp))
            Text("Time · ${formatClock(context, hour, minute)}", fontWeight = FontWeight.SemiBold)
            TextButton(onClick = { pickingTime = true }) { Text("Change time") }
            Spacer(Modifier.height(8.dp))
            Text("Days", fontWeight = FontWeight.SemiBold)
            Spacer(Modifier.height(6.dp))
            FlowRow(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                EchoChip("Every day", selected = days.isEmpty(), onClick = { days = emptySet() })
                DAY_CHIPS.forEach { (day, label) ->
                    EchoChip(
                        label = label,
                        selected = day in days,
                        onClick = {
                            days = if (day in days) days - day else days + day
                        }
                    )
                }
            }
            Spacer(Modifier.height(16.dp))
            EchoPrimaryButton(
                text = "Save alert",
                enabled = kind == CustomAlertKind.SURAH || title.isNotBlank(),
                onClick = {
                    val resolvedTitle = title.trim().ifBlank {
                        if (kind == CustomAlertKind.SURAH) "Read Surah ${SurahCatalog.name(surah)}" else title
                    }
                    onSave(
                        initial.copy(
                            kind = kind,
                            title = resolvedTitle,
                            surahNumber = if (kind == CustomAlertKind.SURAH) surah else null,
                            hour = hour,
                            minute = minute,
                            days = days,
                            enabled = true
                        )
                    )
                }
            )
            if (onDelete != null) {
                TextButton(onClick = onDelete, modifier = Modifier.align(Alignment.CenterHorizontally)) {
                    Icon(Icons.Default.Delete, contentDescription = null, modifier = Modifier.size(18.dp))
                    Text("Delete alert", modifier = Modifier.padding(start = 6.dp))
                }
            }
        }
    }

    if (pickingTime) {
        TimePickerDialog(
            title = "Alert time",
            hour = hour,
            minute = minute,
            onDismiss = { pickingTime = false },
            onConfirm = { h, m ->
                hour = h
                minute = m
                pickingTime = false
            }
        )
    }
}

private val DAY_CHIPS = listOf(
    Calendar.SUNDAY to "Sun",
    Calendar.MONDAY to "Mon",
    Calendar.TUESDAY to "Tue",
    Calendar.WEDNESDAY to "Wed",
    Calendar.THURSDAY to "Thu",
    Calendar.FRIDAY to "Fri",
    Calendar.SATURDAY to "Sat"
)

private fun customSubtitle(alert: CustomAlert): String {
    val days = if (alert.days.isEmpty()) "Every day" else DAY_CHIPS.filter { it.first in alert.days }.joinToString { it.second }
    val what = when (alert.kind) {
        CustomAlertKind.SURAH -> alert.surahNumber?.let { "Surah ${SurahCatalog.name(it)}" } ?: "Surah"
        CustomAlertKind.GOAL -> "Personal goal"
    }
    return "$what · $days · ${"%02d:%02d".format(alert.hour, alert.minute)}"
}

private fun salahSummary(reminders: SalahReminders, hasLocation: Boolean): String {
    val which = when {
        reminders.prayers.isEmpty() -> "No salah chosen yet"
        reminders.prayers.containsAll(com.asloobulhayat.eternalecho.data.SalahPrayer.DAILY) -> "All five salahs"
        else -> reminders.prayers.joinToString { it.label }
    }
    val whenText = if (reminders.minutesBefore == 0) "at adhan time" else "${reminders.minutesBefore} min before adhan"
    val location = if (hasLocation) "" else " · set location on the Salah page"
    return "$which · $whenText$location"
}

private fun formatClock(context: android.content.Context, hour: Int, minute: Int): String {
    val cal = Calendar.getInstance().apply {
        set(Calendar.HOUR_OF_DAY, hour)
        set(Calendar.MINUTE, minute)
    }
    return DateFormat.getTimeFormat(context).format(cal.time)
}

private fun openAppNotificationSettings(context: android.content.Context) {
    val intent = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
        Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, context.packageName)
    } else {
        Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:${context.packageName}"))
    }
    try {
        context.startActivity(intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
    } catch (_: Exception) {
    }
}
