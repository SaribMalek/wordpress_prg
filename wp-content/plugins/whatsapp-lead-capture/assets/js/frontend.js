/* global wlcData, jQuery, gtag, fbq */
( function ( $ ) {
	'use strict';

	var ajax          = wlcData.ajaxUrl;
	var nonce         = wlcData.nonce;
	var waNumber      = wlcData.waNumber;
	var showPopup     = wlcData.showPopup;
	var displayDelay  = parseInt( wlcData.displayDelay,  10 ) || 0;
	var displayScroll = parseInt( wlcData.displayScroll, 10 ) || 0;
	var typingDelay   = parseInt( wlcData.typingDelay,   10 ) || 1;
	var showTyping    = '1' === wlcData.showTyping;
	var gaTracking    = '1' === wlcData.gaTracking;
	var gaEventName   = wlcData.gaEventName  || 'whatsapp_click';
	var fbPixel       = '1' === wlcData.fbPixel;
	var fbEventName   = wlcData.fbEventName  || 'Contact';
	var successMsg    = wlcData.successMessage || '';
	var gdprEnabled   = '1' === wlcData.gdprEnabled;
	var headerColor   = wlcData.headerColor  || '#25D366';
	var chatbotMode   = '1' === wlcData.chatbotMode;
	var messageTemplate = wlcData.messageTemplate || '';

	var $wrap    = $( '#wlc-wrap' );
	var $btn     = $( '#wlc-float-btn' );
	var $popup   = $( '#wlc-popup' );
	var $form    = $( '#wlc-form' );
	var $steps   = $form.find( '.wlc-chat-step' );
	var popupOpen   = false;
	var typingTimer = null;
	var currentStep = 0;

	if ( ! $btn.length ) { return; }

	// ── Display rules: delay + scroll trigger ──────────────────────

	function showWidget() {
		$wrap.addClass( 'wlc-visible' );
	}

	if ( ! displayDelay && ! displayScroll ) {
		showWidget();
	} else if ( displayDelay && ! displayScroll ) {
		setTimeout( showWidget, displayDelay * 1000 );
	} else if ( displayScroll && ! displayDelay ) {
		$( window ).on( 'scroll.wlc', function () {
			var total    = $( document ).height() - $( window ).height();
			var scrolled = total > 0 ? ( $( window ).scrollTop() / total ) * 100 : 0;
			if ( scrolled >= displayScroll ) {
				showWidget();
				$( window ).off( 'scroll.wlc' );
			}
		} );
	} else {
		// Both conditions must be met.
		var delayDone = false, scrollDone = false;
		function tryShow() { if ( delayDone && scrollDone ) { showWidget(); } }
		setTimeout( function () { delayDone = true; tryShow(); }, displayDelay * 1000 );
		$( window ).on( 'scroll.wlc', function () {
			var total    = $( document ).height() - $( window ).height();
			var scrolled = total > 0 ? ( $( window ).scrollTop() / total ) * 100 : 0;
			if ( scrolled >= displayScroll ) { scrollDone = true; tryShow(); $( window ).off( 'scroll.wlc' ); }
		} );
	}

	// ── Analytics tracking ─────────────────────────────────────────

	function fireTrackingEvents() {
		if ( gaTracking && typeof gtag === 'function' ) {
			gtag( 'event', gaEventName, { event_category: 'WhatsApp', event_label: waNumber } );
		}
		if ( fbPixel && typeof fbq === 'function' ) {
			fbq( 'track', fbEventName );
		}
	}

	function trackEvent( eventName ) {
		$.post( ajax, { action: 'wlc_track_event', nonce: nonce, event: eventName } );
	}

	function buildWhatsappUrl( message ) {
		var encodedMessage = message ? '?text=' + encodeURIComponent( message ) : '';

		if ( /Android|iPhone|iPad|iPod|Mobile/i.test( window.navigator.userAgent ) ) {
			return 'https://wa.me/' + waNumber + encodedMessage;
		}

		return 'https://web.whatsapp.com/send?phone=' + waNumber + ( message ? '&text=' + encodeURIComponent( message ) : '' );
	}

	function showChatStep( index ) {
		if ( ! chatbotMode || ! $steps.length ) {
			return;
		}

		currentStep = Math.max( 0, Math.min( index, $steps.length - 1 ) );
		$steps.removeClass( 'is-active' ).hide();
		$steps.eq( currentStep ).addClass( 'is-active' ).show();

		if ( currentStep === $steps.length - 1 ) {
			$form.find( '.wlc-submit' ).show();
		} else {
			$form.find( '.wlc-submit' ).hide();
		}

		$steps.eq( currentStep ).find( 'input, textarea' ).first().trigger( 'focus' );
	}

	function validateCurrentStep() {
		var $current = $steps.eq( currentStep );
		var field = $current.data( 'step-field' );
		var $phoneError = $( '#wlc-phone-error' );
		var $emailError = $( '#wlc-email-error' );
		var $input;

		$phoneError.text( '' );
		$emailError.text( '' );

		if ( field === 'phone' ) {
			$input = $current.find( '[name="phone"]' );
			if ( ! $.trim( $input.val() ) ) {
				$phoneError.text( 'Phone number is required.' );
				$input.trigger( 'focus' );
				return false;
			}
		}

		if ( field === 'email' ) {
			$input = $current.find( '[name="email"]' );
			if ( $.trim( $input.val() ) && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( $.trim( $input.val() ) ) ) {
				$emailError.text( 'Please enter a valid email address.' );
				$input.trigger( 'focus' );
				return false;
			}
		}

		return true;
	}

	// ── Button click ───────────────────────────────────────────────

	$btn.on( 'click', function ( e ) {
		e.preventDefault();
		fireTrackingEvents();

		if ( ! showPopup ) {
			trackEvent( 'button_clicks' );
			window.open( buildWhatsappUrl( $btn.data( 'wa-message' ) || '' ), '_blank' );
			return;
		}

		trackEvent( 'button_clicks' );
		togglePopup();
	} );

	// ── Typing indicator ───────────────────────────────────────────

	function startTyping() {
		var $typing = $( '#wlc-typing' );
		var $bubble = $( '#wlc-bubble' );

		if ( ! showTyping || ! $typing.length ) {
			$bubble.show();
			return;
		}

		$bubble.hide();
		$typing.show();

		typingTimer = setTimeout( function () {
			$typing.hide();
			$bubble.fadeIn( 300 );
		}, typingDelay * 1000 );
	}

	function stopTyping() {
		if ( typingTimer ) { clearTimeout( typingTimer ); typingTimer = null; }
		$( '#wlc-typing' ).hide();
		$( '#wlc-bubble' ).hide();
	}

	// ── Toggle popup ───────────────────────────────────────────────

	function togglePopup() {
		popupOpen = ! popupOpen;

		if ( popupOpen ) {
			$popup.show();
			$popup.attr( 'aria-hidden', 'false' );
			startTyping();
			trackEvent( 'popup_opens' );
			if ( chatbotMode ) {
				showChatStep( 0 );
			}
			// Focus first visible input after typing indicator clears.
			setTimeout( function () {
				$popup.find( 'input:visible, textarea:visible' ).first().trigger( 'focus' );
			}, showTyping ? ( typingDelay * 1000 + 350 ) : 0 );
			$btn.find( '.wlc-badge' ).fadeOut( 200 );
		} else {
			$popup.hide();
			$popup.attr( 'aria-hidden', 'true' );
			stopTyping();
			$btn.find( '.wlc-badge' ).fadeIn( 200 );
		}
	}

	// ── Close popup ────────────────────────────────────────────────

	$( '#wlc-popup-close' ).on( 'click', function ( e ) {
		e.stopPropagation();
		if ( popupOpen ) { popupOpen = true; togglePopup(); }
	} );

	$( document ).on( 'click', function ( e ) {
		if ( popupOpen && ! $( e.target ).closest( '#wlc-wrap' ).length ) {
			popupOpen = true;
			togglePopup();
		}
	} );

	$( document ).on( 'keydown', function ( e ) {
		if ( 27 === e.which && popupOpen ) { popupOpen = true; togglePopup(); }
	} );

	// ── Form submit ────────────────────────────────────────────────

	if ( $form.length ) {
		if ( chatbotMode && $steps.length ) {
			showChatStep( 0 );
		}

		$( document ).on( 'click', '.wlc-step-next', function () {
			if ( ! validateCurrentStep() ) {
				return;
			}

			showChatStep( currentStep + 1 );
		} );

		$( document ).on( 'click', '.wlc-step-back', function () {
			showChatStep( currentStep - 1 );
		} );

		$form.on( 'submit', function ( e ) {
			e.preventDefault();

			var $phone      = $form.find( '[name="phone"]' );
			var $phoneError = $( '#wlc-phone-error' );
			var $gdprError  = $( '#wlc-gdpr-error' );
			var $gdpr       = $form.find( '[name="gdpr"]' );
			var $submit     = $form.find( '.wlc-submit' );

			// Validate phone.
			$phoneError.text( '' );
			if ( ! $.trim( $phone.val() ) ) {
				$phoneError.text( 'Phone number is required.' );
				$phone.trigger( 'focus' );
				return;
			}

			// Validate GDPR.
			if ( gdprEnabled && $gdpr.length && ! $gdpr.is( ':checked' ) ) {
				if ( $gdprError.length ) { $gdprError.text( 'Please accept the privacy policy to continue.' ); }
				return;
			}
			if ( $gdprError.length ) { $gdprError.text( '' ); }

			$submit.addClass( 'is-loading' ).prop( 'disabled', true ).text( '⏳ Connecting…' );

			var formData = {
				action:   'wlc_capture_lead',
				nonce:    nonce,
				phone:    $phone.val(),
				name:     $form.find( '[name="name"]' ).val()    || '',
				email:    $form.find( '[name="email"]' ).val()   || '',
				message:  $form.find( '[name="message"]' ).val() || '',
				page_url: $( '#wlc-page-url' ).val()            || window.location.href,
			};

			$.post( ajax, formData )
				.done( function ( res ) {
					var msg   = $form.find( '[name="message"]' ).val() || '';
					var waUrl = ( res && res.success && res.data && res.data.redirect_url ) ? res.data.redirect_url : buildWhatsappUrl( msg );
					trackEvent( 'whatsapp_redirects' );
					window.open( waUrl, '_blank' );

					if ( res.success && successMsg ) {
						$submit.removeClass( 'is-loading' ).prop( 'disabled', false ).text( successMsg );
					}

					if ( ! res.success ) {
						$phoneError.text( res.data && res.data.message ? res.data.message : 'Something went wrong.' );
					}

					setTimeout( function () {
						$form[0].reset();
						if ( chatbotMode && $steps.length ) {
							showChatStep( 0 );
						}
						popupOpen = true;
						togglePopup();
						restoreSubmitBtn( $submit );
					}, 1500 );
				} )
				.fail( function () {
					// Don't block the user — open WhatsApp even if AJAX fails.
					var msg   = $form.find( '[name="message"]' ).val() || '';
					var waUrl = 'https://wa.me/' + waNumber + ( msg ? '?text=' + encodeURIComponent( msg ) : '' );
					window.open( waUrl, '_blank' );
					restoreSubmitBtn( $submit );
				} );
		} );

		// Store original submit button HTML.
		var $submitBtn = $form.find( '.wlc-submit' );
		$submitBtn.data( 'orig', $submitBtn.html() );

		function restoreSubmitBtn( $el ) {
			var orig = $el.data( 'orig' );
			$el.removeClass( 'is-loading' ).prop( 'disabled', false );
			if ( orig ) { $el.html( orig ); }
		}

	}

} )( jQuery );
