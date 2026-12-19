package com.asloobulhayat.eternalecho.ui.salah

import android.annotation.SuppressLint
import android.os.Handler
import android.os.Looper
import android.webkit.JavascriptInterface
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebView
import android.webkit.WebViewClient
import java.net.HttpURLConnection
import java.net.URL
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.webkit.WebViewAssetLoader
import com.asloobulhayat.eternalecho.data.Mosque
import com.asloobulhayat.eternalecho.data.SavedLocation
import com.asloobulhayat.eternalecho.ui.components.EchoSecondaryButton
import org.json.JSONArray
import org.json.JSONObject

private const val MAP_PAGE = "https://appassets.androidplatform.net/assets/mosque_map.html"

@SuppressLint("SetJavaScriptEnabled")
@Composable
fun NearbyMosquesMap(
    mosques: List<Mosque>,
    location: SavedLocation?,
    selectedMosqueId: Int?,
    onMosqueSelected: (Int) -> Unit,
    onOpenOsm: () -> Unit,
    modifier: Modifier = Modifier
) {
    val context = LocalContext.current
    val payload = remember(mosques, location, selectedMosqueId) {
        mapPayload(mosques, location, selectedMosqueId)
    }
    val bridge = remember { MosqueMapBridge(onMosqueSelected) }
    var loadFailed by remember { mutableStateOf(false) }
    DisposableEffect(onMosqueSelected) {
        bridge.onMosqueSelected = onMosqueSelected
        onDispose { }
    }

    if (loadFailed) {
        Surface(
            modifier = modifier.fillMaxWidth(),
            color = MaterialTheme.colorScheme.surfaceVariant,
            shape = RoundedCornerShape(18.dp)
        ) {
            Column(
                modifier = Modifier.padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                Text("The map could not load.", style = MaterialTheme.typography.titleSmall)
                Text(
                    "Open OpenStreetMap to see this mosque and get directions.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                EchoSecondaryButton(text = "Open OpenStreetMap", onClick = onOpenOsm)
            }
        }
        return
    }

    val assetLoader = remember(context) {
        WebViewAssetLoader.Builder()
            .addPathHandler("/assets/", WebViewAssetLoader.AssetsPathHandler(context))
            .build()
    }

    Surface(
        modifier = modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(18.dp)),
        color = MaterialTheme.colorScheme.surfaceVariant,
        shape = RoundedCornerShape(18.dp)
    ) {
        AndroidView(
            modifier = Modifier.fillMaxSize(),
            factory = { viewContext ->
                WebView(viewContext).apply {
                    webViewClient = object : WebViewClient() {
                        override fun shouldInterceptRequest(
                            view: WebView,
                            request: WebResourceRequest
                        ): WebResourceResponse? {
                            assetLoader.shouldInterceptRequest(request.url)?.let { return it }
                            if (request.url.host == "tile.openstreetmap.org") {
                                return osmTileResponse(request.url.toString())
                            }
                            return null
                        }

                        override fun onPageFinished(view: WebView?, url: String?) {
                            val latest = view?.tag as? String ?: return
                            view.post {
                                view.evaluateJavascript(
                                    "window.setMapData(${JSONObject.quote(latest)})",
                                    null
                                )
                            }
                        }

                        override fun onReceivedError(
                            view: WebView?,
                            request: WebResourceRequest?,
                            error: android.webkit.WebResourceError?
                        ) {
                            if (request?.isForMainFrame == true) {
                                view?.post { loadFailed = true }
                            }
                        }
                    }
                    settings.javaScriptEnabled = true
                    settings.domStorageEnabled = true
                    settings.loadsImagesAutomatically = true
                    settings.blockNetworkImage = false
                    settings.userAgentString = "EternalEcho/3.3 (${viewContext.packageName})"
                    addJavascriptInterface(bridge, "MosqueMap")
                    tag = payload
                    loadUrl(MAP_PAGE)
                }
            },
            update = { webView ->
                if (webView.tag != payload) {
                    webView.tag = payload
                    webView.post {
                        webView.evaluateJavascript(
                            "window.setMapData(${JSONObject.quote(payload)})",
                            null
                        )
                    }
                }
            },
            onRelease = { webView ->
                webView.stopLoading()
                webView.removeJavascriptInterface("MosqueMap")
                webView.destroy()
            }
        )
    }
}

internal fun mapPayload(
    mosques: List<Mosque>,
    location: SavedLocation?,
    selectedMosqueId: Int?
): String {
    val mosqueArray = JSONArray()
    mosques.forEach { mosque ->
        mosqueArray.put(
            JSONObject()
                .put("id", mosque.id)
                .put("name", mosque.name)
                .put("lat", mosque.latitude)
                .put("lng", mosque.longitude)
        )
    }
    return JSONObject()
        .put("mosques", mosqueArray)
        .put("selectedId", selectedMosqueId ?: JSONObject.NULL)
        .apply {
            if (location != null) {
                put(
                    "user",
                    JSONObject()
                        .put("lat", location.latitude)
                        .put("lng", location.longitude)
                )
            }
        }
        .toString()
}

/** Native apps must identify themselves and must not send a Referer to OSM tiles. */
private fun osmTileResponse(url: String): WebResourceResponse? {
    return try {
        val connection = (URL(url).openConnection() as HttpURLConnection).apply {
            setRequestProperty("User-Agent", "EternalEcho/3.3 (https://theeternalecho.asloobulhayat.com)")
            connectTimeout = 15_000
            readTimeout = 15_000
            instanceFollowRedirects = true
        }
        val stream = if (connection.responseCode in 200..299) connection.inputStream else return null
        WebResourceResponse("image/png", null, stream)
    } catch (_: Exception) {
        null
    }
}

private class MosqueMapBridge(
    @Volatile var onMosqueSelected: (Int) -> Unit
) {
    private val main = Handler(Looper.getMainLooper())

    @JavascriptInterface
    fun onMosqueSelected(id: Int) {
        main.post { onMosqueSelected(id) }
    }
}
