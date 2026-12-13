package com.plumbing.erp.ui.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.plumbing.erp.PlumbingErpApp
import com.plumbing.erp.data.local.PrinterConfig
import com.plumbing.erp.data.remote.*
import com.plumbing.erp.sync.SyncWorker
import kotlinx.coroutines.flow.*
import kotlinx.coroutines.launch

data class UiBanner(val message: String, val isError: Boolean = false)

class AppViewModel(application: Application) : AndroidViewModel(application) {
    private val app = application as PlumbingErpApp
    private val repo = app.repository
    private val store = app.sessionStore
    val printerManager = app.printerManager

    val token: StateFlow<String?> = store.tokenFlow.stateIn(viewModelScope, SharingStarted.Eagerly, null)
    val ownerName: StateFlow<String> = store.ownerNameFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "Owner")
    val businessName: StateFlow<String> = store.businessNameFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "Plumbing ERP")
    val baseUrl: StateFlow<String> = store.baseUrlFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "")
    val printerConfig: StateFlow<PrinterConfig> = store.printerConfigFlow.stateIn(viewModelScope, SharingStarted.Eagerly, PrinterConfig())

    val cachedProducts = repo.cachedProducts.stateIn(viewModelScope, SharingStarted.Lazily, emptyList())
    val cachedCustomers = repo.cachedCustomers.stateIn(viewModelScope, SharingStarted.Lazily, emptyList())
    val pendingSyncOps = repo.pendingSyncOps.stateIn(viewModelScope, SharingStarted.Lazily, emptyList())

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _banner = MutableStateFlow<UiBanner?>(null)
    val banner: StateFlow<UiBanner?> = _banner.asStateFlow()

    private val _dashboard = MutableStateFlow<DashboardOverviewDto?>(null)
    val dashboard: StateFlow<DashboardOverviewDto?> = _dashboard.asStateFlow()

    private val _inventory = MutableStateFlow<List<InventoryItemDto>>(emptyList())
    val inventory: StateFlow<List<InventoryItemDto>> = _inventory.asStateFlow()

    private val _sales = MutableStateFlow<List<SaleSummaryDto>>(emptyList())
    val sales: StateFlow<List<SaleSummaryDto>> = _sales.asStateFlow()

    private val _purchases = MutableStateFlow<List<PurchaseSummaryDto>>(emptyList())
    val purchases: StateFlow<List<PurchaseSummaryDto>> = _purchases.asStateFlow()

    private val _reports = MutableStateFlow<Pair<GstReportDto, TrialBalanceDto>?>(null)
    val reports: StateFlow<Pair<GstReportDto, TrialBalanceDto>?> = _reports.asStateFlow()

    private val _productDetail = MutableStateFlow<ProductDetailDto?>(null)
    val productDetail: StateFlow<ProductDetailDto?> = _productDetail.asStateFlow()

    private val _khataStatement = MutableStateFlow<KhataStatementDto?>(null)
    val khataStatement: StateFlow<KhataStatementDto?> = _khataStatement.asStateFlow()

    fun clearBanner() { _banner.value = null }

    fun login(identifier: String, password: String, serverUrl: String, onSuccess: () -> Unit) {
        viewModelScope.launch {
            _isLoading.value = true
            store.saveBaseUrl(serverUrl)
            repo.login(identifier, password)
                .onSuccess {
                    _banner.value = UiBanner("Signed in as ${it.user.fullName}")
                    SyncWorker.enqueueNow(app)
                    onSuccess()
                }
                .onFailure { _banner.value = UiBanner(it.message ?: "Login error", true) }
            _isLoading.value = false
        }
    }

    fun logout(onDone: () -> Unit) {
        viewModelScope.launch {
            repo.logout()
            onDone()
        }
    }

    fun loadDashboard() {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchDashboard()
                .onSuccess { _dashboard.value = it }
                .onFailure { _banner.value = UiBanner(it.message ?: "Offline mode", true) }
            _isLoading.value = false
        }
    }

    fun refreshCatalogAndCustomers() {
        viewModelScope.launch {
            repo.refreshProducts()
            repo.refreshCustomers()
        }
    }

    fun loadProductDetail(id: Long) {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchProductDetail(id)
                .onSuccess { _productDetail.value = it }
                .onFailure { _banner.value = UiBanner(it.message ?: "Unable to load product", true) }
            _isLoading.value = false
        }
    }

    fun lookupBarcode(code: String, onFound: (BarcodeLookupDto) -> Unit) {
        viewModelScope.launch {
            repo.lookupBarcode(code)
                .onSuccess(onFound)
                .onFailure { _banner.value = UiBanner(it.message ?: "Barcode not found", true) }
        }
    }

    fun loadInventory(query: String = "") {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchInventory(query)
                .onSuccess { _inventory.value = it }
                .onFailure { _banner.value = UiBanner(it.message ?: "Failed to load inventory", true) }
            _isLoading.value = false
        }
    }

    fun loadKhata(customerId: Long) {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchKhataStatement(customerId)
                .onSuccess { _khataStatement.value = it }
                .onFailure { _banner.value = UiBanner(it.message ?: "Unable to load Khata", true) }
            _isLoading.value = false
        }
    }

    fun submitSale(req: SaleCreateRequest, onDone: () -> Unit) {
        viewModelScope.launch {
            _isLoading.value = true
            repo.submitOrQueueSale(req)
                .onSuccess {
                    _banner.value = UiBanner(it)
                    onDone()
                }
                .onFailure { _banner.value = UiBanner(it.message ?: "Sale failed", true) }
            _isLoading.value = false
        }
    }

    fun collectPayment(customerId: Long, req: ReceiptRequest, onDone: () -> Unit) {
        viewModelScope.launch {
            _isLoading.value = true
            repo.submitOrQueueReceipt(customerId, req)
                .onSuccess {
                    _banner.value = UiBanner(it)
                    onDone()
                }
                .onFailure { _banner.value = UiBanner(it.message ?: "Payment failed", true) }
            _isLoading.value = false
        }
    }

    fun loadSales(query: String = "") {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchSales(query).onSuccess { _sales.value = it }
            _isLoading.value = false
        }
    }

    fun loadPurchases() {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchPurchases().onSuccess { _purchases.value = it }
            _isLoading.value = false
        }
    }

    fun loadReports() {
        viewModelScope.launch {
            _isLoading.value = true
            repo.fetchReports().onSuccess { _reports.value = it }
            _isLoading.value = false
        }
    }

    fun printInvoicePdf(saleId: Long, invoiceNumber: String) {
        viewModelScope.launch {
            _isLoading.value = true
            repo.downloadInvoicePdf(saleId)
                .onSuccess { bytes -> printerManager.printPdfViaAndroidFramework("Invoice_$invoiceNumber", bytes) }
                .onFailure { _banner.value = UiBanner(it.message ?: "PDF fetch failed", true) }
            _isLoading.value = false
        }
    }

    fun printThermalTestOrInvoice(text: String) {
        viewModelScope.launch {
            val cfg = printerConfig.value
            printerManager.printReceiptText(cfg, text)
                .onSuccess { _banner.value = UiBanner(it) }
                .onFailure { _banner.value = UiBanner(it.message ?: "Printer error", true) }
        }
    }

    fun savePrinterConfig(cfg: PrinterConfig) {
        viewModelScope.launch {
            store.savePrinterConfig(cfg)
            _banner.value = UiBanner("Printer configuration saved")
        }
    }

    fun saveBaseUrl(url: String) {
        viewModelScope.launch {
            store.saveBaseUrl(url)
            _banner.value = UiBanner("Server API URL updated")
        }
    }

    fun triggerSyncNow() {
        viewModelScope.launch {
            _isLoading.value = true
            val count = repo.syncPendingOperations()
            repo.refreshProducts()
            repo.refreshCustomers()
            _banner.value = UiBanner("Sync complete ($count operation(s) uploaded)")
            _isLoading.value = false
        }
    }

    fun clearSynced() {
        viewModelScope.launch { repo.clearSyncedQueue() }
    }

    suspend fun getDeviceUuid(): String = store.getOrCreateDeviceUuid()
}
