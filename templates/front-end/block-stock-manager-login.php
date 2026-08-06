<?php
/**
 * Staff login form (AJAX) shown in place of the stock manager block for
 * visitors who are not logged in. Submitted via fetch to admin-ajax.php by
 * the front-end script (zoot-stock-front.js).
 *
 * @package ZootScooterStock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="zoot-block zoot-login">
	<div class="zoot-login__card">
		<h2 class="zoot-login__title"><?php esc_html_e( 'Staff Login', 'zoot-stock-management' ); ?></h2>
		<p class="zoot-login__intro"><?php esc_html_e( 'Log in to view and update Zoot scooter stock.', 'zoot-stock-management' ); ?></p>

		<form class="zoot-login__form" id="zoot-login-form" method="post">
			<label class="zoot-field">
				<span class="zoot-field-label"><?php esc_html_e( 'Username', 'zoot-stock-management' ); ?></span>
				<input type="text" name="username" id="zoot-login-username" class="zoot-login__input" autocomplete="username" required>
			</label>
			<label class="zoot-field">
				<span class="zoot-field-label"><?php esc_html_e( 'Password', 'zoot-stock-management' ); ?></span>
				<input type="password" name="password" id="zoot-login-password" class="zoot-login__input" autocomplete="current-password" required>
			</label>
			<p class="zoot-login__message" id="zoot-login-message" aria-live="polite"></p>
			<button type="submit" class="button button-primary zoot-login__submit" id="zoot-login-submit"><?php esc_html_e( 'Log In', 'zoot-stock-management' ); ?></button>
		</form>
	</div>
</div>