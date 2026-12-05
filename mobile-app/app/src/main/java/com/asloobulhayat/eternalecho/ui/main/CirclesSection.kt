package com.asloobulhayat.eternalecho.ui.main

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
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
import androidx.compose.ui.unit.dp
import com.asloobulhayat.eternalecho.data.ApiClient
import com.asloobulhayat.eternalecho.data.CircleDetail
import com.asloobulhayat.eternalecho.data.CircleSummary
import com.asloobulhayat.eternalecho.security.SecurePreferences
import com.asloobulhayat.eternalecho.ui.kids.KidsLock
import kotlinx.coroutines.launch

@Composable
fun CirclesSection(onAccountSwitch: () -> Unit, onOpenFajr: () -> Unit = {}) {
    val context = LocalContext.current
    val prefs = remember { SecurePreferences.getInstance(context) }
    val scope = rememberCoroutineScope()
    var circles by remember { mutableStateOf<List<CircleSummary>>(emptyList()) }
    var detail by remember { mutableStateOf<CircleDetail?>(null) }
    var loading by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    var name by remember { mutableStateOf("") }
    var kind by remember { mutableStateOf("friends") }
    var code by remember { mutableStateOf("") }
    var childName by remember { mutableStateOf("") }
    var childAge by remember { mutableStateOf("7") }
    var pin by remember { mutableStateOf("") }
    var exitPin by remember { mutableStateOf("") }
    val sessionEpoch = KidsLock.sessionEpoch
    val playingAsChild = remember(sessionEpoch) {
        !prefs.getString("parent_api_token", null).isNullOrBlank()
    }

    fun reload() {
        scope.launch {
            loading = true
            message = null
            try {
                circles = ApiClient.fetchCircles()
            } catch (e: Exception) {
                message = e.message
            } finally {
                loading = false
            }
        }
    }

    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp)
    ) {
        Column(
            modifier = Modifier
                .heightIn(max = 520.dp)
                .imePadding()
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("Circles", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                TextButton(onClick = { reload() }) { Text(if (circles.isEmpty()) "Load" else "Refresh") }
            }
            if (!playingAsChild) {
                Button(onClick = onOpenFajr, modifier = Modifier.fillMaxWidth()) {
                    Text("Review Kids of Fajr")
                }
            }
            if (playingAsChild) {
                Text("Playing as ${prefs.getString("user_name", "")}", fontWeight = FontWeight.Bold)
                OutlinedTextField(
                    value = exitPin,
                    onValueChange = { exitPin = it.filter { ch -> ch.isDigit() }.take(6) },
                    label = { Text("Parent PIN") },
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.NumberPassword),
                    modifier = Modifier.fillMaxWidth(),
                )
                TextButton(onClick = {
                    scope.launch {
                        try {
                            ApiClient.verifyChildPin(exitPin.trim())
                            KidsLock.restore(context)
                            exitPin = ""
                            onAccountSwitch()
                        } catch (e: Exception) {
                            message = e.message
                        }
                    }
                }, enabled = exitPin.length in 4..6) { Text("Exit with parent PIN") }
            }
            if (loading) {
                CircularProgressIndicator()
            }
            message?.let { Text(it, color = MaterialTheme.colorScheme.error) }
            circles.forEach { circle ->
                TextButton(onClick = {
                    scope.launch {
                        loading = true
                        try {
                            detail = ApiClient.fetchCircle(circle.id, "weekly")
                            message = null
                        } catch (e: Exception) {
                            message = e.message
                        } finally {
                            loading = false
                        }
                    }
                }) {
                    Text("${circle.name} · ${circle.kind}")
                }
            }
            OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("New circle") }, modifier = Modifier.fillMaxWidth())
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                listOf("friends", "class", "family").forEach { option ->
                    TextButton(onClick = { kind = option }) {
                        Text(if (kind == option) option.uppercase() else option)
                    }
                }
            }
            Button(onClick = {
                scope.launch {
                    loading = true
                    try {
                        ApiClient.createCircle(name.trim(), kind)
                        name = ""
                        reload()
                    } catch (e: Exception) {
                        message = e.message
                        loading = false
                    }
                }
            }, enabled = name.isNotBlank()) { Text("Create") }
            OutlinedTextField(value = code, onValueChange = { code = it }, label = { Text("Invite code") }, modifier = Modifier.fillMaxWidth())
            Button(onClick = {
                scope.launch {
                    loading = true
                    try {
                        val joined = ApiClient.joinCircle(code.trim())
                        code = ""
                        detail = ApiClient.fetchCircle(joined.id, "weekly")
                        reload()
                    } catch (e: Exception) {
                        message = e.message
                        loading = false
                    }
                }
            }, enabled = code.isNotBlank()) { Text("Join") }

            detail?.let { open ->
                Text("${open.circle.name} this week", fontWeight = FontWeight.Bold)
                open.circle.inviteCode?.let { Text("Code $it") }
                if (open.circle.canManage && open.circle.kind == "family") {
                    OutlinedTextField(value = childName, onValueChange = { childName = it.take(40) }, label = { Text("Child name") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = childAge, onValueChange = { childAge = it.filter { ch -> ch.isDigit() }.take(2) }, label = { Text("Age") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(
                        value = pin,
                        onValueChange = { pin = it.filter { ch -> ch.isDigit() }.take(6) },
                        label = { Text("PIN") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number, imeAction = ImeAction.Done),
                        keyboardActions = KeyboardActions(onDone = {
                            scope.launch {
                                val name = childName.trim()
                                val digits = pin.filter { it.isDigit() }
                                val years = childAge.toIntOrNull()
                                if (name.length < 2 || years == null || years !in 4..16 || digits.length !in 4..6) {
                                    message = "Enter a name, an age from 4 to 16, and a 4 to 6 digit PIN."
                                    return@launch
                                }
                                try {
                                    ApiClient.addChild(open.circle.id, name, digits, years)
                                    childName = ""
                                    pin = ""
                                    message = "Added $name."
                                    detail = ApiClient.fetchCircle(open.circle.id, "weekly")
                                } catch (e: Exception) {
                                    message = e.message
                                }
                            }
                        }),
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Button(onClick = {
                        scope.launch {
                            val name = childName.trim()
                            val digits = pin.filter { it.isDigit() }
                            val years = childAge.toIntOrNull()
                            if (name.length < 2 || years == null || years !in 4..16 || digits.length !in 4..6) {
                                message = "Enter a name, an age from 4 to 16, and a 4 to 6 digit PIN."
                                return@launch
                            }
                            try {
                                ApiClient.addChild(open.circle.id, name, digits, years)
                                childName = ""
                                pin = ""
                                message = "Added $name."
                                detail = ApiClient.fetchCircle(open.circle.id, "weekly")
                            } catch (e: Exception) {
                                message = e.message
                            }
                        }
                    }) { Text("Add child") }
                    message?.let { Text(it, color = MaterialTheme.colorScheme.error, fontWeight = FontWeight.Bold) }
                }
                open.rankings.forEach { row ->
                    Text("#${row.rank} ${row.name} · ${row.score}")
                    if (open.circle.canManage && row.isChild) {
                        TextButton(onClick = {
                            scope.launch {
                                try {
                                    val session = ApiClient.playAsChild(open.circle.id, row.userId)
                                    KidsLock.enter(context, session)
                                    onAccountSwitch()
                                } catch (e: Exception) {
                                    message = e.message
                                }
                            }
                        }) { Text("Switch to ${row.name}") }
                    }
                }
            }
        }
    }
}
