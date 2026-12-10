<?php
/**
 * Click counting: a public beacon endpoint, daily totals and the admin reports.
 *
 * Counts are anonymous. Each day keeps one number per event; no visitor data,
 * IP addresses or cookies are stored (the rate limit keys on a salted hash that
 * expires after ten minutes).
 *
 * @package QuickChatFloatingWidget
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_qcw_track', 'qcw_track_event' );
add_action( 'wp_ajax_nopriv_qcw_track', 'qcw_track_event' );
add_action( 'wp_dashboard_setup', 'qcw_add_dashboard_widget' );
add_action( 'admin_post_qcw_reset_stats', 'qcw_reset_stats' );

/** Days of history to keep. */
const QCW_STATS_DAYS = 400;

/**
 * Events that can be counted, in report order. Channel keys mean "clicked".
 *
 * @return array<string, string>
 */
function qcw_stat_events() {
	return array_merge(
		array( 'open' => __( 'Widget opened', 'quickchat-floating-widget' ) ),
		qcw_channels(),
		array( 'form_sent' => __( 'Form messages sent', 'quickchat-floating-widget' ) )
	);
}

/** Name of the counts table. */
function qcw_stats_table() {
	global $wpdb;
	return $wpdb->prefix . 'qcw_stats';
}

/**
 * Create the counts table on first use. One row per day and event; the
 * primary key lets each click be added with a single atomic query.
 */
function qcw_stats_install() {
	if ( '1' === get_option( 'qcw_stats_db' ) ) {
		return;
	}
	global $wpdb;
	// IF NOT EXISTS: two first-ever clicks can arrive at the same moment.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query(
		'CREATE TABLE IF NOT EXISTS ' . qcw_stats_table() . " (
			day date NOT NULL,
			event varchar(20) NOT NULL,
			count int unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY (day, event)
		) {$wpdb->get_charset_collate()}"
	);
	update_option( 'qcw_stats_db', '1', true );
}

/**
 * Add one to today's total for an event.
 *
 * @param string $event Event key from qcw_stat_events().
 */
function qcw_stats_record( $event ) {
	if ( ! array_key_exists( $event, qcw_stat_events() ) ) {
		return;
	}
	global $wpdb;
	qcw_stats_install();
	$table = qcw_stats_table();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Atomic counter on the plugin's own table.
	$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (day, event, count) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE count = count + 1", wp_date( 'Y-m-d' ), $event ) );

	// Now and then, drop days past the retention window.
	if ( 1 === wp_rand( 1, 200 ) ) {
		$cutoff = ( new DateTimeImmutable( 'now', wp_timezone() ) )->modify( '-' . QCW_STATS_DAYS . ' days' )->format( 'Y-m-d' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE day < %s", $cutoff ) );
	}
}

/**
 * Totals for the last N days, including today.
 *
 * @param int $days Number of days.
 * @return array{totals: array<string,int>, daily: array<string,int>}
 */
function qcw_stats_summary( $days ) {
	global $wpdb;
	$totals = array_fill_keys( array_keys( qcw_stat_events() ), 0 );
	$daily  = array();
	$today  = new DateTimeImmutable( 'now', wp_timezone() );

	for ( $i = $days - 1; $i >= 0; $i-- ) {
		$daily[ $today->modify( "-{$i} days" )->format( 'Y-m-d' ) ] = 0;
	}

	$rows = array();
	if ( '1' === get_option( 'qcw_stats_db' ) ) {
		$table = qcw_stats_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT day, event, count FROM {$table} WHERE day >= %s", array_key_first( $daily ) ), ARRAY_A );
	}

	foreach ( (array) $rows as $row ) {
		$event = $row['event'];
		$count = (int) $row['count'];
		if ( ! isset( $totals[ $event ] ) ) {
			continue;
		}
		$totals[ $event ] += $count;
		// The daily chart shows contact clicks: not opens, not sent forms.
		if ( 'open' !== $event && 'form_sent' !== $event && isset( $daily[ $row['day'] ] ) ) {
			$daily[ $row['day'] ] += $count;
		}
	}

	return array(
		'totals' => $totals,
		'daily'  => $daily,
	);
}

/**
 * Allow 30 counted events per visitor per 10 minutes, so one visitor or bot
 * cannot inflate the numbers.
 *
 * @return bool
 */
function qcw_track_allowed() {
	$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$binary  = filter_var( $address, FILTER_VALIDATE_IP ) ? inet_pton( $address ) : '';
	$key     = 'qcw_track_' . substr( hash_hmac( 'sha256', $binary, wp_salt( 'nonce' ) ), 0, 32 );
	$count   = (int) get_transient( $key );

	if ( $count >= 30 ) {
		return false;
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
	return true;
}

/**
 * Beacon endpoint. No nonce: pages are often cached, and the worst a forged
 * request can do is add a rate-limited count to an enabled channel.
 */
function qcw_track_event() {
	nocache_headers();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( '', '', array( 'response' => 405 ) );
	}

	$options = qcw_settings();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Anonymous counter, see above.
	$event = sanitize_key( wp_unslash( qcw_string( $_POST, 'event' ) ) );
	$valid = 'open' === $event || ( isset( $options['channels'][ $event ] ) && $options['channels'][ $event ]['enabled'] );

	if ( $options['track_clicks'] && $valid && qcw_track_allowed() ) {
		qcw_stats_record( $event );
	}

	status_header( 204 );
	exit;
}

/**
 * Print the per-channel report used on the settings page and the dashboard.
 *
 * @param int  $days Number of days.
 * @param bool $compact Whether to hide the daily chart.
 */
function qcw_render_stats( $days, $compact = false ) {
	$summary  = qcw_stats_summary( $days );
	$totals   = $summary['totals'];
	$events   = qcw_stat_events();
	$channels = array_intersect_key( $totals, qcw_channels() );
	$clicks   = array_sum( $channels );
	$max      = max( 1, max( $channels ) );
	arsort( $channels );
	?>
	<div class="qcw_stats">
		<div class="qcw_stat_tiles">
			<div><strong><?php echo esc_html( number_format_i18n( $clicks ) ); ?></strong><span><?php esc_html_e( 'Contact clicks', 'quickchat-floating-widget' ); ?></span></div>
			<div><strong><?php echo esc_html( number_format_i18n( $totals['open'] ) ); ?></strong><span><?php esc_html_e( 'Widget opened', 'quickchat-floating-widget' ); ?></span></div>
			<div><strong><?php echo esc_html( number_format_i18n( $totals['form_sent'] ) ); ?></strong><span><?php esc_html_e( 'Form messages sent', 'quickchat-floating-widget' ); ?></span></div>
		</div>

		<?php if ( ! $compact ) : ?>
			<?php $peak = max( 1, max( $summary['daily'] ) ); ?>
			<div class="qcw_stat_chart" role="img" aria-label="<?php esc_attr_e( 'Contact clicks per day', 'quickchat-floating-widget' ); ?>">
				<?php foreach ( $summary['daily'] as $day => $count ) : ?>
					<span style="height: <?php echo esc_attr( (string) round( $count / $peak * 100 ) ); ?>%" title="<?php echo esc_attr( wp_date( get_option( 'date_format' ), strtotime( $day . ' 12:00' ) ) . ': ' . $count ); ?>"></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $clicks ) : ?>
			<ul class="qcw_stat_bars">
				<?php foreach ( $channels as $key => $count ) : ?>
					<?php
					if ( ! $count ) {
						continue;
					}
					?>
					<li>
						<span class="qcw_stat_name"><?php echo esc_html( $events[ $key ] ); ?></span>
						<span class="qcw_stat_bar"><span style="width: <?php echo esc_attr( (string) round( $count / $max * 100 ) ); ?>%"></span></span>
						<span class="qcw_stat_num"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="qcw_stat_empty"><?php esc_html_e( 'No contact clicks in this period yet.', 'quickchat-floating-widget' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/** Register the dashboard widget for users who can manage the plugin. */
function qcw_add_dashboard_widget() {
	if ( current_user_can( 'manage_options' ) && qcw_settings()['track_clicks'] ) {
		wp_add_dashboard_widget( 'qcw_dashboard_stats', __( 'QuickChat · last 30 days', 'quickchat-floating-widget' ), 'qcw_render_dashboard_widget' );
	}
}

/** Dashboard widget body. */
function qcw_render_dashboard_widget() {
	qcw_dashboard_styles();
	qcw_render_stats( 30, true );
	printf(
		'<p class="qcw_stat_more"><a href="%s">%s</a></p>',
		esc_url( admin_url( 'options-general.php?page=qcw_settings#stats' ) ),
		esc_html__( 'Full report', 'quickchat-floating-widget' )
	);
}

/** Minimal styles for the dashboard, where the settings stylesheet is not loaded. */
function qcw_dashboard_styles() {
	?>
	<style>
		.qcw_stat_tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px}
		.qcw_stat_tiles div{background:#f6f7f7;border-radius:8px;padding:10px 12px}
		.qcw_stat_tiles strong{display:block;font-size:22px;line-height:1.2}
		.qcw_stat_tiles span{color:#646970;font-size:12px}
		.qcw_stat_bars{margin:0}
		.qcw_stat_bars li{display:grid;grid-template-columns:120px 1fr 40px;gap:10px;align-items:center;margin:0 0 6px}
		.qcw_stat_bar{height:8px;background:#f0f0f1;border-radius:4px;overflow:hidden}
		.qcw_stat_bar span{display:block;height:100%;background:var(--wp-admin-theme-color,#2271b1)}
		.qcw_stat_num{text-align:right;font-variant-numeric:tabular-nums}
		.qcw_stat_empty{color:#646970}
	</style>
	<?php
}

/** Clear all counts (POST from the settings page). */
function qcw_reset_stats() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'quickchat-floating-widget' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'qcw_reset_stats' );
	if ( '1' === get_option( 'qcw_stats_db' ) ) {
		global $wpdb;
		$table = qcw_stats_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DELETE FROM {$table}" );
	}
	wp_safe_redirect( admin_url( 'options-general.php?page=qcw_settings&qcw_reset=1#stats' ) );
	exit;
}
