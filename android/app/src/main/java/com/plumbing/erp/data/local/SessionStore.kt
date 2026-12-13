package com.plumbing.erp.data.local

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import com.plumbing.erp.BuildConfig
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import java.util.UUID

private val Context.dataStore by preferencesDataStore(name = "plumbing_erp_prefs")

enum class PrinterTransport {
    ANDROID_PRINT,
    BLUETOOTH_ESCPOS,
    WIFI_TCP_ESCPOS,
    USB_ESCPOS
}

data class PrinterConfig(
    val transport: PrinterTransport = PrinterTransport.ANDROID_PRINT,
    val bluetoothMac: String = "",
    val wifiHost: String = "192.168.1.100",
    val wifiPort: Int = 9100,
    val paperWidthMm: Int = 80
)

class SessionStore(private val context: Context) {
    companion object {
        private val KEY_TOKEN = stringPreferencesKey("auth_token")
        private val KEY_OWNER_NAME = stringPreferencesKey("owner_name")
        private val KEY_BUSINESS_NAME = stringPreferencesKey("business_name")
        private val KEY_DEVICE_UUID = stringPreferencesKey("device_uuid")
        private val KEY_BASE_URL = stringPreferencesKey("base_url")
        private val KEY_PRINTER_TRANSPORT = stringPreferencesKey("printer_transport")
        private val KEY_BT_MAC = stringPreferencesKey("printer_bt_mac")
        private val KEY_WIFI_HOST = stringPreferencesKey("printer_wifi_host")
        private val KEY_WIFI_PORT = stringPreferencesKey("printer_wifi_port")
        private val KEY_PAPER_WIDTH = stringPreferencesKey("printer_paper_width")
    }

    val tokenFlow: Flow<String?> = context.dataStore.data.map { it[KEY_TOKEN] }
    val ownerNameFlow: Flow<String> = context.dataStore.data.map { it[KEY_OWNER_NAME] ?: "Owner" }
    val businessNameFlow: Flow<String> = context.dataStore.data.map { it[KEY_BUSINESS_NAME] ?: "Plumbing ERP" }
    val baseUrlFlow: Flow<String> = context.dataStore.data.map { it[KEY_BASE_URL] ?: BuildConfig.DEFAULT_BASE_URL }

    val printerConfigFlow: Flow<PrinterConfig> = context.dataStore.data.map { prefs ->
        val transport = runCatching {
            PrinterTransport.valueOf(prefs[KEY_PRINTER_TRANSPORT] ?: PrinterTransport.ANDROID_PRINT.name)
        }.getOrDefault(PrinterTransport.ANDROID_PRINT)

        PrinterConfig(
            transport = transport,
            bluetoothMac = prefs[KEY_BT_MAC] ?: "",
            wifiHost = prefs[KEY_WIFI_HOST] ?: "192.168.1.100",
            wifiPort = (prefs[KEY_WIFI_PORT] ?: "9100").toIntOrNull() ?: 9100,
            paperWidthMm = (prefs[KEY_PAPER_WIDTH] ?: "80").toIntOrNull() ?: 80
        )
    }

    suspend fun getOrCreateDeviceUuid(): String {
        val current = context.dataStore.data.map { it[KEY_DEVICE_UUID] }.first()
        if (!current.isNullOrBlank()) return current
        val generated = UUID.randomUUID().toString()
        context.dataStore.edit { it[KEY_DEVICE_UUID] = generated }
        return generated
    }

    suspend fun getBaseUrl(): String = baseUrlFlow.first()

    suspend fun getToken(): String? = tokenFlow.first()

    suspend fun saveSession(token: String, ownerName: String, businessName: String) {
        context.dataStore.edit {
            it[KEY_TOKEN] = token
            it[KEY_OWNER_NAME] = ownerName
            it[KEY_BUSINESS_NAME] = businessName
        }
    }

    suspend fun saveBaseUrl(url: String) {
        val clean = if (url.endsWith("/")) url else "$url/"
        context.dataStore.edit { it[KEY_BASE_URL] = clean }
    }

    suspend fun savePrinterConfig(cfg: PrinterConfig) {
        context.dataStore.edit {
            it[KEY_PRINTER_TRANSPORT] = cfg.transport.name
            it[KEY_BT_MAC] = cfg.bluetoothMac
            it[KEY_WIFI_HOST] = cfg.wifiHost
            it[KEY_WIFI_PORT] = cfg.wifiPort.toString()
            it[KEY_PAPER_WIDTH] = cfg.paperWidthMm.toString()
        }
    }

    suspend fun clearSession() {
        context.dataStore.edit {
            it.remove(KEY_TOKEN)
            it.remove(KEY_OWNER_NAME)
        }
    }
}
