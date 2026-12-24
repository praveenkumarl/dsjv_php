/*
 * Lays the simple monthly Panchang out as A4 landscape sheets before the PDF is drawn:
 * a full header where a month starts, a one-line header on the pages that follow,
 * column headings and the footer on every page, and days that are never cut in two.
 * pdf_bridge.js then draws each .monthly-sheet as its own page.
 */
async function buildMonthlyPanchangSheets(months, year) {
	var root = document.getElementById('onepage');
	var source = document.getElementById('panchangContainer');
	var header = root.querySelector('.monthly-panchang-header');
	var footer = document.querySelector('.monthly-panchang-footer');
	var title = header.querySelector('.monthly-panchang-title h1').textContent.trim();
	var place = header.querySelector('.monthly-panchang-location');
	var placeText = place.querySelector('span').textContent.trim() + ': ' +
		place.querySelector('strong').textContent.trim() + ' (' +
		place.querySelector('small').textContent.trim() + ')';
	var pages = document.createElement('div');
	root.classList.add('is-paged');
	root.appendChild(pages);

	function add(parent, tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text) node.textContent = text;
		parent.appendChild(node);
		return node;
	}

	function newSheet(label, tamil, headingRow, startsMonth) {
		var sheet = add(pages, 'section', 'monthly-sheet fp-page');
		if (startsMonth) {
			var full = header.cloneNode(true);
			full.querySelector('.monthly-panchang-title p').textContent = label;
			full.querySelector('.monthly-tamil-heading').textContent = tamil;
			sheet.appendChild(full);
		} else {
			var compact = add(sheet, 'div', 'monthly-sheet-header');
			add(compact, 'strong', '', title + ' | ' + label + ' | ' + tamil);
			add(compact, 'span', '', placeText);
		}
		var table = add(add(sheet, 'div', 'monthly-sheet-table'), 'div', 'divTable blueTable');
		table.appendChild(headingRow.cloneNode(true));
		var foot = add(sheet, 'footer', 'PageFooter monthly-panchang-footer');
		add(foot, 'span', '', footer.querySelector('span').textContent);
		add(foot, 'span', 'monthly-sheet-number');
		add(foot, 'span', '', title + ' | ' + label);
		return { sheet: sheet, table: table };
	}

	// with pageCount 0 each page takes all the days that fit
	function fill(month, headingRow, rows, pageCount) {
		var page = newSheet(month.label, month.tamil, headingRow, true);
		var made = [page.sheet];
		var perPage = pageCount ? Math.ceil(rows.length / pageCount) : rows.length;
		rows.forEach(function (row, index) {
			var onPage = page.table.children.length - 1; // less the column headings
			var full = onPage >= perPage;
			if (!full) {
				page.table.appendChild(row);
				// too tall: this day opens the next page instead
				full = page.sheet.scrollHeight > page.sheet.clientHeight + 1 && onPage > 0;
				if (full) page.table.removeChild(row);
			}
			if (!full) return;
			if (pageCount > made.length) perPage = Math.ceil((rows.length - index) / (pageCount - made.length));
			page = newSheet(month.label, month.tamil, headingRow, false);
			made.push(page.sheet);
			page.table.appendChild(row);
		});
		return made;
	}

	for (var i = 0; i < months.length; i++) {
		await generatePanchang(months[i].month, year);
		if (document.fonts && document.fonts.ready) await document.fonts.ready;
		var rows = Array.prototype.slice.call(source.querySelectorAll('.divTableRow'));
		var headingRow = rows.shift();
		// fill the pages once to learn how many the month needs, then share the days out evenly
		var needed = fill(months[i], headingRow, rows, 0);
		needed.forEach(function (sheet) { sheet.remove(); });
		fill(months[i], headingRow, rows, needed.length);
		source.textContent = '';
	}

	var numbers = pages.querySelectorAll('.monthly-sheet-number');
	Array.prototype.forEach.call(numbers, function (node, index) {
		node.textContent = (index + 1) + ' / ' + numbers.length;
	});
	header.remove();
	footer.remove();
	source.remove();
	return true;
}
