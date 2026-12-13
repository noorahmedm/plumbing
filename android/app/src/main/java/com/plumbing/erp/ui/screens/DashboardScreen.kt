package com.plumbing.erp.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.plumbing.erp.ui.navigation.Routes
import com.plumbing.erp.ui.theme.*
import com.plumbing.erp.ui.viewmodel.AppViewModel

private data class QuickTile(val title: String, val icon: ImageVector, val route: String, val accent: Color)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun DashboardScreen(vm: AppViewModel, onNavigate: (String) -> Unit) {
    val dash by vm.dashboard.collectAsState()
    val businessName by vm.businessName.collectAsState()
    val pendingOps by vm.pendingSyncOps.collectAsState()
    val pendingCount = pendingOps.count { it.status != "SYNCHRONIZED" }

    LaunchedEffect(Unit) {
        vm.loadDashboard()
        vm.refreshCatalogAndCustomers()
    }

    val kpis = dash?.kpis
    val tiles = listOf(
        QuickTile("POS Billing", Icons.Default.PointOfSale, Routes.SALES, ErpRoyalBlue),
        QuickTile("Products", Icons.Default.Inventory2, Routes.PRODUCT_SEARCH, ErpTeal),
        QuickTile("Inventory", Icons.Default.Warehouse, Routes.INVENTORY, ErpDeepNavy),
        QuickTile("Customers", Icons.Default.People, Routes.CUSTOMERS, ErpRoyalBlue),
        QuickTile("Invoices", Icons.Default.ReceiptLong, Routes.INVOICE_HISTORY, ErpTeal),
        QuickTile("Purchases", Icons.Default.LocalShipping, Routes.PURCHASES, ErpDeepNavy),
        QuickTile("Reports", Icons.Default.Assessment, Routes.REPORTS, ErpRoyalBlue),
        QuickTile("Printers", Icons.Default.Print, Routes.PRINTER_SETTINGS, ErpTeal),
        QuickTile("Sync ($pendingCount)", Icons.Default.Sync, Routes.SYNC_STATUS, ErpDeepNavy),
        QuickTile("Settings", Icons.Default.Settings, Routes.APP_SETTINGS, ErpTextMuted)
    )

    Scaffold(
        containerColor = ErpCanvas,
        topBar = {
            TopAppBar(
                title = { Text(dash?.business?.name ?: businessName, maxLines = 1, fontWeight = FontWeight.SemiBold) },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = ErpDeepNavy,
                    titleContentColor = Color.White,
                    actionIconContentColor = Color.White
                ),
                actions = {
                    IconButton(onClick = { vm.loadDashboard() }) {
                        Icon(Icons.Default.Refresh, contentDescription = "Refresh")
                    }
                }
            )
        }
    ) { pad ->
        Column(modifier = Modifier.fillMaxSize().padding(pad).padding(16.dp)) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                KpiBox("Today Sales", "₹ ${kpis?.todaySales ?: "0.00"}", ErpRoyalBlue, Modifier.weight(1f))
                KpiBox("Collections", "₹ ${kpis?.todayCollections ?: "0.00"}", ErpTeal, Modifier.weight(1f))
            }
            Spacer(Modifier.height(10.dp))
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                KpiBox("Cust. Due", "₹ ${kpis?.customerOutstanding ?: "0.00"}", ErpDeepNavy, Modifier.weight(1f))
                KpiBox("Stock Value", "₹ ${kpis?.stockValuation ?: "0.00"}", ErpTeal, Modifier.weight(1f))
            }
            Spacer(Modifier.height(10.dp))
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                KpiBox("Cash Balance", "₹ ${kpis?.cashBalance ?: "0.00"}", ErpRoyalBlue, Modifier.weight(1f))
                KpiBox("Net Profit (FY)", "₹ ${kpis?.netProfit ?: "0.00"}", ErpDeepNavy, Modifier.weight(1f))
            }

            Spacer(Modifier.height(18.dp))
            Text("Quick Modules", style = MaterialTheme.typography.titleMedium, color = ErpDeepNavy, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(10.dp))

            LazyVerticalGrid(
                columns = GridCells.Fixed(2),
                verticalArrangement = Arrangement.spacedBy(10.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
                modifier = Modifier.fillMaxSize()
            ) {
                items(tiles) { tile ->
                    OutlinedCard(
                        onClick = { onNavigate(tile.route) },
                        colors = CardDefaults.outlinedCardColors(containerColor = ErpSurface),
                        border = BorderStroke(1.dp, ErpCardBorder),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Row(modifier = Modifier.padding(14.dp)) {
                            Icon(tile.icon, contentDescription = null, tint = tile.accent)
                            Spacer(Modifier.width(10.dp))
                            Text(tile.title, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, color = ErpTextPrimary)
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun KpiBox(label: String, value: String, accentColor: Color, modifier: Modifier = Modifier) {
    OutlinedCard(
        modifier = modifier,
        colors = CardDefaults.outlinedCardColors(containerColor = ErpSurface),
        border = BorderStroke(1.dp, ErpCardBorder)
    ) {
        Column(modifier = Modifier.padding(12.dp)) {
            Text(label, style = MaterialTheme.typography.labelSmall, color = ErpTextMuted)
            Spacer(Modifier.height(4.dp))
            Text(
                value,
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
                color = accentColor
            )
        }
    }
}
