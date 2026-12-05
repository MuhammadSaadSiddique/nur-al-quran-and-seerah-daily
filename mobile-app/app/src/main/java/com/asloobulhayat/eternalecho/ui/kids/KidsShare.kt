package com.asloobulhayat.eternalecho.ui.kids

import android.content.Context
import android.content.Intent
import android.graphics.Bitmap
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Paint
import android.graphics.RectF
import android.graphics.Typeface
import androidx.core.content.FileProvider
import java.io.ByteArrayOutputStream
import java.io.File

fun kidsResultPng(profile: KidsProfile, gameTitle: String, timeMs: Long, stars: Int, summary: String, rankText: String): ByteArray {
    val bitmap = Bitmap.createBitmap(1080, 1350, Bitmap.Config.ARGB_8888)
    val canvas = Canvas(bitmap)
    canvas.drawColor(Color.parseColor("#051B14"))
    val card = Paint(Paint.ANTI_ALIAS_FLAG).apply { color = Color.parseColor("#0C271F") }
    canvas.drawRoundRect(RectF(70f, 80f, 1010f, 1270f), 48f, 48f, card)

    fun text(value: String, y: Float, size: Float, color: String, bold: Boolean = true) {
        val paint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            this.color = Color.parseColor(color)
            textAlign = Paint.Align.CENTER
            typeface = if (bold) Typeface.create(Typeface.SANS_SERIF, Typeface.BOLD) else Typeface.SANS_SERIF
        }
        var fitted = size
        paint.textSize = fitted
        while (paint.measureText(value) > 860f && fitted > 28f) {
            fitted -= 2f
            paint.textSize = fitted
        }
        canvas.drawText(value, 540f, y, paint)
    }

    text("THE ETERNAL ECHO", 180f, 36f, "#10B981")
    text(if (stars > 0) "★".repeat(stars) else "★", 320f, 92f, "#FBBF24")
    text(profile.name, 460f, 72f, "#E6F5EE")
    text("Age ${profile.age}  ·  ${profile.classLabel}", 530f, 36f, "#A3C7B9")
    text(gameTitle, 680f, 54f, "#E6F5EE")
    text(kidsFormatTime(timeMs), 860f, 120f, "#10B981")
    text(summary, 960f, 40f, "#A3C7B9")
    text(rankText.ifBlank { "Kids games" }, 1080f, 32f, "#FBBF24")
    text("theeternalecho.asloobulhayat.com", 1220f, 28f, "#A3C7B9", bold = false)

    val bytes = ByteArrayOutputStream()
    bitmap.compress(Bitmap.CompressFormat.PNG, 100, bytes)
    bitmap.recycle()
    return bytes.toByteArray()
}

fun shareKidsCard(context: Context, png: ByteArray, text: String) {
    val dir = File(context.cacheDir, "kids").apply { mkdirs() }
    val file = File(dir, "kids-result.png")
    file.writeBytes(png)
    val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
    val send = Intent(Intent.ACTION_SEND).apply {
        type = "image/png"
        putExtra(Intent.EXTRA_STREAM, uri)
        putExtra(Intent.EXTRA_TEXT, text)
        addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
    }
    context.startActivity(Intent.createChooser(send, "Share").addFlags(Intent.FLAG_ACTIVITY_NEW_TASK))
}
