package com.asloobulhayat.eternalecho.ui.kids

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.ui.unit.dp
import androidx.compose.ui.window.Dialog
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.CircleRanking
import com.asloobulhayat.eternalecho.data.CircleSummary
import com.asloobulhayat.eternalecho.security.SecurePreferences
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun KidsChildGate(onBack: () -> Unit, onEntered: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val scheme = MaterialTheme.colorScheme
    val parentName = remember {
        SecurePreferences.getInstance(context).getString("user_name", "")?.trim().orEmpty()
    }
    var loading by remember { mutableStateOf(true) }
    var busy by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf("") }
    var children by remember { mutableStateOf<List<Pair<Int, CircleRanking>>>(emptyList()) }
    var families by remember { mutableStateOf<List<CircleSummary>>(emptyList()) }
    var showAdd by remember { mutableStateOf(false) }
    var childName by remember { mutableStateOf("") }
    var childAge by remember { mutableStateOf("7") }
    var pin by remember { mutableStateOf("") }

    suspend fun loadChildren() {
        val found = mutableListOf<Pair<Int, CircleRanking>>()
        val manageable = ApiClient.fetchCircles().filter { it.kind == "family" && it.canManage }
        families = manageable
        manageable.forEach { circle ->
            val detail = ApiClient.fetchCircle(circle.id, "lifetime")
            detail.rankings.filter { it.isChild }.forEach { child ->
                found.add(circle.id to child)
            }
        }
        children = found
        if (found.isEmpty()) showAdd = true
    }

    LaunchedEffect(Unit) {
        loading = true
        message = ""
        try {
            loadChildren()
        } catch (cancel: kotlinx.coroutines.CancellationException) {
            throw cancel
        } catch (failure: Exception) {
            message = failure.message ?: "The family circles could not be opened."
        }
        loading = false
    }

    fun switchTo(circleId: Int, childId: Int) {
        if (busy) return
        scope.launch {
            busy = true
            message = ""
            try {
                val session = ApiClient.playAsChild(circleId, childId)
                KidsLock.enter(context, session)
                onEntered()
            } catch (cancel: kotlinx.coroutines.CancellationException) {
                throw cancel
            } catch (failure: Exception) {
                message = failure.message ?: "That child could not start playing."
            } finally {
                busy = false
            }
        }
    }

    fun addAndSwitch() {
        if (busy) return
        val name = childName.trim()
        val digits = pin.filter { it.isDigit() }
        if (name.length < 2) {
            message = "Enter the child's name."
            return
        }
        if (digits.length !in 4..6) {
            message = "The PIN must be 4 to 6 digits."
            return
        }
        val years = childAge.toIntOrNull()
        if (years == null || years !in 4..16) {
            message = "Choose an age from 4 to 16."
            return
        }
        scope.launch {
            busy = true
            message = ""
            try {
                val circleId = families.firstOrNull { it.id > 0 }?.id
                    ?: ApiClient.createCircle("Family", "family").also { created ->
                        if (created.id <= 0) {
                            throw IllegalStateException("The family circle was not created.")
                        }
                        families = listOf(created)
                    }.id
                val childId = ApiClient.addChild(circleId, name, digits, years)
                val session = ApiClient.playAsChild(circleId, childId)
                childName = ""
                pin = ""
                KidsLock.enter(context, session)
                onEntered()
            } catch (cancel: kotlinx.coroutines.CancellationException) {
                throw cancel
            } catch (failure: Exception) {
                message = failure.message ?: "That child could not be added."
                try {
                    loadChildren()
                } catch (_: Exception) {
                }
            } finally {
                busy = false
            }
        }
    }

    Scaffold(
        containerColor = scheme.background,
        topBar = {
            TopAppBar(
                title = { Text("Kids mode", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = scheme.background,
                    titleContentColor = scheme.onBackground,
                    navigationIconContentColor = scheme.onBackground,
                ),
            )
        },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .imePadding()
                .verticalScroll(rememberScrollState())
                .padding(20.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Text("Switch to a child", fontWeight = FontWeight.Black, style = MaterialTheme.typography.headlineSmall, color = scheme.onBackground)
            Text(
                if (parentName.isBlank()) {
                    "Pick a child to use this phone. Their PIN is needed before it returns to your account."
                } else {
                    "You are signed in as $parentName. Pick a child to use this phone. Their PIN is needed before it returns to your account."
                },
                color = scheme.onSurfaceVariant,
            )
            if (loading) {
                CircularProgressIndicator()
            } else {
                children.forEach { (circleId, child) ->
                    Button(
                        onClick = { switchTo(circleId, child.userId) },
                        enabled = !busy,
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Text("Switch to ${child.name}")
                    }
                }
                if (children.isNotEmpty() && !showAdd) {
                    TextButton(
                        onClick = { showAdd = true },
                        enabled = !busy,
                        modifier = Modifier.fillMaxWidth(),
                    ) { Text("Add a child") }
                }
                if (showAdd || children.isEmpty()) {
                    Text(
                        "A child uses a name and a 4 to 6 digit PIN. They do not need an email.",
                        color = scheme.onSurfaceVariant,
                    )
                    OutlinedTextField(
                        value = childName,
                        onValueChange = { childName = it.take(40) },
                        label = { Text("Child name") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth(),
                    )
                    OutlinedTextField(
                        value = childAge,
                        onValueChange = { childAge = it.filter { ch -> ch.isDigit() }.take(2) },
                        label = { Text("Age") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth(),
                    )
                    OutlinedTextField(
                        value = pin,
                        onValueChange = { pin = it.filter { ch -> ch.isDigit() }.take(6) },
                        label = { Text("PIN") },
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Number,
                            imeAction = ImeAction.Done,
                        ),
                        keyboardActions = KeyboardActions(onDone = { addAndSwitch() }),
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth(),
                    )
                    Button(
                        onClick = { addAndSwitch() },
                        enabled = !busy,
                        modifier = Modifier.fillMaxWidth(),
                    ) { Text(if (busy) "Adding…" else "Add and switch") }
                }
                if (message.isNotBlank()) {
                    Text(message, color = scheme.error, fontWeight = FontWeight.Bold)
                }
            }
        }
    }
}

@Composable
fun KidsExitDialog(onDismiss: () -> Unit, onExited: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var pin by remember { mutableStateOf("") }
    var error by remember { mutableStateOf("") }
    var checking by remember { mutableStateOf(false) }
    Dialog(onDismissRequest = onDismiss) {
        Surface(shape = RoundedCornerShape(28.dp), color = MaterialTheme.colorScheme.surface) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(20.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            Text("Parent PIN", fontWeight = FontWeight.Black, style = MaterialTheme.typography.titleLarge)
            Text("Enter the PIN a parent set for this child.", color = MaterialTheme.colorScheme.onSurfaceVariant)
            OutlinedTextField(
                value = pin,
                onValueChange = { pin = it.filter { ch -> ch.isDigit() }.take(6) },
                label = { Text("PIN") },
                visualTransformation = PasswordVisualTransformation(),
                singleLine = true,
                modifier = Modifier.fillMaxWidth(),
            )
            if (error.isNotBlank()) Text(error, color = MaterialTheme.colorScheme.tertiary, fontWeight = FontWeight.Bold)
            Button(
                enabled = !checking && pin.length in 4..6,
                onClick = {
                    checking = true
                    error = ""
                    scope.launch {
                        try {
                            ApiClient.verifyChildPin(pin)
                            KidsLock.restore(context)
                            onExited()
                        } catch (cancel: kotlinx.coroutines.CancellationException) {
                            throw cancel
                        } catch (failure: Exception) {
                            error = failure.message ?: "That PIN does not match the one a parent set."
                        }
                        checking = false
                    }
                },
                modifier = Modifier.fillMaxWidth(),
            ) { Text(if (checking) "Checking…" else "Exit games") }
            TextButton(onClick = onDismiss, modifier = Modifier.fillMaxWidth()) { Text("Keep playing") }
        }
        }
    }
}
