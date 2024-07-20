<?php
/**
 * Allow the configured front end (and localhost in development) to call the REST API.
 */

defined( 'ABSPATH' ) || exit;

function wphs_allowed_origins() {
	$origins = array();
	if ( wphs_frontend_url() ) {
		$parts     = wp_parse_url( wphs_frontend_url() );
		$origins[] = $parts['scheme'] . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	}
	if ( in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
		$origins[] = 'http://localhost:3000';
		$origins[] = 'http://localhost:5173';
	}
	return apply_filters( 'wphs_allowed_origins', $origins );
}

add_action( 'rest_api_init', function () {
	remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );

	add_filter( 'rest_pre_serve_request', function ( $served ) {
		$origin = get_http_origin();
		if ( $origin && in_array( $origin, wphs_allowed_origins(), true ) ) {
			header( 'Access-Control-Allow-Origin: ' . esc_url_raw( $origin ) );
			header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
			header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
			header( 'Access-Control-Allow-Credentials: true' );
			header( 'Vary: Origin', false );
		}
		return $served;
	} );
}, 15 );
