<?php
/**
 * Only free while the parcel is at most X kg (useful combined with "ALL" logic,
 * e.g. free above RM 150 but only up to 5 kg).
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

class WCWS_Condition_Max_Weight implements WCWS_Condition {

	public function get_id() {
		return 'max_weight';
	}

	public function get_label() {
		return __( 'Parcel weight is at most', 'wc-weight-shipping' );
	}

	public function get_unit() {
		return 'kg';
	}

	public function is_met( array $context, $value ) {
		return isset( $context['weight'] ) && (float) $context['weight'] <= WCWS_Rate_Calculator::num( $value ) + 0.000001;
	}
}
