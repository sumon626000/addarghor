import 'package:flutter/material.dart';

abstract final class AppColors {
  static const brown = Color(0xFF5A1A0A);
  static const red = Color(0xFFC8100A);
  static const orange = Color(0xFFE8420C);
  static const green = Color(0xFF4E8A2E);
  static const cream = Color(0xFFFDF4DC);
  static const background = Color(0xFFFFFDF8);
  static const border = Color(0xFFEBD9B8);
  static const ink = Color(0xFF2B1A12);
  static const muted = Color(0xFF6B5B50);
  static const disabled = Color(0xFFB8AA9C);
  static const ownMessage = Color(0xFFFBE3D6);
  static const white = Color(0xFFFFFFFF);
  static const onOrange = Color(0xFF1B0C06);
  static const successSurface = Color(0xFFEBF3E4);
  static const successInk = Color(0xFF315820);
  static const skeleton = Color(0xFFF1E3D3);
  static const readerNight = Color(0xFF24211E);
  static const readerSepia = Color(0xFFF3DFB4);
  static const darkBackground = Color(0xFF201710);
  static const darkSurface = Color(0xFF302219);
  static const darkAccent = Color(0xFFFFAE84);
  static const transparent = Color(0x00000000);
}

abstract final class AppSpace {
  static const xs = 4.0;
  static const sm = 8.0;
  static const md = 12.0;
  static const lg = 16.0;
  static const xl = 24.0;
  static const xxl = 32.0;
  static const padding = EdgeInsets.all(lg);
}

abstract final class AppMetrics {
  static const cardRadius = 14.0;
  static const controlRadius = 12.0;
  static const bubbleRadius = 16.0;
  static const button = 52.0;
  static const touch = 48.0;
  static const chip = 36.0;
  static const navigation = 64.0;
  static const avatarSmall = 32.0;
  static const avatarStandard = 40.0;
  static const avatarLarge = 56.0;
  static const avatarProfile = 96.0;
  static const qr = 112.0;
  static const bubbleFraction = 0.78;
  static const motion = Duration(milliseconds: 240);
}

abstract final class AppType {
  static const font = 'Hind Siliguri';
  static const timestamp = TextStyle(fontSize: 11, height: 1.5);
  static const small = TextStyle(fontSize: 14, height: 1.5);
  static const body = TextStyle(fontSize: 16, height: 1.5);
  static const section = TextStyle(
    fontSize: 18,
    height: 1.5,
    fontWeight: FontWeight.w600,
  );
  static const title = TextStyle(
    fontSize: 22,
    height: 1.5,
    fontWeight: FontWeight.w600,
  );
  static const display = TextStyle(
    fontSize: 28,
    height: 1.5,
    fontWeight: FontWeight.w600,
  );
}

abstract final class AppTheme {
  static ThemeData dark() {
    final lightTheme = light();
    final colors = ColorScheme.fromSeed(
      seedColor: AppColors.brown,
      brightness: Brightness.dark,
      primary: AppColors.darkAccent,
      onPrimary: AppColors.onOrange,
      surface: AppColors.darkBackground,
      onSurface: AppColors.cream,
      surfaceContainerLow: AppColors.darkSurface,
    );
    return lightTheme.copyWith(
      colorScheme: colors,
      scaffoldBackgroundColor: colors.surface,
      textTheme: lightTheme.textTheme.apply(
        bodyColor: colors.onSurface,
        displayColor: colors.onSurface,
      ),
      inputDecorationTheme: lightTheme.inputDecorationTheme.copyWith(
        fillColor: colors.surfaceContainerLow,
      ),
    );
  }

  static ThemeData light() {
    final scheme = ColorScheme.fromSeed(
      seedColor: AppColors.brown,
      primary: AppColors.brown,
      onPrimary: AppColors.cream,
      secondary: AppColors.orange,
      onSecondary: AppColors.onOrange,
      error: AppColors.red,
      onError: AppColors.white,
      surface: AppColors.background,
      surfaceContainerLow: AppColors.cream,
      onSurface: AppColors.ink,
      outline: AppColors.muted,
      outlineVariant: AppColors.border,
    );

    return ThemeData(
      colorScheme: scheme,
      scaffoldBackgroundColor: AppColors.background,
      fontFamily: AppType.font,
      textTheme: const TextTheme(
        bodyLarge: AppType.body,
        bodyMedium: AppType.body,
        bodySmall: AppType.small,
        labelLarge: AppType.body,
        labelMedium: AppType.small,
        labelSmall: AppType.small,
        titleSmall: AppType.body,
        titleMedium: AppType.section,
        titleLarge: AppType.title,
        headlineSmall: AppType.display,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: AppColors.brown,
        foregroundColor: AppColors.cream,
        titleTextStyle: TextStyle(
          fontFamily: AppType.font,
          fontSize: 22,
          height: 1.5,
          fontWeight: FontWeight.w600,
          color: AppColors.cream,
        ),
      ),
      snackBarTheme: const SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.white,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: AppSpace.lg,
          vertical: AppSpace.md,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppMetrics.controlRadius),
        ),
      ),
    );
  }
}
