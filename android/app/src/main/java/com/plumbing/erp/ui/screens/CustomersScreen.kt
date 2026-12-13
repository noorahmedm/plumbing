package com.plumbing.erp.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.theme.ErpCanvas
import com.plumbing.erp.ui.theme.ErpDeepNavy
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CustomersScreen(
    vm: AppViewModel,
    onBack: () -> Unit,
    onOpenLedger: (Long) -> Unit
) {
    val customers by vm.cachedCustomers.collectAsState()
    var query by remember { mutableStateOf("") }

    val filtered = remember(customers, query) {
        if (query.isBlank()) customers
        else customers.filter { it.name.contains(query, true) || (it.phone ?: "").contains(query, true) }
    }

    Scaffold(
        containerColor = ErpCanvas,
        topBar = {
            TopAppBar(
                title = { Text("Customers & Khata", fontWeight = FontWeight.SemiBold) },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = ErpDeepNavy,
                    titleContentColor = Color.White,
                    navigationIconContentColor = Color.White,
                    actionIconContentColor = Color.White
                ),
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = { IconButton(onClick = { vm.refreshCatalogAndCustomers() }) { Icon(Icons.Default.Refresh, null) } }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                label = { Text("Search customer name or phone") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(10.dp))
            LazyColumn {
                items(filtered) { c ->
                    ListItem(
                        modifier = Modifier.clickable { onOpenLedger(c.id) },
                        headlineContent = { Text(c.name, fontWeight = FontWeight.SemiBold) },
                        supportingContent = { Text("${c.customerType.uppercase()} • ${c.phone ?: "No phone"}") },
                        trailingContent = {
                            Text("₹${c.outstandingBalance}", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.error)
                        }
                    )
                    HorizontalDivider()
                }
            }
        }
    }
}
