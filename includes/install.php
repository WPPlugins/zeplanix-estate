<?php
/**
 * Activation, upgrades and own tables.
 *
 * Tables (InnoDB, so bookings can use transactions and row locks):
 * - zxes_inventory: one row per unit type per local night; capacity and confirmed bookings. UNIQUE(unit_type_id, night).
 * - zxes_holds:     temporary reservations with an expiry; an expired hold never counts, with or without cron.
 * - zxes_bookings:  booking header; booking status and payment status are separate columns.
 * - zxes_booking_lines: unit type, nights and quantity per booking.
 * - zxes_events:    processed provider events (webhooks), UNIQUE(provider, event_id) for idempotency.
 * Version 2 (0.9.6, checkout): guest details, checkout token hash, visitor hash and payment reference on bookings.
 * Version 3 (0.9.7, planner): zxes_booking_log (history per booking) + cancelled/reminder/erased timestamps on bookings.
 * Version 4 (0.9.8, reviews): review_gmt on bookings (one review request per booking).
 * Version 5 (0.9.9, calendar sync): zxes_ical_feeds (connected iCal calendars per room type, cron claim columns).
 *   Imported blocks are bookings with source 'ical', status 'blocked'; payment_status 'none' | 'overlap' (some nights
 *   already booked here, not counted).
 * Version 6 (0.9.15, C4): guest portal tables. Version 7 (0.9.16, C5): gift voucher purchases, vouchers, journal,
 *   reservations, payment plans and refund orders + bookings.voucher_minor / bookings.plan_id.
 * Version 8 (0.9.17, C9): mobile revision counters and processed mobile action ids.
 * Version 9 (0.9.19): refunded amounts.
 * 1.0.4: steps 6–9 (the Stay tables: guest portal, vouchers, payment plans, refunds, mobile planner) moved to Zeplanix
 *   Estate Pro 1.4.1 (its schema 3), together with the code that uses them. Here they are empty steps, so the version
 *   numbers stay the same. Sites that already have these tables keep them unchanged: nothing is dropped, and Pro
 *   adopts them as they are (same definitions). Uninstall with "delete all data" still removes them.
 *
 * @package Zeplanix\Estate
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- schema migrations of the own tables (zxes_*), run once per version.

function zxes_activate() {
	if ( ! function_exists( 'zeplanix_shared_core_load' ) ) {
		return;
	}
	zeplanix_shared_core_load();
	zxes_grant_caps();
	zxes_install_tables();
	zxes_register_post_types();
	flush_rewrite_rules( false );
	set_transient( 'zxes_setup_notice', 1, WEEK_IN_SECONDS ); // 1.0.5: a notice on the Plugins screen instead of a redirect.
}

function zxes_deactivate() {
	flush_rewrite_rules( false ); // Data, roles and tables stay; uninstall.php removes them only on explicit request.
}

/** Rebuild permalinks once when the URL words change (site language changed). Runs after the post types are registered. */
function zxes_maybe_flush() {
	$sig = md5( wp_json_encode( array( zxes_slugs(), function_exists( 'zxes_seo_sig' ) ? zxes_seo_sig() : '', apply_filters( 'zxes_rewrite_signature', array() ) ) ) );
	if ( get_option( 'zxes_slug_sig' ) !== $sig ) {
		update_option( 'zxes_slug_sig', $sig, true );
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'zxes_maybe_flush', 99 );

/** Run pending migrations on admin load (also after a plugin update without reactivation). */
function zxes_maybe_upgrade() {
	if ( (int) get_option( 'zxes_db_version', 0 ) < zxes_db_target() ) {
		zxes_grant_caps();
		zxes_install_tables();
	}
}

function zxes_db_target() {
	return 9;
}

/** Table names with the WordPress prefix. */
function zxes_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'zxes_' . $name;
}

function zxes_install_tables() {
	return \Zeplanix\Core\Schema::migrate(
		'zxes_db_version',
		array(
			1 => function () {
				global $wpdb;
				$c  = $wpdb->get_charset_collate();
				$ok = true;
				$ok = $ok && \Zeplanix\Core\Schema::table(
					zxes_table( 'inventory' ),
					'CREATE TABLE ' . zxes_table( 'inventory' ) . " (
					unit_type_id bigint(20) unsigned NOT NULL,
					night date NOT NULL,
					capacity smallint(5) unsigned NOT NULL DEFAULT 0,
					booked smallint(5) unsigned NOT NULL DEFAULT 0,
					closed tinyint(1) unsigned NOT NULL DEFAULT 0,
					updated_gmt datetime NOT NULL,
					PRIMARY KEY  (unit_type_id,night)
				) ENGINE=InnoDB $c;"
				);
				$ok = $ok && \Zeplanix\Core\Schema::table(
					zxes_table( 'holds' ),
					'CREATE TABLE ' . zxes_table( 'holds' ) . " (
					id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
					unit_type_id bigint(20) unsigned NOT NULL,
					night date NOT NULL,
					qty smallint(5) unsigned NOT NULL DEFAULT 1,
					booking_id bigint(20) unsigned NOT NULL,
					expires_gmt datetime NOT NULL,
					PRIMARY KEY  (id),
					KEY unit_night (unit_type_id,night,expires_gmt),
					KEY booking (booking_id)
				) ENGINE=InnoDB $c;"
				);
				$ok = $ok && \Zeplanix\Core\Schema::table(
					zxes_table( 'bookings' ),
					'CREATE TABLE ' . zxes_table( 'bookings' ) . " (
					id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
					reference varchar(20) NOT NULL,
					accommodation_id bigint(20) unsigned NOT NULL,
					arrival date NOT NULL,
					departure date NOT NULL,
					status varchar(20) NOT NULL DEFAULT 'hold',
					payment_status varchar(20) NOT NULL DEFAULT 'open',
					currency char(3) NOT NULL,
					total_minor bigint(20) NOT NULL DEFAULT 0,
					paid_minor bigint(20) NOT NULL DEFAULT 0,
					quote longtext NULL,
					contact_id bigint(20) unsigned NULL,
					source varchar(40) NOT NULL DEFAULT 'direct',
					external_id varchar(191) NULL,
					idempotency_key char(64) NULL,
					locale varchar(20) NOT NULL DEFAULT '',
					created_gmt datetime NOT NULL,
					updated_gmt datetime NOT NULL,
					PRIMARY KEY  (id),
					UNIQUE KEY reference (reference),
					UNIQUE KEY idempotency (idempotency_key),
					UNIQUE KEY external (source,external_id),
					KEY accommodation (accommodation_id,arrival)
				) ENGINE=InnoDB $c;"
				);
				$ok = $ok && \Zeplanix\Core\Schema::table(
					zxes_table( 'booking_lines' ),
					'CREATE TABLE ' . zxes_table( 'booking_lines' ) . " (
					id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
					booking_id bigint(20) unsigned NOT NULL,
					unit_type_id bigint(20) unsigned NOT NULL,
					qty smallint(5) unsigned NOT NULL DEFAULT 1,
					adults smallint(5) unsigned NOT NULL DEFAULT 1,
					children smallint(5) unsigned NOT NULL DEFAULT 0,
					total_minor bigint(20) NOT NULL DEFAULT 0,
					PRIMARY KEY  (id),
					KEY booking (booking_id)
				) ENGINE=InnoDB $c;"
				);
				$ok = $ok && \Zeplanix\Core\Schema::table(
					zxes_table( 'events' ),
					'CREATE TABLE ' . zxes_table( 'events' ) . " (
					provider varchar(30) NOT NULL,
					event_id varchar(191) NOT NULL,
					booking_id bigint(20) unsigned NULL,
					received_gmt datetime NOT NULL,
					PRIMARY KEY  (provider,event_id)
				) ENGINE=InnoDB $c;"
				);
				return $ok;
			},
			2 => 'zxes_install_checkout_columns',
			3 => 'zxes_install_planner_schema',
			4 => 'zxes_install_review_column',
			5 => 'zxes_install_ical_schema',
			6 => '__return_true', // 1.0.4: steps 6–9 moved to Zeplanix Estate Pro 1.4.1 (Stay tables).
			7 => '__return_true',
			8 => '__return_true',
			9 => '__return_true',
		)
	);
}

/**
 * Migration 2 (0.9.6): checkout columns on bookings. Explicit ALTER per missing column (works on MySQL and the SQLite
 * adapter alike; no %i: the SQLite adapter does not accept backticks in SHOW COLUMNS) and verified afterwards, so a half-run step is simply completed on the next admin load.
 */
function zxes_install_checkout_columns() {
	global $wpdb;
	$t    = zxes_table( 'bookings' );
	$cols = array(
		'guest_name'    => 'varchar(190) NULL',
		'guest_email'   => 'varchar(190) NULL',
		'guest_phone'   => 'varchar(40) NULL',
		'terms_gmt'     => 'datetime NULL',
		'checkout_hash' => 'char(64) NULL',
		'visitor_hash'  => 'char(64) NULL',
		'payment_ref'   => 'varchar(191) NULL',
	);
	$have = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) );
	foreach ( $cols as $c => $def ) {
		if ( ! in_array( $c, $have, true ) ) {
			$wpdb->query( 'ALTER TABLE ' . esc_sql( $t ) . ' ADD COLUMN ' . esc_sql( $c ) . ' ' . esc_sql( $def ) );
		}
	}
	$keys = array();
	foreach ( (array) $wpdb->get_results( 'SHOW INDEX FROM ' . esc_sql( $t ), ARRAY_A ) as $k ) {
		$keys[ strtolower( (string) $k['Key_name'] ) ] = true;
	}
	if ( empty( $keys['checkout'] ) ) {
		$wpdb->query( 'ALTER TABLE ' . esc_sql( $t ) . ' ADD UNIQUE KEY checkout (checkout_hash)' );
	}
	if ( empty( $keys['visitor'] ) ) {
		$wpdb->query( 'ALTER TABLE ' . esc_sql( $t ) . ' ADD KEY visitor (visitor_hash,status)' );
	}
	if ( empty( $keys['payment'] ) ) {
		$wpdb->query( 'ALTER TABLE ' . esc_sql( $t ) . ' ADD KEY payment (payment_ref)' );
	}
	$have = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) );
	$keys = array();
	foreach ( (array) $wpdb->get_results( 'SHOW INDEX FROM ' . esc_sql( $t ), ARRAY_A ) as $k ) {
		$keys[ strtolower( (string) $k['Key_name'] ) ] = true;
	}
	return ! array_diff( array_keys( $cols ), $have ) && ! empty( $keys['checkout'] );
}

/**
 * Migration 3 (0.9.7): history table + three timestamps on bookings. Same explicit-ALTER pattern as migration 2
 * (MySQL and the SQLite adapter), verified afterwards so a half-run step completes on the next admin load.
 */
function zxes_install_planner_schema() {
	global $wpdb;
	$log = zxes_table( 'booking_log' );
	$ok  = \Zeplanix\Core\Schema::table(
		$log,
		'CREATE TABLE ' . $log . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		booking_id bigint(20) unsigned NOT NULL,
		event varchar(40) NOT NULL,
		actor bigint(20) unsigned NOT NULL DEFAULT 0,
		detail varchar(190) NOT NULL DEFAULT '',
		created_gmt datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY booking (booking_id,id)
	) ENGINE=InnoDB {$wpdb->get_charset_collate()};"
	);
	$t    = zxes_table( 'bookings' );
	$cols = array(
		'cancelled_gmt' => 'datetime NULL',
		'reminder_gmt'  => 'datetime NULL',
		'erased_gmt'    => 'datetime NULL',
	);
	$have = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) );
	foreach ( $cols as $c => $def ) {
		if ( ! in_array( $c, $have, true ) ) {
			$wpdb->query( 'ALTER TABLE ' . esc_sql( $t ) . ' ADD COLUMN ' . esc_sql( $c ) . ' ' . esc_sql( $def ) );
		}
	}
	$have = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) );
	return $ok && ! array_diff( array_keys( $cols ), $have );
}

/** Migration 4 (0.9.8): review_gmt on bookings. */
function zxes_install_review_column() {
	global $wpdb;
	$t    = zxes_table( 'bookings' );
	$have = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) );
	if ( ! in_array( 'review_gmt', $have, true ) ) {
		$wpdb->query( 'ALTER TABLE ' . esc_sql( $t ) . ' ADD COLUMN review_gmt datetime NULL' );
	}
	return in_array( 'review_gmt', array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) ), true );
}

/** Migration 5 (0.9.9): connected calendars. Verified afterwards like the other steps. */
function zxes_install_ical_schema() {
	global $wpdb;
	$t = zxes_table( 'ical_feeds' );
	\Zeplanix\Core\Schema::table(
		$t,
		'CREATE TABLE ' . $t . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		unit_type_id bigint(20) unsigned NOT NULL,
		name varchar(60) NOT NULL DEFAULT '',
		url text NOT NULL,
		export_nonce char(32) NOT NULL,
		status varchar(10) NOT NULL DEFAULT 'new',
		last_sync_gmt datetime NULL,
		last_ok_gmt datetime NULL,
		last_error varchar(190) NOT NULL DEFAULT '',
		fails smallint(5) unsigned NOT NULL DEFAULT 0,
		next_gmt datetime NOT NULL,
		claim_gmt datetime NULL,
		claim_key char(32) NULL,
		created_gmt datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY unit (unit_type_id),
		KEY due (next_gmt)
	) ENGINE=InnoDB {$wpdb->get_charset_collate()};"
	);
	$have = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW COLUMNS FROM ' . esc_sql( $t ) ) );
	return ! array_diff( array( 'id', 'unit_type_id', 'url', 'export_nonce', 'next_gmt', 'claim_gmt', 'claim_key' ), $have );
}
