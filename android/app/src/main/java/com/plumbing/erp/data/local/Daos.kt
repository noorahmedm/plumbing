package com.plumbing.erp.data.local

import androidx.room.Dao
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import kotlinx.coroutines.flow.Flow

@Dao
interface ProductDao {
    @Query("SELECT * FROM cached_products ORDER BY name ASC")
    fun observeAll(): Flow<List<ProductEntity>>

    @Query("SELECT * FROM cached_products WHERE name LIKE '%' || :q || '%' OR primarySku LIKE '%' || :q || '%' ORDER BY name ASC")
    suspend fun search(q: String): List<ProductEntity>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun upsertAll(items: List<ProductEntity>)
}

@Dao
interface CustomerDao {
    @Query("SELECT * FROM cached_customers ORDER BY name ASC")
    fun observeAll(): Flow<List<CustomerEntity>>

    @Query("SELECT * FROM cached_customers WHERE name LIKE '%' || :q || '%' OR IFNULL(phone,'') LIKE '%' || :q || '%' ORDER BY name ASC")
    suspend fun search(q: String): List<CustomerEntity>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun upsertAll(items: List<CustomerEntity>)
}

@Dao
interface PendingSyncDao {
    @Query("SELECT * FROM pending_sync_ops ORDER BY createdAtMillis DESC")
    fun observeAll(): Flow<List<PendingSyncEntity>>

    @Query("SELECT * FROM pending_sync_ops WHERE status IN ('PENDING', 'FAILED') ORDER BY createdAtMillis ASC")
    suspend fun getQueueable(): List<PendingSyncEntity>

    @Insert(onConflict = OnConflictStrategy.IGNORE)
    suspend fun insert(op: PendingSyncEntity)

    @Query("UPDATE pending_sync_ops SET status = :status, attempts = attempts + 1, lastError = :err, updatedAtMillis = :now WHERE clientUuid = :uuid")
    suspend fun updateStatus(uuid: String, status: String, err: String?, now: Long = System.currentTimeMillis())

    @Query("DELETE FROM pending_sync_ops WHERE status = 'SYNCHRONIZED'")
    suspend fun clearSynchronized()
}
