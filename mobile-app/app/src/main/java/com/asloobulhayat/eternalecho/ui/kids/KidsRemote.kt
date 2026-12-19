package com.asloobulhayat.eternalecho.ui.kids

import com.asloobulhayat.eternalecho.data.ApiClient
import java.net.HttpURLConnection
import java.net.URL
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONObject

data class KidsRank(
    val saved: Boolean,
    val best: Boolean,
    val rank: Int?,
    val message: String,
)

data class KidsRankRow(
    val rank: Int,
    val name: String,
    val classLabel: String,
    val timeMs: Long,
    val stars: Int,
    val playerId: Int = 0,
)

object KidsRemote {
    private fun kidsApi(): String = FajrLinks.kidsRoot(ApiClient.V2_BASE_URL)

    /** A switched child is stored on the phone before the server has issued a 48-character token. */
    suspend fun readyProfile(profile: KidsProfile): KidsProfile {
        val years = profile.age.takeIf { it in 4..16 } ?: 8
        val className = profile.className.trim().ifBlank { "Family" }
        val token = profile.token.takeIf { it.length == 48 }
        return savePlayer(profile.name.trim().ifBlank { "Child" }, years, className, token)
    }

    suspend fun savePlayer(name: String, age: Int, className: String, token: String?): KidsProfile = withContext(Dispatchers.IO) {
        val body = JSONObject()
            .put("name", name)
            .put("age", age)
            .put("class_name", className)
        if (!token.isNullOrBlank() && token.length == 48) body.put("token", token)
        val json = post("${kidsApi()}/player", body)
        KidsProfile(
            id = json.getLong("id"),
            token = json.getString("token"),
            name = json.getString("name"),
            age = json.getInt("age"),
            className = json.getString("class_name"),
            classLabel = json.getString("class_label"),
        )
    }

    suspend fun submitScore(profile: KidsProfile, slug: String, timeMs: Long, stars: Int, score: Int): KidsRank = withContext(Dispatchers.IO) {
        val json = post(
            "${kidsApi()}/score",
            JSONObject()
                .put("token", profile.token)
                .put("game", slug)
                .put("time_ms", timeMs.coerceAtLeast(1000))
                .put("stars", stars)
                .put("score", score),
        )
        val saved = json.optBoolean("saved")
        val best = json.optBoolean("best")
        val rank = if (json.isNull("rank")) null else json.optInt("rank")
        val message = when {
            !saved -> "Your time is on this picture."
            best -> "Best time. You are number $rank on the leaderboard."
            else -> "Your best time is number $rank on the leaderboard."
        }
        KidsRank(saved, best, rank, message)
    }

    suspend fun leaderboard(slug: String): Pair<String, List<KidsRankRow>> = withContext(Dispatchers.IO) {
        val json = get("${kidsApi()}/leaderboard?game=$slug")
        val rows = json.getJSONArray("rows")
        val parsed = buildList {
            for (index in 0 until rows.length()) {
                val row = rows.getJSONObject(index)
                add(
                    KidsRankRow(
                        rank = row.getInt("rank"),
                        name = row.getString("name"),
                        classLabel = row.getString("class_label"),
                        timeMs = row.getLong("time_ms"),
                        stars = row.getInt("stars"),
                        playerId = row.optInt("player_id"),
                    )
                )
            }
        }
        json.getString("title") to parsed
    }

    private fun post(url: String, body: JSONObject): JSONObject {
        val connection = (URL(url).openConnection() as HttpURLConnection).apply {
            requestMethod = "POST"
            connectTimeout = 12_000
            readTimeout = 12_000
            doOutput = true
            setRequestProperty("Content-Type", "application/json")
            setRequestProperty("Accept", "application/json")
            ApiClient.applyVersionHeaders(this)
        }
        connection.outputStream.use { it.write(body.toString().toByteArray()) }
        return read(connection)
    }

    private fun get(url: String): JSONObject {
        val connection = (URL(url).openConnection() as HttpURLConnection).apply {
            requestMethod = "GET"
            connectTimeout = 12_000
            readTimeout = 12_000
            setRequestProperty("Accept", "application/json")
            ApiClient.applyVersionHeaders(this)
        }
        return read(connection)
    }

    private fun read(connection: HttpURLConnection): JSONObject {
        val stream = if (connection.responseCode in 200..299) connection.inputStream else connection.errorStream
        val text = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
        val json = JSONObject(text.ifBlank { "{}" })
        if (connection.responseCode !in 200..299) {
            if (connection.responseCode == 426 || json.optBoolean("force_update")) {
                com.asloobulhayat.eternalecho.data.AppUpdateChecker.rememberForceFromResponse(text)
            }
            val message = json.optString("message").ifBlank { "The kids leaderboard could not be reached." }
            throw IllegalStateException(message)
        }
        return json
    }
}
