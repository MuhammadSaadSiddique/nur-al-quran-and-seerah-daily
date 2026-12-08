@file:OptIn(ExperimentalMaterial3Api::class)

package com.asloobulhayat.eternalecho.ui.books

import android.graphics.Bitmap
import android.graphics.Matrix
import android.graphics.pdf.PdfRenderer
import android.os.ParcelFileDescriptor
import android.content.Context
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material3.BottomSheetDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FilledTonalIconButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.ColorFilter
import androidx.compose.ui.graphics.ColorMatrix
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.ui.unit.dp
import com.asloobulhayat.eternalecho.ui.components.EchoCard
import com.asloobulhayat.eternalecho.ui.components.EchoPrimaryButton
import com.asloobulhayat.eternalecho.ui.components.EchoRadius
import com.asloobulhayat.eternalecho.ui.components.EchoSecondaryButton
import com.asloobulhayat.eternalecho.ui.components.EchoSectionLabel
import androidx.core.graphics.createBitmap
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.BookCircle
import com.asloobulhayat.eternalecho.data.BookNoteItem
import com.asloobulhayat.eternalecho.util.BrowserHelper
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File

@Composable
fun BookPdfReaderScreen(bookId: Int, onBack: () -> Unit, modifier: Modifier = Modifier) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var circle by remember { mutableStateOf<BookCircle?>(null) }
    var loading by remember { mutableStateOf(true) }
    var status by remember { mutableStateOf("Opening your book…") }
    var page by remember { mutableIntStateOf(1) }
    var startPage by remember { mutableIntStateOf(0) }
    var requestedPage by remember { mutableIntStateOf(0) }
    var word by remember { mutableStateOf("") }
    var note by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf<List<BookNoteItem>>(emptyList()) }
    var jump by remember { mutableStateOf("1") }
    var showNotes by remember { mutableStateOf(false) }
    val readerPrefs = remember { context.getSharedPreferences("book_reader", Context.MODE_PRIVATE) }
    var lowLight by remember { mutableStateOf(readerPrefs.getBoolean("low_light", false)) }
    val file = remember(bookId) { BookStore.file(context, bookId) }
    val paper = if (lowLight) Color(0xFF121212) else Color(0xFFF4F1EA)
    val scheme = MaterialTheme.colorScheme
    val pageFilter = if (lowLight) {
        ColorFilter.colorMatrix(
            ColorMatrix(
                floatArrayOf(
                    -1f, 0f, 0f, 0f, 232f,
                    0f, -0.92f, 0f, 0f, 214f,
                    0f, 0f, -0.72f, 0f, 168f,
                    0f, 0f, 0f, 1f, 0f,
                )
            )
        )
    } else {
        null
    }

    fun reloadNotes(current: Int) {
        scope.launch {
            notes = runCatching { ApiClient.fetchBookNotes(bookId, current) }.getOrDefault(emptyList())
        }
    }

    fun savePage(book: BookCircle, next: Int) {
        val bounded = next.coerceIn(1, book.totalPages.coerceAtLeast(1))
        page = bounded
        jump = bounded.toString()
        scope.launch {
            try {
                val updated = ApiClient.recordBookProgress(book.id, bounded)
                circle = book.copy(membership = updated)
                val goal = updated.pagesPerDay
                status = if (goal != null) "Today: ${updated.pagesToday} of $goal pages" else "Today: ${updated.pagesToday} pages"
                if (updated.status == "awaiting_review") {
                    status = "You reached the end. Add your review when you are ready."
                }
            } catch (e: Exception) {
                status = e.message ?: "This page could not be saved."
            }
            reloadNotes(bounded)
        }
    }

    LaunchedEffect(bookId) {
        loading = true
        status = "Opening your book…"
        try {
            val book = ApiClient.fetchBookCircle(bookId)
            circle = book
            val local = BookStore.localPage(context, book.id)
            val start = if (local > 0) local else (book.membership?.currentPage ?: 1).coerceAtLeast(1)
            page = start
            startPage = start
            jump = start.toString()
            if (!book.openOutside) {
                BookStore.adoptCache(context, book.id)
                if (!BookStore.isReady(context, book.id)) {
                    status = "Saving the book on this phone…"
                    ApiClient.downloadBookPdf(book.id, file) { done, total ->
                        val percent = if (total > 0) ((done * 100) / total).toInt() else 0
                        status = if (percent > 0) "Saving the book… $percent%" else "Saving the book on this phone…"
                    }
                }
                if (!BookStore.isReady(context, book.id)) {
                    file.delete()
                    throw IllegalStateException("The book is not on this phone yet. Try again.")
                }
                status = ""
            }
        } catch (e: Exception) {
            status = e.message ?: "This book could not be opened."
        } finally {
            loading = false
        }
    }

    val book = circle
    val openBook = book?.takeIf { !it.openOutside && !loading && startPage > 0 }
    Scaffold(
        modifier = modifier.fillMaxSize(),
        containerColor = scheme.background,
        topBar = {
            TopAppBar(
                title = {
                    Column {
                        Text(
                            book?.title ?: "Reader",
                            style = MaterialTheme.typography.titleLarge,
                            fontWeight = FontWeight.Bold,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                        Text(
                            "Page $page of ${book?.totalPages ?: "…"}",
                            style = MaterialTheme.typography.labelMedium,
                            color = scheme.primary
                        )
                    }
                },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
                    }
                },
                actions = {
                    if (book != null && !book.openOutside) {
                        TextButton(onClick = {
                            showNotes = true
                            reloadNotes(page)
                        }) {
                            Text("Notes", fontWeight = FontWeight.SemiBold, color = scheme.primary)
                        }
                    }
                    TextButton(onClick = {
                        lowLight = !lowLight
                        readerPrefs.edit().putBoolean("low_light", lowLight).apply()
                    }) {
                        Text(
                            if (lowLight) "White" else "Low light",
                            fontWeight = FontWeight.SemiBold,
                            color = scheme.onSurfaceVariant
                        )
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = scheme.surface.copy(alpha = 0.92f),
                    titleContentColor = scheme.onSurface,
                    navigationIconContentColor = scheme.onSurface,
                    actionIconContentColor = scheme.onSurfaceVariant
                )
            )
        },
        bottomBar = {
            if (openBook != null) {
                Surface(color = scheme.surface) {
                    Column(
                        modifier = Modifier.navigationBarsPadding().padding(horizontal = 16.dp, vertical = 10.dp),
                        verticalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        if (status.isNotBlank()) {
                            Text(status, style = MaterialTheme.typography.bodySmall, color = scheme.onSurfaceVariant)
                        }
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            FilledTonalIconButton(
                                onClick = { requestedPage = (page - 1).coerceAtLeast(1) },
                                enabled = page > 1
                            ) {
                                Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Previous page")
                            }
                            OutlinedTextField(
                                value = jump,
                                onValueChange = { jump = it.filter(Char::isDigit).take(5) },
                                label = { Text("Page") },
                                singleLine = true,
                                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                shape = RoundedCornerShape(EchoRadius.md),
                                modifier = Modifier.weight(1f)
                            )
                            TextButton(onClick = {
                                requestedPage = (jump.toIntOrNull() ?: page).coerceAtLeast(1)
                            }) {
                                Text("Go", fontWeight = FontWeight.SemiBold)
                            }
                            FilledTonalIconButton(
                                onClick = { requestedPage = page + 1 },
                                enabled = page < openBook.totalPages
                            ) {
                                Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = "Next page")
                            }
                        }
                    }
                }
            }
        }
    ) { padding ->
        if (openBook != null) {
            ScrollingPdf(
                file = file,
                startPage = startPage,
                requestedPage = requestedPage,
                pageFilter = pageFilter,
                paper = paper,
                modifier = Modifier.padding(padding).fillMaxSize(),
                onPageVisible = { visible ->
                    BookStore.saveLocalPage(context, openBook.id, visible)
                    page = visible
                    jump = visible.toString()
                    scope.launch {
                        delay(700)
                        if (page != visible) return@launch
                        savePage(openBook, visible.coerceAtMost(openBook.totalPages.coerceAtLeast(1)))
                    }
                }
            )
        } else {
            Column(
                modifier = Modifier.padding(padding).fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                when {
                    loading -> {
                        Box(modifier = Modifier.fillMaxWidth().height(280.dp), contentAlignment = Alignment.Center) {
                            CircularProgressIndicator()
                        }
                        Text(
                            status.ifBlank { "Opening your book…" },
                            style = MaterialTheme.typography.bodyMedium,
                            color = scheme.onSurfaceVariant
                        )
                    }
                    book == null -> Text(status, color = scheme.error, style = MaterialTheme.typography.bodyLarge)
                    else -> {
                        EchoCard {
                            EchoSectionLabel("Read on the website")
                            Text(
                                "This book stays where it is published. Open it there, then save the page you reached.",
                                style = MaterialTheme.typography.bodyMedium,
                                color = scheme.onSurface
                            )
                        }
                        EchoSecondaryButton(
                            text = "Open the book",
                            onClick = { BrowserHelper.open(context, book.sourceUrl) }
                        )
                        OutlinedTextField(
                            value = jump,
                            onValueChange = { jump = it.filter(Char::isDigit).take(5) },
                            label = { Text("Page you reached") },
                            singleLine = true,
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                            shape = RoundedCornerShape(EchoRadius.md),
                            modifier = Modifier.fillMaxWidth()
                        )
                        EchoPrimaryButton(
                            text = "Save this page",
                            onClick = { savePage(book, jump.toIntOrNull() ?: page) }
                        )
                    }
                }
                if (status.isNotBlank() && book != null && !loading) {
                    Text(status, style = MaterialTheme.typography.bodySmall, color = scheme.onSurfaceVariant)
                }
                Spacer(Modifier.height(24.dp))
            }
        }
    }

    if (showNotes && book != null) {
        ReaderNotesSheet(
            page = page,
            word = word,
            note = note,
            notes = notes,
            onWordChange = { word = it },
            onNoteChange = { note = it },
            onDismiss = { showNotes = false },
            onBookmark = {
                scope.launch {
                    try {
                        val updated = ApiClient.bookmarkBookPage(book.id, page, word.ifBlank { "Bookmark" })
                        circle = book.copy(membership = updated)
                        status = "Bookmark saved on page $page."
                    } catch (e: Exception) {
                        status = e.message ?: "The bookmark could not be saved."
                    }
                }
            },
            onPrivateNote = {
                scope.launch {
                    try {
                        ApiClient.addBookNote(book.id, page, note, word, "note", "private")
                        note = ""
                        reloadNotes(page)
                        status = "Private note saved."
                    } catch (e: Exception) {
                        status = e.message ?: "The note could not be saved."
                    }
                }
            },
            onAskHelp = {
                scope.launch {
                    try {
                        ApiClient.addBookNote(book.id, page, note, word, "help", "shared")
                        note = ""
                        reloadNotes(page)
                        status = "Your question was shared with the circle."
                    } catch (e: Exception) {
                        status = e.message ?: "The question could not be posted."
                    }
                }
            }
        )
    }
}

@Composable
private fun ReaderNotesSheet(
    page: Int,
    word: String,
    note: String,
    notes: List<BookNoteItem>,
    onWordChange: (String) -> Unit,
    onNoteChange: (String) -> Unit,
    onDismiss: () -> Unit,
    onBookmark: () -> Unit,
    onPrivateNote: () -> Unit,
    onAskHelp: () -> Unit
) {
    val scheme = MaterialTheme.colorScheme
    ModalBottomSheet(
        onDismissRequest = onDismiss,
        sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true),
        containerColor = scheme.surface,
        dragHandle = { BottomSheetDefaults.DragHandle() }
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
                .imePadding()
                .navigationBarsPadding()
                .padding(horizontal = 20.dp)
                .padding(bottom = 24.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Text("Notes", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
            Text(
                "Page $page. A private note stays with you. Asking for help shares it with the circle.",
                style = MaterialTheme.typography.bodySmall,
                color = scheme.onSurfaceVariant
            )
            EchoSecondaryButton(text = "Bookmark this page", onClick = onBookmark)
            EchoSectionLabel("Write a note")
            OutlinedTextField(
                value = word,
                onValueChange = onWordChange,
                label = { Text("Word on this page") },
                placeholder = { Text("Optional") },
                singleLine = true,
                shape = RoundedCornerShape(EchoRadius.md),
                modifier = Modifier.fillMaxWidth()
            )
            OutlinedTextField(
                value = note,
                onValueChange = onNoteChange,
                label = { Text("What stood out") },
                placeholder = { Text("A reminder, or a question for the circle") },
                shape = RoundedCornerShape(EchoRadius.md),
                modifier = Modifier.fillMaxWidth(),
                minLines = 3
            )
            EchoPrimaryButton(text = "Keep this note private", onClick = onPrivateNote, enabled = note.isNotBlank())
            EchoSecondaryButton(text = "Ask the circle", onClick = onAskHelp, enabled = note.isNotBlank())
            EchoSectionLabel("On this page")
            if (notes.isEmpty()) {
                Text(
                    "Nothing saved on this page yet.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = scheme.onSurfaceVariant
                )
            } else {
                notes.forEach { item ->
                    EchoCard {
                        Text(item.name, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                        Text(
                            if (item.kind == "help") "Asked the circle" else "Private note",
                            style = MaterialTheme.typography.labelMedium,
                            color = scheme.primary
                        )
                        if (item.word.isNotBlank()) {
                            Text(item.word, style = MaterialTheme.typography.labelLarge, color = scheme.onSurfaceVariant)
                        }
                        Text(item.body, style = MaterialTheme.typography.bodyMedium)
                        item.replies.forEach { reply ->
                            Text(
                                "${reply.name}: ${reply.body}",
                                style = MaterialTheme.typography.bodySmall,
                                color = scheme.onSurfaceVariant,
                                modifier = Modifier.padding(start = 12.dp, top = 6.dp)
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun ScrollingPdf(
    file: File,
    startPage: Int,
    requestedPage: Int,
    pageFilter: ColorFilter?,
    paper: Color,
    onPageVisible: (Int) -> Unit,
    modifier: Modifier = Modifier
) {
    val descriptor = remember(file.absolutePath) {
        ParcelFileDescriptor.open(file, ParcelFileDescriptor.MODE_READ_ONLY)
    }
    val renderer = remember(descriptor) { PdfRenderer(descriptor) }
    val renderLock = remember { Any() }

    DisposableEffect(renderer) {
        onDispose {
            synchronized(renderLock) {
                renderer.close()
                descriptor.close()
            }
        }
    }

    if (renderer.pageCount == 0) {
        Text("This file has no pages.", modifier = modifier.padding(16.dp))
        return
    }
    val pageCount = renderer.pageCount
    val listState = rememberLazyListState(
        initialFirstVisibleItemIndex = (startPage - 1).coerceIn(0, pageCount - 1)
    )

    LaunchedEffect(listState.firstVisibleItemIndex) {
        onPageVisible(listState.firstVisibleItemIndex + 1)
    }

    LaunchedEffect(requestedPage) {
        if (requestedPage > 0) {
            listState.animateScrollToItem((requestedPage - 1).coerceIn(0, pageCount - 1))
        }
    }

    LazyColumn(
        state = listState,
        modifier = modifier.background(paper),
        verticalArrangement = Arrangement.spacedBy(8.dp)
    ) {
        items(pageCount) { index ->
            PdfPageItem(
                renderer = renderer,
                renderLock = renderLock,
                pageIndex = index,
                pageFilter = pageFilter
            )
        }
    }
}

@Composable
private fun PdfPageItem(
    renderer: PdfRenderer,
    renderLock: Any,
    pageIndex: Int,
    pageFilter: ColorFilter?
) {
    var bitmap by remember(pageIndex) { mutableStateOf<Bitmap?>(null) }

    LaunchedEffect(pageIndex) {
        bitmap = withContext(Dispatchers.IO) {
            runCatching {
                synchronized(renderLock) {
                    renderer.openPage(pageIndex).use { pdfPage ->
                        val scale = (1400f / pdfPage.width.coerceAtLeast(1)).coerceIn(1f, 2f)
                        val width = (pdfPage.width * scale).toInt().coerceAtLeast(1)
                        val height = (pdfPage.height * scale).toInt().coerceAtLeast(1)
                        val rendered = createBitmap(width, height)
                        rendered.eraseColor(android.graphics.Color.WHITE)
                        val matrix = Matrix().apply { setScale(scale, scale) }
                        pdfPage.render(rendered, null, matrix, PdfRenderer.Page.RENDER_MODE_FOR_DISPLAY)
                        rendered
                    }
                }
            }.getOrNull()
        }
    }

    DisposableEffect(pageIndex) {
        onDispose {
            bitmap?.let { if (!it.isRecycled) it.recycle() }
        }
    }

    val shown = bitmap
    if (shown != null && !shown.isRecycled) {
        Image(
            bitmap = shown.asImageBitmap(),
            contentDescription = "Page ${pageIndex + 1}",
            modifier = Modifier.fillMaxWidth(),
            contentScale = ContentScale.FillWidth,
            colorFilter = pageFilter
        )
    } else {
        Box(modifier = Modifier.fillMaxWidth().height(480.dp).background(Color.White))
    }
}
