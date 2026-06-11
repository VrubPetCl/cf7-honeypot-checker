<?php
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Mock WordPress functions needed for our tests
if (!function_exists('get_option')) {
    function get_option( $option, $default = false ) {
        global $mock_options;
        return isset( $mock_options[ $option ] ) ? $mock_options[ $option ] : $default;
    }
}

if (!function_exists('update_option')) {
    function update_option( $option, $value, $autoload = null ) {
        global $mock_options, $update_option_calls;
        $mock_options[ $option ] = $value;
        $update_option_calls[] = [
            'option' => $option,
            'value' => $value
        ];
        return true;
    }
}

if (!function_exists('wp_upload_dir')) {
    function wp_upload_dir( $time = null, $create_dir = true, $refresh_cache = false ) {
        return [
            'basedir' => '/tmp/wp-uploads',
            'baseurl' => 'http://example.com/wp-content/uploads',
            'error' => false,
        ];
    }
}

if (!function_exists('trailingslashit')) {
    function trailingslashit( $string ) {
        return rtrim( $string, '/\\' ) . '/';
    }
}

if (!function_exists('current_time')) {
    function current_time( $type, $gmt = 0 ) {
        return '2023-01-01 12:00:00';
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field( $str ) {
        return $str;
    }
}

if (!function_exists('set_transient')) {
    function set_transient( $transient, $value, $expiration = 0 ) {
        global $set_transient_calls;
        $set_transient_calls[] = [
            'transient' => $transient,
            'value' => $value,
            'expiration' => $expiration
        ];
        return true;
    }
}

if (!defined('DAY_IN_SECONDS')) {
    define( 'DAY_IN_SECONDS', 86400 );
}

if (!defined('ABSPATH')) {
    define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

// Also include the class we want to test
require_once ABSPATH . 'cf7-spam-filter/includes/class-cf7sf-logger.php';
