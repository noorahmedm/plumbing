package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.plumbing.erp.data.local.PrinterConfig
import com.plumbing.erp.data.local.PrinterTransport
import com.plumbing.erp.ui.viewmodel.AppViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PrinterSettingsScreen(vm: AppViewModel, onBack: () -> Unit) {
    val saved by vm.printerConfig.collectAsState()
    var transport by remember(saved) { mutableStateOf(saved.transport) }
    var btMac by remember(saved) { mutableStateOf(saved.bluetoothMac) }
    var wifiHost by remember(saved) { mutableStateOf(saved.wifiHost) }
    var wifiPort by remember(saved) { mutableStateOf(saved.wifiPort.toString()) }
    var paperWidth by remember(saved) { mutableStateOf(saved.paperWidthMm) }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Printer Settings") },
                navigationIcon = { IconButton(onClick = onBack) { Icon(Icons.AutoMirrored.Filled.ArrowBack, null) } }
            )
        }
    ) { pad ->
        Column(Modifier.fillMaxSize().padding(pad).padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            Text("Select Printer Transport", style = MaterialTheme.typography.titleSmall)
            PrinterTransport.entries.forEach { mode ->
                Row(Modifier.fillMaxWidth()) {
                    RadioButton(selected = transport == mode, onClick = { transport = mode })
                    Text(mode.name.replace('_', ' '), modifier = Modifier.padding(top = 12.dp))
                }
            }

            if (transport == PrinterTransport.BLUETOOTH_ESCPOS) {
                OutlinedTextField(
                    value = btMac,
                    onValueChange = { btMac = it },
                    label = { Text("Bluetooth Printer MAC (e.g. 00:11:22:33:44:55)") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
            }
            if (transport == PrinterTransport.WIFI_TCP_ESCPOS) {
                OutlinedTextField(
                    value = wifiHost,
                    onValueChange = { wifiHost = it },
                    label = { Text("LAN Printer IP Address") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = wifiPort,
                    onValueChange = { wifiPort = it },
                    label = { Text("TCP Port (default 9100)") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
            }

            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                FilterChip(selected = paperWidth == 80, onClick = { paperWidth = 80 }, label = { Text("80mm Thermal") })
                FilterChip(selected = paperWidth == 58, onClick = { paperWidth = 58 }, label = { Text("58mm Thermal") })
            }

            Button(
                onClick = {
                    vm.savePrinterConfig(
                        PrinterConfig(
                            transport = transport,
                            bluetoothMac = btMac,
                            wifiHost = wifiHost,
                            wifiPort = wifiPort.toIntOrNull() ?: 9100,
                            paperWidthMm = paperWidth
                        )
                    )
                },
                modifier = Modifier.fillMaxWidth()
            ) { Text("Save Printer Configuration") }

            OutlinedButton(
                onClick = {
                    vm.printThermalTestOrInvoice("PLUMBING ERP PRINTER TEST\nTransport: ${transport.name}\nStatus: OK\n")
                },
                modifier = Modifier.fillMaxWidth()
            ) { Text("Print Test Receipt") }
        }
    }
}
