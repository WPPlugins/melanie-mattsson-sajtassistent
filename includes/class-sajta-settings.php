<?php
/**
 * Settings storage and the list of available one-click fixes.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds the plugin's on/off switches.
 */
class Sajta_Settings {

	const OPTION = 'sajta_settings';

	/**
	 * Switch names. Kept apart from toggles() so the plugin can read its
	 * settings early without loading translations too soon.
	 */
	const KEYS = array(
		'disable_file_edit',
		'limit_logins',
		'generic_login_errors',
		'disable_xmlrpc',
		'block_user_enum',
		'hide_version',
		'security_headers',
		'disable_emojis',
		'disable_embeds',
		'limit_revisions',
		'slow_heartbeat',
		'anonymize_comment_ip',
		'youtube_nocookie',
		'remove_google_fonts',
	);

	/**
	 * Every switch the plugin offers, grouped by area.
	 *
	 * @return array<string, array{area: string, label: string, help: string}>
	 */
	public static function toggles() {
		return array(
			// Security.
			'disable_file_edit'  => array(
				'area'  => 'security',
				'label' => __( 'Turn off the code editor in the admin', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Stops anyone who gets into an admin account from changing theme and plugin code directly in WordPress.', 'melanie-mattsson-sajtassistent' ),
			),
			'limit_logins'       => array(
				'area'  => 'security',
				'label' => __( 'Limit login attempts', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'After 5 wrong passwords from the same address, that address has to wait 15 minutes. This stops password-guessing robots.', 'melanie-mattsson-sajtassistent' ),
			),
			'generic_login_errors' => array(
				'area'  => 'security',
				'label' => __( 'Hide whether a username exists on failed login', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Shows the same message for a wrong username and a wrong password, so attackers cannot find out which usernames exist.', 'melanie-mattsson-sajtassistent' ),
			),
			'disable_xmlrpc'     => array(
				'area'  => 'security',
				'label' => __( 'Turn off XML-RPC', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'An old remote interface that is often used for password attacks. Leave it on only if you post from an old app that needs it.', 'melanie-mattsson-sajtassistent' ),
			),
			'block_user_enum'    => array(
				'area'  => 'security',
				'label' => __( 'Hide the list of usernames from visitors', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Stops visitors from finding usernames through author links or the public user list in the REST API.', 'melanie-mattsson-sajtassistent' ),
			),
			'hide_version'       => array(
				'area'  => 'security',
				'label' => __( 'Hide the WordPress version number', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Removes the version number from the page code, so robots cannot easily look for known holes in your version.', 'melanie-mattsson-sajtassistent' ),
			),
			'security_headers'   => array(
				'area'  => 'security',
				'label' => __( 'Send basic security headers', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Tells browsers to block some common tricks, such as showing your site inside someone else\'s page.', 'melanie-mattsson-sajtassistent' ),
			),
			// Speed.
			'disable_emojis'     => array(
				'area'  => 'speed',
				'label' => __( 'Remove the emoji script', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'WordPress loads an extra script on every page to draw emojis. All modern browsers can do this on their own.', 'melanie-mattsson-sajtassistent' ),
			),
			'disable_embeds'     => array(
				'area'  => 'speed',
				'label' => __( 'Remove embed discovery code', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Removes code that lets other sites embed your posts. Embedding YouTube and similar on your own site still works.', 'melanie-mattsson-sajtassistent' ),
			),
			'limit_revisions'    => array(
				'area'  => 'speed',
				'label' => __( 'Keep at most 5 saved versions per page', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'WordPress saves every version of every page forever. Keeping the 5 latest stops the database from growing without end.', 'melanie-mattsson-sajtassistent' ),
			),
			'slow_heartbeat'     => array(
				'area'  => 'speed',
				'label' => __( 'Calm down background requests in the admin', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'The admin asks the server for updates every 15 seconds. Once a minute is enough and lowers the load on cheap hosting.', 'melanie-mattsson-sajtassistent' ),
			),
			// GDPR.
			'anonymize_comment_ip' => array(
				'area'  => 'gdpr',
				'label' => __( 'Shorten IP addresses on new comments', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'An IP address is personal data. This keeps only the first part of the address, which is enough to fight spam.', 'melanie-mattsson-sajtassistent' ),
			),
			'youtube_nocookie'   => array(
				'area'  => 'gdpr',
				'label' => __( 'Use YouTube\'s privacy-enhanced mode', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Embedded YouTube videos are loaded from youtube-nocookie.com, which does not set tracking cookies until the visitor presses play.', 'melanie-mattsson-sajtassistent' ),
			),
			'remove_google_fonts' => array(
				'area'  => 'gdpr',
				'label' => __( 'Stop loading fonts from Google', 'melanie-mattsson-sajtassistent' ),
				'help'  => __( 'Loading Google Fonts sends every visitor\'s IP address to Google. In 2022 a German court ordered a site owner to pay damages for this. Your site will use the theme\'s backup font instead, so check how it looks afterwards.', 'melanie-mattsson-sajtassistent' ),
			),
		);
	}

	/**
	 * All saved values, with missing ones set to off.
	 *
	 * @return array<string, bool>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$values = array();
		foreach ( self::KEYS as $key ) {
			$values[ $key ] = ! empty( $saved[ $key ] );
		}
		return $values;
	}

	/**
	 * Whether one switch is on.
	 *
	 * @param string $key Switch name.
	 * @return bool
	 */
	public static function on( $key ) {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) && ! empty( $saved[ $key ] );
	}

	/**
	 * Turn one switch on or off.
	 *
	 * @param string $key   Switch name.
	 * @param bool   $value New value.
	 * @return bool False if the switch does not exist.
	 */
	public static function set( $key, $value ) {
		if ( ! in_array( $key, self::KEYS, true ) ) {
			return false;
		}
		$values         = self::all();
		$values[ $key ] = (bool) $value;
		update_option( self::OPTION, $values );
		return true;
	}

	/**
	 * Keep only known switches, as booleans.
	 *
	 * @param mixed $input Raw form input.
	 * @return array<string, bool>
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = array();
		foreach ( self::KEYS as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}
		return $clean;
	}

	/**
	 * Create the option on activation. Everything starts off, so nothing
	 * changes on the site until the owner chooses it.
	 */
	public static function activate() {
		add_option( self::OPTION, self::sanitize( array() ) );
	}
}
