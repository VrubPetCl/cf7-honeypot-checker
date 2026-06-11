<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$rules = CF7SF_Ruleset::all();
$scraped_fields = CF7SF_Scraper::get_fields();
$honeypot_msg = get_option( 'cf7sf_honeypot_msg', 'Your message has been sent successfully. Thank you!' );
$honeypot_url = get_option( 'cf7sf_honeypot_url', '' );

// Helper for initial scraped fields data to pass to JS
$fields_json = wp_json_encode( $scraped_fields );
?>

<div class="wrap cf7sf-wrap">
	<h1>CF7 Spam Filter</h1>

	<?php if ( ! is_plugin_active( 'contact-form-7/wp-contact-form-7.php' ) && ! class_exists( 'WPCF7_ContactForm' ) ) : ?>
		<div class="notice notice-warning inline"><p>CF7 is not active — filter is inactive.</p></div>
	<?php endif; ?>

	<div class="cf7sf-layout">
		<!-- Left Column: Rules & Honeypot -->
		<div class="cf7sf-col-main">

			<div class="cf7sf-rules-header">
				<h2>Rules Manager</h2>
				<button type="button" id="cf7sf-add-rule-btn" class="button button-primary">+ Add Rule</button>
			</div>

			<div id="cf7sf-rules-list" class="cf7sf-rules-list">
				<?php if ( empty( $rules ) ) : ?>
					<div class="cf7sf-empty-state" id="cf7sf-empty-state">
						<span class="dashicons dashicons-shield"></span>
						<p>No rules yet.</p>
					</div>
				<?php else : ?>
					<?php foreach ( $rules as $rule ) : ?>
						<?php include CF7SF_PLUGIN_DIR . 'views/rule-row.php'; ?>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<!-- Hidden template for new rules -->
			<template id="cf7sf-rule-template">
				<?php
					$rule = new CF7SF_Rule();
					include CF7SF_PLUGIN_DIR . 'views/rule-row.php';
				?>
			</template>

			<div class="cf7sf-card cf7sf-honeypot-card">
				<h3>Honeypot Settings</h3>
				<p class="description">What should the spammer see when a submission is intercepted?</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="cf7sf-honeypot-msg">Fake success message</label></th>
						<td>
							<input type="text" id="cf7sf-honeypot-msg" class="regular-text" value="<?php echo esc_attr( $honeypot_msg ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cf7sf-honeypot-url">Redirect URL</label></th>
						<td>
							<input type="url" id="cf7sf-honeypot-url" class="regular-text" value="<?php echo esc_url( $honeypot_url ); ?>" placeholder="https://example.com/spam-trap">
							<p class="description">Optional. Bot's browser gets redirected here after the fake success. Leave blank to skip.</p>
						</td>
					</tr>
				</table>
				<p>
					<button type="button" id="cf7sf-save-honeypot" class="button button-secondary">Save Honeypot Settings</button>
				</p>
			</div>
		</div>

		<!-- Right Column: Sidebar -->
		<div class="cf7sf-col-side">
			<div class="cf7sf-sidebar-card">
				<h3>Field Reference</h3>
				<p class="description">Click a field to add it to the active rule.</p>

				<div id="cf7sf-scraped-fields-container" class="cf7sf-scraped-fields">
					<?php if ( empty( $scraped_fields ) ) : ?>
						<p>No fields found — check that CF7 is active and has published forms.</p>
					<?php else : ?>
						<?php foreach ( $scraped_fields as $field => $forms ) : ?>
							<span class="cf7sf-field-chip" data-field="<?php echo esc_attr( $field ); ?>" title="Used in: <?php echo esc_attr( implode( ', ', $forms ) ); ?>">
								<?php echo esc_html( $field ); ?>
							</span>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>

				<button type="button" id="cf7sf-rescan-btn" class="button button-secondary">Rescan Forms</button>
			</div>

			<div class="cf7sf-sidebar-card">
				<h3>Quick Regex Ref</h3>
				<ul class="cf7sf-regex-ref">
					<li><code>[\x{0400}-\x{04FF}]</code> Cyrillic</li>
					<li><code>[a-zA-Z]+</code> Letters only</li>
					<li><code>\d+</code> Numbers</li>
					<li><code>https?:\/\/</code> URLs</li>
				</ul>
				<p class="description">Flags <code>/iu</code> are automatically applied.</p>
			</div>
		</div>
	</div>

	<!-- Bottom Section: Log -->
	<div class="cf7sf-log-section">
		<div class="cf7sf-log-header">
			<h2>Recent Blocked Submissions <span class="description">(last 100)</span></h2>
			<span class="cf7sf-clear-log-wrap">
				<button type="button" id="cf7sf-clear-log-init" class="button button-secondary">Clear Log</button>
				<span id="cf7sf-clear-log-confirm-wrap" style="display:none; align-items:center; gap:5px; margin-left:10px;">
					<span style="color:var(--cf7sf-danger); font-size:12px;">Really clear log?</span>
					<button type="button" id="cf7sf-clear-log-yes" class="button button-small">Yes</button>
					<button type="button" id="cf7sf-clear-log-no" class="button button-small">Cancel</button>
				</span>
			</span>
		</div>
		<?php include CF7SF_PLUGIN_DIR . 'views/log-table.php'; ?>
	</div>
</div>

<script>
	window.cf7sfFieldsData = <?php echo $fields_json; ?>;
</script>
