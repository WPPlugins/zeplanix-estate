<?php
/**
 * Stay dates: local calendar dates of the accommodation, arrival inclusive, departure exclusive.
 * Pure date arithmetic (no times), so daylight saving changes can never add or drop a night.
 *
 * @package Zeplanix\Core
 */

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- shared Zeplanix library: "zeplanix" is our own vendor prefix, the same core is shared by the Zeplanix plugins and only the newest copy is loaded.
namespace Zeplanix\Core;

defined( 'ABSPATH' ) || exit;

final class StayDates {

	/**
	 * Validate a Y-m-d string strictly.
	 *
	 * @param string $date Date.
	 */
	public static function valid( $date ) {
		if ( ! is_string( $date ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Nights between arrival and departure, or 0 when invalid / not after arrival.
	 *
	 * @param string $arrival   Y-m-d.
	 * @param string $departure Y-m-d.
	 */
	public static function nights( $arrival, $departure ) {
		if ( ! self::valid( $arrival ) || ! self::valid( $departure ) ) {
			return 0;
		}
		$utc = new \DateTimeZone( 'UTC' );
		$a   = new \DateTimeImmutable( $arrival, $utc );
		$d   = new \DateTimeImmutable( $departure, $utc );
		$n   = (int) $a->diff( $d )->format( '%r%a' );
		return $n > 0 ? $n : 0;
	}

	/**
	 * Every night of a stay as Y-m-d (arrival … departure − 1 day).
	 *
	 * @param string $arrival   Y-m-d.
	 * @param string $departure Y-m-d.
	 * @param int    $max       Safety limit.
	 * @return string[]
	 */
	public static function each_night( $arrival, $departure, $max = 366 ) {
		$n = self::nights( $arrival, $departure );
		if ( $n < 1 || $n > $max ) {
			return array();
		}
		$out = array();
		$d   = new \DateTimeImmutable( $arrival, new \DateTimeZone( 'UTC' ) );
		for ( $i = 0; $i < $n; $i++ ) {
			$out[] = $d->modify( '+' . $i . ' day' )->format( 'Y-m-d' );
		}
		return $out;
	}

	/**
	 * Today in the accommodation's time zone.
	 *
	 * @param string $timezone IANA time zone; empty = site time zone.
	 */
	public static function today( $timezone = '' ) {
		try {
			$tz = '' !== $timezone ? new \DateTimeZone( $timezone ) : wp_timezone();
		} catch ( \Exception $e ) {
			$tz = wp_timezone();
		}
		return ( new \DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' );
	}
}
