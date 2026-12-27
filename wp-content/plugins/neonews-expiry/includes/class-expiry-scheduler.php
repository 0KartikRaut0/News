<?php
/**
 * WP-Cron scheduler — fires expiry events and processes them.
 *
 * Strategy:
 *   • One recurring event (every 5 minutes) scans all posts whose
 *     _nn_expiry_date has passed but _nn_expired is not yet set.
 *   • Per-post single events are also scheduled as a belt-and-suspenders
 *     approach so the action fires close to the exact time even on a
 *     low-traffic site.
 *
 * @package NeoNews_Expiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Expiry_Scheduler {

	const CRON_HOOK    = 'nn_expiry_check';
	const SINGLE_HOOK  = 'nn_expiry_single';
	const CRON_RECUR   = 'nn_expiry_5min';

	public static function init() {
		// Register the custom interval.
		add_filter( 'cron_schedules', array( __CLASS__, 'add_schedule' ) );

		// Hook the cron handlers.
		add_action( self::CRON_HOOK,   array( __CLASS__, 'run_batch' ) );
		add_action( self::SINGLE_HOOK, array( __CLASS__, 'run_single' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Activation / deactivation                                          */
	/* ------------------------------------------------------------------ */

	public static function register_cron() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), self::CRON_RECUR, self::CRON_HOOK );
		}
	}

	public static function clear_cron() {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::CRON_HOOK );
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Custom interval                                                     */
	/* ------------------------------------------------------------------ */

	public static function add_schedule( $schedules ) {
		if ( ! isset( $schedules[ self::CRON_RECUR ] ) ) {
			$schedules[ self::CRON_RECUR ] = array(
				'interval' => 5 * MINUTE_IN_SECONDS,
				'display'  => __( 'Every 5 minutes', 'neonews-expiry' ),
			);
		}
		return $schedules;
	}

	/* ------------------------------------------------------------------ */
	/*  Per-post schedule / unschedule                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * Schedule (or reschedule) a single event for a specific post.
	 *
	 * @param int $post_id  Post ID.
	 * @param int $utc_ts   UTC Unix timestamp.
	 */
	public static function schedule( $post_id, $utc_ts ) {
		// Remove any existing single event for this post.
		self::unschedule( $post_id );

		// Only schedule if in the future.
		if ( $utc_ts > time() ) {
			wp_schedule_single_event( $utc_ts, self::SINGLE_HOOK, array( $post_id ) );
		}
	}

	/**
	 * Remove the per-post cron event.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function unschedule( $post_id ) {
		$ts = wp_next_scheduled( self::SINGLE_HOOK, array( $post_id ) );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::SINGLE_HOOK, array( $post_id ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Cron handlers                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * Batch scan: finds all posts that have passed their expiry time.
	 */
	public static function run_batch() {
		$posts = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'future' ),
			'posts_per_page' => 50,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => NeoNews_Expiry_Meta::META_DATE,
					'value'   => time(),
					'compare' => '<=',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => NeoNews_Expiry_Meta::META_DONE,
					'compare' => 'NOT EXISTS',
				),
			),
		) );

		foreach ( $posts as $post_id ) {
			self::expire_post( (int) $post_id );
		}
	}

	/**
	 * Single event handler for one post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function run_single( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! $post_id ) {
			return;
		}

		// Guard: check the date is actually due (clock skew / rescheduling).
		$ts = (int) get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DATE, true );
		if ( $ts && $ts <= time() ) {
			self::expire_post( $post_id );
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Core expiry logic                                                  */
	/* ------------------------------------------------------------------ */

	/**
	 * Perform the expiry action on a post and mark it done.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function expire_post( $post_id ) {
		// Already handled.
		if ( get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, true ) ) {
			return;
		}

		$action = get_post_meta( $post_id, NeoNews_Expiry_Meta::META_ACTION, true ) ?: 'unpublish';

		if ( 'trash' === $action ) {
			wp_trash_post( $post_id );
		} else {
			// Unpublish → draft (keeps it invisible to public, visible to admin).
			wp_update_post( array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			) );
		}

		// Mark done so we don't reprocess.
		update_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, '1' );

		/**
		 * Fires after a post has been expired.
		 *
		 * @param int    $post_id Post ID.
		 * @param string $action  'unpublish' or 'trash'.
		 */
		do_action( 'neonews_post_expired', $post_id, $action );
	}
}
