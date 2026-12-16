(function(window) {
	'use strict';

	var LAYOUT = {
		mainColumns: [30, 37, 38, 25, 37, 25, 26, 63],
		mainRowHeight: 23,
		mainRowsPerPage: 7,
		minFontSize: 6.5
	};

	function escapeHtml(value) {
		return String(value == null ? '' : value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function pad(value) {
		return String(value).padStart(2, '0');
	}

	function dateKey(date) {
		return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
	}

	function localDateParts(date) {
		return {
			year: date.getFullYear(),
			month: date.getMonth() + 1,
			day: date.getDate(),
			hour: date.getHours(),
			minute: date.getMinutes(),
			second: date.getSeconds()
		};
	}

	function timezoneOffsetForWallTime(parts, timeZone) {
		var wallTime = Date.UTC(parts.year, parts.month - 1, parts.day, parts.hour, parts.minute, parts.second);
		var formatter = new Intl.DateTimeFormat('en-US', {
			timeZone: timeZone,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
			hour: '2-digit',
			minute: '2-digit',
			second: '2-digit',
			hourCycle: 'h23'
		});
		var candidate = wallTime;
		var offset = 0;

		for (var attempt = 0; attempt < 3; attempt++) {
			var values = {};
			formatter.formatToParts(new Date(candidate)).forEach(function(part) {
				if (part.type !== 'literal') values[part.type] = Number(part.value);
			});
			var inZone = Date.UTC(values.year, values.month - 1, values.day, values.hour, values.minute, values.second);
			offset = inZone - candidate;
			candidate = wallTime - offset;
		}

		return offset / 60000;
	}

	function toIsoWithOffset(date, timeZone) {
		var parts = localDateParts(date);
		var offset = timezoneOffsetForWallTime(parts, timeZone);
		var sign = offset >= 0 ? '+' : '-';
		var absoluteOffset = Math.abs(offset);
		var offsetHours = Math.floor(absoluteOffset / 60);
		var offsetMinutes = absoluteOffset % 60;

		return parts.year + '-' + pad(parts.month) + '-' + pad(parts.day) +
			'T' + pad(parts.hour) + ':' + pad(parts.minute) + ':' + pad(parts.second) +
			sign + pad(offsetHours) + ':' + pad(offsetMinutes);
	}

	function formatClock(hour, minute, suffix) {
		var period = hour >= 12 ? 'p' : 'a';
		var displayHour = hour % 12 || 12;
		return displayHour + ':' + pad(minute) + (suffix === false ? '' : period);
	}

	function parseClock(value) {
		var match = String(value || '').trim().match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*([ap])?\.?m?\.?$/i);
		if (!match) return null;

		var hour = Number(match[1]);
		var minute = Number(match[2]);
		var period = match[3] ? match[3].toLowerCase() : '';
		if (hour > 23 || minute > 59) return null;
		if (period) {
			if (hour < 1 || hour > 12) return null;
			if (period === 'a' && hour === 12) hour = 0;
			if (period === 'p' && hour !== 12) hour += 12;
		}
		return { hour: hour, minute: minute };
	}

	function formatTime(value, includePeriod) {
		var clock = typeof value === 'string'
			? parseClock(value)
			: value && typeof value.hour === 'number' ? value : null;
		if (!clock) return '-';
		return formatClock(clock.hour, clock.minute, includePeriod);
	}

	function formatRange(value) {
		var range = String(value || '').split(/\s*[-–]\s*/);
		if (range.length !== 2) return '-';
		var start = parseClock(range[0]);
		var end = parseClock(range[1]);
		if (!start || !end) return '-';

		var startPeriod = start.hour >= 12 ? 'p' : 'a';
		var endPeriod = end.hour >= 12 ? 'p' : 'a';
		return formatTime(start, startPeriod !== endPeriod) + '\u2013' + formatTime(end, true);
	}

	function format24Hour(value) {
		var clock = parseClock(value);
		return clock ? pad(clock.hour) + ':' + pad(clock.minute) : '-';
	}

	function shortTamilDate(value) {
		var pieces = String(value || '').split(',');
		var datePart = pieces[pieces.length - 1].trim();
		var match = datePart.match(/^(.*?)(\d+)\s*$/);
		if (!match) return datePart || '-';
		var monthName = match[1].trim();
		var shortMonth = Array.from(monthName).slice(0, 3).join('');
		return shortMonth + ' ' + match[2];
	}

	function tamilDateParts(value) {
		var pieces = String(value || '').split(',');
		if (pieces.length < 2) {
			return { monthDay: String(value || '').trim(), year: '' };
		}
		return {
			year: pieces.shift().trim(),
			monthDay: pieces.join(',').trim()
		};
	}

	function abbreviatedThithi(rawName) {
		var parts = String(rawName || '').split('(');
		var paksha = parts.length > 1 ? parts[1].replace(')', '') : '';
		if (paksha.indexOf('சுக்') !== -1) paksha = window.L_PAKSHA_SUK_ABBR || window.L_PAKSHA_SUK || 'Suk';
		if (paksha.indexOf('கிரு') !== -1) paksha = window.L_PAKSHA_KRI_ABBR || window.L_PAKSHA_KRI || 'Kri';
		return parts[0].trim() + (paksha ? ' (' + paksha + ')' : '');
	}

	function timeFromIso(transition, reportDate) {
		var match = String(transition && transition.endsAt || '')
			.match(/^(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2})/);
		if (!match) return '-';
		var hour = Number(match[2]);
		var result = formatClock(hour, Number(match[3]), true);
		return match[1] > reportDate ? result + '+1' : result;
	}

	function captureTransition(element) {
		if (!element || !(element.end instanceof Date) || isNaN(element.end.getTime())) {
			throw new Error('Monthly Panchang transition data is incomplete.');
		}
		return {
			name: String(element.name || ''),
			endsAt: toIsoWithOffset(element.end, window.timezone)
		};
	}

	function collectLaterTransitions(elementName, current, reportDate) {
		var transitions = [];
		var cursor = new Date(current.endsAt);
		cursor.setTime(cursor.getTime() + 60000);

		while (transitions.length < 5) {
			var localCursor = window.changeTimezone(cursor, window.timezone);
			if (transitions.length && dateKey(localCursor) !== reportDate) break;

			var nextTransition = null;
			window.panchang.calculate(localCursor, function() {
				nextTransition = captureTransition(window.panchang[elementName]);
			});
			if (!nextTransition || nextTransition.name === (transitions.length
				? transitions[transitions.length - 1].name
				: current.name)) {
				break;
			}

			transitions.push(nextTransition);
			if (nextTransition.endsAt.slice(0, 10) !== reportDate) break;
			cursor = new Date(nextTransition.endsAt);
			cursor.setTime(cursor.getTime() + 60000);
		}

		return transitions;
	}

	function collectDays(month, year, detailsByDate) {
		var days = [];
		var totalDays = new Date(year, month, 0).getDate();

		for (var index = 0; index < totalDays; index++) {
			var date = new Date(year, month - 1, index + 1, 6);
			date = window.changeTimezone(date, window.timezone);
			var key = dateKey(date);
			var details = detailsByDate[key];
			if (!details) throw new Error('Missing Panchang details for ' + key + '.');

			window.panchang.calculate(date, function() {
				var sunTimes = window.MONTHLY_SUN_TIMES[key] || {};
				var star = captureTransition(window.panchang.Nakshatra);
				var thithi = captureTransition(window.panchang.Tithi);
				var karanam = captureTransition(window.panchang.Karna);
				var yogam = captureTransition(window.panchang.Yoga);
				var weekday = window.panchang.Day.name;
				var rasi = window.panchang.Raasi && window.panchang.Raasi.name || '';

				days.push({
					date: key,
					weekday: weekday,
					tamilDate: details.tamil_date || '',
					star: { current: star, next: collectLaterTransitions('Nakshatra', star, key) },
					thithi: { current: thithi, next: collectLaterTransitions('Tithi', thithi, key) },
					karanam: { current: karanam },
					yogam: { current: yogam, next: collectLaterTransitions('Yoga', yogam, key) },
					rasi: rasi,
					amirthathiYogam: details.amirthathi_yogam || '',
					chandraashtamam: details.chandraashtamam || '',
					nethram: details.nethram || '',
					jeevan: details.jeevan || '',
					nakshatraDirection: details.nakshatra_direction || '',
					thithiSoonyam: details.thithi_soonyam || '',
					kariNaal: details.kari_naal || '-',
					thaniyaNaal: details.thaniya_naal === true,
					sunrise: sunTimes.sunrise || '',
					sunset: sunTimes.sunset || '',
					rahuKaalam: sunTimes.rahu || '',
					emaKantam: sunTimes.ema || '',
					kuligai: sunTimes.kuligai || '',
					abhijit: sunTimes.abhijit || ''
				});
			});
		}

		if (days.length !== totalDays) {
			throw new Error('Unable to build all monthly Panchang rows.');
		}
		return days;
	}

	function chunkBalanced(items) {
		var pageCount = Math.ceil(items.length / LAYOUT.mainRowsPerPage);
		var baseSize = Math.floor(items.length / pageCount);
		var extraRows = items.length % pageCount;
		var chunks = [];
		var offset = 0;

		for (var page = 0; page < pageCount; page++) {
			var size = baseSize + (page < extraRows ? 1 : 0);
			chunks.push(items.slice(offset, offset + size));
			offset += size;
		}
		return chunks;
	}

	function dayLabel(day) {
		var match = day.date.match(/^(\d{4})-(\d{2})-(\d{2})$/);
		var utcDate = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]), 12));
		var weekday = window.IS_ENGLISH === false
			? ['ஞாயி', 'திங்', 'செவ்', 'புத', 'வியா', 'வெள்', 'சனி'][utcDate.getUTCDay()]
			: new Intl.DateTimeFormat('en-US', { weekday: 'short', timeZone: 'UTC' }).format(utcDate);
		return match[3] + ' ' + weekday;
	}

	function lineHtml(primary, secondary, className, baseFontSize) {
		var classes = 'monthly-pdf-line' + (className ? ' ' + className : '');
		var secondaryHtml = secondary
			? ' <span class="monthly-pdf-secondary">' + escapeHtml(secondary) + '</span>'
			: '';
		return '<div class="' + classes + '" data-base-font="' + (baseFontSize || 8) + '">' +
			'<span class="monthly-pdf-primary">' + escapeHtml(primary || '-') + '</span>' +
			secondaryHtml + '</div>';
	}

	function nextLine(transitions, date, stripPaksha) {
		if (!transitions || !transitions.length) return '> -';
		var firstName = transitions[0].name;
		if (stripPaksha) firstName = firstName.replace(/\s*\([^)]*\)\s*$/, '');
		var text = '> ' + firstName;
		for (var index = 1; index < transitions.length; index++) {
			var name = transitions[index].name;
			if (stripPaksha) name = name.replace(/\s*\([^)]*\)\s*$/, '');
			text += ' ' + timeFromIso(transitions[index - 1], date) + ' > ' + name;
		}
		return text;
	}

	function gridStyle(columns) {
		return 'grid-template-columns:' + columns.map(function(width) { return width + 'mm'; }).join(' ') + ';';
	}

	function cellHtml(lines, className) {
		return '<div class="monthly-pdf-cell' + (className ? ' ' + className : '') + '">' + lines.join('') + '</div>';
	}

	function detailFieldHtml(label, value) {
		return '<div class="monthly-pdf-line monthly-pdf-detail-field" data-base-font="6.5">' +
			'<span class="monthly-pdf-detail-label">' + escapeHtml(label) + ':</span> ' +
			'<span class="monthly-pdf-detail-value">' + escapeHtml(value || '-') + '</span></div>';
	}

	function detailFieldPairHtml(firstLabel, firstValue, secondLabel, secondValue) {
		return '<div class="monthly-pdf-line monthly-pdf-detail-field" data-base-font="6.5">' +
			'<span class="monthly-pdf-detail-label">' + escapeHtml(firstLabel) + ':</span> ' +
			'<span class="monthly-pdf-detail-value">' + escapeHtml(firstValue || '-') + '</span> · ' +
			'<span class="monthly-pdf-detail-label">' + escapeHtml(secondLabel) + ':</span> ' +
			'<span class="monthly-pdf-detail-value">' + escapeHtml(secondValue || '-') + '</span></div>';
	}

	function kariNaalFieldHtml(label, value) {
		var text = String(value || '').trim();
		var isKariNaal = text.toLocaleLowerCase() === String(label).toLocaleLowerCase() ||
			text === 'கரி நாள்' || text === 'Kari Naal';
		return yesNoFieldHtml(label, isKariNaal);
	}

	function thaniyaNaalFieldHtml(label, value) {
		return yesNoFieldHtml(label, value === true);
	}

	function yesNoFieldHtml(label, isYes) {
		var answer = window.IS_ENGLISH === false
			? (isYes ? 'ஆம்' : 'இல்லை')
			: (isYes ? 'Yes' : 'No');
		return detailFieldHtml(label, answer);
	}

	function detailRowHtml(fields, rowType) {
		var rowClass = rowType ? ' is-' + rowType : '';
		return '<div class="monthly-pdf-date-detail-row' + rowClass + '">' + fields.join('') + '</div>';
	}

	function dailyDetailLabels() {
		var english = window.IS_ENGLISH !== false;
		return {
			sunrise: window.L_SUNRISE || (english ? 'Sunrise' : 'சூரிய உதயம்'),
			sunset: window.L_SUNSET || (english ? 'Sunset' : 'சூரிய அஸ்தமனம்'),
			nethram: window.L_NETHRAM || (english ? 'Nethram' : 'நேத்திரம்'),
			jeevan: window.L_JEEVAN || (english ? 'Jeevan' : 'ஜீவன்'),
			direction: window.L_NAKSHATRA_DIRECTION || (english ? 'Nakshatra direction' : 'நட்சத்திர நோக்கு'),
			rasi: window.L_RASI || (english ? 'Rasi' : 'ராசி'),
			thithiSoonyam: window.L_THITHI_SOONYAM || (english ? 'Thithi Soonyam' : 'திதி சூன்யம்'),
			kariNaal: window.L_KARI_NAAL || (english ? 'Kari Naal' : 'கரி நாள்'),
			thaniyaNaal: window.L_THANIYA_DAY || (english ? 'Thaniya Naal' : 'தனியா நாள்'),
			amirthathiYogam: window.L_AMIRTHATHI_YOGAM || (english ? 'Amirthathi Yogam' : 'அமிர்தாதி யோகம்'),
			chandraashtamam: window.L_CHANDRAASHTAMAM || (english ? 'Chandraashtamam' : 'சந்திராஷ்டமம்')
		};
	}

	function isSunday(day) {
		return new Date(day.date + 'T12:00:00Z').getUTCDay() === 0;
	}

	function mainRowHtml(day, markSpecialDays) {
		var date = dayLabel(day);
		var dateParts = tamilDateParts(day.tamilDate);
		var dateLines = [
			lineHtml(date, '', 'monthly-pdf-date-primary', 8),
			lineHtml(dateParts.monthDay, '', 'monthly-pdf-date-secondary', 7)
		];
		var detailLabels = dailyDetailLabels();
		var rowClasses = 'monthly-pdf-row' + (isSunday(day) ? ' is-sunday' : '');
		var isSpecial = markSpecialDays && /amavasya|amavasyai|pournami|poornima|ekadashi/i.test(day.thithi.current.name);
		if (isSpecial) rowClasses += ' is-special';
		if (dateParts.year) {
			dateLines.push(lineHtml(dateParts.year, '', 'monthly-pdf-date-tertiary', 7));
		}

		return '<div class="' + rowClasses + '" style="' + gridStyle(LAYOUT.mainColumns) + 'height:' + LAYOUT.mainRowHeight + 'mm">' +
			cellHtml(dateLines, 'monthly-pdf-date-cell') +
			cellHtml([
				lineHtml(day.star.current.name, timeFromIso(day.star.current, day.date), '', 8),
				lineHtml(nextLine(day.star.next, day.date), '', 'monthly-pdf-next', 7)
			]) +
			cellHtml([
				lineHtml(abbreviatedThithi(day.thithi.current.name), timeFromIso(day.thithi.current, day.date), '', 8),
				lineHtml(nextLine(day.thithi.next, day.date, true), '', 'monthly-pdf-next', 7)
			]) +
			cellHtml([
				lineHtml(day.karanam.current.name, '', '', 8),
				lineHtml((window.IS_ENGLISH === false ? 'வரை ' : 'till ') + timeFromIso(day.karanam.current, day.date), '', 'monthly-pdf-secondary-line', 7)
			]) +
			cellHtml([
				lineHtml(day.yogam.current.name, timeFromIso(day.yogam.current, day.date), '', 8),
				lineHtml(nextLine(day.yogam.next, day.date), '', 'monthly-pdf-next', 7)
			]) +
			cellHtml([
				lineHtml(formatRange(day.rahuKaalam), '', 'monthly-pdf-avoid', 7),
				lineHtml(formatRange(day.emaKantam), '', 'monthly-pdf-avoid', 7)
			]) +
			cellHtml([
				lineHtml(formatRange(day.kuligai), '', 'monthly-pdf-avoid', 7),
				lineHtml(formatRange(day.abhijit), '', 'monthly-pdf-favourable', 7)
			]) +
			cellHtml([
				detailRowHtml([
					detailFieldHtml(detailLabels.sunrise, format24Hour(day.sunrise)),
					detailFieldHtml(detailLabels.sunset, format24Hour(day.sunset))
				]),
				detailRowHtml([
					detailFieldHtml(detailLabels.nethram, day.nethram),
					detailFieldHtml(detailLabels.jeevan, day.jeevan)
				]),
				detailRowHtml([
					detailFieldPairHtml(
						detailLabels.direction,
						day.nakshatraDirection,
						detailLabels.rasi,
						day.rasi
					)
				], 'wide'),
				detailRowHtml([
					kariNaalFieldHtml(detailLabels.kariNaal, day.kariNaal),
					thaniyaNaalFieldHtml(detailLabels.thaniyaNaal, day.thaniyaNaal)
				], 'status-pair'),
				detailRowHtml([
					detailFieldHtml(detailLabels.chandraashtamam, day.chandraashtamam)
				], 'wide'),
				detailRowHtml([
					detailFieldHtml(detailLabels.thithiSoonyam, day.thithiSoonyam)
				], 'wide'),
				detailRowHtml([
					detailFieldHtml(detailLabels.amirthathiYogam, day.amirthathiYogam)
				], 'wide')
			], 'monthly-pdf-details-cell') +
			'</div>';
	}

	function headings() {
		var english = window.IS_ENGLISH !== false;
		return {
			main: [
				window.L_DATE || (english ? 'Date' : 'தேதி'),
				window.L_NAKSHATRA || 'Star',
				window.L_TITHI || 'Thithi',
				window.L_KARANAM || 'Karanam',
				window.L_YOGA || 'Yogam',
				english ? 'Rahu / Ema' : 'ராகு / எமகண்டம்',
				english ? 'Kuligai / Abhijit' : 'குளிகை / அபிஜித்',
				english ? 'Additional details' : 'கூடுதல் விவரங்கள்'
			]
		};
	}

	function tableHeaderHtml(values) {
		return '<div class="monthly-pdf-table-header" style="' + gridStyle(LAYOUT.mainColumns) + '">' + values.map(function(value) {
			return '<div class="monthly-pdf-header-cell">' +
				'<span class="monthly-pdf-header-text" data-base-font="8">' + escapeHtml(value) + '</span></div>';
		}).join('') + '</div>';
	}

	function pageHeaderHtml(title, subtitle, place, timeZone) {
		return '<header class="monthly-pdf-page-header">' +
			'<div class="monthly-pdf-brand"><strong>PNK <span>ASTRO</span></strong><small>DSJV</small></div>' +
			'<div class="monthly-pdf-heading"><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(subtitle) + '</small></div>' +
			'<div class="monthly-pdf-location"><small>' + escapeHtml(window.L_PLACE || 'Place') + '</small>' +
			'<strong>' + escapeHtml(place || '-') + '</strong><small>' + escapeHtml(timeZone || '') + '</small></div>' +
			'</header>';
	}

	function legendText() {
		return window.IS_ENGLISH === false
			? 'சாய்வு = தவிர்க்கும் நேரம் (ராகு, எமகண்டம், குளிகை) | தடித்த பெட்டி = அபிஜித் | > = அடுத்தது | +1 = நள்ளிரவுக்குப் பின் | கூடுதல் விவரங்களில் அமிர்தாதி யோகம் / சந்திராஷ்டமம்'
			: 'Italic = avoid (Rahu, Ema, Kuligai) | Bold boxed = Abhijit | > = next | +1 = after midnight | Additional details include Amirthathi yogam / Chandraashtamam';
	}

	function pageFooterHtml(page, totalPages) {
		var pageNumber = window.IS_ENGLISH === false
			? 'பக்கம் ' + page + ' / ' + totalPages
			: 'Page ' + page + ' of ' + totalPages;
		return '<footer class="monthly-pdf-page-footer">' +
			'<span class="monthly-pdf-legend" data-base-font="7">' + escapeHtml(legendText()) + '</span>' +
			'<span class="monthly-pdf-page-number">' + escapeHtml(pageNumber) + '</span>' +
			'</footer>';
	}

	function pageHtml(days, pageNumber, totalPages, info, headers, markSpecialDays, isFirst) {
		return '<section class="monthly-pdf-page' + (isFirst ? ' monthly-pdf-page--first' : '') + '">' +
			pageHeaderHtml(info.title, info.month, info.place, info.timezone) +
			'<div class="monthly-pdf-table monthly-pdf-main-table">' +
			tableHeaderHtml(headers.main) +
			days.map(function(day) { return mainRowHtml(day, markSpecialDays); }).join('') +
			'</div>' + pageFooterHtml(pageNumber, totalPages) + '</section>';
	}

	function monthlyObservances(detailsByDate) {
		var found = [];
		var seen = {};
		Object.keys(detailsByDate || {}).sort().forEach(function(dateKey) {
			var extension = detailsByDate[dateKey] && detailsByDate[dateKey].extension;
			if (!extension || !Array.isArray(extension.month_festivals)) return;
			extension.month_festivals.forEach(function(festival) {
				var key = String(festival.date || '') + '|' + String(festival.name || '');
				if (!festival.name || seen[key]) return;
				seen[key] = true;
				found.push(festival);
			});
		});
		found.sort(function(left, right) {
			if (String(left.date) === String(right.date)) {
				return String(left.name).localeCompare(String(right.name));
			}
			return String(left.date).localeCompare(String(right.date));
		});
		return found;
	}

	async function fetchMonthlyObservances(month, year) {
		if (typeof MONTHLY_PLACE !== 'string' || !MONTHLY_PLACE.trim()) return [];
		var date = year + '-' + pad(month) + '-01';
		var params = new URLSearchParams({
			format: 'json',
			month_festivals_only: '1',
			place: MONTHLY_PLACE,
			date: date,
			time: '06:00:00',
			lang: typeof IS_ENGLISH !== 'undefined' && IS_ENGLISH ? 'english' : 'tamil'
		});
		try {
			var response = await fetch('new_panchang_api.php?' + params.toString(), {
				credentials: 'same-origin',
				headers: { 'X-Requested-With': 'XMLHttpRequest' }
			});
			var data = await response.json();
			if (!response.ok || data.error) return [];
			return Array.isArray(data.month_festivals) ? data.month_festivals : [];
		} catch (error) {
			console.error('Unable to load monthly observances for PDF.', error);
			return [];
		}
	}

	function observancePageHtml(observances, pageNumber, totalPages, info) {
		var english = window.IS_ENGLISH !== false;
		var title = english ? 'Festivals and observances' : 'விழாக்களும் விரத நாட்களும்';
		var noObservances = english
			? 'No festivals or observances are listed for this month.'
			: 'இந்த மாதத்திற்கு விழாக்கள் அல்லது விரதங்கள் பட்டியலிடப்படவில்லை.';
		var listHtml = observances.length
			? observances.map(function(festival) {
				var date = festival.date_display || festival.date || '';
				var copy = '<div class="monthly-pdf-observance-copy">' +
					'<strong>' + escapeHtml(festival.name || '-') + '</strong>';
				if (festival.importance) {
					copy += '<span class="monthly-pdf-observance-importance">' + escapeHtml(festival.importance) + '</span>';
				}
				if (festival.note) {
					copy += '<small>' + escapeHtml(festival.note) + '</small>';
				}
				copy += '</div>';
				return '<article class="monthly-pdf-observance-item">' +
					'<time>' + escapeHtml(date) + '</time>' + copy + '</article>';
			}).join('')
			: '<div class="monthly-pdf-observance-empty">' + escapeHtml(noObservances) + '</div>';

		return '<section class="monthly-pdf-page monthly-pdf-observance-page">' +
			pageHeaderHtml(info.title, info.month, info.place, info.timezone) +
			'<div class="monthly-pdf-observance-content">' +
			'<h2>' + escapeHtml(title) + '</h2>' +
			'<div class="monthly-pdf-observance-list">' + listHtml + '</div>' +
			'</div>' + pageFooterHtml(pageNumber, totalPages) + '</section>';
	}

	function fitText(element) {
		var baseSize = Number(element.getAttribute('data-base-font')) || 7;
		var fontSize = baseSize;
		element.style.fontSize = fontSize + 'pt';

		while (element.scrollWidth > element.clientWidth + 1 && fontSize > LAYOUT.minFontSize) {
			fontSize = Math.max(LAYOUT.minFontSize, Math.round((fontSize - 0.25) * 100) / 100);
			element.style.fontSize = fontSize + 'pt';
		}

		if (element.scrollWidth <= element.clientWidth + 1) return;
		var fullText = element.textContent;
		var characters = Array.from(fullText);
		while (characters.length > 1 && element.scrollWidth > element.clientWidth + 1) {
			characters.pop();
			element.textContent = characters.join('') + '...';
		}
	}

	function applyFitText(container) {
		Array.prototype.forEach.call(container.querySelectorAll('.monthly-pdf-line, .monthly-pdf-header-text, .monthly-pdf-legend'), fitText);
	}

	function getPageInfo() {
		var title = document.querySelector('.monthly-panchang-title h1');
		var month = document.querySelector('.monthly-panchang-title p');
		var place = document.querySelector('.monthly-panchang-location strong');
		var zone = document.querySelector('.monthly-panchang-location small');
		return {
			title: title ? title.textContent.trim() : 'Detailed Monthly Panchang',
			month: month ? month.textContent.trim() : '',
			place: place ? place.textContent.trim() : '',
			timezone: zone ? zone.textContent.trim() : window.timezone || ''
		};
	}

	async function renderDetailedMonthlyPanchang(month, year, detailsByDate, options) {
		var container = document.getElementById('panchangContainer');
		if (!container) throw new Error('Monthly Panchang report container is missing.');

		var settings = options || {};
		var days = collectDays(month, year, detailsByDate);
		var chunks = chunkBalanced(days);
		var info = getPageInfo();
		var labels = headings();
		var observances = await fetchMonthlyObservances(month, year);
		if (!observances.length) {
			observances = monthlyObservances(detailsByDate);
		}
		var totalPages = chunks.length + 1;
		var pages = chunks.map(function(rows, index) {
			return pageHtml(rows, index + 1, totalPages, info, labels, settings.markSpecialDays === true, index === 0);
		});
		pages.push(observancePageHtml(observances, totalPages, totalPages, info));
		container.innerHTML = '<div class="monthly-pdf-report' + (window.IS_ENGLISH === false ? ' is-tamil' : '') + '">' + pages.join('') + '</div>';

		if (document.fonts && document.fonts.ready) await document.fonts.ready;
		applyFitText(container);
		window.monthlyPanchangPdfDays = days;
		window.monthlyPanchangPdfOptions = {
			printMode: settings.printMode === 'bw' ? 'bw' : 'color',
			markSpecialDays: settings.markSpecialDays === true
		};
		return true;
	}

	window.MonthlyPanchangPdfHelpers = {
		formatTime: formatTime,
		formatRange: formatRange,
		format24Hour: format24Hour,
		shortTamilDate: shortTamilDate,
		tamilDateParts: tamilDateParts,
		chunkBalanced: chunkBalanced,
		timeFromIso: timeFromIso
	};
	window.renderDetailedMonthlyPanchang = renderDetailedMonthlyPanchang;
})(window);
