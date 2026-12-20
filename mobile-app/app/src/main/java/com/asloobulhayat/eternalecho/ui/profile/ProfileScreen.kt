package com.asloobulhayat.eternalecho.ui.profile

import android.content.Intent
import android.widget.Toast
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.ExitToApp
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.CompletedBook
import com.asloobulhayat.eternalecho.data.DailyEngagementStore
import com.asloobulhayat.eternalecho.data.DefaultDataRepository
import com.asloobulhayat.eternalecho.data.LastReadStore
import com.asloobulhayat.eternalecho.data.QuizSubmissionHelper
import com.asloobulhayat.eternalecho.data.StreakData
import com.asloobulhayat.eternalecho.data.UserProfileStats
import com.asloobulhayat.eternalecho.security.SecurePreferences
import com.asloobulhayat.eternalecho.ui.kids.KidsLock
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@Composable
fun ProfileScreen(
    onBack: () -> Unit,
    onSignInClick: () -> Unit,
    onOpenBooks: () -> Unit,
    onOpenLectures: () -> Unit,
    onOpenCircles: () -> Unit,
    onSwitchToChild: () -> Unit,
    onExitChild: () -> Unit,
    onLoggedOut: () -> Unit,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    val prefs = remember { SecurePreferences.getInstance(context) }
    val repository = remember { DefaultDataRepository() }
    val scope = rememberCoroutineScope()
    val scrollState = rememberScrollState()

    val kidsEpoch = KidsLock.sessionEpoch
    val playingAsChild = !prefs.getString("parent_api_token", null).isNullOrBlank()
    val userId = prefs.getInt("user_id", -1)
    val userName = prefs.getString("user_name", "") ?: ""
    val userEmail = prefs.getString("user_email", "") ?: ""
    val apiToken = prefs.getString("api_token", null).orEmpty()
    val isLoggedIn = userId > 0 && apiToken.isNotBlank()

    var userStats by remember { mutableStateOf<UserProfileStats?>(null) }
    var isLoadingStats by remember { mutableStateOf(false) }
    var statsError by remember { mutableStateOf<String?>(null) }
    var isCheckingIn by remember { mutableStateOf(false) }
    var finishedBooks by remember { mutableStateOf<List<CompletedBook>>(emptyList()) }
    var hasPassword by remember { mutableStateOf(prefs.getBoolean("has_password", false)) }

    var showPasswordDialog by remember { mutableStateOf(false) }
    var passwordText by remember { mutableStateOf("") }
    var currentPasswordText by remember { mutableStateOf("") }
    var passwordSaving by remember { mutableStateOf(false) }
    var passwordMessage by remember { mutableStateOf("") }

    var showDeleteDialog by remember { mutableStateOf(false) }
    var isDeletingAccount by remember { mutableStateOf(false) }
    var deleteAccountError by remember { mutableStateOf("") }

    fun clearLocalSession() {
        prefs.remove("user_id")
        prefs.remove("user_name")
        prefs.remove("user_email")
        prefs.remove("api_token")
        prefs.remove("has_password")
        prefs.remove("parent_api_token")
        prefs.remove("parent_user_id")
        prefs.remove("parent_user_name")
        prefs.remove("parent_user_email")
        ApiClient.authToken = null
        DailyEngagementStore.clear()
        LastReadStore.clear()
    }

    fun refreshStats() {
        if (!isLoggedIn || userId <= 0) return
        scope.launch {
            isLoadingStats = true
            statsError = null
            ApiClient.authToken = prefs.getString("api_token", null)
            val result = ApiClient.fetchUserStats(userId)
            isLoadingStats = false
            result.onSuccess { stats ->
                userStats = stats
                hasPassword = stats.hasPassword
                prefs.putBoolean("has_password", stats.hasPassword)
            }.onFailure { err ->
                statsError = err.message ?: "Failed to load stats."
            }
        }
    }

    LaunchedEffect(userId, isLoggedIn, kidsEpoch) {
        if (isLoggedIn && userId > 0) {
            refreshStats()
            finishedBooks = runCatching { ApiClient.fetchCompletedBooks() }.getOrDefault(emptyList())
        }
    }

    Column(modifier = modifier.fillMaxSize()) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 8.dp, vertical = 4.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
            }
            Text("Profile", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
            Spacer(modifier = Modifier.weight(1f))
            if (isLoggedIn) {
                IconButton(onClick = { refreshStats() }) {
                    if (isLoadingStats) {
                        CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
                    } else {
                        Icon(Icons.Default.Refresh, contentDescription = "Refresh Stats")
                    }
                }
            }
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(scrollState)
                .padding(horizontal = 20.dp, vertical = 8.dp)
        ) {
            if (!isLoggedIn) {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(20.dp),
                    colors = CardDefaults.cardColors(
                        containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.4f)
                    )
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(20.dp),
                        horizontalAlignment = Alignment.CenterHorizontally,
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Text("Guest Explorer", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                        Text(
                            text = "Sign in to track your daily spiritual streaks, Quran completion progress, and quiz performance across devices.",
                            style = MaterialTheme.typography.bodySmall,
                            textAlign = TextAlign.Center,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Button(onClick = onSignInClick, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Text("Sign In or Register", fontWeight = FontWeight.Bold)
                        }
                    }
                }
            } else {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(20.dp),
                    colors = CardDefaults.cardColors(
                        containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.6f)
                    )
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(16.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(14.dp)
                    ) {
                        Box(
                            modifier = Modifier
                                .size(52.dp)
                                .clip(CircleShape)
                                .background(MaterialTheme.colorScheme.primary),
                            contentAlignment = Alignment.Center
                        ) {
                            val initial = (userStats?.name?.ifEmpty { userName })?.take(1)?.uppercase() ?: "U"
                            Text(
                                text = initial,
                                color = MaterialTheme.colorScheme.onPrimary,
                                style = MaterialTheme.typography.titleLarge,
                                fontWeight = FontWeight.Black
                            )
                        }
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = (userStats?.name?.takeIf { it.isNotBlank() } ?: userName).ifEmpty { "Wisdom Seeker" },
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                            if (userEmail.isNotEmpty()) {
                                Text(
                                    text = userEmail,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                            }
                            Spacer(modifier = Modifier.height(4.dp))
                            val spiritualLevel = userStats?.spiritualLevel ?: "Novice"
                            val badgeColor = when (spiritualLevel) {
                                "Knowledge Seeker" -> Color(0xFF10B981)
                                "Aspirant" -> Color(0xFFF59E0B)
                                else -> Color(0xFF3B82F6)
                            }
                            Surface(
                                shape = RoundedCornerShape(8.dp),
                                color = badgeColor.copy(alpha = 0.15f),
                                border = BorderStroke(1.dp, badgeColor.copy(alpha = 0.4f))
                            ) {
                                Text(
                                    text = spiritualLevel,
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = badgeColor,
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp)
                                )
                            }
                        }
                    }
                }

                statsError?.let {
                    Spacer(modifier = Modifier.height(12.dp))
                    Text(it, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
                }

                Spacer(modifier = Modifier.height(16.dp))

                val inviteUrl = userStats?.affiliateUrl.orEmpty()
                if (inviteUrl.isNotBlank()) {
                    Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(20.dp)) {
                        Column(
                            modifier = Modifier.padding(16.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Text("Invite friends", fontWeight = FontWeight.Bold)
                            Text(inviteUrl, style = MaterialTheme.typography.bodySmall)
                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                TextButton(onClick = {
                                    val clipboard = context.getSystemService(android.content.Context.CLIPBOARD_SERVICE) as android.content.ClipboardManager
                                    clipboard.setPrimaryClip(android.content.ClipData.newPlainText("invite", inviteUrl))
                                    Toast.makeText(context, "Invite link copied", Toast.LENGTH_SHORT).show()
                                }) { Text("Copy invite link") }
                                TextButton(onClick = {
                                    val send = Intent(Intent.ACTION_SEND).apply {
                                        type = "text/plain"
                                        putExtra(Intent.EXTRA_TEXT, inviteUrl)
                                    }
                                    context.startActivity(Intent.createChooser(send, "Share invite"))
                                }) { Text("Share invite") }
                            }
                        }
                    }
                    Spacer(modifier = Modifier.height(16.dp))
                }

                val streak = userStats?.streak ?: StreakData()
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(20.dp),
                    colors = CardDefaults.cardColors(containerColor = Color(0xFFFEF3C7).copy(alpha = 0.5f)),
                    border = BorderStroke(1.dp, Color(0xFFF59E0B).copy(alpha = 0.5f))
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(16.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text(
                                text = "Daily Spiritual Streak",
                                fontWeight = FontWeight.Bold,
                                style = MaterialTheme.typography.titleSmall,
                                color = Color(0xFFB45309)
                            )
                            Surface(shape = RoundedCornerShape(8.dp), color = Color(0xFFF59E0B).copy(alpha = 0.2f)) {
                                Text(
                                    text = "Best: ${streak.longestStreak}d",
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = Color(0xFFB45309),
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp)
                                )
                            }
                        }
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column {
                                Text(
                                    text = "${streak.currentStreak} Days",
                                    style = MaterialTheme.typography.headlineMedium,
                                    fontWeight = FontWeight.Black,
                                    color = Color(0xFFD97706)
                                )
                                Text(
                                    text = "Consistent daily engagement",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = Color(0xFF92400E)
                                )
                            }
                            if (streak.isActiveToday) {
                                Surface(
                                    shape = RoundedCornerShape(10.dp),
                                    color = Color(0xFFD1FAE5),
                                    border = BorderStroke(1.dp, Color(0xFF10B981))
                                ) {
                                    Text(
                                        text = "Maintained",
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 12.sp,
                                        color = Color(0xFF065F46),
                                        modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp)
                                    )
                                }
                            }
                        }
                        if (!streak.isActiveToday) {
                            Button(
                                onClick = {
                                    if (!isCheckingIn && userId > 0) {
                                        scope.launch {
                                            isCheckingIn = true
                                            val result = ApiClient.checkInDailyStreak(userId)
                                            isCheckingIn = false
                                            result.onSuccess { updatedStreak ->
                                                val oldStats = userStats
                                                if (oldStats != null) {
                                                    userStats = oldStats.copy(streak = updatedStreak)
                                                }
                                                DailyEngagementStore.setStreak(updatedStreak)
                                                Toast.makeText(context, "Daily streak checked in.", Toast.LENGTH_SHORT).show()
                                            }.onFailure { err ->
                                                Toast.makeText(context, err.message ?: "Failed to check in streak.", Toast.LENGTH_SHORT).show()
                                            }
                                        }
                                    }
                                },
                                shape = RoundedCornerShape(12.dp),
                                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFFEA580C)),
                                enabled = !isCheckingIn,
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                if (isCheckingIn) {
                                    CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp, color = Color.White)
                                    Spacer(modifier = Modifier.width(8.dp))
                                }
                                Text("Check-in Today's Streak", fontWeight = FontWeight.Bold, color = Color.White)
                            }
                        }
                    }
                }

                Spacer(modifier = Modifier.height(16.dp))
                Text(
                    text = "Learning Journey",
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.height(8.dp))
                val stats = userStats
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    MetricMiniCard(
                        title = "Surahs Read",
                        value = "${stats?.surahsCompletedCount ?: 0}/114",
                        progress = ((stats?.surahsCompletedCount ?: 0) / 114f).coerceIn(0f, 1f),
                        accentColor = Color(0xFF10B981),
                        modifier = Modifier.weight(1f)
                    )
                    MetricMiniCard(
                        title = "Paras Done",
                        value = "${stats?.parasCompletedCount ?: 0}/30",
                        progress = ((stats?.parasCompletedCount ?: 0) / 30f).coerceIn(0f, 1f),
                        accentColor = Color(0xFF3B82F6),
                        modifier = Modifier.weight(1f)
                    )
                }
                Spacer(modifier = Modifier.height(10.dp))
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    MetricMiniCard(
                        title = "Seerah Read",
                        value = "${stats?.seerahReadCount ?: 0}",
                        subtitle = "Insights",
                        accentColor = Color(0xFF8B5CF6),
                        modifier = Modifier.weight(1f)
                    )
                    MetricMiniCard(
                        title = "History Read",
                        value = "${stats?.quranHistoryReadCount ?: 0}",
                        subtitle = "Articles",
                        accentColor = Color(0xFFF59E0B),
                        modifier = Modifier.weight(1f)
                    )
                }

                Spacer(modifier = Modifier.height(16.dp))
                Text(
                    text = "Books finished",
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.height(8.dp))
                if (finishedBooks.isEmpty()) {
                    Text(
                        text = "Finished books appear here after a review.",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                } else {
                    finishedBooks.forEach { book ->
                        Column(modifier = Modifier.padding(bottom = 8.dp)) {
                            Text(book.title, fontWeight = FontWeight.Bold)
                            Text(
                                text = if (book.completionSource == "already_read") "Already read" else "Finished in the circle",
                                style = MaterialTheme.typography.bodySmall
                            )
                            if (book.review.isNotBlank()) {
                                Text(book.review, style = MaterialTheme.typography.bodySmall)
                            }
                        }
                    }
                }
                TextButton(onClick = onOpenBooks) { Text("Open books") }
                TextButton(onClick = onOpenLectures) { Text("Open lectures") }
                TextButton(onClick = onOpenCircles) { Text("Open circles and family") }

                Spacer(modifier = Modifier.height(8.dp))
                Text(
                    text = "Quiz & Performance",
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.height(8.dp))
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(
                        containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f)
                    )
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(16.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column {
                                Text("Accuracy Rate", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                Text(
                                    text = "${stats?.accuracy ?: 0}%",
                                    style = MaterialTheme.typography.titleLarge,
                                    fontWeight = FontWeight.Black,
                                    color = Color(0xFF10B981)
                                )
                            }
                            Column(horizontalAlignment = Alignment.End) {
                                Text("Total Score", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                Text(
                                    text = "${stats?.totalScore ?: 0} / ${stats?.maxPossibleScore ?: 0}",
                                    style = MaterialTheme.typography.titleMedium,
                                    fontWeight = FontWeight.Bold
                                )
                            }
                        }
                        LinearProgressIndicator(
                            progress = { ((stats?.accuracy ?: 0) / 100f).coerceIn(0f, 1f) },
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(8.dp)
                                .clip(RoundedCornerShape(4.dp)),
                            color = Color(0xFF10B981),
                            trackColor = MaterialTheme.colorScheme.surfaceVariant
                        )
                        stats?.difficulty?.let { diff ->
                            HorizontalDivider(
                                modifier = Modifier.padding(vertical = 4.dp),
                                color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.4f)
                            )
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceEvenly) {
                                DifficultyPill("Easy", "${diff.easy.accuracy}%", "${diff.easy.correct}/${diff.easy.total}", Color(0xFF10B981))
                                DifficultyPill("Medium", "${diff.medium.accuracy}%", "${diff.medium.correct}/${diff.medium.total}", Color(0xFFF59E0B))
                                DifficultyPill("Hard", "${diff.hard.accuracy}%", "${diff.hard.correct}/${diff.hard.total}", Color(0xFFEF4444))
                            }
                        }
                    }
                }

                Spacer(modifier = Modifier.height(20.dp))
                Text(
                    text = "Account",
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.height(8.dp))

                if (playingAsChild) {
                    Card(
                        colors = CardDefaults.cardColors(
                            containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.45f)
                        ),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(14.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Text("Playing as $userName", fontWeight = FontWeight.Bold)
                            Button(onClick = onExitChild, modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                                Text("Back to parent account", fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                } else {
                    Button(
                        onClick = onSwitchToChild,
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(12.dp)
                    ) { Text("Switch to a child") }
                    Spacer(modifier = Modifier.height(8.dp))
                    Button(
                        onClick = { showPasswordDialog = true },
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(12.dp)
                    ) {
                        Icon(Icons.Default.Lock, contentDescription = null, modifier = Modifier.size(16.dp))
                        Spacer(modifier = Modifier.width(8.dp))
                        Text(if (hasPassword) "Change Password" else "Set Password")
                    }
                    Spacer(modifier = Modifier.height(8.dp))
                    Button(
                        onClick = {
                            scope.launch {
                                try { repository.logout() } catch (_: Throwable) {}
                                clearLocalSession()
                                onLoggedOut()
                            }
                        },
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(12.dp)
                    ) {
                        Icon(Icons.AutoMirrored.Filled.ExitToApp, contentDescription = null, modifier = Modifier.size(16.dp))
                        Spacer(modifier = Modifier.width(8.dp))
                        Text("Log Out")
                    }
                    Spacer(modifier = Modifier.height(8.dp))
                    Button(
                        onClick = {
                            deleteAccountError = ""
                            currentPasswordText = ""
                            showDeleteDialog = true
                        },
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(12.dp),
                        colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.error)
                    ) {
                        Icon(Icons.Default.Delete, contentDescription = null, modifier = Modifier.size(16.dp), tint = MaterialTheme.colorScheme.onError)
                        Spacer(modifier = Modifier.width(8.dp))
                        Text("Delete Account", color = MaterialTheme.colorScheme.onError)
                    }
                }
            }
            Spacer(modifier = Modifier.height(24.dp))
        }
    }

    if (showPasswordDialog) {
        val isSetFlow = !hasPassword
        AlertDialog(
            modifier = Modifier.imePadding(),
            onDismissRequest = {
                if (!passwordSaving) {
                    showPasswordDialog = false
                    passwordText = ""
                    currentPasswordText = ""
                    passwordMessage = ""
                }
            },
            title = { Text(if (isSetFlow) "Set Password" else "Change Password", fontWeight = FontWeight.Bold) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                    Text(
                        text = if (isSetFlow) {
                            "Choose a password (minimum 6 characters). You can use it next time you sign in."
                        } else {
                            "Enter your current password and a new password (minimum 6 characters):"
                        },
                        style = MaterialTheme.typography.bodyMedium
                    )
                    if (!isSetFlow) {
                        OutlinedTextField(
                            value = currentPasswordText,
                            onValueChange = { currentPasswordText = it },
                            label = { Text("Current Password") },
                            visualTransformation = PasswordVisualTransformation(),
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                            modifier = Modifier.fillMaxWidth(),
                            enabled = !passwordSaving
                        )
                    }
                    OutlinedTextField(
                        value = passwordText,
                        onValueChange = { passwordText = it },
                        label = { Text(if (isSetFlow) "Password" else "New Password") },
                        visualTransformation = PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        modifier = Modifier.fillMaxWidth(),
                        enabled = !passwordSaving
                    )
                    if (passwordMessage.isNotEmpty()) {
                        Text(
                            text = passwordMessage,
                            color = if (passwordMessage.startsWith("Success")) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error,
                            style = MaterialTheme.typography.bodySmall
                        )
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        if (passwordText.length < 6) {
                            passwordMessage = "Password must be at least 6 characters."
                            return@Button
                        }
                        passwordSaving = true
                        passwordMessage = ""
                        scope.launch {
                            try {
                                val success = if (isSetFlow) {
                                    repository.setPassword(userId, passwordText)
                                } else {
                                    repository.changePassword(userId, passwordText, currentPasswordText)
                                }
                                if (success) {
                                    passwordMessage = if (isSetFlow) "Success! Password set." else "Success! Password updated."
                                    hasPassword = true
                                    prefs.putBoolean("has_password", true)
                                    delay(1000)
                                    showPasswordDialog = false
                                    passwordText = ""
                                    currentPasswordText = ""
                                    passwordMessage = ""
                                } else {
                                    passwordMessage = if (isSetFlow) "Failed to set password." else "Failed to update password."
                                }
                            } catch (t: Throwable) {
                                passwordMessage = t.message ?: if (isSetFlow) "Failed to set password." else "Failed to update password."
                            } finally {
                                passwordSaving = false
                            }
                        }
                    },
                    enabled = !passwordSaving && passwordText.isNotEmpty() && (isSetFlow || currentPasswordText.isNotEmpty())
                ) {
                    Text(if (isSetFlow) "Save" else "Update")
                }
            },
            dismissButton = {
                TextButton(
                    onClick = {
                        showPasswordDialog = false
                        passwordText = ""
                        currentPasswordText = ""
                        passwordMessage = ""
                    },
                    enabled = !passwordSaving
                ) { Text("Cancel") }
            }
        )
    }

    if (showDeleteDialog) {
        AlertDialog(
            modifier = Modifier.imePadding(),
            onDismissRequest = {
                if (!isDeletingAccount) {
                    showDeleteDialog = false
                    deleteAccountError = ""
                }
            },
            title = { Text("Confirm Account Deletion", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.error) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                    Text(
                        "Are you sure you want to permanently delete your account? This action cannot be undone. If you set a password, enter it below to confirm.",
                        style = MaterialTheme.typography.bodyMedium
                    )
                    OutlinedTextField(
                        value = currentPasswordText,
                        onValueChange = { currentPasswordText = it },
                        label = { Text("Current password (if set)") },
                        singleLine = true,
                        visualTransformation = PasswordVisualTransformation(),
                        modifier = Modifier.fillMaxWidth()
                    )
                    if (deleteAccountError.isNotEmpty()) {
                        Text(deleteAccountError, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        isDeletingAccount = true
                        deleteAccountError = ""
                        scope.launch {
                            try {
                                val success = repository.deleteAccount(
                                    userId = userId,
                                    currentPassword = currentPasswordText,
                                    confirmDeletion = currentPasswordText.isBlank()
                                )
                                if (success) {
                                    clearLocalSession()
                                    prefs.remove("completed_quizzes")
                                    QuizSubmissionHelper.clearPendingQuiz(prefs)
                                    showDeleteDialog = false
                                    Toast.makeText(context, "Your account and data have been permanently deleted.", Toast.LENGTH_LONG).show()
                                    onLoggedOut()
                                } else {
                                    deleteAccountError = "Failed to delete account. Please try again."
                                }
                            } catch (t: Throwable) {
                                deleteAccountError = t.message ?: "Failed to delete account."
                            } finally {
                                isDeletingAccount = false
                            }
                        }
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.error),
                    enabled = !isDeletingAccount
                ) { Text("Delete Forever", color = MaterialTheme.colorScheme.onError) }
            },
            dismissButton = {
                TextButton(
                    onClick = {
                        showDeleteDialog = false
                        deleteAccountError = ""
                    },
                    enabled = !isDeletingAccount
                ) { Text("Cancel") }
            }
        )
    }
}

@Composable
private fun MetricMiniCard(
    title: String,
    value: String,
    subtitle: String? = null,
    progress: Float? = null,
    accentColor: Color,
    modifier: Modifier = Modifier
) {
    Card(
        modifier = modifier,
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(12.dp),
            verticalArrangement = Arrangement.spacedBy(4.dp)
        ) {
            Text(title, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant, fontWeight = FontWeight.SemiBold)
            Text(value, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Black, color = accentColor)
            if (progress != null) {
                LinearProgressIndicator(
                    progress = { progress },
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(4.dp)
                        .clip(RoundedCornerShape(2.dp)),
                    color = accentColor,
                    trackColor = MaterialTheme.colorScheme.surfaceVariant
                )
            } else if (subtitle != null) {
                Text(subtitle, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }
    }
}

@Composable
private fun DifficultyPill(label: String, accuracy: String, details: String, color: Color) {
    Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.spacedBy(2.dp)) {
        Text(label, fontSize = 11.sp, fontWeight = FontWeight.Bold, color = color)
        Text(accuracy, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Black)
        Text(details, fontSize = 10.sp, color = MaterialTheme.colorScheme.onSurfaceVariant)
    }
}
