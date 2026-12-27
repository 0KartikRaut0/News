<?php
/**
 * Post meta box — lets editors set an expiry date/time and action on any post.
 *
 * Meta keys stored:
 *   _nn_expiry_date      — UTC timestamp (int) or '' when not set.
 *   _nn_expiry_action    — 'unpublish' (default) | 'trash'
 *   _nn_expiry_set_by    — user ID of whoever scheduled the expiry.
 *   _nn_expired          — '1' once the scheduler has acted, '' otherwise.
 *   _nn_expired_by       — user ID (or 0 = cron) who triggered the expiry.
 *
 * @package NeoNews_Expiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Expiry_Meta {

	const META_DATE     = '_nn_expiry_date';
	const META_ACTION   = '_nn_expiry_action';
	const META_SET_BY   = '_nn_expiry_set_by';
	const META_DONE     = '_nn_expired';
	const META_DONE_BY  = '_nn_expired_by';

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post',      array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		// Columns on post list table.
		add_filter( 'manage_post_posts_columns',       array( __CLASS__, 'add_column' ) );
		add_action( 'manage_post_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_filter( 'manage_edit-post_sortable_columns', array( __CLASS__, 'sortable_column' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'sort_by_expiry' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Meta box                                                            */
	/* ------------------------------------------------------------------ */

	public static function add_meta_box() {
		add_meta_box(
			'nn-expiry',
			__( '⏰ Post Expiry', 'neonews-expiry' ),
			array( __CLASS__, 'render_meta_box' ),
			'post',
			'side',
			'high'
		);
	}

	public static function render_meta_box( $post ) {
		wp_nonce_field( 'nn_expiry_save', 'nn_expiry_nonce' );

		$ts       = get_post_meta( $post->ID, self::META_DATE, true );
		$action   = get_post_meta( $post->ID, self::META_ACTION, true ) ?: 'unpublish';
		$done     = get_post_meta( $post->ID, self::META_DONE, true );
		$set_by   = (int) get_post_meta( $post->ID, self::META_SET_BY, true );
		$done_by  = get_post_meta( $post->ID, self::META_DONE_BY, true );

		// Convert stored UTC timestamp to WP local time for the input.
		$local_value = '';
		if ( $ts ) {
			$local_value = get_date_from_gmt(
				gmdate( 'Y-m-d H:i:s', (int) $ts ),
				'Y-m-d\TH:i'
			);
		}
		?>
		<div class="nn-expiry-wrap" style="font-size:13px;">

			<?php if ( $done ) : ?>
			<p class="nn-expiry-done" style="color:#b32d2e;font-weight:600;margin:0 0 4px;">
				<?php esc_html_e( '✓ This post has expired.', 'neonews-expiry' ); ?>
			</p>
			<?php
			if ( '' !== $done_by ) {
				$actor = ( '0' === (string) $done_by )
					? __( 'Auto (scheduled)', 'neonews-expiry' )
					: get_the_author_meta( 'display_name', (int) $done_by );
				echo '<p style="color:#646970;font-size:11px;margin:0 0 8px;">' . esc_html__( 'Expired by:', 'neonews-expiry' ) . ' <strong>' . esc_html( $actor ) . '</strong></p>';
			}
			?>
			<?php endif; ?>
		<?php if ( $set_by && ! $done ) : ?>
			<p style="color:#646970;font-size:11px;margin:0 0 6px;">
				<?php esc_html_e( 'Scheduled by:', 'neonews-expiry' ); ?>
				<strong><?php echo esc_html( get_the_author_meta( 'display_name', $set_by ) ); ?></strong>
			</p>
		<?php endif; ?>

			<p style="margin:0 0 6px;">
				<label for="nn_expiry_date" style="display:block;font-weight:600;margin-bottom:3px;">
					<?php esc_html_e( 'Expire on (site time)', 'neonews-expiry' ); ?>
				</label>
				<input
					type="datetime-local"
					id="nn_expiry_date"
					name="nn_expiry_date"
					value="<?php echo esc_attr( $local_value ); ?>"
					style="width:100%;"
				/>
			</p>

			<p style="margin:0 0 6px;">
				<label for="nn_expiry_action" style="display:block;font-weight:600;margin-bottom:3px;">
					<?php esc_html_e( 'When expired', 'neonews-expiry' ); ?>
				</label>
				<select id="nn_expiry_action" name="nn_expiry_action" style="width:100%;">
					<option value="unpublish" <?php selected( $action, 'unpublish' ); ?>>
						<?php esc_html_e( 'Unpublish (draft)', 'neonews-expiry' ); ?>
					</option>
					<option value="trash" <?php selected( $action, 'trash' ); ?>>
						<?php esc_html_e( 'Move to Trash', 'neonews-expiry' ); ?>
					</option>
				</select>
			</p>

			<?php if ( $local_value ) : ?>
			<p style="margin:4px 0 0;color:#777;">
				<?php
				printf(
					/* translators: %s: formatted expiry date */
					esc_html__( 'Scheduled: %s', 'neonews-expiry' ),
					'<strong>' . esc_html( get_date_from_gmt( gmdate( 'Y-m-d H:i:s', (int) $ts ), get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) . '</strong>'
				);
				?>
			</p>
			<?php endif; ?>

			<p style="margin:8px 0 0;">
				<label style="cursor:pointer;">
					<input type="checkbox" name="nn_expiry_clear" value="1" />
					<?php esc_html_e( 'Clear expiry date', 'neonews-expiry' ); ?>
				</label>
			</p>

		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Save                                                                */
	/* ------------------------------------------------------------------ */

	public static function save_meta( $post_id, $post ) {
		if (
			! isset( $_POST['nn_expiry_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nn_expiry_nonce'] ) ), 'nn_expiry_save' )
		) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( 'post' !== $post->post_type ) {
			return;
		}

		// Clear requested.
		if ( ! empty( $_POST['nn_expiry_clear'] ) ) {
			delete_post_meta( $post_id, self::META_DATE );
			delete_post_meta( $post_id, self::META_ACTION );
			delete_post_meta( $post_id, self::META_SET_BY );
			delete_post_meta( $post_id, self::META_DONE );
			delete_post_meta( $post_id, self::META_DONE_BY );
			NeoNews_Expiry_Scheduler::unschedule( $post_id );
			return;
		}

		$raw_date = isset( $_POST['nn_expiry_date'] ) ? sanitize_text_field( wp_unslash( $_POST['nn_expiry_date'] ) ) : '';

		if ( $raw_date ) {
			// datetime-local gives local time — convert to UTC timestamp.
			$utc_ts = get_gmt_from_date( str_replace( 'T', ' ', $raw_date ) . ':00' );
			$ts     = strtotime( $utc_ts );

			if ( $ts && $ts > 0 ) {
				update_post_meta( $post_id, self::META_DATE, $ts );

				$expiry_action = isset( $_POST['nn_expiry_action'] ) ? sanitize_key( $_POST['nn_expiry_action'] ) : 'unpublish';
				if ( ! in_array( $expiry_action, array( 'unpublish', 'trash' ), true ) ) {
					$expiry_action = 'unpublish';
				}
				update_post_meta( $post_id, self::META_ACTION, $expiry_action );
				update_post_meta( $post_id, self::META_SET_BY, get_current_user_id() );

				// Reset done flag if date changed.
				delete_post_meta( $post_id, self::META_DONE );
				delete_post_meta( $post_id, self::META_DONE_BY );

				// (Re-)schedule the cron event for this post.
				NeoNews_Expiry_Scheduler::schedule( $post_id, $ts );
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Post list column                                                    */
	/* ------------------------------------------------------------------ */

	public static function add_column( $cols ) {
		// Insert after the title column.
		$new = array();
		foreach ( $cols as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['nn_expiry'] = __( 'Expiry', 'neonews-expiry' );
			}
		}
		return $new;
	}

	public static function render_column( $col, $post_id ) {
		if ( 'nn_expiry' !== $col ) {
			return;
		}
		$ts   = get_post_meta( $post_id, self::META_DATE, true );
		$done = get_post_meta( $post_id, self::META_DONE, true );

		if ( ! $ts ) {
			echo '<span style="color:#aaa;">—</span>';
			return;
		}

		$local = get_date_from_gmt(
			gmdate( 'Y-m-d H:i:s', (int) $ts ),
			get_option( 'date_format' ) . ' ' . get_option( 'time_format' )
		);

		if ( $done ) {
			echo '<span style="color:#b32d2e;font-weight:600;">✓ ' . esc_html__( 'Expired', 'neonews-expiry' ) . '</span><br><small>' . esc_html( $local ) . '</small>';
		} elseif ( (int) $ts < time() ) {
			echo '<span style="color:#b32d2e;">⚠ ' . esc_html__( 'Pending', 'neonews-expiry' ) . '</span><br><small>' . esc_html( $local ) . '</small>';
		} else {
			echo '<span style="color:#2271b1;">⏰ ' . esc_html( $local ) . '</span>';
		}
	}

	public static function sortable_column( $cols ) {
		$cols['nn_expiry'] = 'nn_expiry';
		return $cols;
	}

	public static function sort_by_expiry( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( 'nn_expiry' === $query->get( 'orderby' ) ) {
			$query->set( 'meta_key', self::META_DATE );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Assets                                                              */
	/* ------------------------------------------------------------------ */

	public static function enqueue_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_add_inline_style(
			'wp-admin',
			'.nn-expiry-wrap input[type="datetime-local"]{box-sizing:border-box;}'
		);
	}
}
