<?php
/**
 * Shipping class / category rules: extra charges (bulky, fragile, …) or hiding
 * the method for certain products.
 *
 * Pure PHP – no WordPress dependency so it can be unit tested.
 *
 * A rule row:
 *   target  "class:12" (shipping class id), "cat:34" (product category id) or "class:0" (products without a shipping class)
 *   type    order | item | kg | hide
 *   amount  number (ignored for "hide")
 *
 * An item summary (built by WCWS_Package_Analyzer):
 *   [ 'class' => 12, 'cats' => [ 34, 35 ], 'qty' => 2, 'weight' => 3.0 ]  (weight = total for the line, kg)
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Surcharges {

	const TYPE_ORDER = 'order'; // Once per order when any matching item is in the cart.
	const TYPE_ITEM  = 'item';  // Per matching item (quantity).
	const TYPE_KG    = 'kg';    // Per started kg of matching items.
	const TYPE_HIDE  = 'hide';  // Do not offer the method when a matching item is in the cart.

	/**
	 * @return string[]
	 */
	public static function types() {
		return array( self::TYPE_ORDER, self::TYPE_ITEM, self::TYPE_KG, self::TYPE_HIDE );
	}

	/**
	 * Sanitize rule rows.
	 *
	 * @param mixed $rows Raw rows.
	 * @return array
	 */
	public static function normalize( $rows ) {
		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['target'] ) || ! preg_match( '/^(class|cat):\d+$/', (string) $row['target'] ) ) {
				continue;
			}
			$type = isset( $row['type'] ) ? (string) $row['type'] : self::TYPE_ORDER;
			if ( ! in_array( $type, self::types(), true ) ) {
				continue;
			}
			$amount = isset( $row['amount'] ) ? WCWS_Rate_Calculator::num( $row['amount'] ) : 0.0;
			if ( self::TYPE_HIDE !== $type && $amount <= 0 ) {
				continue;
			}
			$out[] = array(
				'target' => (string) $row['target'],
				'type'   => $type,
				'amount' => self::TYPE_HIDE === $type ? 0.0 : $amount,
			);
		}
		return $out;
	}

	/**
	 * Does an item match a target?
	 *
	 * @param array  $item   Item summary.
	 * @param string $target Target.
	 * @return bool
	 */
	public static function matches( array $item, $target ) {
		list( $kind, $id ) = explode( ':', $target );
		$id = (int) $id;
		if ( 'class' === $kind ) {
			return (int) ( isset( $item['class'] ) ? $item['class'] : 0 ) === $id;
		}
		return in_array( $id, array_map( 'intval', isset( $item['cats'] ) ? (array) $item['cats'] : array() ), true );
	}

	/**
	 * Apply rules to the cart items.
	 *
	 * @param array $rows  Rule rows.
	 * @param array $items Item summaries.
	 * @return array { cost: float, hide: bool }
	 */
	public static function calculate( $rows, array $items ) {
		$cost = 0.0;

		foreach ( self::normalize( $rows ) as $row ) {
			$qty    = 0.0;
			$weight = 0.0;
			foreach ( $items as $item ) {
				if ( self::matches( $item, $row['target'] ) ) {
					$qty    += isset( $item['qty'] ) ? (float) $item['qty'] : 0;
					$weight += isset( $item['weight'] ) ? (float) $item['weight'] : 0;
				}
			}
			if ( $qty <= 0 ) {
				continue;
			}

			switch ( $row['type'] ) {
				case self::TYPE_HIDE:
					return array(
						'cost' => 0.0,
						'hide' => true,
					);
				case self::TYPE_ITEM:
					$cost += $row['amount'] * $qty;
					break;
				case self::TYPE_KG:
					$cost += $row['amount'] * (int) ceil( $weight - WCWS_Rate_Calculator::EPSILON );
					break;
				default:
					$cost += $row['amount'];
			}
		}

		return array(
			'cost' => round( $cost, 2 ),
			'hide' => false,
		);
	}
}
