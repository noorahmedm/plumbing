package com.plumbing.erp.ui.navigation

/**
 * All 16 Owner Android Application Screens
 */
object Routes {
    const val SPLASH = "splash"
    const val LOGIN = "login"
    const val DASHBOARD = "dashboard"
    const val SALES = "sales"
    const val PRODUCT_SEARCH = "product_search"
    const val PRODUCT_DETAIL = "product_detail/{productId}"
    const val INVENTORY = "inventory"
    const val CUSTOMERS = "customers"
    const val CUSTOMER_LEDGER = "customer_ledger/{customerId}"
    const val PAYMENT_COLLECTION = "payment_collection/{customerId}"
    const val PURCHASES = "purchases"
    const val INVOICE_HISTORY = "invoice_history"
    const val REPORTS = "reports"
    const val PRINTER_SETTINGS = "printer_settings"
    const val SYNC_STATUS = "sync_status"
    const val APP_SETTINGS = "app_settings"

    fun productDetail(id: Long) = "product_detail/$id"
    fun customerLedger(id: Long) = "customer_ledger/$id"
    fun paymentCollection(id: Long) = "payment_collection/$id"
}
