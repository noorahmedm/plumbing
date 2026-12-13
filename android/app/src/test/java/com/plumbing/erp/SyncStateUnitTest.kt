package com.plumbing.erp

import com.plumbing.erp.data.local.SyncState
import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test
import java.util.UUID

class SyncStateUnitTest {
    @Test
    fun syncStatesMatchSpecification() {
        val states = setOf(
            SyncState.PENDING,
            SyncState.SYNCHRONIZING,
            SyncState.SYNCHRONIZED,
            SyncState.FAILED,
            SyncState.CONFLICT
        )
        assertEquals(5, states.size)
        assertTrue(states.contains("PENDING"))
        assertTrue(states.contains("CONFLICT"))
    }

    @Test
    fun clientUuidIsUnique() {
        val a = UUID.randomUUID().toString()
        val b = UUID.randomUUID().toString()
        assertTrue(a != b && a.length == 36)
    }
}
