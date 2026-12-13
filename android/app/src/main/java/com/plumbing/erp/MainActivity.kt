package com.plumbing.erp

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.plumbing.erp.ui.navigation.Routes
import com.plumbing.erp.ui.screens.*
import com.plumbing.erp.ui.theme.PlumbingErpTheme
import com.plumbing.erp.ui.viewmodel.AppViewModel

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            PlumbingErpTheme {
                val vm: AppViewModel = viewModel()
                val navController = rememberNavController()
                val banner by vm.banner.collectAsState()
                val snackbarHostState = remember { SnackbarHostState() }

                LaunchedEffect(banner) {
                    banner?.let {
                        snackbarHostState.showSnackbar(it.message)
                        vm.clearBanner()
                    }
                }

                Scaffold(snackbarHost = { SnackbarHost(snackbarHostState) }) { padding ->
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
                    }
                }
            }
        }
    }
}
