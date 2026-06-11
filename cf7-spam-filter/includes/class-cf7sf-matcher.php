<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Matcher {

	/**
	 * Match posted data against all enabled rules.
	 *
	 * @param array $posted_data The data submitted in the form.
	 * @return array|null Null if no match, otherwise ['rule' => CF7SF_Rule, 'matched_field' => string]
	 */
	public static function match( array $posted_data ): ?array {
		$rules = CF7SF_Ruleset::all();

		foreach ( $rules as $rule ) {
			if ( ! $rule->enabled ) {
				continue;
			}

			$fields_to_check = [];

			if ( in_array( '*', $rule->fields, true ) ) {
				$fields_to_check = $posted_data;
			} else {
				foreach ( $rule->fields as $field ) {
					if ( isset( $posted_data[ $field ] ) ) {
						$fields_to_check[ $field ] = $posted_data[ $field ];
					}
				}
			}

			foreach ( $fields_to_check as $field_name => $field_value ) {
				// Normalize array values (e.g., checkboxes, multi-selects) to a string
				if ( is_array( $field_value ) ) {
					$field_value = implode( ' ', $field_value );
				}

				if ( self::test_value( $field_value, $rule->match_type, $rule->pattern ) ) {
					return [
						'rule'          => $rule,
						'matched_field' => $field_name,
					];
				}
			}
		}

		return null;
	}

	/**
	 * Test a single value against a match type and pattern.
	 *
	 * @param string $value
	 * @param string $match_type
	 * @param string $pattern
	 * @return bool
	 */
	public static function test_value( string $value, string $match_type, string $pattern ): bool {
		switch ( $match_type ) {
			case 'regex':
				$regex = '/' . str_replace( '/', '\/', $pattern ) . '/iu';
				// Test if regex is valid before applying
				if ( @preg_match( $regex, '' ) === false ) {
					// Invalid regex, skip rule
					error_log( 'CF7 Spam Filter: Invalid regex pattern: ' . $regex );
					return false;
				}
				return preg_match( $regex, $value ) === 1;

			case 'contains':
				return str_contains( mb_strtolower( $value ), mb_strtolower( $pattern ) );

			case 'starts_with':
				return str_starts_with( mb_strtolower( $value ), mb_strtolower( $pattern ) );

			case 'ends_with':
				return str_ends_with( mb_strtolower( $value ), mb_strtolower( $pattern ) );

			case 'exact':
				return mb_strtolower( $value ) === mb_strtolower( $pattern );

			case 'domain':
				$parts = explode( '@', $value );
				$extracted = end( $parts ); // everything after the last @
				$extracted = mb_strtolower( trim( $extracted ) );
				$pattern_normalized = mb_strtolower( trim( $pattern ) );

				return str_ends_with( $extracted, $pattern_normalized ) || $extracted === ltrim( $pattern_normalized, '.' );

			default:
				return false;
		}
	}
}
