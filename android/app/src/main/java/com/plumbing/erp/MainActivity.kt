package com.plumbing.erp

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.plumbing.erp.ui.navigation.Routes
import com.plumbing.erp.ui.screens.*
import com.plumbing.erp.ui.theme.*
import com.plumbing.erp.ui.viewmodel.AppViewModel

private data class MoreMenuItem(
    val title: String,
    val subtitle: String,
    val icon: ImageVector,
    val route: String
)

class MainActivity : ComponentActivity() {
    @OptIn(ExperimentalMaterial3Api::class)
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            PlumbingErpTheme {
                val vm: AppViewModel = viewModel()
                val navController = rememberNavController()
                val banner by vm.banner.collectAsState()
                val snackbarHostState = remember { SnackbarHostState() }
                val navBackStackEntry by navController.currentBackStackEntryAsState()
                val currentRoute = navBackStackEntry?.destination?.route
                var showMoreSheet by remember { mutableStateOf(false) }

                val showBottomBar = currentRoute != null &&
                    currentRoute != Routes.SPLASH &&
                    currentRoute != Routes.LOGIN

                LaunchedEffect(banner) {
                    banner?.let {
                        snackbarHostState.showSnackbar(it.message)
                        vm.clearBanner()
                    }
                }

                fun navigateTab(route: String) {
                    navController.navigate(route) {
                        popUpTo(Routes.DASHBOARD) { saveState = true }
                        launchSingleTop = true
                        restoreState = true
                    }
                }

                Scaffold(
                    containerColor = ErpCanvas,
                    snackbarHost = { SnackbarHost(snackbarHostState) },
                    bottomBar = {
                        if (showBottomBar) {
                            NavigationBar(
                                modifier = Modifier.height(64.dp),
                                containerColor = ErpSurface,
                                tonalElevation = 2.dp
                            ) {
                                val navColors = NavigationBarItemDefaults.colors(
                                    selectedIconColor = ErpRoyalBlue,
                                    selectedTextColor = ErpRoyalBlue,
                                    indicatorColor = ErpRoyalBlue.copy(alpha = 0.12f),
                                    unselectedIconColor = ErpTextMuted,
                                    unselectedTextColor = ErpTextMuted
                                )
                                NavigationBarItem(
                                    selected = currentRoute == Routes.DASHBOARD,
                                    onClick = { navigateTab(Routes.DASHBOARD) },
                                    icon = { Icon(Icons.Default.Home, contentDescription = "Home") },
                                    label = { Text("Home", maxLines = 1) },
                                    colors = navColors
                                )
                                NavigationBarItem(
                                    selected = currentRoute == Routes.SALES || currentRoute == Routes.INVOICE_HISTORY,
                                    onClick = { navigateTab(Routes.SALES) },
                                    icon = { Icon(Icons.Default.PointOfSale, contentDescription = "Sales") },
                                    label = { Text("Sales", maxLines = 1) },
                                    colors = navColors
                                )
                                NavigationBarItem(
                                    selected = currentRoute == Routes.INVENTORY || currentRoute == Routes.PRODUCT_SEARCH || currentRoute == Routes.PRODUCT_DETAIL,
                                    onClick = { navigateTab(Routes.INVENTORY) },
                                    icon = { Icon(Icons.Default.Inventory2, contentDescription = "Stock") },
                                    label = { Text("Stock", maxLines = 1) },
                                    colors = navColors
                                )
                                NavigationBarItem(
                                    selected = currentRoute == Routes.CUSTOMERS || currentRoute == Routes.CUSTOMER_LEDGER || currentRoute == Routes.PAYMENT_COLLECTION,
                                    onClick = { navigateTab(Routes.CUSTOMERS) },
                                    icon = { Icon(Icons.Default.People, contentDescription = "Parties") },
                                    label = { Text("Parties", maxLines = 1) },
                                    colors = navColors
                                )
                                NavigationBarItem(
                                    selected = showMoreSheet || currentRoute in setOf(
                                        Routes.PURCHASES, Routes.REPORTS, Routes.PRINTER_SETTINGS,
                                        Routes.SYNC_STATUS, Routes.APP_SETTINGS
                                    ),
                                    onClick = { showMoreSheet = true },
                                    icon = { Icon(Icons.Default.GridView, contentDescription = "More") },
                                    label = { Text("More", maxLines = 1) },
                                    colors = navColors
                                )
                            }
                        }
                    }
                ) { padding ->
                    Box(Modifier.fillMaxSize().padding(padding)) {
                        NavHost(navController = navController, startDestination = Routes.SPLASH) {
                            composable(Routes.SPLASH) {
                                SplashScreen(
                                    vm = vm,
                                    onAuthenticated = {
                                        navController.navigate(Routes.DASHBOARD) { popUpTo(Routes.SPLASH) { inclusive = true } }
                                    },
                                    onRequireLogin = {
                                        navController.navigate(Routes.LOGIN) { popUpTo(Routes.SPLASH) { inclusive = true } }
                                    }
                                )
                            }
                            composable(Routes.LOGIN) {
                                LoginScreen(vm = vm) {
                                    navController.navigate(Routes.DASHBOARD) { popUpTo(Routes.LOGIN) { inclusive = true } }
                                }
                            }
                            composable(Routes.DASHBOARD) {
                                DashboardScreen(vm = vm, onNavigate = { route -> navController.navigate(route) })
                            }
                            composable(Routes.SALES) {
                                SalesScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.PRODUCT_SEARCH) {
                                ProductSearchScreen(
                                    vm = vm,
                                    onBack = { navController.popBackStack() },
                                    onOpenProduct = { id -> navController.navigate(Routes.productDetail(id)) }
                                )
                            }
                            composable(
                                route = Routes.PRODUCT_DETAIL,
                                arguments = listOf(navArgument("productId") { type = NavType.LongType })
                            ) { backStack ->
                                val pid = backStack.arguments?.getLong("productId") ?: 0L
                                ProductDetailScreen(vm = vm, productId = pid, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.INVENTORY) {
                                InventoryScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.CUSTOMERS) {
                                CustomersScreen(
                                    vm = vm,
                                    onBack = { navController.popBackStack() },
                                    onOpenLedger = { id -> navController.navigate(Routes.customerLedger(id)) }
                                )
                            }
                            composable(
                                route = Routes.CUSTOMER_LEDGER,
                                arguments = listOf(navArgument("customerId") { type = NavType.LongType })
                            ) { backStack ->
                                val cid = backStack.arguments?.getLong("customerId") ?: 0L
                                CustomerLedgerScreen(
                                    vm = vm,
                                    customerId = cid,
                                    onBack = { navController.popBackStack() },
                                    onCollectPayment = { id -> navController.navigate(Routes.paymentCollection(id)) }
                                )
                            }
                            composable(
                                route = Routes.PAYMENT_COLLECTION,
                                arguments = listOf(navArgument("customerId") { type = NavType.LongType })
                            ) { backStack ->
                                val cid = backStack.arguments?.getLong("customerId") ?: 0L
                                PaymentCollectionScreen(vm = vm, customerId = cid, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.PURCHASES) {
                                PurchasesScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.INVOICE_HISTORY) {
                                InvoiceHistoryScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.REPORTS) {
                                ReportsScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.PRINTER_SETTINGS) {
                                PrinterSettingsScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.SYNC_STATUS) {
                                SyncStatusScreen(vm = vm, onBack = { navController.popBackStack() })
                            }
                            composable(Routes.APP_SETTINGS) {
                                AppSettingsScreen(
                                    vm = vm,
                                    onBack = { navController.popBackStack() },
                                    onLoggedOut = {
                                        navController.navigate(Routes.LOGIN) { popUpTo(0) { inclusive = true } }
                                    }
                                )
                            }
                        }

                        if (showMoreSheet) {
                            val moreItems = listOf(
                                MoreMenuItem("Product Catalog & Barcodes", "Search SKU, variants & unit prices", Icons.Default.QrCodeScanner, Routes.PRODUCT_SEARCH),
                                MoreMenuItem("Invoice History & PDFs", "Reprint or share GST invoices", Icons.Default.ReceiptLong, Routes.INVOICE_HISTORY),
                                MoreMenuItem("Purchases & Suppliers", "Supplier bills & payables", Icons.Default.LocalShipping, Routes.PURCHASES),
                                MoreMenuItem("GST & Financial Reports", "GSTR summary & Trial Balance", Icons.Default.Assessment, Routes.REPORTS),
                                MoreMenuItem("Thermal & PDF Printers", "Bluetooth, USB & Wi-Fi 80mm/58mm", Icons.Default.Print, Routes.PRINTER_SETTINGS),
                                MoreMenuItem("Offline Sync Queue", "Pending uploads & conflict check", Icons.Default.Sync, Routes.SYNC_STATUS),
                                MoreMenuItem("App Settings & Account", "API URL, device lock & logout", Icons.Default.Settings, Routes.APP_SETTINGS)
                            )
                            ModalBottomSheet(
                                onDismissRequest = { showMoreSheet = false },
                                containerColor = ErpSurface
                            ) {
                                Column(modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp)) {
                                    Text(
                                        "More ERP Modules",
                                        style = MaterialTheme.typography.titleLarge,
                                        color = ErpDeepNavy,
                                        fontWeight = FontWeight.Bold,
                                        modifier = Modifier.padding(bottom = 8.dp)
                                    )
                                    HorizontalDivider(color = ErpCardBorder)
                                    moreItems.forEach { item ->
                                        ListItem(
                                            headlineContent = { Text(item.title, fontWeight = FontWeight.Medium) },
                                            supportingContent = { Text(item.subtitle, color = ErpTextMuted) },
                                            leadingContent = { Icon(item.icon, contentDescription = null, tint = ErpRoyalBlue) },
                                            modifier = Modifier.clickable {
                                                showMoreSheet = false
                                                navController.navigate(item.route) { launchSingleTop = true }
                                            }
                                        )
                                    }
                                    Spacer(Modifier.height(16.dp))
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
