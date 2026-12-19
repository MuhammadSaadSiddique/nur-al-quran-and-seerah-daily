package com.asloobulhayat.eternalecho.util

/**
 * Builds a YouTube iframe page for in-app lecture playback.
 *
 * Loading https://www.youtube.com/embed/... directly in a WebView sends no
 * Referer, and YouTube then shows "Video player configuration error" (Error 153).
 * Hosting the iframe on the app origin gives the player a valid Referer.
 */
object YoutubeEmbed {
    const val ORIGIN = "https://theeternalecho.asloobulhayat.com"

    private val VIDEO_ID = Regex("^[A-Za-z0-9_-]{11}$")

    fun isValidId(youtubeId: String): Boolean = VIDEO_ID.matches(youtubeId)

    fun embedUrl(youtubeId: String): String {
        require(isValidId(youtubeId)) { "Invalid YouTube video id." }
        return "https://www.youtube.com/embed/$youtubeId?playsinline=1&rel=0&modestbranding=1&origin=$ORIGIN"
    }

    fun refererHeaders(): Map<String, String> = mapOf("Referer" to "$ORIGIN/")

    fun playerHtml(youtubeId: String): String {
        val src = embedUrl(youtubeId)
        return """
            <!DOCTYPE html>
            <html>
            <head>
              <meta charset="utf-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
              <meta name="referrer" content="strict-origin-when-cross-origin">
              <style>
                html, body { margin: 0; padding: 0; width: 100%; height: 100%; background: #000; overflow: hidden; }
                iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
              </style>
            </head>
            <body>
              <iframe
                src="$src"
                title="Lecture video"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin">
              </iframe>
            </body>
            </html>
        """.trimIndent()
    }
}
