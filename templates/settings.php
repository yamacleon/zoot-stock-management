<?php
/**
 * Settings screen template (admins only).
 *
 * @package ZootScooterStock
 *
 * @var string $source      Active data source id.
 * @var string $models_text Models textarea content (one model per line).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap zoot-stock-wrap">
	<h1>Scooter Stock — Settings</h1>

	<form method="post">
		<?php wp_nonce_field( 'zoot_stock_settings' ); ?>
		<input type="hidden" name="zoot_stock_settings" value="1">

		<h2>Staff landing page</h2>
		<p>Staff users are redirected here instead of wp-admin after login, and the WordPress admin toolbar is hidden for them. Create the page yourself and embed the stock manager on it.</p>
		<p>
			<label for="zoot_staff_redirect">Redirect URL or path</label><br>
			<input type="text" name="zoot_staff_redirect" id="zoot_staff_redirect" class="regular-text code" value="<?php echo esc_attr( Zoot\StockManagement\PluginHelpers::staffRedirectPath() ); ?>">
		</p>

		<p class="zoot-stock-save">
			<button type="submit" class="button button-primary">Save Settings</button>
		</p>
	</form>
</div>
