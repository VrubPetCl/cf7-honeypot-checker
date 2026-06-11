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

}

// Bootstrap the plugin
function cf7sf_init() {
	if ( is_admin() ) {
		new CF7SF_Admin();
	}
	new CF7SF_Filter();
}
add_action( 'plugins_loaded', 'cf7sf_init' );
