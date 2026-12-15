<?php
/**
 * Evaluates the list of free-shipping conditions configured on a method instance.
 *
 * Pure PHP – conditions are passed in so this is unit testable.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Free_Shipping_Rules {

	const LOGIC_ANY = 'any';
	const LOGIC_ALL = 'all';

	/** @var WCWS_Condition[] keyed by id */
	protected $conditions = array();

	/**
	 * @param WCWS_Condition[] $conditions Available condition handlers.
	 */
	public function __construct( array $conditions ) {
		foreach ( $conditions as $condition ) {
			if ( $condition instanceof WCWS_Condition ) {
				$this->conditions[ $condition->get_id() ] = $condition;
			}
		}
	}

	/**
	 * Drop rows that are empty or reference unknown condition types.
	 *
	 * @param mixed $rows [ [ 'type' => 'min_amount', 'value' => '150' ], ... ].
	 * @return array
	 */
	public function normalize( $rows ) {
		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['type'] ) || ! isset( $this->conditions[ $row['type'] ] ) ) {
				continue;
			}
			if ( ! isset( $row['value'] ) || '' === trim( (string) $row['value'] ) ) {
				continue;
			}
			$out[] = array(
				'type'  => (string) $row['type'],
				'value' => trim( (string) $row['value'] ),
			);
		}
		return $out;
	}

	/**
	 * Do the rows grant free shipping?
	 *
	 * @param array  $rows    Condition rows.
	 * @param string $logic   any|all.
	 * @param array  $context Cart context.
	 * @return bool
	 */
	public function qualifies( $rows, $logic, array $context ) {
		$rows = $this->normalize( $rows );
		if ( empty( $rows ) ) {
			return false;
		}

		foreach ( $rows as $row ) {
			$met = (bool) $this->conditions[ $row['type'] ]->is_met( $context, $row['value'] );

			if ( self::LOGIC_ALL === $logic && ! $met ) {
				return false;
			}
			if ( self::LOGIC_ALL !== $logic && $met ) {
				return true;
			}
		}

		return self::LOGIC_ALL === $logic;
	}

	/**
	 * What is still missing to qualify? Used for "Add RM X more" notices.
	 *
	 * Only conditions offering a remaining() method are reported (amount, quantity).
	 * With "all" logic nothing is reported if an unfixable condition (e.g. weight)
	 * is unmet; callers join "all" results with "and", "any" results with "or".
	 *
	 * @param array  $rows    Condition rows.
	 * @param string $logic   any|all.
	 * @param array  $context Cart context.
	 * @return array e.g. [ 'min_amount' => 23.5, 'min_quantity' => 2 ] – empty when qualified / nothing to report.
	 */
	public function remaining( $rows, $logic, array $context ) {
		$rows = $this->normalize( $rows );
		if ( empty( $rows ) || $this->qualifies( $rows, $logic, $context ) ) {
			return array();
		}

		$missing = array();
		$blocked = false;

		foreach ( $rows as $row ) {
			$condition = $this->conditions[ $row['type'] ];
			if ( $condition->is_met( $context, $row['value'] ) ) {
				continue;
			}
			if ( method_exists( $condition, 'remaining' ) ) {
				$left = (float) $condition->remaining( $context, $row['value'] );
				if ( $left > 0 && ( ! isset( $missing[ $row['type'] ] ) || $left < $missing[ $row['type'] ] ) ) {
					$missing[ $row['type'] ] = $left;
				}
			} else {
				// An unmet condition the customer can't fix by adding to cart (e.g. weight).
				$blocked = true;
			}
		}

		if ( self::LOGIC_ALL === $logic && $blocked ) {
			// Something the customer can't fix by adding items is unmet: no hint.
			return array();
		}

		return $missing;
	}
}
