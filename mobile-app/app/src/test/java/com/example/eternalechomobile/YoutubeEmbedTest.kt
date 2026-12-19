package com.asloobulhayat.eternalecho

import com.asloobulhayat.eternalecho.util.YoutubeEmbed
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class YoutubeEmbedTest {

    @Test
    fun playerHtmlEmbedsTheVideoFromTheAppOrigin() {
        val html = YoutubeEmbed.playerHtml("sbjZqy3Xxls")

        assertTrue(html.contains("https://www.youtube.com/embed/sbjZqy3Xxls"))
        assertTrue(html.contains("origin=${YoutubeEmbed.ORIGIN}"))
        assertTrue(html.contains("referrerpolicy=\"strict-origin-when-cross-origin\""))
        assertEquals("https://theeternalecho.asloobulhayat.com", YoutubeEmbed.ORIGIN)
        assertEquals("https://theeternalecho.asloobulhayat.com/", YoutubeEmbed.refererHeaders()["Referer"])
        assertTrue(YoutubeEmbed.embedUrl("sbjZqy3Xxls").contains("origin=${YoutubeEmbed.ORIGIN}"))
    }

    @Test
    fun rejectsIdsThatAreNotElevenCharacters() {
        assertTrue(YoutubeEmbed.isValidId("sbjZqy3Xxls"))
        assertFalse(YoutubeEmbed.isValidId(""))
        assertFalse(YoutubeEmbed.isValidId("javascript:alert(1)"))
        assertFalse(YoutubeEmbed.isValidId("sbjZqy3XxlsEXTRA"))
    }
}
