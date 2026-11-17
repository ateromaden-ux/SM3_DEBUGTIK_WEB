class AppConfig {
  /// Base URL of the backend API.
  /// Can be overridden at runtime with the `--dart-define=API_BASE_URL=...` flag.
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api',
  );
}

