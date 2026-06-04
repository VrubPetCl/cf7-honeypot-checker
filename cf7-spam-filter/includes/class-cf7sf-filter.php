<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Filter {

	public function __construct() {
		add_filter( 'wpcf7_before_send_mail', [ $this, 'intercept' ], 1, 3 );
		add_filter( 'wpcf7_mail_sent_response', [ $this, 'fake_response' ], 10, 2 );
	}

	/**
	 * Intercept CF7 submission before sending mail.
	 *
	 * @param WPCF7_ContactForm $contact_form
	 * @param bool $abort
	 * @param WPCF7_Submission $submission
	 * @return WPCF7_ContactForm
	 */
	public function intercept( $contact_form, &$abort, $submission ) {
		$posted_data = $submission->get_posted_data();

		$match = CF7SF_Matcher::match( $posted_data );

		if ( $match ) {
			CF7SF_Logger::log( $submission, $match );

			$submission->set_status( 'mail_sent' );
			$submission->set_response( get_option( 'cf7sf_honeypot_msg', 'Your message has been sent successfully. Thank you!' ) );
			$submission->add_meta( 'cf7sf_was_spam', true );

			$abort = true;
		}

		return $contact_form;
	}

	/**
	 * Provide fake response to spam submission.
	 *
	 * @param array $response
	 * @param WPCF7_ContactForm $contact_form
	 * @return array
	 */
	public function fake_response( $response, $contact_form ) {
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return $response;
		}

		if ( $submission->meta( 'cf7sf_was_spam' ) ) {
			$response['status']  = 'mail_sent';
			$response['message'] = get_option( 'cf7sf_honeypot_msg', 'Your message has been sent successfully. Thank you!' );

			$redirect_url = get_option( 'cf7sf_honeypot_url', '' );
			if ( ! empty( $redirect_url ) ) {
				// We don't overwrite standard redirect if already present, but CF7 doesn't natively do redirect_to in core response without JS hook unless added.
				// The spec says: conditionally set `$response['redirect_to']` if honeypot URL is not empty
				$response['redirect_to'] = esc_url_raw( $redirect_url );
			}
		}

		return $response;
	}
}
