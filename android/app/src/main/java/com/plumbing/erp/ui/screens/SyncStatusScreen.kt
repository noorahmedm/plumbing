package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Sync
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SyncStatusScreen(vm: AppViewModel, onBack: () -> Unit) {
    val ops by vm.pendingSyncOps.collectAsState()
    val isLoading by vm.isLoading.collectAsState()

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Offline Sync Queue") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = {
                    IconButton(onClick = { vm.triggerSyncNow() }, enabled = !isLoading) {
                        Icon(Icons.Default.Sync, contentDescription = "Sync Now")
                    }
                }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Button(onClick = { vm.triggerSyncNow() }, enabled = !isLoading, modifier = Modifier.weight(1f)) {
                    Text("Sync Pending Now")
                }
                OutlinedButton(onClick = { vm.clearSynced() }) {
                    Text("Clear Synced")
                }
            }
            Spacer(Modifier.height(12.dp))
            if (ops.isEmpty()) {
                Text("All local operations are synchronized with server.", style = MaterialTheme.typography.bodyMedium)
            } else {
                LazyColumn {
                    items(ops) { op ->
                        ListItem(
                            headlineContent = { Text("${op.opType}: ${op.summaryText}", fontWeight = FontWeight.SemiBold) },
                            supportingContent = {
                                Text("UUID: ${op.clientUuid.take(12)}... | Attempts: ${op.attempts}" + (op.lastError?.let { "\nError: $it" } ?: ""))
                            },
                            trailingContent = {
                                AssistChip(onClick = {}, label = { Text(op.status) })
                            }
                        )
                        HorizontalDivider()
                    }
                }
            }
        }
    }
}
