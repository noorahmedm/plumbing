package com.plumbing.erp.data.remote

import okhttp3.ResponseBody
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

interface PlumbingApiService {
    @POST("auth/login")
    suspend fun login(@Body request: LoginRequest): Response<ApiResponse<LoginData>>

    @POST("auth/logout")
    suspend fun logout(): Response<ApiResponse<Any?>>

    @GET("dashboard")
    suspend fun dashboard(): Response<ApiResponse<DashboardOverviewDto>>

    @GET("products")
    suspend fun products(@Query("q") query: String = ""): Response<ApiResponse<List<ProductSummaryDto>>>

    @GET("products/{id}")
    suspend fun productDetail(@Path("id") id: Long): Response<ApiResponse<ProductDetailDto>>

    @GET("products/barcode/{code}")
    suspend fun lookupBarcode(@Path("code") barcode: String): Response<ApiResponse<BarcodeLookupDto>>

    @GET("inventory")
    suspend fun inventory(@Query("q") query: String = ""): Response<ApiResponse<InventoryPayloadDto>>

    @GET("customers")
    suspend fun customers(@Query("q") query: String = ""): Response<ApiResponse<List<CustomerDto>>>

    @GET("khata/customers/{id}")
    suspend fun khataStatement(@Path("id") customerId: Long): Response<ApiResponse<KhataStatementDto>>

    @POST("khata/customers/{id}/receipts")
    suspend fun collectPayment(
        @Path("id") customerId: Long,
        @Body request: ReceiptRequest
    ): Response<ApiResponse<Map<String, Any>>>

    @GET("sales")
    suspend fun sales(@Query("q") query: String = ""): Response<ApiResponse<List<SaleSummaryDto>>>

    @POST("sales")
    suspend fun createSale(@Body request: SaleCreateRequest): Response<ApiResponse<SaleSummaryDto>>

    @GET("purchases")
    suspend fun purchases(): Response<ApiResponse<List<PurchaseSummaryDto>>>

    @GET("reports/gst")
    suspend fun gstReport(): Response<ApiResponse<GstReportDto>>

    @GET("accounting/trial-balance")
    suspend fun trialBalance(): Response<ApiResponse<TrialBalanceDto>>

    @GET("documents/invoice/{id}/pdf")
    suspend fun downloadInvoicePdf(@Path("id") saleId: Long): Response<ResponseBody>
}
