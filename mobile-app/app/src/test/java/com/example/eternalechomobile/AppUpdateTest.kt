package com.asloobulhayat.eternalecho

import com.asloobulhayat.eternalecho.data.AppUpdateParser
import org.json.JSONObject
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class AppUpdateTest {

    @Test
    fun parseOptionalUpdateFromMobilePayload() {
        val json = JSONObject(
            """
            {
              "status": "success",
              "data": {
                "update_available": true,
                "force_update": false,
                "latest_version_code": 13,
                "latest_version_name": "3.6",
                "min_version_code": 1,
                "current_version_code": 12,
                "current_version_name": "3.5",
                "store_url": "https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho",
                "message": "A new version is available."
              }
            }
            """.trimIndent()
        )

        val info = AppUpdateParser.parse(json, 12, "3.5")
        assertTrue(info.updateAvailable)
        assertFalse(info.forceUpdate)
        assertEquals(13, info.latestVersionCode)
        assertTrue(AppUpdateParser.shouldPrompt(info, dismissedLatestCode = 0))
        assertFalse(AppUpdateParser.shouldPrompt(info, dismissedLatestCode = 13))
    }

    @Test
    fun parseForcedUpdateFromBlockedApiPayload() {
        val json = JSONObject(
            """
            {
              "status": "error",
              "message": "Please update from the Play Store to continue.",
              "force_update": true,
              "data": {
                "update_available": true,
                "force_update": true,
                "latest_version_code": 13,
                "latest_version_name": "3.6",
                "min_version_code": 13,
                "store_url": "https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho",
                "message": "Please update from the Play Store to continue."
              }
            }
            """.trimIndent()
        )

        val info = AppUpdateParser.parse(json, 12, "3.5")
        assertTrue(info.forceUpdate)
        assertTrue(AppUpdateParser.shouldPrompt(info, dismissedLatestCode = 13))
    }

    @Test
    fun currentVersionDoesNotPrompt() {
        val json = JSONObject(
            """
            {
              "status": "success",
              "data": {
                "update_available": false,
                "force_update": false,
                "latest_version_code": 12,
                "latest_version_name": "3.5",
                "min_version_code": 1,
                "message": "A new version is available."
              }
            }
            """.trimIndent()
        )

        val info = AppUpdateParser.parse(json, 12, "3.5")
        assertFalse(info.updateAvailable)
        assertFalse(AppUpdateParser.shouldPrompt(info, dismissedLatestCode = 0))
    }
}
