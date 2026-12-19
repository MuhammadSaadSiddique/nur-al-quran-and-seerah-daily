package com.asloobulhayat.eternalecho.ui.update

import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.window.DialogProperties
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.LifecycleEventObserver
import androidx.lifecycle.compose.LocalLifecycleOwner
import com.asloobulhayat.eternalecho.data.AppUpdateBus
import com.asloobulhayat.eternalecho.data.AppUpdateChecker
import com.asloobulhayat.eternalecho.data.AppUpdateInfo
import com.asloobulhayat.eternalecho.data.AppUpdateParser
import com.asloobulhayat.eternalecho.data.AppVersion

@Composable
fun AppUpdateHost() {
    val context = LocalContext.current
    val lifecycleOwner = LocalLifecycleOwner.current
    var resumeTick by remember { mutableIntStateOf(0) }
    var prompt by remember { mutableStateOf<AppUpdateInfo?>(null) }
    val forced = AppUpdateBus.forcePrompt

    DisposableEffect(lifecycleOwner) {
        val observer = LifecycleEventObserver { _, event ->
            if (event == Lifecycle.Event.ON_RESUME) {
                resumeTick += 1
            }
        }
        lifecycleOwner.lifecycle.addObserver(observer)
        onDispose { lifecycleOwner.lifecycle.removeObserver(observer) }
    }

    LaunchedEffect(resumeTick) {
        val info = AppUpdateChecker.check(context) ?: return@LaunchedEffect
        val dismissed = AppVersion.dismissedLatestCode(context)
        prompt = if (AppUpdateParser.shouldPrompt(info, dismissed)) info else null
    }

    val visible = forced ?: prompt ?: return
    val force = visible.forceUpdate || forced != null

    AlertDialog(
        onDismissRequest = {
            if (!force) {
                AppVersion.dismissOptionalUpdate(context, visible.latestVersionCode)
                prompt = null
            }
        },
        properties = DialogProperties(
            dismissOnBackPress = !force,
            dismissOnClickOutside = !force,
        ),
        title = {
            Text(
                text = if (force) "Update required" else "Update available",
                fontWeight = FontWeight.Bold,
            )
        },
        text = {
            Text(visible.message)
        },
        confirmButton = {
            Button(onClick = { AppVersion.openStore(context, visible.storeUrl) }) {
                Text("Update")
            }
        },
        dismissButton = {
            if (!force) {
                TextButton(
                    onClick = {
                        AppVersion.dismissOptionalUpdate(context, visible.latestVersionCode)
                        prompt = null
                    }
                ) {
                    Text("Later")
                }
            }
        },
    )
}
