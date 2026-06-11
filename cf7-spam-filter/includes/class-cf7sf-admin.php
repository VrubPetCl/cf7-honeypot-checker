<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Admin {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// AJAX handlers
		add_action( 'wp_ajax_cf7sf_save_rule', [ $this, 'ajax_save_rule' ] );

		add_action( 'admin_notices', [ $this, 'display_admin_notices' ] );
		add_action( 'wp_ajax_cf7sf_delete_rule', [ $this, 'ajax_delete_rule' ] );
		add_action( 'wp_ajax_cf7sf_reorder_rules', [ $this, 'ajax_reorder_rules' ] );
		add_action( 'wp_ajax_cf7sf_toggle_rule', [ $this, 'ajax_toggle_rule' ] );
		add_action( 'wp_ajax_cf7sf_validate_regex', [ $this, 'ajax_validate_regex' ] );
		add_action( 'wp_ajax_cf7sf_test_rule', [ $this, 'ajax_test_rule' ] );
		add_action( 'wp_ajax_cf7sf_save_honeypot', [ $this, 'ajax_save_honeypot' ] );
		add_action( 'wp_ajax_cf7sf_rescan_fields', [ $this, 'ajax_rescan_fields' ] );
		add_action( 'wp_ajax_cf7sf_clear_log', [ $this, 'ajax_clear_log' ] );
	}

	public function register_menu() {
		add_submenu_page(
			'wpcf7',
			'Spam Filter',
			'Spam Filter',
			'manage_options',
			'cf7sf-settings',
			[ $this, 'render_page' ]
		);
	}

	public function enqueue_assets( $hook ) {
		if ( $hook !== 'toplevel_page_wpcf7_page_cf7sf-settings' && $hook !== 'contact_page_cf7sf-settings' ) {
			return;
		}

		wp_enqueue_style( 'cf7sf-admin', CF7SF_PLUGIN_URL . 'assets/admin.css', [], CF7SF_VERSION );
		wp_enqueue_script( 'cf7sf-admin', CF7SF_PLUGIN_URL . 'assets/admin.js', [], CF7SF_VERSION, true );

		wp_localize_script( 'cf7sf-admin', 'cf7sf', [
			'ajax_url'            => admin_url( 'admin-ajax.php' ),
			'nonce_save_rule'     => wp_create_nonce( 'cf7sf_save_rule' ),
			'nonce_delete_rule'   => wp_create_nonce( 'cf7sf_delete_rule' ),
			'nonce_reorder_rules' => wp_create_nonce( 'cf7sf_reorder_rules' ),
			'nonce_toggle_rule'   => wp_create_nonce( 'cf7sf_toggle_rule' ),
			'nonce_validate_regex'=> wp_create_nonce( 'cf7sf_validate_regex' ),
			'nonce_test_rule'     => wp_create_nonce( 'cf7sf_test_rule' ),
			'nonce_save_honeypot' => wp_create_nonce( 'cf7sf_save_honeypot' ),
			'nonce_rescan_fields' => wp_create_nonce( 'cf7sf_rescan_fields' ),
			'nonce_clear_log'     => wp_create_nonce( 'cf7sf_clear_log' ),
		] );
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		require_once CF7SF_PLUGIN_DIR . 'views/page-settings.php';
	}

	private function check_ajax_auth( $action ) {
		check_ajax_referer( $action, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized' );
		}
	}

	public function ajax_save_rule() {
		$this->check_ajax_auth( 'cf7sf_save_rule' );

		$data = isset( $_POST['rule'] ) ? json_decode( stripslashes( $_POST['rule'] ), true ) : null;
		if ( ! is_array( $data ) ) {
			wp_send_json_error( 'Invalid data' );
		}

		$rule = new CF7SF_Rule( [
			'id'         => isset( $data['id'] ) ? sanitize_text_field( $data['id'] ) : '',
			'enabled'    => isset( $data['enabled'] ) ? (bool) $data['enabled'] : true,
			'fields'     => isset( $data['fields'] ) && is_array( $data['fields'] ) ? array_map( 'sanitize_text_field', $data['fields'] ) : [ '*' ],
			'match_type' => isset( $data['match_type'] ) ? sanitize_text_field( $data['match_type'] ) : 'contains',
			'pattern'    => isset( $data['pattern'] ) ? wp_unslash( $data['pattern'] ) : '', // Don't strip regex
			'label'      => isset( $data['label'] ) ? sanitize_text_field( $data['label'] ) : '',
			'created_at' => isset( $data['created_at'] ) && ! empty( $data['created_at'] ) ? sanitize_text_field( $data['created_at'] ) : current_time( 'mysql' ),
		] );

		CF7SF_Ruleset::save( $rule );

		wp_send_json_success( [ 'rule' => $rule->toArray() ] );
	}

	public function ajax_delete_rule() {
		$this->check_ajax_auth( 'cf7sf_delete_rule' );
		$id = isset( $_POST['id'] ) ? sanitize_text_field( $_POST['id'] ) : '';
		if ( $id ) {
			CF7SF_Ruleset::delete( $id );
		}
		wp_send_json_success();
	}

	public function ajax_reorder_rules() {
		$this->check_ajax_auth( 'cf7sf_reorder_rules' );
		$ids = isset( $_POST['ids'] ) ? json_decode( stripslashes( $_POST['ids'] ), true ) : [];
		if ( is_array( $ids ) ) {
			$ids = array_map( 'sanitize_text_field', $ids );
			CF7SF_Ruleset::reorder( $ids );
		}
		wp_send_json_success();
	}

	public function ajax_toggle_rule() {
		$this->check_ajax_auth( 'cf7sf_toggle_rule' );
		$id      = isset( $_POST['id'] ) ? sanitize_text_field( $_POST['id'] ) : '';
		$enabled = isset( $_POST['enabled'] ) && $_POST['enabled'] === 'true';

		if ( $id ) {
			CF7SF_Ruleset::toggle( $id, $enabled );
		}
		wp_send_json_success( [ 'enabled' => $enabled ] );
	}

	public function ajax_validate_regex() {
		$this->check_ajax_auth( 'cf7sf_validate_regex' );
		$pattern = isset( $_POST['pattern'] ) ? wp_unslash( $_POST['pattern'] ) : '';
		$regex   = '/' . str_replace( '/', '\/', $pattern ) . '/iu';

		if ( @preg_match( $regex, '' ) === false ) {
			wp_send_json_success( [ 'valid' => false, 'error' => error_get_last()['message'] ?? 'Invalid regex' ] );
		}
		wp_send_json_success( [ 'valid' => true ] );
	}

	public function ajax_test_rule() {
		$this->check_ajax_auth( 'cf7sf_test_rule' );
		$match_type = isset( $_POST['match_type'] ) ? sanitize_text_field( $_POST['match_type'] ) : '';
		$pattern    = isset( $_POST['pattern'] ) ? wp_unslash( $_POST['pattern'] ) : '';
		$test_value = isset( $_POST['test_value'] ) ? wp_unslash( $_POST['test_value'] ) : '';

		$matched = CF7SF_Matcher::test_value( $test_value, $match_type, $pattern );
		wp_send_json_success( [ 'matched' => $matched ] );
	}

	public function ajax_save_honeypot() {
		$this->check_ajax_auth( 'cf7sf_save_honeypot' );
		$msg = isset( $_POST['msg'] ) ? sanitize_text_field( $_POST['msg'] ) : '';
		$url = isset( $_POST['url'] ) ? esc_url_raw( $_POST['url'] ) : '';

		update_option( 'cf7sf_honeypot_msg', $msg );
		update_option( 'cf7sf_honeypot_url', $url );

		wp_send_json_success();
	}

	public function ajax_rescan_fields() {
		$this->check_ajax_auth( 'cf7sf_rescan_fields' );
		$fields = CF7SF_Scraper::get_fields( true );
		$form_count = 0;
		$unique_forms = [];
		foreach ( $fields as $forms ) {
			foreach ( $forms as $form ) {
				$unique_forms[ $form ] = true;
			}
		}
		$form_count = count( $unique_forms );

		wp_send_json_success( [ 'fields' => $fields, 'form_count' => $form_count ] );
	}

	public function ajax_clear_log() {
		$this->check_ajax_auth( 'cf7sf_clear_log' );
		update_option( 'cf7sf_recent_log', [] );
		wp_send_json_success();
	}

	public function display_admin_notices() {
		if ( get_transient( 'cf7sf_log_error' ) ) {
			echo '<div class="notice notice-error is-dismissible"><p><strong>CF7 Spam Filter:</strong> Failed to write to the log file. Check directory permissions.</p></div>';
			delete_transient( 'cf7sf_log_error' );
		}
	}
}
