<?php
/**
 * Courier preset contract.
 *
 * A preset is a ready-made rate card that the admin can load into a shipping
 * method instance with one click, then edit. Add couriers with the
 * `wcws_presets` filter:
 *
 *     add_filter( 'wcws_presets', function ( $presets ) {
 *         $presets[] = new My_Poslaju_Preset();
 *         return $presets;
 *     } );
 *
 * @package WCWS
 */

defined( 'ABSPATH' ) || exit;

interface WCWS_Preset {

	/**
	 * Unique id, e.g. "jnt_peninsular".
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Label for the dropdown, e.g. "J&T Express – Within Peninsular Malaysia".
	 *
	 * @return string
	 */
	public function get_label();

	/**
	 * Settings this preset fills in. Any key of WCWS_Rate_Calculator::defaults()
	 * plus "title".
	 *
	 * @return array
	 */
	public function get_settings();
}
