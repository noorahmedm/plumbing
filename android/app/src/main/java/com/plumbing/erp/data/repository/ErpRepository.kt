package com.plumbing.erp.data.repository

import android.os.Build
import com.google.gson.Gson
import com.plumbing.erp.data.local.*
import com.plumbing.erp.data.remote.*
import kotlinx.coroutines.flow.Flow
import java.io.IOException
import java.util.UUID

class ErpRepository(
    private val db: AppDatabase,
    private val sessionStore: SessionStore
) {
    private val gson = Gson()

    private suspend fun api(): PlumbingApiService {
        val url = sessionStore.getBaseUrl()
        return RetrofitClient.create(url, sessionStore)
    }

    val cachedProducts: Flow<List<ProductEntity>> = db.productDao().observeAll()
    val cachedCustomers: Flow<List<CustomerEntity>> = db.customerDao().observeAll()
    val pendingSyncOps: Flow<List<PendingSyncEntity>> = db.pendingSyncDao().observeAll()

    suspend fun login(identifier: String, password: String): Result<LoginData> = runCatching {
        val uuid = sessionStore.getOrCreateDeviceUuid()
        val deviceName = "${Build.MANUFACTURER} ${Build.MODEL}".trim()
        val resp = api().login(
            LoginRequest(
                identifier = identifier.trim(),
                password = password,
                deviceUuid = uuid,
                deviceName = deviceName.ifBlank { "Android Owner Device" },
                deviceModel = Build.MODEL ?: "Android"
            )
        )
        val body = resp.body()
        if (!resp.isSuccessful || body == null || !body.success || body.data == null) {
            throw IllegalStateException(body?.message ?: "Login failed (HTTP ${resp.code()})")
        }
        val dashRes = runCatching { api().dashboard().body()?.data?.business?.name }.getOrNull()
        sessionStore.saveSession(
            token = body.data.token,
            ownerName = body.data.user.fullName,
            businessName = dashRes ?: "Plumbing ERP"
        )
        body.data
    }

    suspend fun logout() {
        runCatching { api().logout() }
        sessionStore.clearSession()
    }

    suspend fun fetchDashboard(): Result<DashboardOverviewDto> = runCatching {
        val resp = api().dashboard()
        val body = resp.body()
        if (!resp.isSuccessful || body?.data == null) {
            throw IllegalStateException(body?.message ?: "Failed to load dashboard")
        }
        body.data
    }

    suspend fun refreshProducts(query: String = ""): Result<List<ProductSummaryDto>> = runCatching {
        val resp = api().products(query)
        val list = resp.body()?.data ?: throw IllegalStateException("Unable to load products")
        if (query.isBlank()) {
            val now = System.currentTimeMillis()
            db.productDao().upsertAll(list.map {
                ProductEntity(
                    id = it.id,
                    name = it.name,
                    primarySku = it.primarySku ?: "-",
                    categoryName = it.categoryName,
                    brandName = it.brandName ?: "Generic",
                    baseUnitCode = it.baseUnitCode,
                    baseUnitId = it.baseUnitId,
                    gstRate = it.gstRate,
                    retailPrice = it.primaryRetailPrice ?: "0.00",
                    wholesalePrice = it.primaryWholesalePrice ?: "0.00",
                    isCuttablePipe = it.isCuttablePipe == 1,
                    standardLength = it.standardLength,
                    updatedAtMillis = now
                )
            })
        }
        list
    }

    suspend fun fetchProductDetail(id: Long): Result<ProductDetailDto> = runCatching {
        val resp = api().productDetail(id)
        resp.body()?.data ?: throw IllegalStateException("Product details unavailable")
    }

    suspend fun lookupBarcode(code: String): Result<BarcodeLookupDto> = runCatching {
        val resp = api().lookupBarcode(code)
        resp.body()?.data ?: throw IllegalStateException("Barcode not found: $code")
    }

    suspend fun fetchInventory(query: String = ""): Result<List<InventoryItemDto>> = runCatching {
        val resp = api().inventory(query)
        resp.body()?.data?.items ?: throw IllegalStateException("Inventory unavailable")
    }

    suspend fun refreshCustomers(query: String = ""): Result<List<CustomerDto>> = runCatching {
        val resp = api().customers(query)
        val list = resp.body()?.data ?: throw IllegalStateException("Unable to load customers")
        if (query.isBlank()) {
            val now = System.currentTimeMillis()
            db.customerDao().upsertAll(list.map {
                CustomerEntity(
                    id = it.id,
                    name = it.name,
                    customerType = it.customerType,
                    phone = it.phone,
                    gstin = it.gstin,
                    stateName = it.stateName,
                    stateCode = it.stateCode,
                    creditLimit = it.creditLimit,
                    outstandingBalance = it.outstandingBalance,
                    updatedAtMillis = now
                )
            })
        }
        list
    }

    suspend fun fetchKhataStatement(customerId: Long): Result<KhataStatementDto> = runCatching {
        val resp = api().khataStatement(customerId)
        resp.body()?.data ?: throw IllegalStateException("Khata statement unavailable")
    }

    suspend fun fetchSales(query: String = ""): Result<List<SaleSummaryDto>> = runCatching {
        val resp = api().sales(query)
        resp.body()?.data ?: throw IllegalStateException("Sales unavailable")
    }

    suspend fun fetchPurchases(): Result<List<PurchaseSummaryDto>> = runCatching {
        val resp = api().purchases()
        resp.body()?.data ?: throw IllegalStateException("Purchases unavailable")
    }

    suspend fun fetchReports(): Result<Pair<GstReportDto, TrialBalanceDto>> = runCatching {
        val gst = api().gstReport().body()?.data ?: throw IllegalStateException("GST report unavailable")
        val tb = api().trialBalance().body()?.data ?: throw IllegalStateException("Trial balance unavailable")
        gst to tb
    }

    suspend fun downloadInvoicePdf(saleId: Long): Result<ByteArray> = runCatching {
        val resp = api().downloadInvoicePdf(saleId)
        resp.body()?.bytes() ?: throw IllegalStateException("PDF download failed")
    }

    /**
     * Submits a Sale to the authoritative PHP server, or queues it in Room with clientUuid
     * when offline/unreachable so WorkManager can sync idempotently later.
     */
    suspend fun submitOrQueueSale(request: SaleCreateRequest): Result<String> {
        val uuid = request.clientUuid.ifBlank { UUID.randomUUID().toString() }
        val tagged = request.copy(clientUuid = uuid)
        return try {
            val resp = api().createSale(tagged)
            val body = resp.body()
            if (resp.isSuccessful && body?.success == true && body.data != null) {
                Result.success("Invoice ${body.data.invoiceNumber} posted (₹${body.data.grandTotal})")
            } else {
                Result.failure(IllegalStateException(body?.message ?: "Server rejected invoice (${resp.code()})"))
            }
        } catch (io: IOException) {
            db.pendingSyncDao().insert(
                PendingSyncEntity(
                    clientUuid = uuid,
                    opType = "SALE",
                    customerId = tagged.customerId,
                    payloadJson = gson.toJson(tagged),
                    summaryText = "Offline Sale (${tagged.items.size} item(s))",
                    status = SyncState.PENDING
                )
            )
            Result.success("Offline: Sale queued for sync (UUID ${uuid.take(8)})")
        }
    }

    suspend fun submitOrQueueReceipt(customerId: Long, request: ReceiptRequest): Result<String> {
        val uuid = request.clientUuid.ifBlank { UUID.randomUUID().toString() }
        val tagged = request.copy(clientUuid = uuid)
        return try {
            val resp = api().collectPayment(customerId, tagged)
            val body = resp.body()
            if (resp.isSuccessful && body?.success == true) {
                Result.success("Payment ₹${tagged.amount} collected successfully")
            } else {
                Result.failure(IllegalStateException(body?.message ?: "Receipt rejected (${resp.code()})"))
            }
        } catch (io: IOException) {
            db.pendingSyncDao().insert(
                PendingSyncEntity(
                    clientUuid = uuid,
                    opType = "RECEIPT",
                    customerId = customerId,
                    payloadJson = gson.toJson(tagged),
                    summaryText = "Offline Receipt ₹${tagged.amount} (${tagged.paymentMode})",
                    status = SyncState.PENDING
                )
            )
            Result.success("Offline: Payment ₹${tagged.amount} queued for sync")
        }
    }

    suspend fun syncPendingOperations(): Int {
        val dao = db.pendingSyncDao()
        val queue = dao.getQueueable()
        var syncedCount = 0

        for (op in queue) {
            dao.updateStatus(op.clientUuid, SyncState.SYNCHRONIZING, null)
            try {
                if (op.opType == "SALE") {
                    val req = gson.fromJson(op.payloadJson, SaleCreateRequest::class.java)
                    val resp = api().createSale(req)
                    if (resp.isSuccessful && resp.body()?.success == true) {
                        dao.updateStatus(op.clientUuid, SyncState.SYNCHRONIZED, null)
                        syncedCount++
                    } else {
                        val state = if (resp.code() in 400..499) SyncState.CONFLICT else SyncState.FAILED
                        dao.updateStatus(op.clientUuid, state, resp.body()?.message ?: "HTTP ${resp.code()}")
                    }
                } else if (op.opType == "RECEIPT") {
                    val req = gson.fromJson(op.payloadJson, ReceiptRequest::class.java)
                    val resp = api().collectPayment(op.customerId, req)
                    if (resp.isSuccessful && resp.body()?.success == true) {
                        dao.updateStatus(op.clientUuid, SyncState.SYNCHRONIZED, null)
                        syncedCount++
                    } else {
                        val state = if (resp.code() in 400..499) SyncState.CONFLICT else SyncState.FAILED
                        dao.updateStatus(op.clientUuid, state, resp.body()?.message ?: "HTTP ${resp.code()}")
                    }
                }
            } catch (e: Exception) {
                dao.updateStatus(op.clientUuid, SyncState.FAILED, e.message ?: "Network error")
            }
        }
        return syncedCount
    }

    suspend fun clearSyncedQueue() = db.pendingSyncDao().clearSynchronized()
}
