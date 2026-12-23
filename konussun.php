<?php
/**
 * Plugin Name:       Konuşsun
 * Plugin URI:        https://konussun.com/kurulum-rehberi/wordpress
 * Description:       Adds the Konuşsun voice and text AI assistant to your site. The assistant answers your visitors using the content of your own website.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            AID CORE SOLUTIONS
 * Author URI:        https://konussun.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       konussun
 *
 * @package Konussun
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KONUSSUN_VERSION', '1.0.0' );
define( 'KONUSSUN_LOADER_URL', 'https://konussun.com/v1/loader.js' );
define( 'KONUSSUN_OPTION', 'konussun_settings' );

/**
 * Saved settings merged with defaults.
 *
 * @return array{key: string, enabled: int}
 */
function konussun_get_settings() {
	$saved = get_option( KONUSSUN_OPTION, array() );
	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'key'     => '',
			'enabled' => 1,
		)
	);
}

/**
 * Konuşsun site keys are public identifiers (not secrets) and only work on the domain registered for the subscription.
 *
 * @param mixed $key Candidate key.
 * @return bool
 */
function konussun_is_valid_key( $key ) {
	return is_string( $key ) && 1 === preg_match( '/^pk_(live|test)_[a-z0-9]{16,40}$/', $key );
}

/**
 * Address of the Konuşsun loader script. Developers can point it elsewhere (for example a staging service).
 *
 * @return string
 */
function konussun_loader_url() {
	return (string) apply_filters( 'konussun_loader_url', KONUSSUN_LOADER_URL );
}

/**
 * True when the older per-customer package (folder "konusla") is active; it prints the same assistant.
 *
 * @return bool
 */
function konussun_legacy_plugin_active() {
	return function_exists( 'konusla_print_loader' );
}

/**
 * Whether the assistant should load on the current request.
 *
 * @return bool
 */
function konussun_should_load() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() ) {
		return false;
	}
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return false;
	}
	if ( konussun_legacy_plugin_active() ) {
		return false;
	}
	$settings = konussun_get_settings();
	if ( empty( $settings['enabled'] ) || ! konussun_is_valid_key( $settings['key'] ) ) {
		return false;
	}
	/**
	 * Filters whether the Konuşsun assistant loads on the current page.
	 *
	 * @param bool $load Whether to load the assistant.
	 */
	return (bool) apply_filters( 'konussun_should_load', true );
}

/**
 * Enqueues the loader. Nothing is loaded until the site owner saves a valid site key.
 */
function konussun_enqueue_loader() {
	if ( ! konussun_should_load() ) {
		return;
	}
	$settings = konussun_get_settings();
	$src      = add_query_arg( 'key', rawurlencode( $settings['key'] ), konussun_loader_url() );
	wp_enqueue_script(
		'konussun-loader',
		$src,
		array(),
		KONUSSUN_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'konussun_enqueue_loader' );

/**
 * Keeps Cloudflare Rocket Loader and optimization plugins from deferring or rewriting the loader tag.
 *
 * @param string $tag    Script tag.
 * @param string $handle Script handle.
 * @return string
 */
function konussun_loader_tag( $tag, $handle ) {
	if ( 'konussun-loader' !== $handle ) {
		return $tag;
	}
	return str_replace( '<script ', '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1" ', $tag );
}
add_filter( 'script_loader_tag', 'konussun_loader_tag', 10, 2 );

/**
 * Adds the loader to the exclusion lists of common optimization plugins (WP Rocket, LiteSpeed Cache).
 *
 * @param mixed $list Exclusion list.
 * @return array
 */
function konussun_exclude_js( $list ) {
	if ( ! is_array( $list ) ) {
		$list = array();
	}
	$list[] = 'v1/loader.js';
	return $list;
}
add_filter( 'rocket_delay_js_exclusions', 'konussun_exclude_js' );
add_filter( 'rocket_exclude_js', 'konussun_exclude_js' );
add_filter( 'rocket_exclude_defer_js', 'konussun_exclude_js' );
add_filter( 'litespeed_optimize_js_excludes', 'konussun_exclude_js' );
add_filter( 'litespeed_optm_js_defer_exc', 'konussun_exclude_js' );

/**
 * Autoptimize accepts a comma separated string or an array of patterns.
 *
 * @param mixed $exclude Current exclusions.
 * @return mixed
 */
function konussun_autoptimize_exclude( $exclude ) {
	if ( is_array( $exclude ) ) {
		$exclude['v1/loader.js'] = '';
		return $exclude;
	}
	return ( is_string( $exclude ) && '' !== $exclude ? $exclude . ', ' : '' ) . 'v1/loader.js';
}
add_filter( 'autoptimize_filter_js_exclude', 'konussun_autoptimize_exclude' );

/**
 * Clears full-page caches of common caching plugins so logged-out visitors get the updated page
 * (after activation, deactivation or a settings change).
 */
function konussun_purge_page_caches() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	do_action( 'litespeed_purge_all' );
	do_action( 'cache_enabler_clear_complete_cache' );
}

/**
 * Activation: reuses the key of the older per-customer package if this plugin has none yet.
 */
function konussun_activate() {
	$settings = konussun_get_settings();
	if ( '' === $settings['key'] ) {
		$legacy = get_option( 'konusla_settings' );
		if ( is_array( $legacy ) && isset( $legacy['key'] ) && konussun_is_valid_key( $legacy['key'] ) ) {
			$settings['key'] = $legacy['key'];
			update_option( KONUSSUN_OPTION, $settings );
		}
	}
	konussun_purge_page_caches();
}
register_activation_hook( __FILE__, 'konussun_activate' );
register_deactivation_hook( __FILE__, 'konussun_purge_page_caches' );
add_action( 'add_option_' . KONUSSUN_OPTION, 'konussun_purge_page_caches' );
add_action( 'update_option_' . KONUSSUN_OPTION, 'konussun_purge_page_caches' );

/**
 * Registers the setting with its sanitizer (saved through options.php, which checks the nonce).
 */
function konussun_register_setting() {
	register_setting(
		'konussun',
		KONUSSUN_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'konussun_sanitize_settings',
			'default'           => array(
				'key'     => '',
				'enabled' => 1,
			),
		)
	);
}
add_action( 'admin_init', 'konussun_register_setting' );

/**
 * Sanitizes submitted settings. An invalid key is rejected and the previous value kept; an empty key disconnects.
 *
 * @param mixed $input Submitted values.
 * @return array
 */
function konussun_sanitize_settings( $input ) {
	$output = konussun_get_settings();
	$input  = is_array( $input ) ? $input : array();
	$key    = isset( $input['key'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $input['key'] ) ) ) ) : '';
	if ( '' === $key || konussun_is_valid_key( $key ) ) {
		$output['key'] = $key;
	} else {
		add_settings_error(
			KONUSSUN_OPTION,
			'konussun_key',
			__( 'The site key is not valid. It starts with pk_live_ and is shown on your Konuşsun setup page. The previous key was kept.', 'konussun' )
		);
	}
	$output['enabled'] = empty( $input['enabled'] ) ? 0 : 1;
	return $output;
}

/**
 * Settings → Konuşsun.
 */
function konussun_add_settings_page() {
	add_options_page(
		__( 'Konuşsun', 'konussun' ),
		__( 'Konuşsun', 'konussun' ),
		'manage_options',
		'konussun',
		'konussun_render_settings_page'
	);
}
add_action( 'admin_menu', 'konussun_add_settings_page' );

/**
 * Renders the settings page.
 */
function konussun_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings  = konussun_get_settings();
	$connected = konussun_is_valid_key( $settings['key'] );
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'Konuşsun', 'konussun' ); ?></h1>
		<p>
			<?php echo esc_html__( 'Konuşsun is a voice and text AI assistant that answers your visitors using the content of your website. It requires a Konuşsun subscription; you can try it with your own site address on konussun.com without signing up.', 'konussun' ); ?>
		</p>
		<?php if ( konussun_legacy_plugin_active() ) : ?>
			<div class="notice notice-warning inline">
				<p><?php echo esc_html__( 'The older Konuşsun package (konusla) is also active and is showing the assistant. Deactivate and delete it; this plugin replaces it and already uses its site key.', 'konussun' ); ?></p>
			</div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'konussun' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="konussun-key"><?php echo esc_html__( 'Site key', 'konussun' ); ?></label></th>
					<td>
						<input id="konussun-key" name="<?php echo esc_attr( KONUSSUN_OPTION ); ?>[key]" type="text" class="regular-text code" value="<?php echo esc_attr( $settings['key'] ); ?>" placeholder="pk_live_…" autocomplete="off" spellcheck="false">
						<p class="description">
							<?php echo esc_html__( 'Copy it from your Konuşsun setup page or from your account. The key is not a secret; it only works on the domain registered for your subscription.', 'konussun' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Status', 'konussun' ); ?></th>
					<td>
						<label>
							<input name="<?php echo esc_attr( KONUSSUN_OPTION ); ?>[enabled]" type="checkbox" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>>
							<?php echo esc_html__( 'Show the assistant on my site', 'konussun' ); ?>
						</label>
						<p class="description"><?php echo esc_html__( 'The assistant is not shown in WooCommerce cart, checkout and account pages, in the admin area or in feeds.', 'konussun' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<p>
			<?php
			if ( $connected ) {
				echo esc_html__( 'Connected. After saving, use "Verify installation" on your Konuşsun setup page to check your site.', 'konussun' );
			} else {
				echo esc_html__( 'Not connected yet: nothing is loaded on your site until you save a valid site key.', 'konussun' );
			}
			?>
		</p>
		<p>
			<a href="<?php echo esc_url( 'https://konussun.com/kurulum-rehberi/wordpress' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Setup guide', 'konussun' ); ?></a>
			&middot;
			<a href="<?php echo esc_url( 'https://konussun.com/gizlilik' ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Privacy notice', 'konussun' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * On the Plugins screen only: a notice until a site key is saved (it disappears by itself once connected).
 */
function konussun_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'plugins' !== $screen->id ) {
		return;
	}
	$settings = konussun_get_settings();
	if ( konussun_is_valid_key( $settings['key'] ) && ! konussun_legacy_plugin_active() ) {
		return;
	}
	$message = konussun_legacy_plugin_active()
		? __( 'Konuşsun: the older package (konusla) is also active. Deactivate and delete it; this plugin replaces it.', 'konussun' )
		: __( 'Konuşsun is active but not connected yet. Enter your site key to show the assistant.', 'konussun' );
	printf(
		'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
		esc_html( $message ),
		esc_url( admin_url( 'options-general.php?page=konussun' ) ),
		esc_html__( 'Open settings', 'konussun' )
	);
}
add_action( 'admin_notices', 'konussun_admin_notice' );

/**
 * "Settings" link in the plugin row.
 *
 * @param array $links Action links.
 * @return array
 */
function konussun_action_links( $links ) {
	array_unshift(
		$links,
		sprintf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'options-general.php?page=konussun' ) ), esc_html__( 'Settings', 'konussun' ) )
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'konussun_action_links' );
