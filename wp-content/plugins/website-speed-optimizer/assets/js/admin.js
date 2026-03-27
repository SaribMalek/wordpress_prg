/* global wsoData, jQuery */
( function ( $ ) {
	'use strict';

	var ajaxUrl = wsoData.ajaxUrl;
	var nonce   = wsoData.nonce;

	// ── Tab switching ─────────────────────────────────────────────
	$( '.wso-tab-btn' ).on( 'click', function () {
		var tab = $( this ).data( 'tab' );

		$( '.wso-tab-btn' ).removeClass( 'is-active' );
		$( this ).addClass( 'is-active' );

		$( '.wso-tab-panel' ).removeClass( 'is-active' );
		$( '#wso-tab-' + tab ).addClass( 'is-active' );
	} );

	// ── Quality range readout ─────────────────────────────────────
	$( '#wso-quality-range' ).on( 'input', function () {
		$( '#wso-quality-output' ).text( this.value );
	} );

	// ── Collect all settings from form ───────────────────────────
	function collectSettings() {
		var data = {};

		// Checkboxes
		$( '.wso-wrap input[type="checkbox"][name]' ).each( function () {
			data[ this.name ] = this.checked ? '1' : '0';
		} );

		// Number inputs + range
		$( '.wso-wrap input[type="range"][name], .wso-wrap input[type="number"][name]' ).each( function () {
			data[ this.name ] = $( this ).val();
		} );

		// Selects
		$( '.wso-wrap select[name]' ).each( function () {
			data[ this.name ] = $( this ).val();
		} );

		return data;
	}

	// ── Update score ring ─────────────────────────────────────────
	function updateScore( score ) {
		$( '#wso-score-value' ).text( score );
		$( '.wso-score-ring' ).css( '--score', score );
	}

	// ── Save settings ─────────────────────────────────────────────
	$( '#wso-save-btn' ).on( 'click', function () {
		var $btn = $( this );
		$btn.prop( 'disabled', true );
		$( '#wso-save-msg' ).text( 'Saving…' );

		$.post( ajaxUrl, {
			action:   'wso_save_settings',
			nonce:    nonce,
			settings: collectSettings(),
		} )
		.done( function ( res ) {
			if ( res.success ) {
				$( '#wso-save-msg' ).text( '✓ ' + res.data.message );
				updateScore( res.data.score );
			} else {
				$( '#wso-save-msg' ).text( '✗ Error saving.' );
			}
		} )
		.fail( function () {
			$( '#wso-save-msg' ).text( '✗ Request failed.' );
		} )
		.always( function () {
			$btn.prop( 'disabled', false );
			setTimeout( function () {
				$( '#wso-save-msg' ).text( '' );
			}, 3000 );
		} );
	} );

	// ── Clear cache ───────────────────────────────────────────────
	$( '#wso-clear-cache' ).on( 'click', function () {
		var $btn = $( this );
		$btn.prop( 'disabled', true );

		$.post( ajaxUrl, {
			action: 'wso_clear_cache',
			nonce:  nonce,
		} )
		.done( function ( res ) {
			if ( res.success ) {
				$( '#wso-cache-count' ).text( '0' );
				$( '#wso-cache-size' ).text( res.data.cacheSize );
				$( '#wso-stat-count' ).text( '0' );
				$( '#wso-stat-size' ).text( res.data.cacheSize );
				$( '#wso-clear-msg' ).text( res.data.message );
				setTimeout( function () {
					$( '#wso-clear-msg' ).text( '' );
				}, 3000 );
			}
		} )
		.always( function () {
			$btn.prop( 'disabled', false );
		} );
	} );

	// ── Bulk image optimization ───────────────────────────────────
	var bulkRunning = false;
	var bulkTotal   = parseInt( wsoData.imgTotal, 10 ) || 0;
	var bulkDone    = 0;

	function runBatch( offset ) {
		$.post( ajaxUrl, {
			action: 'wso_bulk_optimize',
			nonce:  nonce,
			offset: offset,
		} )
		.done( function ( res ) {
			if ( ! res.success ) {
				endBulk( 'Error from server.' );
				return;
			}

			bulkDone += res.data.optimized;
			var pct = bulkTotal > 0 ? Math.round( ( res.data.offset / res.data.total ) * 100 ) : 100;
			pct = Math.min( pct, 100 );

			$( '#wso-bulk-bar-fill' ).css( 'width', pct + '%' );
			$( '#wso-bulk-status' ).text(
				'Optimized ' + bulkDone + ' of ' + res.data.total + ' images (' + pct + '%)'
			);

			if ( res.data.done ) {
				endBulk( '✓ Done! ' + bulkDone + ' images optimized.' );
			} else {
				runBatch( res.data.offset );
			}
		} )
		.fail( function () {
			endBulk( 'Request failed. Please try again.' );
		} );
	}

	function endBulk( msg ) {
		bulkRunning = false;
		$( '#wso-bulk-bar-fill' ).css( 'width', '100%' );
		$( '#wso-bulk-status' ).text( msg );
		$( '#wso-bulk-start' ).prop( 'disabled', false ).find( '.dashicons' ).removeClass( 'wso-spin' );
	}

	$( '#wso-bulk-start' ).on( 'click', function () {
		if ( bulkRunning || bulkTotal === 0 ) {
			return;
		}

		bulkRunning = true;
		bulkDone    = 0;

		$( this ).prop( 'disabled', true ).find( '.dashicons' ).addClass( 'wso-spin' );
		$( '#wso-bulk-bar-wrap' ).show();
		$( '#wso-bulk-bar-fill' ).css( 'width', '0%' );
		$( '#wso-bulk-status' ).text( 'Starting…' );

		runBatch( 0 );
	} );

	// Spinner animation
	var spinStyle = document.createElement( 'style' );
	spinStyle.textContent = '.wso-spin{animation:wso-spin .8s linear infinite}@keyframes wso-spin{to{transform:rotate(360deg)}}';
	document.head.appendChild( spinStyle );

} )( jQuery );
