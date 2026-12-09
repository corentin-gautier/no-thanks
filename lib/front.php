<?php
/**
 * Front end: the blocked scripts, the banner script and its styles, only while the banner is on.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	if ( no_thanks_admin_render() || ! no_thanks_active() ) {
		return;
	}

	$options = no_thanks_options();
	$asked   = no_thanks_asked( $options['purposes'] );
	$dir     = plugin_dir_path( __DIR__ ) . 'dist/';

	// The build with purposes only when there is a choice to make between them
	$build = count( $asked ) > 1 ? 'no-thanks-purposes' : 'no-thanks';

	// About 1 KB gzipped: inlined rather than one more request
	wp_register_style( 'no-thanks', false, [], NO_THANKS_VERSION );
	wp_add_inline_style( 'no-thanks', file_get_contents( $dir . $build . '.css' ) );
	wp_enqueue_style( 'no-thanks' );

	wp_enqueue_script( 'no-thanks', plugins_url( "dist/$build.js", __DIR__ ), [], NO_THANKS_VERSION, [ 'strategy' => 'defer' ] );

	$config = apply_filters( 'no_thanks_config', [
		// New trackers, purposes or message ask the visitors again
		'revision' => no_thanks_current_revision(),
		'purposes' => array_map( fn( $p ) => [
			'id'          => $p['id'],
			'label'       => $p['label'],
			'description' => $p['description'],
		], $asked ),
		'texts'    => [
			'label'        => $options['label'],
			'message'      => $options['message'],
			'dnt'          => $options['dnt'],
			'refuse'       => $options['refuse'],
			'accept'       => $options['accept'],
			'acceptAnyway' => $options['accept_anyway'],
			'accepted'     => $options['accepted'],
			'refused'      => $options['refused'],
			'chosen'       => $options['chosen'],
			'choose'       => $options['choose'],
			'save'         => $options['save'],
			'allowed'      => $options['allowed'],
			'some'         => $options['some'],
			'notAllowed'   => $options['not_allowed'],
		],
	] );

	wp_add_inline_script( 'no-thanks', 'window.noThanksConfig = ' . wp_json_encode( $config ) . ';', 'before' );
} );

/**
 * Admin screens rendering the front end (the legacy widget previews, also built in REST requests):
 * neither the banner nor the trackers there.
 */
function no_thanks_admin_render(): bool {
	return is_admin() || defined( 'IFRAME_REQUEST' );
}

/**
 * Prints each purpose's HTML for a spot (`head` or `body`): inert in a <template> until the visitor agrees
 * to it, as is when the purpose is exempt from consent.
 */
function no_thanks_print( string $spot ): void {
	if ( no_thanks_admin_render() ) {
		return;
	}
	foreach ( no_thanks_options()['purposes'] as $p ) {
		if ( '' === trim( $p[ $spot ] ) ) {
			continue;
		}
		if ( $p['exempt'] ) {
			echo $p[ $spot ], "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- scripts saved by an admin with unfiltered_html
		} else {
			printf( "<template data-no-thanks=\"%s\">\n%s\n</template>\n", esc_attr( $p['id'] ), $p[ $spot ] ); // phpcs:ignore WordPress.Security.EscapeOutput -- scripts saved by an admin with unfiltered_html
		}
	}
}

add_action( 'wp_head', fn() => no_thanks_print( 'head' ), 99 );
add_action( 'wp_footer', fn() => no_thanks_print( 'body' ), 5 );
