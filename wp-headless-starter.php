<?php
/**
 * Plugin Name:       WP Headless Starter
 * Description:       Helpers for using WordPress as a headless CMS: extra REST endpoints, CORS, front-end previews and on-demand revalidation.
 * Version:           1.1.6
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            Kazim Ali
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-headless-starter
 */

defined( 'ABSPATH' ) || exit;

define( 'WPHS_VERSION', '1.1.6' );
define( 'WPHS_NS', 'headless/v1' );

/**
 * Front-end URL and revalidation secret. Constants in wp-config.php win over
 * the settings screen, which keeps secrets out of the database if you prefer.
 */
function wphs_frontend_url() {
	$url = defined( 'HEADLESS_FRONTEND_URL' ) ? HEADLESS_FRONTEND_URL : get_option( 'wphs_frontend_url', '' );
	return untrailingslashit( esc_url_raw( (string) $url ) );
}

function wphs_secret() {
	return defined( 'HEADLESS_REVALIDATE_SECRET' ) ? HEADLESS_REVALIDATE_SECRET : (string) get_option( 'wphs_secret', '' );
}

require_once __DIR__ . '/includes/rest-routes.php';
require_once __DIR__ . '/includes/cors.php';
require_once __DIR__ . '/includes/preview-revalidate.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/settings.php';
}
