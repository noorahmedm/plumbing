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
fun ProductDetailScreen(vm: AppViewModel, productId: Long, onBack: () -> Unit) {
    val detail by vm.productDetail.collectAsState()
    LaunchedEffect(productId) { vm.loadProductDetail(productId) }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text(detail?.name ?: "Product Details") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } }
            )
        }
    ) { pad ->
        val p = detail
        if (p == null) {
            Box(Modifier.fillMaxSize().padding(pad), contentAlignment = androidx.compose.ui.Alignment.Center) {
                CircularProgressIndicator()
            }
        } else {
            LazyColumn(modifier = Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
                item {
                    Text(p.name, style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold)
                    Text("${p.categoryName} • ${p.brandName ?: "Generic"} • HSN: ${p.hsnCode ?: "-"} • GST: ${p.gstRate}%", style = MaterialTheme.typography.bodySmall)
                    if (p.isCuttablePipe == 1) {
                        Spacer(Modifier.height(6.dp))
                        AssistChip(onClick = {}, label = { Text("Cuttable Pipe: Std Length ${p.standardLength ?: "-"} ${p.baseUnitCode}") })
                    }
                    Spacer(Modifier.height(16.dp))
                    Text("Variants & Pricing (Per ${p.baseUnitCode})", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                    Spacer(Modifier.height(8.dp))
                }
                items(p.variants) { v ->
                    Card(modifier = Modifier.fillMaxWidth().padding(bottom = 8.dp)) {
                        Column(Modifier.padding(12.dp)) {
                            Text("${v.variantName} (${v.sku})", fontWeight = FontWeight.SemiBold)
                            Text("MRP: ₹${v.mrp} | Retail: ₹${v.retailPrice} | Wholesale: ₹${v.wholesalePrice} | Min: ₹${v.minSellingPrice}", style = MaterialTheme.typography.bodySmall)
                        }
                    }
                }
                item {
                    Spacer(Modifier.height(12.dp))
                    Text("Configured Unit Conversions", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                    Spacer(Modifier.height(8.dp))
                }
                items(p.units) { u ->
                    Text("• 1 ${u.unitCode} (${u.unitName}) = ${u.conversionFactor} ${p.baseUnitCode}", style = MaterialTheme.typography.bodyMedium)
                }
            }
        }
    }
}
