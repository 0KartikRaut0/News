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

		// 'wp' action fires after the main query but before any template is chosen.
		// At this point query_vars are populated AND we can still output our own page.
		// template_redirect is too late for draft/trash (WP already decided 404).
		add_action( 'wp', array( __CLASS__, 'intercept_expired_request' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Frontend interception                                              */
	/* ------------------------------------------------------------------ */

	/**
	 * Runs on the 'wp' action — query is complete, template not yet chosen.
	 * Intercepts any URL that maps to an expired post, regardless of post_status.
	 *
	 * @param WP $wp Current WP environment instance.
	 */
	public static function intercept_expired_request( $wp ) {
		if ( is_admin() ) {
			return;
		}

		$post_id = self::resolve_post_id_from_request( $wp );
		if ( ! $post_id ) {
			return;
		}

		// Only intercept posts explicitly marked as expired by this plugin.
		if ( ! get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, true ) ) {
			return;
		}

		// Never intercept a currently published post — it should display normally.
		// (Guards against META_DONE being set on a post that was later restored
		// or whose status was manually changed back to publish.)
		$post = get_post( $post_id );
		if ( $post && 'publish' === $post->post_status ) {
			return;
		}

		// Admin/editor → redirect to review screen.
		if ( current_user_can( 'edit_posts' ) ) {
			wp_safe_redirect(
				admin_url( 'admin.php?page=' . NeoNews_Expiry_Admin::PAGE_SLUG . '&nn_highlighted=' . $post_id )
			);
			exit;
		}

		// Public visitor → show friendly expiry page.
		self::render_expiry_page( $post_id );
		exit;
	}

	/**
	 * Resolve a post ID from the current request.
	 *
	 * At the 'wp' action, $wp->query_vars is fully populated.
	 * We also fall back to parsing the REQUEST_URI for cases where WP
	 * has already decided 404 and cleared the queried object.
	 *
	 * @param WP $wp WP instance.
	 * @return int Post ID or 0.
	 */
	private static function resolve_post_id_from_request( $wp ) {
		global $wpdb;

		$qv = isset( $wp->query_vars ) ? $wp->query_vars : array();

		// 1. Plain permalink: ?p=123
		if ( ! empty( $qv['p'] ) ) {
			$post = get_post( (int) $qv['p'] );
			if ( $post && 'post' === $post->post_type ) {
				return $post->ID;
			}
		}

		// 2. WP already resolved a queried object (published post).
		$obj = get_queried_object();
		if ( $obj instanceof WP_Post && 'post' === $obj->post_type ) {
			return $obj->ID;
		}

		// 3. Pretty permalink — post name from query vars.
		$name = '';
		if ( ! empty( $qv['name'] ) ) {
			$name = $qv['name'];
		} elseif ( ! empty( $qv['postname'] ) ) {
			$name = $qv['postname'];
		}

		// 4. If still no name, extract last non-empty path segment from REQUEST_URI.
		if ( ! $name ) {
			$path     = parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$segments = array_filter( explode( '/', $path ?? '' ) );
			$slug     = end( $segments );
			if ( $slug ) {
				$name = sanitize_title( $slug );
			}
		}

		if ( $name ) {
			$found = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts}
					 WHERE post_name = %s
					   AND post_type = 'post'
					 LIMIT 1",
					sanitize_title( $name )
				)
			);
			if ( $found ) {
				return (int) $found;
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
