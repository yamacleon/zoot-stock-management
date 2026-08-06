/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { Fragment } from '@wordpress/element';

/**
 * React hook that is used to mark the block wrapper element.
 * It provides all the necessary props like the class name.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-block-editor/#useblockprops
 */
import { useBlockProps } from '@wordpress/block-editor';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * Those files can contain any CSS code that gets applied to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './editor.scss';

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-edit-save/#edit
 *
 * @return {Element} Element to render.
 */
export default function Edit(props) {

	return (
		<div { ...useBlockProps() }>
			<Fragment>
				<div className="block-preview">
					<div className="block-preview__content">
						<div>
							<div class="zoot-stock-wrap">
								<h2>Zoot Scooter Stocks Manager</h2>
								<p class="zoot-stock-status" aria-live="polite">Loading live inventory from the Zoot builder…</p>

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
										<tr class="zoot-loading"><td colspan="9" align='center'>Loading live inventory…</td></tr>
									</tbody>
								</table>
							</div>
						</div>
					</div>
				</div>
			</Fragment>
		</div>
	);
}
