package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AppSettingsScreen(vm: AppViewModel, onBack: () -> Unit, onLoggedOut: () -> Unit) {
    val ownerName by vm.ownerName.collectAsState()
    val savedUrl by vm.baseUrl.collectAsState()
    var urlInput by remember(savedUrl) { mutableStateOf(savedUrl) }
    var deviceUuid by remember { mutableStateOf("loading...") }

    LaunchedEffect(Unit) { deviceUuid = vm.getDeviceUuid() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("App Settings") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Card(Modifier.fillMaxWidth()) {
                Column(Modifier.padding(14.dp)) {
                    Text("Signed-in Owner: $ownerName", style = MaterialTheme.typography.titleSmall)
                    Text("Device UUID: $deviceUuid", style = MaterialTheme.typography.bodySmall)
                }
            }
            OutlinedTextField(
                value = urlInput,
                onValueChange = { urlInput = it },
                label = { Text("PHP Backend API Base URL") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Button(onClick = { vm.saveBaseUrl(urlInput) }, modifier = Modifier.fillMaxWidth()) {
                Text("Update Server URL")
            }
            Spacer(Modifier.height(16.dp))
            Button(
                onClick = { vm.logout(onLoggedOut) },
                colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.error),
                modifier = Modifier.fillMaxWidth()
            ) {
                Text("Sign Out & Revoke Token")
            }
        }
    }
}
