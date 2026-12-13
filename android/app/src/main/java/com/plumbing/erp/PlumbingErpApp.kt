package com.plumbing.erp

import android.app.Application
import com.plumbing.erp.data.local.AppDatabase
import com.plumbing.erp.data.local.SessionStore
import com.plumbing.erp.data.repository.ErpRepository
import com.plumbing.erp.hardware.PrinterManager

class PlumbingErpApp : Application() {
    lateinit var sessionStore: SessionStore
        private set
    lateinit var database: AppDatabase
        private set
    lateinit var repository: ErpRepository
        private set
    lateinit var printerManager: PrinterManager
        private set

    override fun onCreate() {
        super.onCreate()
        sessionStore = SessionStore(this)
        database = AppDatabase.getInstance(this)
        repository = ErpRepository(database, sessionStore)
        printerManager = PrinterManager(this)
    }
}
