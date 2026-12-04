<?php
/**
 * Production-safe WordPress configuration.
 *
 * Copy this file to wp-config.php and provide every required value through
 * environment variables. Never commit wp-config.php or a populated .env file.
 */

function vanregen_env($key, $default = null) {
    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }

    return array_key_exists($key, $_ENV) ? $_ENV[$key] : $default;
}

function vanregen_required_env($key) {
    $value = vanregen_env($key);
    if ($value === null || $value === '') {
        throw new RuntimeException("Missing required environment variable: {$key}");
    }
    return $value;
}

function vanregen_env_bool($key, $default = false) {
    $value = vanregen_env($key);
    if ($value === null || $value === '') {
        return $default;
    }
    return filter_var($value, FILTER_VALIDATE_BOOLEAN);
}

define('DB_NAME', vanregen_required_env('DB_NAME'));
define('DB_USER', vanregen_required_env('DB_USER'));
define('DB_PASSWORD', vanregen_env('DB_PASSWORD', ''));
define('DB_HOST', vanregen_env('DB_HOST', 'localhost'));
define('DB_CHARSET', vanregen_env('DB_CHARSET', 'utf8mb4'));
define('DB_COLLATE', vanregen_env('DB_COLLATE', ''));

define('AUTH_KEY', vanregen_required_env('AUTH_KEY'));
define('SECURE_AUTH_KEY', vanregen_required_env('SECURE_AUTH_KEY'));
define('LOGGED_IN_KEY', vanregen_required_env('LOGGED_IN_KEY'));
define('NONCE_KEY', vanregen_required_env('NONCE_KEY'));
define('AUTH_SALT', vanregen_required_env('AUTH_SALT'));
define('SECURE_AUTH_SALT', vanregen_required_env('SECURE_AUTH_SALT'));
define('LOGGED_IN_SALT', vanregen_required_env('LOGGED_IN_SALT'));
define('NONCE_SALT', vanregen_required_env('NONCE_SALT'));

$table_prefix = preg_replace('/[^A-Za-z0-9_]/', '', vanregen_env('DB_PREFIX', 'wp_'));

$environment = vanregen_env('WP_ENVIRONMENT_TYPE', 'production');
define('WP_ENVIRONMENT_TYPE', in_array($environment, array('local', 'development', 'staging', 'production'), true)
    ? $environment
    : 'production');

if ($home = vanregen_env('WP_HOME')) {
    define('WP_HOME', rtrim($home, '/'));
}
if ($site_url = vanregen_env('WP_SITEURL')) {
    define('WP_SITEURL', rtrim($site_url, '/'));
}

if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

define('WP_DEBUG', vanregen_env_bool('WP_DEBUG', false));
define('WP_DEBUG_DISPLAY', vanregen_env_bool('WP_DEBUG_DISPLAY', false));
define('WP_DEBUG_LOG', vanregen_env_bool('WP_DEBUG_LOG', false));
define('SCRIPT_DEBUG', false);
define('DISALLOW_FILE_EDIT', vanregen_env_bool('DISALLOW_FILE_EDIT', true));
define('FORCE_SSL_ADMIN', vanregen_env_bool('WP_FORCE_SSL_ADMIN', true));
define('AUTOMATIC_UPDATER_DISABLED', vanregen_env_bool('AUTOMATIC_UPDATER_DISABLED', false));

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/');
}

require_once ABSPATH . 'wp-settings.php';
