package com.plumbing.erp.data.remote

import com.google.gson.annotations.SerializedName

data class ApiResponse<T>(
    val success: Boolean,
    val message: String,
    val data: T?
)

data class LoginRequest(
    val identifier: String,
    val password: String,
    @SerializedName("device_uuid") val deviceUuid: String,
    @SerializedName("device_name") val deviceName: String,
    @SerializedName("device_model") val deviceModel: String,
    @SerializedName("app_version") val appVersion: String = "1.0.0"
)

data class LoginData(
    val token: String,
    @SerializedName("expires_at") val expiresAt: String,
    val user: UserDto
)

data class UserDto(
    val id: Long,
    @SerializedName("full_name") val fullName: String,
    val username: String,
    val email: String,
    @SerializedName("role_name") val roleName: String?,
    @SerializedName("is_owner") val isOwner: Int
)

data class BusinessDto(
    val id: Long,
    val name: String,
    val gstin: String?,
    @SerializedName("state_name") val stateName: String,
    @SerializedName("state_code") val stateCode: String,
    val phone: String?
)

data class DashboardOverviewDto(
    val business: BusinessDto?,
    val kpis: DashboardKpisDto
)

data class DashboardKpisDto(
    @SerializedName("today_sales") val todaySales: String = "0.00",
    @SerializedName("today_purchases") val todayPurchases: String = "0.00",
    @SerializedName("today_collections") val todayCollections: String = "0.00",
    @SerializedName("today_expenses") val todayExpenses: String = "0.00",
    @SerializedName("gross_profit") val grossProfit: String = "0.00",
    @SerializedName("net_profit") val netProfit: String = "0.00",
    @SerializedName("customer_outstanding") val customerOutstanding: String = "0.00",
    @SerializedName("supplier_outstanding") val supplierOutstanding: String = "0.00",
    @SerializedName("stock_valuation") val stockValuation: String = "0.00",
    @SerializedName("cash_balance") val cashBalance: String = "0.00",
    @SerializedName("bank_balance") val bankBalance: String = "0.00"
)

data class ProductSummaryDto(
    val id: Long,
    val name: String,
    @SerializedName("category_name") val categoryName: String,
    @SerializedName("brand_name") val brandName: String?,
    @SerializedName("base_unit_id") val baseUnitId: Long,
    @SerializedName("base_unit_code") val baseUnitCode: String,
    @SerializedName("gst_rate") val gstRate: String,
    @SerializedName("primary_sku") val primarySku: String?,
    @SerializedName("primary_retail_price") val primaryRetailPrice: String?,
    @SerializedName("primary_wholesale_price") val primaryWholesalePrice: String?,
    @SerializedName("is_cuttable_pipe") val isCuttablePipe: Int,
    @SerializedName("standard_length") val standardLength: String?
)

data class ProductDetailDto(
    val id: Long,
    val name: String,
    @SerializedName("category_name") val categoryName: String,
    @SerializedName("brand_name") val brandName: String?,
    @SerializedName("hsn_code") val hsnCode: String?,
    @SerializedName("base_unit_id") val baseUnitId: Long,
    @SerializedName("base_unit_code") val baseUnitCode: String,
    @SerializedName("gst_rate") val gstRate: String,
    @SerializedName("is_cuttable_pipe") val isCuttablePipe: Int,
    @SerializedName("standard_length") val standardLength: String?,
    val variants: List<VariantDto>,
    val units: List<ProductUnitDto>
)

data class VariantDto(
    val id: Long,
    val sku: String,
    @SerializedName("variant_name") val variantName: String,
    val size: String?,
    @SerializedName("retail_price") val retailPrice: String,
    @SerializedName("wholesale_price") val wholesalePrice: String,
    @SerializedName("min_selling_price") val minSellingPrice: String,
    val mrp: String
)

data class ProductUnitDto(
    @SerializedName("unit_id") val unitId: Long,
    @SerializedName("unit_code") val unitCode: String,
    @SerializedName("unit_name") val unitName: String,
    @SerializedName("conversion_factor") val conversionFactor: String
)

data class BarcodeLookupDto(
    val id: Long, // variant_id
    @SerializedName("product_id") val productId: Long,
    @SerializedName("product_name") val productName: String,
    val sku: String,
    @SerializedName("variant_name") val variantName: String,
    @SerializedName("base_unit_id") val baseUnitId: Long,
    @SerializedName("base_unit_code") val baseUnitCode: String,
    @SerializedName("retail_price") val retailPrice: String,
    @SerializedName("wholesale_price") val wholesalePrice: String,
    @SerializedName("gst_rate") val gstRate: String
)

data class InventoryPayloadDto(
    val items: List<InventoryItemDto>
)

data class InventoryItemDto(
    @SerializedName("variant_id") val variantId: Long,
    @SerializedName("product_id") val productId: Long,
    val sku: String,
    @SerializedName("product_name") val productName: String,
    @SerializedName("variant_name") val variantName: String,
    @SerializedName("base_unit_id") val baseUnitId: Long,
    @SerializedName("base_unit_code") val baseUnitCode: String,
    @SerializedName("total_qty") val totalQty: String,
    @SerializedName("reorder_level") val reorderLevel: String,
    @SerializedName("stock_value") val stockValue: String,
    @SerializedName("is_cuttable_pipe") val isCuttablePipe: Int,
    @SerializedName("whole_pipes") val wholePipes: Int,
    @SerializedName("cut_remnants_count") val cutRemnantsCount: Int
)

data class CustomerDto(
    val id: Long,
    val name: String,
    @SerializedName("customer_type") val customerType: String,
    val phone: String?,
    val gstin: String?,
    @SerializedName("state_name") val stateName: String,
    @SerializedName("state_code") val stateCode: String,
    @SerializedName("credit_limit") val creditLimit: String,
    @SerializedName("outstanding_balance") val outstandingBalance: String
)

data class KhataStatementDto(
    val customer: CustomerDto,
    @SerializedName("outstanding_balance") val outstandingBalance: String,
    val entries: List<KhataEntryDto>
)

data class KhataEntryDto(
    @SerializedName("entry_type") val entryType: String,
    @SerializedName("txn_date") val txnDate: String,
    @SerializedName("doc_number") val docNumber: String,
    @SerializedName("ref_note") val refNote: String,
    val debit: String,
    val credit: String,
    @SerializedName("running_balance") val runningBalance: String
)

data class SaleCreateRequest(
    @SerializedName("customer_id") val customerId: Long,
    @SerializedName("warehouse_id") val warehouseId: Long = 1,
    @SerializedName("invoice_date") val invoiceDate: String,
    @SerializedName("price_tier") val priceTier: String = "retail",
    @SerializedName("is_gst") val isGst: Int = 1,
    @SerializedName("client_uuid") val clientUuid: String,
    val items: List<SaleItemReq>,
    val payments: List<SalePaymentReq>
)

data class SaleItemReq(
    @SerializedName("variant_id") val variantId: Long,
    @SerializedName("unit_id") val unitId: Long,
    val qty: String
)

data class SalePaymentReq(
    @SerializedName("payment_mode") val paymentMode: String,
    val amount: String
)

data class SaleSummaryDto(
    val id: Long,
    @SerializedName("invoice_number") val invoiceNumber: String,
    @SerializedName("invoice_date") val invoiceDate: String,
    @SerializedName("customer_name") val customerName: String?,
    @SerializedName("grand_total") val grandTotal: String,
    @SerializedName("paid_amount") val paidAmount: String,
    @SerializedName("balance_due") val balanceDue: String,
    @SerializedName("payment_status") val paymentStatus: String,
    val status: String
)

data class ReceiptRequest(
    val amount: String,
    @SerializedName("payment_mode") val paymentMode: String,
    @SerializedName("receipt_date") val receiptDate: String,
    @SerializedName("reference_no") val referenceNo: String?,
    @SerializedName("client_uuid") val clientUuid: String,
    val notes: String? = "Collected via Android Owner App"
)

data class PurchaseSummaryDto(
    val id: Long,
    @SerializedName("purchase_number") val purchaseNumber: String,
    @SerializedName("purchase_date") val purchaseDate: String,
    @SerializedName("supplier_name") val supplierName: String,
    @SerializedName("grand_total") val grandTotal: String,
    @SerializedName("balance_due") val balanceDue: String,
    @SerializedName("payment_status") val paymentStatus: String
)

data class GstReportDto(
    val gstr3b: Gstr3bDto
)

data class Gstr3bDto(
    @SerializedName("outward_taxable") val outwardTaxable: String = "0.00",
    @SerializedName("total_output_tax") val totalOutputTax: String = "0.00",
    @SerializedName("total_itc") val totalItc: String = "0.00",
    @SerializedName("net_gst_payable") val netGstPayable: String = "0.00"
)

data class TrialBalanceDto(
    @SerializedName("total_debit") val totalDebit: String = "0.00",
    @SerializedName("total_credit") val totalCredit: String = "0.00",
    @SerializedName("is_balanced") val isBalanced: Boolean = true
)
