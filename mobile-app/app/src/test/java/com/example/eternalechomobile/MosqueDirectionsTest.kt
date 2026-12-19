package com.asloobulhayat.eternalecho

import com.asloobulhayat.eternalecho.data.Mosque
import com.asloobulhayat.eternalecho.data.SavedLocation
import com.asloobulhayat.eternalecho.ui.salah.mapPayload
import com.asloobulhayat.eternalecho.util.MosqueDirections
import org.json.JSONObject
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class MosqueDirectionsTest {

    @Test
    fun directionsUrlOpensOpenStreetMapRoute() {
        val from = SavedLocation(latitude = 24.85, longitude = 67.00)
        val url = MosqueDirections.directionsUrl(24.8607, 67.0011, from)
        assertTrue(url.startsWith("https://www.openstreetmap.org/directions?"))
        assertTrue(url.contains("from=24.850000,67.000000"))
        assertTrue(url.contains("to=24.860700,67.001100"))
    }

    @Test
    fun mapUrlMarksTheMosqueOnOpenStreetMap() {
        val url = MosqueDirections.mapUrl(24.8607, 67.0011)
        assertTrue(url.startsWith("https://www.openstreetmap.org/?"))
        assertTrue(url.contains("mlat=24.860700"))
        assertTrue(url.contains("mlon=67.001100"))
    }

    @Test
    fun mapPayloadIncludesUserAndSelectedMosque() {
        val mosque = Mosque(
            id = 12,
            name = "Jamia Masjid",
            latitude = 24.86,
            longitude = 67.01
        )
        val json = JSONObject(
            mapPayload(
                mosques = listOf(mosque),
                location = SavedLocation(latitude = 24.85, longitude = 67.00),
                selectedMosqueId = 12
            )
        )
        assertEquals(12, json.getInt("selectedId"))
        assertEquals(24.85, json.getJSONObject("user").getDouble("lat"), 0.0001)
        assertEquals("Jamia Masjid", json.getJSONArray("mosques").getJSONObject(0).getString("name"))
    }
}
