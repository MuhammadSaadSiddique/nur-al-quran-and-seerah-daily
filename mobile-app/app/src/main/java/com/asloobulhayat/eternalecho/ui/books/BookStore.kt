package com.asloobulhayat.eternalecho.ui.books

import android.content.Context
import java.io.File

object BookStore {
    fun file(context: Context, bookId: Int): File {
        val directory = File(context.filesDir, "books")
        if (!directory.exists()) {
            directory.mkdirs()
        }
        return File(directory, "$bookId.pdf")
    }

    fun isReady(context: Context, bookId: Int): Boolean = isPdf(file(context, bookId))

    fun adoptCache(context: Context, bookId: Int) {
        val saved = file(context, bookId)
        if (isPdf(saved)) return
        val cached = File(context.cacheDir, "book-$bookId.pdf")
        if (!isPdf(cached)) return
        cached.copyTo(saved, overwrite = true)
        cached.delete()
    }

    fun delete(context: Context, bookId: Int) {
        file(context, bookId).delete()
        File(context.cacheDir, "book-$bookId.pdf").delete()
        pages(context).edit().remove(bookId.toString()).apply()
    }

    fun localPage(context: Context, bookId: Int): Int {
        return pages(context).getInt(bookId.toString(), 0)
    }

    fun saveLocalPage(context: Context, bookId: Int, page: Int) {
        if (page < 1) return
        pages(context).edit().putInt(bookId.toString(), page).apply()
    }

    private fun pages(context: Context) = context.getSharedPreferences("book_pages", Context.MODE_PRIVATE)

    fun isPdf(file: File): Boolean {
        if (!file.exists() || file.length() < 5) return false
        val head = ByteArray(5)
        file.inputStream().use { stream ->
            if (stream.read(head) < 5) return false
        }
        return head.decodeToString() == "%PDF-"
    }
}
