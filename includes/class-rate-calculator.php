<?php
/**
 * Turns a chargeable weight into a shipping price.
 *
 * Pure PHP – no WordPress / WooCommerce dependency so it can be unit tested.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Rate_Calculator {

	const MODE_FIRST_ADDITIONAL = 'first_additional';
	const MODE_TABLE            = 'table';

	/** Small tolerance so 2.0000001 kg is not billed as an extra step. */
	const EPSILON = 0.000001;

	/**
	 * Default configuration.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'pricing_mode'      => self::MODE_FIRST_ADDITIONAL,
			'first_weight'      => 1,
			'first_price'       => 0,
			'additional_step'   => 1,
			'additional_price'  => 0,
			'rate_table'        => array(), // [ [ 'max' => 1, 'price' => 8 ], ... ].
			'table_overflow'    => 'additional', // 'additional' | 'hide'.
			'handling_fee'      => '',  // "2" (fixed) or "5%" (of shipping cost).
			'min_cost'          => '',
			'max_cost'          => '',
			'max_weight'        => '',  // Above this the method is not offered.
		);
	}

	/**
	 * Calculate the cost for a weight (kg).
	 *
	 * @param float $weight Chargeable weight in kg.
	 * @param array $config See defaults().
	 * @return float|null Cost, or null when this method should not be offered.
	 */
	public static function calculate( $weight, array $config ) {
		$c      = array_merge( self::defaults(), $config );
		$weight = max( 0.0, (float) $weight );

		$max_weight = self::num( $c['max_weight'] );
		if ( $max_weight > 0 && $weight > $max_weight + self::EPSILON ) {
			return null;
		}

		if ( self::MODE_TABLE === $c['pricing_mode'] ) {
			$cost = self::table_cost( $weight, $c );
		} else {
			$cost = self::first_additional_cost( $weight, $c );
		}

		if ( null === $cost ) {
			return null;
		}

		$cost += self::handling_fee( $cost, $c['handling_fee'] );

		$min = self::num( $c['min_cost'] );
		$max = self::num( $c['max_cost'] );
		if ( '' !== (string) $c['min_cost'] && $cost < $min ) {
			$cost = $min;
		}
		if ( '' !== (string) $c['max_cost'] && $max > 0 && $cost > $max ) {
			$cost = $max;
		}

		return round( $cost, 2 );
	}

	/**
	 * First X kg = price, every additional step (kg) = price.
	 *
	 * @param float $weight Weight.
	 * @param array $c      Config.
	 * @return float
	 */
	protected static function first_additional_cost( $weight, array $c ) {
		$first_weight = max( 0.0, self::num( $c['first_weight'] ) );
		$cost         = self::num( $c['first_price'] );

		if ( $weight > $first_weight + self::EPSILON ) {
			$cost += self::extra_steps( $weight - $first_weight, $c['additional_step'] ) * self::num( $c['additional_price'] );
		}
		return $cost;
	}

	/**
	 * Weight table: first row whose max >= weight wins.
	 *
	 * @param float $weight Weight.
	 * @param array $c      Config.
	 * @return float|null
	 */
	protected static function table_cost( $weight, array $c ) {
		$rows = self::normalize_table( $c['rate_table'] );
		if ( empty( $rows ) ) {
			return null;
		}

		foreach ( $rows as $row ) {
			if ( $weight <= $row['max'] + self::EPSILON ) {
				return $row['price'];
			}
		}

		// Heavier than the last row.
		if ( 'additional' !== $c['table_overflow'] || self::num( $c['additional_price'] ) <= 0 ) {
			return null;
		}
		$last = end( $rows );
		return $last['price'] + self::extra_steps( $weight - $last['max'], $c['additional_step'] ) * self::num( $c['additional_price'] );
	}

	/**
	 * Sanitize + sort table rows by max weight.
	 *
	 * @param mixed $rows Raw rows.
	 * @return array
	 */
	public static function normalize_table( $rows ) {
		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['max'] ) || '' === (string) $row['max'] ) {
				continue;
			}
			$max = self::num( $row['max'] );
			if ( $max <= 0 ) {
				continue;
			}
			$out[] = array(
				'max'   => $max,
				'price' => self::num( isset( $row['price'] ) ? $row['price'] : 0 ),
			);
		}
		usort(
			$out,
			function ( $a, $b ) {
				return $a['max'] <=> $b['max'];
			}
		);
		return $out;
	}

	/**
	 * Number of (rounded-up) steps in $extra.
	 *
	 * @param float $extra Extra weight.
	 * @param mixed $step  Step size.
	 * @return int
	 */
	protected static function extra_steps( $extra, $step ) {
		$step = self::num( $step );
		if ( $step <= 0 ) {
			$step = 1;
		}
		return (int) ceil( ( $extra / $step ) - self::EPSILON );
	}

	/**
	 * Handling fee: "2.50" fixed or "5%" of cost.
	 *
	 * @param float  $cost Cost so far.
	 * @param string $fee  Fee string.
	 * @return float
	 */
	public static function handling_fee( $cost, $fee ) {
		$fee = trim( (string) $fee );
		if ( '' === $fee ) {
			return 0.0;
		}
		if ( '%' === substr( $fee, -1 ) ) {
			return $cost * self::num( substr( $fee, 0, -1 ) ) / 100;
		}
		return self::num( $fee );
	}

	/**
	 * Parse a number, accepting a comma decimal separator.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	public static function num( $value ) {
		if ( is_string( $value ) ) {
			$value = str_replace( ',', '.', trim( $value ) );
		}
		return is_numeric( $value ) ? (float) $value : 0.0;
	}
}
