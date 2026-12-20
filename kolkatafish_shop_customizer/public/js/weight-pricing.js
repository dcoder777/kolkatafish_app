(function () {
	'use strict';

	var pollTimer = null;
	var lastQty = 0;

	function init() {
		var totalEl = document.querySelector('.kolkatafish-live-price-total');
		if (!totalEl) return;

		var rate500g = parseFloat(totalEl.getAttribute('data-rate-500g')) || 0;
		var rate1kg  = parseFloat(totalEl.getAttribute('data-rate-1kg')) || 0;
		var symbol   = totalEl.getAttribute('data-symbol') || '\u20B9';
		var price500g = totalEl.getAttribute('data-price-500g') || '';
		var price1kg  = totalEl.getAttribute('data-price-1kg') || '';

		if (rate500g <= 0 && rate1kg <= 0) return;

		function getQty() {
			var input = document.querySelector(
				'.quantity .qty, .cart .qty, input[name="quantity"], .input-text.qty, form.cart input[type="number"]'
			);
			return input ? parseInt(input.value, 10) || 1 : 1;
		}

		function formatPrice(amount) {
			var parts = amount.toFixed(2).split('.');
			var intPart = parts[0];
			var lastThree = intPart.substring(intPart.length - 3);
			var otherNumbers = intPart.substring(0, intPart.length - 3);
			if (otherNumbers !== '') {
				lastThree = ',' + lastThree;
			}
			var formattedInt = otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ',') + lastThree;
			return symbol + formattedInt + '.' + parts[1];
		}

		function update() {
			var qty = getQty();
			lastQty = qty;

			if (qty === 1 && rate500g > 0) {
				totalEl.innerHTML = price500g + ' <small style="font-size:14px;font-weight:400;color:#888;">/500g</small>';
			} else if (qty >= 2 && rate1kg > 0) {
				var total = qty * rate1kg;
				totalEl.innerHTML = formatPrice(total) + ' <small style="font-size:14px;font-weight:400;color:#888;">(' + qty + ' \u00d7 ' + price1kg + '/kg)</small>';
			}
		}

		function getInputAndListen() {
			var input = document.querySelector(
				'.quantity .qty, .cart .qty, input[name="quantity"], .input-text.qty, form.cart input[type="number"]'
			);
			if (input) {
				input.addEventListener('change', update);
				input.addEventListener('input', update);
			}
		}

		update();
		getInputAndListen();

		lastQty = getQty();
		pollTimer = setInterval(function () {
			var currentQty = getQty();
			if (currentQty !== lastQty) {
				update();
				getInputAndListen();
			}
		}, 200);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
