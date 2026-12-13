package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CustomerLedgerScreen(
    vm: AppViewModel,
    customerId: Long,
    onBack: () -> Unit,
    onCollectPayment: (Long) -> Unit
) {
    val stmt by vm.khataStatement.collectAsState()
    LaunchedEffect(customerId) { vm.loadKhata(customerId) }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text(stmt?.customer?.name ?: "Customer Ledger") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } }
            )
        },
        floatingActionButton = {
            ExtendedFloatingActionButton(onClick = { onCollectPayment(customerId) }) {
                Text("Collect Payment")
            }
        }
    ) { pad ->
        val data = stmt
        if (data == null) {
            Box(Modifier.fillMaxSize().padding(pad), contentAlignment = androidx.compose.ui.Alignment.Center) {
                CircularProgressIndicator()
            }
        } else {
            Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
                Card(Modifier.fillMaxWidth()) {
                    Column(Modifier.padding(14.dp)) {
                        Text("Net Khata Balance", style = MaterialTheme.typography.labelMedium)
                        Text("₹ ${data.outstandingBalance}", style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.error)
                    }
                }
                Spacer(Modifier.height(12.dp))
                LazyColumn {
                    items(data.entries) { e ->
                        ListItem(
                            headlineContent = { Text("${e.docNumber} • ${e.refNote}", fontWeight = FontWeight.Medium) },
                            supportingContent = { Text("${e.txnDate} | Dr: ₹${e.debit} | Cr: ₹${e.credit}") },
                            trailingContent = { Text("₹${e.runningBalance}", fontWeight = FontWeight.Bold) }
                        )
                        HorizontalDivider()
                    }
                }
            }
        }
    }
}
