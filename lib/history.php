<?php
/**
 * Consent proof: each banner version visitors saw (message, purposes, scripts, date), under the revision
 * their browser keeps with their choice. Server side only, read in the admin, never on the front end.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The versions, oldest first.
 *
 * @return list<array{revision: string, time: int, message: string, purposes: array}>
 */
function no_thanks_history(): array {
	return array_values( (array) get_option( 'no_thanks_history', [] ) );
}

/**
 * Adds the current version when it differs from the last one, with its texts in the site language
 * (with a translation plugin, the other languages show their translations of them).
 */
function no_thanks_record(): void {
	$revision = no_thanks_current_revision();
	$history  = no_thanks_history();
	if ( $history && end( $history )['revision'] === $revision ) {
		return;
	}
	$options   = no_thanks_site_options();
	$history[] = [
		'revision' => $revision,
		'time'     => time(),
		'message'  => $options['message'],
		'purposes' => $options['purposes'],
	];
	// Not autoloaded: only the settings page reads it
	update_option( 'no_thanks_history', $history, false );
}

add_action( 'add_option_no_thanks', 'no_thanks_record' );
add_action( 'update_option_no_thanks', 'no_thanks_record' );

/**
 * The History section of the settings page, newest version first.
 */
function no_thanks_history_section(): void {
	no_thanks_record(); // Settings saved before the history existed
	$history = array_reverse( no_thanks_history() );
	?>
	<h2><?php esc_html_e( 'History', 'no-thanks' ); ?></h2>
	<p><?php esc_html_e( 'Each version of the banner, to show what a visitor agreed to. Their browser keeps the version code with their choice (local storage, key no-thanks, field r).', 'no-thanks' ); ?></p>
	<table class="widefat striped no-thanks-history">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Since', 'no-thanks' ); ?></th>
				<th><?php esc_html_e( 'Version', 'no-thanks' ); ?></th>
				<th><?php esc_html_e( 'Message and purposes', 'no-thanks' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $history as $v ) : ?>
				<tr>
					<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $v['time'] ) ); ?></td>
					<td><code><?php echo esc_html( $v['revision'] ); ?></code></td>
					<td>
						<?php echo wp_kses_post( $v['message'] ); ?>
						<?php foreach ( $v['purposes'] as $p ) : ?>
							<details>
								<summary><?php echo esc_html( $p['label'] ); ?> <code><?php echo esc_html( $p['id'] ); ?></code><?php echo ! empty( $p['exempt'] ) ? ' — ' . esc_html__( 'exempt from consent', 'no-thanks' ) : ''; ?></summary>
								<?php if ( '' !== $p['description'] ) : ?>
									<p><?php echo esc_html( $p['description'] ); ?></p>
								<?php endif; ?>
								<?php foreach ( [ 'head', 'body' ] as $spot ) : ?>
									<?php if ( '' !== $p[ $spot ] ) : ?>
										<pre><?php echo esc_html( $p[ $spot ] ); ?></pre>
									<?php endif; ?>
								<?php endforeach; ?>
							</details>
						<?php endforeach; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
