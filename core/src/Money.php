<?php
/**
 * Money: integer minor units + ISO 4217 currency. No floats anywhere.
 *
 * @package Zeplanix\Core
 */

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- shared Zeplanix library: "zeplanix" is our own vendor prefix, the same core is shared by the Zeplanix plugins and only the newest copy is loaded.
namespace Zeplanix\Core;

defined( 'ABSPATH' ) || exit;

final class Money {

	/** Minor-unit exponent per currency (default 2). */
	const EXPONENTS = array(
		'JPY' => 0,
		'KRW' => 0,
		'ISK' => 0,
		'CLP' => 0,
		'HUF' => 2,
		'KWD' => 3,
		'BHD' => 3,
		'JOD' => 3,
		'OMR' => 3,
		'TND' => 3,
	);

	/** @var int */
	private $minor;

	/** @var string */
	private $currency;

	/**
	 * @param int    $minor    Amount in minor units (cents).
	 * @param string $currency ISO 4217 code.
	 * @throws \InvalidArgumentException On an invalid currency.
	 */
	public function __construct( $minor, $currency ) {
		$currency = strtoupper( (string) $currency );
		if ( ! preg_match( '/^[A-Z]{3}$/', $currency ) ) {
			throw new \InvalidArgumentException( 'Invalid currency code.' );
		}
		$this->minor    = (int) $minor;
		$this->currency = $currency;
	}

	/** Exponent for a currency. */
	public static function exponent( $currency ) {
		$currency = strtoupper( (string) $currency );
		return isset( self::EXPONENTS[ $currency ] ) ? self::EXPONENTS[ $currency ] : 2;
	}

	/**
	 * Parse user input ("1.234,50", "1234.5", "1 234,50") without floats.
	 * Returns null when the input is not an unambiguous amount.
	 *
	 * @param string $input    Raw input.
	 * @param string $currency ISO code.
	 * @return Money|null
	 */
	public static function parse( $input, $currency ) {
		$s = preg_replace( '/[\s\x{00A0}\x{202F}\']/u', '', (string) $input );
		if ( '' === $s || ! preg_match( '/^\d[\d.,]*$/', $s ) ) {
			return null;
		}
		$exp  = self::exponent( $currency );
		$dots = substr_count( $s, '.' );
		$coms = substr_count( $s, ',' );
		$dec  = '';
		if ( $dots && $coms ) {
			$dec = strrpos( $s, '.' ) > strrpos( $s, ',' ) ? '.' : ','; // Both present: the last one is the decimal separator.
		} elseif ( 1 === $dots + $coms ) {
			$one = $dots ? '.' : ',';
			$dec = 3 === strlen( substr( $s, strrpos( $s, $one ) + 1 ) ) ? '' : $one; // "1.234" = thousands, "12,5" = decimals.
		}
		$int  = $s;
		$frac = '';
		if ( '' !== $dec ) {
			$pos  = strrpos( $s, $dec );
			$int  = substr( $s, 0, $pos );
			$frac = substr( $s, $pos + 1 );
			if ( false !== strpos( $int, $dec ) ) {
				return null;
			}
		}
		if ( preg_match( '/[.,]/', $int ) && ! preg_match( '/^\d{1,3}(?:([.,])\d{3})?(?:\1\d{3})*$/', $int ) ) {
			return null; // Thousands groups must be 3 digits with one consistent separator.
		}
		$int = str_replace( array( '.', ',' ), '', $int );
		if ( '' === $int || strlen( $frac ) > $exp || ! preg_match( '/^[0-9]+$/', $int ) || ( '' !== $frac && ! preg_match( '/^[0-9]+$/', $frac ) ) || strlen( $int ) > 13 ) {
			return null;
		}
		$minor = (int) $int * ( 10 ** $exp ) + (int) str_pad( $frac, $exp, '0' );
		return new self( $minor, $currency );
	}

	public function minor() {
		return $this->minor;
	}

	public function currency() {
		return $this->currency;
	}

	/** @throws \InvalidArgumentException On mixed currencies. */
	public function add( Money $other ) {
		$this->same( $other );
		return new self( $this->minor + $other->minor, $this->currency );
	}

	public function multiply( $times ) {
		return new self( $this->minor * (int) $times, $this->currency );
	}

	/**
	 * Percentage with integer basis points (2100 = 21 %), rounded half up.
	 *
	 * @param int $basis_points Basis points.
	 */
	public function percent( $basis_points ) {
		$v = $this->minor * (int) $basis_points;
		$q = intdiv( $v, 10000 );
		$r = $v % 10000;
		if ( abs( $r ) * 2 >= 10000 ) {
			$q += $v < 0 ? -1 : 1;
		}
		return new self( $q, $this->currency );
	}

	/** @throws \InvalidArgumentException On mixed currencies. */
	private function same( Money $other ) {
		if ( $other->currency !== $this->currency ) {
			throw new \InvalidArgumentException( 'Currency mismatch.' );
		}
	}

	/**
	 * Localised display, e.g. "€ 1.234,50" (nl_BE) or "€1,234.50" (en_GB).
	 *
	 * @param string $locale WordPress locale; empty = current.
	 */
	public function format( $locale = '' ) {
		$locale = '' !== $locale ? $locale : ( function_exists( 'determine_locale' ) ? determine_locale() : 'en_US' );
		$exp    = self::exponent( $this->currency );
		if ( class_exists( '\NumberFormatter' ) ) {
			$f = new \NumberFormatter( $locale, \NumberFormatter::CURRENCY );
			$f->setAttribute( \NumberFormatter::MIN_FRACTION_DIGITS, 0 === $this->minor % ( 10 ** $exp ) ? 0 : $exp );
			$out = $f->formatCurrency( $this->minor / ( 10 ** $exp ), $this->currency ); // Display only.
			if ( false !== $out ) {
				return $out;
			}
		}
		$unit  = 10 ** $exp;
		$whole = intdiv( abs( $this->minor ), $unit );
		$cents = abs( $this->minor ) % $unit;
		$num   = number_format_i18n( $whole ) . ( $cents ? self::decimal_point() . str_pad( (string) $cents, $exp, '0', STR_PAD_LEFT ) : '' );
		return ( $this->minor < 0 ? '-' : '' ) . $this->currency . ' ' . $num;
	}

	private static function decimal_point() {
		global $wp_locale;
		return isset( $wp_locale->number_format['decimal_point'] ) ? $wp_locale->number_format['decimal_point'] : '.';
	}
}
