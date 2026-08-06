// Zoot Scooter Stock — admin JS (source, vanilla, no jQuery)
// Compiled with Vite to assets/js/zoot-stock-admin.min.js.
//
// Loads the live scooter inventory from the Zoot scooter builder REST
// endpoint on page load and renders it (read-only) into the stock manager
// table. Location pills are built from the endpoint's locations list, filtered
// by the user's allowed location slugs (window.ZootStockAdmin.allowedLocations;
// empty array = administrator, every location). Slugs match the builder's
// location name, so access stays correct if the builder changes its ids.
import '../scss/zoot-stock-admin.scss';

(function () {
	'use strict';

	var CONFIG = window.ZootStockAdmin || {};
	var LABELS = {
		in_stock: 'In Stock',
		coming_soon: 'Coming Soon',
		unavailable: 'Unavailable'
	};
	var DASH = '—';
	var STORAGE_KEY = 'zoot-stock-location';
	var inventory = null; // { locations: [], rows: [] }
	var editing = null; // { row, tr } while the edit drawer is open
	var fullRows = []; // last loaded, unfiltered inventory rows
	var activeModel = ''; // '' = all models
	var activeStatus = ''; // '' = all statuses

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (typeof text !== 'undefined' && text !== null) {
			node.textContent = text;
		}
		return node;
	}

	function formatArrival(row) {
		if (row.expectedArrivalDescription) {
			return row.expectedArrivalDescription;
		}
		if (!row.expectedArrivalDate) {
			return DASH;
		}
		var parts = String(row.expectedArrivalDate).split('-');
		if (parts.length !== 3) {
			return row.expectedArrivalDate;
		}
		var date = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
		if (isNaN(date.getTime())) {
			return row.expectedArrivalDate;
		}
		return date.toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' });
	}

	function buildRow(row, prevModel) {
		var tr = document.createElement('tr');
		if (row.productName && row.productName !== prevModel) {
			tr.className = 'first-in-model';
		}

		console.log('row table ', row);

		tr.appendChild(el('td', 'zoot-col-model', row.productName || DASH));
		var variationData = row.colour+' #'+row.variationId;
		var colourTd = el('td', 'zoot-col-colour', variationData || DASH);
		tr.appendChild(colourTd);

		tr.appendChild(el('td', 'num', String(row.availableQuantity || 0)));
		tr.appendChild(el('td', 'num', DASH));

		var statusTd = el('td', 'zoot-col-status');
		var status = row.stockStatus || 'unavailable';
		statusTd.appendChild(el('span', 'zoot-status-pill is-' + status, LABELS[status] || status));
		//statusTd.appendChild(el('span', 'zoot-pill-hint', 'what customers see'));
		tr.appendChild(statusTd);

		tr.appendChild(el('td', 'zoot-col-eta', formatArrival(row)));
		tr.appendChild(el('td', 'num', DASH));
		tr.appendChild(el('td', 'num', DASH));

		var actionsTd = el('td', 'zoot-col-actions');
		var editBtn = el('button', 'button zoot-row-edit', 'Edit');
		editBtn.type = 'button';
		editBtn.innerHTML =
			'<svg class="zoot-row-edit-icon" xmlns="http://www.w3.org/2000/svg" height="40px" viewBox="0 -960 960 960" width="40px" fill="#575757"><path d="M186.67-186.67H235L680-631l-48.33-48.33-445 444.33v48.33ZM120-120v-142l559.33-558.33q9.34-9 21.5-14 12.17-5 25.5-5 12.67 0 25 5 12.34 5 22 14.33L821-772q10 9.67 14.5 22t4.5 24.67q0 12.66-4.83 25.16-4.84 12.5-14.17 21.84L262-120H120Zm652.67-606-46-46 46 46Zm-117 71-24-24.33L680-631l-24.33-24Z"/></svg>';
		editBtn.addEventListener('click', function () {
			openDrawer(row, tr);
		});
		actionsTd.appendChild(editBtn);
		tr.appendChild(actionsTd);

		return tr;
	}

	function render(rows) {
		var tbody = document.querySelector('.zoot-stock-table tbody');
		if (!tbody) {
			return;
		}
		tbody.textContent = '';

		var totals = { current: 0, in_stock: 0, coming_soon: 0, unavailable: 0 };
		if (!rows || !rows.length) {
			var empty = el('tr', 'zoot-empty');
			var td = el('td', '', 'No scooter inventory found for this location.');
			td.colSpan = 9;
			empty.appendChild(td);
			tbody.appendChild(empty);
			renderSummary(totals);
			return;
		}

		var prev = null;
		rows.forEach(function (row) {
			tbody.appendChild(buildRow(row, prev));
			prev = row.productName;
			totals.current += parseInt(row.availableQuantity, 10) || 0;
			var status = row.stockStatus || 'unavailable';
			if (Object.prototype.hasOwnProperty.call(totals, status)) {
				totals[status]++;
			}
		});
		renderSummary(totals);
	}

	function renderSummary(totals) {
		setText('zoot-total-current', String(totals.current));
		setText('zoot-total-incoming', DASH);
		setText('zoot-total-reserved', DASH);
		setText('zoot-total-remaining', DASH);
		setText('zoot-count-in_stock', String(totals.in_stock));
		setText('zoot-count-coming_soon', String(totals.coming_soon));
		setText('zoot-count-unavailable', String(totals.unavailable));
	}

	function filterRows() {
		return fullRows.filter(function (row) {
			if (activeModel && row.productName !== activeModel) {
				return false;
			}
			if (activeStatus && (row.stockStatus || 'unavailable') !== activeStatus) {
				return false;
			}
			return true;
		});
	}

	function applyFilters() {
		renderFilters();
		render(filterRows());
	}

	function uniqueFilterValues(key) {
		var seen = {};
		fullRows.forEach(function (row) {
			var value = key === 'status' ? (row.stockStatus || 'unavailable') : (row.productName || '');
			if (value) {
				seen[value] = true;
			}
		});
		return Object.keys(seen);
	}

	function renderModelButtons() {
		var container = document.getElementById('zoot-model-buttons');
		if (!container) {
			return;
		}
		container.textContent = '';

		var allBtn = el('button', 'zoot-button' + (activeModel === '' ? ' zoot-button--active' : ''), 'All Models');
		allBtn.type = 'button';
		allBtn.addEventListener('click', function () {
			activeModel = '';
			applyFilters();
		});
		container.appendChild(allBtn);

		uniqueFilterValues('model').forEach(function (model) {
			var btn = el('button', 'zoot-button' + (activeModel === model ? ' zoot-button--active' : ''), model);
			btn.type = 'button';
			btn.addEventListener('click', function () {
				activeModel = activeModel === model ? '' : model;
				applyFilters();
			});
			container.appendChild(btn);
		});
	}

	function renderStatusButtons() {
		var container = document.getElementById('zoot-status-buttons');
		if (!container) {
			return;
		}
		container.textContent = '';

		var allBtn = el('button', 'zoot-button' + (activeStatus === '' ? ' zoot-button--active' : ''), 'All Statuses');
		allBtn.type = 'button';
		allBtn.addEventListener('click', function () {
			activeStatus = '';
			applyFilters();
		});
		container.appendChild(allBtn);

		uniqueFilterValues('status').forEach(function (status) {
			var btn = el('button', 'zoot-button' + (activeStatus === status ? ' zoot-button--active' : ''), LABELS[status] || status);
			btn.type = 'button';
			btn.addEventListener('click', function () {
				activeStatus = activeStatus === status ? '' : status;
				applyFilters();
			});
			container.appendChild(btn);
		});
	}

	function renderFilters() {
		renderModelButtons();
		renderStatusButtons();
	}

	function setText(id, value) {
		var node = document.getElementById(id);
		if (node) {
			node.textContent = value;
		}
	}

	function setStatus(message, isError) {
		var node = document.querySelector('.zoot-stock-status');
		if (!node) {
			return;
		}
		node.textContent = message || '';
		node.className = 'zoot-stock-status' + (isError ? ' is-error' : ' is-ok');
	}

	function drawerEl(id) {
		return document.getElementById(id);
	}

	function setDrawerField(id, value) {
		var node = drawerEl(id);
		if (node) {
			node.value = value;
		}
	}

	/**
	 * Open the right-side edit drawer pre-filled from a table row.
	 *
	 * @param {object} row Builder inventory row.
	 * @param {Element} tr Table row element to update on save.
	 */
	function openDrawer(row, tr) {
		var title = drawerEl('zoot-drawer-title');
		if (title) {
			title.textContent = (row.productName || '') + (row.colour ? ' — ' + row.colour : '');
		}

		setDrawerField('zoot-drawer-current', parseInt(row.availableQuantity, 10) || 0);

		var statusSelect = drawerEl('zoot-drawer-status');
		if (statusSelect) {
			statusSelect.value = row.stockStatus || 'unavailable';
		}

		// setDrawerField('zoot-drawer-eta', row.expectedArrivalDescription || row.expectedArrivalDate || '');
		setDrawerField('zoot-drawer-eta', row.expectedArrivalDate || '');

		editing = { row: row, tr: tr };

		var elDrawer = drawerEl('zoot-drawer');
		if (elDrawer) {
			elDrawer.classList.add('is-open');
			elDrawer.setAttribute('aria-hidden', 'false');
		}

		var firstInput = drawerEl('zoot-drawer-current');
		if (firstInput) {
			firstInput.focus();
		}
	}

	function closeDrawer() {
		editing = null;
		var elDrawer = drawerEl('zoot-drawer');
		if (elDrawer) {
			elDrawer.classList.remove('is-open');
			elDrawer.setAttribute('aria-hidden', 'true');
		}
	}

	/**
	 * Build a single inventory record in the /inventory POST schema.
	 *
	 * @param {object} row     Builder inventory row (source of identity fields).
	 * @param {object} values  { current, status, eta } from the drawer.
	 */
	function buildInventoryRecord(row, values) {
		var now = new Date();
		function pad(n) {
			return (n < 10 ? '0' : '') + n;
		}
		return {
			productId: row.productId,
			productName: row.productName,
			variationId: row.variationId,
			colour: row.colour,
			locationId: row.locationId,
			locationName: row.locationName,
			stockStatus: values.status,
			availableQuantity: values.current,
			expectedArrivalDate: values.eta,
			expectedArrivalDescription: row.expectedArrivalDescription || '',
			lastUpdatedAt: row.lastUpdatedAt ||
				now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()) + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds()),
			lastUpdatedBy: parseInt(CONFIG.userId)
		};
	}

	
	/**
	 * Save the open row to the builder /inventory endpoint, then refresh the
	 * row on screen. The drawer stays open and shows an error if the request
	 * fails so the values can be retried without retyping.
	 */
	function onDrawerSubmit(event) {
		event.preventDefault();
		if (!editing) {
			closeDrawer();
			return;
		}
		if (!CONFIG.restUrl) {
			setStatus('Inventory endpoint is not configured.', true);
			return;
		}

		var current = Math.max(0, parseInt(drawerEl('zoot-drawer-current').value, 10) || 0);
		var status = drawerEl('zoot-drawer-status').value || 'unavailable';
		var eta = (drawerEl('zoot-drawer-eta').value || '').trim();

		var row = editing.row;
		var tr = editing.tr;
		var submitBtn = drawerEl('zoot-drawer-submit');
		if (submitBtn) {
			submitBtn.disabled = true;
		}

		var payload = {
			records: [buildInventoryRecord(row, { current: current, status: status, eta: eta })]
		};
		//restStocksUrl
		// fetch(CONFIG.restUrl, {
		fetch(CONFIG.restStocksUrl, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': CONFIG.nonce || ''
			},
			credentials: 'same-origin',
			body: JSON.stringify(payload)
		})
		.then(function (response) {
			if (!response.ok) {
				throw new Error('HTTP ' + response.status);
			}
			return response.json();
		})
		.then(function () {
			row.availableQuantity = current;
			row.stockStatus = status;
			row.expectedArrivalDate = eta;

			var cells = tr ? tr.querySelectorAll('td') : [];
			if (cells[2]) {
				cells[2].textContent = String(current);
			}
			if (cells[4]) {
				cells[4].textContent = '';
				cells[4].appendChild(el('span', 'zoot-status-pill is-' + status, LABELS[status] || status));
				cells[4].appendChild(el('span', 'zoot-pill-hint', 'what customers see'));
			}
			if (cells[5]) {
				cells[5].textContent = eta || DASH;
			}

			setStatus('Stock saved to the Zoot builder.', false);
			closeDrawer();
		})
		.catch(function (err) {
			setStatus('Could not save stock (' + err.message + '). Please try again.', true);
		})
		.then(function () {
			if (submitBtn) {
				submitBtn.disabled = false;
			}
		});
	}

	function initDrawer() {
		if (!drawerEl('zoot-drawer')) {
			return;
		}
		var form = drawerEl('zoot-drawer-form');
		if (form) {
			form.addEventListener('submit', onDrawerSubmit);
		}
		var closers = document.querySelectorAll('[data-zoot-close]');
		closers.forEach(function (node) {
			node.addEventListener('click', closeDrawer);
		});
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				closeDrawer();
			}
		});
	}

	function allowedLocations() {
		return (CONFIG.allowedLocations || []).map(function (location) {
			return {
				id: parseInt(location.id, 10),
				name: String(location.name || '')
			};
		});
	}

	function renderPills(locations, active) {
		var container = document.getElementById('zoot-location-pills');
		if (!container) {
			return;
		}
		container.textContent = '';
		if (locations.length > 1) {
			locations.forEach(function (location) {
				var btn = el('button', 'zoot-button' + (active && location.id === active.id ? ' zoot-button--active' : ''), location.name);
				btn.type = 'button';
				btn.setAttribute('data-location-id', String(location.id));
				btn.addEventListener('click', function () {
					selectLocation(location);
				});
				container.appendChild(btn);
			});
		}
	}

	function fetchInventory(query) {
		return fetch(CONFIG.restUrl + (query || ''), {
			headers: { 'X-WP-Nonce': CONFIG.nonce || '' },
			credentials: 'same-origin'
		}).then(function (response) {
			if (!response.ok) {
				throw new Error('HTTP ' + response.status);
			}
			return response.json();
		});
	}

	function renderLoading() {
		var tbody = document.querySelector('.zoot-stock-table tbody');
		if (!tbody) {
			return;
		}
		tbody.textContent = '';
		var tr = el('tr', 'zoot-loading');
		var td = el('td', '', 'Loading stocks…');
		td.colSpan = 9;
		tr.appendChild(td);
		tbody.appendChild(tr);
	}

	function selectLocation(location) {
		if (!location || !CONFIG.restUrl) {
			return;
		}
		closeDrawer();
		renderPills(allowedLocations(), location);
		setText('zoot-active-loc', location.name);
		setStatus('Loading stocks for ' + location.name + '…', false);
		renderLoading();

		fetchInventory('?locationId=' + location.id)
			.then(function (payload) {
				if (!payload || !payload.success || !payload.data) {
					throw new Error('Unexpected inventory response.');
				}
				fullRows = payload.data.rows || [];
				activeModel = '';
				activeStatus = '';
				renderFilters();
				render(filterRows());
				setStatus('Current stocks data for ' + location.name + '.', false);
			})
			.catch(function (err) {
				fullRows = [];
				renderFilters();
				setStatus('Could not load inventory for ' + location.name + ' (' + err.message + ').', true);
				render([]);
			});
	}

	function loadInventory() {
		if (!CONFIG.restUrl) {
			setStatus('Inventory endpoint is not configured.', true);
			render([]);
			return;
		}

		var locations = allowedLocations();
		if (!locations.length) {
			setText('zoot-active-loc', DASH);
			setStatus('You do not have access to any stock locations.', true);
			render([]);
			return;
		}

		selectLocation(locations[0]);
	}

	//document.addEventListener('DOMContentLoaded', loadInventory);
	document.addEventListener('DOMContentLoaded', function () {
		initDrawer();
		loadInventory();
	});
})();
