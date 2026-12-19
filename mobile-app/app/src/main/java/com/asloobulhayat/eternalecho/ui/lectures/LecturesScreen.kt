package com.asloobulhayat.eternalecho.ui.lectures

import android.annotation.SuppressLint
import android.content.Intent
import android.graphics.Color
import android.net.Uri
import android.view.ViewGroup
import android.webkit.CookieManager
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.LectureItem
import com.asloobulhayat.eternalecho.data.LectureSpeakerSummary
import com.asloobulhayat.eternalecho.util.YoutubeEmbed
import kotlinx.coroutines.launch

@Composable
fun LecturesScreen(
    onBack: () -> Unit,
    modifier: Modifier = Modifier
) {
    val scope = rememberCoroutineScope()
    var lectures by remember { mutableStateOf<List<LectureItem>>(emptyList()) }
    var speakers by remember { mutableStateOf<List<LectureSpeakerSummary>>(emptyList()) }
    var selected by remember { mutableStateOf<LectureItem?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var query by remember { mutableStateOf("") }
    var speaker by remember { mutableStateOf("") }
    var language by remember { mutableStateOf("") }

    fun load() {
        scope.launch {
            loading = true
            error = null
            try {
                val result = ApiClient.fetchLectures(speaker = speaker, language = language, query = query)
                lectures = result.first
                speakers = result.second
            } catch (e: Exception) {
                error = e.message
            } finally {
                loading = false
            }
        }
    }

    LaunchedEffect(speaker, language) { load() }

    val current = selected
    if (current != null) {
        LectureWatchScreen(
            lecture = current,
            onBack = { selected = null },
            modifier = modifier
        )
        return
    }

    Column(modifier = modifier.fillMaxSize().padding(16.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
            }
            Text("Lectures", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
        }
        Text(
            "Official scholar lectures. Playback stays on YouTube.",
            style = MaterialTheme.typography.bodyMedium
        )
        Spacer(Modifier.height(12.dp))
        OutlinedTextField(
            value = query,
            onValueChange = { query = it },
            modifier = Modifier.fillMaxWidth(),
            label = { Text("Search") },
            singleLine = true
        )
        Spacer(Modifier.height(8.dp))
        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            FilterChip(selected = language.isBlank(), onClick = { language = "" }, label = { Text("All") })
            FilterChip(selected = language == "ur", onClick = { language = "ur" }, label = { Text("Urdu") })
            FilterChip(selected = language == "en", onClick = { language = "en" }, label = { Text("English") })
            OutlinedButton(onClick = { load() }) { Text("Search") }
        }
        Spacer(Modifier.height(8.dp))
        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp), contentPadding = PaddingValues(vertical = 4.dp)) {
            item {
                FilterChip(selected = speaker.isBlank(), onClick = { speaker = "" }, label = { Text("All speakers") })
            }
            items(speakers, key = { it.slug }) { item ->
                FilterChip(
                    selected = speaker == item.slug,
                    onClick = { speaker = item.slug },
                    label = { Text(item.name) }
                )
            }
        }
        Spacer(Modifier.height(8.dp))
        when {
            loading -> CircularProgressIndicator(modifier = Modifier.align(Alignment.CenterHorizontally))
            error != null -> Text(error ?: "Unable to load lectures.", color = MaterialTheme.colorScheme.error)
            lectures.isEmpty() -> Text("No lectures match these filters.")
            else -> LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(lectures, key = { it.id }) { lecture ->
                    Card(
                        modifier = Modifier.fillMaxWidth().clickable { selected = lecture },
                        shape = RoundedCornerShape(18.dp)
                    ) {
                        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(lecture.speakerName, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.primary)
                            Text(lecture.title, fontWeight = FontWeight.Bold)
                            Text("${lecture.topicLabel} · ${lecture.languageLabel}", style = MaterialTheme.typography.bodySmall)
                            lecture.visibleScopeLabel()?.let { scope ->
                                Text(scope, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.primary)
                            }
                        }
                    }
                }
            }
        }
    }
}

@SuppressLint("SetJavaScriptEnabled")
@Composable
fun LectureWatchScreen(
    lecture: LectureItem,
    onBack: () -> Unit,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    Column(modifier = modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
            }
            Text(lecture.title, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
        }
        Text("${lecture.speakerName} · ${lecture.languageLabel}", style = MaterialTheme.typography.bodyMedium)
        lecture.visibleScopeLabel()?.let { scope ->
            Text(scope, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.primary)
        }
        AndroidView(
            modifier = Modifier.fillMaxWidth().aspectRatio(16f / 9f),
            factory = { viewContext ->
                WebView(viewContext).apply {
                    layoutParams = ViewGroup.LayoutParams(
                        ViewGroup.LayoutParams.MATCH_PARENT,
                        ViewGroup.LayoutParams.MATCH_PARENT
                    )
                    setBackgroundColor(Color.BLACK)
                    webChromeClient = WebChromeClient()
                    webViewClient = object : WebViewClient() {
                        override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
                            val uri = request.url
                            val host = uri.host.orEmpty()
                            val path = uri.path.orEmpty()
                            val isYoutube = host == "youtu.be" || host.endsWith("youtube.com") || host.endsWith("youtube-nocookie.com")
                            val isEmbed = path.startsWith("/embed/")
                            if (request.isForMainFrame && isYoutube && !isEmbed) {
                                viewContext.startActivity(Intent(Intent.ACTION_VIEW, uri))
                                return true
                            }
                            return false
                        }
                    }
                    settings.javaScriptEnabled = true
                    settings.domStorageEnabled = true
                    settings.mediaPlaybackRequiresUserGesture = false
                    settings.loadWithOverviewMode = true
                    settings.useWideViewPort = true
                    CookieManager.getInstance().setAcceptThirdPartyCookies(this, true)
                    loadLecture(lecture)
                }
            },
            update = { webView ->
                if (webView.tag != lecture.youtubeId) {
                    webView.loadLecture(lecture)
                }
            },
            onRelease = { webView ->
                webView.stopLoading()
                webView.loadUrl("about:blank")
                webView.destroy()
            }
        )
        if (lecture.description.isNotBlank()) {
            Text(lecture.description)
        }
        Button(onClick = {
            val intent = Intent(Intent.ACTION_VIEW, Uri.parse(lecture.youtubeUrl.ifBlank { "https://www.youtube.com/watch?v=${lecture.youtubeId}" }))
            context.startActivity(intent)
        }) {
            Text("Open on YouTube")
        }
    }
}

@Composable
fun LinkedLectureCard(
    lecture: LectureItem,
    onWatch: () -> Unit,
    modifier: Modifier = Modifier
) {
    Card(
        modifier = modifier.fillMaxWidth().clickable(onClick = onWatch),
        shape = RoundedCornerShape(18.dp)
    ) {
        Column(Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
            Text("Official lecture", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.Bold)
            Text(lecture.speakerName, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.primary)
            Text(lecture.title, fontWeight = FontWeight.Bold)
            Text("${lecture.topicLabel} · ${lecture.languageLabel}", style = MaterialTheme.typography.bodySmall)
            lecture.visibleScopeLabel()?.let { scope ->
                Text(scope, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.primary)
            }
        }
    }
}

private fun LectureItem.visibleScopeLabel(): String? {
    val label = scopeLabel.trim()
    return label.takeIf { it.isNotEmpty() && !it.equals("null", ignoreCase = true) }
}

private fun WebView.loadLecture(lecture: LectureItem) {
    tag = lecture.youtubeId
    if (!YoutubeEmbed.isValidId(lecture.youtubeId)) {
        loadData(
            "<html><body style='background:#000;color:#fff;font-family:sans-serif;padding:16px'>This lecture video is unavailable.</body></html>",
            "text/html",
            "UTF-8"
        )
        return
    }
    loadUrl(YoutubeEmbed.embedUrl(lecture.youtubeId), YoutubeEmbed.refererHeaders())
}
