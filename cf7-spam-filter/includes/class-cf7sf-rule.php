<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CF7SF_Rule {
	public string $id;
	public bool $enabled;
	public array $fields;
	public string $match_type;
	public string $pattern;
	public string $label;
	public string $created_at;

	public function __construct( array $data = [] ) {
		$this->id         = $data['id'] ?? '';
		$this->enabled    = isset( $data['enabled'] ) ? (bool) $data['enabled'] : true;
		$this->fields     = ! empty( $data['fields'] ) && is_array( $data['fields'] ) ? $data['fields'] : [ '*' ];
		$this->match_type = $data['match_type'] ?? 'contains';
		$this->pattern    = $data['pattern'] ?? '';
		$this->label      = $data['label'] ?? '';
		$this->created_at = $data['created_at'] ?? current_time( 'mysql' );
	}

	public static function fromArray( array $data ): self {
		return new self( $data );
	}

	public function toArray(): array {
		return [
			'id'         => $this->id,
			'enabled'    => $this->enabled,
			'fields'     => $this->fields,
			'match_type' => $this->match_type,
			'pattern'    => $this->pattern,
			'label'      => $this->label,
			'created_at' => $this->created_at,
		];
	}
}
