<?php
/**
 * Limits failed logins per IP address.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Locks an address out for a while after too many wrong passwords.
 */
class Sajta_Login_Limiter {

	const MAX_TRIES = 5;
	const WINDOW    = 900; // 15 minutes, in seconds.

	/**
	 * Register hooks when the switch is on.
	 */
	public static function init() {
		if ( ! Sajta_Settings::on( 'limit_logins' ) ) {
			return;
		}
		add_filter( 'authenticate', array( __CLASS__, 'check_lockout' ), 30, 1 );
		add_action( 'wp_login_failed', array( __CLASS__, 'record_failure' ) );
		add_action( 'wp_login', array( __CLASS__, 'clear' ) );
	}

	/**
	 * The visitor's address. Only REMOTE_ADDR is used, because forwarded
	 * headers can be faked by the attacker.
	 *
	 * @return string
	 */
	private static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Transient key for an address. Hashed so no raw IP is stored.
	 *
	 * @param string $kind 'tries' or 'lock'.
	 * @return string
	 */
	private static function key( $kind ) {
		return 'sajta_' . $kind . '_' . substr( wp_hash( self::ip() ), 0, 20 );
	}

	/**
	 * Stop the login if the address is locked out.
	 *
	 * @param WP_User|WP_Error|null $user Result so far.
	 * @return WP_User|WP_Error|null
	 */
	public static function check_lockout( $user ) {
		if ( '' === self::ip() ) {
			return $user;
		}
		$until = (int) get_transient( self::key( 'lock' ) );
		if ( $until > time() ) {
			$minutes = max( 1, (int) ceil( ( $until - time() ) / 60 ) );
			return new WP_Error(
				'sajta_locked',
				'<span class="sajta-locked"></span>' . sprintf(
					/* translators: %d: minutes left. */
					_n(
						'Too many failed login attempts. Please try again in %d minute.',
						'Too many failed login attempts. Please try again in %d minutes.',
						$minutes,
						'melanie-mattsson-sajtassistent'
					),
					$minutes
				)
			);
		}
		return $user;
	}

	/**
	 * Count a failed login and lock the address when it reaches the limit.
	 */
	public static function record_failure() {
		if ( '' === self::ip() ) {
			return;
		}
		if ( (int) get_transient( self::key( 'lock' ) ) > time() ) {
			return; // Already locked; don't extend it.
		}
		$tries = (int) get_transient( self::key( 'tries' ) ) + 1;
		if ( $tries >= self::MAX_TRIES ) {
			set_transient( self::key( 'lock' ), time() + self::WINDOW, self::WINDOW );
			delete_transient( self::key( 'tries' ) );
			$count = (int) get_option( 'sajta_lockouts', 0 );
			update_option( 'sajta_lockouts', $count + 1, false );
			return;
		}
		set_transient( self::key( 'tries' ), $tries, self::WINDOW );
	}

	/**
	 * Reset the counter after a successful login.
	 */
	public static function clear() {
		delete_transient( self::key( 'tries' ) );
	}
}
