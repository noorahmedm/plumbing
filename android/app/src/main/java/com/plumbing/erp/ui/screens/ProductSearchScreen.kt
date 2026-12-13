package com.plumbing.erp.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.hardware.BarcodeScannerDialog
import com.plumbing.erp.ui.theme.ErpCanvas
import com.plumbing.erp.ui.theme.ErpDeepNavy
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProductSearchScreen(
    vm: AppViewModel,
    onBack: () -> Unit,
    onOpenProduct: (Long) -> Unit
) {
    val products by vm.cachedProducts.collectAsState()
    var query by remember { mutableStateOf("") }
    var showScanner by remember { mutableStateOf(false) }

    val filtered = remember(products, query) {
        if (query.isBlank()) products
        else products.filter {
            it.name.contains(query, true) || it.primarySku.contains(query, true) || it.categoryName.contains(query, true)
        }
    }

    if (showScanner) {
        BarcodeScannerDialog(
            onBarcodeScanned = { code ->
                showScanner = false
                vm.lookupBarcode(code) { found -> onOpenProduct(found.productId) }
            },
            onDismiss = { showScanner = false }
        )
    }

    Scaffold(
        containerColor = ErpCanvas,
        topBar = {
            TopAppBar(
                title = { Text("Product Search", fontWeight = FontWeight.SemiBold) },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = ErpDeepNavy,
                    titleContentColor = Color.White,
                    navigationIconContentColor = Color.White,
                    actionIconContentColor = Color.White
                ),
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = {
                    IconButton(onClick = { showScanner = true }) { Icon(Icons.Default.QrCodeScanner, null) }
                    IconButton(onClick = { vm.refreshCatalogAndCustomers() }) { Icon(Icons.Default.Refresh, null) }
                }
            )
        }
    ) { pad ->
        Column(modifier = Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                label = { Text("Search name, SKU, or category (Offline Ready)") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
            Spacer(Modifier.height(12.dp))
            LazyColumn {
                items(filtered) { p ->
                    ListItem(
                        modifier = Modifier.clickable { onOpenProduct(p.id) },
                        headlineContent = { Text(p.name, fontWeight = FontWeight.SemiBold) },
                        supportingContent = { Text("${p.primarySku} • ${p.categoryName} • GST ${p.gstRate}%") },
                        trailingContent = {
                            Column {
                                Text("₹${p.retailPrice}/${p.baseUnitCode}", fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
                                Text("WS: ₹${p.wholesalePrice}", style = MaterialTheme.typography.labelSmall)
                            }
                        }
                    )
                    HorizontalDivider()
                }
            }
        }
    }
}
