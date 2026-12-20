jQuery( function ( $ ) {
	var now                = new Date(),
		todayStr           = ( typeof kolkatafishSCSlots !== 'undefined' && kolkatafishSCSlots.default_date ) ? kolkatafishSCSlots.default_date : formatDate( now ),
		minDate            = typeof kolkatafishSCSlots !== 'undefined' ? kolkatafishSCSlots.min_date : 0,
		lastFetchedDate    = '',
		lastFetchedPincode = '';

	$( '.del-box' ).insertBefore( '#billing_first_name_field' );

	if ( ! $( '.add_delivery_date' ).val() ) {
		$( '.add_delivery_date' ).val( todayStr );
	}

	$( '.add_delivery_date' ).datepicker( {
		dateFormat: 'dd/mm/yy',
		minDate:    minDate,
		maxDate:    +3,
		onSelect:   function () { $( this ).trigger( 'change' ); }
	} );

	function formatDate( d ) {
		var day   = ( '0' + d.getDate() ).slice( -2 ),
			month = ( '0' + ( d.getMonth() + 1 ) ).slice( -2 ),
			year  = d.getFullYear();
		return day + '/' + month + '/' + year;
	}

	function getPincode() {
		var pin = $( '#billing_postcode' ).val() || $( '#shipping_postcode' ).val();
		if ( ! pin && typeof kolkatafishSC !== 'undefined' && kolkatafishSC.stored_pincode ) {
			pin = kolkatafishSC.stored_pincode;
		}
		if ( ! pin ) {
			try {
				var stored = JSON.parse( localStorage.getItem( 'kolkatafish_delivery' ) || '{}' );
				if ( stored && stored.delivery_pincode ) {
					pin = stored.delivery_pincode;
				}
			} catch ( e ) {}
		}
		return ( pin || '' ).trim();
	}

	function fetchDeliverySlots( forceRefresh ) {
		var selectedDate = $( '.add_delivery_date' ).val(),
			pincode      = getPincode(),
			ajaxUrl      = typeof kolkatafishSCSlots !== 'undefined' ? kolkatafishSCSlots.ajax_url : ( typeof kolkatafishSC !== 'undefined' ? kolkatafishSC.ajax_url : ( typeof woocommerce_params !== 'undefined' ? woocommerce_params.ajax_url : '/wp-admin/admin-ajax.php' ) );

		if ( ! selectedDate ) {
			return;
		}

		if ( ! forceRefresh && selectedDate === lastFetchedDate && pincode === lastFetchedPincode && $( '#add_delivery_time_custom option' ).length > 1 ) {
			return;
		}

		var previousSelected = $( '#add_delivery_time_custom' ).val() || $( '#add_delivery_time_custom' ).attr( 'data-selected' ) || '';

		$.post( ajaxUrl, {
			action:  'kolkatafish_get_delivery_slots',
			date:    selectedDate,
			pincode: pincode,
			nonce:   typeof kolkatafishSCSlots !== 'undefined' ? kolkatafishSCSlots.nonce : ''
		}, function ( response ) {
			if ( response.success && response.data.slots ) {
				lastFetchedDate    = selectedDate;
				lastFetchedPincode = pincode;

				var html = '<option value="">--SELECT--</option>';
				var foundPrevious = false;

				$.each( response.data.slots, function ( i, slot ) {
					var isSelected = ( slot.value && slot.value === previousSelected && ! slot.disabled );
					if ( isSelected ) {
						foundPrevious = true;
					}
					html += '<option value="' + slot.value + '"' + ( slot.disabled ? ' disabled' : '' ) + ( isSelected ? ' selected="selected"' : '' ) + '>' + slot.label + '</option>';
				} );

				$( '#add_delivery_time_custom' ).html( html );

				if ( foundPrevious ) {
					$( '#add_delivery_time_custom' ).val( previousSelected );
				} else if ( previousSelected && $( '#add_delivery_time_custom option[value="' + previousSelected + '"]' ).length ) {
					$( '#add_delivery_time_custom' ).val( previousSelected );
				} else {
					$( '#add_delivery_time_custom' ).attr( 'data-selected', '' );
				}

				var currentVal = $( '#add_delivery_time_custom' ).val();
				if ( currentVal && currentVal !== previousSelected ) {
					$( '#add_delivery_time_custom' ).trigger( 'change' );
				}
			}
		} );
	}

	$( '.add_delivery_date' ).on( 'change', function () {
		fetchDeliverySlots( true );
	} );

	$( document ).on( 'change', '#add_delivery_time_custom', function () {
		var val = $( this ).val();
		$( this ).attr( 'data-selected', val || '' );
		$( 'body' ).trigger( 'update_checkout' );
	} );

	$( document ).on( 'change blur', '#billing_postcode, #shipping_postcode', function () {
		fetchDeliverySlots( false );
	} );

	// Listen to step transitions in multi-step / accordion checkout plugins if present.
	$( document ).on( 'click', '.wpmc-step-item, .wpmc-nav-button, .step-trigger, .accordion-header, [data-step]', function () {
		$( 'body' ).trigger( 'update_checkout' );
	} );

	// Initial load
	fetchDeliverySlots( true );
} );
