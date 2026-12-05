package com.asloobulhayat.eternalecho.ui.kids

import android.content.Intent
import android.graphics.BitmapFactory
import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.Image
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.asloobulhayat.eternalecho.data.ApiClient
import java.net.HttpURLConnection
import java.net.URL
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun KidsFajrScreen(
    parentReview: Boolean,
    onBack: () -> Unit,
    modifier: Modifier = Modifier,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var wall by remember { mutableStateOf<FajrWall?>(null) }
    var mine by remember { mutableStateOf<FajrMine?>(null) }
    var pending by remember { mutableStateOf<List<FajrCard>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var busy by remember { mutableStateOf(false) }
    var notice by remember { mutableStateOf("") }
    var error by remember { mutableStateOf("") }
    var activity by remember { mutableStateOf("fajr") }
    var story by remember { mutableStateOf("") }
    var platform by remember { mutableStateOf("") }
    var socialUrl by remember { mutableStateOf("") }
    var photo by remember { mutableStateOf<ByteArray?>(null) }
    var photoName by remember { mutableStateOf<String?>(null) }

    val picker = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        if (uri == null) return@rememberLauncherForActivityResult
        val bytes = context.contentResolver.openInputStream(uri)?.use { it.readBytes() }
        if (bytes == null || bytes.size > 4 * 1024 * 1024) {
            error = "Choose a picture smaller than 4 MB."
            return@rememberLauncherForActivityResult
        }
        photo = bytes
        photoName = "morning.jpg"
        error = ""
    }

    fun reload() {
        scope.launch {
            loading = true
            error = ""
            try {
                wall = KidsFajrRemote.wall()
                if (parentReview) {
                    pending = KidsFajrRemote.family()
                } else {
                    val loaded = KidsFajrRemote.mine()
                    mine = loaded
                    if (story.isBlank()) {
                        loaded.today?.let {
                            story = it.story
                            if (it.activityKey.isNotBlank()) activity = it.activityKey
                            platform = it.socialPlatform.orEmpty()
                            socialUrl = it.socialUrl.orEmpty()
                        }
                    }
                }
            } catch (failure: Exception) {
                error = failure.message ?: "Kids of Fajr could not be opened."
            } finally {
                loading = false
            }
        }
    }

    LaunchedEffect(parentReview) { reload() }

    Scaffold(
        modifier = modifier.fillMaxSize(),
        topBar = {
            TopAppBar(
                title = { Text("Kids of Fajr", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
                    }
                },
            )
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            if (loading) CircularProgressIndicator()
            if (notice.isNotBlank()) Text(notice, color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.Bold)
            if (error.isNotBlank()) Text(error, color = MaterialTheme.colorScheme.error)
            if (parentReview) {
                Text("Approve a story before it shows on the website.", fontWeight = FontWeight.Bold)
                if (!loading && pending.isEmpty()) Text("No posts are waiting.")
                pending.forEach { card ->
                    PendingCard(card, busy) { decision, note ->
                        scope.launch {
                            busy = true
                            error = ""
                            try {
                                notice = KidsFajrRemote.review(card.id, decision, note)
                                reload()
                            } catch (failure: Exception) {
                                error = failure.message ?: "The review could not be saved."
                            } finally {
                                busy = false
                            }
                        }
                    }
                }
            } else {
                val streak = mine?.streak ?: 0
                Text(
                    if (streak > 0) "$streak mornings in a row" else "One post each morning",
                    fontWeight = FontWeight.Bold,
                )
                mine?.today?.let {
                    Text("Today is ${it.status ?: "saved"}. A parent approves it before it shows.")
                }
                Text("What did you do?")
                ChoiceRow(mine?.activities ?: defaultActivities, activity) { activity = it }
                OutlinedTextField(
                    value = story,
                    onValueChange = { story = it.take(800) },
                    label = { Text("Your story") },
                    modifier = Modifier.fillMaxWidth(),
                    minLines = 4,
                )
                TextButton(onClick = { picker.launch("image/*") }) {
                    Text(if (photo == null) "Add a picture" else "Picture added")
                }
                Text("Your social post, if you shared one")
                ChoiceRow(listOf("" to "No social link") + (mine?.socials ?: defaultSocials), platform) { platform = it }
                if (platform.isNotBlank()) {
                    OutlinedTextField(
                        value = socialUrl,
                        onValueChange = { socialUrl = it.take(500) },
                        label = { Text("https link to your post") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true,
                    )
                }
                Button(
                    onClick = {
                        scope.launch {
                            busy = true
                            error = ""
                            notice = ""
                            try {
                                notice = KidsFajrRemote.submit(activity, story.trim(), platform, socialUrl.trim(), photo, photoName)
                                photo = null
                                reload()
                            } catch (failure: Exception) {
                                error = failure.message ?: "The post could not be sent."
                            } finally {
                                busy = false
                            }
                        }
                    },
                    enabled = !busy && story.trim().length >= 12,
                    modifier = Modifier.fillMaxWidth(),
                ) { Text(if (busy) "Sending…" else "Submit your post") }
            }
            Text("Posts from the children", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Black)
            val posts = wall?.posts.orEmpty()
            if (!loading && posts.isEmpty()) Text("No posts yet. The first approved story will show here.")
            posts.forEach { card -> FajrPostCard(card) { shareFajr(context, card) } }
        }
    }
}

private val defaultActivities = listOf(
    "fajr" to "I prayed Fajr",
    "quran" to "I read Quran after Fajr",
    "dua" to "I made dua at Fajr",
    "kindness" to "I did something kind this morning",
)

private val defaultSocials = listOf(
    "facebook" to "Facebook",
    "instagram" to "Instagram",
    "tiktok" to "TikTok",
    "youtube" to "YouTube",
    "x" to "X",
)

@Composable
private fun ChoiceRow(options: List<Pair<String, String>>, selected: String, onSelect: (String) -> Unit) {
    Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
        options.forEach { (key, label) ->
            TextButton(onClick = { onSelect(key) }) {
                Text(if (key == selected) "● $label" else label)
            }
        }
    }
}

@Composable
private fun PendingCard(card: FajrCard, busy: Boolean, onReview: (String, String) -> Unit) {
    var note by remember(card.id) { mutableStateOf("") }
    Card(modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Text("${card.name} · ${card.date}", fontWeight = FontWeight.Bold)
            Text(card.activity)
            Text(card.story)
            card.socialUrl?.let { Text(it) }
            FajrPhoto(card.photo)
            OutlinedTextField(
                value = note,
                onValueChange = { note = it.take(240) },
                label = { Text("Note if you send it back") },
                modifier = Modifier.fillMaxWidth(),
            )
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Button(onClick = { onReview("approved", note) }, enabled = !busy) { Text("Approve") }
                TextButton(onClick = { onReview("rejected", note) }, enabled = !busy && note.isNotBlank()) { Text("Send back") }
            }
        }
    }
}

@Composable
private fun FajrPostCard(card: FajrCard, onShare: () -> Unit) {
    val context = LocalContext.current
    Card(modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Text("${card.name} · ${card.date}", fontWeight = FontWeight.Bold)
            Text(card.activity)
            Text(card.story)
            FajrPhoto(card.photo)
            card.socialUrl?.let { url ->
                TextButton(onClick = {
                    context.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
                }) { Text("Their ${card.socialLabel ?: "social"} post") }
            }
            TextButton(onClick = onShare) { Text("Share this post") }
        }
    }
}

@Composable
private fun FajrPhoto(path: String?) {
    val url = FajrLinks.absolute(ApiClient.V2_BASE_URL, path) ?: return
    var bitmap by remember(url) { mutableStateOf<androidx.compose.ui.graphics.ImageBitmap?>(null) }
    LaunchedEffect(url) {
        bitmap = withContext(Dispatchers.IO) {
            try {
                val connection = (URL(url).openConnection() as HttpURLConnection).apply {
                    connectTimeout = 8000
                    readTimeout = 8000
                    val token = ApiClient.authToken?.trim().orEmpty()
                    if (token.isNotEmpty()) setRequestProperty("Authorization", "Bearer $token")
                }
                val bytes = connection.inputStream.readBytes()
                BitmapFactory.decodeByteArray(bytes, 0, bytes.size)?.asImageBitmap()
            } catch (_: Exception) {
                null
            }
        }
    }
    bitmap?.let {
        Image(
            bitmap = it,
            contentDescription = "Morning picture",
            modifier = Modifier.fillMaxWidth().height(180.dp).clip(RoundedCornerShape(12.dp)),
            contentScale = ContentScale.Crop,
        )
    }
}

private fun shareFajr(context: android.content.Context, card: FajrCard) {
    val link = FajrLinks.absolute(ApiClient.V2_BASE_URL, card.sharePath) ?: return
    val text = "${card.name} is part of Kids of Fajr. ${card.story.take(180)} $link"
    val send = Intent(Intent.ACTION_SEND).apply {
        type = "text/plain"
        putExtra(Intent.EXTRA_TEXT, text)
    }
    context.startActivity(Intent.createChooser(send, "Share this post"))
}
