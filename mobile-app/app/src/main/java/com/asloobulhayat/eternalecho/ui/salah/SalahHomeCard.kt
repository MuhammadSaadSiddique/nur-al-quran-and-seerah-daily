package com.asloobulhayat.eternalecho.ui.salah

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Mosque
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.asloobulhayat.eternalecho.data.PrayerTimesCalculator
import com.asloobulhayat.eternalecho.data.SalahStore
import com.asloobulhayat.eternalecho.data.minutesUntil
import com.asloobulhayat.eternalecho.data.upcomingSalah
import com.asloobulhayat.eternalecho.ui.components.PressableScale
import com.asloobulhayat.eternalecho.ui.home.HomeThemePalette
import kotlinx.coroutines.delay
import java.util.Calendar

private data class SalahHomeSummary(
    val title: String,
    val detail: String,
    val footnote: String,
    val compact: String,
    val clock: String,
    val nextLine: String,
    val place: String,
)

/** Next salah, shared by the full card and the one-line home shortcut. */
@Composable
private fun rememberSalahHomeSummary(): SalahHomeSummary {
    val context = LocalContext.current
    remember { SalahStore.init(context) }
    val location by SalahStore.location.collectAsState()
    val settings by SalahStore.settings.collectAsState()
    val favorites by SalahStore.favorites.collectAsState()
    val is24 = rememberIs24Hour()

    var now by remember { mutableStateOf(Calendar.getInstance()) }
    LaunchedEffect(Unit) {
        while (true) {
            now = Calendar.getInstance()
            delay(30_000)
        }
    }

    val effective = SalahStore.effectiveSettings(settings, location)
    val dayKey = now.get(Calendar.YEAR) * 1000 + now.get(Calendar.DAY_OF_YEAR)
    val today = remember(location?.latitude, location?.longitude, effective, dayKey) {
        location?.let { PrayerTimesCalculator.calculate(now, it.latitude, it.longitude, effective.method, effective.asrMethod) }
    }
    val nowMinutes = now.get(Calendar.HOUR_OF_DAY) * 60 + now.get(Calendar.MINUTE)
    val isFriday = now.get(Calendar.DAY_OF_WEEK) == Calendar.FRIDAY

    return if (today == null) {
        SalahHomeSummary(
            title = "Salah Times",
            detail = "Find the nearest mosque and its jama'ah times",
            footnote = "Add your mosque as sadaqah jariyah",
            compact = "Salah times",
            clock = "",
            nextLine = "Find the nearest mosque",
            place = "Add your mosque",
        )
    } else {
        val next = upcomingSalah(today, nowMinutes, isFriday, favorites)
        val target = next.jamaah ?: next.adhan
        val what = if (next.jamaah != null) "Jama'ah" else "Adhan"
        val mosque = next.mosque?.name ?: "nearest mosque"
        val countdown = formatCountdown(minutesUntil(nowMinutes, target))
        SalahHomeSummary(
            title = "Next: ${next.prayer.label}",
            detail = "$what ${displayTime(target, is24)} · in $countdown",
            footnote = next.mosque?.name ?: "Tap to choose your mosque for each salah",
            compact = "${next.prayer.label} · ${displayTime(target, is24)} · $mosque",
            clock = displayTime(target, is24),
            nextLine = "Next: ${next.prayer.label} in $countdown",
            place = next.mosque?.name ?: "Choose a mosque",
        )
    }
}

/** Home shortcut: the next salah and its jama'ah at the worshipper's mosque. */
@Composable
fun SalahHomeCard(palette: HomeThemePalette, onClick: () -> Unit, modifier: Modifier = Modifier) {
    val summary = rememberSalahHomeSummary()

    PressableScale(onClick = onClick, modifier = modifier.fillMaxWidth()) {
        Card(
            shape = RoundedCornerShape(18.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth()
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                modifier = Modifier.padding(horizontal = 14.dp, vertical = 14.dp)
            ) {
                Box(
                    contentAlignment = Alignment.Center,
                    modifier = Modifier
                        .size(44.dp)
                        .clip(CircleShape)
                        .background(palette.actionButtonBg)
                ) {
                    Icon(Icons.Default.Mosque, contentDescription = null, tint = palette.primaryAccent)
                }
                Column(
                    modifier = Modifier
                        .weight(1f)
                        .padding(horizontal = 12.dp)
                ) {
                    Text(summary.title, color = palette.textPrimary, fontWeight = FontWeight.Bold, fontSize = 15.sp)
                    Text(summary.detail, color = palette.textSecondary, fontSize = 12.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    Text(summary.footnote, color = palette.textMuted, fontSize = 11.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                }
                Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = "Open Salah Times", tint = palette.textMuted)
            }
        }
    }
}

/** Half-width home card: next salah, its clock time, and the mosque. */
@Composable
fun SalahHomeSpotlight(palette: HomeThemePalette, onClick: () -> Unit, modifier: Modifier = Modifier) {
    val summary = rememberSalahHomeSummary()

    PressableScale(onClick = onClick, modifier = modifier) {
        Card(
            shape = RoundedCornerShape(16.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(12.dp),
                verticalArrangement = Arrangement.spacedBy(6.dp)
            ) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = "Salah Times",
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 13.sp,
                        modifier = Modifier.weight(1f)
                    )
                    Icon(
                        imageVector = Icons.Default.Mosque,
                        contentDescription = null,
                        tint = palette.goldAccent,
                        modifier = Modifier.size(22.dp)
                    )
                }
                Text(
                    text = summary.nextLine,
                    color = palette.textMuted,
                    fontSize = 11.sp,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis
                )
                if (summary.clock.isNotBlank()) {
                    Text(
                        text = summary.clock,
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 22.sp
                    )
                }
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(
                        imageVector = Icons.Default.LocationOn,
                        contentDescription = null,
                        tint = palette.textMuted,
                        modifier = Modifier.size(12.dp)
                    )
                    Text(
                        text = summary.place,
                        color = palette.textSecondary,
                        fontSize = 11.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.padding(start = 2.dp)
                    )
                }
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = "View schedule",
                    color = palette.primaryAccent,
                    fontWeight = FontWeight.SemiBold,
                    fontSize = 12.sp
                )
            }
        }
    }
}

/** One-line home shortcut for the same next-salah summary as [SalahHomeCard]. */
@Composable
fun SalahHomeLine(palette: HomeThemePalette, onClick: () -> Unit, modifier: Modifier = Modifier) {
    val summary = rememberSalahHomeSummary()

    PressableScale(onClick = onClick, modifier = modifier.fillMaxWidth()) {
        Card(
            shape = RoundedCornerShape(14.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth()
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 12.dp, vertical = 10.dp)
            ) {
                Icon(
                    imageVector = Icons.Default.Mosque,
                    contentDescription = null,
                    tint = palette.primaryAccent,
                    modifier = Modifier.size(18.dp)
                )
                Text(
                    text = summary.compact,
                    color = palette.textPrimary,
                    fontSize = 13.sp,
                    fontWeight = FontWeight.Medium,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                    modifier = Modifier
                        .weight(1f)
                        .padding(horizontal = 8.dp)
                )
                Icon(
                    imageVector = Icons.AutoMirrored.Filled.KeyboardArrowRight,
                    contentDescription = "Open Salah Times",
                    tint = palette.textMuted,
                    modifier = Modifier.size(18.dp)
                )
            }
        }
    }
}
