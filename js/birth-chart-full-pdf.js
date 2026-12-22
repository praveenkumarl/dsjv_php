/* Full birth chart PDF layout: the report sections are rebuilt as compact tables and
   merged-centre charts, then flowed onto fixed A4 pages. Screen data is only read. */
(function () {
	'use strict';
	var LORDS = ['கே', 'சுக்', 'சூரி', 'சந்', 'செ', 'ரா', 'குரு', 'சனி', 'புத'];
	var YEARS = [7, 20, 6, 10, 7, 18, 16, 19, 17];

	function english() { return typeof currentLanguage !== 'undefined' && currentLanguage === 'english'; }
	function copy(ta, en) { return english() ? en : ta; }
	function translate(value) { return typeof translateDynamic === 'function' ? translateDynamic(value) : value; }

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text !== undefined && text !== '') node.textContent = text;
		return node;
	}
	function all(root, selector) { return root ? Array.prototype.slice.call(root.querySelectorAll(selector)) : []; }

	/* ---------- tables ---------- */
	function card(title, head, rows, options) {
		var box = el('div', 'fp-card' + (options && options.className ? ' ' + options.className : ''));
		if (title) box.appendChild(el('div', 'fp-card-title', title));
		var table = el('table', 'fp-table');
		if (head) {
			var thead = el('thead');
			thead.appendChild(row(head, 'th'));
			table.appendChild(thead);
		}
		var tbody = el('tbody');
		rows.forEach(function (cells) { tbody.appendChild(row(cells, 'td')); });
		table.appendChild(tbody);
		box.appendChild(table);
		return box;
	}

	function row(cells, tag) {
		var tr = el('tr', cells.current ? 'fp-current' : '');
		cells.forEach(function (cell) {
			var td = el(tag);
			if (typeof cell === 'string') td.textContent = cell;
			else {
				td.className = cell.tone || '';
				td.innerHTML = cell.html;
			}
			tr.appendChild(td);
		});
		return tr;
	}

	function readCell(source) {
		var name = source.className || '';
		var tone = '';
		if (/HeadingRed/.test(name)) tone = 'fp-alert';
		else if (/Green|sookshma-good/.test(name)) tone = 'fp-good';
		else if (/PalanRed|sookshma-bad/.test(name)) tone = 'fp-bad';
		var clone = source.cloneNode(true);
		all(clone, '[id]').forEach(function (node) { node.removeAttribute('id'); });
		all(clone, '[style]').forEach(function (node) { node.removeAttribute('style'); });
		return { html: clone.innerHTML, tone: tone };
	}

	function readRows(tables) {
		var rows = [];
		tables.forEach(function (table) {
			all(table, '.divTableRow').forEach(function (source) {
				var cells = Array.prototype.filter.call(source.children, function (cell) {
					return !/^(FORM|BR|SCRIPT|INPUT)$/.test(cell.tagName);
				});
				if (cells.length > 1 && source.textContent.trim()) rows.push(cells.map(readCell));
			});
		});
		return rows;
	}

	function sectionTitle(panel) {
		var title = panel && panel.querySelector('.birth-chart-full-pdf-section-title');
		return title ? title.textContent.trim() : '';
	}

	/* a card built from the divTables of one report section */
	function sectionCard(panel, hasHead, flat) {
		if (!panel) return null;
		var rows = readRows(all(panel, '.birth-chart-full-pdf-section-content .divTable:not(.birth-report-chart)'));
		if (!rows.length) return null;
		if (flat) {
			rows.forEach(function (cells) {
				cells.forEach(function (cell) { cell.html = cell.html.replace(/<br\s*\/?>/gi, ' '); });
			});
		}
		var head = null;
		if (hasHead) {
			head = rows.shift().map(function (cell) { return { html: cell.html, tone: '' }; });
		}
		return card(sectionTitle(panel), head, rows, { className: hasHead ? 'fp-grid-table' : 'fp-pairs' });
	}

	/* ---------- charts: 4x4 with one merged centre ---------- */
	/* plain blocks on a 4x4 grid: html2canvas clips text in row-spanned table cells */
	function chart(source, title) {
		var cells = all(source, '.divTableCell');
		if (cells.length < 12) return null;
		var spots = ['1/1', '1/2', '1/3', '1/4', '2/1', '2/4', '3/1', '3/4', '4/1', '4/2', '4/3', '4/4'];
		var box = el('div', 'fp-chart-card');
		var grid = el('div', 'fp-chart');
		spots.forEach(function (spot, index) {
			var house = el('div', 'fp-house' + (cells[index].querySelector('.lagna') ? ' fp-lagna' : ''));
			house.style.gridArea = spot;
			var text = el('div');
			text.innerHTML = readCell(cells[index]).html;
			house.appendChild(text);
			grid.appendChild(house);
		});
		var centre = el('div', 'fp-house fp-centre');
		centre.style.gridArea = '2 / 2 / 4 / 4';
		centre.appendChild(el('div', '', title));
		grid.appendChild(centre);
		box.appendChild(grid);
		return box;
	}

	function chartTitle(source, fallback) {
		var node = source.querySelector('.varga-chart-center-title, .birth-chart-center-title');
		if (node) return node.textContent.trim();
		var text = all(source, '[class*="divTableCenterCell"]').map(function (cell) { return cell.textContent.trim(); })
			.filter(Boolean).join(' ');
		return text || fallback || '';
	}

	/* ---------- bands (one horizontal strip of the report) ---------- */
	function band(heading, columns, widths) {
		var box = el('div', 'fp-band');
		if (heading) box.appendChild(el('h2', 'fp-heading', heading));
		var strip = el('div', 'fp-columns');
		columns.forEach(function (items, index) {
			var column = el('div', 'fp-column');
			column.style.flex = (widths ? widths[index] : 1) + ' 1 0';
			items.filter(Boolean).forEach(function (item) { column.appendChild(item); });
			strip.appendChild(column);
		});
		box.appendChild(strip);
		return box;
	}

	function chartBands(heading, charts) {
		var bands = [];
		for (var i = 0; i < charts.length; i += 3) {
			var columns = [0, 1, 2].map(function (offset) { return charts[i + offset] ? [charts[i + offset]] : []; });
			var strip = band(i === 0 ? heading : '', columns);
			strip.dataset.whole = '1';
			bands.push(strip);
		}
		return bands;
	}

	/* ---------- dasa down to prana ---------- */
	function stamp(date, withTime) {
		function two(n) { return String(n).padStart(2, '0'); }
		var text = two(date.getDate()) + '-' + two(date.getMonth() + 1) + '-' + date.getFullYear();
		return withTime ? text + ' ' + two(date.getHours()) + ':' + two(date.getMinutes()) : text;
	}

	function parseDate(text) {
		return window.DateDisplay.parse(text);
	}

	function parseIso(text) {
		var parts = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text || '');
		return parts ? parts[3] + '-' + parts[2] + '-' + parts[1] : '';
	}

	/* same proportions as generateAnthram / generateSookshma / generatePrana */
	function split(start, end, first, seconds) {
		var periods = [];
		var from = start;
		for (var step = 0; step < 9; step++) {
			var lord = (first + step) % 9;
			var to = step === 8 ? end : new Date(from.getTime() + Math.round(seconds(lord)) * 1000);
			periods.push({ lord: lord, start: from, end: to });
			from = to;
		}
		return periods;
	}

	function levelCards() {
		var now = new Date();
		var found = null;
		all(document.getElementById('BukthiMatable'), '.divTableRow[onclick]').some(function (source) {
			var parts = /generateAnthram\("([^"]+)",\s*"([^"]+)",\s*"([^"]+)",\s*"([^"]+)"\)/.exec(source.getAttribute('onclick'));
			if (parts && new Date(parts[1]) <= now && now < new Date(parts[2])) found = parts;
			return !!found;
		});
		if (!found) return [];
		var dasa = LORDS.indexOf(found[3]);
		var bukthi = LORDS.indexOf(found[4]);
		if (dasa < 0 || bukthi < 0) return [];
		var chain = [dasa, bukthi];
		var start = new Date(found[1]);
		var end = new Date(found[2]);
		var names = [copy('அந்தரம்', 'Antharam'), copy('சூட்சமம்', 'Sookshma'), copy('பிராணன்', 'Prana')];
		var head = [copy('அதிபதி', 'Lord'), copy('ஆரம்பம்', 'Start'), copy('முடிவு', 'End')];
		return names.map(function (name, level) {
			var total = Math.round((end - start) / 1000);
			var periods = split(start, end, chain[chain.length - 1], level === 0
				? function (lord) { return YEARS[dasa] * YEARS[bukthi] * YEARS[lord] / 14400 * 365.2425 * 86400; }
				: function (lord) { return total * YEARS[lord] / 120; });
			var title = name + ' : ' + chain.map(function (lord) { return translate(LORDS[lord]); }).join(' / ');
			var current = periods[0];
			var rows = periods.map(function (period) {
				var cells = [translate(LORDS[period.lord]), stamp(period.start, level > 0), stamp(period.end, level > 0)];
				if (period.start <= now && now < period.end) { cells.current = true; current = period; }
				return cells;
			});
			chain.push(current.lord);
			start = current.start;
			end = current.end;
			return card(title, head, rows, { className: 'fp-grid-table' });
		});
	}

	function dasaBands(panel) {
		var source = panel && panel.querySelector('#full-pdf-BukthiMatable');
		if (!source) return [];
		var now = new Date();
		var dasas = [];
		var groups = [];
		all(source, '.divTableRow').forEach(function (line) {
			var cells = line.children;
			if (cells.length < 3) return;
			var name = cells[0].textContent.trim();
			var from = parseDate(cells[1].textContent);
			var to = parseDate(cells[2].textContent);
			if (!from || !to) return;
			var values = [name, cells[1].textContent.trim(), cells[2].textContent.trim()];
			values.current = from <= now && now <= to;
			if (name.indexOf('/') < 0) { dasas.push(values); return; }
			var parts = name.split('/');
			var owner = parts[0].trim();
			values[0] = parts[1].trim();
			if (!groups.length || groups[groups.length - 1].owner !== owner) groups.push({ owner: owner, rows: [] });
			groups[groups.length - 1].rows.push(values);
		});
		var start = copy('ஆரம்பம்', 'Start');
		var end = copy('முடிவு', 'End');
		var bands = [band(copy('தசா அட்டவணை', 'Dasa periods'),
			[[card('', [copy('தசை', 'Dasa'), start, end], dasas, { className: 'fp-grid-table fp-tight' })]])];
		var bukthi = groups.map(function (group) {
			return card(group.owner + ' ' + copy('தசை', 'dasa'), [copy('புக்தி', 'Bukthi'), start, end], group.rows,
				{ className: 'fp-grid-table fp-tight' });
		});
		for (var i = 0; i < bukthi.length; i += 3) {
			var strip = band(i === 0 ? copy('தசா / புக்தி', 'Dasa / Bukthi') : '',
				[0, 1, 2].map(function (offset) { return bukthi[i + offset] ? [bukthi[i + offset]] : []; }));
			strip.dataset.whole = '1';
			bands.push(strip);
		}
		var levels = levelCards();
		if (levels.length) {
			var current = band(copy('நடப்பு அந்தரம், சூட்சமம், பிராணன்', 'Current Antharam, Sookshma and Prana'),
				levels.map(function (item) { item.className += ' fp-tight'; return [item]; }));
			current.dataset.whole = '1';
			bands.push(current);
		}
		return bands;
	}

	/* ---------- remedies ---------- */
	function remedyCards(panel) {
		return all(panel, '.parigaaram-grid-container').map(function (container) {
			var head = container.querySelector('.parigaaram-grid-item-head');
			var items = all(container, '.parigaaram-grid-item:not(.parigaaram-grid-item-head)');
			var rows = [];
			for (var i = 0; i + 1 < items.length; i += 2) {
				/* map links cannot be used on paper */
				if (items[i + 1].querySelector('a[href*="map"], a[href*="goo.gl"]') || /google\s*map/i.test(items[i + 1].textContent)) continue;
				rows.push([readCell(items[i]), readCell(items[i + 1])]);
			}
			return rows.length ? card(head ? head.textContent.trim() : '', null, rows, { className: 'fp-pairs' }) : null;
		}).filter(Boolean);
	}

	/* the favourable pictures, taken from the wallpaper on the page */
	function wallpaperGrid() {
		var grid = el('div', 'fp-wallpaper');
		all(document, '#wallpaper_container .wallpaper_item').forEach(function (item) {
			var title = item.querySelector('.wallpaper_item_title');
			var reason = item.querySelector('.wallpaper_reason');
			var source = item.querySelector('img');
			if (!title || !source) return;
			var tile = el('div', 'fp-card fp-picture');
			tile.appendChild(el('div', 'fp-card-title', title.textContent.trim()));
			var frame = el('div', 'fp-picture-frame');
			var image = el('img', '');
			image.src = source.getAttribute('src');
			image.alt = title.textContent.trim();
			frame.appendChild(image);
			tile.appendChild(frame);
			if (reason) tile.appendChild(el('p', '', reason.textContent.trim()));
			grid.appendChild(tile);
		});
		return grid.children.length ? grid : null;
	}

	function prepare(page, chartData, createChart) {
		function panel(key) { return page.querySelector('#full-pdf-panel-' + key); }
		var bands = [];

		var intro = el('div', 'fp-band');
		intro.dataset.whole = '1';
		var header = page.querySelector(':scope > .full-birth-pdf-header');
		var printed = page.querySelector(':scope > .full-birth-pdf-generated-on');
		if (header) {
			var brand = header.querySelector('.full-birth-pdf-brand');
			if (brand && printed) brand.appendChild(el('small', '', printed.textContent.trim()));
			intro.appendChild(header);
		}
		var details = all(page, ':scope > .full-birth-pdf-summary .full-birth-pdf-summary-item strong')
			.map(function (value) { return value.textContent.trim(); });
		var hero = el('div', 'fp-hero');
		var person = el('div', 'fp-person');
		person.appendChild(el('strong', '', details[0] || ''));
		var born = parseIso(details[1]);
		person.appendChild(el('span', '', [born || details[1], details[2]].filter(Boolean).join('  •  ')));
		person.appendChild(el('span', '', details[3] || ''));
		hero.appendChild(person);
		all(document, '.bc-summary-facts .bc-enh-key').forEach(function (fact) {
			var label = fact.querySelector('span');
			var value = fact.querySelector('strong');
			if (!label || !value) return;
			var key = el('div', 'full-birth-pdf-key');
			key.appendChild(el('span', '', label.textContent.trim()));
			key.appendChild(el('strong', '', value.textContent.trim()));
			hero.appendChild(key);
		});
		intro.appendChild(hero);
		bands.push(intro);

		/* actions that only work on screen */
		all(page, '.divTableRow > [role="button"]').forEach(function (value) { value.parentNode.remove(); });
		all(page, '.birth-chart-remedy-link, form').forEach(function (node) { node.remove(); });

		var summary = band('', [[sectionCard(panel('summary-birth'), false, true)],
			[sectionCard(panel('summary-panchang')), sectionCard(panel('summary-strength'))]]);
		var verdict = band('', [[sectionCard(panel('summary-special'), false, true)], [sectionCard(panel('summary-dosha'), false, true)]]);
		summary.dataset.level = verdict.dataset.level = '1';
		bands.push(summary, verdict);

		var main = el('div', 'fp-main-charts');
		main.appendChild(createChart(chartData.charts.d1));
		main.appendChild(createChart(chartData.charts.d9));
		var mainBand = band(sectionTitle(panel('chart-rasi')), [[main]]);
		mainBand.dataset.whole = '1';
		bands.push(mainBand);
		var nadi = panel('chart-nadi') && panel('chart-nadi').querySelector('.divBNN');
		if (nadi) {
			var nadiBand = band(sectionTitle(panel('chart-nadi')), [[nadi]]);
			nadiBand.dataset.whole = '1';
			bands.push(nadiBand);
		}

		/* bhava leads the divisional chart grid so every chart has the same size */
		var bhava = panel('chart-bhava');
		var bhavaSource = bhava && bhava.querySelector('#bhava_chart');
		var vargas = all(panel('chart-varga'), '.varga-chart').map(function (source) {
			return chart(source, chartTitle(source, source.id));
		}).filter(Boolean);
		var note = bhava && bhava.querySelector('.birth-chart-full-pdf-section-content > center:not(.birth-chart-square-frame-parent)');
		if (bhavaSource) {
			var bhavaCard = chart(bhavaSource, chartTitle(bhavaSource, sectionTitle(bhava)));
			if (bhavaCard && note) bhavaCard.appendChild(el('div', 'fp-chart-note', note.textContent.trim()));
			vargas.unshift(bhavaCard);
		}
		var vargaBands = chartBands(copy('பாவ & வர்க்கச் சக்கரங்கள்', 'Bhava and divisional charts'), vargas);
		if (vargaBands.length) vargaBands[0].dataset.newPage = '1';
		bands.push.apply(bands, vargaBands);
		var ashtaka = all(panel('chart-ashtaka'), '.ashtavarga-chart').map(function (source) {
			/* the ninth chart is the combined one and carries no title of its own */
			var title = chartTitle(source, '');
			if (!title) title = source.id === 'a9' ? copy('சர்வாஷ்டகவர்க்கம்', 'Sarvashtakavarga') : source.id;
			return chart(source, title);
		}).filter(Boolean);
		var ashtakaBands = chartBands(sectionTitle(panel('chart-ashtaka')), ashtaka);
		if (ashtakaBands.length) ashtakaBands[0].dataset.newPage = '1';
		bands.push.apply(bands, ashtakaBands);

		var positions = band(copy('கிரக நிலைகள்', 'Planet details'), [[sectionCard(panel('planet-positions'), true, true)]]);
		positions.dataset.newPage = '1';
		var pairOne = band('', [[sectionCard(panel('planet-stars'), true, true)], [sectionCard(panel('planet-panchang'), true, true)]]);
		var pairTwo = band('', [[sectionCard(panel('planet-vainasikam'), true, true)], [sectionCard(panel('planet-kp'), true, true)]]);
		pairOne.dataset.level = pairTwo.dataset.level = '1';
		all(positions, '.fp-card').concat(all(pairOne, '.fp-card'), all(pairTwo, '.fp-card'))
			.forEach(function (item) { item.className += ' fp-dense'; });
		bands.push(positions, pairOne, pairTwo);

		var strength = panel('planet-shadbala') && panel('planet-shadbala').querySelector('.sb');
		if (strength) {
			var strengthBand = band(sectionTitle(panel('planet-shadbala')), [[strength]]);
			strengthBand.dataset.newPage = strengthBand.dataset.whole = '1';
			bands.push(strengthBand);
		}

		var running = band(copy('தசா புக்தி', 'Dasa and Bukthi'), [[sectionCard(panel('dasha-current'), false, true)]]);
		running.dataset.newPage = '1';
		bands.push(running);
		bands.push.apply(bands, dasaBands(panel('dasha-all')));

		var transit = panel('transit-positions');
		if (transit && transit.querySelector('#full-pdf-starlordBodyMutable_transit .divTableRow + .divTableRow')) {
			bands.push(band('', [[sectionCard(transit, true)]]));
		}

		var remedies = remedyCards(panel('remedies-list'));
		if (remedies.length) {
			var columns = [[], []];
			var heights = [0, 0];
			remedies.forEach(function (item) {
				var side = heights[0] <= heights[1] ? 0 : 1;
				columns[side].push(item);
				heights[side] += 30 + all(item, 'tr').length * 20 + all(item, 'img').length * 80;
			});
			var remedyBand = band(sectionTitle(panel('remedies-list')), columns);
			remedyBand.dataset.newPage = '1';
			bands.push(remedyBand);
		}
		var notes = panel('remedies-notes');
		var editor = notes && notes.querySelector('#notes .editable');
		if (editor) {
			var noteCard = el('div', 'fp-card fp-note');
			noteCard.innerHTML = editor.innerHTML;
			bands.push(band(sectionTitle(notes), [[noteCard]]));
		}

		var wallpaper = wallpaperGrid();
		if (wallpaper) {
			var wallpaperBand = band(copy('பிறப்பு வால்பேப்பர்', 'Birth wallpaper'), [[wallpaper]]);
			wallpaperBand.dataset.newPage = wallpaperBand.dataset.whole = '1';
			bands.push(wallpaperBand);
		}

		bands.forEach(function (strip) { window.DateDisplay.apply(strip); });
		page.textContent = '';
		bands.filter(function (strip) { return strip.querySelector('.fp-card, .fp-chart-card, .fp-main-charts, header, .fp-column > *'); })
			.forEach(function (strip) { page.appendChild(strip); });
		/* letter spacing makes html2canvas draw Tamil glyph by glyph */
		all(page, '[style]').forEach(function (node) { node.style.removeProperty('letter-spacing'); });
	}

	/* ---------- pagination ---------- */
	/* Moves what does not fit below `limit` into a new band with the same columns. */
	function splitBand(strip, limit) {
		var rest = el('div', 'fp-band');
		var restStrip = el('div', 'fp-columns');
		rest.appendChild(restStrip);
		var moved = false;
		var kept = false;
		all(strip, ':scope > .fp-columns > .fp-column').forEach(function (column) {
			var next = el('div', 'fp-column');
			next.style.flex = column.style.flex;
			restStrip.appendChild(next);
			Array.prototype.slice.call(column.children).forEach(function (item) {
				if (next.children.length) { next.appendChild(item); return; }
				if (item.getBoundingClientRect().bottom <= limit) { kept = true; return; }
				var rows = all(item, ':scope > table > tbody > tr');
				var cut = 0;
				while (cut < rows.length && rows[cut].getBoundingClientRect().bottom <= limit - 3) cut++;
				if (cut >= 3 && rows.length - cut >= 2) {
					var tail = item.cloneNode(false);
					var title = item.querySelector(':scope > .fp-card-title');
					if (title) tail.appendChild(el('div', 'fp-card-title', title.textContent + ' ' + copy('(தொடர்ச்சி)', '(continued)')));
					var table = item.querySelector(':scope > table').cloneNode(false);
					var head = item.querySelector(':scope > table > thead');
					if (head) table.appendChild(head.cloneNode(true));
					var body = el('tbody');
					rows.slice(cut).forEach(function (line) { body.appendChild(line); });
					table.appendChild(body);
					tail.appendChild(table);
					next.appendChild(tail);
					kept = true;
				} else {
					next.appendChild(item);
				}
				moved = true;
			});
		});
		if (!moved) return { rest: null, kept: kept };
		return { rest: rest, kept: kept };
	}

	function paginate(host) {
		var width = host.offsetWidth;
		var height = Math.floor(width * 297 / 210) - 1;
		var queue = Array.prototype.slice.call(host.children);
		host.textContent = '';
		var body = null;
		var count = 0;
		function newPage() {
			var sheet = el('div', 'fp-page');
			sheet.style.height = height + 'px';
			body = el('div', 'fp-body');
			sheet.appendChild(body);
			count++;
			sheet.appendChild(el('div', 'fp-footer', [window.pdfOfficeLine, count].filter(Boolean).join('  •  ')));
			host.appendChild(sheet);
		}
		newPage();
		var guard = 0;
		while (queue.length && guard++ < 500) {
			var strip = queue.shift();
			if (strip.dataset.newPage && body.children.length) newPage();
			body.appendChild(strip);
			var limit = body.parentElement.getBoundingClientRect().top + height - 34;
			if (strip.getBoundingClientRect().bottom <= limit) continue;
			var alone = body.children.length === 1;
			var room = limit - strip.getBoundingClientRect().top;
			if (strip.dataset.whole || (room < 120 && !alone)) {
				if (alone) continue;
				body.removeChild(strip);
				newPage();
				queue.unshift(strip);
				continue;
			}
			var result = splitBand(strip, limit);
			if (!result.kept) {
				body.removeChild(strip);
				if (alone) { body.appendChild(strip); continue; }
				/* nothing fitted: put the pieces back together on a fresh page */
				if (result.rest) {
					var targets = all(strip, ':scope > .fp-columns > .fp-column');
					all(result.rest, ':scope > .fp-columns > .fp-column').forEach(function (column, i) {
						while (column.firstChild) targets[i].appendChild(column.firstChild);
					});
				}
				newPage();
				queue.unshift(strip);
				continue;
			}
			if (result.rest) {
				queue.unshift(result.rest);
				newPage();
			}
		}
	}

	/* The remedies alone, in the same compact cards as the full report. */
	function remedies(page, source, heading) {
		var intro = el('div', 'fp-band');
		intro.dataset.whole = '1';
		var header = el('header', 'full-birth-pdf-header');
		var titles = el('div', '');
		titles.appendChild(el('h1', '', heading.title));
		titles.appendChild(el('p', 'full-birth-pdf-subtitle', heading.subtitle));
		var brand = el('div', 'bc-brand full-birth-pdf-brand');
		brand.appendChild(el('strong', '', window.pdfOffice.name));
		brand.appendChild(el('span', '', window.pdfOffice.contact));
		brand.appendChild(el('small', '', heading.printed));
		header.appendChild(titles);
		header.appendChild(brand);
		intro.appendChild(header);
		var person = el('div', 'fp-person');
		person.appendChild(el('strong', '', heading.name));
		person.appendChild(el('span', '', heading.born));
		intro.appendChild(person);

		var columns = [[], []];
		var heights = [0, 0];
		remedyCards(source).forEach(function (item) {
			item.className += ' fp-dense';
			var side = heights[0] <= heights[1] ? 0 : 1;
			columns[side].push(item);
			heights[side] += 24 + all(item, 'tr').length * 17 + all(item, 'img').length * 70;
		});
		var list = band('', columns);
		page.textContent = '';
		page.appendChild(intro);
		page.appendChild(list);
		window.DateDisplay.apply(page);
		all(page, '[style]').forEach(function (node) { node.style.removeProperty('letter-spacing'); });
	}

	window.FullBirthPdf = { prepare: prepare, paginate: paginate, remedies: remedies };
})();
