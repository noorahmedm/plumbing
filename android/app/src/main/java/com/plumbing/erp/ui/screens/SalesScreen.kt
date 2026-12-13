package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.QrCodeScanner
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.data.remote.SaleCreateRequest
import com.plumbing.erp.data.remote.SaleItemReq
import com.plumbing.erp.data.remote.SalePaymentReq
import com.plumbing.erp.hardware.BarcodeScannerDialog
import com.plumbing.erp.ui.theme.ErpCanvas
import com.plumbing.erp.ui.theme.ErpDeepNavy
import com.plumbing.erp.ui.viewmodel.AppViewModel
import java.time.LocalDate
import java.util.UUID

private data class CartLine(
    val variantId: Long,
    val unitId: Long,
    val unitCode: String,
    val label: String,
    val unitPrice: Double,
    val qty: String
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SalesScreen(vm: AppViewModel, onBack: () -> Unit) {
    val customers by vm.cachedCustomers.collectAsState()
    val inventory by vm.inventory.collectAsState()
    var showScanner by remember { mutableStateOf(false) }

    var selectedCustomerId by remember { mutableStateOf(1L) }
    var priceTier by remember { mutableStateOf("retail") }
    var paymentMode by remember { mutableStateOf("cash") }
    var cashPaidText by remember { mutableStateOf("") }
    var isGst by remember { mutableStateOf(true) }
    val cart = remember { mutableStateListOf<CartLine>() }

    LaunchedEffect(Unit) { vm.loadInventory() }

    if (showScanner) {
        BarcodeScannerDialog(
            onBarcodeScanned = { code ->
                showScanner = false
                vm.lookupBarcode(code) { found ->
                    val rate = if (priceTier == "wholesale") found.wholesalePrice.toDoubleOrNull() ?: 0.0 else found.retailPrice.toDoubleOrNull() ?: 0.0
                    cart.add(CartLine(found.id, found.baseUnitId, found.baseUnitCode, "${found.productName} (${found.sku})", rate, "1"))
                }
            },
            onDismiss = { showScanner = false }
        )
    }

    Scaffold(
        containerColor = ErpCanvas,
        topBar = {
            TopAppBar(
                title = { Text("POS Billing", fontWeight = FontWeight.SemiBold) },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = ErpDeepNavy,
                    titleContentColor = Color.White,
                    navigationIconContentColor = Color.White,
                    actionIconContentColor = Color.White
                ),
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } },
                actions = {
                    IconButton(onClick = { showScanner = true }) { Icon(Icons.Default.QrCodeScanner, contentDescription = "Scan Barcode") }
                }
            )
        }
    ) { pad ->
        Column(modifier = Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.fillMaxWidth()) {
                FilterChip(selected = priceTier == "retail", onClick = { priceTier = "retail" }, label = { Text("Retail") })
                FilterChip(selected = priceTier == "wholesale", onClick = { priceTier = "wholesale" }, label = { Text("Wholesale") })
                FilterChip(selected = isGst, onClick = { isGst = !isGst }, label = { Text(if (isGst) "GST" else "Non-GST") })
            }
            Spacer(Modifier.height(8.dp))

            // Quick Customer selector
            var custMenuOpen by remember { mutableStateOf(false) }
            val activeCustName = customers.firstOrNull { it.id == selectedCustomerId }?.name ?: "Walk-in Cash Customer"
            Box {
                OutlinedButton(onClick = { custMenuOpen = true }, modifier = Modifier.fillMaxWidth()) {
                    Text("Customer: $activeCustName")
                }
                DropdownMenu(expanded = custMenuOpen, onDismissRequest = { custMenuOpen = false }) {
                    customers.forEach { c ->
                        DropdownMenuItem(
                            text = { Text("${c.name} (Due: ₹${c.outstandingBalance})") },
                            onClick = {
                                selectedCustomerId = c.id
                                custMenuOpen = false
                            }
                        )
                    }
                }
            }

            Spacer(Modifier.height(8.dp))
            Text("Tap Inventory Item to Add:", style = MaterialTheme.typography.labelMedium)
            LazyColumn(modifier = Modifier.weight(1f)) {
                itemsIndexed(inventory.take(25)) { _, item ->
                    ListItem(
                        headlineContent = { Text("${item.productName} (${item.sku})", fontWeight = FontWeight.Medium) },
                        supportingContent = { Text("Avail: ${item.totalQty} ${item.baseUnitCode} | Whole pipes: ${item.wholePipes}") },
                        trailingContent = {
                            TextButton(onClick = {
                                cart.add(CartLine(item.variantId, item.baseUnitId, item.baseUnitCode, item.productName, 0.0, "1"))
                            }) { Text("+ Add") }
                        }
                    )
                    HorizontalDivider()
                }
            }

            if (cart.isNotEmpty()) {
                Card(modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp)) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Text("Cart (${cart.size} line(s))", fontWeight = FontWeight.Bold)
                        cart.forEachIndexed { idx, line ->
                            Row(Modifier.fillMaxWidth().padding(vertical = 4.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("${line.label} (${line.unitCode})", modifier = Modifier.weight(1f), style = MaterialTheme.typography.bodySmall)
                                OutlinedTextField(
                                    value = line.qty,
                                    onValueChange = { newQty -> cart[idx] = line.copy(qty = newQty) },
                                    label = { Text("Qty") },
                                    modifier = Modifier.width(90.dp),
                                    singleLine = true
                                )
                            }
                        }
                        Spacer(Modifier.height(8.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            OutlinedTextField(
                                value = cashPaidText,
                                onValueChange = { cashPaidText = it },
                                label = { Text("Paid ₹ (blank = credit)") },
                                modifier = Modifier.weight(1f),
                                singleLine = true
                            )
                            FilterChip(selected = paymentMode == "cash", onClick = { paymentMode = "cash" }, label = { Text("Cash") })
                            FilterChip(selected = paymentMode == "upi", onClick = { paymentMode = "upi" }, label = { Text("UPI") })
                        }
                        Spacer(Modifier.height(10.dp))
                        Button(
                            onClick = {
                                val paid = cashPaidText.toDoubleOrNull() ?: 0.0
                                val payments = if (paid > 0) listOf(SalePaymentReq(paymentMode, "%.2f".format(paid))) else emptyList()
                                val req = SaleCreateRequest(
                                    customerId = selectedCustomerId,
                                    invoiceDate = LocalDate.now().toString(),
                                    priceTier = priceTier,
                                    isGst = if (isGst) 1 else 0,
                                    clientUuid = UUID.randomUUID().toString(),
                                    items = cart.map { SaleItemReq(it.variantId, it.unitId, it.qty.ifBlank { "1" }) },
                                    payments = payments
                                )
                                vm.submitSale(req) {
                                    cart.clear()
                                    cashPaidText = ""
                                    onBack()
                                }
                            },
                            modifier = Modifier.fillMaxWidth()
                        ) { Text("Post Invoice (Server Recalculates GST & Stock)") }
                    }
                }
            }
        }
    }
}
