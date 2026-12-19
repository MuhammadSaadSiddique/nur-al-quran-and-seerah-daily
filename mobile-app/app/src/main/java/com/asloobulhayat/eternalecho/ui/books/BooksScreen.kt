package com.asloobulhayat.eternalecho.ui.books

import android.graphics.BitmapFactory
import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.Image
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.MenuBook
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.FilledTonalButton
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateListOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.BookCircle
import com.asloobulhayat.eternalecho.data.BookMemberRow
import com.asloobulhayat.eternalecho.data.CatalogBook
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

@Composable
fun BooksHomeCard(onClick: () -> Unit, modifier: Modifier = Modifier) {
    Card(
        modifier = modifier.fillMaxWidth().clickable(onClick = onClick),
        shape = RoundedCornerShape(20.dp)
    ) {
        Row(
            modifier = Modifier.padding(16.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Icon(Icons.AutoMirrored.Filled.MenuBook, contentDescription = null)
            Column {
                Text("Book circles", fontWeight = FontWeight.Bold)
                Text(
                    "Read together and keep a finished book on your profile.",
                    style = MaterialTheme.typography.bodySmall
                )
            }
        }
    }
}

@Composable
fun BooksScreen(
    onBack: () -> Unit,
    onRead: (Int) -> Unit,
    onAuthClick: () -> Unit = {},
    isLoggedIn: Boolean = false,
    modifier: Modifier = Modifier,
    showRootBack: Boolean = true,
) {
    val scope = rememberCoroutineScope()
    var books by remember { mutableStateOf<List<CatalogBook>>(emptyList()) }
    var circle by remember { mutableStateOf<BookCircle?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var showAdd by remember { mutableStateOf(false) }
    var query by remember { mutableStateOf("") }
    fun loadCatalog() {
        scope.launch {
            loading = true
            error = null
            try {
                books = ApiClient.fetchCatalogBooks()
                circle = null
            } catch (e: Exception) {
                error = e.message
            } finally {
                loading = false
            }
        }
    }

    fun openBook(id: Int) {
        scope.launch {
            loading = true
            error = null
            try {
                circle = ApiClient.fetchBookCircle(id)
            } catch (e: Exception) {
                error = e.message
            } finally {
                loading = false
            }
        }
    }

    androidx.compose.runtime.LaunchedEffect(isLoggedIn) {
        val openId = circle?.id
        if (openId != null) openBook(openId) else loadCatalog()
    }

    Column(modifier = modifier.fillMaxSize().padding(16.dp)) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 8.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            if (showRootBack || circle != null) {
                IconButton(
                    onClick = {
                        if (circle != null) {
                            circle = null
                            loadCatalog()
                        } else {
                            onBack()
                        }
                    }
                ) {
                    Icon(
                        imageVector = Icons.AutoMirrored.Filled.ArrowBack,
                        contentDescription = "Back"
                    )
                }
            }

            Text(
                text = circle?.title ?: "Books",
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
                modifier = Modifier
                    .weight(1f)
                    // Adds start padding only when there is no back icon
                    .padding(start = if (showRootBack || circle != null) 0.dp else 4.dp)
            )

            if (!showRootBack && circle==null) {
                FilledTonalButton( // Cleaner visual hierarchy than a heavy primary Button in a top bar
                    onClick = { if (isLoggedIn) showAdd = true else onAuthClick() },
                    shape = RoundedCornerShape(12.dp),
                    contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp)
                ) {
                    Icon(
                        imageVector = Icons.Default.Add,
                        contentDescription = null,
                        modifier = Modifier.size(18.dp)
                    )
                    Spacer(Modifier.width(6.dp))
                    Text(if (isLoggedIn) "Add book" else "Sign in")
                }
            }
        }



        error?.let {
            Text(it, color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(vertical = 8.dp))
        }
        if (loading) {
            CircularProgressIndicator(modifier = Modifier.padding(24.dp))
        } else if (circle != null) {
            BookCircleHome(
                circle = circle!!,
                isLoggedIn = isLoggedIn,
                onAuthClick = onAuthClick,
                onChanged = { openBook(circle!!.id) },
                onRead = { onRead(circle!!.id) },
                modifier = Modifier.weight(1f).fillMaxWidth()
            )
        } else {
            val needle = query.trim()
            val visibleBooks = if (needle.isEmpty()) {
                books
            } else {
                books.filter { book ->
                    book.title.contains(needle, ignoreCase = true) ||
                        book.author.contains(needle, ignoreCase = true) ||
                        book.authors.any { it.contains(needle, ignoreCase = true) }
                }
            }
            if (books.isNotEmpty()) {
                OutlinedTextField(
                    value = query,
                    onValueChange = { query = it },
                    placeholder = { Text("Search book") },
                    leadingIcon = { Icon(Icons.Default.Search, contentDescription = "Search book") },
                    singleLine = true,
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier.fillMaxWidth().padding(bottom = 12.dp)
                )
            }
            Box(modifier = Modifier.weight(1f).fillMaxWidth()) {
                CatalogList(
                    books = visibleBooks,
                    searching = needle.isNotEmpty(),
                    onOpen = { openBook(it) }
                )
            }
        }

        if (showAdd) {
            AddBookDialog(
                onDismiss = { showAdd = false },
                onAdded = {
                    showAdd = false
                    openBook(it)
                }
            )
        }
    }
}

@Composable
private fun CatalogList(books: List<CatalogBook>, searching: Boolean, onOpen: (Int) -> Unit) {
    Box(modifier = Modifier.fillMaxSize()) {
    if (books.isEmpty()) {
        Text(
            if (searching) {
                "No books match that search."
            } else {
                "No books are in the catalog yet. Use Add book to list the first one."
            }
        )
    } else {
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            verticalArrangement = Arrangement.spacedBy(12.dp),
            contentPadding = PaddingValues(bottom = 24.dp)
        ) {
            items(books, key = { it.id }) { book ->
                Card(modifier = Modifier.fillMaxWidth().clickable { onOpen(book.id) }) {
                    Row(
                        modifier = Modifier.padding(16.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        if (book.coverUrl.isNotBlank()) {
                            BookCover(book.coverUrl, Modifier.size(width = 52.dp, height = 72.dp))
                        }
                        Column(verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Text(book.title, fontWeight = FontWeight.Bold)
                            if (book.author.isNotBlank()) Text(
                                book.author,
                                style = MaterialTheme.typography.bodySmall
                            )
                            Text(
                                "${book.totalPages} pages · ${book.reading} reading · ${book.finished} finished",
                                style = MaterialTheme.typography.bodySmall
                            )
                        }
                    }
                }
            }
        }
    }
}

}

@Composable
private fun AddBookDialog(onDismiss: () -> Unit, onAdded: (Int) -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var title by remember { mutableStateOf("") }
    val authors = remember { mutableStateListOf("") }
    var pages by remember { mutableStateOf("") }
    var publishedYear by remember { mutableStateOf("") }
    var rightsBasis by remember { mutableStateOf("public_domain") }
    var rightsNote by remember { mutableStateOf("") }
    var sourceUrl by remember { mutableStateOf("") }
    var coverUri by remember { mutableStateOf<Uri?>(null) }
    var message by remember { mutableStateOf<String?>(null) }
    var saving by remember { mutableStateOf(false) }
    val picker = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri ->
        coverUri = uri
    }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Add a book that is not listed") },
        text = {
            Column(
                modifier = Modifier.heightIn(max = 420.dp).verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                Text("Only public domain or openly licensed books can be added. The file stays on its website.", style = MaterialTheme.typography.bodySmall)
                OutlinedTextField(value = title, onValueChange = { title = it }, label = { Text("Title") }, modifier = Modifier.fillMaxWidth())
                authors.forEachIndexed { index, name ->
                    OutlinedTextField(
                        value = name,
                        onValueChange = { authors[index] = it },
                        label = { Text("Author ${index + 1}") },
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                TextButton(onClick = { authors.add("") }) { Text("Add another author") }
                OutlinedTextField(
                    value = pages,
                    onValueChange = { pages = it.filter(Char::isDigit).take(5) },
                    label = { Text("Pages") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.fillMaxWidth()
                )
                OutlinedTextField(
                    value = publishedYear,
                    onValueChange = { publishedYear = it.filter(Char::isDigit).take(4) },
                    label = { Text("Year first published") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.fillMaxWidth()
                )
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    TextButton(onClick = { rightsBasis = "public_domain" }) {
                        Text(if (rightsBasis == "public_domain") "Public domain ✓" else "Public domain")
                    }
                    TextButton(onClick = { rightsBasis = "open_license" }) {
                        Text(if (rightsBasis == "open_license") "Open license ✓" else "Open license")
                    }
                }
                OutlinedTextField(
                    value = rightsNote,
                    onValueChange = { rightsNote = it.take(240) },
                    label = { Text("License name, if openly licensed") },
                    modifier = Modifier.fillMaxWidth()
                )
                OutlinedTextField(value = sourceUrl, onValueChange = { sourceUrl = it }, label = { Text("https link") }, modifier = Modifier.fillMaxWidth())
                OutlinedButton(onClick = { picker.launch("image/*") }, modifier = Modifier.fillMaxWidth()) {
                    Text(if (coverUri == null) "Book image" else "Image chosen")
                }
                message?.let { Text(it, color = MaterialTheme.colorScheme.error) }
            }
        },
        confirmButton = {
            Button(
                enabled = !saving,
                onClick = {
                    scope.launch {
                        saving = true
                        message = null
                        try {
                            val cover = coverUri?.let { uri ->
                                withContext(Dispatchers.IO) {
                                    context.contentResolver.openInputStream(uri)?.use { it.readBytes() }
                                }
                            }
                            val id = ApiClient.addCatalogBook(
                                title = title.trim(),
                                authors = authors.map { it.trim() }.filter { it.isNotEmpty() },
                                pages = pages.toIntOrNull() ?: 0,
                                sourceUrl = sourceUrl.trim(),
                                publishedYear = publishedYear.toIntOrNull() ?: 0,
                                rightsBasis = rightsBasis,
                                rightsNote = rightsNote.trim(),
                                cover = cover,
                                coverName = coverUri?.lastPathSegment ?: "cover.jpg"
                            )
                            onAdded(id)
                        } catch (e: Exception) {
                            message = e.message
                            saving = false
                        }
                    }
                }
            ) { Text(if (saving) "Adding…" else "Add this book") }
        },
        dismissButton = { TextButton(onClick = onDismiss) { Text("Close") } }
    )
}

@Composable
private fun BookCover(url: String, modifier: Modifier = Modifier) {
    var bitmap by remember(url) { mutableStateOf<android.graphics.Bitmap?>(null) }
    LaunchedEffect(url) {
        bitmap = withContext(Dispatchers.IO) {
            runCatching {
                val bytes = java.net.URL(url).readBytes()
                BitmapFactory.decodeByteArray(bytes, 0, bytes.size)
            }.getOrNull()
        }
    }
    val shown = bitmap
    if (shown != null) {
        Image(
            bitmap = shown.asImageBitmap(),
            contentDescription = null,
            modifier = modifier,
            contentScale = ContentScale.Crop
        )
    }
}

@Composable
private fun BookCircleHome(
    circle: BookCircle,
    isLoggedIn: Boolean,
    onAuthClick: () -> Unit,
    onChanged: () -> Unit,
    onRead: () -> Unit,
    modifier: Modifier = Modifier,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var saved by remember(circle.id) { mutableStateOf(BookStore.isReady(context, circle.id)) }
    var downloading by remember(circle.id) { mutableStateOf(false) }
    var downloadProgress by remember(circle.id) { mutableStateOf(0f) }
    var pages by remember(circle.id, circle.membership?.pagesPerDay) {
        mutableStateOf((circle.membership?.pagesPerDay ?: 10).toString())
    }
    var rating by remember(circle.id) { mutableStateOf("5") }
    var review by remember(circle.id) { mutableStateOf("") }
    var reportUrl by remember(circle.id) { mutableStateOf("") }
    var message by remember { mutableStateOf<String?>(null) }
    val membership = circle.membership
    val scroll = rememberScrollState()

    Column(
        modifier = modifier.fillMaxSize().imePadding().verticalScroll(scroll),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        Text("${circle.finished}/${circle.joined} finished", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
        Text("${circle.reading} reading · ${circle.awaitingReview} waiting on review · ${circle.totalPages} pages")
        if (circle.description.isNotBlank()) Text(circle.description)
        message?.let { Text(it, color = MaterialTheme.colorScheme.primary) }

        if (!isLoggedIn) {
            Text("Sign in to join this circle, read the book, or download it.")
            Button(onClick = onAuthClick, modifier = Modifier.fillMaxWidth()) { Text("Sign in") }
        } else if (membership == null) {
            OutlinedTextField(
                value = pages,
                onValueChange = { pages = it.filter(Char::isDigit).take(3) },
                label = { Text("Pages a day") },
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                modifier = Modifier.fillMaxWidth()
            )
            Button(
                onClick = {
                    scope.launch {
                        message = null
                        try {
                            ApiClient.joinBook(circle.id, pages.toIntOrNull() ?: 0)
                            onChanged()
                        } catch (e: Exception) {
                            message = e.message
                        }
                    }
                },
                modifier = Modifier.fillMaxWidth()
            ) { Text("Join this book") }

            Text("I already finished this", fontWeight = FontWeight.Bold)
            OutlinedTextField(value = rating, onValueChange = { rating = it.filter(Char::isDigit).take(1) }, label = { Text("Rating 1 to 5") }, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(value = review, onValueChange = { review = it }, label = { Text("Review") }, modifier = Modifier.fillMaxWidth(), minLines = 3)
            OutlinedButton(
                onClick = {
                    scope.launch {
                        message = null
                        try {
                            ApiClient.logBookAlreadyRead(circle.id, rating.toIntOrNull() ?: 0, review)
                            onChanged()
                        } catch (e: Exception) {
                            message = e.message
                        }
                    }
                },
                modifier = Modifier.fillMaxWidth()
            ) { Text("Add as already read") }
        } else {
            Text(placeLabel(membership), fontWeight = FontWeight.Bold)
            if (!circle.openOutside && saved) {
                Text("Saved on this phone. Reading uses that copy.")
            }
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Button(onClick = onRead) { Text("Read") }
                if (!circle.openOutside) {
                    OutlinedButton(
                        enabled = !downloading,
                        onClick = {
                            scope.launch {
                                downloading = true
                                downloadProgress = 0f
                                message = null
                                try {
                                    if (saved) {
                                        BookStore.delete(context, circle.id)
                                        saved = false
                                    } else {
                                        BookStore.adoptCache(context, circle.id)
                                    }
                                    if (!BookStore.isReady(context, circle.id)) {
                                        ApiClient.downloadBookPdf(circle.id, BookStore.file(context, circle.id)) { done, total ->
                                            downloadProgress = if (total > 0) done.toFloat() / total.toFloat() else 0f
                                        }
                                    }
                                    saved = BookStore.isReady(context, circle.id)
                                    message = if (saved) "Saved on this phone." else "The download was not a book file."
                                } catch (e: Exception) {
                                    saved = false
                                    message = e.message ?: "The book could not be saved."
                                } finally {
                                    downloading = false
                                }
                            }
                        }
                    ) { Text(if (saved) "Download again" else if (downloading) "Downloading…" else "Download") }
                }
            }
            if (membership.status != "completed" && membership.completionSource != "already_read") {
                OutlinedButton(
                    onClick = {
                        scope.launch {
                            message = null
                            try {
                                ApiClient.leaveBook(circle.id)
                                onChanged()
                            } catch (e: Exception) {
                                message = e.message
                            }
                        }
                    },
                    modifier = Modifier.fillMaxWidth()
                ) { Text("Leave this book") }
            }
            if (downloading) {
                LinearProgressIndicator(
                    progress = { downloadProgress.coerceIn(0f, 1f) },
                    modifier = Modifier.fillMaxWidth()
                )
            }
            if (membership.status == "reading" && membership.completionSource != "already_read") {
                OutlinedTextField(
                    value = pages,
                    onValueChange = { pages = it.filter(Char::isDigit).take(3) },
                    label = { Text("Pages a day") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.fillMaxWidth()
                )
                Button(
                    onClick = {
                        scope.launch {
                            message = null
                            try {
                                ApiClient.updateBookGoal(circle.id, pages.toIntOrNull() ?: 0)
                                message = "Your daily pages were updated."
                                onChanged()
                            } catch (e: Exception) {
                                message = e.message
                            }
                        }
                    },
                    modifier = Modifier.fillMaxWidth()
                ) { Text("Update goal") }
            }
            if (membership.status == "awaiting_review") {
                OutlinedTextField(value = rating, onValueChange = { rating = it.filter(Char::isDigit).take(1) }, label = { Text("Rating") }, modifier = Modifier.fillMaxWidth())
                OutlinedTextField(value = review, onValueChange = { review = it }, label = { Text("Review to finish") }, modifier = Modifier.fillMaxWidth(), minLines = 3)
                Button(onClick = {
                    scope.launch {
                        try {
                            ApiClient.reviewBook(circle.id, rating.toIntOrNull() ?: 0, review)
                            onChanged()
                        } catch (e: Exception) {
                            message = e.message
                        }
                    }
                }) { Text("Save review") }
            }
        }

        Text("Reading today", fontWeight = FontWeight.Bold)
        if (circle.board.isEmpty()) {
            Text("Nobody has joined this circle yet.")
        }
        circle.board.forEach { member ->
            MemberRow(member)
        }

        if (isLoggedIn) {
            OutlinedTextField(
                value = reportUrl,
                onValueChange = { reportUrl = it },
                label = { Text("Replacement link, optional") },
                modifier = Modifier.fillMaxWidth()
            )
            OutlinedButton(
                onClick = {
                    scope.launch {
                        try {
                            ApiClient.reportBookUrl(circle.id, reportUrl.trim())
                            message = "Thanks. An admin will check this link."
                        } catch (e: Exception) {
                            message = e.message
                        }
                    }
                },
                modifier = Modifier.fillMaxWidth()
            ) { Text("Book is not opening") }
        }
        Spacer(Modifier.height(96.dp))
    }
}

@Composable
private fun MemberRow(member: BookMemberRow) {
    Column(modifier = Modifier.fillMaxWidth().padding(vertical = 6.dp)) {
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
            Text(member.name, fontWeight = FontWeight.Bold)
            Text(statusLabel(member), style = MaterialTheme.typography.labelMedium)
        }
        Text("${member.furthestPage} / ${member.totalPages} pages · ${member.percent}%")
        if (member.completionSource != "already_read") {
            val goal = member.pagesPerDay?.let { " of $it" } ?: ""
            val paceDays = if (member.daysGoalMet == 1) "day" else "days"
            Text("Today ${member.pagesToday}$goal · ${member.daysGoalMet} $paceDays on pace", style = MaterialTheme.typography.bodySmall)
            LinearProgressIndicator(progress = { member.percent / 100f }, modifier = Modifier.fillMaxWidth())
        }
    }
}

private fun placeLabel(member: BookMemberRow): String {
    return when {
        member.completionSource == "already_read" -> "Already read"
        member.status == "awaiting_review" -> "Waiting on review"
        member.status == "completed" -> "Finished"
        else -> "Page ${member.furthestPage} of ${member.totalPages}"
    }
}

private fun statusLabel(member: BookMemberRow): String {
    return when {
        member.completionSource == "already_read" -> "Already read"
        member.status == "awaiting_review" -> "Waiting on review"
        member.status == "completed" -> "Finished"
        else -> "Reading"
    }
}
