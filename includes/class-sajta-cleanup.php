<?php
/**
 * Database cleanup.
 *
 * @package Sajtassistent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts and removes clutter that slows the database down.
 */
class Sajta_Cleanup {

	/**
	 * How much there is to clean, per kind.
	 *
	 * @return array<string, int>
	 */
	public static function counts() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return array(
			'revisions'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" ),
			'auto_drafts' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'auto-draft'" ),
			'trash'       => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'trash'" ),
			'spam'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash')" ),
		);
		// phpcs:enable
	}

	/**
	 * Labels for each kind, for the admin screen.
	 *
	 * @return array<string, string>
	 */
	public static function labels() {
		return array(
			'revisions'   => __( 'Old saved versions of pages and posts', 'melanie-mattsson-sajtassistent' ),
			'auto_drafts' => __( 'Empty automatic drafts', 'melanie-mattsson-sajtassistent' ),
			'trash'       => __( 'Pages and posts in the trash', 'melanie-mattsson-sajtassistent' ),
			'spam'        => __( 'Spam and deleted comments', 'melanie-mattsson-sajtassistent' ),
		);
	}

	/**
	 * Remove the clutter, through WordPress's own delete functions so other
	 * plugins are told and related data is removed too. Works in batches so
	 * it cannot time out on big sites.
	 *
	 * @param int $limit Max items per kind in one run.
	 * @return int Items removed.
	 */
	public static function run( $limit = 500 ) {
		global $wpdb;
		$removed = 0;
		$limit   = absint( $limit );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$posts = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'revision' OR post_status IN ('auto-draft','trash') LIMIT %d",
				$limit
			)
		);
		foreach ( $posts as $id ) {
			$post = get_post( (int) $id );
			if ( ! $post ) {
				continue;
			}
			$ok = 'revision' === $post->post_type ? wp_delete_post_revision( $post ) : wp_delete_post( $post->ID, true );
			if ( $ok ) {
				++$removed;
			}
		}

		$comments = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash') LIMIT %d",
				$limit
			)
		);
		// phpcs:enable
		foreach ( $comments as $id ) {
			if ( wp_delete_comment( (int) $id, true ) ) {
				++$removed;
			}
		}

		delete_expired_transients( true );

		return $removed;
	}
}
