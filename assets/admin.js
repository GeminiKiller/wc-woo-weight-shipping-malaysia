/* global jQuery, wcwsAdmin */
( function ( $ ) {
	'use strict';

	if ( typeof wcwsAdmin === 'undefined' ) {
		return;
	}

	var P = wcwsAdmin.prefix;

	function field( $scope, key ) {
		return $scope.find( '#' + P + key );
	}

	function esc( s ) {
		return $( '<div>' ).text( s == null ? '' : String( s ) ).html();
	}

	/* ------------------------------------------------------------------ rows */

	function rateRow( row ) {
		row = row || {};
		return '<tr>' +
			'<td><input type="text" class="wcws-f-max" placeholder="1" value="' + esc( row.max ) + '"></td>' +
			'<td><input type="text" class="wcws-f-price" placeholder="0.00" value="' + esc( row.price ) + '"></td>' +
			'<td><button type="button" class="button-link wcws-remove" aria-label="' + esc( wcwsAdmin.i18n.remove ) + '">&times;</button></td>' +
			'</tr>';
	}

	function conditionRow( row ) {
		row = row || {};
		var type = row.type || wcwsAdmin.conditions[ 0 ].id;
		var unit = '';
		var opts = $.map( wcwsAdmin.conditions, function ( c ) {
			if ( c.id === type ) {
				unit = c.unit;
			}
			return '<option value="' + esc( c.id ) + '" data-unit="' + esc( c.unit ) + '"' + ( c.id === type ? ' selected' : '' ) + '>' + esc( c.label ) + '</option>';
		} ).join( '' );

		return '<tr>' +
			'<td><select class="wcws-f-type">' + opts + '</select></td>' +
			'<td><input type="text" class="wcws-f-value" value="' + esc( row.value ) + '"> <span class="wcws-unit">' + esc( unit ) + '</span></td>' +
			'<td><button type="button" class="button-link wcws-remove" aria-label="' + esc( wcwsAdmin.i18n.remove ) + '">&times;</button></td>' +
			'</tr>';
	}

	function surchargeRow( row ) {
		row = row || {};
		var target = row.target || '';
		var type = row.type || 'order';
		var targets = $.map( wcwsAdmin.surchargeTargets, function ( group ) {
			return '<optgroup label="' + esc( group.label ) + '">' + $.map( group.options, function ( o ) {
				return '<option value="' + esc( o.value ) + '"' + ( o.value === target ? ' selected' : '' ) + '>' + esc( o.label ) + '</option>';
			} ).join( '' ) + '</optgroup>';
		} ).join( '' );
		var types = $.map( wcwsAdmin.surchargeTypes, function ( t ) {
			return '<option value="' + esc( t.value ) + '"' + ( t.value === type ? ' selected' : '' ) + '>' + esc( t.label ) + '</option>';
		} ).join( '' );

		return '<tr>' +
			'<td><select class="wcws-f-target">' + targets + '</select></td>' +
			'<td><select class="wcws-f-stype">' + types + '</select></td>' +
			'<td><input type="text" class="wcws-f-amount" placeholder="0.00" value="' + esc( row.amount ) + '"' + ( type === 'hide' ? ' disabled' : '' ) + '></td>' +
			'<td><button type="button" class="button-link wcws-remove" aria-label="' + esc( wcwsAdmin.i18n.remove ) + '">&times;</button></td>' +
			'</tr>';
	}

	function newRow( kind ) {
		if ( kind === 'rate_table' ) {
			return rateRow();
		}
		return kind === 'surcharges' ? surchargeRow() : conditionRow();
	}

	/* ---------------------------------------------------------------- sync */

	function sync( $repeater ) {
		var kind = $repeater.data( 'kind' );
		var rows = [];

		$repeater.find( 'tbody tr' ).each( function () {
			var $tr = $( this );
			if ( kind === 'rate_table' ) {
				var max = $.trim( $tr.find( '.wcws-f-max' ).val() );
				if ( max !== '' ) {
					rows.push( { max: max, price: $.trim( $tr.find( '.wcws-f-price' ).val() ) } );
				}
			} else if ( kind === 'surcharges' ) {
				var type = $tr.find( '.wcws-f-stype' ).val();
				var amount = $.trim( $tr.find( '.wcws-f-amount' ).val() );
				if ( type === 'hide' || amount !== '' ) {
					rows.push( { target: $tr.find( '.wcws-f-target' ).val(), type: type, amount: type === 'hide' ? '' : amount } );
				}
			} else {
				var value = $.trim( $tr.find( '.wcws-f-value' ).val() );
				if ( value !== '' ) {
					rows.push( { type: $tr.find( '.wcws-f-type' ).val(), value: value } );
				}
			}
		} );

		$repeater.find( '.wcws-json' ).val( JSON.stringify( rows ) ).trigger( 'change' );
	}

	function syncAll( $scope ) {
		( $scope || $( document.body ) ).find( '.wcws-repeater' ).each( function () {
			sync( $( this ) );
		} );
	}

	/* -------------------------------------------------------- visibility */

	var MODE_FIELDS = {
		first_additional: [ 'first_weight', 'first_price' ],
		table: [ 'rate_table', 'table_overflow' ]
	};

	/**
	 * Elements making up one settings field. Works with the classic settings
	 * table (<tr>) and with WooCommerce's shipping-zone modal, which renders
	 * fields as <label> + <fieldset> pairs.
	 */
	function fieldParts( $scope, key ) {
		var $el = field( $scope, key );
		if ( ! $el.length ) {
			return $();
		}
		var $tr = $el.closest( '.form-table tr' );
		if ( $tr.length ) {
			return $tr;
		}
		var $box = $el.closest( '.wcws-field' );
		if ( ! $box.length ) {
			$box = $el.closest( 'fieldset' );
		}
		return $scope.find( 'label[for="' + P + key + '"]' ).add( $box.length ? $box : $el );
	}

	function show( $scope, key, visible ) {
		fieldParts( $scope, key ).toggleClass( 'wcws-hidden', ! visible );
	}

	function toggle( $scope ) {
		var $mode = field( $scope, 'pricing_mode' );
		if ( ! $mode.length ) {
			return;
		}
		var mode = $mode.val();

		$.each( MODE_FIELDS, function ( m, keys ) {
			$.each( keys, function ( i, key ) {
				show( $scope, key, m === mode );
			} );
		} );

		var freeOn = field( $scope, 'free_enabled' ).is( ':checked' );
		$scope.find( '[id^="' + P + 'free_"]' ).each( function () {
			var key = this.id.substring( P.length );
			if ( key !== 'free_enabled' && key !== 'free_title' ) {
				show( $scope, key, freeOn );
			}
		} );
	}

	function scopeOf( el ) {
		var $form = $( el ).closest( 'form' );
		return $form.length ? $form : $( document.body );
	}

	/* ------------------------------------------------------------ events */

	$( document.body )
		.on( 'click', '.wcws-repeater .wcws-add', function ( e ) {
			e.preventDefault();
			var $rep = $( this ).closest( '.wcws-repeater' );
			$rep.find( 'tbody' ).append( newRow( $rep.data( 'kind' ) ) );
			$rep.find( 'tbody tr:last input:first' ).trigger( 'focus' );
			sync( $rep );
		} )
		.on( 'click', '.wcws-repeater .wcws-remove', function ( e ) {
			e.preventDefault();
			var $rep = $( this ).closest( '.wcws-repeater' );
			$( this ).closest( 'tr' ).remove();
			sync( $rep );
		} )
		.on( 'input change', '.wcws-repeater tbody input, .wcws-repeater tbody select', function () {
			var $tr = $( this ).closest( 'tr' );
			if ( $( this ).hasClass( 'wcws-f-type' ) ) {
				$tr.find( '.wcws-unit' ).text( $( this ).find( ':selected' ).data( 'unit' ) || '' );
			}
			if ( $( this ).hasClass( 'wcws-f-stype' ) ) {
				var hide = $( this ).val() === 'hide';
				$tr.find( '.wcws-f-amount' ).prop( 'disabled', hide ).val( hide ? '' : $tr.find( '.wcws-f-amount' ).val() );
			}
			sync( $( this ).closest( '.wcws-repeater' ) );
		} )
		.on( 'change', '.wcws-pricing-mode, #' + P + 'free_enabled', function () {
			toggle( scopeOf( this ) );
		} )
		.on( 'click', '.wcws-load-preset', function ( e ) {
			e.preventDefault();
			var $scope = scopeOf( this );
			var id = $scope.find( '.wcws-preset-select' ).val();
			var preset = wcwsAdmin.presets[ id ];

			if ( ! preset ) {
				window.alert( wcwsAdmin.i18n.choosePreset );
				return;
			}
			if ( ! window.confirm( wcwsAdmin.i18n.confirm ) ) {
				return;
			}

			$.each( preset, function ( key, value ) {
				if ( key === 'rate_table' ) {
					var $rep = $scope.find( '.wcws-repeater[data-kind="rate_table"]' );
					var $body = $rep.find( 'tbody' ).empty();
					$.each( value || [], function ( i, row ) {
						$body.append( rateRow( row ) );
					} );
					sync( $rep );
					return;
				}
				var $f = field( $scope, key );
				if ( $f.length ) {
					$f.val( value ).trigger( 'change' );
				}
			} );

			toggle( $scope );

			var $btn = $( this );
			$btn.siblings( '.wcws-preset-msg' ).remove();
			$( '<span class="wcws-preset-msg">' ).text( wcwsAdmin.i18n.loaded ).insertAfter( $btn ).delay( 4000 ).fadeOut();
		} )
		// Shipping zone modal opened → apply visibility.
		.on( 'wc_backbone_modal_loaded', function () {
			$( document.body ).trigger( 'wc-enhanced-select-init' );
			toggle( $( '.wc-backbone-modal-content form' ).first().length ? $( '.wc-backbone-modal-content form' ).first() : $( document.body ) );
		} )
		// Shipping zone modal about to save → make sure JSON is fresh.
		.on( 'wc_backbone_modal_before_update', function () {
			syncAll();
		} );

	// Non-modal settings page.
	$( function () {
		toggle( $( document.body ) );
		$( 'form#mainform' ).on( 'submit', function () {
			syncAll( $( this ) );
		} );
	} );
}( jQuery ) );
