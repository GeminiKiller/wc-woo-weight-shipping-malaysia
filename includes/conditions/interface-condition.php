<?php
/**
 * Free-shipping condition contract.
 *
 * To add your own condition, implement this interface and register it with the
 * `wcws_free_shipping_conditions` filter:
 *
 *     add_filter( 'wcws_free_shipping_conditions', function ( $conditions ) {
 *         $conditions[] = new My_Condition();
 *         return $conditions;
 *     } );
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

interface WCWS_Condition {

	/**
	 * Unique id, stored in settings (e.g. "min_amount").
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Label shown in the admin dropdown.
	 *
	 * @return string
	 */
	public function get_label();

	/**
	 * Hint for the value input (e.g. "RM", "items", "kg").
	 *
	 * @return string
	 */
	public function get_unit();

	/**
	 * Is the condition satisfied?
	 *
	 * @param array $context Keys: amount (float), quantity (int), weight (float kg),
	 *                       package (array|null, raw WC package), plus anything added
	 *                       through the `wcws_condition_context` filter.
	 * @param mixed $value   Value entered by the admin.
	 * @return bool
	 */
	public function is_met( array $context, $value );
}
