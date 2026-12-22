/* Presentation-only helpers for Birth_Chart.php: chart text fitting, dasa timeline,
   summary highlights and collapsible remedy cards. All values are read from the page.
   Elements added here carry the "bc-enh" class so the PDF builder can drop them. */
(function () {
	'use strict';
	if (window.__bcEnhance) return;
	window.__bcEnhance = true;

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text) node.textContent = text;
		return node;
	}

	/* ---- 1. shrink crowded houses until every planet is visible ---- */
	function fitCell(cell) {
		cell.style.removeProperty('font-size');
		if (!cell.clientHeight) return;
		var range = document.createRange();
		range.selectNodeContents(cell);
		var size = parseFloat(getComputedStyle(cell).fontSize);
		var box = range.getBoundingClientRect();
		while (size > 8 && (box.height > cell.clientHeight - 2 || box.width > cell.clientWidth - 2)) {
			size -= 0.5;
			cell.style.setProperty('font-size', size + 'px', 'important');
			box = range.getBoundingClientRect();
		}
	}
	function fitCharts() {
		document.querySelectorAll('.bc-view-panel .birth-chart-square-frame .divTableCell').forEach(fitCell);
	}

	/* ---- 2. dasa periods read from the existing selector ---- */
	function parseDate(value) {
		if (window.DateDisplay) return DateDisplay.parse(value);
		var parts = /(\d{2})-(\d{2})-(\d{4})/.exec(value || '');
		return parts ? new Date(+parts[3], +parts[2] - 1, +parts[1]) : null;
	}
	function dasaPeriods(select) {
		return Array.prototype.map.call(select.options, function (option) {
			var parts = option.textContent.split('—').map(function (part) { return part.trim(); });
			var from = parseDate(parts[1]);
			var to = parseDate(parts[2]);
			if (!from || !to) return null;
			var now = new Date();
			return {
				value: option.value, lord: parts[0], from: from, to: to,
				current: now >= from && now <= new Date(to.getTime() + 86399999),
				progress: Math.max(0, Math.min(1, (now - from) / (to - from)))
			};
		}).filter(Boolean);
	}
	function percent(period) {
		var value = Math.round(period.progress * 100);
		return value < 1 ? '<1%' : value + '%';
	}
	function years(period) { return period.from.getFullYear() + ' – ' + period.to.getFullYear(); }
	function progressBar(period) {
		var bar = el('span', 'bc-enh-progress');
		var fill = el('span');
		fill.style.width = (period.progress * 100).toFixed(1) + '%';
		bar.appendChild(fill);
		return bar;
	}

	function buildTimeline(select) {
		var browser = select.closest('.dasa-browser');
		if (!browser || browser.querySelector('.bc-enh-timeline')) return;
		var periods = dasaPeriods(select);
		if (!periods.length) return;
		var list = el('div', 'bc-enh bc-enh-timeline');
		periods.forEach(function (period) {
			var item = el('button', 'bc-enh-period' + (period.current ? ' is-current' : ''));
			item.type = 'button';
			item.dataset.value = period.value;
			item.appendChild(el('strong', '', period.lord));
			item.appendChild(el('span', 'bc-enh-years', years(period)));
			if (period.current) {
				item.appendChild(el('span', 'bc-enh-percent', percent(period)));
				item.appendChild(progressBar(period));
			}
			item.addEventListener('click', function () {
				select.value = period.value;
				select.dispatchEvent(new Event('change', { bubbles: true }));
			});
			list.appendChild(item);
		});
		browser.insertBefore(list, browser.firstChild);
		function mark() {
			list.querySelectorAll('.bc-enh-period').forEach(function (item) {
				item.setAttribute('aria-pressed', String(item.dataset.value === select.value));
			});
		}
		select.addEventListener('change', mark);
		mark();
	}

	/* ---- 3. summary highlights ---- */
	function enhanceSummary(select) {
		var hero = document.querySelector('.bc-summary-hero');
		if (!hero) return;
		var facts = hero.querySelector('.bc-summary-facts');
		if (facts && !facts.dataset.bcEnhanced) {
			facts.dataset.bcEnhanced = '1';
			var items = facts.querySelectorAll('.bc-summary-fact');
			if (items.length >= 2) {
				var rasi = items[items.length - 1];
				var lagna = items[items.length - 2];
				rasi.classList.add('bc-enh-key');
				lagna.classList.add('bc-enh-key');
				var value = rasi.querySelector('strong');
				var link = document.querySelector('.birth-chart-remedy-link');
				if (value && link) value.textContent = value.textContent.replace(link.textContent.trim(), '').trim();

				var nak = document.getElementById('nak');
				var label = nak && nak.parentElement.querySelector('.divPanchangHeading');
				var name = nak && nak.firstChild && nak.firstChild.textContent.trim();
				if (label && name) {
					var item = el('div', 'bc-summary-fact bc-enh bc-enh-key');
					item.appendChild(el('span', '', label.textContent.trim()));
					item.appendChild(el('strong', '', name));
					facts.appendChild(item);
				}
			}
		}
		var holder = hero.querySelector('.bc-summary-period');
		if (holder && select && !holder.querySelector('.bc-enh-current')) {
			var current = dasaPeriods(select).filter(function (period) { return period.current; })[0];
			if (current) {
				var card = el('div', 'bc-enh bc-enh-current');
				var head = el('div', 'bc-enh-current-head');
				head.appendChild(el('strong', '', current.lord));
				head.appendChild(el('span', '', years(current) + '  ·  ' + percent(current)));
				card.appendChild(head);
				card.appendChild(progressBar(current));
				holder.appendChild(card);
			}
		}
	}

	/* ---- 4. remedy groups open one at a time on demand ---- */
	function enhanceRemedies() {
		var cards = document.querySelectorAll('#birthReportPanel-remedies-list .parigaaram-grid-container');
		Array.prototype.forEach.call(cards, function (card, index) {
			var head = card.querySelector('.parigaaram-grid-item-head');
			if (!head || head.dataset.bcToggle) return;
			head.dataset.bcToggle = '1';
			head.setAttribute('role', 'button');
			head.tabIndex = 0;
			function set(collapsed) {
				card.classList.toggle('bc-collapsed', collapsed);
				head.setAttribute('aria-expanded', String(!collapsed));
			}
			function toggle() { set(!card.classList.contains('bc-collapsed')); }
			head.addEventListener('click', toggle);
			head.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggle(); }
			});
			set(index > 0);
		});
	}

	/* ---- 5. transit planets sit in a band around the chart; add a legend for it ---- */
	function syncTransit() {
		var chart = document.getElementById('chart');
		var frame = chart && chart.closest('.birth-chart-square-frame');
		if (!frame) return;
		var on = !chart.classList.contains('transit-overlay-hidden');
		var legend = frame.parentElement.querySelector('.bc-transit-legend');
		if (on && !legend) {
			var title = document.querySelector('#birthReportPanel-transit-positions .birth-report-panel-title');
			legend = el('div', 'bc-enh bc-transit-legend', title ? title.textContent.trim() : 'Transit');
			frame.parentElement.insertBefore(legend, frame.nextSibling);
		} else if (!on && legend) {
			legend.remove();
		}
		sizeForTransit(chart, frame, on);
		if (on) chart.querySelectorAll('[data-transit-sign]').forEach(fitCell);
	}

	/* Keep the date slider and the whole chart on screen together while transit is shown. */
	var transitWasOn = false;
	function sizeForTransit(chart, frame, on) {
		var control = document.getElementById('transitDateControl');
		var body = document.querySelector('.column-body');
		if (!on || !control || !body || !chart.offsetParent) {
			if (!on) {
				frame.style.maxWidth = '';
				transitWasOn = false;
			}
			return;
		}
		/* the on/off switch goes above the slider so nothing sits between slider and chart */
		var toggle = document.getElementById('birthChartTransitToggle');
		if (toggle && toggle.parentElement === control.parentElement && toggle.nextElementSibling !== control) {
			control.parentElement.insertBefore(toggle, control);
		}
		var view = body.getBoundingClientRect();
		var bottom = Math.min(view.bottom, window.innerHeight);
		Array.prototype.forEach.call(document.querySelectorAll('nav'), function (nav) {
			var rect = nav.getBoundingClientRect();
			if (rect.height && rect.top > window.innerHeight / 2) bottom = Math.min(bottom, rect.top);
		});
		/* padding above the slider + slider + gap down to the chart */
		var above = frame.getBoundingClientRect().top - control.getBoundingClientRect().top;
		var room = bottom - Math.max(view.top, 0) - above - 22;
		frame.style.maxWidth = Math.round(Math.max(260, Math.min(560, room))) + 'px';
		if (!transitWasOn) {
			transitWasOn = true;
			body.scrollTop += control.getBoundingClientRect().top - view.top - 4;
		}
	}

	/* ---- 6. antharam / sookshma / prana expand under the tapped row instead of an overlay ---- */
	var tappedRow = null;
	function closeSubLevels(scope) {
		scope.querySelectorAll(':scope > .bc-sub').forEach(function (sub) {
			if (sub.previousElementSibling) sub.previousElementSibling.setAttribute('aria-expanded', 'false');
			sub.remove();
		});
	}
	function inlineSubLevel(name, hostId) {
		var original = window[name];
		if (typeof original !== 'function') return;
		window[name] = function () {
			var row = tappedRow;
			if (!row || !row.closest('.bc-view-panel #BukthiMatable')) return original.apply(this, arguments);
			var next = row.nextElementSibling;
			var wasOpen = next && next.classList.contains('bc-sub');
			closeSubLevels(row.parentElement);
			if (wasOpen) return;

			var navigation = document.getElementById('jumpDropdown');
			var display = navigation ? navigation.style.display : '';
			var result = original.apply(this, arguments);
			if (navigation) navigation.style.display = display;

			var host = document.getElementById(hostId);
			var table = host && host.querySelector('.dasa-period-table');
			if (!table) return result;
			var sub = el('div', 'bc-enh bc-sub');
			var heading = host.querySelector('h2');
			if (heading) sub.appendChild(el('div', 'bc-sub-title', heading.textContent));
			while (table.firstChild) sub.appendChild(table.firstChild);
			host.innerHTML = '';
			host.style.display = 'none';
			row.after(sub);
			row.setAttribute('aria-expanded', 'true');
			return result;
		};
	}
	function setupSubLevels() {
		document.addEventListener('click', function (event) {
			tappedRow = event.target.closest ? event.target.closest('.divTableRow[onclick]') : null;
		}, true);
		document.addEventListener('change', function (event) {
			if (event.target.id !== 'dasaPeriodSelect') return;
			var table = document.getElementById('BukthiMatable');
			if (table) closeSubLevels(table);
		});
		inlineSubLevel('generateAnthram', 'anthramDiv');
		inlineSubLevel('generateSookshma', 'sookshmaDiv');
		inlineSubLevel('generatePrana', 'pranaDiv');
	}

	/* ---- 7. titled charts: one merged centre cell that lines up with the houses ---- */
	/* ---- tappable values in the summary (Jamakol, Wallpaper) ---- */
	function prepareActions() {
		/* a hidden form inside a row was taking a column of its own */
		document.querySelectorAll('.birth-summary-table .divTableRow > form').forEach(function (form) {
			var table = form.closest('.birth-summary-table');
			table.parentElement.insertBefore(form, table);
		});
		document.querySelectorAll('.birth-summary-table .divTableRow > [onclick]:not([role])').forEach(function (value) {
			value.setAttribute('role', 'button');
			value.tabIndex = 0;
			value.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); value.click(); }
			});
		});
	}

	function mergeCentres() {
		document.querySelectorAll('.bc-view-panel .birth-chart-square-frame .birth-report-chart').forEach(function (chart) {
			if (chart.querySelector('.bc-centre') || chart.querySelector('[class*="divTableCenterCell"] img')) return;
			var centres = chart.querySelectorAll('[class*="divTableCenterCell"]');
			if (!centres.length) return;
			var anchor = centres[0];
			var title = chart.querySelector('.varga-chart-center-title, .birth-chart-center-title');
			if (!title) {
				var text = Array.prototype.map.call(centres, function (cell) { return cell.textContent.trim(); }).filter(Boolean);
				if (!text.length) return;
				title = el('span', 'birth-chart-center-title', text.join(' '));
				centres.forEach(function (cell) { cell.textContent = ''; });
			}
			anchor.classList.add('bc-centre');
			anchor.appendChild(title);
		});
	}

	var timer = 0;
	function run() {
		var select = document.getElementById('dasaPeriodSelect');
		if (select) buildTimeline(select);
		enhanceSummary(select);
		enhanceRemedies();
		syncTransit();
		mergeCentres();
		prepareActions();
		fitCharts();
	}
	function schedule() {
		clearTimeout(timer);
		timer = setTimeout(run, 80);
	}
	function start() {
		setupSubLevels();
		schedule();
		var root = document.querySelector('.column-body');
		if (root) new MutationObserver(schedule).observe(root, { childList: true, subtree: true });
		window.addEventListener('resize', schedule);
		window.addEventListener('load', schedule);
		window.addEventListener('hashchange', schedule);
		document.addEventListener('click', schedule);
		document.addEventListener('toggle', schedule, true);
		if (document.fonts && document.fonts.ready) document.fonts.ready.then(schedule);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
	else start();
})();
