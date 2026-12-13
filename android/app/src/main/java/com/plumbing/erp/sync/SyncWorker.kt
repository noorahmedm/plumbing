package com.plumbing.erp.sync

import android.content.Context
import androidx.work.Constraints
import androidx.work.CoroutineWorker
import androidx.work.ExistingWorkPolicy
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.WorkerParameters
import com.plumbing.erp.data.local.AppDatabase
import com.plumbing.erp.data.local.SessionStore
import com.plumbing.erp.data.repository.ErpRepository

class SyncWorker(
    appContext: Context,
    params: WorkerParameters
) : CoroutineWorker(appContext, params) {

    override suspend fun doWork(): Result {
        val repo = ErpRepository(
            AppDatabase.getInstance(applicationContext),
            SessionStore(applicationContext)
        )
        return try {
            repo.syncPendingOperations()
            repo.refreshProducts()
            repo.refreshCustomers()
            Result.success()
        } catch (_: Exception) {
            Result.retry()
        }
    }

    companion object {
        fun enqueueNow(context: Context) {
            val constraints = Constraints.Builder()
                .setRequiredNetworkType(NetworkType.CONNECTED)
                .build()
            val req = OneTimeWorkRequestBuilder<SyncWorker>()
                .setConstraints(constraints)
                .build()
            WorkManager.getInstance(context)
                .enqueueUniqueWork("plumbing_erp_sync", ExistingWorkPolicy.REPLACE, req)
        }
    }
}
