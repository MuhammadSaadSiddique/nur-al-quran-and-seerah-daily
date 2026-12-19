package com.asloobulhayat.eternalecho.ui.home

import android.content.ClipData
import android.content.ClipboardManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import androidx.compose.animation.core.animateFloatAsState
import androidx.compose.animation.core.tween
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Canvas
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.automirrored.filled.KeyboardArrowRight
import androidx.compose.material.icons.automirrored.filled.MenuBook
import androidx.compose.material.icons.filled.Bookmark
import androidx.compose.material.icons.filled.Check
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Headphones
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.LibraryBooks
import androidx.compose.material.icons.filled.LocalFireDepartment
import androidx.compose.material.icons.filled.Mosque
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Share
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.VolunteerActivism
import androidx.compose.material.icons.filled.WorkspacePremium
import androidx.compose.material.icons.outlined.Chat
import androidx.compose.material.icons.outlined.Quiz
import androidx.compose.material.icons.outlined.Star
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.platform.LocalSoftwareKeyboardController
import androidx.compose.ui.text.input.ImeAction
import com.asloobulhayat.eternalecho.data.DailyEngagement
import com.asloobulhayat.eternalecho.data.DefaultDataRepository
import com.asloobulhayat.eternalecho.data.EngagementActivity
import com.asloobulhayat.eternalecho.data.LastReadPosition
import com.asloobulhayat.eternalecho.security.SecurePreferences
import kotlinx.coroutines.launch
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.CornerRadius
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.geometry.Size
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.StrokeCap
import androidx.compose.ui.graphics.drawscope.Fill
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.luminance
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.asloobulhayat.eternalecho.theme.ArabicVerseFont
import com.asloobulhayat.eternalecho.theme.DarkGreenBackground
import com.asloobulhayat.eternalecho.theme.ThemeSettingDialog
import com.asloobulhayat.eternalecho.util.ShareHelper
import com.asloobulhayat.eternalecho.ui.components.FadeSlideIn
import com.asloobulhayat.eternalecho.ui.components.PressableScale
import com.asloobulhayat.eternalecho.ui.search.WORD_SEARCH_SUGGESTIONS

/**
 * Adaptive Home Screen color palette derived from the active [MaterialTheme.colorScheme].
 * Automatically adapts to:
 * - Signature Dark Green App Theme
 * - Light Theme
 * - System Light / Dark & Material You Dynamic Colors
 */
@Immutable
data class HomeThemePalette(
    val isDark: Boolean,
    val bgTop: Color,
    val bgBottom: Color,
    val cardBg: Color,
    val cardBorder: Color,
    val textPrimary: Color,
    val textSecondary: Color,
    val textMuted: Color,
    val arabicGreeting: Color,
    val primaryAccent: Color,
    val primaryButtonBg: Color,
    val primaryButtonContent: Color,
    val actionButtonBg: Color,
    val actionButtonBorder: Color,
    val actionButtonContent: Color,
    val ribbonColor: Color,
    val goldAccent: Color,
    val streakAccent: Color,
    val streakBadgeBg: Color,
    val streakBadgeBorder: Color,
    val sheetBg: Color,
    val sheetCardBg: Color,
    val quoteCardBg: Color,
    val navBarBg: Color,
    val navBarIndicator: Color
)

@Composable
fun rememberHomeThemePalette(): HomeThemePalette {
    val scheme = MaterialTheme.colorScheme
    val isDark = scheme.background.luminance() < 0.5f
    val isSignatureDarkGreen = scheme.background == DarkGreenBackground

    return remember(scheme, isDark, isSignatureDarkGreen) {
        when {
            isSignatureDarkGreen -> HomeThemePalette(
                isDark = true,
                bgTop = Color(0xFF0D221D),
                bgBottom = Color(0xFF071210),
                cardBg = Color(0xFF102521),
                cardBorder = Color(0xFF1B433A),
                textPrimary = Color.White,
                textSecondary = Color(0xFFE2E8F0),
                textMuted = Color(0xFF94A3B8),
                arabicGreeting = Color(0xFF6EE7B7),
                primaryAccent = Color(0xFF10B981),
                primaryButtonBg = Color(0xFF059669),
                primaryButtonContent = Color.White,
                actionButtonBg = Color(0xFF0F2621),
                actionButtonBorder = Color(0xFF1E5246),
                actionButtonContent = Color.White,
                ribbonColor = Color(0xFF059669),
                goldAccent = Color(0xFFFBBF24),
                streakAccent = Color(0xFFFB923C),
                streakBadgeBg = Color(0x25FB923C),
                streakBadgeBorder = Color(0x40FB923C),
                sheetBg = Color(0xFF0F2621),
                sheetCardBg = Color(0xFF132F28),
                quoteCardBg = Color(0xFF0B1E1A),
                navBarBg = Color(0xFF091412),
                navBarIndicator = Color(0xFF102E26)
            )
            isDark -> HomeThemePalette(
                isDark = true,
                bgTop = scheme.background,
                bgBottom = scheme.surface,
                cardBg = scheme.surfaceVariant.copy(alpha = 0.55f),
                cardBorder = scheme.outlineVariant,
                textPrimary = scheme.onBackground,
                textSecondary = scheme.onSurface,
                textMuted = scheme.onSurfaceVariant,
                arabicGreeting = scheme.primary,
                primaryAccent = scheme.primary,
                primaryButtonBg = scheme.primary,
                primaryButtonContent = scheme.onPrimary,
                actionButtonBg = scheme.primaryContainer.copy(alpha = 0.45f),
                actionButtonBorder = scheme.primary.copy(alpha = 0.5f),
                actionButtonContent = scheme.onSurface,
                ribbonColor = scheme.primary,
                goldAccent = Color(0xFFFBBF24),
                streakAccent = Color(0xFFFB923C),
                streakBadgeBg = Color(0x25FB923C),
                streakBadgeBorder = Color(0x40FB923C),
                sheetBg = scheme.surface,
                sheetCardBg = scheme.surfaceVariant,
                quoteCardBg = scheme.surfaceVariant.copy(alpha = 0.7f),
                navBarBg = scheme.surface,
                navBarIndicator = scheme.secondaryContainer
            )
            else -> HomeThemePalette(
                isDark = false,
                bgTop = scheme.background,
                bgBottom = scheme.primaryContainer.copy(alpha = 0.22f),
                cardBg = scheme.surface,
                cardBorder = scheme.outlineVariant,
                textPrimary = scheme.onSurface,
                textSecondary = scheme.onSurfaceVariant,
                textMuted = scheme.onSurfaceVariant.copy(alpha = 0.85f),
                arabicGreeting = scheme.primary,
                primaryAccent = scheme.primary,
                primaryButtonBg = scheme.primary,
                primaryButtonContent = scheme.onPrimary,
                actionButtonBg = scheme.primaryContainer.copy(alpha = 0.45f),
                actionButtonBorder = scheme.primary.copy(alpha = 0.35f),
                actionButtonContent = scheme.onPrimaryContainer,
                ribbonColor = scheme.primary,
                goldAccent = Color(0xFFD97706),
                streakAccent = Color(0xFFEA580C),
                streakBadgeBg = Color(0xFFFFF7ED),
                streakBadgeBorder = Color(0xFFFED7AA),
                sheetBg = scheme.surface,
                sheetCardBg = scheme.primaryContainer.copy(alpha = 0.3f),
                quoteCardBg = scheme.surfaceVariant.copy(alpha = 0.55f),
                navBarBg = scheme.surface,
                navBarIndicator = scheme.primaryContainer
            )
        }
    }
}

/**
 * Main Home Dashboard adaptable to the user's selected theme.
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(
    userName: String = "Wisdom Seeker",
    streakDays: Int = 7,
    longestStreak: Int = 7,
    isStreakActiveToday: Boolean = false,
    lastRead: LastReadPosition? = null,
    readingProgressPercent: Int = 0,
    dailyEngagement: DailyEngagement? = null,
    onStartQuizClick: () -> Unit = {},
    onExploreHistoryClick: () -> Unit = {},
    onDeepDiveClick: () -> Unit = {},
    onReadDuasClick: () -> Unit = {},
    onSalahClick: () -> Unit = {},
    onRemindersClick: () -> Unit = {},
    onKidsClick: () -> Unit = {},
    @Suppress("UNUSED_PARAMETER") onSurveyClick: (() -> Unit)? = null,
    onReflectClick: () -> Unit = {},
    onReadingProgressClick: () -> Unit = {},
    @Suppress("UNUSED_PARAMETER") onWordSearch: (String) -> Unit = {},
    onBooksClick: () -> Unit = {},
    onLecturesClick: () -> Unit = {},
    onCompetitionClick: () -> Unit = {},
    onClaimStreakClick: () -> Unit = {},
    onEngagementActivityClick: (String) -> Unit = {},
    @Suppress("UNUSED_PARAMETER") onThemeSettingsClick: (() -> Unit)? = null,
    onSubmitFeedback: (suspend (rating: Int, category: String, message: String) -> Result<String>)? = null,
    openFeedbackInitially: Boolean = false,
    onFeedbackOpened: () -> Unit = {},
    selectedBottomNavIndex: Int = 0,
    onBottomNavSelected: (Int) -> Unit = {},
    showBottomBar: Boolean = true,
    modifier: Modifier = Modifier
) {
    val progressPercent = dailyEngagement?.progressPercent ?: readingProgressPercent
    val context = LocalContext.current
    val prefs = remember { SecurePreferences.getInstance(context) }
    val scope = rememberCoroutineScope()
    val repository = remember { DefaultDataRepository() }

    val palette = rememberHomeThemePalette()
    var showReflectionSheet by remember { mutableStateOf(false) }
    var showStreakDialog by remember { mutableStateOf(false) }
    var showLocalThemeDialog by remember { mutableStateOf(false) }
    var showFeedbackSheet by remember { mutableStateOf(false) }
    LaunchedEffect(openFeedbackInitially) {
        if (openFeedbackInitially) {
            showFeedbackSheet = true
            onFeedbackOpened()
        }
    }

    val scrollState = rememberScrollState()

    if (showLocalThemeDialog) {
        ThemeSettingDialog(
            onDismiss = { showLocalThemeDialog = false }
        )
    }

    if (showStreakDialog) {
        DailyStreakDialog(
            currentStreak = streakDays,
            longestStreak = longestStreak,
            isStreakActiveToday = isStreakActiveToday,
            palette = palette,
            onDismiss = { showStreakDialog = false },
            onClaimStreak = {
                onClaimStreakClick()
            }
        )
    }

    if (showFeedbackSheet) {
        AppFeedbackBottomSheet(
            palette = palette,
            onDismiss = {
                showFeedbackSheet = false
                prefs.putLong("feedback_dismissed_timestamp", System.currentTimeMillis())
            },
            onSubmitFeedback = { rating, category, message, onSuccess, onError ->
                scope.launch {
                    val result = if (onSubmitFeedback != null) {
                        onSubmitFeedback(rating, category, message)
                    } else {
                        val userId = prefs.getInt("user_id", -1)
                        val storedUserName = prefs.getString("user_name", "") ?: ""
                        val storedUserEmail = prefs.getString("user_email", "") ?: ""
                        repository.submitAppFeedback(
                            rating = rating,
                            category = category,
                            message = message,
                            userId = if (userId > 0) userId else null,
                            userName = storedUserName.ifBlank { null },
                            userEmail = storedUserEmail.ifBlank { null },
                            deviceInfo = "${android.os.Build.MANUFACTURER} ${android.os.Build.MODEL} (Android ${android.os.Build.VERSION.RELEASE})"
                        )
                    }

                    if (result.isSuccess) {
                        prefs.putBoolean("feedback_submitted", true)
                        onSuccess()
                    } else {
                        onError(result.exceptionOrNull()?.message ?: "Unable to submit feedback.")
                    }
                }
            }
        )
    }

    if (showReflectionSheet) {
        ModalBottomSheet(
            onDismissRequest = { showReflectionSheet = false },
            containerColor = palette.sheetBg,
            contentColor = palette.textPrimary
        ) {
            ReflectionSheetContent(
                palette = palette,
                onClose = { showReflectionSheet = false },
                onOpenFullVerse = {
                    showReflectionSheet = false
                    onReflectClick()
                }
            )
        }
    }

    Scaffold(
        modifier = modifier.fillMaxSize(),
        containerColor = Color.Transparent,
        bottomBar = {
            if (showBottomBar) {
                HomeBottomNavigationBar(
                    selectedIndex = selectedBottomNavIndex,
                    palette = palette,
                    onItemSelected = onBottomNavSelected
                )
            }
        }
    ) { _ ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .background(
                    brush = Brush.verticalGradient(
                        colors = listOf(palette.bgTop, palette.bgBottom)
                    )
                )
        ) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(scrollState)
                    .padding(horizontal = 16.dp, vertical = 12.dp)
                    .padding(bottom = if (showBottomBar) 8.dp else 0.dp)
            ) {
                FadeSlideIn(delayMillis = 0) {
                    HomeHeaderSection(
                        userName = userName,
                        streakDays = streakDays,
                        currentJuz = lastRead?.juzNumber,
                        readingProgressPercent = progressPercent,
                        completedCount = dailyEngagement?.completedCount ?: 0,
                        habitTotal = dailyEngagement?.total ?: 0,
                        palette = palette,
                        onReadingProgressClick = onReadingProgressClick,
                        onStreakClick = { showStreakDialog = true }
                    )
                }



                Spacer(modifier = Modifier.height(14.dp))

                CompetitionHomeCard(
                    palette = palette,
                    onClick = onCompetitionClick
                )

                Spacer(modifier = Modifier.height(14.dp))

                com.asloobulhayat.eternalecho.ui.notifications.NotificationPermissionPrompt(
                    palette = palette
                )

                FadeSlideIn(delayMillis = 40) {
                    HomeDashboard(
                        lastRead = lastRead,
                        engagement = dailyEngagement,
                        palette = palette,
                        onContinueClick = onReadingProgressClick,
                        onSalahClick = onSalahClick,
                        onRemindersClick = onRemindersClick,
                        onReflectClick = { showReflectionSheet = true },
                        onListenClick = onReflectClick,
                        onActivityClick = onEngagementActivityClick,
                        onStartQuizClick = onStartQuizClick,
                        onExploreHistoryClick = onExploreHistoryClick,
                        onDeepDiveClick = onDeepDiveClick,
                        onReadDuasClick = onReadDuasClick,
                        onKidsClick = onKidsClick,
                        onBooksClick = onBooksClick,
                        onLecturesClick = onLecturesClick
                    )
                }

                Spacer(modifier = Modifier.height(24.dp))
            }
        }
    }
}

private val DAILY_VERSE_ARABIC = "رَبَّنَا لَا تُؤَاخِذْنَا إِن نَّسِينَا أَوْ أَخْطَأْنَا ۚ"
private val DAILY_VERSE_TRANSLATION = "Our Lord, do not take us to task if we forget or make mistakes."
private val DAILY_VERSE_REFERENCE = "Surah Al-Baqarah (2:286)"
private val DAILY_VERSE_KEY = "2:286"

private data class HomeHabitTile(
    val key: String,
    val label: String,
    val icon: ImageVector,
)

private val HOME_HABITS = listOf(
    HomeHabitTile("quiz", "Daily Quiz", Icons.Outlined.Chat),
    HomeHabitTile("insight", "Quran Insight", Icons.AutoMirrored.Filled.MenuBook),
    HomeHabitTile("dua", "Dua of the Day", Icons.Filled.VolunteerActivism),
    HomeHabitTile("contribute", "Research", Icons.Filled.Edit),
    HomeHabitTile("prayer", "Prayer", Icons.Filled.Mosque),
)

/**
 * Salah and reading side by side, then devotion, the daily ayah, explore, and community.
 */
@Composable
fun HomeDashboard(
    lastRead: LastReadPosition?,
    engagement: DailyEngagement?,
    palette: HomeThemePalette,
    onContinueClick: () -> Unit,
    onSalahClick: () -> Unit,
    onRemindersClick: () -> Unit,
    onReflectClick: () -> Unit,
    onListenClick: () -> Unit,
    onActivityClick: (String) -> Unit,
    onStartQuizClick: () -> Unit,
    onExploreHistoryClick: () -> Unit,
    onDeepDiveClick: () -> Unit,
    onReadDuasClick: () -> Unit,
    onKidsClick: () -> Unit,
    onBooksClick: () -> Unit,
    onLecturesClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(
        modifier = modifier.fillMaxWidth(),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(10.dp),
            verticalAlignment = Alignment.Top
        ) {
            com.asloobulhayat.eternalecho.ui.salah.SalahHomeSpotlight(
                palette = palette,
                onClick = onSalahClick,
                modifier = Modifier.weight(1f)
            )
            ContinueReadingPanel(
                lastRead = lastRead,
                palette = palette,
                onContinueClick = onContinueClick,
                modifier = Modifier.weight(1f)
            )
        }
        HomeRemindersCard(
            palette = palette,
            onClick = onRemindersClick
        )
        HomeCommunityRow(
            palette = palette,
            onKidsClick = onKidsClick,
            onBooksClick = onBooksClick,
            onLecturesClick = onLecturesClick
        )
        HomeDevotionBoard(
            engagement = engagement,
            palette = palette,
            onActivityClick = onActivityClick
        )
        HomeDailyReflectionCard(
            palette = palette,
            onReflectClick = onReflectClick,
            onListenClick = onListenClick
        )
        HomeExploreLearn(
            palette = palette,
            onStartQuizClick = onStartQuizClick,
            onExploreHistoryClick = onExploreHistoryClick,
            onDeepDiveClick = onDeepDiveClick,
            onReadDuasClick = onReadDuasClick
        )

    }
}

@Composable
fun ContinueReadingPanel(
    lastRead: LastReadPosition?,
    palette: HomeThemePalette,
    onContinueClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    val progress = ((lastRead?.juzNumber ?: 0) / 30f).coerceIn(0f, 1f)
    PressableScale(onClick = onContinueClick, modifier = modifier.testTag("continue_reading_card")) {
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
                        text = if (lastRead != null) "Continue Reading" else "Start Reading",
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 13.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )
                    Icon(
                        imageVector = Icons.AutoMirrored.Filled.MenuBook,
                        contentDescription = null,
                        tint = palette.goldAccent,
                        modifier = Modifier.size(20.dp)
                    )
                }
                Text(
                    text = lastRead?.let { "Surah ${it.surahNumber} · Juz ${it.juzNumber}" }
                        ?: "Al-Fatihah · Juz 1",
                    color = palette.textMuted,
                    fontSize = 11.sp,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis
                )
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(4.dp)
                        .clip(RoundedCornerShape(4.dp))
                        .background(palette.cardBorder)
                ) {
                    Box(
                        modifier = Modifier
                            .fillMaxHeight()
                            .fillMaxWidth(progress)
                            .background(palette.primaryAccent)
                    )
                }
                Text(
                    text = lastRead?.let { "Ayah ${it.verseNumber}" } ?: "Juz 1",
                    color = palette.textMuted,
                    fontSize = 10.sp
                )
                Surface(
                    shape = RoundedCornerShape(10.dp),
                    color = palette.primaryButtonBg,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text(
                        text = if (lastRead != null) "Resume" else "Open",
                        color = palette.primaryButtonContent,
                        fontWeight = FontWeight.Bold,
                        fontSize = 12.sp,
                        textAlign = TextAlign.Center,
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(vertical = 8.dp)
                    )
                }
            }
        }
    }
}

@Composable
fun HomeDevotionBoard(
    engagement: DailyEngagement?,
    palette: HomeThemePalette,
    onActivityClick: (String) -> Unit,
    modifier: Modifier = Modifier
) {
    val doneByKey = engagement?.activities?.associate { it.key to it.done }.orEmpty()
    val completed = engagement?.completedCount ?: HOME_HABITS.count { doneByKey[it.key] == true }
    val total = (engagement?.total ?: HOME_HABITS.size).coerceAtLeast(1)

    Column(modifier = modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.fillMaxWidth()) {
            Text(
                text = "Today's Devotion",
                color = palette.textPrimary,
                fontWeight = FontWeight.Bold,
                fontSize = 16.sp,
                modifier = Modifier.weight(1f)
            )
            Text(
                text = "$completed of $total completed",
                color = palette.primaryAccent,
                fontSize = 12.sp,
                fontWeight = FontWeight.Medium
            )
        }
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .testTag("daily_engagement_card"),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            HOME_HABITS.forEach { habit ->
                val done = doneByKey[habit.key] == true
                Column(
                    modifier = Modifier.weight(1f),
                    horizontalAlignment = Alignment.CenterHorizontally
                ) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(58.dp)
                            .clip(RoundedCornerShape(14.dp))
                            .background(if (done) palette.primaryAccent.copy(alpha = 0.16f) else palette.cardBg)
                            .border(
                                width = 1.dp,
                                color = if (done) palette.primaryAccent.copy(alpha = 0.55f) else palette.cardBorder,
                                shape = RoundedCornerShape(14.dp)
                            )
                            .clickable { onActivityClick(habit.key) }
                    ) {
                        if (done) {
                            Box(
                                modifier = Modifier
                                    .align(Alignment.TopEnd)
                                    .padding(4.dp)
                                    .size(14.dp)
                                    .clip(CircleShape)
                                    .background(palette.primaryAccent),
                                contentAlignment = Alignment.Center
                            ) {
                                Icon(
                                    imageVector = Icons.Filled.Check,
                                    contentDescription = null,
                                    tint = palette.primaryButtonContent,
                                    modifier = Modifier.size(10.dp)
                                )
                            }
                        }
                        Icon(
                            imageVector = habit.icon,
                            contentDescription = habit.label,
                            tint = if (done) palette.primaryAccent else palette.textMuted,
                            modifier = Modifier
                                .align(Alignment.Center)
                                .size(22.dp)
                        )
                    }
                    Spacer(modifier = Modifier.height(4.dp))
                    Text(
                        text = habit.label,
                        color = palette.textSecondary,
                        fontSize = 10.sp,
                        lineHeight = 12.sp,
                        textAlign = TextAlign.Center,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                }
            }
        }
    }
}

@Composable
fun HomeDailyReflectionCard(
    palette: HomeThemePalette,
    onReflectClick: () -> Unit,
    onListenClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    Card(
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = Color.Transparent),
        border = BorderStroke(1.dp, palette.cardBorder),
        modifier = modifier.fillMaxWidth()
    ) {
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .background(
                    brush = Brush.linearGradient(
                        colors = listOf(
                            palette.primaryAccent.copy(alpha = 0.16f),
                            palette.cardBg
                        )
                    )
                )
                .padding(16.dp)
        ) {
            Icon(
                imageVector = Icons.Filled.Bookmark,
                contentDescription = null,
                tint = palette.goldAccent,
                modifier = Modifier
                    .align(Alignment.TopEnd)
                    .size(18.dp)
            )
            Column(modifier = Modifier.fillMaxWidth().padding(end = 20.dp)) {
                Text(
                    text = "Daily Reflection",
                    color = palette.textPrimary,
                    fontWeight = FontWeight.Bold,
                    fontSize = 16.sp
                )
                Spacer(modifier = Modifier.height(12.dp))
                Text(
                    text = DAILY_VERSE_ARABIC,
                    color = palette.textPrimary,
                    fontFamily = ArabicVerseFont,
                    fontSize = 22.sp,
                    textAlign = TextAlign.Center,
                    lineHeight = 36.sp,
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(modifier = Modifier.height(8.dp))
                Text(
                    text = "\"$DAILY_VERSE_TRANSLATION\" — $DAILY_VERSE_REFERENCE",
                    color = palette.textSecondary,
                    fontSize = 12.sp,
                    textAlign = TextAlign.Center,
                    lineHeight = 18.sp,
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(modifier = Modifier.height(12.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    HomeActionChip(
                        label = "Reflect & Journal",
                        icon = Icons.Filled.Edit,
                        palette = palette,
                        onClick = onReflectClick,
                        modifier = Modifier
                            .weight(1.3f)
                            .testTag("reflect_button")
                    )
                    HomeActionChip(
                        label = "Listen",
                        icon = Icons.Filled.Headphones,
                        palette = palette,
                        onClick = onListenClick,
                        modifier = Modifier.weight(0.85f)
                    )
                    HomeActionChip(
                        label = "Share",
                        icon = Icons.Filled.Share,
                        palette = palette,
                        onClick = {
                            ShareHelper.shareVerse(
                                context,
                                DAILY_VERSE_KEY,
                                DAILY_VERSE_ARABIC,
                                DAILY_VERSE_TRANSLATION
                            )
                        },
                        modifier = Modifier.weight(0.85f)
                    )
                }
            }
        }
    }
}

@Composable
private fun HomeActionChip(
    label: String,
    icon: ImageVector,
    palette: HomeThemePalette,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Surface(
        shape = RoundedCornerShape(20.dp),
        color = palette.cardBg.copy(alpha = 0.65f),
        border = BorderStroke(1.dp, palette.cardBorder),
        modifier = modifier
            .clip(RoundedCornerShape(20.dp))
            .clickable(onClick = onClick)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 8.dp, vertical = 7.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.Center
        ) {
            Icon(icon, contentDescription = null, tint = palette.textSecondary, modifier = Modifier.size(13.dp))
            Spacer(modifier = Modifier.width(4.dp))
            Text(
                text = label,
                color = palette.textSecondary,
                fontSize = 11.sp,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
fun HomeExploreLearn(
    palette: HomeThemePalette,
    onStartQuizClick: () -> Unit,
    onExploreHistoryClick: () -> Unit,
    onDeepDiveClick: () -> Unit,
    onReadDuasClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Column(modifier = modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(
            text = "Explore & Learn",
            color = palette.textPrimary,
            fontWeight = FontWeight.Bold,
            fontSize = 16.sp
        )
        Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
            HomeLinkCard(
                title = "Para Quizzes",
                subtitle = "Juz 1–30 · Test your knowledge",
                action = "Start",
                icon = Icons.Outlined.Quiz,
                palette = palette,
                onClick = onStartQuizClick,
                modifier = Modifier.weight(1f)
            )
            HomeLinkCard(
                title = "Seerah Timeline",
                subtitle = "Prophetic history & milestones",
                action = "Explore",
                icon = Icons.Filled.Person,
                palette = palette,
                onClick = onExploreHistoryClick,
                modifier = Modifier.weight(1f)
            )
        }
        Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
            HomeLinkCard(
                title = "Quranic Lens",
                subtitle = "Word & root connections",
                action = "Explore",
                icon = Icons.Filled.Search,
                palette = palette,
                onClick = onDeepDiveClick,
                modifier = Modifier.weight(1f)
            )
            HomeLinkCard(
                title = "Daily Duas",
                subtitle = "Word-by-word supplications",
                action = "Read",
                icon = Icons.Filled.VolunteerActivism,
                palette = palette,
                onClick = onReadDuasClick,
                modifier = Modifier.weight(1f)
            )
        }
    }
}

@Composable
private fun HomeLinkCard(
    title: String,
    subtitle: String,
    action: String,
    icon: ImageVector,
    palette: HomeThemePalette,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    PressableScale(onClick = onClick, modifier = modifier) {
        Card(
            shape = RoundedCornerShape(16.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                Row(verticalAlignment = Alignment.Top) {
                    Text(
                        text = title,
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 13.sp,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )
                    Icon(
                        imageVector = icon,
                        contentDescription = null,
                        tint = palette.goldAccent,
                        modifier = Modifier.size(18.dp)
                    )
                }
                Text(
                    text = subtitle,
                    color = palette.textMuted,
                    fontSize = 11.sp,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                    lineHeight = 14.sp
                )
                Text(
                    text = action,
                    color = palette.primaryAccent,
                    fontWeight = FontWeight.SemiBold,
                    fontSize = 12.sp
                )
            }
        }
    }
}

@Composable
fun HomeRemindersCard(
    palette: HomeThemePalette,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    HomeCommunityCard(
        title = "Reminders",
        subtitle = "Prayer, azkar, Surah Al-Mulk, Kahf, and your goals",
        action = "Set",
        palette = palette,
        onClick = onClick,
        modifier = modifier,
        leading = {
            Icon(
                imageVector = Icons.Filled.Notifications,
                contentDescription = null,
                tint = palette.primaryAccent,
                modifier = Modifier.size(20.dp)
            )
        }
    )
}

@Composable
fun HomeCommunityRow(
    palette: HomeThemePalette,
    onKidsClick: () -> Unit,
    onBooksClick: () -> Unit,
    onLecturesClick: () -> Unit = {},
    modifier: Modifier = Modifier
) {
    Column(modifier = modifier.fillMaxWidth(), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Text(
            text = "Community & Family",
            color = palette.textPrimary,
            fontWeight = FontWeight.Bold,
            fontSize = 16.sp
        )
        Row(
            horizontalArrangement = Arrangement.spacedBy(10.dp),
            modifier = Modifier.fillMaxWidth().height(IntrinsicSize.Max)
        ) {
            HomeCommunityCard(
                title = "Kids Games",
                subtitle = "Letters, Qaida, and stories",
                action = "Play",
                palette = palette,
                onClick = onKidsClick,
                compact = true,
                modifier = Modifier.weight(1f).fillMaxHeight(),
                leading = {
                    Text(
                        text = "ب",
                        fontFamily = ArabicVerseFont,
                        fontSize = 18.sp,
                        color = palette.primaryAccent
                    )
                }
            )
            HomeCommunityCard(
                title = "Book Circles",
                subtitle = "Read together with community",
                action = "Join",
                palette = palette,
                onClick = onBooksClick,
                compact = true,
                modifier = Modifier.weight(1f).fillMaxHeight(),
                leading = {
                    Icon(
                        imageVector = Icons.Filled.LibraryBooks,
                        contentDescription = null,
                        tint = palette.primaryAccent,
                        modifier = Modifier.size(20.dp)
                    )
                }
            )
        }
        HomeCommunityCard(
            title = "Lectures",
            subtitle = "Official scholar talks in Urdu and English",
            action = "Watch",
            palette = palette,
            onClick = onLecturesClick,
            modifier = Modifier.fillMaxWidth(),
            leading = {
                Icon(
                    imageVector = Icons.Filled.PlayArrow,
                    contentDescription = null,
                    tint = palette.primaryAccent,
                    modifier = Modifier.size(20.dp)
                )
            }
        )
    }
}

@Composable
private fun HomeCommunityCard(
    title: String,
    subtitle: String,
    action: String,
    palette: HomeThemePalette,
    onClick: () -> Unit,
    leading: @Composable () -> Unit,
    modifier: Modifier = Modifier,
    compact: Boolean = false
) {
    PressableScale(onClick = onClick, modifier = modifier) {
        Card(
            shape = RoundedCornerShape(16.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth().then(if (compact) Modifier.fillMaxHeight() else Modifier)
        ) {
            val icon = @Composable {
                Box(
                    modifier = Modifier
                        .size(36.dp)
                        .clip(CircleShape)
                        .background(palette.actionButtonBg),
                    contentAlignment = Alignment.Center
                ) {
                    leading()
                }
            }
            if (compact) {
                Column(
                    modifier = Modifier.fillMaxSize().padding(12.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        icon()
                        Spacer(modifier = Modifier.weight(1f))
                        Text(
                            text = action,
                            color = palette.primaryAccent,
                            fontWeight = FontWeight.SemiBold,
                            fontSize = 12.sp
                        )
                    }
                    Text(
                        text = title,
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 14.sp,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                    Text(
                        text = subtitle,
                        color = palette.textMuted,
                        fontSize = 12.sp,
                        lineHeight = 16.sp,
                        maxLines = 2,
                        overflow = TextOverflow.Ellipsis
                    )
                }
            } else {
                Row(
                    modifier = Modifier.padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    icon()
                    Column(modifier = Modifier.weight(1f).padding(horizontal = 8.dp)) {
                        Text(
                            text = title,
                            color = palette.textPrimary,
                            fontWeight = FontWeight.Bold,
                            fontSize = 13.sp,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                        Text(
                            text = subtitle,
                            color = palette.textMuted,
                            fontSize = 11.sp,
                            maxLines = 2,
                            overflow = TextOverflow.Ellipsis
                        )
                    }
                    Text(
                        text = action,
                        color = palette.primaryAccent,
                        fontWeight = FontWeight.SemiBold,
                        fontSize = 12.sp
                    )
                }
            }
        }
    }
}


/**
 * Today's Devotion checklist with progress ring.
 */
@Composable
fun DailyEngagementChecklistCard(
    engagement: DailyEngagement?,
    palette: HomeThemePalette,
    onActivityClick: (String) -> Unit = {}
) {
    val activities = engagement?.activities ?: listOf(
        EngagementActivity("quiz", false, "Complete a quiz"),
        EngagementActivity("contribute", false, "Add a research contribution"),
        EngagementActivity("insight", false, "Read a Seerah or Quran insight"),
        EngagementActivity("dua", false, "Open today's dua"),
        EngagementActivity("prayer", false, "Open the prayer page")
    )
    val progress = (engagement?.progressPercent ?: 0).coerceIn(0, 100)
    val completed = engagement?.completedCount ?: 0
    val total = engagement?.total ?: 5
    val animatedProgress by animateFloatAsState(
        targetValue = progress / 100f,
        animationSpec = tween(700),
        label = "engagementProgress"
    )

    Card(
        modifier = Modifier
            .fillMaxWidth()
            .testTag("daily_engagement_card"),
        shape = RoundedCornerShape(24.dp),
        colors = CardDefaults.cardColors(containerColor = palette.cardBg),
        border = BorderStroke(1.dp, palette.cardBorder)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(
                contentAlignment = Alignment.Center,
                modifier = Modifier.size(72.dp)
            ) {
                Canvas(modifier = Modifier.fillMaxSize()) {
                    val stroke = 8.dp.toPx()
                    drawArc(
                        color = palette.cardBorder,
                        startAngle = -90f,
                        sweepAngle = 360f,
                        useCenter = false,
                        style = Stroke(width = stroke, cap = StrokeCap.Round)
                    )
                    drawArc(
                        color = palette.primaryAccent,
                        startAngle = -90f,
                        sweepAngle = 360f * animatedProgress,
                        useCenter = false,
                        style = Stroke(width = stroke, cap = StrokeCap.Round)
                    )
                }
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Text(
                        text = "$progress%",
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Black,
                        fontSize = 14.sp
                    )
                    Text(
                        text = "$completed/$total",
                        color = palette.textMuted,
                        fontSize = 9.sp,
                        fontWeight = FontWeight.Bold
                    )
                }
            }

            Spacer(modifier = Modifier.width(14.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = "Today's Devotion",
                    color = palette.textPrimary,
                    fontWeight = FontWeight.Black,
                    fontSize = 15.sp
                )
                Text(
                    text = if (engagement == null) {
                        "Sign in to sync today's devotion checklist"
                    } else {
                        "Complete any habit to keep your streak"
                    },
                    color = palette.textSecondary,
                    fontSize = 11.sp,
                    modifier = Modifier.padding(bottom = 8.dp)
                )
                activities.forEach { activity ->
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(10.dp))
                            .clickable { onActivityClick(activity.key) }
                            .padding(vertical = 4.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Text(
                            text = if (activity.done) "✓" else "○",
                            color = if (activity.done) palette.primaryAccent else palette.textMuted,
                            fontWeight = FontWeight.Bold,
                            fontSize = 13.sp,
                            modifier = Modifier.width(18.dp)
                        )
                        Text(
                            text = activity.label,
                            color = if (activity.done) palette.textMuted else palette.textPrimary,
                            fontSize = 12.sp,
                            fontWeight = FontWeight.SemiBold
                        )
                    }
                }
            }
        }
    }
}

/**
 * Top Header with Greeting, Profile Name, Streak, and Theme Selector button.
 */
@Composable
fun HomeHeaderSection(
    userName: String,
    streakDays: Int,
    currentJuz: Int?,
    readingProgressPercent: Int,
    completedCount: Int = 0,
    habitTotal: Int = 0,
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onReadingProgressClick: () -> Unit,
    onStreakClick: () -> Unit = {},
    @Suppress("UNUSED_PARAMETER") onThemeClick: () -> Unit = {}
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = "السَّلَامُ عَلَيْكُمْ",
                color = palette.goldAccent,
                fontSize = 16.sp,
                fontWeight = FontWeight.SemiBold,
                fontFamily = ArabicVerseFont
            )
            Text(
                text = "Assalamu Alaikum",
                color = palette.textMuted,
                fontSize = 12.sp
            )

            Spacer(modifier = Modifier.height(6.dp))

            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    text = userName.ifBlank { "Wisdom Seeker" },
                    color = palette.textPrimary,
                    style = MaterialTheme.typography.headlineMedium,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.width(6.dp))
                Icon(
                    imageVector = Icons.Filled.WorkspacePremium,
                    contentDescription = null,
                    tint = palette.goldAccent,
                    modifier = Modifier.size(18.dp)
                )
            }

            Spacer(modifier = Modifier.height(8.dp))

            Surface(
                shape = RoundedCornerShape(20.dp),
                color = palette.streakBadgeBg,
                border = BorderStroke(1.dp, palette.streakBadgeBorder),
                modifier = Modifier
                    .clip(RoundedCornerShape(20.dp))
                    .clickable { onStreakClick() }
                    .testTag("daily_streak_badge")
            ) {
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp)
                ) {
                    Icon(
                        imageVector = Icons.Filled.LocalFireDepartment,
                        contentDescription = null,
                        tint = palette.streakAccent,
                        modifier = Modifier.size(14.dp)
                    )
                    Spacer(modifier = Modifier.width(4.dp))
                    Text(
                        text = "$streakDays-day streak",
                        color = palette.streakAccent,
                        fontSize = 12.sp,
                        fontWeight = FontWeight.SemiBold
                    )
                }
            }
        }

        Spacer(modifier = Modifier.width(12.dp))

        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            ReadingProgressRing(
                percent = readingProgressPercent.coerceIn(0, 100),
                currentJuz = currentJuz,
                palette = palette,
                onClick = onReadingProgressClick,
                showPlaceLabel = habitTotal <= 0
            )
            if (habitTotal > 0) {
                Text(
                    text = "$completedCount/$habitTotal completed",
                    color = palette.textMuted,
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Medium
                )
            }
        }
    }
}

/**
 * Compact circular reading progress — one tap back into the Quran.
 */
@Composable
fun ReadingProgressRing(
    percent: Int,
    currentJuz: Int?,
    palette: HomeThemePalette,
    onClick: () -> Unit,
    showPlaceLabel: Boolean = true
) {
    val animatedProgress by animateFloatAsState(
        targetValue = percent / 100f,
        animationSpec = tween(900),
        label = "reading_progress"
    )

    Box(
        modifier = Modifier
            .size(76.dp)
            .clip(CircleShape)
            .clickable(onClick = onClick)
            .testTag("reading_progress_ring"),
        contentAlignment = Alignment.Center
    ) {
        Canvas(modifier = Modifier.fillMaxSize().padding(3.dp)) {
            val stroke = 5.dp.toPx()
            drawCircle(
                color = palette.cardBorder,
                style = Stroke(width = stroke)
            )
            drawArc(
                color = palette.primaryAccent,
                startAngle = -90f,
                sweepAngle = 360f * animatedProgress,
                useCenter = false,
                style = Stroke(width = stroke, cap = StrokeCap.Round)
            )
        }
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            Text(
                text = "$percent%",
                color = palette.textPrimary,
                fontWeight = FontWeight.Bold,
                fontSize = 15.sp
            )
            if (showPlaceLabel) {
                Text(
                    text = currentJuz?.let { "Juz $it" } ?: "Begin",
                    color = palette.textMuted,
                    fontSize = 10.sp,
                    fontWeight = FontWeight.Medium
                )
            }
        }
    }
}

/**
 * Word search entry point: type a word, results open on their own screen.
 */
@Composable
fun HomeWordSearchCard(
    palette: HomeThemePalette,
    onSearch: (String) -> Unit
) {
    var text by rememberSaveable { mutableStateOf("") }
    val keyboardController = LocalSoftwareKeyboardController.current

    fun submit(value: String) {
        val query = value.trim()
        if (query.isEmpty()) return
        keyboardController?.hide()
        onSearch(query)
    }

    Card(
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = palette.cardBg),
        border = BorderStroke(1.dp, palette.cardBorder),
        modifier = Modifier.fillMaxWidth()
    ) {
        Column(modifier = Modifier.padding(horizontal = 16.dp, vertical = 14.dp)) {
            Text(
                text = "Word search",
                color = palette.textPrimary,
                fontWeight = FontWeight.Bold,
                fontSize = 15.sp
            )
            Spacer(modifier = Modifier.height(2.dp))
            Text(
                text = "Find every ayah that mentions a word, in English or Arabic",
                color = palette.textMuted,
                fontSize = 12.sp
            )
            Spacer(modifier = Modifier.height(10.dp))
            OutlinedTextField(
                value = text,
                onValueChange = { text = it },
                placeholder = { Text("e.g. mercy, patience, رحمة", color = palette.textMuted) },
                leadingIcon = {
                    Icon(Icons.Default.Search, contentDescription = null, tint = palette.primaryAccent)
                },
                trailingIcon = {
                    if (text.isNotBlank()) {
                        IconButton(onClick = { submit(text) }) {
                            Icon(
                                Icons.AutoMirrored.Filled.ArrowForward,
                                contentDescription = "Search",
                                tint = palette.primaryAccent
                            )
                        }
                    }
                },
                singleLine = true,
                keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                keyboardActions = KeyboardActions(onSearch = { submit(text) }),
                shape = RoundedCornerShape(14.dp),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedTextColor = palette.textPrimary,
                    unfocusedTextColor = palette.textPrimary,
                    focusedBorderColor = palette.primaryAccent,
                    unfocusedBorderColor = palette.cardBorder,
                    cursorColor = palette.primaryAccent,
                    focusedContainerColor = Color.Transparent,
                    unfocusedContainerColor = Color.Transparent
                ),
                modifier = Modifier
                    .fillMaxWidth()
                    .testTag("home_word_search_field")
            )
            Spacer(modifier = Modifier.height(8.dp))
            Row(
                modifier = Modifier.horizontalScroll(rememberScrollState()),
                horizontalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                WORD_SEARCH_SUGGESTIONS.forEach { suggestion ->
                    SuggestionChip(
                        onClick = { submit(suggestion) },
                        label = { Text(suggestion, fontSize = 12.sp) },
                        colors = SuggestionChipDefaults.suggestionChipColors(labelColor = palette.textSecondary),
                        border = BorderStroke(1.dp, palette.cardBorder)
                    )
                }
            }
        }
    }
}

/**
 * Primary “continue where you left off” action — reduces decision fatigue.
 */
@Composable
fun ContinueReadingCard(
    lastRead: LastReadPosition?,
    palette: HomeThemePalette,
    onContinueClick: () -> Unit
) {
    PressableScale(onClick = onContinueClick) {
        Card(
            shape = RoundedCornerShape(18.dp),
            colors = CardDefaults.cardColors(containerColor = Color.Transparent),
            border = BorderStroke(1.dp, palette.primaryAccent.copy(alpha = 0.35f)),
            modifier = Modifier
                .fillMaxWidth()
                .testTag("continue_reading_card")
        ) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(
                        brush = Brush.horizontalGradient(
                            colors = listOf(
                                palette.primaryAccent.copy(alpha = 0.22f),
                                palette.cardBg
                            )
                        )
                    )
                    .padding(horizontal = 16.dp, vertical = 14.dp)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            text = if (lastRead != null) "Continue reading" else "Start reading",
                            color = palette.textPrimary,
                            fontWeight = FontWeight.Bold,
                            fontSize = 15.sp
                        )
                        Spacer(modifier = Modifier.height(2.dp))
                        Text(
                            text = lastRead?.let {
                                "Surah ${it.surahNumber} · Ayah ${it.verseNumber} · Juz ${it.juzNumber}"
                            } ?: "Begin with Surah Al-Fatihah · Juz 1",
                            color = palette.textMuted,
                            fontSize = 12.sp
                        )
                    }
                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = palette.primaryButtonBg
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp)
                        ) {
                            Text(
                                text = "Open",
                                color = palette.primaryButtonContent,
                                fontWeight = FontWeight.Bold,
                                fontSize = 12.sp
                            )
                            Spacer(modifier = Modifier.width(4.dp))
                            Icon(
                                imageVector = Icons.AutoMirrored.Filled.ArrowForward,
                                contentDescription = null,
                                tint = palette.primaryButtonContent,
                                modifier = Modifier.size(14.dp)
                            )
                        }
                    }
                }
            }
        }
    }
}

/**
 * Daily Verse & Reflection Card with Arabic ayah, English translation, and Reflect button.
 */
@Composable
fun DailyVerseCard(
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onReflectClick: () -> Unit
) {
    Card(
        shape = RoundedCornerShape(20.dp),
        colors = CardDefaults.cardColors(containerColor = palette.quoteCardBg),
        border = BorderStroke(1.dp, palette.cardBorder),
        modifier = Modifier.fillMaxWidth()
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(20.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Text(
                text = "Today’s verse",
                style = MaterialTheme.typography.labelMedium,
                fontWeight = FontWeight.Bold,
                color = palette.arabicGreeting,
                modifier = Modifier.fillMaxWidth()
            )

            Spacer(modifier = Modifier.height(14.dp))

            Text(
                text = "رَبَّنَا لَا تُؤَاخِذْنَا إِن نَّسِينَا أَوْ أَخْطَأْنَا ۚ",
                color = palette.textPrimary,
                fontSize = 22.sp,
                fontWeight = FontWeight.Medium,
                fontFamily = ArabicVerseFont,
                textAlign = TextAlign.Center,
                lineHeight = 40.sp,
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 4.dp)
            )

            Spacer(modifier = Modifier.height(12.dp))

            Text(
                text = "Our Lord, do not take us to task if we forget or make mistakes. — Quran 2:286",
                color = palette.textSecondary,
                fontSize = 13.sp,
                textAlign = TextAlign.Center,
                lineHeight = 19.sp,
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 6.dp)
            )

            Spacer(modifier = Modifier.height(16.dp))

            Button(
                onClick = onReflectClick,
                colors = ButtonDefaults.buttonColors(
                    containerColor = palette.primaryButtonBg,
                    contentColor = palette.primaryButtonContent
                ),
                shape = RoundedCornerShape(12.dp),
                contentPadding = PaddingValues(horizontal = 28.dp, vertical = 10.dp),
                modifier = Modifier
                    .fillMaxWidth()
                    .testTag("reflect_button")
            ) {
                Text(
                    text = "Reflect on this ayah",
                    color = palette.primaryButtonContent,
                    fontWeight = FontWeight.SemiBold,
                    fontSize = 14.sp
                )
            }
        }
    }
}

/**
 * 2x2 Feature Cards Grid: Para Quizzes, Seerah Timeline, Quranic Lens, Daily Duas.
 */
@Composable
fun FeatureCardsGrid(
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onStartQuizClick: () -> Unit,
    onExploreHistoryClick: () -> Unit,
    onDeepDiveClick: () -> Unit,
    onReadDuasClick: () -> Unit
) {
    Column(
        modifier = Modifier.fillMaxWidth(),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        // Row 1: Para Quizzes & Seerah Timeline
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(modifier = Modifier.weight(1f)) {
                HomeFeatureCard(
                    title = "Para Quizzes",
                    subtitle = "Juz 1–30",
                    buttonText = "Start",
                    palette = palette,
                    onButtonClick = onStartQuizClick,
                    illustration = { QuizIllustration(palette) }
                )
            }
            Box(modifier = Modifier.weight(1f)) {
                HomeFeatureCard(
                    title = "Seerah",
                    subtitle = "Prophetic timeline",
                    buttonText = "Explore",
                    palette = palette,
                    onButtonClick = onExploreHistoryClick,
                    illustration = { ScrollIllustration(palette) }
                )
            }
        }

        // Row 2: Quranic Lens & Daily Duas
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Box(modifier = Modifier.weight(1f)) {
                HomeFeatureCard(
                    title = "Quranic Lens",
                    subtitle = "Ayah connections",
                    buttonText = "Explore",
                    palette = palette,
                    onButtonClick = onDeepDiveClick,
                    illustration = { QuranLensIllustration(palette) }
                )
            }
            Box(modifier = Modifier.weight(1f)) {
                HomeFeatureCard(
                    title = "Daily Duas",
                    subtitle = "Word by word",
                    buttonText = "Read",
                    palette = palette,
                    onButtonClick = onReadDuasClick,
                    illustration = { DuasIllustration(palette) }
                )
            }
        }
    }
}

/**
 * Individual Feature Card with Bookmark Ribbon, Illustration, Title, and Action Button.
 */
@Composable
fun HomeFeatureCard(
    title: String,
    subtitle: String,
    buttonText: String,
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onButtonClick: () -> Unit,
    illustration: @Composable () -> Unit,
    modifier: Modifier = Modifier
) {
    PressableScale(onClick = onButtonClick, modifier = modifier.fillMaxWidth()) {
        Card(
            shape = RoundedCornerShape(18.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth()
        ) {
            Box(modifier = Modifier.fillMaxWidth()) {
                BookmarkRibbon(
                    color = palette.ribbonColor,
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .padding(end = 12.dp)
                )

                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 12.dp, vertical = 14.dp),
                    horizontalAlignment = Alignment.Start
                ) {
                    Text(
                        text = title,
                        color = palette.textPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = 14.sp,
                        lineHeight = 18.sp
                    )
                    if (subtitle.isNotEmpty()) {
                        Text(
                            text = subtitle,
                            color = palette.textMuted,
                            fontSize = 11.sp
                        )
                    } else {
                        Spacer(modifier = Modifier.height(14.dp))
                    }

                    Spacer(modifier = Modifier.height(4.dp))

                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(60.dp),
                        contentAlignment = Alignment.Center
                    ) {
                        illustration()
                    }

                    Spacer(modifier = Modifier.height(10.dp))

                    Surface(
                        shape = RoundedCornerShape(10.dp),
                        color = palette.actionButtonBg,
                        border = BorderStroke(1.dp, palette.actionButtonBorder),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = buttonText,
                            fontSize = 12.sp,
                            fontWeight = FontWeight.SemiBold,
                            color = palette.actionButtonContent,
                            textAlign = TextAlign.Center,
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(vertical = 8.dp)
                        )
                    }
                }
            }
        }
    }
}

/**
 * Bookmark Ribbon indicator rendered in the top-right corner, tinted with the active theme's primary color.
 */
@Composable
fun BookmarkRibbon(
    color: Color = MaterialTheme.colorScheme.primary,
    modifier: Modifier = Modifier
) {
    Canvas(modifier = modifier.size(width = 16.dp, height = 22.dp)) {
        val path = Path().apply {
            moveTo(0f, 0f)
            lineTo(size.width, 0f)
            lineTo(size.width, size.height)
            lineTo(size.width / 2f, size.height - 6.dp.toPx())
            lineTo(0f, size.height)
            close()
        }
        drawPath(path = path, color = color)
    }
}

// ----------------- ILLUSTRATIONS -----------------

/**
 * Para Quizzes: Speech bubble with question mark and golden stars.
 */
@Composable
fun QuizIllustration(palette: HomeThemePalette = rememberHomeThemePalette()) {
    Canvas(modifier = Modifier.size(54.dp, 46.dp)) {
        val bubblePath = Path().apply {
            moveTo(8.dp.toPx(), 4.dp.toPx())
            lineTo(size.width - 12.dp.toPx(), 4.dp.toPx())
            quadraticTo(size.width - 6.dp.toPx(), 4.dp.toPx(), size.width - 6.dp.toPx(), 10.dp.toPx())
            lineTo(size.width - 6.dp.toPx(), 30.dp.toPx())
            quadraticTo(size.width - 6.dp.toPx(), 36.dp.toPx(), size.width - 12.dp.toPx(), 36.dp.toPx())
            lineTo(22.dp.toPx(), 36.dp.toPx())
            lineTo(14.dp.toPx(), 44.dp.toPx())
            lineTo(16.dp.toPx(), 36.dp.toPx())
            lineTo(8.dp.toPx(), 36.dp.toPx())
            quadraticTo(2.dp.toPx(), 36.dp.toPx(), 2.dp.toPx(), 30.dp.toPx())
            lineTo(2.dp.toPx(), 10.dp.toPx())
            quadraticTo(2.dp.toPx(), 4.dp.toPx(), 8.dp.toPx(), 4.dp.toPx())
            close()
        }
        drawPath(bubblePath, color = palette.primaryAccent)

        drawCircle(
            color = Color(0xFF0F766E),
            radius = 7.dp.toPx(),
            center = Offset(size.width - 10.dp.toPx(), size.height - 12.dp.toPx())
        )

        drawCircle(color = palette.goldAccent, radius = 2.dp.toPx(), center = Offset(size.width - 4.dp.toPx(), 8.dp.toPx()))
        drawCircle(color = palette.goldAccent, radius = 1.5.dp.toPx(), center = Offset(6.dp.toPx(), size.height - 6.dp.toPx()))
    }
}

/**
 * Seerah Timeline: Rolled parchment scroll with timeline nodes.
 */
@Composable
fun ScrollIllustration(palette: HomeThemePalette = rememberHomeThemePalette()) {
    Canvas(modifier = Modifier.size(54.dp, 44.dp)) {
        val scrollColor = Color(0xFFE2C89A)
        val rollColor = Color(0xFFC7A875)

        drawRoundRect(
            color = rollColor,
            topLeft = Offset(4.dp.toPx(), 4.dp.toPx()),
            size = Size(size.width - 8.dp.toPx(), 7.dp.toPx()),
            cornerRadius = CornerRadius(3.5.dp.toPx(), 3.5.dp.toPx())
        )

        drawRect(
            color = scrollColor,
            topLeft = Offset(7.dp.toPx(), 8.dp.toPx()),
            size = Size(size.width - 14.dp.toPx(), 22.dp.toPx())
        )

        drawRoundRect(
            color = rollColor,
            topLeft = Offset(4.dp.toPx(), 27.dp.toPx()),
            size = Size(size.width - 8.dp.toPx(), 7.dp.toPx()),
            cornerRadius = CornerRadius(3.5.dp.toPx(), 3.5.dp.toPx())
        )

        val timelineY = 20.dp.toPx()
        drawLine(
            color = palette.primaryAccent,
            start = Offset(14.dp.toPx(), timelineY),
            end = Offset(size.width - 14.dp.toPx(), timelineY),
            strokeWidth = 2.dp.toPx()
        )
        drawCircle(color = Color(0xFF0D9488), radius = 3.dp.toPx(), center = Offset(18.dp.toPx(), timelineY))
        drawCircle(color = palette.goldAccent, radius = 3.dp.toPx(), center = Offset(27.dp.toPx(), timelineY))
        drawCircle(color = palette.primaryAccent, radius = 3.dp.toPx(), center = Offset(36.dp.toPx(), timelineY))
    }
}

/**
 * Quranic Lens: Open book with magnifying glass.
 */
@Composable
fun QuranLensIllustration(palette: HomeThemePalette = rememberHomeThemePalette()) {
    Canvas(modifier = Modifier.size(54.dp, 44.dp)) {
        val leftPage = Path().apply {
            moveTo(6.dp.toPx(), 12.dp.toPx())
            lineTo(25.dp.toPx(), 8.dp.toPx())
            lineTo(25.dp.toPx(), 32.dp.toPx())
            lineTo(6.dp.toPx(), 34.dp.toPx())
            close()
        }
        val rightPage = Path().apply {
            moveTo(25.dp.toPx(), 8.dp.toPx())
            lineTo(44.dp.toPx(), 12.dp.toPx())
            lineTo(44.dp.toPx(), 34.dp.toPx())
            lineTo(25.dp.toPx(), 32.dp.toPx())
            close()
        }
        drawPath(leftPage, color = Color(0xFF047857))
        drawPath(rightPage, color = palette.primaryAccent)

        drawRect(
            color = Color(0xFFFEF3C7),
            topLeft = Offset(8.dp.toPx(), 13.dp.toPx()),
            size = Size(15.dp.toPx(), 18.dp.toPx())
        )
        drawRect(
            color = Color(0xFFFFFBEB),
            topLeft = Offset(27.dp.toPx(), 11.dp.toPx()),
            size = Size(15.dp.toPx(), 18.dp.toPx())
        )

        val lensCenter = Offset(32.dp.toPx(), 22.dp.toPx())
        drawCircle(color = Color(0xFF38BDF8), radius = 8.dp.toPx(), center = lensCenter, style = Stroke(width = 2.5.dp.toPx()))
        drawCircle(color = Color(0x6638BDF8), radius = 7.dp.toPx(), center = lensCenter, style = Fill)
        drawLine(
            color = Color(0xFFB45309),
            start = Offset(37.dp.toPx(), 27.dp.toPx()),
            end = Offset(47.dp.toPx(), 37.dp.toPx()),
            strokeWidth = 3.dp.toPx()
        )
    }
}

/**
 * Daily Duas: Cupped praying hands with sparkles and stars.
 */
@Composable
fun DuasIllustration(palette: HomeThemePalette = rememberHomeThemePalette()) {
    Canvas(modifier = Modifier.size(54.dp, 44.dp)) {
        val skinColor = Color(0xFFE8B896)
        val shadowColor = Color(0xFFC99672)

        val leftHand = Path().apply {
            moveTo(14.dp.toPx(), 36.dp.toPx())
            lineTo(18.dp.toPx(), 16.dp.toPx())
            quadraticTo(22.dp.toPx(), 14.dp.toPx(), 25.dp.toPx(), 20.dp.toPx())
            lineTo(25.dp.toPx(), 34.dp.toPx())
            close()
        }
        val rightHand = Path().apply {
            moveTo(38.dp.toPx(), 36.dp.toPx())
            lineTo(34.dp.toPx(), 16.dp.toPx())
            quadraticTo(30.dp.toPx(), 14.dp.toPx(), 27.dp.toPx(), 20.dp.toPx())
            lineTo(27.dp.toPx(), 34.dp.toPx())
            close()
        }

        drawPath(leftHand, color = skinColor)
        drawPath(rightHand, color = skinColor)
        drawLine(color = shadowColor, start = Offset(26.dp.toPx(), 18.dp.toPx()), end = Offset(26.dp.toPx(), 36.dp.toPx()), strokeWidth = 1.5.dp.toPx())

        drawCircle(color = palette.goldAccent, radius = 2.5.dp.toPx(), center = Offset(26.dp.toPx(), 8.dp.toPx()))
        drawCircle(color = palette.goldAccent, radius = 1.5.dp.toPx(), center = Offset(16.dp.toPx(), 10.dp.toPx()))
        drawCircle(color = palette.goldAccent, radius = 1.5.dp.toPx(), center = Offset(36.dp.toPx(), 10.dp.toPx()))
    }
}

// ----------------- BOTTOM NAVIGATION BAR -----------------

/**
 * 4-item Bottom Navigation Bar: Home, Learn, Quiz, Profile.
 */
@Composable
fun HomeBottomNavigationBar(
    selectedIndex: Int,
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onItemSelected: (Int) -> Unit
) {
    NavigationBar(
        containerColor = palette.navBarBg,
        contentColor = palette.textPrimary,
        tonalElevation = 0.dp,
        modifier = Modifier
    ) {
        // 1. Home
        NavigationBarItem(
            selected = selectedIndex == 0,
            onClick = { onItemSelected(0) },
            icon = {
                Icon(
                    imageVector = Icons.Default.Home,
                    contentDescription = "Home",
                    tint = if (selectedIndex == 0) palette.primaryAccent else palette.textMuted
                )
            },
            label = {
                Text(
                    text = "Home",
                    color = if (selectedIndex == 0) palette.primaryAccent else palette.textMuted,
                    fontSize = 11.sp,
                    fontWeight = if (selectedIndex == 0) FontWeight.Bold else FontWeight.Normal
                )
            },
            colors = NavigationBarItemDefaults.colors(
                indicatorColor = palette.navBarIndicator
            )
        )

        // 2. Learn
        NavigationBarItem(
            selected = selectedIndex == 1,
            onClick = { onItemSelected(1) },
            icon = {
                LearnNavIcon(tint = if (selectedIndex == 1) palette.primaryAccent else palette.textMuted)
            },
            label = {
                Text(
                    text = "Learn",
                    color = if (selectedIndex == 1) palette.primaryAccent else palette.textMuted,
                    fontSize = 11.sp,
                    fontWeight = if (selectedIndex == 1) FontWeight.Bold else FontWeight.Normal
                )
            },
            colors = NavigationBarItemDefaults.colors(
                indicatorColor = palette.navBarIndicator
            )
        )

        // 3. Quiz
        NavigationBarItem(
            selected = selectedIndex == 2,
            onClick = { onItemSelected(2) },
            icon = {
                QuizNavIcon(tint = if (selectedIndex == 2) palette.primaryAccent else palette.textMuted)
            },
            label = {
                Text(
                    text = "Quiz",
                    color = if (selectedIndex == 2) palette.primaryAccent else palette.textMuted,
                    fontSize = 11.sp,
                    fontWeight = if (selectedIndex == 2) FontWeight.Bold else FontWeight.Normal
                )
            },
            colors = NavigationBarItemDefaults.colors(
                indicatorColor = palette.navBarIndicator
            )
        )

        // 4. Profile
        NavigationBarItem(
            selected = selectedIndex == 3,
            onClick = { onItemSelected(3) },
            icon = {
                Icon(
                    imageVector = Icons.Default.Person,
                    contentDescription = "Profile",
                    tint = if (selectedIndex == 3) palette.primaryAccent else palette.textMuted
                )
            },
            label = {
                Text(
                    text = "Profile",
                    color = if (selectedIndex == 3) palette.primaryAccent else palette.textMuted,
                    fontSize = 11.sp,
                    fontWeight = if (selectedIndex == 3) FontWeight.Bold else FontWeight.Normal
                )
            },
            colors = NavigationBarItemDefaults.colors(
                indicatorColor = palette.navBarIndicator
            )
        )
    }
}

@Composable
fun LearnNavIcon(tint: Color) {
    Canvas(modifier = Modifier.size(22.dp)) {
        val path = Path().apply {
            moveTo(2.dp.toPx(), 5.dp.toPx())
            lineTo(11.dp.toPx(), 7.dp.toPx())
            lineTo(20.dp.toPx(), 5.dp.toPx())
            lineTo(20.dp.toPx(), 18.dp.toPx())
            lineTo(11.dp.toPx(), 19.5.dp.toPx())
            lineTo(2.dp.toPx(), 18.dp.toPx())
            close()
        }
        drawPath(path, color = tint, style = Stroke(width = 1.8.dp.toPx()))
        drawLine(
            color = tint,
            start = Offset(11.dp.toPx(), 7.dp.toPx()),
            end = Offset(11.dp.toPx(), 19.5.dp.toPx()),
            strokeWidth = 1.8.dp.toPx()
        )
    }
}

@Composable
fun QuizNavIcon(tint: Color) {
    Canvas(modifier = Modifier.size(22.dp)) {
        drawCircle(color = tint, radius = 9.dp.toPx(), center = center, style = Stroke(width = 1.8.dp.toPx()))
        drawCircle(color = tint, radius = 1.2.dp.toPx(), center = Offset(center.x, center.y + 4.5.dp.toPx()))
        val qPath = Path().apply {
            moveTo(center.x - 3.dp.toPx(), center.y - 4.dp.toPx())
            quadraticTo(center.x, center.y - 7.dp.toPx(), center.x + 3.dp.toPx(), center.y - 4.dp.toPx())
            quadraticTo(center.x + 2.dp.toPx(), center.y - 1.dp.toPx(), center.x, center.y + 1.dp.toPx())
        }
        drawPath(qPath, color = tint, style = Stroke(width = 1.8.dp.toPx()))
    }
}

// ----------------- REFLECTION SHEET -----------------

@Composable
fun ReflectionSheetContent(
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onClose: () -> Unit,
    onOpenFullVerse: () -> Unit
) {
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 20.dp, vertical = 12.dp)
            .navigationBarsPadding()
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                text = "Verse Reflection • Surah Al-Baqarah",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
                color = palette.textPrimary
            )
            IconButton(onClick = onClose) {
                Icon(Icons.Default.Close, contentDescription = "Close", tint = palette.textPrimary)
            }
        }

        Spacer(modifier = Modifier.height(12.dp))

        // Arabic Verse
        Card(
            shape = RoundedCornerShape(12.dp),
            colors = CardDefaults.cardColors(containerColor = palette.sheetCardBg),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(modifier = Modifier.padding(14.dp)) {
                Text(
                    text = "رَبَّنَا لَا تُؤَاخِذْنَا إِن نَّسِينَا أَوْ أَخْطَأْنَا ۚ",
                    color = palette.textPrimary,
                    fontSize = 20.sp,
                    fontWeight = FontWeight.Bold,
                    textAlign = TextAlign.Center,
                    lineHeight = 36.sp,
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(modifier = Modifier.height(8.dp))
                Text(
                    text = "\"Our Lord, do not take us to task if we forget or make mistakes.\" (Quran 2:286)",
                    color = palette.textSecondary,
                    fontSize = 13.sp,
                    textAlign = TextAlign.Center,
                    modifier = Modifier.fillMaxWidth()
                )
            }
        }

        Spacer(modifier = Modifier.height(16.dp))

        Text(
            text = "✨ Spiritual Reflection & Lesson",
            fontWeight = FontWeight.Bold,
            color = palette.arabicGreeting,
            fontSize = 15.sp
        )
        Spacer(modifier = Modifier.height(6.dp))
        Text(
            text = "This closing supplication of Surah Al-Baqarah asks Allah for leniency regarding human forgetfulness and unintended errors. In a Hadith Qudsi, Allah responds to this prayer saying: 'I have done so.'",
            color = palette.textSecondary,
            fontSize = 13.sp,
            lineHeight = 19.sp
        )

        Spacer(modifier = Modifier.height(12.dp))

        Text(
            text = "📖 Prophetic Virtue",
            fontWeight = FontWeight.Bold,
            color = palette.goldAccent,
            fontSize = 14.sp
        )
        Spacer(modifier = Modifier.height(4.dp))
        Text(
            text = "The Prophet Muhammad (ﷺ) said: \"Whoever recites the last two verses of Surah Al-Baqarah at night, that will be sufficient for him.\" (Sahih al-Bukhari 5009)",
            color = palette.textMuted,
            fontSize = 12.sp,
            lineHeight = 18.sp
        )

        Spacer(modifier = Modifier.height(20.dp))

        Button(
            onClick = onOpenFullVerse,
            colors = ButtonDefaults.buttonColors(
                containerColor = palette.primaryButtonBg,
                contentColor = palette.primaryButtonContent
            ),
            shape = RoundedCornerShape(10.dp),
            modifier = Modifier.fillMaxWidth()
        ) {
            Text(
                "Open Surah 2:286 in Quran Reader",
                color = palette.primaryButtonContent,
                fontWeight = FontWeight.Bold
            )
            Spacer(modifier = Modifier.width(6.dp))
            Icon(
                imageVector = Icons.AutoMirrored.Filled.ArrowForward,
                contentDescription = null,
                tint = palette.primaryButtonContent,
                modifier = Modifier.size(16.dp)
            )
        }
    }
}

// ----------------- DAILY STREAK DIALOG -----------------

@Composable
fun DailyStreakDialog(
    currentStreak: Int,
    longestStreak: Int,
    isStreakActiveToday: Boolean,
    palette: HomeThemePalette = rememberHomeThemePalette(),
    onDismiss: () -> Unit,
    onClaimStreak: () -> Unit
) {
    AlertDialog(
        onDismissRequest = onDismiss,
        containerColor = palette.sheetBg,
        title = {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                Text(text = "🔥", fontSize = 24.sp)
                Text(
                    text = "Daily Spiritual Streak",
                    fontWeight = FontWeight.Bold,
                    color = palette.textPrimary
                )
            }
        },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth(),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                // Main Streak Highlight Card
                Card(
                    shape = RoundedCornerShape(16.dp),
                    colors = CardDefaults.cardColors(containerColor = palette.sheetCardBg),
                    border = BorderStroke(1.dp, palette.cardBorder),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(16.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Text(
                            text = "$currentStreak",
                            fontSize = 44.sp,
                            fontWeight = FontWeight.ExtraBold,
                            color = palette.streakAccent
                        )
                        Text(
                            text = if (currentStreak == 1) "Day of Consistent Devotion" else "Consecutive Days of Learning",
                            color = palette.textPrimary,
                            fontSize = 13.sp,
                            fontWeight = FontWeight.Medium
                        )
                        Spacer(modifier = Modifier.height(6.dp))
                        Surface(
                            shape = RoundedCornerShape(10.dp),
                            color = palette.actionButtonBg
                        ) {
                            Text(
                                text = "🏆 Longest Record: $longestStreak Days",
                                color = palette.arabicGreeting,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold,
                                modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
                            )
                        }
                    }
                }

                // 7-day Weekly Visual Tracker
                Column(
                    modifier = Modifier.fillMaxWidth(),
                    verticalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    Text(
                        text = "Weekly Activity",
                        color = palette.textMuted,
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Bold
                    )
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        val days = listOf("M", "T", "W", "T", "F", "S", "S")
                        val activeDaysCount = if (currentStreak <= 0) 0 else ((currentStreak - 1) % 7 + 1)
                        for (i in 0..6) {
                            val isCompleted = i < activeDaysCount
                            Column(
                                horizontalAlignment = Alignment.CenterHorizontally,
                                verticalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                Box(
                                    modifier = Modifier
                                        .size(32.dp)
                                        .background(
                                            color = if (isCompleted) palette.primaryAccent else palette.sheetCardBg,
                                            shape = CircleShape
                                        ),
                                    contentAlignment = Alignment.Center
                                ) {
                                    if (isCompleted) {
                                        Text(text = "✓", color = Color.White, fontSize = 14.sp, fontWeight = FontWeight.Bold)
                                    } else {
                                        Box(
                                            modifier = Modifier
                                                .size(6.dp)
                                                .background(palette.textMuted, CircleShape)
                                        )
                                    }
                                }
                                Text(text = days[i], color = palette.textMuted, fontSize = 10.sp, fontWeight = FontWeight.SemiBold)
                            }
                        }
                    }
                }

                // Hadith / Spiritual Quote
                Card(
                    shape = RoundedCornerShape(12.dp),
                    colors = CardDefaults.cardColors(containerColor = palette.quoteCardBg)
                ) {
                    Text(
                        text = "\"The most beloved of deeds to Allah are those that are most consistent, even if they are few.\" — Sahih al-Bukhari",
                        color = palette.textSecondary,
                        fontSize = 11.sp,
                        lineHeight = 16.sp,
                        fontStyle = androidx.compose.ui.text.font.FontStyle.Italic,
                        modifier = Modifier.padding(12.dp)
                    )
                }

                // Check-in action button
                if (!isStreakActiveToday) {
                    Button(
                        onClick = {
                            onClaimStreak()
                            onDismiss()
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = palette.streakAccent),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = "⚡ Claim Today's Streak",
                            color = Color.White,
                            fontWeight = FontWeight.Bold,
                            fontSize = 14.sp
                        )
                    }
                } else {
                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = palette.actionButtonBg,
                        border = BorderStroke(1.dp, palette.actionButtonBorder),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(12.dp),
                            horizontalArrangement = Arrangement.Center,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text(
                                text = "✅ Streak Maintained for Today!",
                                color = palette.arabicGreeting,
                                fontWeight = FontWeight.Bold,
                                fontSize = 13.sp
                            )
                        }
                    }
                }
            }
        },
        confirmButton = {},
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text("Close", color = palette.textMuted)
            }
        }
    )
}

// ----------------- APP EXPERIENCE FEEDBACK -----------------

private fun copyPlayReview(context: Context, text: String): Boolean {
    val review = text.trim()
    if (review.isEmpty()) return false
    val clipboard = context.getSystemService(Context.CLIPBOARD_SERVICE) as ClipboardManager
    clipboard.setPrimaryClip(ClipData.newPlainText("Eternal Echo review", review))
    return true
}

private fun openPlayStoreListing(context: Context) {
    val packageName = context.packageName
    val market = Intent(Intent.ACTION_VIEW, Uri.parse("market://details?id=$packageName")).apply {
        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    }
    try {
        context.startActivity(market)
    } catch (_: Exception) {
        context.startActivity(
            Intent(
                Intent.ACTION_VIEW,
                Uri.parse("https://play.google.com/store/apps/details?id=$packageName")
            ).apply { addFlags(Intent.FLAG_ACTIVITY_NEW_TASK) }
        )
    }
}

/**
 * In-Page Feedback Card displayed at the bottom of the home front page.
 */
@Composable
fun HomeFeedbackCard(
    palette: HomeThemePalette,
    onOpenFeedback: () -> Unit
) {
    Card(
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = palette.cardBg),
        border = BorderStroke(1.dp, palette.cardBorder),
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(16.dp))
            .clickable { onOpenFeedback() }
            .testTag("home_feedback_card")
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 14.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween
        ) {
            Row(
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp),
                modifier = Modifier.weight(1f)
            ) {
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = palette.actionButtonBg,
                    border = BorderStroke(1.dp, palette.actionButtonBorder),
                    modifier = Modifier.size(40.dp)
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        Icon(
                            imageVector = Icons.Outlined.Star,
                            contentDescription = null,
                            tint = palette.goldAccent,
                            modifier = Modifier.size(20.dp)
                        )
                    }
                }
                Column {
                    Text(
                        text = "How are we doing?",
                        color = palette.textPrimary,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Bold
                    )
                    Text(
                        text = "A short note helps us improve the journey",
                        color = palette.textMuted,
                        fontSize = 11.sp
                    )
                }
            }

            Surface(
                shape = RoundedCornerShape(8.dp),
                color = palette.primaryButtonBg
            ) {
                Text(
                    text = "Feedback",
                    color = palette.primaryButtonContent,
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold,
                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp)
                )
            }
        }
    }
}

/**
 * Modal Bottom Sheet asking for user experience feedback and rating.
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AppFeedbackBottomSheet(
    palette: HomeThemePalette,
    onDismiss: () -> Unit,
    onSubmitFeedback: (rating: Int, category: String, message: String, onSuccess: () -> Unit, onError: (String) -> Unit) -> Unit
) {
    var rating by remember { mutableIntStateOf(5) }
    var selectedCategory by remember { mutableStateOf("app_experience") }
    var message by remember { mutableStateOf("") }
    var isSubmitting by remember { mutableStateOf(false) }
    var isSuccess by remember { mutableStateOf(false) }
    var reviewCopied by remember { mutableStateOf(false) }
    var errorMessage by remember { mutableStateOf<String?>(null) }
    val context = LocalContext.current
    val reviewText = message.trim()
    val goodRating = rating >= 4

    val categories = listOf(
        "app_experience" to "🌟 Overall App",
        "content" to "📖 Quran & Duas",
        "feature_request" to "💡 Feature Idea",
        "bug" to "🐞 Report Issue"
    )

    ModalBottomSheet(
        onDismissRequest = onDismiss,
        containerColor = palette.sheetBg,
        contentColor = palette.textPrimary
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
                .imePadding()
                .navigationBarsPadding()
                .padding(horizontal = 24.dp, vertical = 12.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            if (isSuccess) {
                Spacer(modifier = Modifier.height(16.dp))
                Text(text = "✨", fontSize = 42.sp)
                Spacer(modifier = Modifier.height(8.dp))
                Text(
                    text = "JazakAllahu Khairan!",
                    fontSize = 22.sp,
                    fontWeight = FontWeight.Bold,
                    color = palette.textPrimary
                )
                Spacer(modifier = Modifier.height(8.dp))
                Text(
                    text = when {
                        goodRating && reviewText.isNotEmpty() ->
                            "Your review is copied. Open Google Play and paste it."
                        goodRating ->
                            "A rating on Google Play helps others find The Eternal Echo."
                        else ->
                            "Thank you for your valuable feedback. May Allah bless you in your spiritual and educational journey."
                    },
                    fontSize = 13.sp,
                    color = palette.textSecondary,
                    textAlign = TextAlign.Center,
                    lineHeight = 18.sp
                )
                Spacer(modifier = Modifier.height(24.dp))
                if (goodRating && reviewText.isNotEmpty()) {
                    OutlinedButton(
                        onClick = { reviewCopied = copyPlayReview(context, reviewText) },
                        shape = RoundedCornerShape(12.dp),
                        border = BorderStroke(1.dp, palette.cardBorder),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text(
                            text = if (reviewCopied) "Review copied" else "Copy review",
                            color = palette.textPrimary,
                            fontWeight = FontWeight.Bold
                        )
                    }
                    Spacer(modifier = Modifier.height(8.dp))
                }
                if (goodRating) {
                    Button(
                        onClick = { openPlayStoreListing(context) },
                        colors = ButtonDefaults.buttonColors(containerColor = palette.primaryButtonBg),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Open Google Play", color = palette.primaryButtonContent, fontWeight = FontWeight.Bold)
                    }
                    Spacer(modifier = Modifier.height(8.dp))
                    TextButton(onClick = onDismiss, modifier = Modifier.fillMaxWidth()) {
                        Text("Close", color = palette.textMuted, fontWeight = FontWeight.Bold)
                    }
                } else {
                    Button(
                        onClick = onDismiss,
                        colors = ButtonDefaults.buttonColors(containerColor = palette.primaryButtonBg),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Close", color = palette.primaryButtonContent, fontWeight = FontWeight.Bold)
                    }
                }
                Spacer(modifier = Modifier.height(16.dp))
            } else {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        Text(text = "⭐", fontSize = 20.sp)
                        Text(
                            text = "How is your experience?",
                            fontSize = 18.sp,
                            fontWeight = FontWeight.Bold,
                            color = palette.textPrimary
                        )
                    }
                    IconButton(onClick = onDismiss) {
                        Icon(Icons.Default.Close, contentDescription = "Close", tint = palette.textMuted)
                    }
                }

                Text(
                    text = "Help us improve The Eternal Echo with your ratings & suggestions.",
                    fontSize = 12.sp,
                    color = palette.textMuted,
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(top = 2.dp, bottom = 14.dp)
                )

                // 5 Star Rating Selector
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = palette.sheetCardBg,
                    border = BorderStroke(1.dp, palette.cardBorder),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(vertical = 12.dp, horizontal = 8.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Row(
                            horizontalArrangement = Arrangement.Center,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            for (i in 1..5) {
                                val isSelected = i <= rating
                                IconButton(
                                    onClick = { rating = i },
                                    modifier = Modifier.size(42.dp)
                                ) {
                                    Icon(
                                        imageVector = if (isSelected) Icons.Filled.Star else Icons.Outlined.Star,
                                        contentDescription = "Star $i",
                                        tint = if (isSelected) palette.goldAccent else palette.textMuted,
                                        modifier = Modifier.size(30.dp)
                                    )
                                }
                            }
                        }
                        Text(
                            text = when (rating) {
                                5 -> "Exceptional! ⭐ 5/5"
                                4 -> "Great! 👍 4/5"
                                3 -> "Good 🙂 3/5"
                                2 -> "Needs Improvement 🛠️ 2/5"
                                else -> "Poor ⚠️ 1/5"
                            },
                            fontSize = 12.sp,
                            fontWeight = FontWeight.Bold,
                            color = palette.goldAccent,
                            modifier = Modifier.padding(top = 2.dp)
                        )
                    }
                }

                Spacer(modifier = Modifier.height(14.dp))

                // Category selector chips
                Text(
                    text = "Category",
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold,
                    color = palette.textMuted,
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(modifier = Modifier.height(6.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    categories.take(2).forEach { (catKey, catLabel) ->
                        val isCatSelected = selectedCategory == catKey
                        Surface(
                            shape = RoundedCornerShape(10.dp),
                            color = if (isCatSelected) palette.primaryButtonBg else palette.sheetCardBg,
                            border = BorderStroke(1.dp, if (isCatSelected) palette.primaryAccent else palette.cardBorder),
                            modifier = Modifier
                                .weight(1f)
                                .clip(RoundedCornerShape(10.dp))
                                .clickable { selectedCategory = catKey }
                        ) {
                            Text(
                                text = catLabel,
                                fontSize = 11.sp,
                                fontWeight = if (isCatSelected) FontWeight.Bold else FontWeight.Medium,
                                color = if (isCatSelected) palette.primaryButtonContent else palette.textSecondary,
                                textAlign = TextAlign.Center,
                                modifier = Modifier.padding(vertical = 8.dp)
                            )
                        }
                    }
                }
                Spacer(modifier = Modifier.height(6.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    categories.drop(2).forEach { (catKey, catLabel) ->
                        val isCatSelected = selectedCategory == catKey
                        Surface(
                            shape = RoundedCornerShape(10.dp),
                            color = if (isCatSelected) palette.primaryButtonBg else palette.sheetCardBg,
                            border = BorderStroke(1.dp, if (isCatSelected) palette.primaryAccent else palette.cardBorder),
                            modifier = Modifier
                                .weight(1f)
                                .clip(RoundedCornerShape(10.dp))
                                .clickable { selectedCategory = catKey }
                        ) {
                            Text(
                                text = catLabel,
                                fontSize = 11.sp,
                                fontWeight = if (isCatSelected) FontWeight.Bold else FontWeight.Medium,
                                color = if (isCatSelected) palette.primaryButtonContent else palette.textSecondary,
                                textAlign = TextAlign.Center,
                                modifier = Modifier.padding(vertical = 8.dp)
                            )
                        }
                    }
                }

                Spacer(modifier = Modifier.height(14.dp))

                // Comments input
                OutlinedTextField(
                    value = message,
                    onValueChange = { if (it.length <= 1000) message = it },
                    placeholder = {
                        Text(
                            if (goodRating) {
                                "Write a short review. We will copy it so you can paste it on Google Play."
                            } else {
                                "Share your thoughts, suggestions, or ideas (Optional)..."
                            },
                            fontSize = 12.sp,
                            color = palette.textMuted
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp),
                    colors = OutlinedTextFieldDefaults.colors(
                        focusedBorderColor = palette.primaryAccent,
                        unfocusedBorderColor = palette.cardBorder,
                        focusedTextColor = palette.textPrimary,
                        unfocusedTextColor = palette.textPrimary,
                        cursorColor = palette.primaryAccent
                    ),
                    maxLines = 4,
                    minLines = 3
                )
                if (goodRating) {
                    Text(
                        text = "A 4 or 5 star note is copied for you, ready to paste on Google Play.",
                        fontSize = 11.sp,
                        color = palette.primaryAccent,
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(top = 6.dp)
                    )
                }

                if (errorMessage != null) {
                    Text(
                        text = errorMessage ?: "",
                        color = MaterialTheme.colorScheme.error,
                        fontSize = 11.sp,
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(top = 4.dp)
                    )
                }

                Spacer(modifier = Modifier.height(18.dp))

                // Buttons
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(10.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    OutlinedButton(
                        onClick = onDismiss,
                        shape = RoundedCornerShape(12.dp),
                        border = BorderStroke(1.dp, palette.cardBorder),
                        modifier = Modifier.weight(1f)
                    ) {
                        Text("Maybe Later", color = palette.textMuted, fontSize = 12.sp)
                    }

                    Button(
                        onClick = {
                            isSubmitting = true
                            errorMessage = null
                            onSubmitFeedback(
                                rating,
                                selectedCategory,
                                message,
                                {
                                    isSubmitting = false
                                    if (rating >= 4 && message.trim().isNotEmpty()) {
                                        reviewCopied = copyPlayReview(context, message)
                                    }
                                    isSuccess = true
                                },
                                { err ->
                                    isSubmitting = false
                                    errorMessage = err
                                }
                            )
                        },
                        enabled = !isSubmitting,
                        shape = RoundedCornerShape(12.dp),
                        colors = ButtonDefaults.buttonColors(containerColor = palette.primaryButtonBg),
                        modifier = Modifier.weight(1.4f)
                    ) {
                        if (isSubmitting) {
                            CircularProgressIndicator(
                                modifier = Modifier.size(16.dp),
                                color = palette.primaryButtonContent,
                                strokeWidth = 2.dp
                            )
                            Spacer(modifier = Modifier.width(6.dp))
                        }
                        Text(
                            text = if (isSubmitting) "Submitting..." else "Submit Feedback",
                            color = palette.primaryButtonContent,
                            fontWeight = FontWeight.Bold,
                            fontSize = 12.sp
                        )
                    }
                }

                Spacer(modifier = Modifier.height(14.dp))
            }
        }
    }
}

@Composable
private fun CompetitionHomeCard(
    palette: HomeThemePalette,
    onClick: () -> Unit
) {
    val repository = remember { com.asloobulhayat.eternalecho.data.DefaultDataRepository() }
    var title by remember { mutableStateOf("Season competition") }
    var subtitle by remember { mutableStateOf("Earn points, keep a streak, and unlock the planner.") }
    var status by remember { mutableStateOf("Upcoming") }

    LaunchedEffect(Unit) {
        repository.getCompetitionCurrent().getOrNull()?.let { snapshot ->
            title = snapshot.title
            status = snapshot.status
            subtitle = "Reach ${snapshot.progress.unlockPoints} points and a ${snapshot.progress.unlockStreakDays}-day streak to unlock the planner."
        }
    }

    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick),
        shape = RoundedCornerShape(20.dp),
        colors = CardDefaults.cardColors(containerColor = palette.cardBg)
    ) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text(status.uppercase(), style = MaterialTheme.typography.labelSmall, color = palette.primaryAccent, fontWeight = FontWeight.Black)
            Text(title, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = palette.textPrimary)
            Text(subtitle, style = MaterialTheme.typography.bodySmall, color = palette.textSecondary)
        }
    }
}

