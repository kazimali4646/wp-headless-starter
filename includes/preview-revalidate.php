<?php
/**
 * Front-end preview links and on-demand revalidation (Next.js, Astro, Nuxt…).
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Preview" in the editor opens the front end's preview route instead of the theme.
 * Front end: GET /api/preview?secret=…&id=123&type=post
 */
add_filter( 'preview_post_link', function ( $link, $post ) {
	if ( ! wphs_frontend_url() || ! wphs_secret() ) {
		return $link;
	}
	return add_query_arg( array(
		'secret' => rawurlencode( wphs_secret() ),
		'id'     => $post->ID,
		'type'   => $post->post_type,
	), wphs_frontend_url() . '/api/preview' );
}, 10, 2 );

/**
 * "View post" links point at the front end too.
 */
add_filter( 'post_link', 'wphs_swap_host', 10, 1 );
add_filter( 'page_link', 'wphs_swap_host', 10, 1 );
add_filter( 'post_type_link', 'wphs_swap_host', 10, 1 );

function wphs_swap_host( $url ) {
	if ( ! wphs_frontend_url() || ! apply_filters( 'wphs_rewrite_permalinks', is_admin() ) ) {
		return $url;
	}
	return str_replace( untrailingslashit( home_url() ), wphs_frontend_url(), $url );
}

/**
 * Tell the front end to rebuild a page when its content changes.
 * Front end: POST /api/revalidate  { "secret": "…", "paths": ["/blog/hello"] }
 */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ( 'publish' !== $new && 'publish' !== $old ) || wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
		return;
	}
	$type = get_post_type_object( $post->post_type );
	if ( ! $type || ! $type->public ) {
		return;
	}

	$home  = untrailingslashit( home_url() );
	$paths = array( '/' );
	$link  = get_permalink( $post );
	if ( $link && 0 === strpos( $link, $home ) ) {
		$paths[] = substr( $link, strlen( $home ) ) ?: '/';
	}
	if ( 'post' === $post->post_type && get_option( 'page_for_posts' ) ) {
		$paths[] = wp_make_link_relative( get_permalink( get_option( 'page_for_posts' ) ) );
	}

	wphs_revalidate( array_values( array_unique( apply_filters( 'wphs_revalidate_paths', $paths, $post ) ) ) );
}, 10, 3 );

function wphs_revalidate( array $paths ) {
	if ( ! wphs_frontend_url() || ! wphs_secret() ) {
		return;
	}
	wp_remote_post( wphs_frontend_url() . '/api/revalidate', array(
		'blocking' => false,
		'timeout'  => 3,
		'headers'  => array( 'Content-Type' => 'application/json' ),
		'body'     => wp_json_encode( array(
			'secret' => wphs_secret(),
			'paths'  => $paths,
		) ),
	) );
}
