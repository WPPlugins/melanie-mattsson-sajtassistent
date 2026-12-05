<?php
/**
 * The health check.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs every check and works out the score.
 */
class Sajta_Checks {

	/**
	 * Build one check result.
	 *
	 * @param string     $id     Check id.
	 * @param string     $area   security, speed, gdpr or basics.
	 * @param string     $status good, warn or bad.
	 * @param string     $title  Short plain-language headline.
	 * @param string     $text   What it means and what to do.
	 * @param array|null $fix    How to fix it, see Sajta_Admin::render_fix().
	 * @return array
	 */
	private static function result( $id, $area, $status, $title, $text, $fix = null ) {
		return compact( 'id', 'area', 'status', 'title', 'text', 'fix' );
	}

	/**
	 * Run all checks.
	 *
	 * @return array[]
	 */
	public static function run() {
		$checks = array_merge(
			self::basics(),
			self::security(),
			self::speed(),
			self::gdpr()
		);

		/**
		 * Lets add-ons add or change checks.
		 *
		 * @param array[] $checks Check results.
		 */
		return apply_filters( 'sajta_checks', $checks );
	}

	/**
	 * Score from 0 to 100. A warning counts as half.
	 *
	 * @param array[] $checks Check results.
	 * @return int
	 */
	public static function score( $checks ) {
		if ( empty( $checks ) ) {
			return 100;
		}
		$points = 0;
		foreach ( $checks as $check ) {
			if ( 'good' === $check['status'] ) {
				$points += 2;
			} elseif ( 'warn' === $check['status'] ) {
				++$points;
			}
		}
		return (int) round( $points / ( count( $checks ) * 2 ) * 100 );
	}

	/**
	 * A fix that turns on one of our switches, or nothing if it is already on.
	 *
	 * @param string $key Switch name.
	 * @return array
	 */
	private static function toggle_fix( $key ) {
		return array(
			'type' => 'toggle',
			'key'  => $key,
		);
	}

	/**
	 * Updates, PHP, HTTPS, backups.
	 *
	 * @return array[]
	 */
	private static function basics() {
		$out = array();

		// WordPress itself. Reads the update data WordPress already stores.
		$core_data = get_site_transient( 'update_core' );
		$core      = ( is_object( $core_data ) && isset( $core_data->updates ) ) ? $core_data->updates : array();
		$core_new  = false;
		if ( is_array( $core ) ) {
			foreach ( $core as $offer ) {
				if ( isset( $offer->response ) && 'upgrade' === $offer->response ) {
					$core_new = true;
				}
			}
		}
		$out[] = $core_new
			? self::result( 'core_update', 'basics', 'bad', __( 'WordPress needs to be updated', 'melanie-mattsson-sajtassistent' ), __( 'Updates close security holes. Take a backup and then update.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'update-core.php' ), 'label' => __( 'Go to updates', 'melanie-mattsson-sajtassistent' ) ) )
			: self::result( 'core_update', 'basics', 'good', __( 'WordPress is up to date', 'melanie-mattsson-sajtassistent' ), __( 'You have the latest version.', 'melanie-mattsson-sajtassistent' ) );

		// Plugins and themes.
		$plugin_updates = get_site_transient( 'update_plugins' );
		$theme_updates  = get_site_transient( 'update_themes' );
		$count          = ( is_object( $plugin_updates ) && ! empty( $plugin_updates->response ) ? count( $plugin_updates->response ) : 0 )
			+ ( is_object( $theme_updates ) && ! empty( $theme_updates->response ) ? count( $theme_updates->response ) : 0 );
		$out[]          = $count > 0
			? self::result(
				'ext_updates',
				'basics',
				'bad',
				/* translators: %d: number of updates. */
				sprintf( _n( '%d plugin or theme needs updating', '%d plugins or themes need updating', $count, 'melanie-mattsson-sajtassistent' ), $count ),
				__( 'Old plugins are the most common way sites get hacked.', 'melanie-mattsson-sajtassistent' ),
				array( 'type' => 'link', 'url' => admin_url( 'update-core.php' ), 'label' => __( 'Go to updates', 'melanie-mattsson-sajtassistent' ) )
			)
			: self::result( 'ext_updates', 'basics', 'good', __( 'All plugins and themes are up to date', 'melanie-mattsson-sajtassistent' ), __( 'Nothing is waiting to be updated.', 'melanie-mattsson-sajtassistent' ) );

		// Inactive plugins. get_plugins() is loaded on admin pages; if it is not available the check is skipped.
		if ( function_exists( 'get_plugins' ) ) {
			$inactive = count( get_plugins() ) - count( (array) get_option( 'active_plugins', array() ) );
			$out[]    = $inactive > 0
				? self::result(
					'inactive_plugins',
					'basics',
					'warn',
					/* translators: %d: number of plugins. */
					sprintf( _n( '%d plugin is installed but not in use', '%d plugins are installed but not in use', $inactive, 'melanie-mattsson-sajtassistent' ), $inactive ),
					__( 'Plugins you don\'t use can still contain security holes. Delete the ones you don\'t need.', 'melanie-mattsson-sajtassistent' ),
					array( 'type' => 'link', 'url' => admin_url( 'plugins.php?plugin_status=inactive' ), 'label' => __( 'Show unused plugins', 'melanie-mattsson-sajtassistent' ) )
				)
				: self::result( 'inactive_plugins', 'basics', 'good', __( 'No unused plugins', 'melanie-mattsson-sajtassistent' ), __( 'Every installed plugin is in use.', 'melanie-mattsson-sajtassistent' ) );
		}

		// PHP.
		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			$status = 'bad';
		} elseif ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
			$status = 'warn';
		} else {
			$status = 'good';
		}
		$out[] = self::result(
			'php',
			'basics',
			$status,
			/* translators: %s: PHP version. */
			sprintf( __( 'Your server runs PHP %s', 'melanie-mattsson-sajtassistent' ), PHP_VERSION ),
			'good' === $status
				? __( 'That is a modern version.', 'melanie-mattsson-sajtassistent' )
				: __( 'PHP is the language WordPress runs on. Old versions get no security fixes and are slower. Ask your web host to switch to PHP 8.2 or newer, it is usually one click in their control panel.', 'melanie-mattsson-sajtassistent' )
		);

		// HTTPS.
		$https = 0 === strpos( home_url(), 'https://' );
		$out[] = $https
			? self::result( 'https', 'basics', 'good', __( 'The site uses a secure connection (https)', 'melanie-mattsson-sajtassistent' ), __( 'Visitors see the padlock in the browser.', 'melanie-mattsson-sajtassistent' ) )
			: self::result( 'https', 'basics', 'bad', __( 'The site does not use a secure connection (https)', 'melanie-mattsson-sajtassistent' ), __( 'Without https, passwords and form data travel unprotected and browsers warn visitors. Most web hosts give you a free certificate. Turn it on there, then change the address under Settings > General.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'options-general.php' ), 'label' => __( 'Open general settings', 'melanie-mattsson-sajtassistent' ) ) );

		// Backups.
		$backup_plugins = array( 'updraftplus', 'backwpup', 'duplicator', 'jetpack', 'all-in-one-wp-migration', 'blogvault-real-time-backup', 'wpvivid-backuprestore', 'backup-backup', 'solid-backups', 'backupbuddy' );
		$has_backup     = false;
		foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
			if ( in_array( dirname( $plugin ), $backup_plugins, true ) ) {
				$has_backup = true;
				break;
			}
		}
		$out[] = $has_backup
			? self::result( 'backup', 'basics', 'good', __( 'A backup plugin is active', 'melanie-mattsson-sajtassistent' ), __( 'Check now and then that the backups are actually stored somewhere other than the site itself.', 'melanie-mattsson-sajtassistent' ) )
			: self::result( 'backup', 'basics', 'warn', __( 'No backup plugin found', 'melanie-mattsson-sajtassistent' ), __( 'Your web host may take backups for you, so check that first. If not, install a free backup plugin such as UpdraftPlus and save the backups to cloud storage.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'plugin-install.php?s=backup&tab=search&type=term' ), 'label' => __( 'Find a backup plugin', 'melanie-mattsson-sajtassistent' ) ) );

		// Search engines.
		$out[] = '0' === (string) get_option( 'blog_public' )
			? self::result( 'search_engines', 'basics', 'warn', __( 'Search engines are asked not to show your site', 'melanie-mattsson-sajtassistent' ), __( 'This is right while you are building the site, but must be turned off when it goes live, otherwise customers can\'t find you on Google.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'options-reading.php' ), 'label' => __( 'Open reading settings', 'melanie-mattsson-sajtassistent' ) ) )
			: self::result( 'search_engines', 'basics', 'good', __( 'Search engines can find your site', 'melanie-mattsson-sajtassistent' ), __( 'Your site is open to Google and other search engines.', 'melanie-mattsson-sajtassistent' ) );

		return $out;
	}

	/**
	 * Security checks.
	 *
	 * @return array[]
	 */
	private static function security() {
		$out = array();

		// A user called "admin".
		$admin = get_user_by( 'login', 'admin' );
		$out[] = $admin
			? self::result( 'admin_user', 'security', 'bad', __( 'There is a user called "admin"', 'melanie-mattsson-sajtassistent' ), __( '"admin" is the first username robots try. Create a new administrator with another name, log in as that user, and delete "admin" (you can move its content to the new user).', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'user-new.php' ), 'label' => __( 'Add a new user', 'melanie-mattsson-sajtassistent' ) ) )
			: self::result( 'admin_user', 'security', 'good', __( 'No user is called "admin"', 'melanie-mattsson-sajtassistent' ), __( 'Robots can\'t guess the most common username.', 'melanie-mattsson-sajtassistent' ) );

		// Debug output.
		$debug_display = defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY );
		$out[]         = $debug_display
			? self::result( 'debug', 'security', 'bad', __( 'Error messages are shown to visitors', 'melanie-mattsson-sajtassistent' ), __( 'Debug mode is on and shows technical errors on the site. They can reveal details about your server. Ask your developer or web host to set WP_DEBUG to false in wp-config.php.', 'melanie-mattsson-sajtassistent' ) )
			: self::result( 'debug', 'security', 'good', __( 'Error messages are hidden from visitors', 'melanie-mattsson-sajtassistent' ), __( 'Technical errors are not shown on the site.', 'melanie-mattsson-sajtassistent' ) );

		// Open registration with a powerful role.
		if ( get_option( 'users_can_register' ) ) {
			$role  = (string) get_option( 'default_role' );
			$risky = in_array( $role, array( 'administrator', 'editor', 'author', 'shop_manager' ), true );
			$out[] = $risky
				? self::result(
					'registration',
					'security',
					'bad',
					__( 'Anyone can register and get extra rights', 'melanie-mattsson-sajtassistent' ),
					/* translators: %s: role name. */
					sprintf( __( 'New users automatically get the role "%s". Change it to Subscriber or turn off registration.', 'melanie-mattsson-sajtassistent' ), $role ),
					array( 'type' => 'link', 'url' => admin_url( 'options-general.php' ), 'label' => __( 'Open general settings', 'melanie-mattsson-sajtassistent' ) )
				)
				: self::result( 'registration', 'security', 'warn', __( 'Anyone can register on the site', 'melanie-mattsson-sajtassistent' ), __( 'That is fine for a shop or a member site. If you don\'t need it, turn it off to avoid fake accounts.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'options-general.php' ), 'label' => __( 'Open general settings', 'melanie-mattsson-sajtassistent' ) ) );
		} else {
			$out[] = self::result( 'registration', 'security', 'good', __( 'Visitors can\'t create accounts', 'melanie-mattsson-sajtassistent' ), __( 'Only you decide who gets a login.', 'melanie-mattsson-sajtassistent' ) );
		}

		// Our switches.
		$out[] = self::switch_check(
			'disable_file_edit',
			'security',
			'bad',
			( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ),
			__( 'Code can be edited from the admin', 'melanie-mattsson-sajtassistent' ),
			__( 'Code editing in the admin is turned off', 'melanie-mattsson-sajtassistent' )
		);
		$out[] = self::switch_check( 'limit_logins', 'security', 'bad', false, __( 'Robots can guess passwords without limit', 'melanie-mattsson-sajtassistent' ), __( 'Login attempts are limited', 'melanie-mattsson-sajtassistent' ) );
		$out[] = self::switch_check( 'disable_xmlrpc', 'security', 'warn', false, __( 'XML-RPC is turned on', 'melanie-mattsson-sajtassistent' ), __( 'XML-RPC is turned off', 'melanie-mattsson-sajtassistent' ) );
		$out[] = self::switch_check( 'block_user_enum', 'security', 'warn', false, __( 'Visitors can find out usernames', 'melanie-mattsson-sajtassistent' ), __( 'Usernames are hidden from visitors', 'melanie-mattsson-sajtassistent' ) );
		$out[] = self::switch_check( 'security_headers', 'security', 'warn', false, __( 'Basic security headers are missing', 'melanie-mattsson-sajtassistent' ), __( 'Basic security headers are sent', 'melanie-mattsson-sajtassistent' ) );

		return $out;
	}

	/**
	 * Speed checks.
	 *
	 * @return array[]
	 */
	private static function speed() {
		global $wpdb;
		$out = array();

		// Autoloaded options are read on every page view.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$autoload = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto-on','auto')" );
		$mb       = $autoload / 1024 / 1024;
		$out[]    = $mb > 1
			? self::result(
				'autoload',
				'speed',
				'warn',
				/* translators: %s: size in MB. */
				sprintf( __( 'WordPress reads %s MB of settings on every page view', 'melanie-mattsson-sajtassistent' ), number_format_i18n( $mb, 1 ) ),
				__( 'This usually comes from plugins you have removed that left data behind. Ask your developer to clean up the options table.', 'melanie-mattsson-sajtassistent' )
			)
			: self::result( 'autoload', 'speed', 'good', __( 'The settings WordPress loads on every page are small', 'melanie-mattsson-sajtassistent' ), __( 'No unnecessary data slows down each page view.', 'melanie-mattsson-sajtassistent' ) );

		// Clutter in the database.
		$counts = Sajta_Cleanup::counts();
		$total  = array_sum( $counts );
		$out[]  = $total > 200
			? self::result(
				'clutter',
				'speed',
				'warn',
				/* translators: %s: number of items. */
				sprintf( __( 'The database holds %s items you can clean away', 'melanie-mattsson-sajtassistent' ), number_format_i18n( $total ) ),
				__( 'Old versions, drafts, trash and spam make the database bigger and slower.', 'melanie-mattsson-sajtassistent' ),
				array( 'type' => 'action', 'action' => 'cleanup', 'label' => __( 'Clean up now', 'melanie-mattsson-sajtassistent' ) )
			)
			: self::result( 'clutter', 'speed', 'good', __( 'The database is tidy', 'melanie-mattsson-sajtassistent' ), __( 'There is little old clutter in the database.', 'melanie-mattsson-sajtassistent' ) );

		// Many active plugins.
		$active = count( (array) get_option( 'active_plugins', array() ) );
		$out[]  = $active > 30
			? self::result(
				'plugin_count',
				'speed',
				'warn',
				/* translators: %d: number of plugins. */
				sprintf( __( '%d plugins are active', 'melanie-mattsson-sajtassistent' ), $active ),
				__( 'Each plugin adds work to every page view. See if some do the same job or are no longer needed.', 'melanie-mattsson-sajtassistent' )
			)
			: self::result(
				'plugin_count',
				'speed',
				'good',
				/* translators: %d: number of plugins. */
				sprintf( __( '%d active plugins is a reasonable number', 'melanie-mattsson-sajtassistent' ), $active ),
				__( 'The number of plugins is not a problem.', 'melanie-mattsson-sajtassistent' )
			);

		$out[] = self::switch_check( 'disable_emojis', 'speed', 'warn', false, __( 'An extra emoji script loads on every page', 'melanie-mattsson-sajtassistent' ), __( 'The emoji script is removed', 'melanie-mattsson-sajtassistent' ) );
		$out[] = self::switch_check( 'limit_revisions', 'speed', 'warn', ( defined( 'WP_POST_REVISIONS' ) && is_int( WP_POST_REVISIONS ) && WP_POST_REVISIONS >= 0 && WP_POST_REVISIONS <= 10 ), __( 'Every saved version of every page is kept forever', 'melanie-mattsson-sajtassistent' ), __( 'The number of saved versions is limited', 'melanie-mattsson-sajtassistent' ) );

		return $out;
	}

	/**
	 * GDPR checks.
	 *
	 * @return array[]
	 */
	private static function gdpr() {
		$out = array();

		// Privacy policy.
		$page_id = (int) get_option( 'wp_page_for_privacy_policy' );
		$page    = $page_id ? get_post( $page_id ) : null;
		$out[]   = ( $page && 'publish' === $page->post_status )
			? self::result( 'privacy_policy', 'gdpr', 'good', __( 'The site has a published privacy policy', 'melanie-mattsson-sajtassistent' ), __( 'Read through it now and then so it matches the services you actually use.', 'melanie-mattsson-sajtassistent' ) )
			: self::result( 'privacy_policy', 'gdpr', 'bad', __( 'The privacy policy is missing or not published', 'melanie-mattsson-sajtassistent' ), __( 'GDPR requires you to tell visitors what personal data you collect and why. WordPress has a template you can fill in.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'options-privacy.php' ), 'label' => __( 'Open privacy settings', 'melanie-mattsson-sajtassistent' ) ) );

		$out[] = self::switch_check( 'anonymize_comment_ip', 'gdpr', 'warn', false, __( 'Full IP addresses are saved with comments', 'melanie-mattsson-sajtassistent' ), __( 'IP addresses on comments are shortened', 'melanie-mattsson-sajtassistent' ) );

		// Third-party services found on the home page.
		$scan = Sajta_Scanner::last();
		$fix  = array( 'type' => 'action', 'action' => 'scan', 'label' => __( 'Scan the home page', 'melanie-mattsson-sajtassistent' ) );
		if ( ! $scan ) {
			$out[] = self::result( 'scan', 'gdpr', 'warn', __( 'The home page has not been scanned yet', 'melanie-mattsson-sajtassistent' ), __( 'The scan looks for services that send visitor data to other companies, such as Google Analytics, Facebook and Google Fonts.', 'melanie-mattsson-sajtassistent' ), $fix );
			return $out;
		}
		if ( '' !== $scan['error'] ) {
			$out[] = self::result(
				'scan',
				'gdpr',
				'warn',
				__( 'The home page could not be scanned', 'melanie-mattsson-sajtassistent' ),
				/* translators: %s: error message. */
				sprintf( __( 'The site could not load its own home page (%s). Some web hosts block this. Try again later.', 'melanie-mattsson-sajtassistent' ), $scan['error'] ),
				$fix
			);
			return $out;
		}

		$services      = Sajta_Scanner::services();
		$needs_consent = false;
		foreach ( $scan['found'] as $id ) {
			if ( ! isset( $services[ $id ] ) ) {
				continue;
			}
			$service = $services[ $id ];
			// Already handled by one of our switches since the scan ran.
			if ( ( 'google_fonts' === $id && Sajta_Settings::on( 'remove_google_fonts' ) ) || ( 'youtube' === $id && Sajta_Settings::on( 'youtube_nocookie' ) ) ) {
				continue;
			}
			if ( $service['consent'] ) {
				$needs_consent = true;
			}
			$item_fix = null;
			if ( 'google_fonts' === $id ) {
				$item_fix = self::toggle_fix( 'remove_google_fonts' );
			} elseif ( 'youtube' === $id ) {
				$item_fix = self::toggle_fix( 'youtube_nocookie' );
			}
			$out[] = self::result(
				'svc_' . $id,
				'gdpr',
				'warn',
				/* translators: %s: service name. */
				sprintf( __( 'The home page uses %s', 'melanie-mattsson-sajtassistent' ), $service['name'] ),
				$service['advice'],
				$item_fix
			);
		}

		if ( $needs_consent && ! $scan['consent_tool'] ) {
			$out[] = self::result( 'consent', 'gdpr', 'bad', __( 'Tracking runs without a cookie banner', 'melanie-mattsson-sajtassistent' ), __( 'The services above need the visitor\'s consent before they load, but no cookie consent tool was found. Install a cookie banner plugin that blocks them until the visitor says yes.', 'melanie-mattsson-sajtassistent' ), array( 'type' => 'link', 'url' => admin_url( 'plugin-install.php?s=cookie+consent&tab=search&type=term' ), 'label' => __( 'Find a cookie banner', 'melanie-mattsson-sajtassistent' ) ) );
		} elseif ( empty( $scan['found'] ) ) {
			$out[] = self::result( 'scan', 'gdpr', 'good', __( 'No tracking services found on the home page', 'melanie-mattsson-sajtassistent' ), __( 'Pages with forms, maps or videos may still use them, so check those pages too.', 'melanie-mattsson-sajtassistent' ), $fix );
		} elseif ( $scan['consent_tool'] ) {
			$out[] = self::result( 'scan', 'gdpr', 'good', __( 'A cookie consent tool was found', 'melanie-mattsson-sajtassistent' ), __( 'Check that it really blocks the services above until the visitor says yes.', 'melanie-mattsson-sajtassistent' ), $fix );
		} else {
			$out[] = self::result( 'scan', 'gdpr', 'good', __( 'No services that need a cookie banner were found', 'melanie-mattsson-sajtassistent' ), __( 'Fix the points above, and check pages with forms, maps or videos too.', 'melanie-mattsson-sajtassistent' ), $fix );
		}

		return $out;
	}

	/**
	 * A check that is good when one of our switches is on (or the site
	 * already handles it some other way).
	 *
	 * @param string $key        Switch name.
	 * @param string $area       Area.
	 * @param string $bad_status Status when off.
	 * @param bool   $handled    True if the site already handles this another way.
	 * @param string $bad_title  Title when off.
	 * @param string $good_title Title when on.
	 * @return array
	 */
	private static function switch_check( $key, $area, $bad_status, $handled, $bad_title, $good_title ) {
		$toggles = Sajta_Settings::toggles();
		if ( $handled || Sajta_Settings::on( $key ) ) {
			return self::result( 'sw_' . $key, $area, 'good', $good_title, $toggles[ $key ]['help'] );
		}
		return self::result( 'sw_' . $key, $area, $bad_status, $bad_title, $toggles[ $key ]['help'], self::toggle_fix( $key ) );
	}
}
