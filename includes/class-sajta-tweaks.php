<?php
/**
 * Applies the switches the site owner has turned on.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks for every security, speed and privacy switch.
 */
class Sajta_Tweaks {

	/**
	 * Register hooks for the switches that are on.
	 */
	public static function init() {
		$on = Sajta_Settings::all();

		if ( $on['disable_file_edit'] ) {
			add_filter( 'map_meta_cap', array( __CLASS__, 'block_file_edit' ), 10, 2 );
		}

		if ( $on['generic_login_errors'] ) {
			add_filter( 'login_errors', array( __CLASS__, 'generic_login_error' ) );
		}

		if ( $on['disable_xmlrpc'] ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', array( __CLASS__, 'remove_pingback_methods' ) );
			add_filter( 'wp_headers', array( __CLASS__, 'remove_pingback_header' ) );
			add_filter( 'pings_open', '__return_false', 20 );
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( $on['block_user_enum'] ) {
			add_action( 'template_redirect', array( __CLASS__, 'block_author_scan' ), 1 );
			add_filter( 'rest_endpoints', array( __CLASS__, 'hide_user_endpoints' ) );
		}

		if ( $on['hide_version'] ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}

		if ( $on['security_headers'] ) {
			add_action( 'send_headers', array( __CLASS__, 'send_security_headers' ) );
			add_action( 'login_init', array( __CLASS__, 'send_security_headers' ) );
			add_action( 'admin_init', array( __CLASS__, 'send_security_headers' ) );
		}

		if ( $on['disable_emojis'] ) {
			add_action( 'init', array( __CLASS__, 'remove_emojis' ) );
		}

		if ( $on['disable_embeds'] ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		}

		if ( $on['limit_revisions'] ) {
			add_filter( 'wp_revisions_to_keep', array( __CLASS__, 'revisions_to_keep' ), 10, 1 );
		}

		if ( $on['slow_heartbeat'] ) {
			add_filter( 'heartbeat_settings', array( __CLASS__, 'heartbeat_settings' ) );
		}

		if ( $on['anonymize_comment_ip'] ) {
			add_filter( 'pre_comment_user_ip', array( __CLASS__, 'anonymize_ip' ) );
		}

		if ( $on['youtube_nocookie'] ) {
			add_filter( 'embed_oembed_html', array( __CLASS__, 'youtube_nocookie' ), 10, 2 );
			add_filter( 'render_block_core/embed', array( __CLASS__, 'youtube_nocookie' ), 10, 1 );
		}

		if ( $on['remove_google_fonts'] ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'dequeue_google_fonts' ), PHP_INT_MAX );
			add_action( 'wp_print_styles', array( __CLASS__, 'dequeue_google_fonts' ), PHP_INT_MAX );
			add_filter( 'wp_resource_hints', array( __CLASS__, 'remove_google_hints' ), 10, 2 );
		}
	}

	/**
	 * Take away the right to edit theme and plugin files.
	 *
	 * @param string[] $caps Primitive capabilities.
	 * @param string   $cap  Capability being checked.
	 * @return string[]
	 */
	public static function block_file_edit( $caps, $cap ) {
		if ( in_array( $cap, array( 'edit_themes', 'edit_plugins', 'edit_files' ), true ) ) {
			return array( 'do_not_allow' );
		}
		return $caps;
	}

	/**
	 * One message for every failed login.
	 *
	 * @param string $error Original error text.
	 * @return string
	 */
	public static function generic_login_error( $error ) {
		// Keep our own lockout message, it tells the person what to do.
		if ( false !== strpos( (string) $error, 'sajta-locked' ) ) {
			return $error;
		}
		if ( '' === trim( wp_strip_all_tags( (string) $error ) ) ) {
			return $error;
		}
		return __( '<strong>Error:</strong> The username or password is wrong.', 'melanie-mattsson-sajtassistent' );
	}

	/**
	 * Remove pingback methods, which can be abused for attacks on other sites.
	 *
	 * @param array $methods XML-RPC methods.
	 * @return array
	 */
	public static function remove_pingback_methods( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}

	/**
	 * Remove the X-Pingback header.
	 *
	 * @param array $headers Response headers.
	 * @return array
	 */
	public static function remove_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Send ?author=N scans to the home page for visitors who are not logged in.
	 */
	public static function block_author_scan() {
		if ( is_user_logged_in() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check of a public query var.
		if ( isset( $_GET['author'] ) || is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Hide the user list in the REST API from visitors who are not logged in.
	 *
	 * @param array $endpoints REST endpoints.
	 * @return array
	 */
	public static function hide_user_endpoints( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}

	/**
	 * Send headers that are safe on almost every site.
	 */
	public static function send_security_headers() {
		if ( headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	}

	/**
	 * Remove everything WordPress adds for emojis.
	 */
	public static function remove_emojis() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter(
			'tiny_mce_plugins',
			static function ( $plugins ) {
				return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : $plugins;
			}
		);
	}

	/**
	 * Keep at most 5 revisions, or fewer if the site already asks for fewer.
	 *
	 * @param int $num Revisions WordPress would keep (-1 means all).
	 * @return int
	 */
	public static function revisions_to_keep( $num ) {
		$num = (int) $num;
		if ( $num < 0 || $num > 5 ) {
			return 5;
		}
		return $num;
	}

	/**
	 * Ask the server once a minute instead of every 15 seconds.
	 *
	 * @param array $settings Heartbeat settings.
	 * @return array
	 */
	public static function heartbeat_settings( $settings ) {
		$settings['interval'] = 60;
		return $settings;
	}

	/**
	 * Keep only the first part of an IP address.
	 *
	 * @param string $ip IP address.
	 * @return string
	 */
	public static function anonymize_ip( $ip ) {
		return wp_privacy_anonymize_ip( $ip );
	}

	/**
	 * Swap YouTube embeds to the privacy-enhanced domain.
	 *
	 * @param string $html Embed HTML.
	 * @return string
	 */
	public static function youtube_nocookie( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'youtube.com/embed' ) ) {
			return $html;
		}
		return preg_replace( '#(https?:)?//(www\.)?youtube\.com/embed/#i', 'https://www.youtube-nocookie.com/embed/', $html );
	}

	/**
	 * Remove any stylesheet that loads from Google Fonts.
	 */
	public static function dequeue_google_fonts() {
		$styles = wp_styles();
		foreach ( $styles->registered as $handle => $style ) {
			if ( is_string( $style->src ) && false !== strpos( $style->src, 'fonts.googleapis.com' ) ) {
				wp_dequeue_style( $handle );
				wp_deregister_style( $handle );
			}
		}
	}

	/**
	 * Remove preconnect hints to Google's font servers.
	 *
	 * @param array  $urls          Hint URLs.
	 * @param string $relation_type Hint type.
	 * @return array
	 */
	public static function remove_google_hints( $urls, $relation_type ) {
		if ( ! in_array( $relation_type, array( 'preconnect', 'dns-prefetch' ), true ) ) {
			return $urls;
		}
		return array_values(
			array_filter(
				$urls,
				static function ( $url ) {
					$href = is_array( $url ) ? ( isset( $url['href'] ) ? $url['href'] : '' ) : $url;
					return false === strpos( (string) $href, 'fonts.g' );
				}
			)
		);
	}
}
