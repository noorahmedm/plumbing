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
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.theme.ErpCanvas
import com.plumbing.erp.ui.theme.ErpDeepNavy
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun InventoryScreen(vm: AppViewModel, onBack: () -> Unit) {
    val itemsList by vm.inventory.collectAsState()
    var query by remember { mutableStateOf("") }

    LaunchedEffect(Unit) { vm.loadInventory() }

    Scaffold(
        containerColor = ErpCanvas,
        topBar = {
            TopAppBar(
                title = { Text("Inventory & Pipe Stock", fontWeight = FontWeight.SemiBold) },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = ErpDeepNavy,
                    titleContentColor = Color.White,
                    navigationIconContentColor = Color.White,
                    actionIconContentColor = Color.White
                ),
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = { IconButton(onClick = { vm.loadInventory(query) }) { Icon(Icons.Default.Refresh, null) } }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            OutlinedTextField(
                value = query,
                onValueChange = {
                    query = it
                    vm.loadInventory(it)
                },
                label = { Text("Filter SKU or Product") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(10.dp))
            LazyColumn {
                items(itemsList) { row ->
                    ListItem(
                        headlineContent = { Text(row.productName, fontWeight = FontWeight.SemiBold) },
                        supportingContent = {
                            val pipeText = if (row.isCuttablePipe == 1) " | Full Pipes: ${row.wholePipes}, Cut Remnants: ${row.cutRemnantsCount}" else ""
                            Text("${row.sku}$pipeText")
                        },
                        trailingContent = {
                            Column {
                                Text("${row.totalQty} ${row.baseUnitCode}", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
                                Text("₹${row.stockValue}", style = MaterialTheme.typography.labelSmall)
                            }
                        }
                    )
                    HorizontalDivider()
                }
            }
        }
    }
}
