package com.plumbing.erp.data.remote

import com.plumbing.erp.data.local.SessionStore
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object RetrofitClient {
    @Volatile
    private var cachedUrl: String? = null

    @Volatile
    private var cachedApi: PlumbingApiService? = null

    fun create(baseUrl: String, sessionStore: SessionStore): PlumbingApiService {
        val cleanUrl = if (baseUrl.endsWith("/")) baseUrl else "$baseUrl/"
        if (cachedUrl == cleanUrl && cachedApi != null) {
            return cachedApi!!
        }

        val logger = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BASIC
        }
        val okHttp = OkHttpClient.Builder()
            .addInterceptor(AuthInterceptor(sessionStore))
            .addInterceptor(logger)
            .connectTimeout(20, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .build()

        val api = Retrofit.Builder()
            .baseUrl(cleanUrl)
            .client(okHttp)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(PlumbingApiService::class.java)

        cachedUrl = cleanUrl
        cachedApi = api
        return api
    }
}
