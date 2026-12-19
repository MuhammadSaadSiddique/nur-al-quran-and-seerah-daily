package com.asloobulhayat.eternalecho.ui.kids

import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.tween
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ExperimentalLayoutApi
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.offset
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.outlined.Star
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material3.Button
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableLongStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.draw.clipToBounds
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import android.os.SystemClock
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import com.asloobulhayat.eternalecho.R
import com.asloobulhayat.eternalecho.security.SecurePreferences
import com.asloobulhayat.eternalecho.theme.ArabicVerseFont
import com.asloobulhayat.eternalecho.ui.components.PressableScale
import com.asloobulhayat.eternalecho.ui.home.HomeThemePalette
import kotlin.random.Random
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

private const val PopupRoundMs = 3_600L

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun KidsShelfScreen(
    onBack: () -> Unit,
    onPlay: (String) -> Unit,
    onLeaderboard: () -> Unit,
    onQuiz: () -> Unit = {},
    onSalah: () -> Unit = {},
    onQuran: () -> Unit = {},
    onFajr: () -> Unit = {},
    kidsLocked: Boolean = false,
    onEntered: () -> Unit = {},
    modifier: Modifier = Modifier,
) {
    if (!kidsLocked) {
        KidsChildGate(onBack = onBack, onEntered = onEntered)
        return
    }
    val scheme = MaterialTheme.colorScheme
    val childAge = SecurePreferences.getInstance(LocalContext.current).getInt("child_age", 0)
    val little = childAge in 4..7
    var showLetters by remember { mutableStateOf(false) }
    val visibleGames = if (showLetters) KidsCatalog.games.filter { it.category == "LETTERS" } else KidsCatalog.games
    Scaffold(
        modifier = modifier.fillMaxSize(),
        containerColor = scheme.background,
        topBar = {
            TopAppBar(
                title = { Text("Kids games", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = scheme.background,
                    titleContentColor = scheme.onBackground,
                    navigationIconContentColor = scheme.onBackground,
                ),
            )
        },
    ) { padding ->
        LazyVerticalGrid(
            columns = GridCells.Fixed(2),
            modifier = Modifier.fillMaxSize().padding(padding),
            contentPadding = PaddingValues(16.dp),
            horizontalArrangement = Arrangement.spacedBy(12.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            item(span = { GridItemSpan(2) }) {
                val accountName = SecurePreferences
                    .getInstance(LocalContext.current)
                    .getString("user_name", "")
                    ?.trim()
                    .orEmpty()
                if (little && !showLetters) {
                    KidsPictureHome(
                        onLetters = { showLetters = true },
                        onPlay = { onPlay("balloon-pop") },
                        onSalah = onSalah,
                        onQuran = onQuran,
                        onLeaderboard = onLeaderboard,
                    )
                } else if (showLetters) {
                    Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                        TextButton(onClick = { showLetters = false }) { Text("Home") }
                        TextButton(onClick = onLeaderboard) { Text("Fastest times") }
                    }
                } else {
                    KidsShelfIntro(onLeaderboard, onQuiz, onSalah, onQuran, onFajr, accountName, onBack)
                }
            }
            if (!little || showLetters) visibleGames.forEachIndexed { index, game ->
                val previous = visibleGames.getOrNull(index - 1)?.category
                if (game.category != previous) {
                    item(key = "section-${game.category}", span = { GridItemSpan(2) }) {
                        Text(
                            kidsCategoryLabel(game.category),
                            color = scheme.onBackground,
                            fontWeight = FontWeight.Black,
                            fontSize = 20.sp,
                            modifier = Modifier.padding(top = 8.dp),
                        )
                    }
                }
                item(key = game.slug) {
                    KidsGameCard(game, onClick = { onPlay(game.slug) })
                }
            }
        }
    }
}

@Composable
private fun KidsShelfIntro(
    onLeaderboard: () -> Unit,
    onQuiz: () -> Unit,
    onSalah: () -> Unit,
    onQuran: () -> Unit,
    onFajr: () -> Unit,
    accountName: String,
    onParentReturn: () -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val switched = accountName.isNotBlank()
    var profile by remember {
        mutableStateOf(if (switched) KidsProfileStore.forAccount(context, accountName) else KidsProfileStore.read(context))
    }
    var editing by remember { mutableStateOf(!switched && profile == null) }
    Column(verticalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.padding(bottom = 8.dp)) {
        Text("What will you do?", color = MaterialTheme.colorScheme.onBackground, fontWeight = FontWeight.Black, fontSize = 32.sp)
        if (accountName.isNotBlank()) {
            Text("Playing as $accountName", color = MaterialTheme.colorScheme.onBackground, fontWeight = FontWeight.Bold)
        }
        Text("Pick one activity and finish it. A parent PIN returns this phone to the parent account.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        TextButton(onClick = onParentReturn) { Text("Back to parent account") }
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            KidsActivityCard("★", "Quiz", "20 easy questions", onQuiz, Modifier.weight(1f))
            KidsActivityCard("ق", "Quran", "Read a surah", onQuran, Modifier.weight(1f))
            KidsActivityCard("●", "Salah", "Today's times", onSalah, Modifier.weight(1f))
        }
        Button(onClick = onFajr, modifier = Modifier.fillMaxWidth()) { Text("Kids of Fajr") }
        Text("Share today's story, picture, and social post. A parent approves it before it shows.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 13.sp)
        TextButton(onClick = onLeaderboard) { Text("Fastest times") }
        if (!switched && profile != null && !editing) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text("${profile!!.name} · age ${profile!!.age} · ${profile!!.classLabel}", color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Bold)
                TextButton(onClick = { editing = true }) { Text("Change") }
            }
        } else if (!switched) {
            KidsProfileForm(profile, scope) { saved ->
                KidsProfileStore.save(context, saved)
                profile = saved
                editing = false
            }
        }
    }
}

@Composable
private fun KidsProfileForm(existing: KidsProfile?, scope: kotlinx.coroutines.CoroutineScope, onSaved: (KidsProfile) -> Unit) {
    val context = LocalContext.current
    var name by remember(existing) { mutableStateOf(existing?.name.orEmpty()) }
    var age by remember(existing) { mutableStateOf((existing?.age ?: 7).toString()) }
    var className by remember(existing) { mutableStateOf(existing?.className.orEmpty()) }
    var error by remember { mutableStateOf("") }
    var saving by remember { mutableStateOf(false) }
    Column(verticalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
        Text("Who is playing?", fontWeight = FontWeight.Black, fontSize = 22.sp, color = MaterialTheme.colorScheme.onBackground)
        Text("Name, age, and class are used on the leaderboard and the picture at the end.", color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 13.sp)
        OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("Child's name") }, singleLine = true, modifier = Modifier.fillMaxWidth())
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            OutlinedTextField(value = age, onValueChange = { age = it.filter { ch -> ch.isDigit() }.take(2) }, label = { Text("Age") }, singleLine = true, modifier = Modifier.weight(1f))
            OutlinedTextField(value = className, onValueChange = { className = it.take(24) }, label = { Text("Class") }, singleLine = true, modifier = Modifier.weight(1f))
        }
        if (error.isNotBlank()) Text(error, color = MaterialTheme.colorScheme.tertiary, fontWeight = FontWeight.Bold)
        Button(
            enabled = !saving,
            onClick = {
                val years = age.toIntOrNull()
                if (name.trim().length < 2 || years == null || years !in 4..16 || className.isBlank()) {
                    error = "Enter a name, an age from 4 to 16, and a class."
                    return@Button
                }
                saving = true
                error = ""
                scope.launch {
                    try {
                        onSaved(KidsRemote.savePlayer(name.trim(), years, className.trim(), existing?.token))
                    } catch (cancel: kotlinx.coroutines.CancellationException) {
                        throw cancel
                    } catch (failure: Exception) {
                        error = failure.message ?: "The profile could not be saved."
                    }
                    saving = false
                }
            },
        ) { Text(if (saving) "Saving…" else if (existing == null) "Start playing" else "Save") }
    }
}

@Composable
private fun KidsActivityCard(
    mark: String,
    title: String,
    line: String,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
) {
    val scheme = MaterialTheme.colorScheme
    Column(
        modifier = modifier
            .height(118.dp)
            .clip(RoundedCornerShape(22.dp))
            .background(if (title == "Salah") scheme.tertiaryContainer else if (title == "Quiz") scheme.primary else scheme.primaryContainer)
            .clickable(onClick = onClick)
            .padding(12.dp),
        verticalArrangement = Arrangement.SpaceBetween,
    ) {
        Text(mark, color = if (title == "Quiz") scheme.onPrimary else if (title == "Salah") scheme.onTertiaryContainer else scheme.onPrimaryContainer, fontSize = 22.sp, fontWeight = FontWeight.Black)
        Column {
            Text(title, color = if (title == "Quiz") scheme.onPrimary else if (title == "Salah") scheme.onTertiaryContainer else scheme.onPrimaryContainer, fontWeight = FontWeight.Black, fontSize = 16.sp)
            Text(line, color = if (title == "Quiz") scheme.onPrimary.copy(alpha = 0.8f) else if (title == "Salah") scheme.onTertiaryContainer.copy(alpha = 0.8f) else scheme.onPrimaryContainer.copy(alpha = 0.8f), fontSize = 11.sp, maxLines = 2)
        }
    }
}

@Composable
private fun KidsPictureHome(
    onLetters: () -> Unit,
    onPlay: () -> Unit,
    onSalah: () -> Unit,
    onQuran: () -> Unit,
    onLeaderboard: () -> Unit,
) {
    Column(verticalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.padding(bottom = 8.dp)) {
        Text("What will you do?", color = MaterialTheme.colorScheme.onBackground, fontWeight = FontWeight.Black, fontSize = 32.sp)
        Text("Pick one.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            KidsPhotoTile("Letters", "Tap the right letter.", R.drawable.kids_letters, onLetters, Modifier.weight(1f))
            KidsPhotoTile("Play", "Pop the balloons.", R.drawable.kids_play, onPlay, Modifier.weight(1f))
        }
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            KidsPhotoTile("Salah", "Today's prayer times.", R.drawable.kids_salah, onSalah, Modifier.weight(1f))
            KidsPhotoTile("A short surah", "Read Al-Ikhlas.", R.drawable.kids_quran, onQuran, Modifier.weight(1f))
        }
        Button(onClick = onLeaderboard, modifier = Modifier.fillMaxWidth()) { Text("Fastest times") }
    }
}

@Composable
private fun KidsPhotoTile(title: String, line: String, image: Int, onClick: () -> Unit, modifier: Modifier = Modifier) {
    Column(
        modifier
            .clip(RoundedCornerShape(24.dp))
            .background(MaterialTheme.colorScheme.surface)
            .clickable(onClick = onClick),
    ) {
        Image(
            painterResource(image),
            contentDescription = null,
            modifier = Modifier.fillMaxWidth().height(110.dp),
            contentScale = ContentScale.Crop,
        )
        Column(Modifier.padding(12.dp)) {
            Text(title, color = MaterialTheme.colorScheme.onSurface, fontWeight = FontWeight.Black, fontSize = 18.sp)
            Text(line, color = MaterialTheme.colorScheme.onSurfaceVariant, fontSize = 12.sp)
        }
    }
}

private fun kidsCategoryLabel(category: String): String = when (category) {
    "LETTERS" -> "Letters"
    "QAIDA & TAJWEED" -> "Qaida and tajweed"
    "DUAS & SALAH" -> "Duas and salah"
    "SEERAH" -> "Seerah"
    else -> "Stories and quiz"
}

@Composable
private fun KidsGameCard(game: KidsGame, onClick: () -> Unit) {
    val scheme = MaterialTheme.colorScheme
    val background = if (game.ink) scheme.primaryContainer else scheme.surface
    val titleColor = if (game.ink) scheme.onPrimaryContainer else scheme.onSurface
    val bodyColor = if (game.ink) scheme.onPrimaryContainer.copy(alpha = 0.82f) else scheme.onSurfaceVariant
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(24.dp))
            .background(background)
            .border(1.dp, scheme.outlineVariant, RoundedCornerShape(24.dp))
            .clickable(onClick = onClick),
    ) {
        Image(
            painterResource(kidsPhoto(game)),
            contentDescription = null,
            modifier = Modifier.fillMaxWidth().height(96.dp),
            contentScale = ContentScale.Crop,
        )
        Column(Modifier.padding(14.dp).heightIn(min = 132.dp)) {
        Text(game.title, color = titleColor, fontWeight = FontWeight.Black, fontSize = 18.sp, maxLines = 2)
        Text(game.blurb, color = bodyColor, fontSize = 12.sp, maxLines = 2, overflow = TextOverflow.Ellipsis)
        Spacer(Modifier.height(8.dp))
        Text(
            "Play",
            color = scheme.onPrimary,
            fontWeight = FontWeight.Black,
            fontSize = 13.sp,
            modifier = Modifier
                .clip(RoundedCornerShape(20.dp))
                .background(scheme.primary)
                .padding(horizontal = 12.dp, vertical = 6.dp),
        )
        }
    }
}

private fun kidsPhoto(game: KidsGame): Int {
    if (game.slug == "balloon-pop") return R.drawable.kids_play
    return when (game.category) {
        "LETTERS" -> R.drawable.kids_letters
        "QAIDA & TAJWEED" -> R.drawable.kids_quran
        "DUAS & SALAH" -> R.drawable.kids_salah
        "SEERAH" -> R.drawable.kids_quiz
        else -> R.drawable.kids_quiz
    }
}

@Composable
fun KidsHomeCard(palette: HomeThemePalette, onClick: () -> Unit, modifier: Modifier = Modifier) {
    PressableScale(onClick = onClick, modifier = modifier.fillMaxWidth()) {
        Card(
            shape = RoundedCornerShape(18.dp),
            colors = CardDefaults.cardColors(containerColor = palette.cardBg),
            border = BorderStroke(1.dp, palette.cardBorder),
            modifier = Modifier.fillMaxWidth(),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 14.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Box(
                    modifier = Modifier.size(44.dp).clip(CircleShape).background(palette.actionButtonBg),
                    contentAlignment = Alignment.Center,
                ) {
                    Text("ب", fontFamily = ArabicVerseFont, fontSize = 22.sp, color = palette.primaryAccent)
                }
                Column(Modifier.weight(1f).padding(horizontal = 12.dp)) {
                    Text("Kids games", color = palette.textPrimary, fontWeight = FontWeight.Bold, fontSize = 15.sp)
                    Text(
                        "Letters, qaida, wudu, salah, and stories",
                        color = palette.textSecondary,
                        fontSize = 12.sp,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                }
                Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = "Open kids games", tint = palette.textMuted)
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class, ExperimentalLayoutApi::class)
@Composable
fun KidsPlayScreen(slug: String, onBack: () -> Unit, modifier: Modifier = Modifier) {
    val scheme = MaterialTheme.colorScheme
    val game = KidsCatalog.find(slug)
    if (game == null) {
        Scaffold(modifier = modifier) { padding ->
            Column(Modifier.padding(padding).padding(24.dp)) {
                Text("That game is not here.")
                TextButton(onClick = onBack) { Text("Back") }
            }
        }
        return
    }
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val switchedName = com.asloobulhayat.eternalecho.security.SecurePreferences
        .getInstance(context)
        .getString("user_name", "")
        ?.trim()
        .orEmpty()
        .takeIf { KidsLock.active(context) }
    var profile by remember {
        mutableStateOf(
            if (!switchedName.isNullOrBlank()) KidsProfileStore.forAccount(context, switchedName) else KidsProfileStore.read(context)
        )
    }
    if (profile == null) {
        Scaffold(
            modifier = modifier.fillMaxSize(),
            containerColor = scheme.background,
            topBar = {
                TopAppBar(
                    title = { Text(game.title, fontWeight = FontWeight.Black) },
                    navigationIcon = {
                        IconButton(onClick = onBack) {
                            Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "All games")
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = scheme.background,
                        titleContentColor = scheme.onBackground,
                        navigationIconContentColor = scheme.onBackground,
                    ),
                )
            },
        ) { padding ->
            Column(Modifier.padding(padding).padding(20.dp).verticalScroll(rememberScrollState())) {
                KidsProfileForm(null, scope) { saved ->
                    KidsProfileStore.save(context, saved)
                    profile = saved
                }
            }
        }
        return
    }
    val child = profile!!
    val random = remember(slug) { Random.Default }
    var play by remember(slug) { mutableStateOf(startKids(game, random)) }
    val clock = remember(slug) { KidsClock { SystemClock.elapsedRealtime() } }
    var shownMs by remember(slug) { mutableLongStateOf(0L) }
    var finishedMs by remember(slug) { mutableLongStateOf(0L) }
    var rankText by remember(slug) { mutableStateOf("") }
    var boardRows by remember(slug) { mutableStateOf<List<KidsRankRow>>(emptyList()) }
    var submitted by remember(slug) { mutableStateOf(false) }
    var savePng by remember { mutableStateOf<ByteArray?>(null) }
    val saveLauncher = rememberLauncherForActivityResult(ActivityResultContracts.CreateDocument("image/png")) { uri ->
        val bytes = savePng ?: return@rememberLauncherForActivityResult
        if (uri == null) return@rememberLauncherForActivityResult
        context.contentResolver.openOutputStream(uri)?.use { it.write(bytes) }
    }
    LaunchedEffect(slug) {
        while (true) {
            shownMs = clock.now() + play.penaltyMs
            delay(250)
        }
    }
    LaunchedEffect(play.phase, play.round, play.score, play.feedback, play.token) {
        val fresh = play.phase == KidsPhase.PLAY && play.round == 1 && play.score == 0 && play.feedback == null && play.token <= 1
        if (fresh) {
            clock.reset()
            submitted = false
            rankText = ""
            boardRows = emptyList()
            finishedMs = 0L
        } else if (play.feedback != null || play.phase == KidsPhase.DONE) {
            clock.freeze()
        } else {
            clock.resume()
        }
        shownMs = clock.now() + play.penaltyMs
    }
    LaunchedEffect(play.phase, play.token) {
        if (play.phase != KidsPhase.DONE || submitted) return@LaunchedEffect
        submitted = true
        clock.freeze()
        val time = clock.now() + play.penaltyMs
        finishedMs = time
        shownMs = time
        val stars = kidsStars(game, play)
        val points = play.score
        var rows = emptyList<KidsRankRow>()
        val message = try {
            val ready = KidsRemote.readyProfile(child)
            KidsProfileStore.save(context, ready)
            profile = ready
            val rank = KidsRemote.submitScore(ready, slug, time, stars, points)
            if (rank.saved && rank.best) {
                rows = KidsRemote.leaderboard(slug).second
            }
            rank.message
        } catch (cancel: kotlinx.coroutines.CancellationException) {
            throw cancel
        } catch (failure: Exception) {
            failure.message?.takeIf { it.isNotBlank() }
                ?: "The time is on this picture. The leaderboard could not be reached."
        }
        if (play.phase == KidsPhase.DONE) {
            rankText = message
            boardRows = rows
        }
    }

    LaunchedEffect(play.token, play.phase) {
        if (play.phase != KidsPhase.PLAY || play.feedback != null) return@LaunchedEffect
        if (play.board !is KidsBoard.Balloons) return@LaunchedEffect
        val token = play.token
        delay(7_800)
        if (play.token == token) play = reduceKids(play, game, KidsAction.BalloonEscape, random)
    }
    LaunchedEffect(play.token, play.phase) {
        if (play.phase != KidsPhase.PLAY || play.feedback != null) return@LaunchedEffect
        if (play.board !is KidsBoard.Popup) return@LaunchedEffect
        val token = play.token
        delay(PopupRoundMs)
        if (play.token == token) play = reduceKids(play, game, KidsAction.PopupHide, random)
    }
    val memoryBusy = (play.board as? KidsBoard.Memory)?.busy == true
    LaunchedEffect(play.token, memoryBusy) {
        if (!memoryBusy) return@LaunchedEffect
        delay(750)
        play = reduceKids(play, game, KidsAction.MemoryClose, random)
    }
    val joinHold = (play.board as? KidsBoard.Prompt)?.hold == true
    val joinShown = (play.board as? KidsBoard.Prompt)?.shown ?: 0
    LaunchedEffect(play.token, joinHold, joinShown) {
        if (!joinHold || play.phase != KidsPhase.PLAY) return@LaunchedEffect
        delay(700)
        play = reduceKids(play, game, KidsAction.JoinReveal, random)
    }
    LaunchedEffect(play.feedback, play.round, play.token) {
        if (play.feedback == null || play.phase != KidsPhase.PLAY) return@LaunchedEffect
        delay(1_600)
        play = reduceKids(play, game, KidsAction.Next, random)
    }

    Scaffold(
        modifier = modifier.fillMaxSize(),
        containerColor = scheme.background,
        topBar = {
            TopAppBar(
                title = { Text(game.title, fontWeight = FontWeight.Black, maxLines = 1, overflow = TextOverflow.Ellipsis) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "All games")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = scheme.background,
                    titleContentColor = scheme.onBackground,
                    navigationIconContentColor = scheme.onBackground,
                ),
            )
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 8.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Text(game.blurb, color = scheme.onSurfaceVariant)
            game.note?.let { Text(it, color = scheme.onSurfaceVariant, fontSize = 13.sp) }
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text(
                    if (play.phase == KidsPhase.DONE) "Done" else if (game.type == KidsType.MEMORY) "Match the pairs" else "Round ${play.round} of ${game.rounds}",
                    fontWeight = FontWeight.Black,
                    color = scheme.onSurfaceVariant,
                    fontSize = 13.sp,
                )
                Text(kidsFormatTime(shownMs), fontWeight = FontWeight.Black, color = scheme.tertiary, fontSize = 13.sp)
                Text("Score ${play.score}", fontWeight = FontWeight.Black, color = scheme.primary, fontSize = 13.sp)
            }
            if (play.note.isNotBlank()) {
                Text(play.note, color = scheme.tertiary, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center, modifier = Modifier.fillMaxWidth())
            }
            if (play.phase == KidsPhase.DONE) {
                val cardMs = if (finishedMs > 0L) finishedMs else shownMs
                DoneCard(
                    game = game,
                    play = play,
                    timeLabel = kidsFormatTime(cardMs),
                    playerLine = "${child.name} · age ${child.age} · ${child.classLabel}",
                    rankText = rankText,
                    boardRows = boardRows,
                    playerId = child.id,
                    onSave = {
                        val png = kidsResultPng(child, game.title, cardMs, kidsStars(game, play), kidsSummary(game, play), rankText)
                        savePng = png
                        saveLauncher.launch("${child.name}-${game.slug}.png".replace(Regex("[^\\p{L}\\p{N}._-]"), "-"))
                    },
                    onShare = {
                        val png = kidsResultPng(child, game.title, cardMs, kidsStars(game, play), kidsSummary(game, play), rankText)
                        shareKidsCard(context, png, "${child.name} finished ${game.title} in ${kidsFormatTime(cardMs)} on The Eternal Echo.")
                    },
                    onAgain = { play = reduceKids(play, game, KidsAction.Restart, random) },
                )
            } else {
                BoardView(game, play) { id -> play = reduceKids(play, game, KidsAction.Tap(id), random) }
                play.feedback?.let { feedback ->
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(16.dp))
                            .background(if (feedback.ok) scheme.primaryContainer else scheme.tertiaryContainer)
                            .padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(
                            feedback.text,
                            modifier = Modifier.weight(1f),
                            fontWeight = FontWeight.Bold,
                            color = if (feedback.ok) scheme.onPrimaryContainer else scheme.onTertiaryContainer,
                        )
                        TextButton(onClick = { play = reduceKids(play, game, KidsAction.Next, random) }) {
                            Text("Next", fontWeight = FontWeight.Black)
                        }
                    }
                }
            }
            Spacer(Modifier.height(24.dp))
        }
    }
}

@Composable
private fun DoneCard(
    game: KidsGame,
    play: KidsPlay,
    timeLabel: String,
    playerLine: String,
    rankText: String,
    boardRows: List<KidsRankRow>,
    playerId: Long,
    onSave: () -> Unit,
    onShare: () -> Unit,
    onAgain: () -> Unit,
) {
    val scheme = MaterialTheme.colorScheme
    val stars = kidsStars(game, play)
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(28.dp))
            .background(scheme.surface)
            .border(1.dp, scheme.outlineVariant, RoundedCornerShape(28.dp))
            .padding(24.dp),
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Text("Finished", color = scheme.primary, fontWeight = FontWeight.Black, fontSize = 12.sp)
        Row {
            repeat(3) { index ->
                Icon(
                    if (index < stars) Icons.Filled.Star else Icons.Outlined.Star,
                    contentDescription = null,
                    tint = if (index < stars) scheme.tertiary else scheme.outline,
                    modifier = Modifier.size(36.dp),
                )
            }
        }
        Text(timeLabel, fontWeight = FontWeight.Black, fontSize = 40.sp, color = scheme.primary)
        Text(kidsSummary(game, play), fontWeight = FontWeight.Black, fontSize = 22.sp, color = scheme.onSurface)
        Text(playerLine, color = scheme.onSurfaceVariant, textAlign = TextAlign.Center)
        if (rankText.isNotBlank()) {
            Text(rankText, color = scheme.tertiary, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center)
        }
        if (boardRows.isNotEmpty()) {
            Text("Fastest times", fontWeight = FontWeight.Black, color = scheme.onSurface, modifier = Modifier.padding(top = 8.dp))
            boardRows.forEach { row ->
                val mine = playerId > 0L && row.playerId.toLong() == playerId
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(16.dp))
                        .background(if (mine) scheme.primaryContainer else scheme.surfaceVariant)
                        .padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("${row.rank}", fontWeight = FontWeight.Black, color = scheme.primary, modifier = Modifier.width(32.dp))
                    Column(Modifier.weight(1f)) {
                        Text(row.name, fontWeight = FontWeight.Black, color = scheme.onSurface)
                        Text(row.classLabel, color = scheme.onSurfaceVariant, fontSize = 12.sp)
                    }
                    Column(horizontalAlignment = Alignment.End) {
                        Text("★".repeat(row.stars.coerceIn(0, 3)), color = scheme.tertiary, fontWeight = FontWeight.Black)
                        Text(kidsFormatTime(row.timeMs), fontWeight = FontWeight.Black, color = scheme.onSurface)
                    }
                }
            }
        }
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Button(onClick = onSave) { Text("Save picture") }
            Button(onClick = onShare) { Text("Share") }
        }
        TextButton(onClick = onAgain) { Text("Play again") }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun KidsLeaderboardScreen(onBack: () -> Unit, modifier: Modifier = Modifier) {
    val scheme = MaterialTheme.colorScheme
    var slug by remember { mutableStateOf(KidsCatalog.games.first().slug) }
    var title by remember { mutableStateOf(KidsCatalog.games.first().title) }
    var rows by remember { mutableStateOf<List<KidsRankRow>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf("") }
    var menuOpen by remember { mutableStateOf(false) }
    LaunchedEffect(slug) {
        loading = true
        error = ""
        try {
            val board = KidsRemote.leaderboard(slug)
            title = board.first
            rows = board.second
        } catch (cancel: kotlinx.coroutines.CancellationException) {
            throw cancel
        } catch (failure: Exception) {
            rows = emptyList()
            error = failure.message ?: "The leaderboard could not be reached."
        }
        loading = false
    }
    Scaffold(
        modifier = modifier.fillMaxSize(),
        containerColor = scheme.background,
        topBar = {
            TopAppBar(
                title = { Text("Leaderboard", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kids games")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = scheme.background,
                    titleContentColor = scheme.onBackground,
                    navigationIconContentColor = scheme.onBackground,
                ),
            )
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            Box {
                TextButton(onClick = { menuOpen = true }) { Text(title, fontWeight = FontWeight.Black) }
                DropdownMenu(expanded = menuOpen, onDismissRequest = { menuOpen = false }) {
                    KidsCatalog.games.forEach { game ->
                        DropdownMenuItem(
                            text = { Text(game.title) },
                            onClick = {
                                slug = game.slug
                                title = game.title
                                menuOpen = false
                            },
                        )
                    }
                }
            }
            Text("Fastest time. A wrong answer adds 5 seconds.", color = scheme.onSurfaceVariant, fontSize = 13.sp)
            when {
                loading -> Text("Loading times…", color = scheme.onSurfaceVariant)
                error.isNotBlank() -> Text(error, color = scheme.tertiary, fontWeight = FontWeight.Bold)
                rows.isEmpty() -> Text("No times yet. Finish a game to be first.", color = scheme.onSurfaceVariant)
                else -> rows.forEach { row ->
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .clip(RoundedCornerShape(16.dp))
                            .background(scheme.surface)
                            .padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text("${row.rank}", fontWeight = FontWeight.Black, color = scheme.primary, modifier = Modifier.width(36.dp))
                        Column(Modifier.weight(1f)) {
                            Text(row.name, fontWeight = FontWeight.Black, color = scheme.onSurface)
                            Text(row.classLabel, color = scheme.onSurfaceVariant, fontSize = 12.sp)
                        }
                        Column(horizontalAlignment = Alignment.End) {
                            Text("★".repeat(row.stars.coerceIn(0, 3)), color = scheme.tertiary, fontWeight = FontWeight.Black)
                            Text(kidsFormatTime(row.timeMs), fontWeight = FontWeight.Black, color = scheme.onSurface)
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun BoardView(game: KidsGame, play: KidsPlay, onTap: (String) -> Unit) {
    when (val board = play.board) {
        KidsBoard.Empty -> Unit
        is KidsBoard.Balloons -> BalloonBoard(board, onTap)
        is KidsBoard.Popup -> PopupBoard(board, play.token, play.feedback != null, onTap)
        is KidsBoard.Memory -> MemoryBoard(board, onTap)
        is KidsBoard.Order -> OrderBoard(game, board, play.feedback != null, onTap)
        is KidsBoard.Prompt -> PromptBoard(game, board, play.feedback != null, onTap)
        is KidsBoard.Race -> RaceBoard(game, play, board, onTap)
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun BalloonBoard(board: KidsBoard.Balloons, onTap: (String) -> Unit) {
    val scheme = MaterialTheme.colorScheme
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(
            "Pop every ${board.target.glyph}  ${board.target.name}",
            fontWeight = FontWeight.Black,
            fontSize = 20.sp,
            textAlign = TextAlign.Center,
            color = scheme.onBackground,
            modifier = Modifier.fillMaxWidth(),
            fontFamily = ArabicVerseFont,
        )
        FlowRow(
            modifier = Modifier
                .fillMaxWidth()
                .clip(RoundedCornerShape(24.dp))
                .background(scheme.surface)
                .border(1.dp, scheme.outlineVariant, RoundedCornerShape(24.dp))
                .padding(12.dp),
            horizontalArrangement = Arrangement.spacedBy(10.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            board.balloons.forEach { balloon ->
                if (!balloon.popped) {
                    Column(
                        horizontalAlignment = Alignment.CenterHorizontally,
                        modifier = Modifier
                            .clip(RoundedCornerShape(20.dp))
                            .clickable { onTap(balloon.key) }
                            .padding(4.dp),
                    ) {
                        Box(
                            modifier = Modifier.size(56.dp).clip(CircleShape).background(Color(balloon.color)),
                            contentAlignment = Alignment.Center,
                        ) {
                            Text(balloon.glyph, color = Color.White, fontFamily = ArabicVerseFont, fontSize = 26.sp)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun PopupBoard(board: KidsBoard.Popup, token: Int, locked: Boolean, onTap: (String) -> Unit) {
    val scheme = MaterialTheme.colorScheme
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(24.dp))
            .background(scheme.surface)
            .border(1.dp, scheme.outlineVariant, RoundedCornerShape(24.dp))
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(8.dp),
    ) {
        Text(
            "Tap ${board.target.glyph}  ${board.target.name}",
            fontWeight = FontWeight.Black,
            fontSize = 22.sp,
            textAlign = TextAlign.Center,
            color = scheme.onSurface,
            modifier = Modifier.fillMaxWidth(),
            fontFamily = ArabicVerseFont,
        )
        Text(
            "Wait for the letter to rise, then tap it.",
            color = scheme.onSurfaceVariant,
            fontSize = 13.sp,
            textAlign = TextAlign.Center,
            modifier = Modifier.fillMaxWidth(),
        )
        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceEvenly) {
            board.holes.forEachIndexed { index, letter ->
                key(token, index) {
                    PoppingLetter(
                        letter = letter,
                        index = index,
                        roundKey = "$token-${board.target.id}",
                        picked = board.picked == index,
                        locked = locked,
                        onTap = { onTap(index.toString()) },
                    )
                }
            }
        }
    }
}

@Composable
private fun PoppingLetter(
    letter: KidsLetter,
    index: Int,
    roundKey: String,
    picked: Boolean,
    locked: Boolean,
    onTap: () -> Unit,
) {
    val scheme = MaterialTheme.colorScheme
    val rise = remember(roundKey) { Animatable(110f) }
    LaunchedEffect(roundKey, picked) {
        if (picked) {
            rise.snapTo(4f)
            return@LaunchedEffect
        }
        rise.snapTo(110f)
        val popDelay = 140L + index * 110L
        delay(popDelay)
        rise.animateTo(4f, tween(320))
        delay((2_700L - popDelay - 320L).coerceAtLeast(400L))
        rise.animateTo(110f, tween(260))
    }
    val up = rise.value < 40f
    Column(
        horizontalAlignment = Alignment.CenterHorizontally,
        modifier = Modifier
            .width(104.dp)
            .clickable(enabled = up && !locked, onClick = onTap),
    ) {
        Box(
            modifier = Modifier
                .height(100.dp)
                .width(76.dp)
                .clipToBounds(),
            contentAlignment = Alignment.TopCenter,
        ) {
            Text(
                letter.glyph,
                modifier = Modifier.offset(y = rise.value.dp),
                fontFamily = ArabicVerseFont,
                fontSize = 48.sp,
                color = scheme.onSurface,
            )
        }
        Box(
            Modifier
                .offset(y = (-12).dp)
                .width(84.dp)
                .height(28.dp)
                .clip(RoundedCornerShape(50))
                .background(scheme.background)
                .border(3.dp, scheme.primary, RoundedCornerShape(50)),
        )
    }
}

@Composable
private fun MemoryBoard(board: KidsBoard.Memory, onTap: (String) -> Unit) {
    val scheme = MaterialTheme.colorScheme
    FlowRowFixed(board.cards) { card ->
        val face = card.up || card.matched
        Box(
            modifier = Modifier
                .padding(4.dp)
                .size(width = 76.dp, height = 88.dp)
                .clip(RoundedCornerShape(16.dp))
                .background(if (face) scheme.surface else scheme.primaryContainer)
                .border(1.dp, scheme.outline, RoundedCornerShape(16.dp))
                .clickable(enabled = !board.busy && !card.matched) { onTap(card.uid) },
            contentAlignment = Alignment.Center,
        ) {
            if (face) {
                Text(
                    card.label,
                    fontFamily = if (card.big) ArabicVerseFont else null,
                    fontSize = if (card.big) 32.sp else 14.sp,
                    fontWeight = FontWeight.Black,
                    color = scheme.onSurface,
                    textAlign = TextAlign.Center,
                )
            }
        }
    }
}

@OptIn(ExperimentalLayoutApi::class)
@Composable
private fun OrderBoard(game: KidsGame, board: KidsBoard.Order, locked: Boolean, onTap: (String) -> Unit) {
    val scheme = MaterialTheme.colorScheme
    Column(verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Text(if (game.style == "train") "Your train" else "Your order", fontSize = 11.sp, fontWeight = FontWeight.Black, color = scheme.onSurfaceVariant)
        FlowRow(
            modifier = Modifier
                .fillMaxWidth()
                .clip(RoundedCornerShape(20.dp))
                .background(scheme.surface)
                .border(1.dp, scheme.outlineVariant, RoundedCornerShape(20.dp))
                .padding(12.dp)
                .heightIn(min = 72.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            board.placed.forEach { step ->
                Text(
                    step.glyph ?: step.name,
                    modifier = Modifier.clip(RoundedCornerShape(12.dp)).background(scheme.primaryContainer).padding(horizontal = 10.dp, vertical = 6.dp),
                    fontFamily = if (step.glyph != null) ArabicVerseFont else null,
                    fontWeight = FontWeight.Black,
                    color = scheme.onPrimaryContainer,
                    fontSize = if (step.glyph != null) 24.sp else 14.sp,
                )
            }
        }
        board.choices.forEach { step ->
            val used = board.placed.any { it.id == step.id }
            ChoiceButton(
                label = step.glyph ?: step.name,
                hint = if (step.glyph != null) step.name else step.hint.orEmpty(),
                big = step.glyph != null,
                hintRtl = step.glyph == null && step.hint?.any { it.code > 255 } == true,
                enabled = !used && !locked,
                highlight = if (board.shakeId == step.id) Highlight.MISS else Highlight.NONE,
                onClick = { onTap(step.id) },
            )
        }
    }
}

@Composable
private fun PromptBoard(game: KidsGame, board: KidsBoard.Prompt, locked: Boolean, onTap: (String) -> Unit) {
    val scheme = MaterialTheme.colorScheme
    Column(verticalArrangement = Arrangement.spacedBy(12.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        board.prompt?.let {
            Text(it, fontWeight = FontWeight.Black, fontSize = 20.sp, textAlign = TextAlign.Center, color = scheme.onBackground)
        }
        board.hero?.let {
            Text(it, fontFamily = ArabicVerseFont, fontSize = 64.sp, color = scheme.onBackground, textAlign = TextAlign.Center)
        }
        board.heroNote?.let { Text(it, color = scheme.onSurfaceVariant, fontWeight = FontWeight.Bold) }
        board.row?.let { row ->
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                row.forEach { glyph ->
                    Box(
                        modifier = Modifier
                            .size(58.dp, 72.dp)
                            .clip(RoundedCornerShape(16.dp))
                            .background(scheme.surface)
                            .border(2.dp, if (glyph == null) scheme.tertiary else scheme.outlineVariant, RoundedCornerShape(16.dp)),
                        contentAlignment = Alignment.Center,
                    ) {
                        Text(
                            glyph ?: "?",
                            fontFamily = ArabicVerseFont,
                            fontSize = if (glyph == null) 22.sp else 32.sp,
                            color = if (glyph == null) scheme.tertiary else scheme.onSurface,
                        )
                    }
                }
            }
        }
        board.parts?.let { parts ->
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                parts.forEachIndexed { index, part ->
                    if (index < board.shown) {
                        Box(
                            modifier = Modifier
                                .size(56.dp, 68.dp)
                                .clip(RoundedCornerShape(16.dp))
                                .background(scheme.surface)
                                .border(1.dp, scheme.outlineVariant, RoundedCornerShape(16.dp)),
                            contentAlignment = Alignment.Center,
                        ) {
                            Text(part, fontFamily = ArabicVerseFont, fontSize = 36.sp, color = scheme.onSurface)
                        }
                    }
                }
            }
            if (board.hold) Text("Watch the letters, then choose.", color = scheme.onSurfaceVariant, fontWeight = FontWeight.Bold)
        }
        val paired = game.type == KidsType.WEIGHT || game.type == KidsType.ODD || game.type == KidsType.HARAKAT
        val rows = if (paired) board.choices.chunked(2) else board.choices.map { listOf(it) }
        rows.forEach { row ->
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                row.forEach { choice ->
                    Box(Modifier.weight(1f)) {
                        ChoiceButton(
                            label = choice.label,
                            hint = choice.hint,
                            big = choice.big,
                            hintRtl = choice.hintRtl,
                            enabled = !locked && !board.hold,
                            highlight = highlight(choice, board.picked, locked),
                            onClick = { onTap(choice.id) },
                        )
                    }
                }
                if (row.size == 1 && paired) Spacer(Modifier.weight(1f))
            }
        }
    }
}

@Composable
private fun RaceBoard(game: KidsGame, play: KidsPlay, board: KidsBoard.Race, onTap: (String) -> Unit) {
    val scheme = MaterialTheme.colorScheme
    val locked = play.feedback != null
    Column(verticalArrangement = Arrangement.spacedBy(16.dp)) {
        Box(
            modifier = Modifier.fillMaxWidth().height(64.dp).clip(RoundedCornerShape(32.dp)).background(scheme.primaryContainer),
        ) {
            Box(
                modifier = Modifier
                    .align(Alignment.CenterStart)
                    .offset(x = (kidsCarFraction(game, play) * 260).dp)
                    .padding(8.dp)
                    .size(width = 48.dp, height = 28.dp)
                    .clip(RoundedCornerShape(8.dp))
                    .background(scheme.tertiary),
            )
        }
        Text(board.prompt, fontWeight = FontWeight.Black, fontSize = 22.sp, textAlign = TextAlign.Center, color = scheme.onBackground, modifier = Modifier.fillMaxWidth())
        Row(horizontalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.fillMaxWidth()) {
            listOf(true to "True", false to "False").forEach { (value, label) ->
                val highlight = when {
                    locked && board.answer == value -> Highlight.HIT
                    locked && board.picked == value -> Highlight.MISS
                    else -> Highlight.NONE
                }
                Box(Modifier.weight(1f)) {
                    ChoiceButton(label, "", false, false, !locked, highlight) { onTap(if (value) "true" else "false") }
                }
            }
        }
    }
}

private enum class Highlight { NONE, HIT, MISS }

private fun highlight(choice: KidsChoice, picked: String?, locked: Boolean): Highlight {
    if (!locked) return Highlight.NONE
    if (choice.correct) return Highlight.HIT
    if (choice.id == picked) return Highlight.MISS
    return Highlight.NONE
}

@Composable
private fun ChoiceButton(
    label: String,
    hint: String,
    big: Boolean,
    hintRtl: Boolean,
    enabled: Boolean,
    highlight: Highlight,
    onClick: () -> Unit,
) {
    val scheme = MaterialTheme.colorScheme
    val border = when (highlight) {
        Highlight.HIT -> scheme.primary
        Highlight.MISS -> scheme.tertiary
        Highlight.NONE -> scheme.outlineVariant
    }
    val fill = when (highlight) {
        Highlight.HIT -> scheme.primaryContainer
        Highlight.MISS -> scheme.tertiaryContainer
        Highlight.NONE -> scheme.surface
    }
    val labelColor = when (highlight) {
        Highlight.HIT -> scheme.onPrimaryContainer
        Highlight.MISS -> scheme.onTertiaryContainer
        Highlight.NONE -> if (enabled) scheme.onSurface else scheme.onSurface.copy(alpha = 0.4f)
    }
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = 4.dp)
            .clip(RoundedCornerShape(18.dp))
            .background(fill)
            .border(2.dp, border, RoundedCornerShape(18.dp))
            .clickable(enabled = enabled) { onClick() }
            .padding(horizontal = 16.dp, vertical = 14.dp),
        horizontalAlignment = if (big) Alignment.CenterHorizontally else Alignment.Start,
    ) {
        Text(
            label,
            fontWeight = FontWeight.Black,
            fontSize = if (big) 32.sp else 18.sp,
            fontFamily = if (big || hintRtl) ArabicVerseFont else null,
            color = labelColor,
            textAlign = if (big) TextAlign.Center else TextAlign.Start,
        )
        if (hint.isNotBlank()) {
            Text(
                hint,
                fontSize = 13.sp,
                fontWeight = FontWeight.Bold,
                color = scheme.onSurfaceVariant,
                fontFamily = if (hintRtl) ArabicVerseFont else null,
                textAlign = if (big) TextAlign.Center else TextAlign.Start,
                modifier = Modifier.fillMaxWidth(),
            )
        }
    }
}

@Composable
private fun <T> FlowRowFixed(items: List<T>, content: @Composable (T) -> Unit) {
    Column {
        items.chunked(4).forEach { row ->
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.Center) {
                row.forEach { content(it) }
            }
        }
    }
}
