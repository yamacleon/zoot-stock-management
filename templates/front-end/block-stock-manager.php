<?php
/**
 * Stock manager screen template (read-only, live builder inventory).
 *
 * Location pills and the table body are rendered client-side by the admin JS
 * from the Zoot scooter builder inventory endpoint. The wrapper carries the
 * user's allowed builder location IDs so staff only see their own locations.
 *
 * @package ZootScooterStock
 *
 * @var array $allowed_locations Allowed location slugs. Empty array =
 *                                administrator: every location.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="zoot-block">
	<div class="wrap zoot-stock-wrap"
		data-locations="<?php echo esc_attr( implode( ',', $allowed_locations ) ); ?>">
		<h1>Zoot Scooter Stocks Manager <span class="zoot-stock-loc" id="zoot-active-loc">&hellip;</span></h1>
		<p class="zoot-stock-status" aria-live="polite">Loading live inventory from the Zoot builder…</p>

		<div class="zoot-summary-controls">
			<div class="zoot-summary-controls-inner">
				<div class="zoot-stock-locations zoot-buttons" id="zoot-location-pills"></div>
				<div class="zoot-filter-cloud">
					<div class="zoot-filter-cloud__group">
						<span class="zoot-filter-cloud__label">Models</span>
						<div class="zoot-buttons" id="zoot-model-buttons"></div>
					</div>
					<div class="zoot-filter-cloud__group">
						<span class="zoot-filter-cloud__label">Status</span>
						<div class="zoot-buttons" id="zoot-status-buttons"></div>
					</div>
				</div>
				<div class="zoot-stock-cards">
					<div class="zoot-stock-card">
						<span class="zoot-stock-card-num" id="zoot-total-current">&mdash;</span>
						<span class="zoot-stock-card-label">Current stock (total units)</span>
					</div>
					<div class="zoot-stock-card">
						<span class="zoot-stock-card-num" id="zoot-total-incoming">&mdash;</span>
						<span class="zoot-stock-card-label">Incoming stock (total units)</span>
					</div>
					<div class="zoot-stock-card">
						<span class="zoot-stock-card-num" id="zoot-total-reserved">&mdash;</span>
						<span class="zoot-stock-card-label">Reserved by deposits</span>
					</div>
					<div class="zoot-stock-card">
						<span class="zoot-stock-card-num" id="zoot-total-remaining">&mdash;</span>
						<span class="zoot-stock-card-label">Remaining incoming (available)</span>
					</div>
					<div class="zoot-stock-card zoot-stock-card--status">
						<span class="zoot-stock-card-num" id="zoot-count-in_stock">&mdash;</span>
						<span class="zoot-stock-card-label">In Stock options</span>
					</div>
					<div class="zoot-stock-card zoot-stock-card--status">
						<span class="zoot-stock-card-num" id="zoot-count-coming_soon">&mdash;</span>
						<span class="zoot-stock-card-label">Coming Soon options</span>
					</div>
					<div class="zoot-stock-card zoot-stock-card--status">
						<span class="zoot-stock-card-num" id="zoot-count-unavailable">&mdash;</span>
						<span class="zoot-stock-card-label">Unavailable options</span>
					</div>
				</div>
			</div>
		</div>

		<table class="widefat striped zoot-stock-table">
			<thead>
				<tr>
					<th>Scooter Model</th>
					<th>Colour</th>
					<th class="num">Current Stock</th>
					<th class="num">Incoming Stock</th>
					<th>Status</th>
					<th>Expected Arrival</th>
					<th class="num">Reserved (Deposits)</th>
					<th class="num">Remaining Available</th>
					<th class="zoot-col-actions"></th>
				</tr>
			</thead>
			<tbody>
				<tr class="zoot-loading"><td colspan="9">Loading live inventory…</td></tr>
			</tbody>
		</table>
		<div class="zoot-drawer" id="zoot-drawer" aria-hidden="true">
			<div class="zoot-drawer-overlay" data-zoot-close></div>
			<aside class="zoot-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="zoot-drawer-title">
				<div class="zoot-drawer-head">
					<h2 class="zoot-drawer-title" id="zoot-drawer-title">Edit stock row</h2>
					<button type="button" class="zoot-drawer-close" data-zoot-close aria-label="Close">×</button>
				</div>
				<form class="zoot-drawer-form" id="zoot-drawer-form">
					<label class="zoot-field">
						<span class="zoot-field-label">Current stock quantity</span>
						<input type="number" id="zoot-drawer-current" name="current" min="0" step="1" value="0">
					</label>
					<label class="zoot-field">
						<span class="zoot-field-label">Stock status</span>
						<select id="zoot-drawer-status" name="status">
							<option value="in_stock">In Stock</option>
							<option value="coming_soon">Coming Soon / Deposit Available</option>
							<option value="unavailable">Unavailable</option>
						</select>
					</label>
					<label class="zoot-field">
						<span class="zoot-field-label">Expected arrival for incoming stock</span>
						<input type="date" id="zoot-drawer-eta" name="eta" value="">
					</label>
					<div class="zoot-drawer-actions">
						<button type="submit" id="zoot-drawer-submit" class="button button-primary">Save changes</button>
						<button type="button" class="button" data-zoot-close>Cancel</button>
					</div>
				</form>
			</aside>
		</div>
	</div>
</div>
