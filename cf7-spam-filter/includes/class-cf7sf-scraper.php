<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Scraper {

	/**
	 * Get scraped fields from CF7 forms.
	 *
	 * @param bool $force Bypass cache if true.
	 * @return array
	 */
	public static function get_fields( bool $force = false ): array {
		if ( ! $force ) {
			$ts = get_option( 'cf7sf_scraped_fields_ts', 0 );
			// 5 minute cache
			if ( time() - $ts < 300 ) {
				$cached = get_option( 'cf7sf_scraped_fields' );
				if ( is_array( $cached ) ) {
					return $cached;
				}
			}
		}

		$fields = self::scrape();

		update_option( 'cf7sf_scraped_fields', $fields );
		update_option( 'cf7sf_scraped_fields_ts', time() );

		return $fields;
	}

	/**
	 * Scrape fields from all published CF7 forms.
	 *
	 * @return array map of field => [form_titles]
	 */
	private static function scrape(): array {
		$map = [];
		$forms = get_posts( [
			'post_type'      => 'wpcf7_contact_form',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		] );

		foreach ( $forms as $form ) {
			$form_title = $form->post_title;
			$form_body  = '';

			// Try WPCF7 method if available
			if ( class_exists( 'WPCF7_ContactForm' ) ) {
				$cf7 = WPCF7_ContactForm::get_instance( $form->ID );
				if ( $cf7 ) {
					$form_body = $cf7->prop( 'form' );
				}
			}

			// Fallback to meta
			if ( empty( $form_body ) ) {
				$form_body = get_post_meta( $form->ID, '_form', true );
			}

			if ( empty( $form_body ) ) {
				continue;
			}

			// Regex to find field names
			// /\[(?:text|email|tel|url|textarea|number|date|file|checkbox|radio|select|hidden|acceptance|quiz)\*?\s+([a-zA-Z0-9_-]+)/i
			$pattern = '/\[(?:text|email|tel|url|textarea|number|date|file|checkbox|radio|select|hidden|acceptance|quiz)\*?\s+([a-zA-Z0-9_-]+)/i';

			if ( preg_match_all( $pattern, $form_body, $matches ) ) {
				$field_names = array_unique( $matches[1] );
				foreach ( $field_names as $field_name ) {
					if ( ! isset( $map[ $field_name ] ) ) {
						$map[ $field_name ] = [];
					}
					if ( ! in_array( $form_title, $map[ $field_name ], true ) ) {
						$map[ $field_name ][] = $form_title;
					}
				}
			}
		}

		ksort( $map );
		return $map;
	}
}
