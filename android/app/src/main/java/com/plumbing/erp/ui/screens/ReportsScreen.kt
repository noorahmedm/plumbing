package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ReportsScreen(vm: AppViewModel, onBack: () -> Unit) {
    val reports by vm.reports.collectAsState()
    LaunchedEffect(Unit) { vm.loadReports() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("GST & Financial Reports") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = { IconButton(onClick = { vm.loadReports() }) { Icon(Icons.Default.Refresh, null) } }
            )
        }
    ) { pad ->
        val data = reports
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (data == null) {
                CircularProgressIndicator()
            } else {
                val (gst, tb) = data
                Card(Modifier.fillMaxWidth()) {
                    Column(Modifier.padding(16.dp)) {
                        Text("GSTR-3B Monthly Summary", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                        Spacer(Modifier.height(8.dp))
                        Text("Outward Taxable Supplies: ₹ ${gst.gstr3b.outwardTaxable}")
                        Text("Output GST Liability: ₹ ${gst.gstr3b.totalOutputTax}")
                        Text("Eligible Input Tax Credit (ITC): ₹ ${gst.gstr3b.totalItc}")
                        Text("Net GST Payable: ₹ ${gst.gstr3b.netGstPayable}", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
                    }
                }
                Card(Modifier.fillMaxWidth()) {
                    Column(Modifier.padding(16.dp)) {
                        Text("General Ledger Trial Balance", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                        Spacer(Modifier.height(8.dp))
                        Text("Total Debit: ₹ ${tb.totalDebit}")
                        Text("Total Credit: ₹ ${tb.totalCredit}")
                        Text(
                            if (tb.isBalanced) "Status: BALANCED (Debit = Credit)" else "Status: UNBALANCED",
                            fontWeight = FontWeight.Bold,
                            color = if (tb.isBalanced) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error
                        )
                    }
                }
            }
        }
    }
}
