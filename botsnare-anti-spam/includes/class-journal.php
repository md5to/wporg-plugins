<?php
/**
 * Journal: blocked-attempt log stored in a custom table.
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocked attempts journal.
 */
final class Journal {

	const DB_VERSION = '1';
	const CRON       = 'botsnare_purge_journal';

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'botsnare_journal';
	}

	/**
	 * Create table + schedule purge.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			context varchar(32) NOT NULL DEFAULT '',
			reason varchar(32) NOT NULL DEFAULT '',
			ip_hash char(64) NOT NULL DEFAULT '',
			ip_masked varchar(64) NOT NULL DEFAULT '',
			agent varchar(190) NOT NULL DEFAULT '',
			sample text NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY context (context)
			) {$charset};"
		);
		update_option( 'botsnare_db_version', self::DB_VERSION, false );
		if ( false === get_option( Options::KEY ) ) {
			add_option( Options::KEY, Options::defaults() );
		}
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	/**
	 * Run install after updates.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'botsnare_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
		add_action( self::CRON, array( __CLASS__, 'purge' ) );
	}

	/**
	 * Remove cron on deactivation.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Record a blocked attempt.
	 *
	 * @param string $context Form context (comments, cf7…).
	 * @param string $reason  Reason code.
	 * @param string $sample  Short sample of submitted text.
	 */
	public static function record( $context, $reason, $sample = '' ) {
		global $wpdb;
		$sample = wp_strip_all_tags( (string) $sample );
		$sample = mb_substr( preg_replace( '/\s+/', ' ', $sample ), 0, 200 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table insert.
		$wpdb->insert(
			self::table(),
			array(
				'created_at' => current_time( 'mysql', true ),
				'context'    => sanitize_key( $context ),
				'reason'     => sanitize_key( $reason ),
				'ip_hash'    => Visitor::ip_hash(),
				'ip_masked'  => Visitor::ip_masked(),
				'agent'      => Visitor::agent(),
				'sample'     => $sample,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		/**
		 * Fires after a submission was blocked.
		 *
		 * @param string $context Context.
		 * @param string $reason  Reason.
		 */
		do_action( 'botsnare_blocked', $context, $reason );
	}

	/**
	 * Count of legitimate submissions that passed (for the spam ratio).
	 *
	 * @param string $context Context.
	 */
	public static function bump_passed( $context ) {
		$stats = get_option( 'botsnare_passed', array() );
		$stats = is_array( $stats ) ? $stats : array();
		$day   = gmdate( 'Y-m-d' );
		if ( ! isset( $stats[ $day ] ) ) {
			$stats[ $day ] = array();
		}
		$ctx                   = sanitize_key( $context );
		$stats[ $day ][ $ctx ] = isset( $stats[ $day ][ $ctx ] ) ? $stats[ $day ][ $ctx ] + 1 : 1;
		// Keep 60 days.
		ksort( $stats );
		$stats = array_slice( $stats, -60, null, true );
		update_option( 'botsnare_passed', $stats, false );
	}

	/**
	 * Passed submissions over N days.
	 *
	 * @param int $days Days.
	 * @return int
	 */
	public static function passed_total( $days ) {
		$stats = get_option( 'botsnare_passed', array() );
		$since = gmdate( 'Y-m-d', time() - ( (int) $days - 1 ) * DAY_IN_SECONDS );
		$total = 0;
		foreach ( (array) $stats as $day => $ctx ) {
			if ( $day >= $since ) {
				$total += array_sum( (array) $ctx );
			}
		}
		return $total;
	}

	/**
	 * Blocked count since N days ago.
	 *
	 * @param int $days Days.
	 * @return int
	 */
	public static function blocked_total( $days ) {
		global $wpdb;
		$table = self::table();
		$since = gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is internal.
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE created_at >= %s", $since ) );
	}

	/**
	 * Group counts by a column over N days.
	 *
	 * @param string $column context|reason.
	 * @param int    $days   Days.
	 * @return array value => count.
	 */
	public static function breakdown( $column, $days ) {
		global $wpdb;
		$column = 'reason' === $column ? 'reason' : 'context';
		$table  = self::table();
		$since  = gmdate( 'Y-m-d H:i:s', time() - (int) $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- whitelisted column + internal table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$column} AS k, COUNT(*) AS n FROM {$table} WHERE created_at >= %s GROUP BY {$column} ORDER BY n DESC", $since ) );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row->k ] = (int) $row->n;
		}
		return $out;
	}

	/**
	 * Blocked per day for the last N days (oldest first).
	 *
	 * @param int $days Days.
	 * @return array Y-m-d => count.
	 */
	public static function daily( $days ) {
		global $wpdb;
		$table = self::table();
		$since = gmdate( 'Y-m-d 00:00:00', time() - ( (int) $days - 1 ) * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT SUBSTR(created_at, 1, 10) AS d, COUNT(*) AS n FROM {$table} WHERE created_at >= %s GROUP BY SUBSTR(created_at, 1, 10)", $since ) );
		$map  = array();
		foreach ( (array) $rows as $row ) {
			$map[ $row->d ] = (int) $row->n;
		}
		$out = array();
		for ( $i = (int) $days - 1; $i >= 0; $i-- ) {
			$d         = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$out[ $d ] = isset( $map[ $d ] ) ? $map[ $d ] : 0;
		}
		return $out;
	}

	/**
	 * Recent entries.
	 *
	 * @param int    $limit   Limit.
	 * @param int    $offset  Offset.
	 * @param string $context Optional context filter.
	 * @return array
	 */
	public static function recent( $limit = 50, $offset = 0, $context = '' ) {
		global $wpdb;
		$table = self::table();
		if ( '' !== $context ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE context = %s ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", $context, $limit, $offset ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", $limit, $offset ) );
	}

	/**
	 * Total rows (optionally per context).
	 *
	 * @param string $context Context.
	 * @return int
	 */
	public static function count( $context = '' ) {
		global $wpdb;
		$table = self::table();
		if ( '' !== $context ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE context = %s", $context ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
	}

	/**
	 * Delete entries older than the retention period.
	 */
	public static function purge() {
		global $wpdb;
		$table  = self::table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - (int) Options::get( 'log_days' ) * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
	}

	/**
	 * Empty the journal.
	 */
	public static function clear() {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table.
		$wpdb->query( "DELETE FROM {$table}" );
		delete_option( 'botsnare_passed' );
	}
}
