<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Ruleset {

	/**
	 * @return CF7SF_Rule[]
	 */
	public static function all(): array {
		$data = get_option( 'cf7sf_rules', [] );
		if ( ! is_array( $data ) ) {
			return [];
		}

		$rules = [];
		foreach ( $data as $rule_data ) {
			if ( is_array( $rule_data ) ) {
				$rules[] = CF7SF_Rule::fromArray( $rule_data );
			}
		}

		return $rules;
	}

	public static function find( string $id ): ?CF7SF_Rule {
		$rules = self::all();
		foreach ( $rules as $rule ) {
			if ( $rule->id === $id ) {
				return $rule;
			}
		}
		return null;
	}

	public static function save( CF7SF_Rule $rule ): void {
		$rules = self::all();
		$found = false;

		foreach ( $rules as $index => $existing_rule ) {
			if ( $existing_rule->id === $rule->id ) {
				$rules[ $index ] = $rule;
				$found = true;
				break;
			}
		}

		if ( ! $found ) {
			// Append new rule
			if ( empty( $rule->id ) ) {
				$rule->id = wp_generate_uuid4();
			}
			$rules[] = $rule;
		}

		self::update_option( $rules );
	}

	public static function delete( string $id ): void {
		$rules = self::all();
		$updated_rules = array_filter( $rules, function ( $rule ) use ( $id ) {
			return $rule->id !== $id;
		} );

		self::update_option( array_values( $updated_rules ) );
	}

	public static function reorder( array $ids ): void {
		$rules = self::all();

		// Map rules by ID for quick lookup
		$rules_by_id = [];
		foreach ( $rules as $rule ) {
			$rules_by_id[ $rule->id ] = $rule;
		}

		$reordered_rules = [];
		foreach ( $ids as $id ) {
			if ( isset( $rules_by_id[ $id ] ) ) {
				$reordered_rules[] = $rules_by_id[ $id ];
				unset( $rules_by_id[ $id ] );
			}
		}

		// Append any remaining rules that were not in the IDs array (fallback)
		foreach ( $rules_by_id as $rule ) {
			$reordered_rules[] = $rule;
		}

		self::update_option( $reordered_rules );
	}

	public static function toggle( string $id, bool $enabled ): void {
		$rule = self::find( $id );
		if ( $rule ) {
			$rule->enabled = $enabled;
			self::save( $rule );
		}
	}

	/**
	 * @param CF7SF_Rule[] $rules
	 */
	private static function update_option( array $rules ): void {
		$data = array_map( function ( $rule ) {
			return $rule->toArray();
		}, $rules );

		update_option( 'cf7sf_rules', $data );
	}
}
