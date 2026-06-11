<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Logger {

	/**
	 * Log a matched submission.
	 *
	 * @param WPCF7_Submission $submission
	 * @param array $match ['rule' => CF7SF_Rule, 'matched_field' => string]
	 */
	public static function log( $submission, array $match ): void {
		$contact_form = $submission->get_contact_form();
		$posted_data  = $submission->get_posted_data();

		/** @var CF7SF_Rule $rule */
		$rule = $match['rule'];

		// Prepare log entry
		$entry = [
			'time'          => current_time( 'mysql' ),
			'ip'            => self::get_ip(),
			'form_id'       => $contact_form ? $contact_form->id() : 0,
			'form_title'    => $contact_form ? $contact_form->title() : 'Unknown',
			'rule_id'       => $rule->id,
			'rule_label'    => $rule->label ?: ( implode( ',', $rule->fields ) . ' | ' . $rule->match_type . ' | ' . $rule->pattern ),
			'matched_field' => $match['matched_field'],
			'posted_data'   => $posted_data,
		];

		self::log_to_db( $entry );
		self::log_to_file( $entry );
	}

	private static function log_to_db( array $entry ): void {
		$log = get_option( 'cf7sf_recent_log', [] );
		if ( ! is_array( $log ) ) {
			$log = [];
		}

		array_unshift( $log, $entry );

		// Cap at 100 entries
		if ( count( $log ) > 100 ) {
			$log = array_slice( $log, 0, 100 );
		}

		update_option( 'cf7sf_recent_log', $log );
	}

	private static function log_to_file( array $entry ): void {
		$upload_dir = wp_upload_dir();

		// Get or generate a secure random log filename
		$log_filename = get_option( 'cf7sf_log_filename' );
		if ( empty( $log_filename ) ) {
			try {
				$random_hash = bin2hex( random_bytes( 16 ) );
			} catch ( Exception $e ) {
				$random_hash = md5( uniqid( wp_rand(), true ) );
			}
			$log_filename = 'cf7-spam-log-' . $random_hash . '.txt';
			update_option( 'cf7sf_log_filename', $log_filename );
		}

		$log_file = trailingslashit( $upload_dir['basedir'] ) . $log_filename;

		// Rotate log file if it exceeds 100MB
		if ( file_exists( $log_file ) && filesize( $log_file ) > 100 * 1024 * 1024 ) {
			rename( $log_file, $log_file . '.' . time() . '.bak' );
		}

		$line = sprintf(
			"[%s] IP: %s | Form: %s | Rule: %s | Field: %s\n",
			$entry['time'],
			$entry['ip'],
			$entry['form_title'],
			$entry['rule_label'],
			$entry['matched_field']
		);

		if ( false === @file_put_contents( $log_file, $line, FILE_APPEND ) ) {
			error_log( 'CF7 Spam Filter: Failed to write to log file.' );
			set_transient( 'cf7sf_log_error', true, DAY_IN_SECONDS );
		}
	}

	private static function get_ip(): string {
		$ip = '';
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ips = explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] );
			$ip  = trim( $ips[0] );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = $_SERVER['REMOTE_ADDR'];
		}
		return sanitize_text_field( $ip );
	}
}
