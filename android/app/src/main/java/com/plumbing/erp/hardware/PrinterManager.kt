package com.plumbing.erp.hardware

import android.annotation.SuppressLint
import android.bluetooth.BluetoothManager
import android.content.Context
import android.hardware.usb.UsbConstants
import android.hardware.usb.UsbManager
import android.os.Bundle
import android.os.CancellationSignal
import android.os.ParcelFileDescriptor
import android.print.PageRange
import android.print.PrintAttributes
import android.print.PrintDocumentAdapter
import android.print.PrintDocumentInfo
import android.print.PrintManager
import com.plumbing.erp.data.local.PrinterConfig
import com.plumbing.erp.data.local.PrinterTransport
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.io.FileOutputStream
import java.net.InetSocketAddress
import java.net.Socket
import java.util.UUID

/**
 * Multi-transport Native Printing Engine:
 * - Android Print Framework (PDF)
 * - Bluetooth SPP ESC/POS Thermal (58mm / 80mm)
 * - Wi-Fi / LAN TCP Socket Port 9100 ESC/POS
 * - USB OTG ESC/POS Bulk Endpoint
 */
class PrinterManager(private val context: Context) {

    fun printPdfViaAndroidFramework(jobName: String, pdfBytes: ByteArray) {
        val printManager = context.getSystemService(Context.PRINT_SERVICE) as PrintManager
        val adapter = object : PrintDocumentAdapter() {
            override fun onLayout(
                oldAttributes: PrintAttributes?,
                newAttributes: PrintAttributes?,
                cancellationSignal: CancellationSignal?,
                callback: LayoutResultCallback,
                extras: Bundle?
            ) {
                if (cancellationSignal?.isCanceled == true) {
                    callback.onLayoutCancelled()
                    return
                }
                val info = PrintDocumentInfo.Builder("$jobName.pdf")
                    .setContentType(PrintDocumentInfo.CONTENT_TYPE_DOCUMENT)
                    .setPageCount(PrintDocumentInfo.PAGE_COUNT_UNKNOWN)
                    .build()
                callback.onLayoutFinished(info, true)
            }

            override fun onWrite(
                pages: Array<out PageRange>,
                destination: ParcelFileDescriptor,
                cancellationSignal: CancellationSignal?,
                callback: WriteResultCallback
            ) {
                runCatching {
                    FileOutputStream(destination.fileDescriptor).use { out ->
                        out.write(pdfBytes)
                    }
                    callback.onWriteFinished(arrayOf(PageRange.ALL_PAGES))
                }.onFailure {
                    callback.onWriteFailed(it.message)
                }
            }
        }
        printManager.print(jobName, adapter, PrintAttributes.Builder().build())
    }

    suspend fun printReceiptText(config: PrinterConfig, receiptText: String): Result<String> = withContext(Dispatchers.IO) {
        val escPosBytes = buildEscPosPayload(receiptText)
        when (config.transport) {
            PrinterTransport.BLUETOOTH_ESCPOS -> sendBluetooth(config.bluetoothMac, escPosBytes)
            PrinterTransport.WIFI_TCP_ESCPOS -> sendWifiTcp(config.wifiHost, config.wifiPort, escPosBytes)
            PrinterTransport.USB_ESCPOS -> sendUsb(escPosBytes)
            PrinterTransport.ANDROID_PRINT -> Result.failure(IllegalStateException("Select PDF download for Android Print Framework, or choose Thermal transport."))
        }
    }

    private fun buildEscPosPayload(text: String): ByteArray {
        val init = byteArrayOf(0x1B, 0x40) // ESC @ Initialize
        val cut = byteArrayOf(0x0A, 0x0A, 0x0A, 0x1D, 0x56, 0x00) // Feed + Cut
        return init + text.toByteArray(Charsets.US_ASCII) + cut
    }

    @SuppressLint("MissingPermission")
    private fun sendBluetooth(mac: String, data: ByteArray): Result<String> = runCatching {
        if (mac.isBlank()) throw IllegalArgumentException("Bluetooth MAC address is required")
        val btManager = context.getSystemService(Context.BLUETOOTH_SERVICE) as BluetoothManager
        val adapter = btManager.adapter ?: throw IllegalStateException("Bluetooth unavailable")
        val device = adapter.getRemoteDevice(mac.trim())
        val sppUuid = UUID.fromString("00001101-0000-1000-8000-00805F9B34FB")
        device.createRfcommSocketToServiceRecord(sppUuid).use { socket ->
            socket.connect()
            socket.outputStream.write(data)
            socket.outputStream.flush()
        }
        "Printed via Bluetooth ($mac)"
    }

    private fun sendWifiTcp(host: String, port: Int, data: ByteArray): Result<String> = runCatching {
        Socket().use { socket ->
            socket.connect(InetSocketAddress(host.trim(), port), 4000)
            socket.getOutputStream().write(data)
            socket.getOutputStream().flush()
        }
        "Printed via Wi-Fi/LAN ($host:$port)"
    }

    private fun sendUsb(data: ByteArray): Result<String> = runCatching {
        val usbManager = context.getSystemService(Context.USB_SERVICE) as UsbManager
        val device = usbManager.deviceList.values.firstOrNull()
            ?: throw IllegalStateException("No USB thermal printer connected")
        if (!usbManager.hasPermission(device)) {
            throw IllegalStateException("USB printer permission not granted")
        }
        val intf = device.getInterface(0)
        val endpoint = (0 until intf.endpointCount)
            .map { intf.getEndpoint(it) }
            .firstOrNull { it.direction == UsbConstants.USB_DIR_OUT }
            ?: throw IllegalStateException("No USB OUT endpoint found")

        val conn = usbManager.openDevice(device) ?: throw IllegalStateException("Failed to open USB device")
        try {
            conn.claimInterface(intf, true)
            conn.bulkTransfer(endpoint, data, data.size, 4000)
        } finally {
            conn.close()
        }
        "Printed via USB (${device.deviceName})"
    }
}
