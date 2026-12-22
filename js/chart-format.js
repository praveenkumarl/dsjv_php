/* One chart format for every module page: adds classes to existing rasi-style tables,
   merges the centre into a single cell and shrinks crowded houses. Data is unchanged. */
(function () {
	'use strict';
	if (window.__appChart) return;
	window.__appChart = true;

	function fit(cell) {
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

	/* The centre keeps its own cells (page scripts may update them); they are stacked in one box. */
	function mergeCentre(body) {
		var cells = Array.prototype.slice.call(body.querySelectorAll('[class*="divTableCenterCell"]'));
		var text = cells.map(function (cell) { return cell.textContent.trim(); }).filter(Boolean);
		var box = body.querySelector(':scope > .app-chart-centre');
		if (!box) {
			box = document.createElement('div');
			box.className = 'app-chart-centre';
			body.appendChild(box);
		}
		var lines = text;
		if (text.length === 4) lines = [text[0], text[1], text[2] + text[3]];
		var signature = lines.join('\n');
		if (box.dataset.signature === signature) return;
		box.dataset.signature = signature;
		box.textContent = '';
		lines.forEach(function (line) {
			var row = document.createElement('span');
			row.textContent = line;
			box.appendChild(row);
		});
	}

	function format() {
		document.querySelectorAll('.divTable').forEach(function (table) {
			if (table.closest('.astro-pdf-report')) return;
			var body = table.querySelector(':scope > .divTableBody') || table.querySelector(':scope > form > .divTableBody');
			if (!body || !body.querySelector('.divTableCell') || !body.querySelector('[class*="divTableCenterCell"]')) return;
			if (body.querySelector('[class*="divTableCenterCell"] img')) return;
			table.classList.add('app-chart');
			var banded = Array.prototype.some.call(body.querySelectorAll('[class*="divTableOuterCell"]'), function (cell) {
				return cell.textContent.trim() !== '';
			});
			table.classList.toggle('app-chart-banded', banded);
			mergeCentre(body);
			body.querySelectorAll('.divTableCell, [class*="divTableOuterCell"]').forEach(fit);
		});
	}

	var timer = 0;
	function schedule() {
		clearTimeout(timer);
		timer = setTimeout(format, 80);
	}
	function start() {
		schedule();
		new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true, characterData: true });
		window.addEventListener('resize', schedule);
		window.addEventListener('load', schedule);
		document.addEventListener('click', schedule);
		document.addEventListener('change', schedule);
		if (document.fonts && document.fonts.ready) document.fonts.ready.then(schedule);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
	else start();
})();
