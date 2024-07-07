<?php
/**
 * Extra REST endpoints that save a front end several round trips.
 *
 * GET /wp-json/headless/v1/site
 * GET /wp-json/headless/v1/menu/<location>
 * GET /wp-json/headless/v1/node?path=/about/team
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', function () {

	register_rest_route( WPHS_NS, '/site', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			return array(
				'name'        => get_bloginfo( 'name' ),
				'description' => get_bloginfo( 'description' ),
				'url'         => home_url( '/' ),
				'language'    => get_bloginfo( 'language' ),
				'logo'        => $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : null,
				'icon'        => get_site_icon_url( 512 ) ?: null,
				'front_page'  => 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : null,
			);
		},
	) );

	register_rest_route( WPHS_NS, '/menu/(?P<location>[a-z0-9_-]+)', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => 'wphs_menu_response',
	) );

	register_rest_route( WPHS_NS, '/node', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => array(
			'path' => array(
				'required'          => true,
				'sanitize_callback' => 'sanitize_text_field',
			),
		),
		'callback'            => 'wphs_node_response',
	) );
} );

/**
 * Nested menu tree for a theme location, with relative paths for internal links.
 */
function wphs_menu_response( WP_REST_Request $req ) {
	$locations = get_nav_menu_locations();
	$location  = $req['location'];
	if ( empty( $locations[ $location ] ) ) {
		return new WP_Error( 'wphs_no_menu', 'No menu assigned to this location.', array( 'status' => 404 ) );
	}

	$items = wp_get_nav_menu_items( $locations[ $location ] ) ?: array();
	$home  = untrailingslashit( home_url() );
	$by_id = array();

	foreach ( $items as $item ) {
		$url  = $item->url;
		$path = 0 === strpos( $url, $home ) ? ( substr( $url, strlen( $home ) ) ?: '/' ) : null;
		$by_id[ $item->ID ] = array(
			'id'       => (int) $item->ID,
			'title'    => html_entity_decode( $item->title ),
			'url'      => $url,
			'path'     => $path,
			'target'   => $item->target ?: null,
			'classes'  => array_values( array_filter( (array) $item->classes ) ),
			'parent'   => (int) $item->menu_item_parent,
			'children' => array(),
		);
	}

	$tree = array();
	foreach ( $by_id as $id => &$node ) {
		if ( $node['parent'] && isset( $by_id[ $node['parent'] ] ) ) {
			$by_id[ $node['parent'] ]['children'][] = &$node;
		} else {
			$tree[] = &$node;
		}
	}
	unset( $node );

	return rest_ensure_response( $tree );
}

/**
 * Resolve a front-end path to a post or page, so a catch-all route can
 * fetch content with one request.
 */
function wphs_node_response( WP_REST_Request $req ) {
	$path    = '/' . trim( (string) $req['path'], '/' );
	$post_id = '/' === $path ? (int) get_option( 'page_on_front' ) : url_to_postid( home_url( $path ) );
	$post    = $post_id ? get_post( $post_id ) : null;

	if ( ! $post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
		return new WP_Error( 'wphs_not_found', 'Nothing found at this path.', array( 'status' => 404 ) );
	}

	$type = get_post_type_object( $post->post_type );
	$base = $type && $type->show_in_rest ? ( $type->rest_base ?: $type->name ) : null;
	if ( ! $base ) {
		return new WP_Error( 'wphs_not_rest', 'This content type is not available over REST.', array( 'status' => 404 ) );
	}

	$inner = new WP_REST_Request( 'GET', '/wp/v2/' . $base . '/' . $post->ID );
	$inner->set_query_params( array( '_embed' => 1 ) );
	$res  = rest_do_request( $inner );
	$data = rest_get_server()->response_to_data( $res, true );

	return rest_ensure_response( array(
		'type' => $post->post_type,
		'id'   => $post->ID,
		'data' => $data,
	) );
}
