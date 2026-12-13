package com.plumbing.erp.data.remote

import com.plumbing.erp.data.local.SessionStore
import kotlinx.coroutines.runBlocking
import okhttp3.Interceptor
import okhttp3.Response

class AuthInterceptor(private val sessionStore: SessionStore) : Interceptor {
    override fun intercept(chain: Interceptor.Chain): Response {
        val token = runBlocking { sessionStore.getToken() }
        val reqBuilder = chain.request().newBuilder()
            .header("Accept", "application/json")
        if (!token.isNullOrBlank()) {
            reqBuilder.header("Authorization", "Bearer $token")
        }
        val response = chain.proceed(reqBuilder.build())
        if (response.code == 401 && !chain.request().url.encodedPath.endsWith("/auth/login")) {
            runBlocking { sessionStore.clearSession() }
        }
        return response
    }
}
