// Zoot Scooter Stock — staff login (AJAX via admin-ajax.php)
// Compiled with Vite to assets/js/zoot-stock-login.min.js.
//
(function () {
	'use strict';

	var CONFIG = window.ZootStockLogin || {};

	function setLoginMessage(message, isError) {
		var node = document.getElementById('zoot-login-message');
		if (node) {
			node.textContent = message || '';
			node.className = 'zoot-login__message' + (isError ? ' is-error' : ' is-ok');
		}
	}

	/**
	 * Submit the staff login form via admin-ajax.php, then reload so the block
	 * re-renders with the stock manager for the logged-in user.
	 */
	function onLoginSubmit(event) {
		event.preventDefault();
		if (!CONFIG.loginUrl) {
			setLoginMessage('Login is not configured.', true);
			return;
		}

		var username = (document.getElementById('zoot-login-username').value || '').trim();
		var password = document.getElementById('zoot-login-password').value || '';
		var submitBtn = document.getElementById('zoot-login-submit');

		if (!username || !password) {
			setLoginMessage('Please enter your username and password.', true);
			return;
		}
		if (submitBtn) {
			submitBtn.disabled = true;
		}

		var body = new URLSearchParams();
		body.append('action', 'zoot_sm_login');
		body.append('nonce', CONFIG.loginNonce || '');
		body.append('username', username);
		body.append('password', password);
		body.append('redirect', window.location.href);

		fetch(CONFIG.loginUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			credentials: 'same-origin',
			body: body.toString()
		})
		.then(function (response) {
			if (!response.ok) {
				throw new Error('HTTP ' + response.status);
			}
			return response.json();
		})
		.then(function (data) {
			if (!data || !data.success) {
				throw new Error((data && data.data && data.data.message) || 'Login failed.');
			}
			var redirect = data.data && data.data.redirect;
			window.location.href = redirect || window.location.href;
		})
		.catch(function (err) {
			setLoginMessage(err.message, true);
		})
		.then(function () {
			if (submitBtn) {
				submitBtn.disabled = false;
			}
		});
	}

	function initLoginForm() {
		var form = document.getElementById('zoot-login-form');
		if (form) {
			form.addEventListener('submit', onLoginSubmit);
		}
	}

	document.addEventListener('DOMContentLoaded', initLoginForm);
})();
