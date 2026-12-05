<?php
/**
 * Scans the public home page for third-party services.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Looks at the home page the way a visitor sees it and lists services
 * that send visitor data to other companies.
 */
class Sajta_Scanner {

	const OPTION = 'sajta_scan';

	/**
	 * Known services and how to spot them in the page code.
	 *
	 * @return array<string, array{name: string, patterns: string[], consent: bool, advice: string}>
	 */
	public static function services() {
		return array(
			'google_fonts'     => array(
				'name'     => 'Google Fonts',
				'patterns' => array( 'fonts.googleapis.com', 'fonts.gstatic.com' ),
				'consent'  => false,
				'advice'   => __( 'Sends every visitor\'s IP address to Google. Turn on "Stop loading fonts from Google", or use a plugin that stores the fonts on your own server.', 'melanie-mattsson-sajtassistent' ),
			),
			'google_analytics' => array(
				'name'     => 'Google Analytics / Tag Manager',
				'patterns' => array( 'google-analytics.com', 'googletagmanager.com', 'gtag/js' ),
				'consent'  => true,
				'advice'   => __( 'Needs the visitor\'s consent before it loads. In 2023 the Swedish Data Protection Authority (IMY) fined Swedish companies for how they used Google Analytics.', 'melanie-mattsson-sajtassistent' ),
			),
			'meta_pixel'       => array(
				'name'     => 'Meta (Facebook) Pixel',
				'patterns' => array( 'connect.facebook.net', 'fbevents.js' ),
				'consent'  => true,
				'advice'   => __( 'Tracks visitors for advertising and needs consent before it loads.', 'melanie-mattsson-sajtassistent' ),
			),
			'tiktok_pixel'     => array(
				'name'     => 'TikTok Pixel',
				'patterns' => array( 'analytics.tiktok.com' ),
				'consent'  => true,
				'advice'   => __( 'Tracks visitors for advertising and needs consent before it loads.', 'melanie-mattsson-sajtassistent' ),
			),
			'linkedin'         => array(
				'name'     => 'LinkedIn Insight Tag',
				'patterns' => array( 'snap.licdn.com' ),
				'consent'  => true,
				'advice'   => __( 'Tracks visitors for advertising and needs consent before it loads.', 'melanie-mattsson-sajtassistent' ),
			),
			'hotjar'           => array(
				'name'     => 'Hotjar',
				'patterns' => array( 'static.hotjar.com' ),
				'consent'  => true,
				'advice'   => __( 'Records how visitors use the page and needs consent before it loads.', 'melanie-mattsson-sajtassistent' ),
			),
			'youtube'          => array(
				'name'     => 'YouTube',
				'patterns' => array( 'youtube.com/embed' ),
				'consent'  => true,
				'advice'   => __( 'Normal YouTube embeds set tracking cookies. Turn on "Use YouTube\'s privacy-enhanced mode".', 'melanie-mattsson-sajtassistent' ),
			),
			'google_maps'      => array(
				'name'     => 'Google Maps',
				'patterns' => array( 'maps.googleapis.com', 'google.com/maps/embed' ),
				'consent'  => true,
				'advice'   => __( 'An embedded map sends visitor data to Google. Consider a picture of the map that links to Google Maps instead.', 'melanie-mattsson-sajtassistent' ),
			),
			'recaptcha'        => array(
				'name'     => 'Google reCAPTCHA',
				'patterns' => array( 'google.com/recaptcha', 'recaptcha/api.js' ),
				'consent'  => false,
				'advice'   => __( 'Sends visitor data to Google. Mention it in your privacy policy, or switch to a privacy-friendly spam check.', 'melanie-mattsson-sajtassistent' ),
			),
			'gravatar'         => array(
				'name'     => 'Gravatar',
				'patterns' => array( 'gravatar.com/avatar' ),
				'consent'  => false,
				'advice'   => __( 'Profile pictures are loaded from Gravatar, which receives a code made from the commenter\'s email address. You can turn avatars off under Settings > Discussion.', 'melanie-mattsson-sajtassistent' ),
			),
		);
	}

	/**
	 * Words in the page that suggest a cookie consent tool is present.
	 *
	 * @return string[]
	 */
	private static function consent_markers() {
		return array( 'cookieyes', 'complianz', 'cookiebot', 'cookie-law-info', 'cookie-notice', 'real-cookie-banner', 'borlabs', 'iubenda', 'usercentrics', 'moove_gdpr', 'cmplz', 'onetrust', 'termly' );
	}

	/**
	 * Fetch the home page and record what is found.
	 *
	 * @return array{time: int, error: string, found: string[], consent_tool: bool}
	 */
	public static function run() {
		$result = array(
			'time'         => time(),
			'error'        => '',
			'found'        => array(),
			'consent_tool' => false,
		);

		$response = wp_remote_get(
			home_url( '/' ),
			array(
				'timeout'     => 15,
				'redirection' => 3,
				'user-agent'  => 'Sajtassistent/' . SAJTA_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			$result['error'] = $response->get_error_message();
		} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			/* translators: %d: HTTP status code. */
			$result['error'] = sprintf( __( 'The home page answered with code %d.', 'melanie-mattsson-sajtassistent' ), (int) wp_remote_retrieve_response_code( $response ) );
		} else {
			$html = strtolower( (string) wp_remote_retrieve_body( $response ) );
			foreach ( self::services() as $id => $service ) {
				foreach ( $service['patterns'] as $pattern ) {
					if ( false !== strpos( $html, $pattern ) ) {
						$result['found'][] = $id;
						break;
					}
				}
			}
			foreach ( self::consent_markers() as $marker ) {
				if ( false !== strpos( $html, $marker ) ) {
					$result['consent_tool'] = true;
					break;
				}
			}
		}

		update_option( self::OPTION, $result, false );
		return $result;
	}

	/**
	 * The last scan, or null if none has run.
	 *
	 * @return array|null
	 */
	public static function last() {
		$scan = get_option( self::OPTION );
		return is_array( $scan ) ? $scan : null;
	}
}
