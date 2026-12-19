package com.asloobulhayat.eternalecho.ui.kids

import com.asloobulhayat.eternalecho.data.ApiClient
import java.io.ByteArrayOutputStream
import java.net.HttpURLConnection
import java.net.URL
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject

data class FajrCard(
    val id: Long,
    val name: String,
    val activity: String,
    val activityKey: String,
    val story: String,
    val date: String,
    val photo: String?,
    val socialPlatform: String?,
    val socialLabel: String?,
    val socialUrl: String?,
    val sharePath: String,
    val status: String?,
    val reviewNote: String?,
)

data class FajrWall(
    val childrenSharing: Int,
    val storyCount: Int,
    val posts: List<FajrCard>,
)

data class FajrMine(
    val streak: Int,
    val days: Int,
    val today: FajrCard?,
    val activities: List<Pair<String, String>>,
    val socials: List<Pair<String, String>>,
)

object FajrLinks {
    fun apiRoot(v2Base: String): String {
        return v2Base.trimEnd('/').removeSuffix("/v2") + "/kids-of-fajr"
    }

    fun siteRoot(v2Base: String): String {
        return v2Base.trimEnd('/').removeSuffix("/api/v2")
    }

    fun kidsRoot(v2Base: String): String {
        return siteRoot(v2Base).trimEnd('/') + "/api/kids"
    }

    fun absolute(v2Base: String, path: String?): String? {
        if (path.isNullOrBlank()) return null
        if (path.startsWith("http://") || path.startsWith("https://")) return path
        return siteRoot(v2Base).trimEnd('/') + "/" + path.trimStart('/')
    }
}

object KidsFajrRemote {
    private fun root(): String = FajrLinks.apiRoot(ApiClient.V2_BASE_URL)

    suspend fun wall(): FajrWall = withContext(Dispatchers.IO) {
        val json = request("GET", root(), null, null)
        FajrWall(
            childrenSharing = json.optInt("children_sharing"),
            storyCount = json.optInt("story_count"),
            posts = cards(json.optJSONArray("posts")),
        )
    }

    suspend fun mine(): FajrMine = withContext(Dispatchers.IO) {
        val json = request("GET", root() + "/mine", null, null)
        val today = json.optJSONObject("today")
        FajrMine(
            streak = json.optInt("streak"),
            days = json.optInt("days"),
            today = if (today == null) null else card(today),
            activities = pairs(json.optJSONObject("activities")),
            socials = pairs(json.optJSONObject("socials")),
        )
    }

    suspend fun family(): List<FajrCard> = withContext(Dispatchers.IO) {
        cards(request("GET", root() + "/family", null, null).optJSONArray("pending"))
    }

    suspend fun submit(
        activity: String,
        story: String,
        socialPlatform: String,
        socialUrl: String,
        photo: ByteArray?,
        photoName: String?,
    ): String = withContext(Dispatchers.IO) {
        val fields = linkedMapOf(
            "activity" to activity,
            "story" to story,
        )
        if (socialPlatform.isNotBlank() && socialUrl.isNotBlank()) {
            fields["social_platform"] = socialPlatform
            fields["social_url"] = socialUrl
        }
        val (type, body) = multipart(fields, photo, photoName)
        request("POST", root(), type, body).optString("message")
    }

    suspend fun review(id: Long, decision: String, note: String): String = withContext(Dispatchers.IO) {
        val payload = JSONObject().put("decision", decision)
        if (note.isNotBlank()) payload.put("review_note", note)
        val bytes = payload.toString().toByteArray(Charsets.UTF_8)
        request("POST", root() + "/$id/review", "application/json; charset=utf-8", bytes).optString("message")
    }

    private fun pairs(json: JSONObject?): List<Pair<String, String>> {
        if (json == null) return emptyList()
        return buildList {
            val keys = json.keys()
            while (keys.hasNext()) {
                val key = keys.next()
                add(key to json.optString(key))
            }
        }
    }

    private fun cards(array: JSONArray?): List<FajrCard> {
        if (array == null) return emptyList()
        return buildList {
            for (index in 0 until array.length()) add(card(array.getJSONObject(index)))
        }
    }

    private fun card(json: JSONObject): FajrCard {
        return FajrCard(
            id = json.optLong("id"),
            name = json.optString("name"),
            activity = json.optString("activity"),
            activityKey = json.optString("activity_key"),
            story = json.optString("story"),
            date = json.optString("date"),
            photo = json.optString("photo").takeIf { it.isNotBlank() && it != "null" },
            socialPlatform = json.optString("social_platform").takeIf { it.isNotBlank() && it != "null" },
            socialLabel = json.optString("social_label").takeIf { it.isNotBlank() && it != "null" },
            socialUrl = json.optString("social_url").takeIf { it.isNotBlank() && it != "null" },
            sharePath = json.optString("share_path"),
            status = json.optString("status").takeIf { it.isNotBlank() && it != "null" },
            reviewNote = json.optString("review_note").takeIf { it.isNotBlank() && it != "null" },
        )
    }

    private fun multipart(fields: Map<String, String>, photo: ByteArray?, photoName: String?): Pair<String, ByteArray> {
        val boundary = "Fajr${System.currentTimeMillis()}"
        val out = ByteArrayOutputStream()
        fun write(text: String) = out.write(text.toByteArray(Charsets.UTF_8))
        fields.forEach { (key, value) ->
            write("--$boundary\r\n")
            write("Content-Disposition: form-data; name=\"$key\"\r\n\r\n")
            write(value)
            write("\r\n")
        }
        if (photo != null) {
            val safe = photoName?.substringAfterLast('/')?.substringAfterLast('\\')?.ifBlank { null } ?: "morning.jpg"
            val mime = if (safe.endsWith(".png", true)) "image/png" else "image/jpeg"
            write("--$boundary\r\n")
            write("Content-Disposition: form-data; name=\"photo\"; filename=\"$safe\"\r\n")
            write("Content-Type: $mime\r\n\r\n")
            out.write(photo)
            write("\r\n")
        }
        write("--$boundary--\r\n")
        return "multipart/form-data; boundary=$boundary" to out.toByteArray()
    }

    private fun request(method: String, url: String, contentType: String?, body: ByteArray?): JSONObject {
        val connection = (URL(url).openConnection() as HttpURLConnection).apply {
            requestMethod = method
            connectTimeout = 12000
            readTimeout = 20000
            val token = ApiClient.authToken?.trim().orEmpty()
            if (token.isNotEmpty()) setRequestProperty("Authorization", "Bearer $token")
            setRequestProperty("Accept", "application/json")
            ApiClient.applyVersionHeaders(this)
            if (body != null) {
                doOutput = true
                setRequestProperty("Content-Type", contentType)
                outputStream.use { it.write(body) }
            }
        }
        val code = connection.responseCode
        val text = (if (code in 200..299) connection.inputStream else connection.errorStream)
            ?.bufferedReader()
            ?.use { it.readText() }
            .orEmpty()
        if (code !in 200..299) {
            if (code == 426) {
                com.asloobulhayat.eternalecho.data.AppUpdateChecker.rememberForceFromResponse(text)
            }
            throw IllegalStateException(errorMessage(text) ?: "Kids of Fajr could not be reached.")
        }
        return if (text.isBlank()) JSONObject() else JSONObject(text)
    }

    private fun errorMessage(text: String): String? {
        return try {
            val json = JSONObject(text)
            val errors = json.optJSONObject("errors")
            val first = errors?.keys()?.let { keys ->
                if (!keys.hasNext()) null else errors.optJSONArray(keys.next())?.optString(0)
            }
            first?.takeIf { it.isNotBlank() } ?: json.optString("message").takeIf { it.isNotBlank() }
        } catch (_: Exception) {
            null
        }
    }
}
