<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$log = get_option( 'cf7sf_recent_log', [] );
?>

<div class="cf7sf-log-table-wrap">
	<table class="wp-list-table widefat fixed striped cf7sf-log-table">
		<thead>
			<tr>
				<th class="column-time">Time</th>
				<th class="column-ip">IP</th>
				<th class="column-form">Form</th>
				<th class="column-rule">Rule</th>
				<th class="column-field">Field hit</th>
				<th class="column-data">Data</th>
			</tr>
		</thead>
		<tbody id="cf7sf-log-tbody">
			<?php if ( empty( $log ) ) : ?>
				<tr>
					<td colspan="6" class="cf7sf-log-empty">Nothing blocked yet.</td>
				</tr>
			<?php else : ?>
				<?php foreach ( $log as $entry ) : ?>
					<tr>
						<td class="column-time"><?php echo esc_html( $entry['time'] ); ?></td>
						<td class="column-ip"><code><?php echo esc_html( $entry['ip'] ); ?></code></td>
						<td class="column-form"><?php echo esc_html( $entry['form_title'] ); ?></td>
						<td class="column-rule"><?php echo esc_html( $entry['rule_label'] ); ?></td>
						<td class="column-field"><code><?php echo esc_html( $entry['matched_field'] ); ?></code></td>
						<td class="column-data">
							<details>
								<summary>View</summary>
								<pre><?php echo esc_html( wp_json_encode( $entry['posted_data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); ?></pre>
							</details>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>
