<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Variables setup for the template (so it can be used via include or from the JS template)
if ( ! isset( $rule ) ) {
	$rule = new CF7SF_Rule();
}

$is_new = empty( $rule->id );
$card_classes = [ 'cf7sf-rule-card' ];
if ( ! $rule->enabled ) {
	$card_classes[] = 'is-disabled';
}
if ( $is_new ) {
	$card_classes[] = 'is-new';
}
?>
<div class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>" data-rule-id="<?php echo esc_attr( $rule->id ); ?>">

	<div class="cf7sf-rule-drag-handle" title="Drag to reorder">
		<span class="dashicons dashicons-grid-view"></span>
	</div>

	<div class="cf7sf-rule-content">

		<!-- Row 1: Header / Label -->
		<div class="cf7sf-rule-row cf7sf-rule-header">
			<label class="cf7sf-toggle">
				<input type="checkbox" class="cf7sf-enabled-toggle" <?php checked( $rule->enabled ); ?>>
				<span class="cf7sf-slider"></span>
			</label>

			<div class="cf7sf-label-wrap">
				<input type="text" class="cf7sf-label-input regular-text" value="<?php echo esc_attr( $rule->label ); ?>" placeholder="Optional description">
				<input type="hidden" class="cf7sf-created-at-data" value="<?php echo esc_attr( $rule->created_at ); ?>">
				<?php if ( $is_new ) : ?>
					<span class="cf7sf-badge cf7sf-badge-new">New — not saved yet</span>
				<?php endif; ?>
			</div>
		</div>

		<!-- Row 2: Fields selector -->
		<div class="cf7sf-rule-row">
			<span class="cf7sf-row-label">Fields:</span>
			<div class="cf7sf-fields-selector" tabindex="0">
				<div class="cf7sf-fields-chips">
					<?php if ( in_array( '*', $rule->fields, true ) || empty( $rule->fields ) ) : ?>
						<span class="cf7sf-chip cf7sf-chip-all" data-val="*">&times; all fields</span>
					<?php else : ?>
						<?php foreach ( $rule->fields as $field ) : ?>
							<span class="cf7sf-chip" data-val="<?php echo esc_attr( $field ); ?>">&times; <?php echo esc_html( $field ); ?></span>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
				<span class="dashicons dashicons-arrow-down-alt2"></span>

				<div class="cf7sf-fields-dropdown">
					<!-- Populated by JS -->
				</div>
			</div>
			<!-- Hidden input to store actual value for JS serialization easily -->
			<input type="hidden" class="cf7sf-fields-data" value="<?php echo esc_attr( wp_json_encode( $rule->fields ) ); ?>">
		</div>

		<!-- Row 3: Match Logic -->
		<div class="cf7sf-rule-row">
			<span class="cf7sf-row-label">Match:</span>
			<select class="cf7sf-match-type">
				<option value="regex" <?php selected( $rule->match_type, 'regex' ); ?>>Regex</option>
				<option value="contains" <?php selected( $rule->match_type, 'contains' ); ?>>Contains</option>
				<option value="starts_with" <?php selected( $rule->match_type, 'starts_with' ); ?>>Starts With</option>
				<option value="ends_with" <?php selected( $rule->match_type, 'ends_with' ); ?>>Ends With</option>
				<option value="exact" <?php selected( $rule->match_type, 'exact' ); ?>>Exact Match</option>
				<option value="domain" <?php selected( $rule->match_type, 'domain' ); ?>>Domain</option>
			</select>

			<div class="cf7sf-pattern-wrap">
				<input type="text" class="cf7sf-pattern-input regular-text code" value="<?php echo esc_attr( $rule->pattern ); ?>">
				<span class="cf7sf-regex-indicator"></span>
			</div>
		</div>

		<!-- Row 4: Actions -->
		<div class="cf7sf-rule-actions">
			<div class="cf7sf-actions-left">
				<button type="button" class="button button-secondary cf7sf-test-btn">Test</button>
				<button type="button" class="button button-link cf7sf-duplicate-btn">Duplicate</button>

				<span class="cf7sf-delete-wrap">
					<button type="button" class="button button-link-delete cf7sf-delete-init">Delete</button>
					<span class="cf7sf-delete-confirm-wrap" style="display:none;">
						<span class="cf7sf-delete-prompt">Really delete?</span>
						<button type="button" class="button button-small cf7sf-delete-yes">Yes</button>
						<button type="button" class="button button-small cf7sf-delete-no">Cancel</button>
					</span>
				</span>
			</div>

			<div class="cf7sf-actions-right">
				<button type="button" class="button button-primary cf7sf-save-rule-btn">Save Rule</button>
			</div>
		</div>

		<!-- Tester Panel -->
		<div class="cf7sf-tester-panel" style="display:none;">
			<div class="cf7sf-tester-inner">
				<h4>Test This Rule</h4>
				<div class="cf7sf-tester-row">
					<label>Test value:</label>
					<input type="text" class="cf7sf-tester-input regular-text" placeholder="paste a value to test">
				</div>
				<div class="cf7sf-tester-result">
					Result: <span class="cf7sf-result-badge">Waiting for input...</span>
				</div>
			</div>
		</div>

	</div>
</div>
