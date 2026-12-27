<?php
/**
 * WP-Cron scheduler — fires expiry events and processes them.
 *
 * Strategy:
 *   • One recurring event (every 5 minutes) scans all posts whose
 *     _nn_expiry_date has passed but _nn_expired is not yet set.
 *   • Per-post single events are also scheduled for exact timing.
 *
 * @package NeoNews_Expiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Expiry_Scheduler {

	const CRON_HOOK   = 'nn_expiry_check';
	const SINGLE_HOOK = 'nn_expiry_single';
	const CRON_RECUR  = 'nn_expiry_5min';

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'add_schedule' ) );
		add_action( self::CRON_HOOK,   array( __CLASS__, 'run_batch' ) );
		add_action( self::SINGLE_HOOK, array( __CLASS__, 'run_single' ) );

		// Single hook on template_redirect covers ALL cases:
		// - For published expired posts: queried object is set, we detect it directly.
		// - For draft/trash expired posts: WP sets is_404, but we detect by URI lookup
		//   and render our page before the 404 template loads.
		add_action( 'template_redirect', array( __CLASS__, 'intercept_any' ), 1 );
	}

	/* ------------------------------------------------------------------ */
	/*  Frontend interception                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Runs on template_redirect (priority 1 — before anything else).
	 *
	 * Covers two cases:
	 *   A) Post is singular and published — get_queried_object_id() works.
	 *   B) Post is draft/trash — WP resolves to 404, is_404() is true,
	 *      but template_redirect still fires before the template is loaded.
	 *      We detect the slug from $wp->query_vars or REQUEST_URI.
	 */
	public static function intercept_any() {
		if ( is_admin() ) {
			return;
		}

		$post_id = 0;

		// Case A: published post (queried object is available).
		if ( is_singular( 'post' ) ) {
			$post_id = get_queried_object_id();
		}

		// Case B: 404 — look up the slug ourselves (draft/trash posts land here).
		if ( ! $post_id ) {
			$post_id = self::find_post_id_from_uri();
		}

		// TEMP DEBUG — writes to wp-content/nn-expiry-debug.log
		global $wpdb;
		$raw_uri2   = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
		$path2      = strtok( (string) parse_url( $raw_uri2, PHP_URL_PATH ), '?' );
		$segs2      = array_values( array_filter( explode( '/', $path2 ) ) );
		$slug_tried = ! empty( $segs2 ) ? rawurldecode( end( $segs2 ) ) : '';
		global $wp;
		$qv_name    = $wp->query_vars['name'] ?? '';
		file_put_contents(
			WP_CONTENT_DIR . '/nn-expiry-debug.log',
			date( 'Y-m-d H:i:s' ) . ' | URI=' . $raw_uri2
			. ' | is_404=' . ( is_404() ? '1' : '0' )
			. ' | is_singular=' . ( is_singular( 'post' ) ? '1' : '0' )
			. ' | qv_name=' . $qv_name
			. ' | slug_tried=' . $slug_tried
			. ' | post_id=' . $post_id
			. ' | META_DONE=' . ( $post_id ? get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, true ) : 'n/a' )
			. ' | post_status=' . ( $post_id ? get_post_status( $post_id ) : 'n/a' )
			. ' | db_check_exact=' . (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name=%s AND post_type='post' LIMIT 1", $slug_tried ) )
			. ' | db_check_trashed=' . (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name=%s AND post_type='post' LIMIT 1", $slug_tried . '__trashed' ) )
			. "\n",
			FILE_APPEND
		);

		if ( ! $post_id ) {
			return;
		}

		// Only act on posts explicitly marked expired by this plugin.
		if ( ! get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, true ) ) {
			return;
		}

		// If restored (back to publish), show normally.
		$post = get_post( $post_id );
		if ( ! $post || 'publish' === $post->post_status ) {
			return;
		}

		// Admin/editor → review screen.
		if ( current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect(
				admin_url( 'admin.php?page=' . NeoNews_Expiry_Admin::PAGE_SLUG . '&nn_highlighted=' . $post_id )
			);
			exit;
		}

		// Public visitor → expiry page.
		self::render_expiry_page( $post_id );
		exit;
	}

	/**
	 * Find a post ID by slug from query vars or REQUEST_URI.
	 * Searches ALL post statuses (draft, trash, etc.).
	 *
	 * @return int Post ID or 0.
	 */
	private static function find_post_id_from_uri() {
		global $wpdb, $wp;

		// 1. Use WP query var — most reliable, already decoded by WP.
		$name = '';
		if ( ! empty( $wp->query_vars['name'] ) ) {
			$name = $wp->query_vars['name'];
		}

		// 2. Fall back: extract slug from REQUEST_URI path — do NOT sanitize_title,
		//    just trim slashes so it matches the raw post_name in the DB.
		if ( ! $name ) {
			$raw_uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
			$path     = (string) parse_url( $raw_uri, PHP_URL_PATH );
			// Remove query string trailing chars and trim slashes.
			$path     = strtok( $path, '?' );
			$segments = array_values( array_filter( explode( '/', $path ) ) );
			if ( ! empty( $segments ) ) {
				// Use the raw segment — post_name is already URL-encoded/lowercased by WP on save.
				$name = rawurldecode( end( $segments ) );
			}
		}

		if ( ! $name ) {
			return 0;
		}

		// WordPress appends __trashed to post_name when trashing, and may sanitize
		// the slug differently. Try four variations to cover all cases.
		$candidates = array(
			$name,                          // exact as-is
			sanitize_title( $name ),        // sanitized
			$name . '__trashed',            // trashed exact
			sanitize_title( $name ) . '__trashed', // trashed sanitized
		);

		foreach ( $candidates as $candidate ) {
			if ( ! $candidate ) {
				continue;
			}
			$found = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts}
					 WHERE post_name = %s
					   AND post_type = 'post'
					 LIMIT 1",
					$candidate
				)
			);
			if ( $found ) {
				return $found;
			}
		}

		return 0;
	}

	/**
	 * Render the "no longer available" expiry page and exit.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function render_expiry_page( $post_id ) {
		$expiry_ts   = (int) get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DATE, true );
		$removed_fmt = $expiry_ts
			? get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $expiry_ts ), get_option( 'date_format' ) )
			: '';
		$site_name  = get_bloginfo( 'name' );
		$done_by_id = get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE_BY, true );
		$removed_by = '';
		if ( '' !== $done_by_id ) {
			$removed_by = ( '0' === (string) $done_by_id )
				? $site_name . ' ' . __( 'Editorial Team', 'neonews-expiry' )
				: get_the_author_meta( 'display_name', (int) $done_by_id );
		}

		// Build natural-language sentence.
		$b_by   = $removed_by  ? '<strong>' . esc_html( $removed_by ) . '</strong>' : '';
		$b_site = '<strong>' . esc_html( $site_name ) . '</strong>';
		$b_date = $removed_fmt ? '<strong>' . esc_html( $removed_fmt ) . '</strong>' : '';

		if ( $b_by && $b_date ) {
			/* translators: 1: remover name, 2: site name, 3: date */
			$sentence = sprintf( __( 'This news was removed by %1$s from %2$s on %3$s.', 'neonews-expiry' ), $b_by, $b_site, $b_date );
		} elseif ( $b_by ) {
			/* translators: 1: remover name, 2: site name */
			$sentence = sprintf( __( 'This news was removed by %1$s from %2$s.', 'neonews-expiry' ), $b_by, $b_site );
		} elseif ( $b_date ) {
			/* translators: 1: site name, 2: date */
			$sentence = sprintf( __( 'This news was removed from %1$s on %2$s.', 'neonews-expiry' ), $b_site, $b_date );
		} else {
			/* translators: %s: site name */
			$sentence = sprintf( __( 'This news was removed from %s.', 'neonews-expiry' ), $b_site );
		}

		status_header( 410 );
		nocache_headers();

		if ( function_exists( 'get_header' ) ) {

			get_header();
			?>
			<div class="nn-container">
				<div class="nn-404-content" style="text-align:center;padding:4rem 0;">

					<div style="font-size:4rem;margin-bottom:1rem;" aria-hidden="true">🗞️</div>

					<h1 style="font-size:2rem;margin-bottom:1.25rem;">
						<?php esc_html_e( 'This news is no longer available', 'neonews-expiry' ); ?>
					</h1>

					<p style="color:var(--nn-text-secondary,#555);margin-bottom:2rem;max-width:560px;margin-left:auto;margin-right:auto;font-size:1.05rem;line-height:1.7;">
						<?php echo wp_kses( $sentence, array( 'strong' => array() ) ); ?>
					</p>

					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nn-btn nn-btn-primary">
						<?php esc_html_e( '← Back to Homepage', 'neonews-expiry' ); ?>
					</a>

				</div>

				<?php
				// Suggest popular / recent posts so the visitor isn't left stranded.
				$suggest = get_posts( array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 4,
					'meta_key'       => '_neonews_post_views',
					'orderby'        => 'meta_value_num',
					'order'          => 'DESC',
					'no_found_rows'  => true,
				) );
				if ( empty( $suggest ) ) {
					$suggest = get_posts( array(
						'post_type'      => 'post',
						'post_status'    => 'publish',
						'posts_per_page' => 4,
						'no_found_rows'  => true,
					) );
				}
				if ( $suggest ) :
				?>
				<div class="nn-404-suggestions">
					<h3 class="nn-section-title nn-text-center" style="margin-bottom:1.5rem;">
						<?php esc_html_e( 'You might be interested in', 'neonews-expiry' ); ?>
					</h3>
					<div class="nn-post-grid">
						<?php
						foreach ( $suggest as $sp ) {
							$GLOBALS['post'] = $sp; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
							setup_postdata( $sp );
							get_template_part( 'template-parts/content', 'card' );
						}
						wp_reset_postdata();
						?>
					</div>
				</div>
				<?php endif; ?>

			</div>
			<?php
			get_footer();

		} else {

			// Plain HTML fallback when theme functions are unavailable.
			echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
				. esc_html( $site_name ) . ' — '
				. esc_html__( 'No longer available', 'neonews-expiry' )
				. '</title></head><body>';
			echo '<div style="max-width:600px;margin:80px auto;text-align:center;font-family:sans-serif;">';
			echo '<div style="font-size:3rem;">🗞️</div>';
			echo '<h1>' . esc_html__( 'This news is no longer available', 'neonews-expiry' ) . '</h1>';
			echo '<p>' . wp_kses( $sentence, array( 'strong' => array() ) ) . '</p>';
			echo '<p><a href="' . esc_url( home_url( '/' ) ) . '">'
				. esc_html__( '← Back to Homepage', 'neonews-expiry' )
				. '</a></p>';
			echo '</div></body></html>';

		}
	}

	/* ------------------------------------------------------------------ */
	/*  Activation / deactivation                                         */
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
	/*  Custom interval                                                    */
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
	/*  Per-post schedule / unschedule                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Schedule (or reschedule) a single cron event for a specific post.
	 *
	 * @param int $post_id Post ID.
	 * @param int $utc_ts  UTC Unix timestamp.
	 */
	public static function schedule( $post_id, $utc_ts ) {
		self::unschedule( $post_id );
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
	 * Batch scan: expire all posts whose expiry date has passed.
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
	 * Single-event handler for one specific post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function run_single( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! $post_id ) {
			return;
		}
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
		if ( get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, true ) ) {
			return;
		}

		$action = get_post_meta( $post_id, NeoNews_Expiry_Meta::META_ACTION, true ) ?: 'unpublish';

		if ( 'trash' === $action ) {
			wp_trash_post( $post_id );
		} else {
			wp_update_post( array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			) );
		}

		$actor_id = is_user_logged_in() ? get_current_user_id() : 0;
		update_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, '1' );
		update_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE_BY, $actor_id );

		NeoNews_Expiry_Log::write( $post_id, $action, $actor_id );

		/**
		 * Fires after a post has been expired.
		 *
		 * @param int    $post_id  Post ID.
		 * @param string $action   'unpublish' or 'trash'.
		 * @param int    $actor_id User ID or 0 for cron.
		 */
		do_action( 'neonews_post_expired', $post_id, $action, $actor_id );
	}
}
