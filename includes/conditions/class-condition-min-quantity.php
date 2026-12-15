<?php
/**
 * Free when the counted item quantity reaches X.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Condition_Min_Quantity implements WCWS_Condition {

	public function get_id() {
		return 'min_quantity';
	}

	public function get_label() {
		return __( 'Item quantity is at least', 'wc-weight-shipping' );
	}

	public function get_unit() {
		return function_exists( '__' ) ? __( 'items', 'wc-weight-shipping' ) : 'items';
	}

	public function is_met( array $context, $value ) {
		return isset( $context['quantity'] ) && (float) $context['quantity'] >= WCWS_Rate_Calculator::num( $value );
	}

	/**
	 * How many more items are needed (used by the cart notice).
	 *
	 * @param array $context Context.
	 * @param mixed $value   Threshold.
	 * @return float
	 */
	public function remaining( array $context, $value ) {
		return max( 0.0, ceil( WCWS_Rate_Calculator::num( $value ) ) - (float) $context['quantity'] );
	}
}
