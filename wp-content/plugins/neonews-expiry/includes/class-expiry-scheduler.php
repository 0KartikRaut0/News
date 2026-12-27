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

		// Block frontend access to expired posts for everyone including admins.
		add_action( 'template_redirect', array( __CLASS__, 'block_expired_frontend' ) );
	}

	/**
	 * Redirect anyone (including admins) away from an expired post on the frontend.
	 * Admins are sent to the review screen; everyone else gets a 404.
	 */
	public static function block_expired_frontend() {
		if ( is_admin() || ! is_singular( 'post' ) ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return;
		}

		if ( get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, true ) ) {
			if ( current_user_can( 'edit_posts' ) ) {
				// Admin / editor — redirect to the review screen.
				wp_safe_redirect(
					admin_url( 'admin.php?page=' . NeoNews_Expiry_Admin::PAGE_SLUG . '&nn_highlighted=' . $post_id )
				);
				exit;
			}

			// Everyone else — show a friendly "no longer available" page.
			$expiry_ts   = (int) get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DATE, true );
			$removed_fmt = $expiry_ts
				? get_date_from_gmt(
					gmdate( 'Y-m-d H:i:s', $expiry_ts ),
					get_option( 'date_format' )
				)
				: '';
			$site_name  = get_bloginfo( 'name' );
			$done_by_id = get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE_BY, true );
			$removed_by = '';
			if ( '' !== $done_by_id ) {
				$removed_by = ( '0' === (string) $done_by_id )
					? get_bloginfo( 'name' ) . ' ' . __( 'Editorial Team', 'neonews-expiry' )
					: get_the_author_meta( 'display_name', (int) $done_by_id );
			}

			status_header( 410 ); // 410 Gone — more accurate than 404 for removed content.
			nocache_headers();

			// Use theme header/footer if available for consistent styling.
			if ( function_exists( 'get_header' ) ) {
				get_header();
				?>
				<div class="nn-container">
					<div class="nn-404-content" style="text-align:center;padding:4rem 0;">

						<div style="font-size:4rem;margin-bottom:1rem;" aria-hidden="true">🗞️</div>

						<h1 style="font-size:2rem;margin-bottom:1.25rem;">
							<?php esc_html_e( 'This news is no longer available', 'neonews-expiry' ); ?>
						</h1>

						<?php
						// Build one natural sentence: "This news was removed by John from NeoNews Daily on December 25, 2026."
						$parts_by   = $removed_by  ? '<strong>' . esc_html( $removed_by )  . '</strong>' : '';
						$parts_site = '<strong>' . esc_html( $site_name ) . '</strong>';
						$parts_date = $removed_fmt ? '<strong>' . esc_html( $removed_fmt ) . '</strong>' : '';

						if ( $parts_by && $parts_date ) {
							/* translators: 1: remover name, 2: site name, 3: date */
							$sentence = sprintf( __( 'This news was removed by %1$s from %2$s on %3$s.', 'neonews-expiry' ), $parts_by, $parts_site, $parts_date );
						} elseif ( $parts_by ) {
							/* translators: 1: remover name, 2: site name */
							$sentence = sprintf( __( 'This news was removed by %1$s from %2$s.', 'neonews-expiry' ), $parts_by, $parts_site );
						} elseif ( $parts_date ) {
							/* translators: 1: site name, 2: date */
							$sentence = sprintf( __( 'This news was removed from %1$s on %2$s.', 'neonews-expiry' ), $parts_site, $parts_date );
						} else {
							/* translators: %s: site name */
							$sentence = sprintf( __( 'This news was removed from %s.', 'neonews-expiry' ), $parts_site );
						}
						?>
						<p style="color:var(--nn-text-secondary,#555);margin-bottom:2rem;max-width:560px;margin-left:auto;margin-right:auto;font-size:1.05rem;line-height:1.7;">
							<?php echo wp_kses( $sentence, array( 'strong' => array() ) ); ?>
						</p>

						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="nn-btn nn-btn-primary" style="margin-right:0.5rem;">
							<?php esc_html_e( '← Back to Homepage', 'neonews-expiry' ); ?>
						</a>

					</div>

					<?php
					// Show popular / recent posts so the visitor isn't left stranded.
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
							foreach ( $suggest as $suggest_post ) {
								$GLOBALS['post'] = $suggest_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
								setup_postdata( $suggest_post );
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
				// Fallback: plain HTML if theme functions are unavailable.
				echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . esc_html( $site_name ) . ' — ' . esc_html__( 'No longer available', 'neonews-expiry' ) . '</title></head><body>';
				echo '<div style="max-width:600px;margin:80px auto;text-align:center;font-family:sans-serif;">';
				echo '<div style="font-size:3rem;">🗞️</div>';
				echo '<h1>' . esc_html__( 'This news is no longer available', 'neonews-expiry' ) . '</h1>';
				$fb_by   = $removed_by  ? '<strong>' . esc_html( $removed_by )  . '</strong>' : '';
				$fb_site = '<strong>' . esc_html( $site_name ) . '</strong>';
				$fb_date = $removed_fmt ? '<strong>' . esc_html( $removed_fmt ) . '</strong>' : '';
				if ( $fb_by && $fb_date ) {
					$fb_sentence = sprintf( __( 'This news was removed by %1$s from %2$s on %3$s.', 'neonews-expiry' ), $fb_by, $fb_site, $fb_date );
				} elseif ( $fb_by ) {
					$fb_sentence = sprintf( __( 'This news was removed by %1$s from %2$s.', 'neonews-expiry' ), $fb_by, $fb_site );
				} elseif ( $fb_date ) {
					$fb_sentence = sprintf( __( 'This news was removed from %1$s on %2$s.', 'neonews-expiry' ), $fb_site, $fb_date );
				} else {
					$fb_sentence = sprintf( __( 'This news was removed from %s.', 'neonews-expiry' ), $fb_site );
				}
				echo '<p>' . wp_kses( $fb_sentence, array( 'strong' => array() ) ) . '</p>';
				echo '<p><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( '← Back to Homepage', 'neonews-expiry' ) . '</a></p>';
				echo '</div></body></html>';
			}
			exit;
		}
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
		// actor: 0 = cron / automatic, otherwise the logged-in user ID.
		$actor_id = is_user_logged_in() ? get_current_user_id() : 0;
		update_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE, '1' );
		update_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE_BY, $actor_id );

		// Write to the expiry log.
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
