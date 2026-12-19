package com.example.eternalechomobile

import com.asloobulhayat.eternalecho.data.ApiClient
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test
import java.net.URI

class CompetitionApiUrlTest {

    @Test
    fun v1MobileApiUsesTheSameHostAsV2() {
        val v1 = URI(ApiClient.BASE_URL)
        val v2 = URI(ApiClient.V2_BASE_URL)
        assertEquals(v2.scheme, v1.scheme)
        assertEquals(v2.host, v1.host)
        assertEquals(v2.port, v1.port)
        assertTrue(ApiClient.BASE_URL.endsWith("/api/v1/mobile.php"))
    }

    @Test
    fun mobileApiUrlFollowsTheConfiguredV2Root() {
        assertEquals(
            "http://192.168.1.80:8000/api/v1/mobile.php",
            ApiClient.mobileApiUrl("http://192.168.1.80:8000/api/v2")
        )
        assertEquals(
            "https://theeternalecho.asloobulhayat.com/api/v1/mobile.php",
            ApiClient.mobileApiUrl("https://theeternalecho.asloobulhayat.com/api/v2")
        )
    }
}
