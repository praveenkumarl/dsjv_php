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
			if (configPanel) configPanel.open = true;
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
		chip.className = 'pp-verdict pp-verdict-' + sub.level;
		chip.textContent = labels.nowVerdictLabel + ': ' + sub.verdict;
		setText(element('pp-now-advice'), sub.advice);
		setText(element('pp-now-whole'), main ? labels.wholeYamaLabel + ': ' + main.verdict : '');
	}

	function renderAudit(result) {
		setText(element('pp-ruling-bird'), birdName(result.rulingBird));
		setText(element('pp-dying-bird'), birdName(result.dyingBird));
		setText(element('pp-now-birth-bird'), birdName(result.birthBird));
		setText(element('pp-bird-relation'), relationName(result.relationToRulingBird));
		var warning = element('pp-dying-warning');
		warning.hidden = !result.isBirthBirdDying;
		setText(warning, result.isBirthBirdDying ? labels.warningDying : '');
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
		setText(element('pp-source-note'), result.timeMode === 'FIXED_0600_1800' ? labels.fixedSource : labels.sunriseSource);
		var birdSelect = element('pp-birth-bird');
		if (birdSelect && result.birthBird) birdSelect.value = result.birthBird;
		if (result.birthBird) pendingBird = result.birthBird;
		renderBirdScreen();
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
					subDates.textContent = sub.start.split('-').reverse().join('-') + ' → ' + sub.end.split('-').reverse().join('-');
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
				renderBirdOptions();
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

	function renderBirdScreen() {
		if (!reference) return;
		var birdSelect = element('pp-birth-bird');
		var bird = pendingBird || (lastResult && lastResult.birthBird) || (birdSelect && birdSelect.value) || reference.birds[0];
		if (!reference.birdLabels[bird]) return;
		setText(element('pp-bird-current-initial'), birdInitial(bird));
		setText(element('pp-bird-current-name'), birdName(bird));
		setText(element('pp-bird-current-en'), otherBirdName(bird));
		setText(element('pp-bird-letter-waxing'), birdLetter(bird, 'WAXING'));
		setText(element('pp-bird-letter-waning'), birdLetter(bird, 'WANING'));
		var source = lastResult
			? (lastResult.birthBirdSource === 'BIRTH_DETAILS' ? labels.calculatedBirthBird : labels.manualBirdSource)
			: (element('pp-birth-source').value === 'details' ? labels.calculatedBirthBird : labels.manualBirdSource);
		setText(element('pp-bird-source-note'), source);
		setText(element('pp-header-bird-initial'), birdInitial(bird));
		setText(element('pp-header-bird-name'), birdName(bird));
		element('pp-header-bird-chip').setAttribute('aria-label', labels.selectedBird + ': ' + birdName(bird));
		renderBirdRelations(bird);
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
				return data;
			}).catch(function(error) {
				referencePromise = null;
				throw error;
			});
		}
		return referencePromise;
	}

	function setScreen(screenName) {
		if (['now', 'day', 'birds', 'activities'].indexOf(screenName) === -1) return;
		currentScreen = screenName;
		var screen = element('pp-active-screen');
		if (screen) screen.value = screenName;
		document.querySelectorAll('.pp-screen[data-pp-screen]').forEach(function(panel) {
			panel.hidden = panel.getAttribute('data-pp-screen') !== screenName;
		});
		document.querySelectorAll('.pp-tabs [data-pp-screen]').forEach(function(button) {
			if (button.getAttribute('data-pp-screen') === screenName) {
				button.setAttribute('aria-current', 'page');
			} else {
				button.removeAttribute('aria-current');
			}
		});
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
		element('pp-refresh-now').addEventListener('click', refreshNow);
		var birdChip = element('pp-header-bird-chip');
		if (birdChip) {
			birdChip.addEventListener('click', function() {
				setScreen('birds');
			});
		}
		setScreen(currentScreen);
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

	function loadDayTimeline(result, requestId) {
		var params = new URLSearchParams({
			date: result.vedicDate,
			lat: String(result.latitude),
			lon: String(result.longitude),
			timezone: result.timezone,
			bird: result.birthBird
		});
		var requestOptions = (element('pp-form') && element('pp-form').elements);
		if (requestOptions) {
			params.set('timeMode', requestOptions.timeMode.value);
			params.set('pakshaAt', requestOptions.pakshaAt.value);
			params.set('durationProfile', requestOptions.durationProfile.value);
			params.set('locale', boot.locale);
		}
		return requestJson(boot.api + '?action=day&' + params.toString()).then(function(day) {
			if (requestId !== latestRequest) return;
			result.latitude = window.ppCurrentCoordinates.latitude;
			result.longitude = window.ppCurrentCoordinates.longitude;
			renderResult(result, day);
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
			result.latitude = request.latitude;
			result.longitude = request.longitude;
			window.ppCurrentCoordinates = { latitude: request.latitude, longitude: request.longitude };
			return loadDayTimeline(result, requestId);
		}).catch(function(error) {
			if (requestId !== latestRequest) return;
			element('pp-status').textContent = '';
			showError(error.message);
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

	function setupPlaceSearch(inputId, hiddenPlaceId, hiddenTimezoneId, resultsId) {
		var input = element(inputId);
		var placeValue = element(hiddenPlaceId);
		var timezoneValue = element(hiddenTimezoneId);
		var results = element(resultsId);
		var timer = null;
		var searchId = 0;
		if (!input || !placeValue || !timezoneValue || !results) return;

		input.addEventListener('input', function() {
			placeValue.value = '';
			timezoneValue.value = '';
			results.textContent = '';
			window.clearTimeout(timer);
			var currentSearch = ++searchId;
			var term = input.value.trim();
			if (term.length < 3) return;
			timer = window.setTimeout(function() {
				requestJson('backend-search.php?format=json&term=' + encodeURIComponent(term), {
					headers: { 'X-Requested-With': 'XMLHttpRequest' }
				}).then(function(places) {
					if (currentSearch !== searchId) return;
					clearNode(results);
					if (!places.length) {
						results.textContent = labels.noPlaces;
						return;
					}
					places.forEach(function(place) {
						var option = document.createElement('button');
						option.type = 'button';
						option.setAttribute('role', 'option');
						option.textContent = place.place + ', ' + place.country + ' (' + place.timezone + ')';
						option.addEventListener('click', function() {
							input.value = place.place;
							placeValue.value = place.place;
							timezoneValue.value = place.timezone;
							results.textContent = '';
						});
						results.appendChild(option);
					});
				}).catch(function(error) {
					if (currentSearch !== searchId) return;
					results.textContent = labels.placeSearchError;
					console.error(error);
				});
			}, 250);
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
				status.textContent = labels.settingsFailed + ' ' + error.message;
				console.error(error);
			});
		});
	}

	setupPlaceSearch('pp-evaluation-place', 'pp-evaluation-place-value', 'pp-evaluation-timezone', 'pp-evaluation-results');
	setupPlaceSearch('pp-birth-place', 'pp-birth-place-value', 'pp-birth-timezone', 'pp-birth-results');
	setupBirthMode();
	setupSavedBirthChartPicker();
	setupForm();
	setupScreenNavigation();
	setupPeriodNavigation();

	if (boot.initialRequest) {
		evaluate(boot.initialRequest);
	} else if (boot.autoRefreshNow) {
		refreshNow();
	} else {
		loadReference().catch(function(error) {
			showError(error.message);
			console.error(error);
		});
	}
})();
