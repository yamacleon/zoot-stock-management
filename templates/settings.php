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

		<h2>Data source</h2>
		<p>The inventory API connection will be wired in here once the API specification is provided. Until then, keep "Local (built-in)".</p>
		<?php foreach ( Zoot_Stock_Helpers::source_options() as $value => $label ) : ?>
			<label class="zoot-radio">
				<input type="radio" name="zoot_source" value="<?php echo esc_attr( $value ); ?>" <?php checked( $source, $value ); ?>>
				<?php echo esc_html( $label ); ?>
			</label><br>
		<?php endforeach; ?>

		<h2>Scooter models &amp; colours</h2>
		<p>One model per line, colours separated by commas. These are the rows staff see for every location. Current entries are placeholders — replace them with the real Zoot scooter range.</p>
		<textarea name="zoot_models" rows="10" class="large-text code" style="max-width:560px"><?php echo esc_textarea( $models_text ); ?></textarea>

		<p class="zoot-stock-save">
			<button type="submit" class="button button-primary">Save Settings</button>
		</p>
	</form>

	<h2>Staff access</h2>
	<p>Assign staff to these roles (Users &rarr; Add New or Edit user):</p>
	<ul class="ul-disc">
		<?php foreach ( Zoot_Stock_Roles::STAFF_ROLES as $slug => $role ) : ?>
			<li><strong><?php echo esc_html( $role['label'] ); ?></strong> — can view and edit <?php echo esc_html( Zoot_Stock_Helpers::location_label( $role['location'] ) ); ?> stock only.</li>
		<?php endforeach; ?>
		<li><strong>Administrator</strong> — can view and edit all three locations, and the reserved (deposit) counts.</li>
	</ul>

	<form method="post" onsubmit="return confirm('Reset all stock and models to the default demo data? This cannot be undone.');">
		<?php wp_nonce_field( 'zoot_stock_settings' ); ?>
		<input type="hidden" name="zoot_stock_settings" value="1">
		<input type="hidden" name="zoot_action" value="reset">
		<p>
			<button type="submit" class="button">Reset demo data</button>
		</p>
	</form>
</div>
