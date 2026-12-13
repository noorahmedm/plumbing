package com.plumbing.erp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import com.plumbing.erp.BuildConfig
import com.plumbing.erp.ui.viewmodel.AppViewModel

@Composable
fun LoginScreen(vm: AppViewModel, onLoginSuccess: () -> Unit) {
    val currentUrl by vm.baseUrl.collectAsState()
    val isLoading by vm.isLoading.collectAsState()

    var identifier by remember { mutableStateOf("owner") }
    var password by remember { mutableStateOf("") }
    var serverUrl by remember(currentUrl) { mutableStateOf(currentUrl.ifBlank { BuildConfig.DEFAULT_BASE_URL }) }

    Column(
        modifier = Modifier.fillMaxSize().padding(24.dp),
        verticalArrangement = Arrangement.Center,
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Text("Owner Sign In", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold)
        Text("Authorized Business Owner Access Only", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.height(24.dp))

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
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        Spacer(Modifier.height(12.dp))

        OutlinedTextField(
            value = password,
            onValueChange = { password = it },
            label = { Text("Password") },
            visualTransformation = PasswordVisualTransformation(),
            modifier = Modifier.fillMaxWidth(),
            singleLine = true
        )
        Spacer(Modifier.height(20.dp))

        Button(
            onClick = { vm.login(identifier, password, serverUrl, onLoginSuccess) },
            enabled = !isLoading && identifier.isNotBlank() && password.isNotBlank(),
            modifier = Modifier.fillMaxWidth().height(50.dp)
        ) {
            if (isLoading) {
                CircularProgressIndicator(modifier = Modifier.size(22.dp), color = MaterialTheme.colorScheme.onPrimary)
            } else {
                Text("Sign In & Authorize Device")
            }
        }
    }
}
