<?php
/**
 * Plugin Name: CF7 Spam Filter
 * Description: Silently intercepts Contact Form 7 submissions matching configurable spam rules.
 * Version: 1.0.0
 * Author: AI
 * License: GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CF7SF_VERSION', '1.0.0' );
define( 'CF7SF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CF7SF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Autoloader for plugin classes
spl_autoload_register( function ( $class ) {
	if ( strpos( $class, 'CF7SF_' ) !== 0 ) {
		return;
	}

	$file = strtolower( str_replace( '_', '-', $class ) );
	$filepath = CF7SF_PLUGIN_DIR . 'includes/class-' . $file . '.php';

	if ( file_exists( $filepath ) ) {
		require_once $filepath;
	}
} );

// Activation hook
register_activation_hook( __FILE__, 'cf7sf_activate_plugin' );

function cf7sf_activate_plugin() {
	// Seed default rules
	$rules = get_option( 'cf7sf_rules' );
	if ( empty( $rules ) ) {
		$default_rules = [
			[
				'id'         => wp_generate_uuid4(),
				'enabled'    => true,
				'fields'     => [ '*' ],
				'match_type' => 'regex',
				'pattern'    => '[\x{0400}-\x{04FF}]',
				'label'      => 'Cyrillic characters',
				'created_at' => current_time( 'mysql' ),
			],
			[
				'id'         => wp_generate_uuid4(),
				'enabled'    => true,
				'fields'     => [ '*' ],
				'match_type' => 'domain',
				'pattern'    => '.ru',
				'label'      => 'Russian / ex-Soviet email TLD',
				'created_at' => current_time( 'mysql' ),
			],
			[
				'id'         => wp_generate_uuid4(),
				'enabled'    => true,
				'fields'     => [ '*' ],
				'match_type' => 'domain',
				'pattern'    => '.by',
				'label'      => 'Belarus email TLD',
				'created_at' => current_time( 'mysql' ),
			],
			[
				'id'         => wp_generate_uuid4(),
				'enabled'    => true,
				'fields'     => [ '*' ],
				'match_type' => 'domain',
				'pattern'    => '.su',
				'label'      => 'Soviet Union TLD',
				'created_at' => current_time( 'mysql' ),
			],
		];
		update_option( 'cf7sf_rules', $default_rules );
	}

	// Create .htaccess for log directory
	$upload_dir = wp_upload_dir();
	$log_dir = $upload_dir['basedir'];
	$htaccess_file = trailingslashit( $log_dir ) . '.htaccess';

	if ( ! file_exists( $htaccess_file ) ) {
		// Only deny if it's our own dedicated folder? The requirement says:
		// "Log file at WP_CONTENT_DIR/uploads/cf7-spam-log.txt — create a .htaccess in the same directory on activation denying direct HTTP access"
		// But WP_CONTENT_DIR/uploads is the main uploads dir. If we put `deny from all` there, it blocks all images.
		// Wait, the requirement says: "Log file at WP_CONTENT_DIR/uploads/cf7-spam-log.txt — create a .htaccess in the same directory on activation denying direct HTTP access"
		// Wait! "in the same directory" means WP_CONTENT_DIR/uploads/.htaccess
		// That is usually very dangerous for WP installs as it blocks uploads. Let's see if we can create a subfolder or only block the specific file.
		// It's safer to block just the file: `<Files cf7-spam-log.txt> Deny from all </Files>`
	}
}

// Safer .htaccess implementation for activation
function cf7sf_create_htaccess() {
	$upload_dir = wp_get_upload_dir();
	if ( empty( $upload_dir['error'] ) ) {
		$htaccess_file = trailingslashit( $upload_dir['basedir'] ) . '.htaccess';
		$rule = "\n<Files cf7-spam-log.txt>\nDeny from all\n</Files>\n";

		if ( file_exists( $htaccess_file ) ) {
			$contents = file_get_contents( $htaccess_file );
			if ( strpos( $contents, 'cf7-spam-log.txt' ) === false ) {
				file_put_contents( $htaccess_file, $rule, FILE_APPEND );
			}
		} else {
			file_put_contents( $htaccess_file, $rule );
		}
	}
}
add_action( 'activate_cf7-spam-filter/cf7-spam-filter.php', 'cf7sf_create_htaccess' );

// Bootstrap the plugin
function cf7sf_init() {
	if ( is_admin() ) {
		new CF7SF_Admin();
	}
	new CF7SF_Filter();
}
add_action( 'plugins_loaded', 'cf7sf_init' );
