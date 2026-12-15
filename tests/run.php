<?php
/**
 * Dependency-free unit tests for the pricing + free-shipping engine.
 * Run: php tests/run.php
 */

define( 'ABSPATH', __DIR__ );
function __( $s ) { return $s; }

require __DIR__ . '/../includes/class-rate-calculator.php';
require __DIR__ . '/../includes/conditions/interface-condition.php';
require __DIR__ . '/../includes/conditions/class-condition-min-amount.php';
require __DIR__ . '/../includes/conditions/class-condition-min-quantity.php';
require __DIR__ . '/../includes/conditions/class-condition-max-weight.php';
require __DIR__ . '/../includes/class-free-shipping-rules.php';
require __DIR__ . '/../includes/class-surcharges.php';
require __DIR__ . '/../includes/presets/interface-preset.php';
require __DIR__ . '/../includes/presets/class-preset-jnt.php';
require __DIR__ . '/../includes/class-registry.php';

$pass = 0; $fail = 0;
function eq( $name, $expected, $actual ) {
	global $pass, $fail;
	if ( $expected === $actual ) { $pass++; return; }
	$fail++;
	echo "FAIL: $name\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) . "\n";
}

$C = 'WCWS_Rate_Calculator';

// ---- First + additional ---------------------------------------------------
$fa = array( 'first_weight' => 1, 'first_price' => 8, 'additional_step' => 1, 'additional_price' => 2 );
eq( 'fa 0kg', 8.0, $C::calculate( 0, $fa ) );
eq( 'fa 0.5kg', 8.0, $C::calculate( 0.5, $fa ) );
eq( 'fa 1kg exact', 8.0, $C::calculate( 1, $fa ) );
eq( 'fa 1.01kg', 10.0, $C::calculate( 1.01, $fa ) );
eq( 'fa 2kg exact', 10.0, $C::calculate( 2, $fa ) );
eq( 'fa 2.3kg', 12.0, $C::calculate( 2.3, $fa ) );
eq( 'fa float noise', 10.0, $C::calculate( 0.1 + 0.2 + 1.7, $fa ) ); // 2.0000000000000004
eq( 'fa 0.5 step', 11.0, $C::calculate( 1.6, array_merge( $fa, array( 'additional_step' => 0.5, 'additional_price' => 1.5 ) ) ) );
eq( 'fa comma decimals', 10.5, $C::calculate( 1.5, array( 'first_weight' => '1', 'first_price' => '8,50', 'additional_step' => '1', 'additional_price' => '2' ) ) );

// ---- Table -----------------------------------------------------------------
$tb = array(
	'pricing_mode'     => 'table',
	'rate_table'       => array( array( 'max' => 3, 'price' => 12 ), array( 'max' => 1, 'price' => 8 ), array( 'max' => 5, 'price' => 16 ) ),
	'additional_step'  => 1,
	'additional_price' => 3,
);
eq( 'tb 0.2', 8.0, $C::calculate( 0.2, $tb ) );
eq( 'tb 1 exact', 8.0, $C::calculate( 1, $tb ) );
eq( 'tb 1.5', 12.0, $C::calculate( 1.5, $tb ) );
eq( 'tb 5', 16.0, $C::calculate( 5, $tb ) );
eq( 'tb 6.2 overflow', 22.0, $C::calculate( 6.2, $tb ) );
eq( 'tb overflow hide', null, $C::calculate( 6.2, array_merge( $tb, array( 'table_overflow' => 'hide' ) ) ) );
eq( 'tb empty table', null, $C::calculate( 1, array( 'pricing_mode' => 'table', 'rate_table' => array() ) ) );
eq( 'tb junk rows ignored', 8.0, $C::calculate( 1, array( 'pricing_mode' => 'table', 'rate_table' => array( array( 'max' => '', 'price' => 1 ), 'x', array( 'max' => 2, 'price' => 8 ) ) ) ) );

// ---- Extras ----------------------------------------------------------------
eq( 'fixed handling', 9.5, $C::calculate( 1, array_merge( $fa, array( 'handling_fee' => '1.5' ) ) ) );
eq( 'percent handling', 8.4, $C::calculate( 1, array_merge( $fa, array( 'handling_fee' => '5%' ) ) ) );
eq( 'min cost', 10.0, $C::calculate( 1, array_merge( $fa, array( 'min_cost' => '10' ) ) ) );
eq( 'max cost', 20.0, $C::calculate( 30, array_merge( $fa, array( 'max_cost' => '20' ) ) ) );
eq( 'max weight hides', null, $C::calculate( 30.5, array_merge( $fa, array( 'max_weight' => '30' ) ) ) );
eq( 'max weight exact ok', 66.0, $C::calculate( 30, array_merge( $fa, array( 'max_weight' => '30' ) ) ) );
eq( 'negative weight', 8.0, $C::calculate( -3, $fa ) );

// ---- Free shipping rules --------------------------------------------------
$engine = WCWS_Registry::rules_engine();
$rows   = array( array( 'type' => 'min_amount', 'value' => '150' ), array( 'type' => 'min_quantity', 'value' => '5' ) );
$ctx    = function ( $a, $q, $w = 1 ) { return array( 'amount' => $a, 'quantity' => $q, 'weight' => $w ); };

eq( 'any: none met', false, $engine->qualifies( $rows, 'any', $ctx( 100, 2 ) ) );
eq( 'any: amount met', true, $engine->qualifies( $rows, 'any', $ctx( 150, 2 ) ) );
eq( 'any: qty met', true, $engine->qualifies( $rows, 'any', $ctx( 20, 5 ) ) );
eq( 'all: only amount', false, $engine->qualifies( $rows, 'all', $ctx( 200, 2 ) ) );
eq( 'all: both', true, $engine->qualifies( $rows, 'all', $ctx( 200, 6 ) ) );
eq( 'empty rows never free', false, $engine->qualifies( array(), 'all', $ctx( 999, 99 ) ) );
eq( 'unknown type ignored', false, $engine->qualifies( array( array( 'type' => 'nope', 'value' => '1' ) ), 'all', $ctx( 999, 99 ) ) );
eq( 'blank value ignored', array(), $engine->normalize( array( array( 'type' => 'min_amount', 'value' => '  ' ) ) ) );

eq( 'remaining any', array( 'min_amount' => 50.0, 'min_quantity' => 3.0 ), $engine->remaining( $rows, 'any', $ctx( 100, 2 ) ) );
eq( 'remaining all', array( 'min_quantity' => 3.0 ), $engine->remaining( $rows, 'all', $ctx( 200, 2 ) ) );
eq( 'remaining when free', array(), $engine->remaining( $rows, 'any', $ctx( 150, 2 ) ) );
$wrows = array( array( 'type' => 'min_amount', 'value' => '150' ), array( 'type' => 'max_weight', 'value' => '5' ) );
eq( 'all + weight met', true, $engine->qualifies( $wrows, 'all', $ctx( 160, 1, 4 ) ) );
eq( 'all + too heavy', false, $engine->qualifies( $wrows, 'all', $ctx( 160, 1, 6 ) ) );
eq( 'all + too heavy: no hint', array(), $engine->remaining( $wrows, 'all', $ctx( 100, 1, 6 ) ) );
eq( 'all + light: amount hint', array( 'min_amount' => 50.0 ), $engine->remaining( $wrows, 'all', $ctx( 100, 1, 4 ) ) );

// ---- Shipping class / category rules ---------------------------------------
$SC    = 'WCWS_Surcharges';
$items = array(
	array( 'class' => 5, 'cats' => array( 20 ), 'qty' => 2, 'weight' => 3.0 ),  // 2 bulky items, 1.5 kg each.
	array( 'class' => 0, 'cats' => array( 21, 22 ), 'qty' => 1, 'weight' => 0.4 ),
);
eq( 'sc none', array( 'cost' => 0.0, 'hide' => false ), $SC::calculate( array(), $items ) );
eq( 'sc per order', 5.0, $SC::calculate( array( array( 'target' => 'class:5', 'type' => 'order', 'amount' => '5' ) ), $items )['cost'] );
eq( 'sc per item', 10.0, $SC::calculate( array( array( 'target' => 'class:5', 'type' => 'item', 'amount' => '5' ) ), $items )['cost'] );
eq( 'sc per kg', 7.5, $SC::calculate( array( array( 'target' => 'class:5', 'type' => 'kg', 'amount' => '2.5' ) ), $items )['cost'] );
eq( 'sc per kg rounds up', 2.0, $SC::calculate( array( array( 'target' => 'cat:22', 'type' => 'kg', 'amount' => '2' ) ), $items )['cost'] );
eq( 'sc no-class target', 3.0, $SC::calculate( array( array( 'target' => 'class:0', 'type' => 'order', 'amount' => '3' ) ), $items )['cost'] );
eq( 'sc category', 4.0, $SC::calculate( array( array( 'target' => 'cat:21', 'type' => 'item', 'amount' => '4' ) ), $items )['cost'] );
eq( 'sc no match', 0.0, $SC::calculate( array( array( 'target' => 'class:9', 'type' => 'order', 'amount' => '5' ) ), $items )['cost'] );
eq( 'sc rules add up', 13.0, $SC::calculate( array(
	array( 'target' => 'class:5', 'type' => 'item', 'amount' => '5' ),
	array( 'target' => 'cat:21', 'type' => 'order', 'amount' => '3' ),
), $items )['cost'] );
eq( 'sc hide', array( 'cost' => 0.0, 'hide' => true ), $SC::calculate( array(
	array( 'target' => 'class:5', 'type' => 'item', 'amount' => '5' ),
	array( 'target' => 'cat:20', 'type' => 'hide', 'amount' => '' ),
), $items ) );
eq( 'sc hide no match', false, $SC::calculate( array( array( 'target' => 'cat:99', 'type' => 'hide' ) ), $items )['hide'] );
eq( 'sc normalize drops junk', array( array( 'target' => 'cat:3', 'type' => 'hide', 'amount' => 0.0 ) ), $SC::normalize( array(
	array( 'target' => 'evil:1', 'type' => 'order', 'amount' => 5 ),
	array( 'target' => 'class:1', 'type' => 'bogus', 'amount' => 5 ),
	array( 'target' => 'class:1', 'type' => 'order', 'amount' => '' ),
	array( 'target' => 'cat:3', 'type' => 'hide', 'amount' => '9' ),
	'nope',
) ) );

// ---- Presets ---------------------------------------------------------------
$presets = WCWS_Registry::presets();
eq( 'jnt presets registered', array( 'jnt_peninsular', 'jnt_to_east', 'jnt_within_east' ), array_keys( $presets ) );
eq( 'jnt peninsular 2.5kg', 12.0, $C::calculate( 2.5, $presets['jnt_peninsular']->get_settings() ) );
eq( 'jnt east 2.5kg', 35.0, $C::calculate( 2.5, $presets['jnt_to_east']->get_settings() ) );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
