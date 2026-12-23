(function() {
	'use strict';

	var boot = window.panchaPakshiBoot || {};
	var labels = boot.text || {};
	var reference = null;
	var referencePromise = null;
	var latestRequest = 0;
	var activeYama = null;
	var activePeriod = 'DAY';
	var lastResult = null;
	var lastDayPayload = null;
	var currentScreen = boot.initialScreen || 'now';
	var pendingBird = null;
	var birdPaksha = 'WAXING';
	var sections = boot.sections || {};
	var lastScreenOfSection = {};
	var nameSound = null;
	var WEEKDAYS = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];
	var PAKSHAS = ['WAXING', 'WANING'];

	function element(id) {
		return document.getElementById(id);
	}

	function setText(node, value) {
		if (node) node.textContent = value == null ? '' : String(value);
	}

	function scrollBehavior() {
		return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
	}

	function activityName(code) {
		return reference && reference.activityLabels && reference.activityLabels[code]
			? reference.activityLabels[code][boot.locale] || code
			: code;
	}

	function otherActivityName(code) {
		var otherLocale = boot.locale === 'ta' ? 'en' : 'ta';
		return reference && reference.activityLabels && reference.activityLabels[code]
			? reference.activityLabels[code][otherLocale] || code
			: code;
	}

	function birdName(code) {
		return reference && reference.birdLabels && reference.birdLabels[code]
			? reference.birdLabels[code][boot.locale] || code
			: code;
	}

	function dateTime(value) {
		var date = new Date(value);
		if (isNaN(date.getTime())) return value;
		return date.toLocaleTimeString(boot.locale === 'ta' ? 'ta-IN' : 'en-US', {
			hour: '2-digit',
			minute: '2-digit',
			hour12: false,
			timeZone: (lastResult && lastResult.timezone) || undefined
		});
	}

	function relationName(relation) {
		var relationLabels = {
			SELF: labels.self,
			FRIEND: labels.friend,
			ENEMY: labels.enemy,
			NEUTRAL: labels.neutral
		};
		return relationLabels[relation] || relation;
	}

	function contextName(context) {
		var parts = (context || '').split('_');
		var paksha = parts[0] === 'WAXING' ? labels.waxing : labels.waning;
		var period = parts[1] === 'DAY' ? labels.day : labels.night;
		return paksha + ' · ' + period;
	}

	function weekdayName(weekday) {
		return labels.weekdayNames && labels.weekdayNames[weekday] ? labels.weekdayNames[weekday] : weekday;
	}

	function requestJson(url, options) {
		return fetch(url, options).then(function(response) {
			return response.json().then(function(payload) {
				if (!response.ok) throw new Error(payload.error || 'Request failed.');
				return payload;
			});
		});
	}

	function showError(message) {
		var error = element('pp-error');
		if (!error) return;
		error.hidden = !message;
		setText(error, message || '');
		if (message) {
			var configPanel = element('pp-config-panel');
			if (configPanel) {
				configPanel.open = true;
				syncConfigPanel();
			}
			error.scrollIntoView({ behavior: scrollBehavior(), block: 'center' });
		}
	}

	function clearNode(node) {
		while (node && node.firstChild) node.removeChild(node.firstChild);
	}

	function timeRange(start, end) {
		return dateTime(start) + '–' + dateTime(end);
	}

	function guidanceFor(code) {
		return labels.guidance && labels.guidance[code] ? labels.guidance[code] : null;
	}

	function verdictChip(code) {
		var info = guidanceFor(code);
		if (!info) return null;
		var chip = document.createElement('span');
		chip.className = 'pp-verdict pp-verdict-' + info.level;
		chip.textContent = info.verdict;
		return chip;
	}

	function renderNowGuidance(result) {
		var box = element('pp-now-verdict');
		if (!box) return;
		var sub = guidanceFor(result.current.subActivity);
		var main = guidanceFor(result.current.mainActivity);
		box.hidden = !sub;
		if (!sub) return;
		var chip = element('pp-now-verdict-chip');
		chip.className = 'pp-verdict pp-verdict-' + (result.isBirthBirdDying ? 1 : sub.level);
		chip.textContent = labels.nowVerdictLabel + ': ' + (result.isBirthBirdDying ? labels.paduVerdict : sub.verdict);
		// Never show "start important work" on a padu day, however strong the activity is.
		setText(element('pp-now-advice'), result.isBirthBirdDying
			? labels.paduAdvice + ' ' + activityName(result.current.subActivity) + '.'
			: sub.advice);
		setText(element('pp-now-whole'), main ? labels.wholeYamaLabel + ': ' + main.verdict : '');
	}

	function renderAudit(result) {
		setText(element('pp-ruling-bird'), birdName(result.rulingBird));
		setText(element('pp-dying-bird'), birdName(result.dyingBird));
		setText(element('pp-now-birth-bird'), birdName(result.birthBird));
		setText(element('pp-bird-relation'), relationName(result.relationToRulingBird));
		if (result.rulingBirdCancelled) {
			setText(element('pp-ruling-bird'), birdName(result.rulingBird) + ' · ' + labels.cancelledShort);
		}
		element('pp-cancelled-note').hidden = !result.rulingBirdCancelled;
		element('pp-padu-banner').hidden = !result.isBirthBirdDying;
		element('pp-authority-banner').hidden = result.rulingBird !== result.birthBird || result.rulingBirdCancelled;
		element('pp-manual-notice').hidden = result.birthBirdSource !== 'MANUAL';
		setText(element('pp-manual-notice-bird'), birdName(result.birthBird));
		var direction = element('pp-now-direction');
		var facing = directionText(result.birthBird, result.context.slice(0, result.context.indexOf('_')), result.current.subActivity);
		direction.hidden = !facing;
		setText(direction, facing ? labels.directionNow + ': ' + facing : '');
	}

	function book() {
		return (reference && reference.book) || null;
	}

	function localText(value) {
		return value ? value[boot.locale] || value.en || '' : '';
	}

	function make(tag, className, text) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text != null) node.textContent = String(text);
		return node;
	}

	function directionText(bird, paksha, activity) {
		var data = book();
		if (!data || !data.directions[paksha] || !data.directions[paksha][bird]) return '';
		var codes = data.directions[paksha][bird][activity] || [];
		var names = codes.map(function(code) { return localText(data.directionLabels[code]); });
		if (names.length < 2) return names.join('');
		return names.join(' ' + labels.or + ' ') + ' (' + labels.directionUnclear + ')';
	}

	function contains(range, moment) {
		var at = new Date(moment).getTime();
		return at >= new Date(range.start).getTime() && at < new Date(range.end).getTime();
	}

	function overlaps(first, second) {
		return new Date(first.start) < new Date(second.end) && new Date(first.end) > new Date(second.start);
	}

	function checkRow(name, value, note, tone) {
		var row = make('div', 'pp-check-row' + (tone ? ' is-' + tone : ''));
		row.appendChild(make('span', '', name));
		row.appendChild(make('strong', '', value));
		if (note) row.appendChild(make('small', '', note));
		return row;
	}

	function renderChecks(result) {
		var list = element('pp-check-list');
		clearNode(list);
		var daily = result.daily;
		if (!daily) return;
		if (daily.periods) {
			[['rahu', labels.avoidThen, 'bad'], ['yamagandam', labels.avoidThen, 'bad'], ['kuligai', labels.kuligaiNote, 'good']].forEach(function(item) {
				var period = daily.periods[item[0]];
				var running = contains(period, result.evaluatedAt);
				list.appendChild(checkRow(labels[item[0]], timeRange(period.start, period.end),
					(running ? labels.runningNow + ' · ' : '') + item[1], running ? item[2] : ''));
			});
		}
		var gowri = daily.gowri.filter(function(segment) { return contains(segment, result.evaluatedAt); })[0];
		if (gowri) {
			list.appendChild(checkRow(labels.gowriNow, labels.gowriNames[gowri.name] || gowri.name,
				timeRange(gowri.start, gowri.end) + ' · ' + (gowri.quality === 'good' ? labels.qualityGood : labels.qualityBad), gowri.quality));
		}
		list.appendChild(checkRow(labels.moonStar, starName(daily.moonStar.number), '', ''));
		if (daily.tara) {
			list.appendChild(checkRow(labels.tara, labels.taraNames[daily.tara.tara_no], taraQuality(daily.tara), daily.tara.tara_no === 1 ? '' : daily.tara.quality));
		}
		if (daily.chandra) {
			var moonText = daily.chandra.quality === 'good' ? labels.chandraGood
				: (daily.chandra.position === 8 ? labels.chandraAshtama
					: (daily.chandra.quality === 'bad' ? labels.qualityBad : labels.chandraOrdinary));
			list.appendChild(checkRow(labels.chandra, String(daily.chandra.position), moonText,
				daily.chandra.quality === 'neutral' ? '' : daily.chandra.quality));
		}
	}

	function taraQuality(tara) {
		if (tara.tara_no === 1) return labels.qualityMixed;
		return tara.quality === 'good' ? labels.qualityGood : labels.qualityBad;
	}

	function starRow(number) {
		return (reference && reference.birthBirdByNakshatra || []).filter(function(row) { return row.number === number; })[0];
	}

	function starName(number) {
		var row = starRow(number);
		if (!row) return String(number);
		if (boot.locale === 'ta') return row.ta;
		return row.code.toLowerCase().split('_').map(function(word) { return word.charAt(0).toUpperCase() + word.slice(1); }).join(' ');
	}

	function renderBestTimes(result) {
		var daily = result.daily;
		var list = element('pp-best-list');
		clearNode(list);
		if (!daily) return;
		setText(element('pp-best-date'), result.vedicDate + ' · ' + weekdayName(result.weekday) + ' · ' + birdName(result.birthBird));
		element('pp-best-padu').hidden = !result.isBirthBirdDying;
		var now = new Date(result.evaluatedAt).getTime();
		var earlier = element('pp-best-earlier');
		var earlierList = element('pp-best-earlier-list');
		clearNode(earlierList);
		var upcoming = 0;
		daily.windows.forEach(function(windowTime) {
			var past = new Date(windowTime.end).getTime() <= now;
			var clashes = [['rahu', labels.clashRahu], ['yamagandam', labels.clashYama]].filter(function(pair) {
				return daily.periods && overlaps(windowTime, daily.periods[pair[0]]);
			}).map(function(pair) { return pair[1]; });
			var item = make('li', 'pp-time ' + (clashes.length ? 'is-bad' : 'is-good')
				+ (past ? ' is-past' : '') + (contains(windowTime, result.evaluatedAt) ? ' is-current' : ''));
			item.appendChild(make('time', '', timeRange(windowTime.start, windowTime.end)));
			item.appendChild(make('span', 'pp-time-what', (windowTime.half === 'DAY' ? labels.day : labels.night) + ' · '
				+ activityName(windowTime.main) + ' / ' + activityName(windowTime.sub)));
			item.appendChild(make('span', 'pp-tag ' + (clashes.length ? 'is-bad' : (windowTime.grade === 'BEST' ? 'is-best' : 'is-good')),
				clashes.length ? labels.avoidTag : (windowTime.grade === 'BEST' ? labels.bestGrade : labels.goodGrade)));
			var notes = contains(windowTime, result.evaluatedAt) ? [labels.runningNow].concat(clashes) : clashes;
			if (notes.length) item.appendChild(make('small', clashes.length ? 'is-clash' : '', notes.join(' · ')));
			if (past) {
				earlierList.appendChild(item);
			} else {
				list.appendChild(item);
				upcoming++;
			}
		});
		// Times already over are folded away so the next usable one is on top.
		earlier.hidden = !earlierList.children.length;
		setText(element('pp-best-earlier-count'), labels.earlierTimes + ' (' + earlierList.children.length + ')');
		if (!upcoming) list.appendChild(make('li', 'pp-time', daily.windows.length ? labels.noMoreBest : labels.noBest));
		setText(element('pp-avoid-line'), daily.periods ? labels.avoidThen + ': '
			+ labels.rahu + ' ' + timeRange(daily.periods.rahu.start, daily.periods.rahu.end) + ' · '
			+ labels.yamagandam + ' ' + timeRange(daily.periods.yamagandam.start, daily.periods.yamagandam.end) : '');
	}

	function renderGowri(result) {
		var box = element('pp-gowri');
		clearNode(box);
		if (!result.daily) return;
		['DAY', 'NIGHT'].forEach(function(half) {
			var group = make('div', 'pp-gowri-half');
			group.appendChild(make('h3', '', half === 'DAY' ? labels.day : labels.night));
			result.daily.gowri.filter(function(segment) { return segment.half === half; }).forEach(function(segment) {
				var row = make('div', 'pp-gowri-row is-' + segment.quality + (contains(segment, result.evaluatedAt) ? ' is-current' : ''));
				row.appendChild(make('time', '', timeRange(segment.start, segment.end)));
				var gowriName = make('strong', '', labels.gowriNames[segment.name] || segment.name);
				if (contains(segment, result.evaluatedAt)) {
					gowriName.appendChild(make('span', 'pp-now-badge', labels.screenNow));
					row.setAttribute('aria-current', 'time');
				}
				row.appendChild(gowriName);
				row.appendChild(make('span', 'pp-tag ' + (segment.quality === 'good' ? 'is-best' : 'is-bad'),
					segment.quality === 'good' ? labels.qualityGood : labels.qualityBad));
				group.appendChild(row);
			});
			box.appendChild(group);
		});
	}

	function renderWeek(result) {
		var list = element('pp-week-list');
		clearNode(list);
		element('pp-week-empty').hidden = !!result.daily;
		if (!result.daily) return;
		result.daily.week.forEach(function(day) {
			var tone = day.isPadu ? 'is-bad' : (day.isRulingDay || day.isRulingNight ? 'is-good' : '');
			var item = make('li', 'pp-week-day ' + tone);
			item.appendChild(make('strong', '', weekdayName(day.weekday)));
			item.appendChild(make('time', '', day.date));
			var verdict = day.isPadu ? labels.weekPadu
				: (day.isRulingDay && day.isRulingNight ? labels.weekPowerBoth
					: (day.isRulingDay ? labels.weekPowerDay : (day.isRulingNight ? labels.weekPowerNight : labels.weekNormal)));
			item.appendChild(make('span', 'pp-week-verdict', verdict));
			var detail = day.paksha === 'WAXING' ? labels.waxing : labels.waning;
			if (day.tara) detail += ' · ' + labels.taraNames[day.tara.tara_no] + ' (' + taraQuality(day.tara) + ')';
			item.appendChild(make('small', '', detail));
			list.appendChild(item);
		});
	}

	function weekdaysWhere(table, bird) {
		return WEEKDAYS.filter(function(day) { return table[day] === bird; });
	}

	function dayRow(title, names, tone) {
		var row = make('div', 'pp-days-row' + (tone ? ' is-' + tone : ''));
		row.appendChild(make('span', '', title));
		row.appendChild(make('strong', '', names.length ? names.join(', ') : labels.noneDay));
		return row;
	}

	function renderDays(bird) {
		var box = element('pp-days');
		clearNode(box);
		PAKSHAS.forEach(function(paksha) {
			var card = make('section', 'pp-card');
			card.appendChild(make('h3', '', paksha === 'WAXING' ? labels.waxing : labels.waning));
			var padu = weekdaysWhere(reference.dyingBird[paksha], bird);
			card.appendChild(dayRow(labels.paduDays, padu.map(weekdayName), 'bad'));
			[['DAY', labels.powerByDay], ['NIGHT', labels.powerByNight]].forEach(function(half) {
				var names = weekdaysWhere(reference.rulingBird[paksha + '_' + half[0]], bird).map(function(day) {
					return weekdayName(day) + (padu.indexOf(day) >= 0 ? ' – ' + labels.cancelledShort : '');
				});
				card.appendChild(dayRow(half[1], names, 'good'));
			});
			box.appendChild(card);
		});
	}

	function factList(target, profile, keys) {
		var list = element(target);
		clearNode(list);
		keys.forEach(function(key) {
			list.appendChild(make('dt', '', labels.factLabels[key]));
			list.appendChild(make('dd', '', localText(profile[key])));
		});
	}

	function renderFacts(bird) {
		var profile = book().profiles[bird];
		factList('pp-bird-facts', profile, ['deity', 'colour', 'direction', 'element', 'metal', 'tree', 'taste', 'months']);
		factList('pp-bird-facts-more', profile, ['tithis', 'lagna', 'body', 'chakra', 'gender', 'shape', 'landscape']);
		var table = element('pp-directions-table');
		clearNode(table);
		var head = make('tr');
		head.appendChild(make('th', '', labels.activityWord));
		head.appendChild(make('th', '', labels.waxing));
		head.appendChild(make('th', '', labels.waning));
		table.appendChild(head);
		['ARASU', 'OON', 'NADAI', 'THUYIL', 'SAAVU'].forEach(function(activity) {
			var row = make('tr');
			row.appendChild(make('th', '', activityName(activity)));
			PAKSHAS.forEach(function(paksha) {
				row.appendChild(make('td', '', directionText(bird, paksha, activity)));
			});
			table.appendChild(row);
		});
	}

	function relationBetween(paksha, mine, theirs) {
		if (mine === theirs) return 'SELF';
		var relation = reference.relations[paksha][mine];
		if (relation.friends.indexOf(theirs) >= 0) return 'FRIEND';
		if (relation.enemies.indexOf(theirs) >= 0) return 'ENEMY';
		return 'NEUTRAL';
	}

	function renderMatch() {
		var box = element('pp-match-result');
		if (!box || !reference) return;
		clearNode(box);
		var number = Number(element('pp-partner-star').value);
		var row = number ? starRow(number) : null;
		if (!row) return;
		var mine = currentBird();
		var theirs = row[element('pp-partner-paksha').value];
		var relations = PAKSHAS.map(function(paksha) { return relationBetween(paksha, mine, theirs); });
		var tone = 'good';
		var verdict = labels.matchFriend;
		if (mine === theirs) {
			verdict = labels.matchSame;
		} else if (relations[0] === 'ENEMY' && relations[1] === 'ENEMY') {
			tone = 'bad';
			verdict = labels.matchEnemy;
		} else if (relations.indexOf('ENEMY') >= 0) {
			tone = 'mixed';
			verdict = labels.matchMixed;
		} else if (relations.indexOf('FRIEND') < 0) {
			verdict = labels.matchNeutral;
		}
		var pair = make('div', 'pp-match-pair');
		pair.appendChild(checkRow(labels.yourBird, birdName(mine), '', ''));
		pair.appendChild(checkRow(labels.partnerBird, birdName(theirs), '', ''));
		PAKSHAS.forEach(function(paksha, index) {
			pair.appendChild(checkRow(paksha === 'WAXING' ? labels.waxing : labels.waning, relationName(relations[index]), '',
				relations[index] === 'ENEMY' ? 'bad' : (relations[index] === 'NEUTRAL' ? '' : 'good')));
		});
		box.appendChild(pair);
		box.appendChild(make('p', 'pp-banner is-' + tone, verdict));
	}

	function renderWorship(bird) {
		var box = element('pp-worship');
		clearNode(box);
		var data = book();
		var profile = data.profiles[bird];

		var temple = make('section', 'pp-card');
		temple.appendChild(make('h3', '', labels.yourTemple));
		temple.appendChild(make('p', 'pp-lead', localText(profile.temple)));
		temple.appendChild(make('p', '', labels.factLabels.deity + ': ' + localText(profile.deity)));
		temple.appendChild(make('p', '', labels.factLabels.colour + ': ' + localText(profile.colour)));
		box.appendChild(temple);

		var herbs = make('section', 'pp-card');
		herbs.appendChild(make('h3', '', labels.herbsTitle));
		var grid = make('div', 'pp-worship-grid');
		PAKSHAS.forEach(function(paksha) {
			var side = profile[paksha.toLowerCase()];
			var group = make('div');
			group.appendChild(make('h4', '', paksha === 'WAXING' ? labels.waxing : labels.waning));
			var list = make('dl', 'pp-facts');
			[[labels.factLabels.deity, side.deity], [labels.herb, side.herb], [labels.yantra, side.yantra], [labels.curseHerb, side.curseHerb]].forEach(function(fact) {
				list.appendChild(make('dt', '', fact[0]));
				list.appendChild(make('dd', '', localText(fact[1])));
			});
			group.appendChild(list);
			grid.appendChild(group);
		});
		herbs.appendChild(grid);
		box.appendChild(herbs);

		var mantra = make('section', 'pp-card');
		mantra.appendChild(make('h3', '', labels.mantraTitle));
		var mantras = make('dl', 'pp-facts');
		Object.keys(data.mantras).forEach(function(context) {
			mantras.appendChild(make('dt', '', contextName(context)));
			mantras.appendChild(make('dd', '', data.mantras[context]));
		});
		mantra.appendChild(mantras);
		box.appendChild(mantra);
	}

	function renderStarTable() {
		var table = element('pp-star-table');
		if (!table || !reference) return;
		clearNode(table);
		var mine = lastResult && lastResult.birthNakshatra;
		var head = make('tr');
		head.appendChild(make('th', '', labels.starWord));
		head.appendChild(make('th', '', labels.waxing));
		head.appendChild(make('th', '', labels.waning));
		table.appendChild(head);
		reference.birthBirdByNakshatra.forEach(function(star) {
			var row = make('tr', mine && mine.number === star.number ? 'is-current' : '');
			row.appendChild(make('th', '', starName(star.number)));
			PAKSHAS.forEach(function(paksha) {
				var cell = make('td', mine && mine.number === star.number && mine.birthPaksha === paksha ? 'is-mine' : '', birdName(star[paksha]));
				row.appendChild(cell);
			});
			table.appendChild(row);
		});
	}

	/* The vowel sound of a Tamil name's first syllable, as one of the book's five groups. */
	function firstSound(name) {
		var text = String(name || '').trim().normalize('NFC');
		var vowels = { 'அ': 'அ', 'ஆ': 'அ', 'இ': 'இ', 'ஈ': 'இ', 'உ': 'உ', 'ஊ': 'உ', 'எ': 'எ', 'ஏ': 'எ', 'ஒ': 'ஒ', 'ஓ': 'ஒ', 'ஐ': '', 'ஔ': '' };
		var signs = { 'ா': 'அ', 'ி': 'இ', 'ீ': 'இ', 'ு': 'உ', 'ூ': 'உ', 'ெ': 'எ', 'ே': 'எ', 'ொ': 'ஒ', 'ோ': 'ஒ', 'ை': '', 'ௌ': '' };
		for (var i = 0; i < text.length; i++) {
			var letter = text.charAt(i);
			if (vowels.hasOwnProperty(letter)) return vowels[letter];
			if (letter >= 'க' && letter <= 'ஹ') {
				var next = text.charAt(i + 1);
				if (next === '்') { i++; continue; }
				return signs.hasOwnProperty(next) ? signs[next] : 'அ';
			}
			return null;
		}
		return null;
	}

	function renderNameResult() {
		var box = element('pp-name-result');
		if (!box || !reference) return;
		clearNode(box);
		var typed = element('pp-name-input').value.trim();
		var sound = nameSound || (typed ? firstSound(typed) : null);
		Array.prototype.forEach.call(document.querySelectorAll('[data-pp-sound]'), function(button) {
			button.setAttribute('aria-pressed', button.getAttribute('data-pp-sound') === sound ? 'true' : 'false');
		});
		if (sound === '') {
			box.appendChild(make('p', 'pp-banner is-mixed', labels.soundNotListed));
			return;
		}
		var birds = sound ? reference.letterBirds[sound] : null;
		if (!birds) return;
		var pair = make('div', 'pp-match-pair');
		PAKSHAS.forEach(function(paksha) {
			var row = checkRow(paksha === 'WAXING' ? labels.waxing : labels.waning, birdName(birds[paksha]), '', '');
			var use = make('button', 'pp-link', paksha === 'WAXING' ? labels.useWaxing : labels.useWaning);
			use.type = 'button';
			use.addEventListener('click', function() {
				pendingBird = birds[paksha];
				renderBirdScreen();
				setScreen('birds');
			});
			row.appendChild(use);
			pair.appendChild(row);
		});
		box.appendChild(pair);
	}

	function renderBookStatic() {
		var data = book();
		if (!data) return;
		[['pp-book-rules', data.rules], ['pp-marriage-rules', data.marriageRules]].forEach(function(group) {
			var list = element(group[0]);
			clearNode(list);
			group[1].forEach(function(rule) { list.appendChild(make('li', '', localText(rule))); });
		});
		setText(element('pp-book-source'), localText(data.source));
		var select = element('pp-partner-star');
		if (select.options.length < 2) {
			reference.birthBirdByNakshatra.forEach(function(star) {
				var option = make('option', '', starName(star.number));
				option.value = String(star.number);
				select.appendChild(option);
			});
		}
		renderStarTable();
		renderNameResult();
	}

	function durationMinutes(start, end) {
		var minutes = Math.round((new Date(end).getTime() - new Date(start).getTime()) / 60000);
		return isFinite(minutes) && minutes > 0 ? minutes : 0;
	}

	function renderCurrentSequence(result) {
		var bars = element('pp-now-sequence-bars');
		var list = element('pp-now-subperiod-list');
		clearNode(bars);
		clearNode(list);
		(result.yamaTimeline || []).forEach(function(subPeriod) {
			var duration = durationMinutes(subPeriod.start, subPeriod.end);
			var bar = document.createElement('span');
			bar.className = 'pp-sequence-bar pp-activity-' + subPeriod.activity.toLowerCase();
			bar.style.flexGrow = String(duration);
			bars.appendChild(bar);

			var item = document.createElement('div');
			item.className = 'pp-sequence-item pp-activity-' + subPeriod.activity.toLowerCase();
			if (subPeriod.activity === result.current.subActivity
				&& subPeriod.start === result.current.subStart
				&& subPeriod.end === result.current.subEnd) {
				item.classList.add('is-current');
			}
			var name = document.createElement('strong');
			name.textContent = activityName(subPeriod.activity);
			var length = document.createElement('span');
			length.textContent = duration + ' ' + labels.minutes;
			var range = document.createElement('time');
			range.textContent = timeRange(subPeriod.start, subPeriod.end);
			item.appendChild(name);
			item.appendChild(length);
			item.appendChild(range);
			list.appendChild(item);
		});
	}

	function renderWarnings(warnings) {
		var container = element('pp-warnings');
		clearNode(container);
		(warnings || []).forEach(function(message) {
			var note = document.createElement('p');
			note.className = 'pp-warning';
			note.textContent = message;
			container.appendChild(note);
		});
	}

	function yamaButton(periodName, yama, currentYamaIndex) {
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'pp-yama';
		button.dataset.activity = yama.mainActivity;
		button.dataset.yama = periodName + ':' + yama.yamaIndex;
		button.setAttribute('aria-pressed', periodName + ':' + yama.yamaIndex === activeYama ? 'true' : 'false');
		button.setAttribute('aria-label', labels.yama + ' ' + yama.yamaIndex + ', ' + activityName(yama.mainActivity));
		if (periodName + ':' + yama.yamaIndex === currentYamaIndex) button.classList.add('is-current');

		var heading = document.createElement('span');
		heading.className = 'pp-yama-heading';
		var index = document.createElement('strong');
		index.textContent = labels.yama + ' ' + yama.yamaIndex;
		var range = document.createElement('time');
		range.textContent = timeRange(yama.start, yama.end);
		heading.appendChild(index);
		if (button.classList.contains('is-current')) {
			heading.appendChild(make('span', 'pp-now-badge', labels.screenNow));
			button.setAttribute('aria-current', 'time');
			button.setAttribute('aria-label', button.getAttribute('aria-label') + ', ' + labels.screenNow);
		}
		heading.appendChild(range);
		var activity = document.createElement('span');
		activity.className = 'pp-yama-activity';
		activity.textContent = activityName(yama.mainActivity);
		var strength = document.createElement('span');
		strength.className = 'pp-yama-strength';
		strength.textContent = yama.strengthPercent + '%';
		var track = document.createElement('span');
		track.className = 'pp-yama-track';
		var fill = document.createElement('span');
		fill.style.width = Math.max(0, Math.min(100, Number(yama.strengthPercent) || 0)) + '%';
		track.appendChild(fill);
		button.appendChild(heading);
		button.appendChild(activity);
		button.appendChild(strength);
		var yamaChip = verdictChip(yama.mainActivity);
		if (yamaChip) button.appendChild(yamaChip);
		button.appendChild(track);
		button.addEventListener('click', function() {
			renderSubTimeline(periodName, yama);
		});
		return button;
	}

	function renderSubTimeline(periodName, yama) {
		activeYama = periodName + ':' + yama.yamaIndex;
		var group = element(periodName === 'DAY' ? 'pp-day-yamas' : 'pp-night-yamas');
		var buttons = group ? group.querySelectorAll('.pp-yama') : [];
		Array.prototype.forEach.call(buttons, function(button) {
			var selected = button.dataset.yama === activeYama;
			button.setAttribute('aria-pressed', selected ? 'true' : 'false');
		});

		var container = element('pp-subperiod-list');
		clearNode(container);
		(yama.subTimeline || []).forEach(function(sub, index) {
			var item = document.createElement('article');
			item.className = 'pp-subperiod pp-activity-' + sub.activity.toLowerCase();
			if (lastResult && sub.activity === lastResult.current.subActivity
				&& yama.yamaIndex === lastResult.yama.index
				&& periodName === lastResult.context.slice(lastResult.context.indexOf('_') + 1)
				&& sub.start === lastResult.current.subStart
				&& sub.end === lastResult.current.subEnd) {
				item.classList.add('is-current');
			}
			var strong = document.createElement('strong');
			strong.textContent = activityName(sub.activity);
			var span = document.createElement('span');
			span.textContent = durationMinutes(sub.start, sub.end) + ' ' + labels.minutes;
			var range = document.createElement('time');
			range.textContent = timeRange(sub.start, sub.end);
			item.appendChild(strong);
			item.appendChild(span);
			item.appendChild(range);
			container.appendChild(item);
		});
		element('pp-subtimeline').setAttribute('aria-label', labels.subTimeline + ' · ' + labels.yama + ' ' + yama.yamaIndex);
	}

	function setPeriod(periodName) {
		activePeriod = periodName;
		var dayGroup = element('pp-day-yamas');
		var nightGroup = element('pp-night-yamas');
		if (!dayGroup || !nightGroup || !lastDayPayload || !lastResult) return;
		dayGroup.hidden = periodName !== 'DAY';
		nightGroup.hidden = periodName !== 'NIGHT';
		var buttons = document.querySelectorAll('.pp-period-switch [data-pp-period]');
		Array.prototype.forEach.call(buttons, function(button) {
			var selected = button.getAttribute('data-pp-period') === periodName;
			button.setAttribute('aria-pressed', selected ? 'true' : 'false');
			button.classList.toggle('is-active', selected);
		});
		var period = lastDayPayload[periodName.toLowerCase()];
		var contextParts = period.context.split('_');
		var yamas = period.yamas || [];
		var periodRange = yamas.length ? timeRange(yamas[0].start, yamas[yamas.length - 1].end) : '';
		setText(element('pp-period-summary'),
			lastDayPayload.vedicDate + ' · ' + weekdayName(lastDayPayload.weekday) + ' · '
			+ contextName(period.context) + ' · ' + periodRange);
		setText(element('pp-period-ruling'), birdName(period.rulingBird));
		setText(element('pp-period-dying'), birdName(period.dyingBird));

		var currentPeriod = lastResult.context.slice(lastResult.context.indexOf('_') + 1);
		var selectedYama = currentPeriod === periodName
			? yamas.filter(function(yama) { return yama.yamaIndex === lastResult.yama.index; })[0]
			: null;
		if (!selectedYama) selectedYama = yamas[0];
		if (selectedYama) renderSubTimeline(periodName, selectedYama);
	}

	function renderTimelines(dayPayload, result) {
		lastDayPayload = dayPayload;
		[
			{ name: 'DAY', list: dayPayload.day && dayPayload.day.yamas, id: 'pp-day-yamas' },
			{ name: 'NIGHT', list: dayPayload.night && dayPayload.night.yamas, id: 'pp-night-yamas' }
		].forEach(function(period) {
			var container = element(period.id);
			clearNode(container);
			var currentPeriod = result.context.slice(result.context.indexOf('_') + 1);
			(period.list || []).forEach(function(yama) {
				container.appendChild(yamaButton(
					period.name,
					yama,
					period.name === currentPeriod ? period.name + ':' + result.yama.index : null
				));
			});
		});
		setPeriod(result.context.slice(result.context.indexOf('_') + 1));
	}

	function renderResult(result, dayPayload) {
		lastResult = result;
		updateBirthCard();
		birdPaksha = result.context.slice(0, result.context.indexOf('_'));
		element('pp-now-empty').hidden = true;
		element('pp-now-content').hidden = false;
		element('pp-day-empty').hidden = true;
		element('pp-day-content').hidden = false;
		element('pp-status').textContent = '';
		setText(element('pp-context-location'), element('pp-evaluation-place').value);
		setText(element('pp-context-date'), result.vedicDate + ' · ' + weekdayName(result.weekday));
		setText(element('pp-context-result'), contextName(result.context) + ' · ' + dateTime(result.evaluatedAt));
		element('pp-context-result').hidden = false;
		setText(element('pp-config-summary'), element('pp-evaluation-place').value);
		setText(element('pp-yama'), labels.yama + ' ' + result.yama.index + ' · ' + timeRange(result.yama.start, result.yama.end));
		setText(element('pp-main-activity'), activityName(result.current.mainActivity));
		setText(element('pp-sub-activity'), activityName(result.current.subActivity));
		setText(element('pp-main-strength'), result.current.strengthPercent.main + '%');
		setText(element('pp-sub-strength'), result.current.strengthPercent.sub + '%');
		element('pp-main-strength-bar').style.width = Math.max(0, Math.min(100, result.current.strengthPercent.main)) + '%';
		element('pp-sub-strength-bar').style.width = Math.max(0, Math.min(100, result.current.strengthPercent.sub)) + '%';
		setText(element('pp-now-time'), timeRange(result.current.subStart, result.current.subEnd) + ' · ' + labels.remaining + ' ' + remainingTime(result.current.subEnd, result.evaluatedAt));
		renderAudit(result);
		renderNowGuidance(result);
		renderCurrentSequence(result);
		renderWarnings(result.warnings);
		renderTimelines(dayPayload, result);
		renderChecks(result);
		renderBestTimes(result);
		renderGowri(result);
		renderWeek(result);
		setText(element('pp-source-note'), result.timeMode === 'FIXED_0600_1800' ? labels.fixedSource : labels.sunriseSource);
		var birdSelect = element('pp-birth-bird');
		if (birdSelect && result.birthBird) birdSelect.value = result.birthBird;
		if (result.birthBird) pendingBird = result.birthBird;
		renderBirdScreen();
		renderStarTable();
		renderDasa(result);
		var activeScreen = element('pp-screen-' + currentScreen);
		if (activeScreen) activeScreen.scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
	}

	function yearsMonths(years) {
		var totalMonths = Math.round(years * 12);
		var y = Math.floor(totalMonths / 12);
		var m = totalMonths % 12;
		var parts = [];
		if (y) parts.push(y + ' ' + labels.dasaYears);
		if (m || !y) parts.push(m + ' ' + labels.dasaMonths);
		return parts.join(' ');
	}

	function renderDasa(result) {
		var empty = element('pp-dasa-empty');
		var content = element('pp-dasa-content');
		if (!empty || !content) return;
		var dasa = result && result.dasa;
		empty.hidden = !!dasa;
		content.hidden = !dasa;
		if (!dasa) return;
		setText(element('pp-dasa-balance'), labels.dasaBalance + ': ' + activityName(dasa.startActivity) + ' · ' + yearsMonths(dasa.balanceYears));
		var list = element('pp-dasa-list');
		clearNode(list);
		dasa.periods.forEach(function(period) {
			var item = document.createElement('li');
			item.className = 'pp-dasa-item pp-activity-' + period.activity.toLowerCase() + (period.isCurrent ? ' is-current' : '');
			var name = document.createElement('strong');
			name.textContent = activityName(period.activity);
			var span = document.createElement('span');
			span.textContent = yearsMonths(period.years) + (period.isBalance ? ' (' + labels.dasaBalance + ')' : '');
			var range = document.createElement('small');
			range.textContent = labels.dasaAge + ' ' + period.startAge.toFixed(1) + '–' + period.endAge.toFixed(1) + ' · ' + period.start.slice(0, 4) + '–' + period.end.slice(0, 4);
			item.appendChild(name);
			item.appendChild(span);
			item.appendChild(range);
			if (period.bukthi && period.bukthi.length) {
				var details = document.createElement('details');
				details.className = 'pp-bukthi';
				if (period.isCurrent) details.open = true;
				var summary = document.createElement('summary');
				summary.textContent = labels.bukthiTitle;
				var rows = document.createElement('ul');
				period.bukthi.forEach(function(sub) {
					var row = document.createElement('li');
					if (sub.isCurrent) row.className = 'is-current';
					var subName = document.createElement('strong');
					subName.textContent = activityName(sub.activity);
					var subLength = document.createElement('span');
					subLength.textContent = yearsMonths(sub.years);
					var subDates = document.createElement('small');
					subDates.textContent = sub.start + ' → ' + sub.end;
					row.appendChild(subName);
					row.appendChild(subLength);
					row.appendChild(subDates);
					if (sub.isCurrent) {
						var subBadge = document.createElement('em');
						subBadge.textContent = labels.dasaCurrent;
						row.appendChild(subBadge);
					}
					rows.appendChild(row);
				});
				details.appendChild(summary);
				details.appendChild(rows);
				item.appendChild(details);
			}
			if (period.isCurrent) {
				var badge = document.createElement('em');
				badge.textContent = labels.dasaCurrent;
				item.appendChild(badge);
			}
			list.appendChild(item);
		});
	}

	function remainingTime(end, evaluatedAt) {
		var referenceTime = evaluatedAt ? new Date(evaluatedAt).getTime() : Date.now();
		var remaining = Math.max(0, Math.floor((new Date(end).getTime() - referenceTime) / 60000));
		return Math.floor(remaining / 60) + labels.hours + ' ' + (remaining % 60) + labels.minutes;
	}

	function birdInitial(code) {
		return labels.birdInitials && labels.birdInitials[code] ? labels.birdInitials[code] : code.slice(0, 1);
	}

	function otherBirdName(code) {
		var otherLocale = boot.locale === 'ta' ? 'en' : 'ta';
		return reference && reference.birdLabels && reference.birdLabels[code]
			? reference.birdLabels[code][otherLocale] || code
			: code;
	}

	function birdButton(code, className) {
		var item = document.createElement('span');
		item.className = className || 'pp-related-bird';
		var initial = document.createElement('span');
		initial.className = 'pp-bird-initial';
		initial.textContent = birdInitial(code);
		var name = document.createElement('span');
		name.textContent = birdName(code);
		item.appendChild(initial);
		item.appendChild(name);
		return item;
	}

	function renderBirdOptions() {
		var container = element('pp-bird-options');
		if (!container || !reference) return;
		clearNode(container);
		reference.birds.forEach(function(bird) {
			var button = document.createElement('button');
			button.type = 'button';
			button.className = 'pp-bird-option';
			button.setAttribute('data-bird', bird);
			button.setAttribute('aria-pressed', bird === pendingBird ? 'true' : 'false');
			button.setAttribute('aria-label', birdName(bird));
			var initial = document.createElement('span');
			initial.className = 'pp-bird-initial';
			initial.textContent = birdInitial(bird);
			var name = document.createElement('span');
			name.textContent = birdName(bird);
			button.appendChild(initial);
			button.appendChild(name);
			button.addEventListener('click', function() {
				pendingBird = bird;
				renderBirdScreen();
			});
			container.appendChild(button);
		});
	}

	function birdLetter(bird, paksha) {
		if (!reference || !reference.letterBirds) return '—';
		var letters = Object.keys(reference.letterBirds).filter(function(letter) {
			return reference.letterBirds[letter][paksha] === bird;
		});
		return letters.length ? letters.join(' · ') : '—';
	}

	function renderBirdRelations(bird) {
		if (!reference || !reference.relations || !reference.relations[birdPaksha]) return;
		var relation = reference.relations[birdPaksha][bird];
		[['pp-bird-friends', relation.friends], ['pp-bird-enemies', relation.enemies]].forEach(function(group) {
			var container = element(group[0]);
			clearNode(container);
			group[1].forEach(function(otherBird) {
				container.appendChild(birdButton(otherBird));
			});
		});
		var pakshaButtons = document.querySelectorAll('.pp-paksha-switch [data-pp-paksha]');
		Array.prototype.forEach.call(pakshaButtons, function(button) {
			var selected = button.getAttribute('data-pp-paksha') === birdPaksha;
			button.setAttribute('aria-pressed', selected ? 'true' : 'false');
			button.classList.toggle('is-active', selected);
		});
	}

	function currentBird() {
		var birdSelect = element('pp-birth-bird');
		return pendingBird || (lastResult && lastResult.birthBird) || (birdSelect && birdSelect.value) || reference.birds[0];
	}

	function renderBirdScreen() {
		if (!reference) return;
		var bird = currentBird();
		if (!reference.birdLabels[bird]) return;
		var own = lastResult ? lastResult.birthBird : bird;
		var viewingOther = bird !== own;
		Array.prototype.forEach.call(document.querySelectorAll('.pp-bird-option'), function(button) {
			var code = button.getAttribute('data-bird');
			button.setAttribute('aria-pressed', code === bird ? 'true' : 'false');
			button.classList.toggle('is-own', !!lastResult && code === own);
		});
		if (lastResult) {
			setText(element('pp-bird-screen-title'), labels.yourBirdIs + ' ' + birdName(own));
		}
		setText(element('pp-bird-current-initial'), birdInitial(bird));
		setText(element('pp-bird-current-name'), birdName(bird));
		setText(element('pp-bird-current-en'), otherBirdName(bird));
		setText(element('pp-bird-letter-waxing'), birdLetter(bird, 'WAXING'));
		setText(element('pp-bird-letter-waning'), birdLetter(bird, 'WANING'));
		var source = lastResult
			? (lastResult.birthBirdSource === 'BIRTH_DETAILS' ? labels.calculatedBirthBird : labels.manualBirdSource)
			: (element('pp-birth-source').value === 'details' ? labels.calculatedBirthBird : labels.manualBirdSource);
		setText(element('pp-bird-source-note'), viewingOther ? labels.viewingOther : source);
		// The header always names your own bird, not one you are only reading about.
		setText(element('pp-header-bird-initial'), birdInitial(own));
		setText(element('pp-header-bird-name'), birdName(own));
		element('pp-header-bird-chip').setAttribute('aria-label', labels.selectedBird + ': ' + birdName(own));
		renderBirdRelations(bird);
		var star = lastResult && lastResult.birthNakshatra;
		setText(element('pp-bird-star'), star && lastResult.birthBird === bird
			? labels.birthStarLabel + ': ' + starName(star.number) + ' · ' + (star.birthPaksha === 'WAXING' ? labels.waxing : labels.waning)
			: '');
		Array.prototype.forEach.call(document.querySelectorAll('.pp-for-bird'), function(line) {
			setText(line, labels.selectedBird + ': ' + birdName(bird)
				+ (viewingOther ? ' · ' + labels.yourBirdIs + ' ' + birdName(own) : ''));
		});
		if (book()) {
			renderFacts(bird);
			renderDays(bird);
			renderWorship(bird);
			renderMatch();
		}
	}

	function renderActivities() {
		if (!reference) return;
		var container = element('pp-activity-strengths');
		clearNode(container);
		var activities = reference.activities.slice().sort(function(left, right) {
			return reference.activityStrengthPercent[right] - reference.activityStrengthPercent[left];
		});
		activities.forEach(function(activity) {
			var percent = reference.activityStrengthPercent[activity];
			var card = document.createElement('article');
			card.className = 'pp-activity-card pp-activity-' + activity.toLowerCase();
			var copy = document.createElement('div');
			var name = document.createElement('h3');
			name.textContent = activityName(activity);
			var alternate = document.createElement('span');
			alternate.textContent = otherActivityName(activity);
			copy.appendChild(name);
			copy.appendChild(alternate);
			var value = document.createElement('strong');
			value.textContent = percent + '%';
			var track = document.createElement('div');
			track.className = 'pp-activity-track';
			var fill = document.createElement('span');
			fill.style.width = Math.max(0, Math.min(100, percent)) + '%';
			track.appendChild(fill);
			card.appendChild(copy);
			card.appendChild(value);
			card.appendChild(track);
			var info = guidanceFor(activity);
			if (info) {
				var note = document.createElement('p');
				note.className = 'pp-activity-advice';
				note.appendChild(verdictChip(activity));
				note.appendChild(document.createTextNode(' ' + info.advice));
				card.appendChild(note);
			}
			container.appendChild(card);
		});
		renderDurationTable();
	}

	function renderDurationTable() {
		if (!reference) return;
		var profileSelect = element('pp-duration-profile');
		var profile = profileSelect ? profileSelect.value : reference.defaultDurationProfile;
		var contextDurations = reference.durationMinutes[profile];
		var head = element('pp-duration-head');
		var body = element('pp-duration-body');
		clearNode(head);
		clearNode(body);
		if (!contextDurations) return;
		var activities = reference.activitySequence.WAXING_DAY;
		var heading = document.createElement('tr');
		var emptyHeading = document.createElement('th');
		emptyHeading.scope = 'col';
		heading.appendChild(emptyHeading);
		activities.forEach(function(activity) {
			var th = document.createElement('th');
			th.scope = 'col';
			th.textContent = activityName(activity);
			heading.appendChild(th);
		});
		head.appendChild(heading);

		['WAXING_DAY', 'WAXING_NIGHT', 'WANING_DAY', 'WANING_NIGHT'].forEach(function(context) {
			var parts = context.split('_');
			var row = document.createElement('tr');
			var title = document.createElement('th');
			title.scope = 'row';
			title.textContent = (parts[0] === 'WAXING' ? labels.waxing : labels.waning)
				+ ' · ' + (parts[1] === 'DAY' ? labels.day : labels.night);
			row.appendChild(title);
			activities.forEach(function(activity) {
				var cell = document.createElement('td');
				cell.textContent = contextDurations[context][activity] + '′';
				row.appendChild(cell);
			});
			body.appendChild(row);
		});
	}

	function loadReference() {
		if (!referencePromise) {
			referencePromise = requestJson(boot.api + '?action=reference').then(function(data) {
				reference = data;
				if (!pendingBird) {
					var birdSelect = element('pp-birth-bird');
					pendingBird = birdSelect && reference.birds.indexOf(birdSelect.value) >= 0
						? birdSelect.value
						: reference.birds[0];
				}
				renderBirdOptions();
				renderBirdScreen();
				renderActivities();
				renderBookStatic();
				return data;
			}).catch(function(error) {
				referencePromise = null;
				throw error;
			});
		}
		return referencePromise;
	}

	function sectionOf(screenName) {
		return Object.keys(sections).filter(function(key) {
			return sections[key].indexOf(screenName) >= 0;
		})[0] || null;
	}

	// The form drops down under the card. Without a card (no result yet) it stays reachable by
	// itself; the explanation screens need neither.
	function syncConfigPanel() {
		var panel = element('pp-config-panel');
		var button = element('pp-birth-change');
		panel.hidden = sectionOf(currentScreen) === 'learn' || (!element('pp-birth-card').hidden && !panel.open);
		var open = panel.open && !panel.hidden;
		button.setAttribute('aria-expanded', open ? 'true' : 'false');
		setText(button, open ? labels.closeForm : (button.getAttribute('data-manual') === '1' ? labels.addBirth : labels.changeBirth));
	}

	// Shown once there is a result, and not on the explanation screens.
	function updateBirthCard() {
		element('pp-birth-card').hidden = !lastResult || sectionOf(currentScreen) === 'learn';
		syncConfigPanel();
		if (!lastResult) return;
		var star = lastResult.birthNakshatra;
		setText(element('pp-birth-card-star'), star
			? starName(star.number) + ' · ' + (star.birthPaksha === 'WAXING' ? labels.waxing : labels.waning)
			: '');
	}

	function toggleBirthDetails() {
		var panel = element('pp-config-panel');
		var open = !panel.open;
		var source = element('pp-birth-source');
		if (open && source.value === 'manual') {
			source.value = 'details';
			source.dispatchEvent(new Event('change'));
		}
		panel.open = open;
		syncConfigPanel();
		if (open) {
			panel.scrollIntoView({ behavior: scrollBehavior(), block: 'nearest' });
			source.focus({ preventScroll: true });
		}
	}

	function setScreen(screenName) {
		var section = sectionOf(screenName);
		if (!section) return;
		currentScreen = screenName;
		lastScreenOfSection[section] = screenName;
		var screen = element('pp-active-screen');
		if (screen) screen.value = screenName;
		document.querySelectorAll('.pp-screen[data-pp-screen]').forEach(function(panel) {
			panel.hidden = panel.getAttribute('data-pp-screen') !== screenName;
		});
		document.querySelectorAll('.pp-sections [data-pp-section]').forEach(function(button) {
			if (button.getAttribute('data-pp-section') === section) {
				button.setAttribute('aria-current', 'true');
			} else {
				button.removeAttribute('aria-current');
			}
		});
		document.querySelectorAll('[data-pp-tabs]').forEach(function(row) {
			row.hidden = row.getAttribute('data-pp-tabs') !== section;
		});
		document.querySelectorAll('.pp-tabs [data-pp-screen]').forEach(function(button) {
			if (button.getAttribute('data-pp-screen') === screenName) {
				button.setAttribute('aria-current', 'page');
			} else {
				button.removeAttribute('aria-current');
			}
		});
		updateBirthCard();
		var contentPanel = document.querySelector('.column-body');
		if (contentPanel) contentPanel.scrollTop = 0;
	}

	function setupScreenNavigation() {
		document.querySelectorAll('.pp-tabs [data-pp-screen]').forEach(function(button) {
			button.addEventListener('click', function() {
				var screenName = button.getAttribute('data-pp-screen');
				setScreen(screenName);
				if (screenName === 'now') refreshNow();
			});
		});
		document.querySelectorAll('.pp-sections [data-pp-section]').forEach(function(button) {
			button.addEventListener('click', function() {
				var section = button.getAttribute('data-pp-section');
				setScreen(lastScreenOfSection[section] || sections[section][0]);
			});
		});
		document.querySelectorAll('[data-pp-screen-target]').forEach(function(button) {
			button.addEventListener('click', function() {
				if (button.id === 'pp-header-bird-chip' && lastResult) {
					pendingBird = lastResult.birthBird;
					renderBirdScreen();
				}
				setScreen(button.getAttribute('data-pp-screen-target'));
			});
		});
		element('pp-refresh-now').addEventListener('click', refreshNow);
		element('pp-birth-change').addEventListener('click', toggleBirthDetails);
		element('pp-config-panel').addEventListener('toggle', syncConfigPanel);
		setScreen(currentScreen);
	}

	function setupBookInputs() {
		element('pp-partner-star').addEventListener('change', renderMatch);
		element('pp-partner-paksha').addEventListener('change', renderMatch);
		element('pp-name-input').addEventListener('input', function() {
			nameSound = null;
			renderNameResult();
		});
		document.querySelectorAll('[data-pp-sound]').forEach(function(button) {
			button.addEventListener('click', function() {
				nameSound = button.getAttribute('data-pp-sound');
				renderNameResult();
			});
		});
	}

	function setupPeriodNavigation() {
		document.querySelectorAll('.pp-period-switch [data-pp-period]').forEach(function(button) {
			button.addEventListener('click', function() {
				setPeriod(button.getAttribute('data-pp-period'));
			});
		});
		document.querySelectorAll('.pp-paksha-switch [data-pp-paksha]').forEach(function(button) {
			button.addEventListener('click', function() {
				birdPaksha = button.getAttribute('data-pp-paksha');
				renderBirdScreen();
			});
		});
	}

	function evaluate(request) {
		var requestId = ++latestRequest;
		showError('');
		element('pp-now-content').hidden = true;
		element('pp-now-empty').hidden = false;
		element('pp-day-content').hidden = true;
		element('pp-day-empty').hidden = false;
		element('pp-status').textContent = labels.calculating;
		return loadReference().then(function() {
			return requestJson(boot.api + '?action=evaluate', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(request)
			});
		}).then(function(result) {
			if (requestId !== latestRequest) return;
			renderResult(result, result.dayPlan);
		}).catch(function(error) {
			if (requestId !== latestRequest) return;
			element('pp-status').textContent = '';
			showError(window.AppUI.text('error'));
			console.error(error);
		});
	}

	function currentOptions() {
		return {
			timeMode: element('pp-time-mode').value,
			pakshaAt: element('pp-paksha-at').value,
			durationProfile: element('pp-duration-profile').value,
			locale: boot.locale
		};
	}

	function currentDateTimeInZone(timezone) {
		var parts = new Intl.DateTimeFormat('en-US', {
			timeZone: timezone,
			year: 'numeric',
			month: '2-digit',
			day: '2-digit',
			hour: '2-digit',
			minute: '2-digit',
			second: '2-digit',
			hourCycle: 'h23'
		}).formatToParts(new Date());
		var values = {};
		parts.forEach(function(part) {
			if (part.type !== 'literal') values[part.type] = part.value;
		});
		if (!values.year || !values.month || !values.day || !values.hour || !values.minute || !values.second) {
			throw new Error(labels.currentTimeUnavailable);
		}
		return values.year + '-' + values.month + '-' + values.day
			+ 'T' + values.hour + ':' + values.minute + ':' + values.second;
	}

	function refreshNow() {
		var timezone = element('pp-evaluation-timezone').value;
		if (!timezone) {
			showError(labels.noLocation);
			return;
		}
		try {
			element('pp-at').value = currentDateTimeInZone(timezone);
		} catch (error) {
			showError(labels.currentTimeUnavailable);
			return;
		}
		element('pp-active-screen').value = 'now';
		element('pp-form').requestSubmit(element('pp-calculate'));
	}

	function setupPlaceSearch(inputId, hiddenPlaceId, hiddenTimezoneId) {
		var input = element(inputId);
		var placeValue = element(hiddenPlaceId);
		var timezoneValue = element(hiddenTimezoneId);
		if (!input || !placeValue || !timezoneValue) return;

		window.AppUI.bindPlace(input, {
			display: function(place) { return place.place; },
			onSelect: function(place) {
				placeValue.value = place.place;
				timezoneValue.value = place.timezone;
				input.dispatchEvent(new Event('change', { bubbles: true }));
			},
			onInput: function() {
				placeValue.value = '';
				timezoneValue.value = '';
			}
		});
	}

	function setupBirthMode() {
		var source = element('pp-birth-source');
		var details = element('pp-birth-details');
		var manual = element('pp-manual-bird');
		function update() {
			var isManual = source.value === 'manual';
			details.hidden = isManual;
			manual.hidden = !isManual;
			renderBirdScreen();
		}
		source.addEventListener('change', update);
		update();
	}

	function setupSavedBirthChartPicker() {
		var picker = element('pp-saved-birth-chart');
		if (!picker) return;

		picker.addEventListener('change', function() {
			var option = picker.options[picker.selectedIndex];
			if (!option || !option.value) return;

			element('pp-birth-date').value = option.dataset.birthDate || '';
			element('pp-birth-time').value = option.dataset.birthTime || '';
			element('pp-birth-place').value = option.dataset.birthPlace || '';
			if (element('pp-birth-place').appPlace) element('pp-birth-place').appPlace.refresh();
			element('pp-birth-place-value').value = option.dataset.birthPlace || '';
			element('pp-birth-timezone').value = option.dataset.birthTimezone || '';
			element('pp-birth-source').value = 'details';
			element('pp-birth-source').dispatchEvent(new Event('change'));
		});
	}

	function setupForm() {
		var form = element('pp-form');
		form.addEventListener('submit', function(event) {
			if (!form.reportValidity()) {
				event.preventDefault();
				return;
			}
			if (!element('pp-evaluation-place-value').value || !element('pp-evaluation-timezone').value) {
				event.preventDefault();
				showError(labels.noLocation);
				return;
			}
			if (element('pp-birth-source').value === 'details'
				&& (!element('pp-birth-date').value || !element('pp-birth-time').value || !element('pp-birth-timezone').value)) {
				event.preventDefault();
				showError(labels.noBirthDetails);
				return;
			}
			element('pp-status').textContent = labels.calculating;
		});

		element('pp-use-bird').addEventListener('click', function() {
			var bird = pendingBird || element('pp-birth-bird').value;
			element('pp-birth-source').value = 'manual';
			element('pp-birth-bird').value = bird;
			element('pp-birth-source').dispatchEvent(new Event('change'));
			element('pp-active-screen').value = 'birds';
		});

		element('pp-duration-profile').addEventListener('change', renderDurationTable);
		element('pp-evaluation-place').addEventListener('input', function() {
			setText(element('pp-config-summary'), element('pp-evaluation-place').value);
			setText(element('pp-context-location'), element('pp-evaluation-place').value);
		});

		element('pp-save-settings').addEventListener('click', function() {
			var status = element('pp-settings-status');
			status.textContent = '';
			requestJson(boot.api + '?action=settings', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ options: currentOptions() })
			}).then(function() {
				status.textContent = labels.settingsSaved;
			}).catch(function(error) {
				status.textContent = labels.settingsFailed;
				console.error(error);
			});
		});
	}

	setupPlaceSearch('pp-evaluation-place', 'pp-evaluation-place-value', 'pp-evaluation-timezone');
	setupPlaceSearch('pp-birth-place', 'pp-birth-place-value', 'pp-birth-timezone');
	setupBirthMode();
	setupSavedBirthChartPicker();
	setupForm();
	setupScreenNavigation();
	setupPeriodNavigation();
	setupBookInputs();
	if (boot.notice && window.showToast) window.showToast(boot.notice, { type: 'success' });

	if (boot.initialRequest) {
		evaluate(boot.initialRequest);
	} else if (boot.autoRefreshNow) {
		refreshNow();
		loadReference().catch(function(error) { console.error(error); });
	} else {
		loadReference().catch(function(error) {
			showError(window.AppUI.text('error'));
			console.error(error);
		});
	}
})();
