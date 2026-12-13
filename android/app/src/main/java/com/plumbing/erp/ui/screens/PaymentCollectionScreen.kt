package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.plumbing.erp.data.remote.ReceiptRequest
import com.plumbing.erp.ui.viewmodel.AppViewModel
import java.time.LocalDate
import java.util.UUID

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PaymentCollectionScreen(vm: AppViewModel, customerId: Long, onBack: () -> Unit) {
    val isLoading by vm.isLoading.collectAsState()
    var amount by remember { mutableStateOf("") }
    var mode by remember { mutableStateOf("cash") }
    var refNo by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Collect Customer Payment") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            OutlinedTextField(
                value = amount,
                onValueChange = { amount = it },
                label = { Text("Amount Received (₹) *") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(10.dp))

            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                listOf("cash", "upi", "bank", "cheque").forEach { m ->
                    FilterChip(selected = mode == m, onClick = { mode = m }, label = { Text(m.uppercase()) })
                }
            }
            Spacer(Modifier.height(10.dp))

            OutlinedTextField(
                value = refNo,
                onValueChange = { refNo = it },
                label = { Text("UTR / Reference / Cheque No.") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(10.dp))

            OutlinedTextField(
                value = notes,
                onValueChange = { notes = it },
                label = { Text("Notes") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(20.dp))

            Button(
                onClick = {
                    val req = ReceiptRequest(
                        amount = amount,
                        paymentMode = mode,
                        receiptDate = LocalDate.now().toString(),
                        referenceNo = refNo.ifBlank { null },
                        clientUuid = UUID.randomUUID().toString(),
                        notes = notes.ifBlank { "Collected via Android Owner App" }
                    )
                    vm.collectPayment(customerId, req, onBack)
                },
                enabled = !isLoading && (amount.toDoubleOrNull() ?: 0.0) > 0.0,
                modifier = Modifier.fillMaxWidth().height(48.dp)
            ) {
                Text("Submit Receipt (Idempotent Sync)")
            }
        }
    }
}
