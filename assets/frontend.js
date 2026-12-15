/* global wcwsNotice */
/**
 * Free-shipping notice for the block-based Cart / Checkout.
 *
 * Inserts its own container just before the Cart/Checkout block (the block's
 * markup is left untouched) and refreshes it when the cart changes.
 */
( function () {
	'use strict';

	if ( typeof wcwsNotice === 'undefined' ) {
		return;
	}

	var BLOCKS = '.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout';

	function render( html ) {
		document.querySelectorAll( '.wcws-free-notice-wrap' ).forEach( function ( el ) {
			el.innerHTML = html || '';
		} );
	}

	function mount() {
		document.querySelectorAll( BLOCKS ).forEach( function ( block ) {
			var prev = block.previousElementSibling;
			if ( prev && prev.classList.contains( 'wcws-free-notice-wrap' ) ) {
				return;
			}
			var wrap = document.createElement( 'div' );
			wrap.className = 'wcws-free-notice-wrap';
			block.parentNode.insertBefore( wrap, block );
		} );
		render( wcwsNotice.html );
	}

	var timer = null;
	function refresh() {
		window.fetch( wcwsNotice.url, { credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( data ) { render( data && data.html ); } )
			.catch( function () {} );
	}

	function watch() {
		if ( ! window.wp || ! window.wp.data || ! window.wp.data.subscribe ) {
			return;
		}
		var last = null;
		window.wp.data.subscribe( function () {
			var store = window.wp.data.select( 'wc/store/cart' );
			if ( ! store || ! store.getCartData ) {
				return;
			}
			var cart = store.getCartData();
			// Re-check when totals, items, coupons or the shipping address change.
			var key = JSON.stringify( [ cart.totals, cart.itemsCount, cart.coupons, cart.shippingAddress ] );
			if ( last === null ) {
				last = key;
				return;
			}
			if ( key !== last ) {
				last = key;
				window.clearTimeout( timer );
				timer = window.setTimeout( refresh, 400 );
			}
		} );
	}

	function start() {
		mount();
		watch();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
