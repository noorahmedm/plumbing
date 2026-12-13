package com.plumbing.erp.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp

val ErpDeepNavy = Color(0xFF17365D)
val ErpRoyalBlue = Color(0xFF2563EB)
val ErpTeal = Color(0xFF0D9488)
val ErpCanvas = Color(0xFFF5F7FA)
val ErpSurface = Color(0xFFFFFFFF)
val ErpCardBorder = Color(0xFFE2E8F0)
val ErpTextPrimary = Color(0xFF0F172A)
val ErpTextMuted = Color(0xFF64748B)

private val ErpLightColors = lightColorScheme(
    primary = ErpRoyalBlue,
    onPrimary = Color.White,
    secondary = ErpTeal,
    onSecondary = Color.White,
    tertiary = ErpDeepNavy,
    onTertiary = Color.White,
    background = ErpCanvas,
    onBackground = ErpTextPrimary,
    surface = ErpSurface,
    onSurface = ErpTextPrimary,
    onSurfaceVariant = ErpTextMuted,
    surfaceVariant = Color(0xFFEFF4FA),
    outline = ErpCardBorder,
    error = Color(0xFFDC2626),
    onError = Color.White
)

val ErpTypography = Typography(
    headlineSmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 20.sp,
        lineHeight = 28.sp
    ),
    titleLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 18.sp,
        lineHeight = 24.sp
    ),
    titleMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 16.sp,
        lineHeight = 22.sp,
        fontFeatureSettings = "tnum"
    ),
    bodyMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Normal,
        fontSize = 14.sp,
        lineHeight = 20.sp
    ),
    labelMedium = TextStyle(
        fontFamily = FontFamily.Monospace,
        fontWeight = FontWeight.Medium,
        fontSize = 12.sp,
        lineHeight = 16.sp
    ),
    labelSmall = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Medium,
        fontSize = 11.sp,
        lineHeight = 14.sp
    )
)

@Composable
fun PlumbingErpTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = ErpLightColors,
        typography = ErpTypography,
        content = content
    )
}
