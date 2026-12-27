<?php
/**
 * Admin review screen — lists all expired posts for admin final decision.
 *
 * URL: wp-admin/admin.php?page=nn-expiry-review
 *
 * Features:
 *   • Shows all posts marked as expired (_nn_expired = 1).
 *   • Admin can: Restore (re-publish), Delete permanently, or Dismiss (remove expiry flag).
 *   • Bulk actions supported.
 *   • Dashboard widget with count badge.
 *
 * @package NeoNews_Expiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Expiry_Admin {

	const PAGE_SLUG = 'nn-expiry-review';

	public static function init() {
		add_action( 'admin_menu',            array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init',            array( __CLASS__, 'handle_actions' ) );
		add_action( 'wp_dashboard_setup',    array( __CLASS__, 'register_dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );

		// Show an admin notice badge in the menu.
		add_action( 'admin_head', array( __CLASS__, 'menu_badge' ) );
	}

	/* ------------------------------------------------------------------ */
	/*  Menu                                                               */
	/* ------------------------------------------------------------------ */

	public static function register_menu() {
		$count = self::expired_count();
		$badge = $count ? ' <span class="awaiting-mod">' . (int) $count . '</span>' : '';

		add_menu_page(
			__( 'Expired Posts', 'neonews-expiry' ),
			__( 'Expired Posts', 'neonews-expiry' ) . $badge,
			'edit_posts',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-clock',
			25
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Action handler (single + bulk)                                     */
	/* ------------------------------------------------------------------ */

	public static function handle_actions() {
		if ( ! isset( $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( 'delete_posts' ) ) {
			return;
		}

		// Single-row action via URL.
		if ( ! empty( $_GET['nn_action'] ) && ! empty( $_GET['nn_post'] ) ) {
			check_admin_referer( 'nn_expiry_action' );
			$single_action = sanitize_key( $_GET['nn_action'] );
			$single_post   = (int) $_GET['nn_post'];
			self::process_action( $single_action, array( $single_post ) );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&nn_done=1' ) );
			exit;
		}

		// Bulk action via form POST.
		if ( ! empty( $_POST['nn_bulk_action'] ) && ! empty( $_POST['nn_post_ids'] ) ) {
			check_admin_referer( 'nn_expiry_bulk' );
			$bulk_action = sanitize_key( $_POST['nn_bulk_action'] );
			$post_ids    = array_map( 'intval', (array) $_POST['nn_post_ids'] );
			self::process_action( $bulk_action, $post_ids );
			wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&nn_done=1' ) );
			exit;
		}
	}

	/**
	 * Process an action on a list of post IDs.
	 *
	 * @param string $action   restore|delete|dismiss.
	 * @param int[]  $post_ids Post IDs.
	 */
	private static function process_action( $action, array $post_ids ) {
		foreach ( $post_ids as $post_id ) {
			switch ( $action ) {
				case 'restore':
					// Log restore before clearing meta (meta needed for snapshot).
					NeoNews_Expiry_Log::write( $post_id, 'restored', get_current_user_id() );
					// Re-publish the post and clear all expiry meta.
					wp_update_post( array(
						'ID'          => $post_id,
						'post_status' => 'publish',
					) );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_DATE );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_ACTION );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_SET_BY );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE_BY );
					NeoNews_Expiry_Scheduler::unschedule( $post_id );
					break;

				case 'delete':
					// Log the permanent deletion before removing the post.
					NeoNews_Expiry_Log::write( $post_id, 'deleted', get_current_user_id() );
					// Permanently delete — bypass trash.
					wp_delete_post( $post_id, true );
					break;

				case 'dismiss':
					// Keep post as-is (stays draft/trash) but remove expiry markers
					// so it no longer appears in this review list.
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_DATE );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_ACTION );
					delete_post_meta( $post_id, NeoNews_Expiry_Meta::META_DONE );
					break;
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/*  Review page                                                        */
	/* ------------------------------------------------------------------ */

	public static function render_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'neonews-expiry' ) );
		}

		$posts = self::get_expired_posts();
		$nonce_url = wp_nonce_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ), 'nn_expiry_action' );
		?>
		<div class="wrap nn-expiry-review">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( '⏰ Expired Posts — Admin Review', 'neonews-expiry' ); ?>
			</h1>

			<?php if ( ! empty( $_GET['nn_done'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Action completed successfully.', 'neonews-expiry' ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['nn_highlighted'] ) ) : ?>
			<div class="notice notice-warning is-dismissible">
				<p><?php esc_html_e( '⚠ You tried to visit an expired post on the frontend. It has been blocked. Review it below.', 'neonews-expiry' ); ?></p>
			</div>
			<?php endif; ?>

			<p class="description" style="margin:8px 0 16px;">
				<?php esc_html_e( 'These posts have passed their expiry time. They are no longer visible to the public. Review and choose to restore, permanently delete, or dismiss each post.', 'neonews-expiry' ); ?>
			</p>

			<?php if ( empty( $posts ) ) : ?>
			<div class="nn-expiry-empty">
				<span class="dashicons dashicons-yes-alt" style="font-size:48px;color:#46b450;"></span>
				<p><?php esc_html_e( 'No expired posts. All clear!', 'neonews-expiry' ); ?></p>
			</div>
			<?php else : ?>

			<form method="post" id="nn-expiry-form" action="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>">
				<?php wp_nonce_field( 'nn_expiry_bulk' ); ?>

				<!-- Single hidden field — JS copies the active select value here before submit -->
				<input type="hidden" name="nn_bulk_action" id="nn-bulk-action-value" value="" />

				<?php
				// Reusable bulk bar — both bars use class nn-bulk-select (not name).
				$bulk_bar = function( $pos ) {
					?>
					<div class="tablenav <?php echo esc_attr( $pos ); ?>">
						<div class="alignleft actions bulkactions">
							<select class="nn-bulk-select">
								<option value=""><?php esc_html_e( '— Bulk action —', 'neonews-expiry' ); ?></option>
								<option value="restore"><?php esc_html_e( '↩ Restore (re-publish)', 'neonews-expiry' ); ?></option>
								<option value="delete"><?php esc_html_e( '🗑 Delete permanently', 'neonews-expiry' ); ?></option>
							</select>
							<button type="submit" class="button action nn-bulk-apply"><?php esc_html_e( 'Apply', 'neonews-expiry' ); ?></button>
							<span class="nn-selected-count" style="margin-left:10px;color:#646970;font-size:13px;line-height:28px;"></span>
						</div>
						<br class="clear" />
					</div>
					<?php
				};
				$bulk_bar( 'top' );
				?>

				<table class="wp-list-table widefat fixed striped posts nn-expiry-table">
					<thead>
						<tr>
							<td class="manage-column check-column">
								<input type="checkbox" id="nn-check-all-top" class="nn-check-all" title="<?php esc_attr_e( 'Select all', 'neonews-expiry' ); ?>" />
							</td>
							<th class="manage-column"><?php esc_html_e( 'Title', 'neonews-expiry' ); ?></th>
							<th class="manage-column" style="width:140px;"><?php esc_html_e( 'Author', 'neonews-expiry' ); ?></th>
							<th class="manage-column" style="width:160px;"><?php esc_html_e( 'Expired on', 'neonews-expiry' ); ?></th>
							<th class="manage-column" style="width:110px;"><?php esc_html_e( 'Status', 'neonews-expiry' ); ?></th>
							<th class="manage-column" style="width:220px;"><?php esc_html_e( 'Actions', 'neonews-expiry' ); ?></th>
						</tr>
					</thead>
					<tfoot>
						<tr>
							<td class="manage-column check-column">
								<input type="checkbox" id="nn-check-all-bottom" class="nn-check-all" title="<?php esc_attr_e( 'Select all', 'neonews-expiry' ); ?>" />
							</td>
							<th class="manage-column"><?php esc_html_e( 'Title', 'neonews-expiry' ); ?></th>
							<th class="manage-column"><?php esc_html_e( 'Author', 'neonews-expiry' ); ?></th>
							<th class="manage-column"><?php esc_html_e( 'Expired on', 'neonews-expiry' ); ?></th>
							<th class="manage-column"><?php esc_html_e( 'Status', 'neonews-expiry' ); ?></th>
							<th class="manage-column"><?php esc_html_e( 'Actions', 'neonews-expiry' ); ?></th>
						</tr>
					</tfoot>
					<tbody>
					<?php
					$highlighted = ! empty( $_GET['nn_highlighted'] ) ? (int) $_GET['nn_highlighted'] : 0;
					foreach ( $posts as $post ) :
						$expiry_ts  = (int) get_post_meta( $post->ID, NeoNews_Expiry_Meta::META_DATE, true );
						$expiry_fmt = $expiry_ts
							? get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $expiry_ts ), get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) )
							: '—';
						$edit_url       = get_edit_post_link( $post->ID );
						$preview        = get_preview_post_link( $post->ID );
						$is_highlighted = ( $highlighted && $highlighted === $post->ID );

						$action_base = add_query_arg( array(
							'page'     => self::PAGE_SLUG,
							'nn_post'  => $post->ID,
							'_wpnonce' => wp_create_nonce( 'nn_expiry_action' ),
						), admin_url( 'admin.php' ) );
					?>
					<tr<?php echo $is_highlighted ? ' class="nn-expiry-highlighted"' : ''; ?>>
						<th scope="row" class="check-column">
							<input type="checkbox" name="nn_post_ids[]" value="<?php echo esc_attr( $post->ID ); ?>" class="nn-row-check" />
						</th>
						<td class="column-title">
							<strong>
								<a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $post->post_title ?: __( '(no title)', 'neonews-expiry' ) ); ?></a>
							</strong>
							<div class="row-actions">
								<span><a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'neonews-expiry' ); ?></a></span>
								&nbsp;|&nbsp;
								<span><a href="<?php echo esc_url( $preview ); ?>" target="_blank"><?php esc_html_e( 'Preview', 'neonews-expiry' ); ?></a></span>
							</div>
						</td>
						<td><?php echo esc_html( get_the_author_meta( 'display_name', $post->post_author ) ); ?></td>
						<td><?php echo esc_html( $expiry_fmt ); ?></td>
						<td>
							<span class="nn-expiry-status nn-expiry-status--<?php echo esc_attr( $post->post_status ); ?>">
								<?php echo esc_html( ucfirst( $post->post_status ) ); ?>
							</span>
						</td>
						<td class="nn-expiry-actions">
							<a href="<?php echo esc_url( add_query_arg( 'nn_action', 'restore', $action_base ) ); ?>"
							   class="button button-small nn-btn-restore"
							   onclick="return confirm('<?php esc_attr_e( 'Restore and re-publish this post?', 'neonews-expiry' ); ?>')">
								<?php esc_html_e( '↩ Restore', 'neonews-expiry' ); ?>
							</a>
							<a href="<?php echo esc_url( add_query_arg( 'nn_action', 'delete', $action_base ) ); ?>"
							   class="button button-small nn-btn-delete"
							   onclick="return confirm('<?php esc_attr_e( 'Permanently delete this post? This cannot be undone.', 'neonews-expiry' ); ?>')">
								<?php esc_html_e( '🗑 Delete', 'neonews-expiry' ); ?>
							</a>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<?php $bulk_bar( 'bottom' ); ?>

			</form>

			<script>
			(function () {
				var form      = document.getElementById('nn-expiry-form');
				var rowChecks = form.querySelectorAll('.nn-row-check');
				var allChecks = form.querySelectorAll('.nn-check-all');
				var counts    = form.querySelectorAll('.nn-selected-count');
				var total     = rowChecks.length;

				function updateState() {
					var checked = form.querySelectorAll('.nn-row-check:checked').length;

					// Update "select all" checkboxes — checked / indeterminate / unchecked.
					allChecks.forEach(function (cb) {
						if ( checked === 0 ) {
							cb.checked       = false;
							cb.indeterminate = false;
						} else if ( checked === total ) {
							cb.checked       = true;
							cb.indeterminate = false;
						} else {
							cb.checked       = false;
							cb.indeterminate = true;
						}
					});

					// Update selected count labels.
					counts.forEach(function (el) {
						el.textContent = checked
							? checked + ' <?php echo esc_js( __( 'selected', 'neonews-expiry' ) ); ?>'
							: '';
					});
				}

				// Toggle all rows when a "select all" checkbox changes.
				allChecks.forEach(function (cb) {
					cb.addEventListener('change', function () {
						rowChecks.forEach(function (r) { r.checked = cb.checked; });
						// Sync the other "select all" checkbox.
						allChecks.forEach(function (other) {
							other.checked       = cb.checked;
							other.indeterminate = false;
						});
						updateState();
					});
				});

				// Update state whenever a row checkbox changes.
				rowChecks.forEach(function (cb) {
					cb.addEventListener('change', updateState);
				});

				var hiddenAction = document.getElementById('nn-bulk-action-value');
				var selects      = form.querySelectorAll('.nn-bulk-select');

				// Whenever any select changes, sync all selects + hidden field.
				selects.forEach(function (sel) {
					sel.addEventListener('change', function () {
						hiddenAction.value = sel.value;
						// Keep both dropdowns in sync visually.
						selects.forEach(function (other) {
							if ( other !== sel ) {
								other.value = sel.value;
							}
						});
					});
				});

				// Validate + copy active value into hidden field before submit.
				form.addEventListener('submit', function (e) {
					// Find the last-changed select that has a value, or first non-empty.
					var action = hiddenAction.value;
					if ( ! action ) {
						// Fallback: check if any select has a value selected right now.
						selects.forEach(function (sel) {
							if ( sel.value ) { action = sel.value; }
						});
					}

					var checked = form.querySelectorAll('.nn-row-check:checked').length;

					if ( ! action ) {
						e.preventDefault();
						alert('<?php echo esc_js( __( 'Please select a bulk action first.', 'neonews-expiry' ) ); ?>');
						return;
					}
					if ( checked === 0 ) {
						e.preventDefault();
						alert('<?php echo esc_js( __( 'Please select at least one post.', 'neonews-expiry' ) ); ?>');
						return;
					}

					// Copy final action into hidden field.
					hiddenAction.value = action;

					if ( 'delete' === action ) {
						if ( ! confirm('<?php echo esc_js( __( 'Permanently delete the selected posts? This cannot be undone.', 'neonews-expiry' ) ); ?>') ) {
							e.preventDefault();
						}
					}
				});
			})();
			</script>

			<?php endif; ?>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/*  Dashboard widget                                                   */
	/* ------------------------------------------------------------------ */

	public static function register_dashboard_widget() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'nn_expiry_widget',
			__( '⏰ Post Expiry Review', 'neonews-expiry' ),
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	public static function render_dashboard_widget() {
		$count = self::expired_count();
		$posts = self::get_expired_posts( 5 );

		if ( ! $count ) {
			echo '<p>' . esc_html__( 'No expired posts awaiting review.', 'neonews-expiry' ) . '</p>';
			return;
		}

		echo '<p>';
		printf(
			/* translators: %d: number of expired posts */
			esc_html( _n( '%d post has expired and needs review.', '%d posts have expired and need review.', $count, 'neonews-expiry' ) ),
			(int) $count
		);
		echo '</p><ul style="margin:0;padding:0 0 0 1.2em;">';
		foreach ( $posts as $post ) {
			$ts  = (int) get_post_meta( $post->ID, NeoNews_Expiry_Meta::META_DATE, true );
			$ago = $ts ? human_time_diff( $ts, time() ) . ' ' . __( 'ago', 'neonews-expiry' ) : '';
			echo '<li><a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html( $post->post_title ?: __( '(no title)', 'neonews-expiry' ) ) . '</a>';
			if ( $ago ) {
				echo ' <small style="color:#aaa;">— ' . esc_html( $ago ) . '</small>';
			}
			echo '</li>';
		}
		echo '</ul>';
		echo '<p style="margin-top:10px;"><a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) . '" class="button button-primary">' . esc_html__( 'Review all expired posts →', 'neonews-expiry' ) . '</a></p>';
	}

	/* ------------------------------------------------------------------ */
	/*  Helpers                                                            */
	/* ------------------------------------------------------------------ */

	private static function expired_count() {
		$q = new WP_Query( array(
			'post_type'      => 'post',
			'post_status'    => array( 'any', 'trash' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => NeoNews_Expiry_Meta::META_DONE,
			'meta_value'     => '1',
		) );
		return (int) $q->found_posts;
	}

	private static function get_expired_posts( $limit = -1 ) {
		return get_posts( array(
			'post_type'      => 'post',
			'post_status'    => array( 'any', 'trash', 'draft', 'private' ),
			'posts_per_page' => $limit,
			'orderby'        => 'meta_value_num',
			'meta_key'       => NeoNews_Expiry_Meta::META_DATE,
			'order'          => 'DESC',
			'meta_query'     => array(
				array(
					'key'   => NeoNews_Expiry_Meta::META_DONE,
					'value' => '1',
				),
			),
		) );
	}

	/* ------------------------------------------------------------------ */
	/*  Styles                                                             */
	/* ------------------------------------------------------------------ */

	public static function enqueue_styles( $hook ) {
		if ( strpos( $hook, self::PAGE_SLUG ) === false ) {
			return;
		}
		wp_add_inline_style( 'wp-admin', '
			.nn-expiry-review .nn-expiry-empty { text-align:center; padding:40px 0; color:#646970; }
			.nn-expiry-review .nn-expiry-table td, .nn-expiry-review .nn-expiry-table th { vertical-align:middle; }
			.nn-expiry-actions .button { margin-right:4px; }
			.nn-btn-restore { color:#2271b1 !important; border-color:#2271b1 !important; }
			.nn-btn-delete  { color:#b32d2e !important; border-color:#b32d2e !important; }
			.nn-btn-dismiss { color:#646970 !important; }
			.nn-expiry-status { display:inline-block; padding:2px 7px; border-radius:3px; font-size:11px; font-weight:600; background:#f0f0f1; color:#3c434a; }
			.nn-expiry-status--trash { background:#f8d7da; color:#842029; }
			.nn-expiry-status--draft { background:#fff3cd; color:#664d03; }
			.nn-expiry-highlighted { background:#fff8e1 !important; outline:2px solid #f0a500; }
			.nn-expiry-highlighted td { border-top:2px solid #f0a500 !important; border-bottom:2px solid #f0a500 !important; }
			.nn-row-check:checked + td, tr:has(.nn-row-check:checked) { background:#f0f6fc; }
			.nn-bulk-select { min-width:180px; }
		' );
	}

	public static function menu_badge() {
		$count = self::expired_count();
		if ( ! $count ) {
			return;
		}
		?>
		<style>
		#toplevel_page_nn-expiry-review .wp-menu-name:after {
			content: "<?php echo (int) $count; ?>";
			display: inline-block;
			vertical-align: top;
			box-sizing: border-box;
			margin: 1px 0 -1px 5px;
			padding: 0 5px;
			min-width: 18px;
			height: 18px;
			border-radius: 9px;
			background-color: #ca4a1f;
			color: #fff;
			font-size: 11px;
			line-height: 1.6;
			text-align: center;
		}
		</style>
		<?php
	}
}
