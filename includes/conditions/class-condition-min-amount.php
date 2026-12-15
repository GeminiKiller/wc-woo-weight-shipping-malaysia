<?php
/**
 * Free when the counted order amount reaches X.
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Condition_Min_Amount implements WCWS_Condition {

	public function get_id() {
		return 'min_amount';
	}

	public function get_label() {
		return __( 'Order amount is at least', 'wc-weight-shipping' );
	}

	public function get_unit() {
		return function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '$';
	}

	public function is_met( array $context, $value ) {
		$min = WCWS_Rate_Calculator::num( $value );
		return isset( $context['amount'] ) && (float) $context['amount'] + 0.000001 >= $min;
	}

	/**
	 * How much more needs to be spent (used by the cart notice).
	 *
	 * @param array $context Context.
	 * @param mixed $value   Threshold.
	 * @return float
	 */
	public function remaining( array $context, $value ) {
		return max( 0.0, WCWS_Rate_Calculator::num( $value ) - (float) $context['amount'] );
	}
}
