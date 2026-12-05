import 'package:flutter/material.dart';
import 'adda_tokens.dart';
ThemeData addaTheme(Brightness brightness) {
 final dark = brightness == Brightness.dark;
 final scheme = ColorScheme.fromSeed(seedColor: AddaTokens.lightPrimary, brightness: brightness).copyWith(primary: dark ? AddaTokens.darkPrimary : AddaTokens.lightPrimary, onPrimary: dark ? AddaTokens.darkOnPrimary : AddaTokens.lightOnPrimary, surface: dark ? AddaTokens.darkSurface : AddaTokens.lightSurface, onSurface: dark ? AddaTokens.darkText : AddaTokens.lightText);
 return ThemeData(useMaterial3: true, colorScheme: scheme, scaffoldBackgroundColor: dark ? AddaTokens.darkBackground : AddaTokens.lightBackground, filledButtonTheme: FilledButtonThemeData(style: FilledButton.styleFrom(minimumSize: const Size(48,48), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)))), inputDecorationTheme: InputDecorationTheme(border: OutlineInputBorder(borderRadius: BorderRadius.circular(12))), textTheme: const TextTheme(bodyMedium: TextStyle(fontSize: 16)));
}
