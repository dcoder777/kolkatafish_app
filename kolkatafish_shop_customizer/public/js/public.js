(function () {
	'use strict';

	var SC = {
		config: typeof kolkatafishSC !== 'undefined' ? kolkatafishSC : {},
		cache: {},

		init: function () {
			if (!this.config.ajax_url) return;
			this.cacheDom();
			this.bindEvents();
			this.handlePopup();
		},

		cacheDom: function () {
			this.cache = {
				overlay: document.getElementById('kolkatafish-popup-overlay'),
				pincodeInput: document.getElementById('kolkatafish-popup-pincode'),
				verifyBtn: document.getElementById('kolkatafish-popup-verify'),
				message: document.getElementById('kolkatafish-popup-message'),
				loader: document.querySelector('.kolkatafish-popup-loader'),
				closeBtn: document.querySelector('.kolkatafish-popup-close'),
			};
		},

		bindEvents: function () {
			var self = this;

			if (this.cache.verifyBtn) {
				this.cache.verifyBtn.addEventListener('click', function () {
					self.verifyPincode(self.cache.pincodeInput.value, function (response) {
						self.handleVerifyResponse(response, 'popup');
					});
				});

				this.cache.pincodeInput.addEventListener('keydown', function (e) {
					if (e.key === 'Enter') {
						self.cache.verifyBtn.click();
					}
				});
			}

			if (this.cache.closeBtn) {
				this.cache.closeBtn.addEventListener('click', function () {
					self.closePopup();
				});
			}

			if (this.cache.overlay) {
				this.cache.overlay.addEventListener('click', function (e) {
					if (e.target === self.cache.overlay) {
						self.closePopup();
					}
				});
			}

			document.addEventListener('click', function (e) {
				var btn = e.target.closest('.kolkatafish-pincode-verify-btn');
				if (btn) {
					var container = btn.closest('.kolkatafish-pincode-checker');
					var input = container ? container.querySelector('.kolkatafish-pincode-input') : null;
					if (input) {
						self.verifyPincode(input.value, function (response) {
							self.handleVerifyResponse(response, 'checker', container);
						});
					}
				}
			});

			var shippingFields = document.querySelector('.woocommerce-shipping-fields');
			if (shippingFields) {
				shippingFields.addEventListener('change', function (e) {
					if (e.target.name === 'shipping_postcode' || e.target.id === 'shipping_postcode') {
						self.refreshNotices();
					}
				});
			}
		},

		handlePopup: function () {
			if (this.config.enable_popup !== 'yes') return;

			var stored = this.getStorage();
			if (stored && stored.verified === 'yes') {
				var expiry = parseInt(this.config.storage_expiry, 10) || 30;
				var savedTime = parseInt(stored.timestamp, 10) || 0;
				var now = Date.now();
				var maxAge = expiry * 24 * 60 * 60 * 1000;

				if (now - savedTime < maxAge) {
					return;
				}
			}

			if (this.cache.overlay) {
				this.cache.overlay.style.display = 'flex';
				document.body.style.overflow = 'hidden';
				if (this.cache.pincodeInput) {
					setTimeout(function () {
						SC.cache.pincodeInput.focus();
					}, 300);
				}
			}
		},

		closePopup: function () {
			if (this.cache.overlay) {
				this.cache.overlay.style.display = 'none';
				document.body.style.overflow = '';
			}
		},

		verifyPincode: function (pincode, callback) {
			pincode = (pincode || '').replace(/[^0-9]/g, '');

			if (!pincode || pincode.length < 3) {
				if (callback) {
					callback({ success: false, message: 'Please enter a valid pincode.' });
				}
				return;
			}

			if (this.cache.loader) {
				this.cache.loader.style.display = 'inline-block';
			}
			if (this.cache.verifyBtn) {
				this.cache.verifyBtn.disabled = true;
			}

			var self = this;
			var xhr = new XMLHttpRequest();
			xhr.open('POST', this.config.ajax_url, true);
			xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');

			xhr.onload = function () {
				if (self.cache.loader) self.cache.loader.style.display = 'none';
				if (self.cache.verifyBtn) self.cache.verifyBtn.disabled = false;

				try {
					var response = JSON.parse(xhr.responseText);
					if (callback) callback(response);
				} catch (e) {
					if (callback) callback({ success: false, message: 'An error occurred. Please try again.' });
				}
			};

			xhr.onerror = function () {
				if (self.cache.loader) self.cache.loader.style.display = 'none';
				if (self.cache.verifyBtn) self.cache.verifyBtn.disabled = false;
				if (callback) callback({ success: false, message: 'Network error. Please try again.' });
			};

			var params = 'action=kolkatafish_verify_pincode&pincode=' + encodeURIComponent(pincode) + '&nonce=' + encodeURIComponent(this.config.nonce);
			xhr.send(params);
		},

		handleVerifyResponse: function (response, context, container) {
			if (response.success) {
				var pincodeVal = response.data.pincode || (this.cache.pincodeInput ? this.cache.pincodeInput.value : '');
				this.saveToStorage(pincodeVal);

				if (context === 'popup') {
					this.showMessage('success', response.data.message || 'Delivery available!');
					var self = this;
					setTimeout(function () {
						self.closePopup();
					}, 1000);
				} else if (context === 'checker' && container) {
					var resultEl = container.querySelector('.kolkatafish-pincode-result');
					if (resultEl) {
						resultEl.textContent = response.data.message || 'Delivery available!';
						resultEl.className = 'kolkatafish-pincode-result success';
					}
				}

				if (response.data.minimum_order > 0) {
					this.showCartNotice(response.data.minimum_order);
				}

				if (this.config.block_shopping === 'yes') {
					window.location.reload();
				}
			} else {
				if (context === 'popup') {
					this.showMessage('error', response.data.message || 'Delivery unavailable.');
				} else if (context === 'checker' && container) {
					var resultEl = container.querySelector('.kolkatafish-pincode-result');
					if (resultEl) {
						resultEl.textContent = response.data.message || 'Delivery unavailable.';
						resultEl.className = 'kolkatafish-pincode-result error';
					}
				}
			}
		},

		showMessage: function (type, text) {
			if (!this.cache.message) return;
			this.cache.message.textContent = text;
			this.cache.message.className = 'kolkatafish-popup-message ' + type;
			this.cache.message.style.display = 'block';
		},

		saveToStorage: function (pincode) {
			try {
				var data = {
					delivery_pincode: pincode,
					verified: 'yes',
					timestamp: Date.now()
				};
				localStorage.setItem('kolkatafish_delivery', JSON.stringify(data));
			} catch (e) {}
		},

		getStorage: function () {
			try {
				var data = localStorage.getItem('kolkatafish_delivery');
				return data ? JSON.parse(data) : null;
			} catch (e) {
				return null;
			}
		},

		showCartNotice: function (minimumOrder) {
			if (this.config.is_cart !== 'yes') return;
			var existing = document.querySelector('.kolkatafish-minimum-order-notice');
			if (existing) existing.remove();
		},

		refreshNotices: function () {
			if (window.jQuery) {
				jQuery(document.body).trigger('update_checkout');
			}
		},

		fixPaymentGatewayTitle: function () {
			if (this.config.is_checkout !== 'yes' || !this.config.stripe_title) return;
			var title = this.config.stripe_title;

			var replaceInElement = function (el) {
				if (!el) return;
				// If element has text "Payment options", replace it
				if (el.textContent && el.textContent.trim().toLowerCase() === 'payment options') {
					el.textContent = title;
				} else if (el.childNodes) {
					for (var i = 0; i < el.childNodes.length; i++) {
						var node = el.childNodes[i];
						if (node.nodeType === Node.TEXT_NODE && node.nodeValue && node.nodeValue.trim().toLowerCase() === 'payment options') {
							node.nodeValue = ' ' + title + ' ';
						}
					}
				}
			};

			// Check all payment gateway labels
			var labels = document.querySelectorAll('.wc_payment_methods label, .woocommerce-checkout-payment label, .wc-block-checkout label, li.payment_method_stripe label, li.wc_payment_method label');
			labels.forEach(function (label) {
				replaceInElement(label);
			});

			// Also look for any direct text containers matching "Payment options" inside checkout payment box
			var paymentContainers = document.querySelectorAll('.woocommerce-checkout-payment, #payment, .wc-block-checkout__payment-methods');
			paymentContainers.forEach(function (box) {
				var allElements = box.querySelectorAll('span, label, p, strong, div, h3, h4');
				allElements.forEach(function (elem) {
					if (elem.children.length === 0 && elem.textContent && elem.textContent.trim().toLowerCase() === 'payment options') {
						elem.textContent = title;
					}
				});
			});
		}
	};

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			SC.init();
			SC.fixPaymentGatewayTitle();
		});
	} else {
		SC.init();
		SC.fixPaymentGatewayTitle();
	}

	if (window.jQuery) {
		jQuery(document).ready(function ($) {
			SC.fixPaymentGatewayTitle();
			$(document.body).on('updated_checkout updated_shipping_method payment_method_selected', function () {
				SC.fixPaymentGatewayTitle();
				setTimeout(function () {
					SC.fixPaymentGatewayTitle();
				}, 200);
			});
		});
	}

	// Observer for dynamically rendered elements (e.g. Stripe Elements or React checkout blocks)
	if (window.MutationObserver) {
		var observer = new MutationObserver(function () {
			SC.fixPaymentGatewayTitle();
		});
		var target = document.querySelector('#payment') || document.querySelector('form.checkout') || document.body;
		if (target) {
			observer.observe(target, { childList: true, subtree: true });
		}
	}

	window.KolkataFishSC = SC;
})();
