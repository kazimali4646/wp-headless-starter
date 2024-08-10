<?php
/**
 * Settings → Headless.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_options_page( 'Headless', 'Headless', 'manage_options', 'wp-headless-starter', 'wphs_render_settings' );
} );

add_action( 'admin_init', function () {
	register_setting( 'wphs', 'wphs_frontend_url', array( 'sanitize_callback' => 'esc_url_raw' ) );
	register_setting( 'wphs', 'wphs_secret', array( 'sanitize_callback' => 'sanitize_text_field' ) );
} );

function wphs_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$url_locked    = defined( 'HEADLESS_FRONTEND_URL' );
	$secret_locked = defined( 'HEADLESS_REVALIDATE_SECRET' );
	?>
	<div class="wrap">
		<h1>Headless</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'wphs' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wphs-url">Front-end URL</label></th>
					<td>
						<input id="wphs-url" type="url" class="regular-text" name="wphs_frontend_url" value="<?php echo esc_attr( wphs_frontend_url() ); ?>" placeholder="https://www.example.com" <?php disabled( $url_locked ); ?>>
						<?php if ( $url_locked ) : ?><p class="description">Set by <code>HEADLESS_FRONTEND_URL</code> in wp-config.php.</p><?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wphs-secret">Shared secret</label></th>
					<td>
						<input id="wphs-secret" type="password" class="regular-text" name="wphs_secret" value="<?php echo $secret_locked ? '' : esc_attr( wphs_secret() ); ?>" autocomplete="new-password" <?php disabled( $secret_locked ); ?>>
						<p class="description">
							<?php if ( $secret_locked ) : ?>
								Set by <code>HEADLESS_REVALIDATE_SECRET</code> in wp-config.php.
							<?php else : ?>
								Used for preview and revalidation requests. Use a long random string.
							<?php endif; ?>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<h2>Endpoints</h2>
		<ul>
			<li><code><?php echo esc_html( rest_url( WPHS_NS . '/site' ) ); ?></code></li>
			<li><code><?php echo esc_html( rest_url( WPHS_NS . '/menu/primary' ) ); ?></code></li>
			<li><code><?php echo esc_html( rest_url( WPHS_NS . '/node' ) ); ?>?path=/about</code></li>
		</ul>
	</div>
	<?php
}
