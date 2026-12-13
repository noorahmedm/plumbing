package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.PictureAsPdf
import androidx.compose.material.icons.filled.Print
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun InvoiceHistoryScreen(vm: AppViewModel, onBack: () -> Unit) {
    val sales by vm.sales.collectAsState()
    var query by remember { mutableStateOf("") }

    LaunchedEffect(Unit) { vm.loadSales() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Invoice History & Print") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = { IconButton(onClick = { vm.loadSales(query) }) { Icon(Icons.Default.Refresh, null) } }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            OutlinedTextField(
                value = query,
                onValueChange = {
                    query = it
                    vm.loadSales(it)
                },
                label = { Text("Search invoice number or customer") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(10.dp))
            LazyColumn {
                items(sales) { inv ->
                    ListItem(
                        headlineContent = { Text("${inv.invoiceNumber} • ${inv.customerName ?: "Walk-in"}", fontWeight = FontWeight.SemiBold) },
                        supportingContent = { Text("${inv.invoiceDate} • ₹${inv.grandTotal} • ${inv.paymentStatus.uppercase()}") },
                        trailingContent = {
                            Row {
                                IconButton(onClick = { vm.printInvoicePdf(inv.id, inv.invoiceNumber) }) {
                                    Icon(Icons.Default.PictureAsPdf, contentDescription = "PDF & Print")
                                }
                                IconButton(onClick = {
                                    val receipt = """
                                        PLUMBING ERP RECEIPT
                                        ------------------------------
                                        Invoice: ${inv.invoiceNumber}
                                        Date:    ${inv.invoiceDate}
                                        Cust:    ${inv.customerName ?: "Walk-in"}
                                        Total:   INR ${inv.grandTotal}
                                        Paid:    INR ${inv.paidAmount}
                                        Due:     INR ${inv.balanceDue}
                                        ------------------------------
                                        Thank you for your business!
                                    """.trimIndent()
                                    vm.printThermalTestOrInvoice(receipt)
                                }) {
                                    Icon(Icons.Default.Print, contentDescription = "Thermal Print")
                                }
                            }
                        }
                    )
                    HorizontalDivider()
                }
            }
        }
    }
}
