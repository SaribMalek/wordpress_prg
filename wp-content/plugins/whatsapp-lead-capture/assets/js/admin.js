/* global wlcAdmin, jQuery */
( function ( $ ) {
	'use strict';

	var ajax  = wlcAdmin.ajaxUrl;
	var nonce = wlcAdmin.nonce;
	var i18n  = wlcAdmin.i18n;

	// ── Tab navigation ─────────────────────────────────────────────

	$( '.wlc-tab' ).on( 'click', function () {
		var tab = $( this ).data( 'tab' );
		$( '.wlc-tab' ).removeClass( 'active' ).attr( 'aria-selected', 'false' );
		$( this ).addClass( 'active' ).attr( 'aria-selected', 'true' );
		$( '.wlc-tab-pane' ).removeClass( 'active' );
		$( '#wlc-tab-' + tab ).addClass( 'active' );
	} );

	// ── Business hours: toggle time inputs per day ─────────────────

	$( document ).on( 'change', '.wlc-bh-toggle input[type="checkbox"]', function () {
		var $row    = $( this ).closest( '.wlc-hours-row' );
		var enabled = this.checked;
		$row.find( '.wlc-time-input' ).prop( 'disabled', ! enabled );
		$row.toggleClass( 'wlc-hours-row--disabled', ! enabled );
	} );

	// ── Display pages: show/hide page IDs field ────────────────────

	$( document ).on( 'change', 'input[name="display_pages"]', function () {
		var val = $( this ).val();
		$( '#wlc-page-ids-row' ).toggle( 'all' !== val );
	} );

	// ── Header color: "same as button" checkbox ────────────────────

	$( '#s-header-same' ).on( 'change', function () {
		var isSame = this.checked;
		$( '#s-header-color' ).prop( 'disabled', isSame );
		if ( isSame ) {
			$( '[name="chat_header_color"]' ).val( '' );
			$( '#s-header-preview' ).text( '(same as button)' );
		}
	} );

	$( '#s-header-color' ).on( 'input', function () {
		$( '#s-header-preview' ).text( this.value );
		$( '[name="chat_header_color"]' ).val( $( '#s-header-same' ).is( ':checked' ) ? '' : this.value );
	} );

	// ── Button color preview ───────────────────────────────────────

	$( '#s-button-color' ).on( 'input', function () {
		$( '#s-color-preview' ).text( this.value );
	} );

	// ── Radio "is-checked" class ───────────────────────────────────

	$( document ).on( 'change', '.wlc-radio input[type="radio"]', function () {
		$( this ).closest( '.wlc-radio-group' ).find( '.wlc-radio' ).removeClass( 'is-checked' );
		$( this ).closest( '.wlc-radio' ).addClass( 'is-checked' );
	} );

	// ── Collect all settings from the form ─────────────────────────

	function collectSettings() {
		var data = {};

		$( '.wlc-admin-wrap input[type="checkbox"][name]' ).each( function () {
			data[ this.name ] = this.checked ? '1' : '0';
		} );

		$( '.wlc-admin-wrap input[type="text"][name],' +
		   '.wlc-admin-wrap input[type="tel"][name],' +
		   '.wlc-admin-wrap input[type="url"][name],' +
		   '.wlc-admin-wrap input[type="email"][name],' +
		   '.wlc-admin-wrap input[type="number"][name],' +
		   '.wlc-admin-wrap input[type="time"][name],' +
		   '.wlc-admin-wrap input[type="password"][name],' +
		   '.wlc-admin-wrap input[type="color"][name]' ).each( function () {
			data[ this.name ] = $( this ).val();
		} );

		$( '.wlc-admin-wrap input[type="radio"][name]:checked' ).each( function () {
			data[ this.name ] = this.value;
		} );

		$( '.wlc-admin-wrap textarea[name]' ).each( function () {
			data[ this.name ] = $( this ).val();
		} );

		$( '.wlc-admin-wrap select[name]' ).each( function () {
			data[ this.name ] = $( this ).val();
		} );

		// Override header color: if "same as button" is checked, send empty.
		if ( $( '#s-header-same' ).is( ':checked' ) ) {
			data['chat_header_color'] = '';
		}

		return data;
	}

	// ── Save settings ──────────────────────────────────────────────

	$( '#wlc-save-settings' ).on( 'click', function () {
		var $btn = $( this );
		$btn.prop( 'disabled', true ).text( '💾 Saving…' );

		$.post( ajax, { action: 'wlc_save_settings', nonce: nonce, settings: collectSettings() } )
			.done( function ( res ) {
				if ( res.success ) {
					$( '#wlc-settings-saved' ).show().delay( 3000 ).fadeOut();
					$( '#wlc-save-msg' ).text( '✓ ' + res.data.message ).delay( 3000 ).queue( function ( n ) { $( this ).text( '' ); n(); } );
				} else {
					$( '#wlc-save-msg' ).addClass( 'is-error' ).text( i18n.error );
				}
			} )
			.fail( function () { $( '#wlc-save-msg' ).addClass( 'is-error' ).text( i18n.error ); } )
			.always( function () { $btn.prop( 'disabled', false ).text( '💾 Save Settings' ); } );
	} );

	// ── Test API connection ────────────────────────────────────────

	$( '#wlc-test-api' ).on( 'click', function () {
		var $btn    = $( this );
		var $result = $( '#wlc-test-result' );
		var phoneId = $( '#s-api-phone-id' ).val();
		var token   = $( '#s-api-token' ).val();

		if ( ! phoneId || ! token ) {
			$result.addClass( 'is-error' ).text( 'Enter Phone Number ID and Token first.' );
			return;
		}

		$btn.prop( 'disabled', true ).text( '🔄 Testing…' );
		$result.removeClass( 'is-error' ).text( '' );

		$.post( ajax, { action: 'wlc_test_api', nonce: nonce, phone_id: phoneId, token: token } )
			.done( function ( res ) {
				if ( res.success ) {
					$result.removeClass( 'is-error' ).text( '✅ Connected! ' + ( res.data.verified || '' ) + ' (' + ( res.data.phone || '' ) + ')' );
				} else {
					$result.addClass( 'is-error' ).text( '❌ ' + ( res.data.error || 'Connection failed.' ) );
				}
			} )
			.fail( function () { $result.addClass( 'is-error' ).text( i18n.error ); } )
			.always( function () { $btn.prop( 'disabled', false ).text( '🔌 Test Connection' ); } );
	} );

	// ── Inline status change ───────────────────────────────────────

	$( document ).on( 'change', '.wlc-status-select', function () {
		var $sel   = $( this );
		var id     = $sel.data( 'id' );
		var status = $sel.val();

		$.post( ajax, { action: 'wlc_update_status', nonce: nonce, id: id, status: status } )
			.done( function ( res ) {
				if ( res.success ) {
					$( '#wlc-row-' + id ).toggleClass( 'wlc-row--new', 'new' === status );
				}
			} );
	} );

	// ── Delete single lead ─────────────────────────────────────────

	$( document ).on( 'click', '.wlc-delete-lead', function () {
		if ( ! window.confirm( i18n.confirmDelete ) ) { return; }

		var $btn = $( this );
		var id   = $btn.data( 'id' );

		$.post( ajax, { action: 'wlc_delete_lead', nonce: nonce, id: id } )
			.done( function ( res ) {
				if ( res.success ) {
					$( '#wlc-row-' + id ).fadeOut( 300, function () { $( this ).remove(); } );
				}
			} );
	} );

	// ── Bulk select ────────────────────────────────────────────────

	$( '#wlc-check-all' ).on( 'change', function () {
		$( '.wlc-row-check' ).prop( 'checked', this.checked );
		updateBulkBar();
	} );

	$( document ).on( 'change', '.wlc-row-check', updateBulkBar );

	function updateBulkBar() {
		var count = $( '.wlc-row-check:checked' ).length;
		if ( count > 0 ) {
			$( '#wlc-bulk-bar' ).show();
			$( '#wlc-bulk-count' ).text( count + ' lead(s) selected' );
		} else {
			$( '#wlc-bulk-bar' ).hide();
		}
	}

	$( '#wlc-bulk-delete' ).on( 'click', function () {
		if ( ! window.confirm( i18n.confirmBulk ) ) { return; }

		var ids = $( '.wlc-row-check:checked' ).map( function () { return this.value; } ).get();

		$.post( ajax, { action: 'wlc_bulk_delete', nonce: nonce, ids: ids } )
			.done( function ( res ) {
				if ( res.success ) {
					$.each( ids, function ( i, id ) {
						$( '#wlc-row-' + id ).fadeOut( 200, function () { $( this ).remove(); } );
					} );
					$( '#wlc-bulk-bar' ).hide();
					$( '#wlc-check-all' ).prop( 'checked', false );
				}
			} );
	} );

	// ── Lead detail modal ──────────────────────────────────────────

	$( document ).on( 'click', '.wlc-view-lead', function () {
		var id = $( this ).data( 'id' );
		$( '#wlc-modal' ).show();
		$( '#wlc-modal-body' ).html( '<p>Loading…</p>' );

		$.post( ajax, { action: 'wlc_get_lead', nonce: nonce, id: id } )
			.done( function ( res ) {
				if ( ! res.success ) { $( '#wlc-modal-body' ).html( '<p>Error loading lead.</p>' ); return; }
				var l     = res.data.lead;
				var waUrl = 'https://wa.me/' + l.phone.replace( /\D/g, '' );

				var html  = '<div class="wlc-modal-row"><strong>Name</strong><span>'    + esc( l.name    || '—' ) + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>Phone</strong><span><a href="' + waUrl + '" target="_blank">' + esc( l.phone ) + ' 💬</a></span></div>';
				html += '<div class="wlc-modal-row"><strong>Email</strong><span>'   + esc( l.email   || '—' ) + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>Message</strong><span>' + esc( l.message || '—' ) + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>Page</strong><span>'    + esc( l.page_url || '—' ) + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>Device</strong><span>'  + esc( l.device  || '—' ) + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>IP</strong><span>'      + esc( l.ip_address || '—' ) + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>Status</strong><span>'  + esc( l.status )  + '</span></div>';
				html += '<div class="wlc-modal-row"><strong>Date</strong><span>'    + esc( l.created_at ) + '</span></div>';
				html += '<hr style="margin:12px 0;border:none;border-top:1px solid #e2e8f0;">';
				html += '<div class="wlc-modal-row" style="align-items:flex-start;"><strong>Note</strong>';
				html += '<div style="flex:1;"><textarea class="wlc-textarea wlc-modal-note" rows="3" data-id="' + l.id + '" placeholder="Add a note…">' + esc( l.note || '' ) + '</textarea>';
				html += '<button class="wlc-btn wlc-btn--outline wlc-save-note" style="margin-top:6px;" data-id="' + l.id + '">Save Note</button></div></div>';
				html += '<div style="margin-top:16px;"><a href="' + waUrl + '" target="_blank" class="wlc-btn wlc-btn--primary">💬 Open WhatsApp</a></div>';

				$( '#wlc-modal-body' ).html( html );
				$( '#wlc-modal-title' ).text( 'Lead #' + l.id + ( l.name ? ' — ' + l.name : '' ) );
			} );
	} );

	$( document ).on( 'click', '.wlc-save-note', function () {
		var $btn = $( this );
		var id   = $btn.data( 'id' );
		var note = $( '.wlc-modal-note[data-id="' + id + '"]' ).val();

		$.post( ajax, { action: 'wlc_save_note', nonce: nonce, id: id, note: note } )
			.done( function ( res ) {
				if ( res.success ) { $btn.text( '✓ Saved!' ).delay( 1500 ).queue( function ( n ) { $( this ).text( 'Save Note' ); n(); } ); }
			} );
	} );

	function closeModal() { $( '#wlc-modal' ).hide(); }
	$( '#wlc-modal-close, #wlc-modal-overlay' ).on( 'click', closeModal );
	$( document ).on( 'keydown', function ( e ) { if ( 27 === e.which ) { closeModal(); } } );

	function esc( s ) {
		return String( s || '' ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}

} )( jQuery );
