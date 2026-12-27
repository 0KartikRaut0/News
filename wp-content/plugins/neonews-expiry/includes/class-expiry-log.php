<?php
/**
 * Expiry Log — records every expiry / permanent deletion event in a custom DB table.
 *
 * Table: {prefix}nn_expiry_log
 *   id            — auto-increment primary key
 *   post_id       — original post ID (may no longer exist after deletion)
 *   post_title    — snapshot of title at expiry time
 *   post_author   — user ID of original post author
 *   categories    — comma-separated category names (snapshot)
 *   expiry_date   — UTC timestamp when post was scheduled to expire
 *   event_date    — UTC timestamp when this log entry was written
 *   event_type    — 'unpublish' | 'trash' | 'deleted'
 *   actor_id      — user ID who triggered it (0 = cron / automatic)
 *   actor_name    — display name snapshot at log time
 *   scheduled_by  — user ID who originally set the expiry date
 *   scheduled_by_name — display name snapshot
 *
 * @package NeoNews_Expiry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Expiry_Log {

	const TABLE   = 'nn_expiry_log';
	const VERSION = 1;
	const OPT_VER = 'nn_expiry_log_db_ver';

	/* ------------------------------------------------------------------ */
	/*  Install / upgrade                                                  */
	/* ------------------------------------------------------------------ */

	public static function install() {
		global $wpdb;

		if ( (int) get_option( self::OPT_VER, 0 ) >= self::VERSION ) {
			return;
		}

		$table   = $wpdb->prefix . self::TABLE;
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id       BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			post_title    TEXT NOT NULL DEFAULT '',
			post_author   BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			post_author_name VARCHAR(250) NOT NULL DEFAULT '',
			categories    TEXT NOT NULL DEFAULT '',
			expiry_date   BIGINT(20) NOT NULL DEFAULT 0,
			event_date    BIGINT(20) NOT NULL DEFAULT 0,
			event_type    VARCHAR(20) NOT NULL DEFAULT 'unpublish',
			actor_id      BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			actor_name    VARCHAR(250) NOT NULL DEFAULT '',
			scheduled_by  BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			scheduled_by_name VARCHAR(250) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY post_id   (post_id),
			KEY event_date (event_date),
			KEY event_type (event_type)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::OPT_VER, self::VERSION );
	}

	/* ------------------------------------------------------------------ */
	/*  Write a log entry                                                  */
	/* ------------------------------------------------------------------ */

	/**
	 * @param int    $post_id   Post ID.
	 * @param string $event     'unpublish' | 'trash' | 'deleted'.
	 * @param int    $actor_id  User ID, 0 for cron.
	 */
	public static function write( $post_id, $event, $actor_id = 0 ) {
		global $wpdb;

		$post = get_post( $post_id );

		// Snapshot post data (post may be deleted right after this call).
		$post_title  = $post ? $post->post_title : '';
		$post_author = $post ? (int) $post->post_author : 0;
		$post_author_name = $post_author
			? get_the_author_meta( 'display_name', $post_author )
			: '';

		// Categories snapshot.
		$cats = array();
		if ( $post ) {
			$terms = get_the_terms( $post_id, 'category' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$cats = wp_list_pluck( $terms, 'name' );
			}
		}

		// Who triggered it.
		$actor_name = ( 0 === (int) $actor_id )
			? __( 'Auto (scheduled)', 'neonews-expiry' )
			: get_the_author_meta( 'display_name', (int) $actor_id );

		// Who originally scheduled the expiry.
		$scheduled_by      = (int) get_post_meta( $post_id, NeoNews_Expiry_Meta::META_SET_BY, true );
		$scheduled_by_name = $scheduled_by
			? get_the_author_meta( 'display_name', $scheduled_by )
			: __( 'Unknown', 'neonews-expiry' );

		$expiry_date = (int) get_post_meta( $post_id, NeoNews_Expiry_Meta::META_DATE, true );

		$wpdb->insert(
			$wpdb->prefix . self::TABLE,
			array(
				'post_id'           => (int) $post_id,
				'post_title'        => $post_title,
				'post_author'       => $post_author,
				'post_author_name'  => $post_author_name,
				'categories'        => implode( ', ', $cats ),
				'expiry_date'       => $expiry_date,
				'event_date'        => time(),
				'event_type'        => sanitize_key( $event ),
				'actor_id'          => (int) $actor_id,
				'actor_name'        => $actor_name,
				'scheduled_by'      => $scheduled_by,
				'scheduled_by_name' => $scheduled_by_name,
			),
			array( '%d', '%s', '%d', '%s', '%s', '%d', '%d', '%s', '%d', '%s', '%d', '%s' )
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Query helpers                                                      */
	/* ------------------------------------------------------------------ */

	/**
	 * @param array $args  page, per_page, search, event_type, date_from, date_to, orderby, order.
	 * @return array{ rows: array, total: int }
	 */
	public static function get_rows( array $args = array() ) {
		global $wpdb;

		$defaults = array(
			'page'       => 1,
			'per_page'   => 25,
			'search'     => '',
			'event_type' => '',
			'date_from'  => '',
			'date_to'    => '',
			'orderby'    => 'event_date',
			'order'      => 'DESC',
		);
		$args = wp_parse_args( $args, $defaults );

		$table   = $wpdb->prefix . self::TABLE;
		$where   = array( '1=1' );
		$prepare = array();

		if ( $args['search'] ) {
			$where[]   = '( post_title LIKE %s OR actor_name LIKE %s OR scheduled_by_name LIKE %s OR categories LIKE %s )';
			$like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$prepare   = array_merge( $prepare, array( $like, $like, $like, $like ) );
		}

		if ( $args['event_type'] ) {
			$where[]   = 'event_type = %s';
			$prepare[] = $args['event_type'];
		}

		// Date range — convert site-local midnight to UTC timestamp.
		if ( $args['date_from'] ) {
			$ts_from   = strtotime( get_gmt_from_date( $args['date_from'] . ' 00:00:00' ) );
			$where[]   = 'event_date >= %d';
			$prepare[] = $ts_from;
		}
		if ( $args['date_to'] ) {
			$ts_to     = strtotime( get_gmt_from_date( $args['date_to'] . ' 23:59:59' ) );
			$where[]   = 'event_date <= %d';
			$prepare[] = $ts_to;
		}

		$where_sql = implode( ' AND ', $where );

		$allowed_order  = array( 'event_date', 'expiry_date', 'post_title', 'actor_name', 'event_type' );
		$allowed_dir    = array( 'ASC', 'DESC' );
		$orderby        = in_array( $args['orderby'], $allowed_order, true ) ? $args['orderby'] : 'event_date';
		$order          = in_array( strtoupper( $args['order'] ), $allowed_dir, true ) ? strtoupper( $args['order'] ) : 'DESC';

		$offset    = ( max( 1, (int) $args['page'] ) - 1 ) * (int) $args['per_page'];
		$per_page  = (int) $args['per_page'];

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$rows_sql  = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";

		if ( $prepare ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $prepare ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			$rows  = $wpdb->get_results( $wpdb->prepare( $rows_sql, array_merge( $prepare, array( $per_page, $offset ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		} else {
			$total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL
			$rows  = $wpdb->get_results( $wpdb->prepare( $rows_sql, array( $per_page, $offset ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}

		return array(
			'rows'  => $rows ?: array(),
			'total' => $total,
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Admin log page                                                     */
	/* ------------------------------------------------------------------ */

	public static function register_menu() {
		add_submenu_page(
			NeoNews_Expiry_Admin::PAGE_SLUG,
			__( 'Expiry Log', 'neonews-expiry' ),
			__( 'Expiry Log', 'neonews-expiry' ),
			'manage_options',
			'nn-expiry-log',
			array( __CLASS__, 'render_log_page' )
		);
	}

	public static function render_log_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission.', 'neonews-expiry' ) );
		}

		$search     = isset( $_GET['s'] )          ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$event_type = isset( $_GET['event_type'] ) ? sanitize_key( $_GET['event_type'] ) : '';
		$date_from  = isset( $_GET['date_from'] )  ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
		$date_to    = isset( $_GET['date_to'] )    ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
		$paged      = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
		$per_page   = 25;

		$result = self::get_rows( array(
			'page'       => $paged,
			'per_page'   => $per_page,
			'search'     => $search,
			'event_type' => $event_type,
			'date_from'  => $date_from,
			'date_to'    => $date_to,
		) );

		$rows       = $result['rows'];
		$total      = $result['total'];
		$page_count = (int) ceil( $total / $per_page );

		$base_url = admin_url( 'admin.php?page=nn-expiry-log' );
		$date_fmt = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

		$event_labels = array(
			'unpublish' => __( 'Unpublished', 'neonews-expiry' ),
			'trash'     => __( 'Trashed',     'neonews-expiry' ),
			'deleted'   => __( 'Deleted',     'neonews-expiry' ),
			'restored'  => __( 'Restored',    'neonews-expiry' ),
		);
		$event_colors = array(
			'unpublish' => '#664d03',
			'trash'     => '#842029',
			'deleted'   => '#58151c',
			'restored'  => '#0a3622',
		);
		$event_bg = array(
			'unpublish' => '#fff3cd',
			'trash'     => '#f8d7da',
			'deleted'   => '#f1aeb5',
			'restored'  => '#d1e7dd',
		);
		?>
		<div class="wrap nn-expiry-log-page">
			<h1><?php esc_html_e( '📋 Expiry Log', 'neonews-expiry' ); ?></h1>
			<p class="description"><?php esc_html_e( 'A permanent record of every post that has been expired or deleted through the Post Expiry system.', 'neonews-expiry' ); ?></p>

			<!-- Filters -->
			<form method="get" style="margin:16px 0 0;">
				<input type="hidden" name="page" value="nn-expiry-log" />
				<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"
						placeholder="<?php esc_attr_e( 'Search title, author, category…', 'neonews-expiry' ); ?>"
						style="min-width:220px;" />
					<select name="event_type">
						<option value=""><?php esc_html_e( 'All event types', 'neonews-expiry' ); ?></option>
						<?php foreach ( $event_labels as $val => $label ) : ?>
						<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $event_type, $val ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
						<?php endforeach; ?>
					</select>
					<span style="color:#646970;font-size:13px;"><?php esc_html_e( 'Date range:', 'neonews-expiry' ); ?></span>
					<input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>"
						title="<?php esc_attr_e( 'From date', 'neonews-expiry' ); ?>"
						style="width:140px;" />
					<span style="color:#646970;">—</span>
					<input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>"
						title="<?php esc_attr_e( 'To date', 'neonews-expiry' ); ?>"
						style="width:140px;" />
					<button type="submit" class="button"><?php esc_html_e( 'Filter', 'neonews-expiry' ); ?></button>
					<?php if ( $search || $event_type || $date_from || $date_to ) : ?>
					<a href="<?php echo esc_url( $base_url ); ?>" class="button"><?php esc_html_e( 'Reset', 'neonews-expiry' ); ?></a>
					<?php endif; ?>
					<span style="margin-left:auto;color:#646970;font-size:13px;">
						<?php printf( esc_html( _n( '%d record', '%d records', $total, 'neonews-expiry' ) ), (int) $total ); ?>
					</span>
				</div>
			</form>

			<?php if ( empty( $rows ) ) : ?>
			<div style="text-align:center;padding:40px 0;color:#646970;">
				<span class="dashicons dashicons-database" style="font-size:48px;"></span>
				<p><?php esc_html_e( 'No log entries found.', 'neonews-expiry' ); ?></p>
			</div>
			<?php else : ?>

			<table class="wp-list-table widefat fixed striped" style="margin-top:0;">
				<thead>
					<tr>
						<th style="width:36px;"><?php esc_html_e( '#', 'neonews-expiry' ); ?></th>
						<th><?php esc_html_e( 'Post Title', 'neonews-expiry' ); ?></th>
						<th style="width:120px;"><?php esc_html_e( 'Post Author', 'neonews-expiry' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Categories', 'neonews-expiry' ); ?></th>
						<th style="width:155px;"><?php esc_html_e( 'Scheduled Expiry', 'neonews-expiry' ); ?></th>
						<th style="width:155px;"><?php esc_html_e( 'Event Date', 'neonews-expiry' ); ?></th>
						<th style="width:95px;"><?php esc_html_e( 'Event', 'neonews-expiry' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Scheduled By', 'neonews-expiry' ); ?></th>
						<th style="width:130px;"><?php esc_html_e( 'Actioned By', 'neonews-expiry' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $row ) :
					$expiry_fmt = $row->expiry_date
						? get_date_from_gmt( gmdate( 'Y-m-d H:i:s', (int) $row->expiry_date ), $date_fmt )
						: '—';
					$event_fmt  = get_date_from_gmt( gmdate( 'Y-m-d H:i:s', (int) $row->event_date ), $date_fmt );
					$type_label = $event_labels[ $row->event_type ] ?? ucfirst( $row->event_type );
					$type_color = $event_colors[ $row->event_type ] ?? '#3c434a';
					$type_bg    = $event_bg[ $row->event_type ]    ?? '#f0f0f1';

					// Link to edit page if post still exists.
					$edit_link = get_edit_post_link( (int) $row->post_id );
				?>
				<tr>
					<td style="color:#aaa;font-size:11px;"><?php echo (int) $row->id; ?></td>
					<td>
						<?php if ( $edit_link ) : ?>
							<a href="<?php echo esc_url( $edit_link ); ?>" style="font-weight:600;">
								<?php echo esc_html( $row->post_title ?: __( '(no title)', 'neonews-expiry' ) ); ?>
							</a>
						<?php else : ?>
							<span style="font-weight:600;color:#aaa;" title="<?php esc_attr_e( 'Post permanently deleted', 'neonews-expiry' ); ?>">
								<?php echo esc_html( $row->post_title ?: __( '(no title)', 'neonews-expiry' ) ); ?>
							</span>
						<?php endif; ?>
						<div style="font-size:11px;color:#aaa;">ID: <?php echo (int) $row->post_id; ?></div>
					</td>
					<td><?php echo esc_html( $row->post_author_name ?: '—' ); ?></td>
					<td style="font-size:12px;"><?php echo esc_html( $row->categories ?: '—' ); ?></td>
					<td style="font-size:12px;"><?php echo esc_html( $expiry_fmt ); ?></td>
					<td style="font-size:12px;"><?php echo esc_html( $event_fmt ); ?></td>
					<td>
						<span style="display:inline-block;padding:2px 8px;border-radius:3px;font-size:11px;font-weight:600;background:<?php echo esc_attr( $type_bg ); ?>;color:<?php echo esc_attr( $type_color ); ?>;">
							<?php echo esc_html( $type_label ); ?>
						</span>
					</td>
					<td style="font-size:12px;"><?php echo esc_html( $row->scheduled_by_name ?: '—' ); ?></td>
					<td style="font-size:12px;font-weight:600;"><?php echo esc_html( $row->actor_name ?: '—' ); ?></td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<!-- Pagination -->
			<?php if ( $page_count > 1 ) :
				$paginate_args = array(
					'base'      => add_query_arg( 'paged', '%#%', $base_url ),
					'format'    => '',
					'current'   => $paged,
					'total'     => $page_count,
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				);
				if ( $search )     $paginate_args['base'] = add_query_arg( 's', urlencode( $search ), $paginate_args['base'] );
				if ( $event_type ) $paginate_args['base'] = add_query_arg( 'event_type', $event_type, $paginate_args['base'] );
				if ( $date_from )  $paginate_args['base'] = add_query_arg( 'date_from', $date_from, $paginate_args['base'] );
				if ( $date_to )    $paginate_args['base'] = add_query_arg( 'date_to', $date_to, $paginate_args['base'] );
			?>
			<div class="tablenav bottom" style="margin-top:8px;">
				<div class="tablenav-pages">
					<?php echo paginate_links( $paginate_args ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</div>
			<?php endif; ?>

			<?php endif; ?>
		</div>
		<?php
	}
}
