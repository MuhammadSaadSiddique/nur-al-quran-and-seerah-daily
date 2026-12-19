package com.asloobulhayat.eternalecho.util

import android.content.ActivityNotFoundException
import android.content.Context
import android.content.Intent
import android.net.Uri
import com.asloobulhayat.eternalecho.data.Mosque
import com.asloobulhayat.eternalecho.data.SavedLocation
import java.util.Locale

/**
 * Opens OpenStreetMap for a mosque pin or a route to that mosque.
 */
object MosqueDirections {

    fun destination(latitude: Double, longitude: Double): String =
        String.format(Locale.US, "%.6f,%.6f", latitude, longitude)

    fun mapUrl(latitude: Double, longitude: Double): String {
        val lat = String.format(Locale.US, "%.6f", latitude)
        val lng = String.format(Locale.US, "%.6f", longitude)
        return "https://www.openstreetmap.org/?mlat=$lat&mlon=$lng#map=17/$lat/$lng"
    }

    fun directionsUrl(
        latitude: Double,
        longitude: Double,
        from: SavedLocation? = null
    ): String {
        val to = destination(latitude, longitude)
        return if (from != null) {
            val origin = destination(from.latitude, from.longitude)
            "https://www.openstreetmap.org/directions?from=$origin&to=$to"
        } else {
            "https://www.openstreetmap.org/directions?to=$to"
        }
    }

    fun geoUri(mosque: Mosque): String {
        val coords = destination(mosque.latitude, mosque.longitude)
        return "geo:$coords?q=$coords(${Uri.encode(mosque.name)})"
    }

    fun open(context: Context, mosque: Mosque, from: SavedLocation? = null): Boolean {
        val intents = listOf(
            Intent(Intent.ACTION_VIEW, Uri.parse(directionsUrl(mosque.latitude, mosque.longitude, from))),
            Intent(Intent.ACTION_VIEW, Uri.parse(mapUrl(mosque.latitude, mosque.longitude))),
            Intent(Intent.ACTION_VIEW, Uri.parse(geoUri(mosque)))
        )
        for (intent in intents) {
            try {
                context.startActivity(intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
                return true
            } catch (_: ActivityNotFoundException) {
            } catch (_: SecurityException) {
            }
        }
        return false
    }
}
