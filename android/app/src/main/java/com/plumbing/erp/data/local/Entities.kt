package com.plumbing.erp.data.local

import androidx.room.Entity
import androidx.room.PrimaryKey

object SyncState {
    const val PENDING = "PENDING"
    const val SYNCHRONIZING = "SYNCHRONIZING"
    const val SYNCHRONIZED = "SYNCHRONIZED"
    const val FAILED = "FAILED"
    const val CONFLICT = "CONFLICT"
}

@Entity(tableName = "cached_products")
data class ProductEntity(
    @PrimaryKey val id: Long,
    val name: String,
    val primarySku: String,
    val categoryName: String,
    val brandName: String,
    val baseUnitCode: String,
    val baseUnitId: Long,
    val gstRate: String,
    val retailPrice: String,
    val wholesalePrice: String,
    val isCuttablePipe: Boolean,
    val standardLength: String?,
    val updatedAtMillis: Long
)

@Entity(tableName = "cached_customers")
data class CustomerEntity(
    @PrimaryKey val id: Long,
    val name: String,
    val customerType: String,
    val phone: String?,
    val gstin: String?,
    val stateName: String,
    val stateCode: String,
    val creditLimit: String,
    val outstandingBalance: String,
    val updatedAtMillis: Long
)

@Entity(tableName = "pending_sync_ops")
data class PendingSyncEntity(
    @PrimaryKey val clientUuid: String,
    val opType: String, // "SALE" or "RECEIPT"
    val customerId: Long,
    val payloadJson: String,
    val summaryText: String,
    val status: String = SyncState.PENDING,
    val attempts: Int = 0,
    val lastError: String? = null,
    val createdAtMillis: Long = System.currentTimeMillis(),
    val updatedAtMillis: Long = System.currentTimeMillis()
)
