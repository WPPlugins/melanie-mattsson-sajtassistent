<?php
/**
 * Admin screens.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Sajtassistent admin page, dashboard widget and form handlers.
 */
class Sajta_Admin {

	const SLUG = 'sajtassistent';
	const CAP  = 'manage_options';

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
		add_action( 'admin_post_sajta_toggle', array( __CLASS__, 'handle_toggle' ) );
		add_action( 'admin_post_sajta_scan', array( __CLASS__, 'handle_scan' ) );
		add_action( 'admin_post_sajta_cleanup', array( __CLASS__, 'handle_cleanup' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SAJTA_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the menu item.
	 */
	public static function menu() {
		add_menu_page(
			__( 'Sajtassistent', 'melanie-mattsson-sajtassistent' ),
			__( 'Sajtassistent', 'melanie-mattsson-sajtassistent' ),
			self::CAP,
			self::SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-shield-alt',
			80
		);
	}

	/**
	 * Register the switches with the Settings API.
	 */
	public static function register_setting() {
		register_setting(
			'sajta_settings_group',
			Sajta_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Sajta_Settings', 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Load the stylesheet on our page and the dashboard.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG === $hook || 'index.php' === $hook ) {
			wp_enqueue_style( 'sajtassistent-admin', SAJTA_URL . 'assets/admin.css', array(), SAJTA_VERSION );
		}
	}

	/**
	 * "Open" link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Open health check', 'melanie-mattsson-sajtassistent' ) . '</a>' );
		return $links;
	}

	/**
	 * URL of our page.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Area names.
	 *
	 * @return array<string, string>
	 */
	private static function areas() {
		return array(
			'basics'   => __( 'Basics', 'melanie-mattsson-sajtassistent' ),
			'security' => __( 'Security', 'melanie-mattsson-sajtassistent' ),
			'speed'    => __( 'Speed', 'melanie-mattsson-sajtassistent' ),
			'gdpr'     => __( 'GDPR and privacy', 'melanie-mattsson-sajtassistent' ),
		);
	}

	/**
	 * Short verdict for a score.
	 *
	 * @param int $score 0-100.
	 * @return string
	 */
	private static function verdict( $score ) {
		if ( $score >= 90 ) {
			return __( 'Your site is in great shape.', 'melanie-mattsson-sajtassistent' );
		}
		if ( $score >= 70 ) {
			return __( 'Good, but there are a few things to fix.', 'melanie-mattsson-sajtassistent' );
		}
		if ( $score >= 50 ) {
			return __( 'Several things need attention. Start at the top of the list.', 'melanie-mattsson-sajtassistent' );
		}
		return __( 'Your site needs help. Start at the top of the list, one thing at a time.', 'melanie-mattsson-sajtassistent' );
	}

	/**
	 * Score colour class.
	 *
	 * @param int $score 0-100.
	 * @return string
	 */
	private static function score_class( $score ) {
		if ( $score >= 80 ) {
			return 'is-good';
		}
		return $score >= 50 ? 'is-warn' : 'is-bad';
	}

	/**
	 * Draw the admin page.
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which tab to show.
		$tab = isset( $_GET['tab'] ) && 'settings' === $_GET['tab'] ? 'settings' : 'check';
		?>
		<div class="wrap sajta">
			<h1><?php esc_html_e( 'Sajtassistent', 'melanie-mattsson-sajtassistent' ); ?></h1>
			<?php self::render_notice(); ?>
			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( self::page_url() ); ?>" class="nav-tab <?php echo 'check' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Health check', 'melanie-mattsson-sajtassistent' ); ?></a>
				<a href="<?php echo esc_url( self::page_url( array( 'tab' => 'settings' ) ) ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Switches and cleanup', 'melanie-mattsson-sajtassistent' ); ?></a>
			</nav>
			<?php
			if ( 'settings' === $tab ) {
				self::render_settings();
			} else {
				self::render_check();
			}
			?>
		</div>
		<?php
	}

	/**
	 * Message after an action.
	 */
	private static function render_notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display only.
		$msg = isset( $_GET['sajta_msg'] ) ? sanitize_key( $_GET['sajta_msg'] ) : '';
		$num = isset( $_GET['sajta_num'] ) ? absint( $_GET['sajta_num'] ) : 0;
		// phpcs:enable
		$text = '';
		if ( 'toggled' === $msg ) {
			$text = __( 'Done. The fix is turned on.', 'melanie-mattsson-sajtassistent' );
		} elseif ( 'scanned' === $msg ) {
			$text = __( 'The home page has been scanned. See the results under GDPR and privacy.', 'melanie-mattsson-sajtassistent' );
		} elseif ( 'cleaned' === $msg ) {
			/* translators: %s: number of items. */
			$text = sprintf( _n( 'Cleanup done. %s item was removed.', 'Cleanup done. %s items were removed.', $num, 'melanie-mattsson-sajtassistent' ), number_format_i18n( $num ) );
		}
		if ( $text ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
		}
	}

	/**
	 * The health check tab.
	 */
	private static function render_check() {
		$checks = Sajta_Checks::run();
		$score  = Sajta_Checks::score( $checks );
		$todo   = array_filter(
			$checks,
			static function ( $c ) {
				return 'good' !== $c['status'];
			}
		);
		usort(
			$todo,
			static function ( $a, $b ) {
				return ( 'bad' === $a['status'] ? 0 : 1 ) - ( 'bad' === $b['status'] ? 0 : 1 );
			}
		);
		$good = array_filter(
			$checks,
			static function ( $c ) {
				return 'good' === $c['status'];
			}
		);
		update_option( 'sajta_last_score', array( 'score' => $score, 'todo' => count( $todo ), 'time' => time() ), false );
		?>
		<div class="sajta-score-card">
			<div class="sajta-score <?php echo esc_attr( self::score_class( $score ) ); ?>">
				<span class="sajta-score-num"><?php echo esc_html( (string) $score ); ?></span>
				<span class="sajta-score-of">/ 100</span>
			</div>
			<div>
				<h2><?php echo esc_html( self::verdict( $score ) ); ?></h2>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: things to fix, 2: things that are fine. */
							__( '%1$d things to fix, %2$d things are fine.', 'melanie-mattsson-sajtassistent' ),
							count( $todo ),
							count( $good )
						)
					);
					?>
				</p>
				<div class="sajta-actions">
					<?php
					$scan = Sajta_Scanner::last();
					self::action_form( 'sajta_scan', $scan ? __( 'Scan the home page again', 'melanie-mattsson-sajtassistent' ) : __( 'Scan the home page', 'melanie-mattsson-sajtassistent' ) );
					if ( $scan ) {
						echo '<span class="sajta-muted">' . esc_html(
							sprintf(
								/* translators: %s: how long ago, e.g. "5 mins". */
								__( 'Last scanned %s ago.', 'melanie-mattsson-sajtassistent' ),
								human_time_diff( (int) $scan['time'] )
							)
						) . '</span>';
					}
					?>
				</div>
			</div>
		</div>

		<?php if ( $todo ) : ?>
			<h2><?php esc_html_e( 'To do', 'melanie-mattsson-sajtassistent' ); ?></h2>
			<div class="sajta-list">
				<?php
				foreach ( $todo as $check ) {
					self::render_item( $check );
				}
				?>
			</div>
		<?php endif; ?>

		<details class="sajta-good">
			<summary><?php echo esc_html( sprintf( /* translators: %d: number of checks. */ __( 'Things that are fine (%d)', 'melanie-mattsson-sajtassistent' ), count( $good ) ) ); ?></summary>
			<div class="sajta-list">
				<?php
				foreach ( $good as $check ) {
					self::render_item( $check );
				}
				?>
			</div>
		</details>
		<?php
	}

	/**
	 * One check in the list.
	 *
	 * @param array $check Check result.
	 */
	private static function render_item( $check ) {
		$areas  = self::areas();
		$labels = array(
			'good' => __( 'OK', 'melanie-mattsson-sajtassistent' ),
			'warn' => __( 'Good to fix', 'melanie-mattsson-sajtassistent' ),
			'bad'  => __( 'Important', 'melanie-mattsson-sajtassistent' ),
		);
		?>
		<div class="sajta-item is-<?php echo esc_attr( $check['status'] ); ?>">
			<div class="sajta-item-head">
				<span class="sajta-badge"><?php echo esc_html( $labels[ $check['status'] ] ); ?></span>
				<span class="sajta-area"><?php echo esc_html( isset( $areas[ $check['area'] ] ) ? $areas[ $check['area'] ] : '' ); ?></span>
			</div>
			<h3><?php echo esc_html( $check['title'] ); ?></h3>
			<p><?php echo esc_html( $check['text'] ); ?></p>
			<?php
			if ( ! empty( $check['fix'] ) ) {
				self::render_fix( $check['fix'] );
			}
			?>
		</div>
		<?php
	}

	/**
	 * The button that fixes a check.
	 *
	 * @param array $fix Fix description.
	 */
	private static function render_fix( $fix ) {
		if ( 'link' === $fix['type'] ) {
			echo '<a class="button" href="' . esc_url( $fix['url'] ) . '">' . esc_html( $fix['label'] ) . '</a>';
			return;
		}
		if ( 'toggle' === $fix['type'] ) {
			if ( Sajta_Settings::on( $fix['key'] ) ) {
				return;
			}
			self::action_form( 'sajta_toggle', __( 'Fix it for me', 'melanie-mattsson-sajtassistent' ), array( 'key' => $fix['key'] ), true );
			return;
		}
		if ( 'action' === $fix['type'] && in_array( $fix['action'], array( 'scan', 'cleanup' ), true ) ) {
			self::action_form( 'sajta_' . $fix['action'], $fix['label'], array(), 'cleanup' !== $fix['action'] );
		}
	}

	/**
	 * A small form that posts to admin-post.php with a nonce.
	 *
	 * @param string $action  Action name.
	 * @param string $label   Button text.
	 * @param array  $fields  Hidden fields.
	 * @param bool   $primary Primary button style.
	 */
	private static function action_form( $action, $label, $fields = array(), $primary = false ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sajta-inline-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<?php foreach ( $fields as $name => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endforeach; ?>
			<?php wp_nonce_field( $action ); ?>
			<button type="submit" class="button <?php echo $primary ? 'button-primary' : ''; ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	/**
	 * The switches and cleanup tab.
	 */
	private static function render_settings() {
		$values  = Sajta_Settings::all();
		$toggles = Sajta_Settings::toggles();
		$areas   = self::areas();
		?>
		<p class="sajta-intro"><?php esc_html_e( 'Everything here is off until you turn it on, and you can turn it off again at any time. If something on your site looks wrong after a change, turn that switch off.', 'melanie-mattsson-sajtassistent' ); ?></p>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'sajta_settings_group' ); ?>
			<?php foreach ( array( 'security', 'speed', 'gdpr' ) as $area ) : ?>
				<h2><?php echo esc_html( $areas[ $area ] ); ?></h2>
				<div class="sajta-switches">
					<?php
					foreach ( $toggles as $key => $toggle ) :
						if ( $toggle['area'] !== $area ) {
							continue;
						}
						$id = 'sajta-' . $key;
						?>
						<div class="sajta-switch">
							<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Sajta_Settings::OPTION . '[' . $key . ']' ); ?>" value="1" <?php checked( $values[ $key ] ); ?>>
							<label for="<?php echo esc_attr( $id ); ?>">
								<strong><?php echo esc_html( $toggle['label'] ); ?></strong>
								<span><?php echo esc_html( $toggle['help'] ); ?></span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
			<?php submit_button( __( 'Save switches', 'melanie-mattsson-sajtassistent' ) ); ?>
		</form>

		<h2><?php esc_html_e( 'Clean up the database', 'melanie-mattsson-sajtassistent' ); ?></h2>
		<p><?php esc_html_e( 'Removes clutter for good. Take a backup first if you are unsure. Published pages, posts and approved comments are never touched.', 'melanie-mattsson-sajtassistent' ); ?></p>
		<table class="widefat striped sajta-cleanup">
			<tbody>
				<?php
				$counts = Sajta_Cleanup::counts();
				foreach ( Sajta_Cleanup::labels() as $key => $label ) :
					?>
					<tr>
						<td><?php echo esc_html( $label ); ?></td>
						<td class="num"><?php echo esc_html( number_format_i18n( $counts[ $key ] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		if ( array_sum( $counts ) > 0 ) {
			self::action_form( 'sajta_cleanup', __( 'Clean up now', 'melanie-mattsson-sajtassistent' ) );
		}
		$lockouts = (int) get_option( 'sajta_lockouts', 0 );
		if ( $lockouts > 0 ) {
			echo '<p class="sajta-stat">' . esc_html(
				sprintf(
					/* translators: %s: number of lockouts. */
					_n( 'Login protection has stopped password guessing %s time.', 'Login protection has stopped password guessing %s times.', $lockouts, 'melanie-mattsson-sajtassistent' ),
					number_format_i18n( $lockouts )
				)
			) . '</p>';
		}
	}

	/**
	 * Check permission and nonce for a form action, or stop.
	 *
	 * @param string $action Nonce action.
	 */
	private static function verify( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'melanie-mattsson-sajtassistent' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Turn one switch on.
	 */
	public static function handle_toggle() {
		self::verify( 'sajta_toggle' );
		check_admin_referer( 'sajta_toggle' );
		$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		Sajta_Settings::set( $key, true );
		wp_safe_redirect( self::page_url( array( 'sajta_msg' => 'toggled' ) ) );
		exit;
	}

	/**
	 * Scan the home page.
	 */
	public static function handle_scan() {
		self::verify( 'sajta_scan' );
		Sajta_Scanner::run();
		wp_safe_redirect( self::page_url( array( 'sajta_msg' => 'scanned' ) ) );
		exit;
	}

	/**
	 * Clean the database.
	 */
	public static function handle_cleanup() {
		self::verify( 'sajta_cleanup' );
		$removed = Sajta_Cleanup::run();
		wp_safe_redirect(
			self::page_url(
				array(
					'tab'       => 'settings',
					'sajta_msg' => 'cleaned',
					'sajta_num' => $removed,
				)
			)
		);
		exit;
	}

	/**
	 * Small score box on the dashboard.
	 */
	public static function dashboard_widget() {
		if ( current_user_can( self::CAP ) ) {
			wp_add_dashboard_widget( 'sajta_dashboard', __( 'Sajtassistent', 'melanie-mattsson-sajtassistent' ), array( __CLASS__, 'render_dashboard_widget' ) );
		}
	}

	/**
	 * Draw the dashboard box. Uses the last saved score so the dashboard
	 * stays fast.
	 */
	public static function render_dashboard_widget() {
		$last = get_option( 'sajta_last_score' );
		if ( ! is_array( $last ) ) {
			echo '<p>' . esc_html__( 'Find out how safe and fast your site is, in plain language.', 'melanie-mattsson-sajtassistent' ) . '</p>';
			echo '<p><a class="button button-primary" href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Run the health check', 'melanie-mattsson-sajtassistent' ) . '</a></p>';
			return;
		}
		$score = (int) $last['score'];
		?>
		<div class="sajta-widget">
			<div class="sajta-score is-small <?php echo esc_attr( self::score_class( $score ) ); ?>">
				<span class="sajta-score-num"><?php echo esc_html( (string) $score ); ?></span>
			</div>
			<div>
				<p><strong><?php echo esc_html( self::verdict( $score ) ); ?></strong></p>
				<p><?php echo esc_html( sprintf( /* translators: %d: number of things. */ _n( '%d thing to fix.', '%d things to fix.', (int) $last['todo'], 'melanie-mattsson-sajtassistent' ), (int) $last['todo'] ) ); ?></p>
				<p><a class="button" href="<?php echo esc_url( self::page_url() ); ?>"><?php esc_html_e( 'Open health check', 'melanie-mattsson-sajtassistent' ); ?></a></p>
			</div>
		</div>
		<?php
	}
}
