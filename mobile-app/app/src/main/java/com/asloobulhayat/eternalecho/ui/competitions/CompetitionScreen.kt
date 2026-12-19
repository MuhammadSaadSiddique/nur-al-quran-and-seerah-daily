package com.asloobulhayat.eternalecho.ui.competitions

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.widget.Toast
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.asloobulhayat.eternalecho.data.CompetitionSnapshot
import com.asloobulhayat.eternalecho.data.DefaultDataRepository
import com.asloobulhayat.eternalecho.ui.components.EchoTopBar
import com.asloobulhayat.eternalecho.util.BrowserHelper

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CompetitionScreen(
    slug: String? = null,
    onBack: () -> Unit,
    onOpenTask: (String) -> Unit = {},
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    val repository = remember { DefaultDataRepository() }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var snapshot by remember { mutableStateOf<CompetitionSnapshot?>(null) }
    var inviteUrl by remember { mutableStateOf("") }

    LaunchedEffect(slug) {
        loading = true
        error = null
        val result = repository.getCompetitionCurrent(slug)
        snapshot = result.getOrNull()
        error = result.exceptionOrNull()?.message
        loading = false
        val userId = com.asloobulhayat.eternalecho.security.SecurePreferences.getInstance(context).getInt("user_id", -1)
        if (userId > 0) {
            inviteUrl = com.asloobulhayat.eternalecho.data.ApiClient.fetchUserStats(userId).getOrNull()?.affiliateUrl.orEmpty()
        }
    }

    Scaffold(
        modifier = modifier.fillMaxSize(),
        topBar = {
            EchoTopBar(
                title = snapshot?.title ?: "Competition",
                onBackClick = onBack,
                navigationIcon = Icons.Default.ArrowBack
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            when {
                loading -> {
                    CircularProgressIndicator(modifier = Modifier.align(Alignment.CenterHorizontally))
                }
                error != null && snapshot == null -> {
                    Text(error ?: "Unable to load competition.", color = MaterialTheme.colorScheme.error)
                }
                snapshot != null -> {
                    val data = snapshot!!
                    val progress = data.progress
                    Text(data.status, style = MaterialTheme.typography.labelLarge, color = MaterialTheme.colorScheme.primary)
                    Text(data.title, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                    if (data.startsAt.isNotBlank() && data.endsAt.isNotBlank()) {
                        Text("${data.startsAt.take(10)} – ${data.endsAt.take(10)}", style = MaterialTheme.typography.bodySmall)
                    }
                    Text(
                        data.scoringNote.ifBlank {
                            "Only points earned from the start date through the end date count. Reach ${progress.unlockPoints} points and a ${progress.unlockStreakDays}-day streak to unlock the ${progress.rewardTitle.ifBlank { "season planner" }}."
                        },
                        style = MaterialTheme.typography.bodyMedium
                    )
                    if (data.isUpcoming) {
                        Text(
                            "Your progress stays at 0 until the start date.",
                            style = MaterialTheme.typography.bodySmall,
                            fontWeight = FontWeight.Bold
                        )
                    }

                    Card(shape = RoundedCornerShape(20.dp), colors = CardDefaults.cardColors()) {
                        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text("Your progress", fontWeight = FontWeight.Bold)
                            Text("${progress.points} points", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Black)
                            if (data.rank > 0) {
                                Text("Rank ${data.rank}")
                            }
                            Text("Points ${progress.points} / ${progress.unlockPoints}")
                            LinearProgressIndicator(
                                progress = { (progress.points.toFloat() / progress.unlockPoints.coerceAtLeast(1)).coerceIn(0f, 1f) },
                                modifier = Modifier.fillMaxWidth()
                            )
                            Text("Streak ${progress.streakDays} / ${progress.unlockStreakDays} days")
                            LinearProgressIndicator(
                                progress = { (progress.streakDays.toFloat() / progress.unlockStreakDays.coerceAtLeast(1)).coerceIn(0f, 1f) },
                                modifier = Modifier.fillMaxWidth()
                            )
                        }
                    }

                    Card(shape = RoundedCornerShape(20.dp)) {
                        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text(progress.rewardTitle.ifBlank { "Season planner" }, fontWeight = FontWeight.Bold)
                            when {
                                progress.unlocked && progress.rewardReady -> {
                                    Text("You unlocked the planner.")
                                    progress.rewardUrl?.let { url ->
                                        Button(onClick = { BrowserHelper.open(context, url) }) {
                                            Text("Open planner website")
                                        }
                                    }
                                    progress.promoCode?.let { code ->
                                        Row(
                                            modifier = Modifier.fillMaxWidth(),
                                            horizontalArrangement = Arrangement.SpaceBetween,
                                            verticalAlignment = Alignment.CenterVertically
                                        ) {
                                            Text(code, fontWeight = FontWeight.Black)
                                            TextButton(onClick = { copyText(context, code, "Promo code copied") }) {
                                                Text("Copy")
                                            }
                                        }
                                    }
                                }
                                progress.unlocked -> Text("You unlocked the planner. The website link and promo code are coming soon.")
                                else -> Text("Keep contributing, reviewing, inviting, and checking in to unlock the planner link and promo code.")
                            }
                        }
                    }

                    if (inviteUrl.isNotBlank()) {
                        Card(shape = RoundedCornerShape(20.dp)) {
                            Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                                Text("Invite friends", fontWeight = FontWeight.Bold)
                                Text("Each new signup with your link earns competition points while this season is live.")
                                Text(inviteUrl, style = MaterialTheme.typography.bodySmall)
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    TextButton(onClick = { copyText(context, inviteUrl, "Invite link copied") }) {
                                        Text("Copy invite link")
                                    }
                                    TextButton(onClick = { shareText(context, inviteUrl) }) {
                                        Text("Share invite")
                                    }
                                }
                            }
                        }
                    }

                    Card(shape = RoundedCornerShape(20.dp)) {
                        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text("How to earn points", fontWeight = FontWeight.Bold)
                            data.scoring.forEach { item ->
                                Row(
                                    Modifier
                                        .fillMaxWidth()
                                        .clickable {
                                            if (item.key == "affiliate_signup" && inviteUrl.isNotBlank()) {
                                                shareText(context, inviteUrl)
                                            } else {
                                                onOpenTask(item.key)
                                            }
                                        }
                                        .padding(vertical = 4.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween
                                ) {
                                    Text(item.action, modifier = Modifier.weight(1f), style = MaterialTheme.typography.bodySmall)
                                    Text(item.points, fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                    }

                    Card(shape = RoundedCornerShape(20.dp)) {
                        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text("Top 10", fontWeight = FontWeight.Bold)
                            if (data.leaderboard.isEmpty()) {
                                Text("No scores yet. Be the first to take part.")
                            } else {
                                data.leaderboard.forEach { row ->
                                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                        Text("${row.rank}. ${row.name}")
                                        Text("${row.points}", fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }
                    Spacer(Modifier.height(12.dp))
                }
            }
        }
    }
}

private fun copyText(context: Context, value: String, message: String) {
    val clipboard = context.getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager
    clipboard.setPrimaryClip(ClipData.newPlainText("competition", value))
    Toast.makeText(context, message, Toast.LENGTH_SHORT).show()
}

private fun shareText(context: Context, value: String) {
    val send = Intent(Intent.ACTION_SEND).apply {
        type = "text/plain"
        putExtra(Intent.EXTRA_TEXT, value)
    }
    context.startActivity(Intent.createChooser(send, "Share invite"))
}
