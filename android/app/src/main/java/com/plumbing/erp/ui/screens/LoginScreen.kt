package com.plumbing.erp.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Plumbing
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import com.plumbing.erp.BuildConfig
import com.plumbing.erp.ui.theme.*
import com.plumbing.erp.ui.viewmodel.AppViewModel

@Composable
fun LoginScreen(vm: AppViewModel, onLoginSuccess: () -> Unit) {
    val currentUrl by vm.baseUrl.collectAsState()
    val isLoading by vm.isLoading.collectAsState()

    var identifier by remember { mutableStateOf("owner") }
    var password by remember { mutableStateOf("") }
    var serverUrl by remember(currentUrl) { mutableStateOf(currentUrl.ifBlank { BuildConfig.DEFAULT_BASE_URL }) }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(ErpCanvas)
            .verticalScroll(rememberScrollState())
    ) {
        // Stitch Deep Navy Brand Header
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .background(ErpDeepNavy)
                .padding(horizontal = 24.dp, vertical = 32.dp)
        ) {
            Column {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Surface(
                        color = ErpRoyalBlue,
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.size(42.dp)
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(Icons.Default.Plumbing, contentDescription = null, tint = Color.White)
                        }
                    }
                    Spacer(Modifier.width(12.dp))
                    Column {
                        Text("PlumbingPro", style = MaterialTheme.typography.titleLarge, color = Color.White, fontWeight = FontWeight.Bold)
                        Text("Owner Mobile ERP • INR ₹", style = MaterialTheme.typography.labelSmall, color = Color(0xFFEBF1FF))
                    }
                }
                Spacer(Modifier.height(18.dp))
                Text(
                    "Fast POS Billing, Pipe Inventory & GST Compliance.",
                    style = MaterialTheme.typography.headlineSmall,
                    color = Color.White
                )
            }
        }

        // Stitch White Surface Login Card
        Box(modifier = Modifier.fillMaxWidth().padding(20.dp)) {
            OutlinedCard(
                colors = CardDefaults.outlinedCardColors(containerColor = ErpSurface),
                border = BorderStroke(1.dp, ErpCardBorder),
                shape = RoundedCornerShape(12.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(20.dp)) {
                    Text("Sign in to PlumbingPro", style = MaterialTheme.typography.titleLarge, color = ErpTextPrimary, fontWeight = FontWeight.Bold)
                    Text("Authorized business owner device login", style = MaterialTheme.typography.bodyMedium, color = ErpTextMuted)
                    Spacer(Modifier.height(18.dp))

                    OutlinedTextField(
                        value = serverUrl,
                        onValueChange = { serverUrl = it },
                        label = { Text("Server API URL") },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    Spacer(Modifier.height(12.dp))

                    OutlinedTextField(
                        value = identifier,
                        onValueChange = { identifier = it },
                        label = { Text("Username or Email") },
                        leadingIcon = { Icon(Icons.Default.Person, contentDescription = null) },
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    Spacer(Modifier.height(12.dp))

                    OutlinedTextField(
                        value = password,
                        onValueChange = { password = it },
                        label = { Text("Password") },
                        leadingIcon = { Icon(Icons.Default.Lock, contentDescription = null) },
                        visualTransformation = PasswordVisualTransformation(),
                        modifier = Modifier.fillMaxWidth(),
                        singleLine = true
                    )
                    Spacer(Modifier.height(20.dp))

                    Button(
                        onClick = { vm.login(identifier, password, serverUrl, onLoginSuccess) },
                        enabled = !isLoading && identifier.isNotBlank() && password.isNotBlank(),
                        shape = RoundedCornerShape(8.dp),
                        modifier = Modifier.fillMaxWidth().height(50.dp)
                    ) {
                        if (isLoading) {
                            CircularProgressIndicator(modifier = Modifier.size(22.dp), color = Color.White)
                        } else {
                            Text("Sign In & Authorize Device", fontWeight = FontWeight.SemiBold)
                        }
                    }
                }
            }
        }
    }
}
