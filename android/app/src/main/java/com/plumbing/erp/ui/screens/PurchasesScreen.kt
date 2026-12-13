package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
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
fun PurchasesScreen(vm: AppViewModel, onBack: () -> Unit) {
    val list by vm.purchases.collectAsState()
    LaunchedEffect(Unit) { vm.loadPurchases() }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Purchase Bills") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = { IconButton(onClick = { vm.loadPurchases() }) { Icon(Icons.Default.Refresh, null) } }
            )
        }
    ) { pad ->
        LazyColumn(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            items(list) { p ->
                ListItem(
                    headlineContent = { Text("${p.purchaseNumber} • ${p.supplierName}", fontWeight = FontWeight.SemiBold) },
                    supportingContent = { Text("${p.purchaseDate} • Status: ${p.paymentStatus.uppercase()}") },
                    trailingContent = {
                        Column {
                            Text("₹${p.grandTotal}", fontWeight = FontWeight.Bold)
                            Text("Due: ₹${p.balanceDue}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.error)
                        }
                    }
                )
                HorizontalDivider()
            }
        }
    }
}
