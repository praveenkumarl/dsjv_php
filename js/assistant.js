// The page assistant (includes/assistant.php prints the settings, voice_assistant.php answers).
// It lives in a shadow root, so the pages' own !important button and text rules cannot reach it.
(function () {
	var settingsNode = document.getElementById('assistantSettings');
	if (!settingsNode || window.DsjvAssistant || window.self !== window.top || !document.body.attachShadow) return;
	var settings = JSON.parse(settingsNode.textContent);
	var words = settings.text;
	var tamil = settings.lang === 'ta';

	/* ---- reading the page ---- */

	var SIGNS = tamil
		? ['மேஷம்', 'ரிஷபம்', 'மிதுனம்', 'கடகம்', 'சிம்மம்', 'கன்னி', 'துலாம்', 'விருச்சிகம்', 'தனுசு', 'மகரம்', 'கும்பம்', 'மீனம்']
		: ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
	// the order in which every chart grid of the app prints its twelve signs
	var CELL_SIGNS = [11, 0, 1, 2, 10, 3, 9, 4, 8, 7, 6, 5];
	// the outer ring: grid row -> column -> sign
	var RING_SIGNS = { 0: { 0: 11, 2: 0, 3: 1, 5: 2 }, 2: { 0: 10, 5: 3 }, 3: { 0: 9, 5: 4 }, 5: { 0: 8, 2: 7, 3: 6, 5: 5 } };
	// page furniture, private notes, and anything a page marks itself
	var SKIP = 'script,style,noscript,template,svg,canvas,iframe,nav,button,textarea,datalist,'
		+ '[contenteditable="true"],.symbol,.app-nav-root,.app-topbar,.language-switch,#profilePanel,#menu,#menuToggle,'
		+ '#column-menu,#assistantFacts,#assistantRoot,[data-assistant-skip]';

	function oneLine(text) { return text.replace(/\s+/g, ' ').trim(); }

	// Dates, places and choices are often shown only in a form. Birth details and names stay out.
	function formText(field) {
		var key = (field.name || '') + ' ' + (field.id || '');
		if (settings.personal || !field.value || /birth|born|dob|name|phone|saved|chart|office/i.test(key)) return '';
		if (field.tagName === 'SELECT') return ' ' + oneLine(field.selectedOptions.length ? field.selectedOptions[0].textContent : '') + ' ';
		return /^(date|time|datetime-local|number)$/.test(field.type) || (field.type === 'text' && /place/i.test(key)) ? ' ' + field.value + ' ' : '';
	}

	function cellText(cell) {
		var copy = cell.cloneNode(true);
		copy.querySelectorAll('.symbol,script,style').forEach(function (node) { node.remove(); });
		copy.querySelectorAll('.retro').forEach(function (node) { node.append(tamil ? '(வக்ரம்)' : '(retrograde)'); });
		// the small corner number of the Jamakol chart would run into the last planet's degree
		copy.querySelectorAll('.kathir').forEach(function (node) { if (node.textContent.trim()) node.textContent = (tamil ? ' [கதிர் எண் ' : ' [kathir number ') + node.textContent.trim() + '] '; });
		copy.querySelectorAll('br').forEach(function (node) { node.replaceWith(' '); });
		return oneLine(copy.textContent);
	}

	function label(node) {
		var by = (node.getAttribute('aria-labelledby') || '').split(' ')[0];
		var other = by ? document.getElementById(by) : null;
		return other ? oneLine(other.textContent) : node.getAttribute('aria-label') || '';
	}

	// A chart grid flattened to text loses which sign a planet is in, so it is written out by sign.
	function chartText(grid) {
		var cells = Array.prototype.filter.call(grid.querySelectorAll('.divTableCell'), function (cell) {
			return cell.closest('.divTableBody') === grid;
		});
		if (cells.length !== 12) return '';
		// the matching chart prints two people over each other: write them out one by one
		if (grid.querySelector('.mc-bride')) {
			return signText(cells.map(function (cell) { return cell.querySelector('.mc-bride') || cell; }), [], tamil ? 'மணமகள் ஜாதகம்' : 'Bride\'s chart')
				+ signText(cells.map(function (cell) { return cell.querySelector('.mc-groom') || cell; }), [], tamil ? 'மணமகன் ஜாதகம்' : 'Groom\'s chart');
		}
		var outside = [];
		Array.prototype.forEach.call(grid.children, function (row, r) {
			Array.prototype.forEach.call(row.children, function (cell, c) {
				var sign = RING_SIGNS[r] ? RING_SIGNS[r][c] : undefined;
				if (sign !== undefined && /OuterCell/.test(cell.className)) outside[sign] = cellText(cell);
			});
		});
		// the divisional and Ashtakavarga charts are named only in the list that picks them
		var picked = grid.closest('.varga-chart,.ashtavarga-chart');
		var option = picked ? document.querySelector('option[value="' + picked.id + '"]') : null;
		return signText(cells, outside, option ? oneLine(option.textContent) : tamil ? 'ஜாதகக் கட்டம்' : 'Chart');
	}

	function signText(cells, outside, title) {
		var lagna = -1, inside = [];
		cells.forEach(function (cell, i) {
			inside[CELL_SIGNS[i]] = cellText(cell);
			if (cell.querySelector('.lagna')) lagna = CELL_SIGNS[i];
		});
		var lines = SIGNS.map(function (name, sign) {
			var house = lagna < 0 ? '' : (tamil ? ' (லக்னத்திலிருந்து வீடு ' : ' (house ') + ((sign - lagna + 12) % 12 + 1) + (tamil ? ')' : ' from Lagna)');
			return name + house + ': ' + (inside[sign] || '-') + (outside[sign] ? (tamil ? ' | வெளிக்கட்டம்: ' : ' | outer ring: ') + outside[sign] : '');
		});
		return '\n[' + title + ']\n' + lines.join('\n') + '\n';
	}

	function read(node) {
		if (node.nodeType === Node.TEXT_NODE) return node.nodeValue.replace(/\s+/g, ' ');
		if (node.nodeType !== Node.ELEMENT_NODE || node.matches(SKIP)) return '';
		if (/^(INPUT|SELECT)$/.test(node.tagName)) return formText(node);
		if (node.tagName === 'BR') return '\n';
		if (node.tagName === 'IMG') return node.alt && node.alt.length > 2 ? ' ' + node.alt + ' ' : '';
		// the matching page's overall tally has no words of its own
		if (node.matches('.mo-score-counts')) return '\n' + (tamil ? 'எல்லாச் சரிபார்ப்புகளும் சேர்த்து (நட்சத்திரப் பொருத்த எண்ணிக்கை அல்ல): ' : 'All checks together (not the star match count): ') + oneLine(node.textContent.replace(/([✓✕])/g, ' $1 ')) + '\n';
		// a row of small ticks: each mark is tied to its own name, or it reads as belonging to the one before
		if (node.matches('.mp-yes,.mp-no')) {
			var yes = node.matches('.mp-yes');
			return ' ' + oneLine(node.textContent.replace(/[✓✕]/g, '')) + ' = ' + (yes ? '✓ ' : '✕ ') + (tamil ? (yes ? 'பொருந்துகிறது' : 'பொருந்தவில்லை') : (yes ? 'matches' : 'does not match')) + '; ';
		}
		if (node.matches('.divTableBody')) {
			var chart = chartText(node);
			if (chart) return chart;
		}
		if (node.matches('tr,.divTableRow') && !node.querySelector('table,.divTable')) {
			return '\n' + Array.prototype.map.call(node.children, function (cell) { return oneLine(read(cell)); }).filter(Boolean).join(' | ') + '\n';
		}
		var text = '';
		node.childNodes.forEach(function (child) { text += read(child); });
		if (!text.trim()) return '';
		if (/^H[1-6]$/.test(node.tagName) || node.matches('summary,.parigaaram-grid-item-head')) return '\n## ' + oneLine(text) + '\n';
		var title = node.matches('section,article,[role="tabpanel"]') ? label(node) : '';
		if (title && text.indexOf('## ' + title) < 0) text = '\n## ' + title + '\n' + text;
		// computed display is right inside closed sections too; only the closed element itself says "none"
		return /^(inline|contents)/.test(getComputedStyle(node).display) ? ' ' + text + ' ' : '\n' + text + '\n';
	}

	function readPage() {
		var text = read(document.body).replace(/[ \t]+/g, ' ').replace(/ ?\n[\s\n]*/g, '\n').trim();
		return { text: text.slice(0, settings.maxPage), cut: text.length > settings.maxPage };
	}

	// Values the server takes out of the text before anything goes to the AI provider.
	function readFields() {
		var fields = {};
		document.querySelectorAll('input[name],input[id]').forEach(function (input, i) {
			if (/^(password|checkbox|radio|submit|button|file)$/.test(input.type) || !input.value) return;
			var key = (input.name || '') + ' ' + (input.id || '');
			if (/name|phone|mobile|mail|office|date|time|place/i.test(key)) fields[key + ' ' + i] = input.value.slice(0, 200);
		});
		// a saved chart is picked by the person's name
		document.querySelectorAll('select[data-chart-picker],select[name*="saved"]').forEach(function (select, i) {
			if (select.value) fields['chart name ' + i] = oneLine(select.selectedOptions[0].textContent).slice(0, 200);
		});
		document.querySelectorAll('[data-name]').forEach(function (node, i) { fields['name ' + i] = node.dataset.name.slice(0, 200); });
		return fields;
	}

	var facts = document.getElementById('assistantFacts');
	// the app's own voice sheet reads only the first part of the page, so the exact figures come first
	if (facts) document.body.prepend(facts);

	/* ---- the screen ---- */

	var host = document.createElement('div');
	host.id = 'assistantRoot';
	host.setAttribute('data-html2canvas-ignore', 'true');
	host.lang = settings.lang;
	var root = host.attachShadow({ mode: 'open' });
	host.style.visibility = 'hidden'; // until its stylesheet is here

	function make(tag, className, text, parent) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (text) node.textContent = text;
		if (parent) parent.appendChild(node);
		return node;
	}
	var ICONS = {
		ask: 'M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-8l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm8 3-1.2 2.8L8 11l2.8 1.2L12 15l1.2-2.8L16 11l-2.8-1.2z',
		close: 'M6.4 5 12 10.6 17.6 5 19 6.4 13.4 12l5.6 5.6-1.4 1.4-5.6-5.6L6.4 19 5 17.6l5.6-5.6L5 6.4z',
		send: 'M3 20.5v-7l9-1.5-9-1.5v-7L22 12z',
		mic: 'M12 15a3.5 3.5 0 0 0 3.5-3.5v-6a3.5 3.5 0 0 0-7 0v6A3.5 3.5 0 0 0 12 15zm6-3.5a6 6 0 0 1-12 0H4a8 8 0 0 0 7 7.9V22h2v-2.6a8 8 0 0 0 7-7.9z',
		stop: 'M6 6h12v12H6z',
		read: 'M4 9v6h4l5 5V4L8 9zm12.5 3a4 4 0 0 0-2.2-3.6v7.2a4 4 0 0 0 2.2-3.6z'
	};
	function icon(button, name) {
		button.querySelectorAll('svg').forEach(function (old) { old.remove(); });
		var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('aria-hidden', 'true');
		svg.appendChild(document.createElementNS('http://www.w3.org/2000/svg', 'path')).setAttribute('d', ICONS[name]);
		button.prepend(svg);
	}
	function iconButton(className, name, label, parent) {
		var button = make('button', className, '', parent);
		button.type = 'button';
		button.setAttribute('aria-label', label);
		icon(button, name);
		return button;
	}

	var css = make('link', '', '', root);
	css.rel = 'stylesheet';
	css.onload = function () { host.style.visibility = ''; };
	css.href = settings.css;

	var launcher = iconButton('launcher', 'ask', words.title, root);
	launcher.setAttribute('aria-haspopup', 'dialog');
	make('span', '', words.open, launcher);
	var backdrop = make('div', 'backdrop', '', root);
	var panel = make('section', 'panel', '', root);
	panel.setAttribute('role', 'dialog');
	panel.setAttribute('aria-modal', 'true');
	panel.setAttribute('aria-label', words.title);
	panel.tabIndex = -1;
	backdrop.hidden = panel.hidden = true;

	var header = make('header', '', '', panel);
	make('h2', '', words.title, header);
	var closeButton = iconButton('plain', 'close', words.close, header);
	var log = make('div', 'log', '', panel);
	log.setAttribute('role', 'log');
	log.setAttribute('aria-live', 'polite');
	make('p', 'intro', words.intro, log);
	var examples = make('div', 'examples', '', log);
	settings.examples.forEach(function (question) {
		var button = make('button', 'example', question, examples);
		button.type = 'button';
		button.onclick = function () { ask(question); };
	});
	var status = make('p', 'status', '', panel);
	status.setAttribute('role', 'status');
	var form = make('form', '', '', panel);
	var input = make('textarea', '', '', form);
	input.rows = 1;
	input.maxLength = settings.maxQuestion;
	input.placeholder = words.placeholder;
	input.setAttribute('aria-label', words.placeholder);
	input.enterKeyHint = 'send';
	var mic = null;
	var send = iconButton('send', 'send', words.send, form);
	send.type = 'submit';
	make('p', 'privacy', words.privacy, panel);

	var history = [], busy = false;

	/* ---- inside the Android app, its own microphone and voice stand in for the browser's ---- */

	var app = window.FlutterVoiceBridge;
	var appEar = null, appSaid = null;

	function toApp(message) { app.postMessage(JSON.stringify(message)); }

	function AppRecognition() {}
	AppRecognition.prototype.start = function () { appEar = this; toApp({ type: 'listen', lang: this.lang }); };
	AppRecognition.prototype.stop = function () { toApp({ type: 'stop' }); };
	AppRecognition.prototype.abort = function () {
		appEar = null;
		toApp({ type: 'cancel' });
		this.onerror({ error: 'aborted' });
		this.onend();
	};

	function fromApp(message) {
		if (message.type === 'spoken') { if (appSaid) appSaid(); return; }
		var ear = appEar;
		if (!ear) return;
		if (message.type === 'partial' || message.type === 'heard') ear.onresult({ results: [[{ transcript: String(message.text) }]] });
		if (message.type === 'partial') return;
		appEar = null;
		if (message.type === 'error') ear.onerror({ error: message.code });
		// the app carried out a spoken command itself, such as going back
		if (message.type === 'done') { input.value = ''; fit(); ear.onerror({ error: 'aborted' }); }
		ear.onend();
	}

	function bubble(kind, text) {
		var node = make('div', 'bubble ' + kind, '', log);
		make('p', '', text, node);
		log.scrollTop = log.scrollHeight;
		return node;
	}

	// once its buttons are in place: a short answer shows whole, a long one from its start
	function showStart(node) { log.scrollTop = node.offsetTop - log.offsetTop - 60; }

	function setBusy(value) {
		busy = value;
		send.disabled = value;
		if (mic) mic.disabled = value;
		examples.querySelectorAll('button').forEach(function (button) { button.disabled = value; });
	}

	function ask(question, spoken) {
		question = oneLine(String(question || '')).slice(0, settings.maxQuestion);
		if (!question || busy) return;
		if (listener) listener.abort();
		open();
		stopSpeaking();
		status.textContent = '';
		input.value = '';
		fit();
		bubble('question', question);
		request(question, spoken === true);
	}

	function request(question, spoken) {
		setBusy(true);
		var waiting = bubble('waiting', words.thinking);
		var page = readPage();
		var stopper = new AbortController();
		var timer = setTimeout(function () { stopper.abort(); }, 40000);
		fetch('voice_assistant.php', {
			method: 'POST',
			credentials: 'same-origin',
			signal: stopper.signal,
			headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
			body: JSON.stringify({
				page: settings.page, lang: tamil ? 'ta' : 'en', question: question, history: history.slice(-6), fields: readFields(),
				facts: facts ? facts.textContent : '', text: page.text, cut: page.cut
			})
		}).then(function (response) {
			return response.json();
		}).then(function (answer) {
			if (!answer.ok) throw { shown: answer.message || words.busy, again: !/^(login|package|day|long)$/.test(answer.code) };
			history.push({ role: 'user', text: question }, { role: 'assistant', text: answer.reply });
			waiting.remove();
			var node = bubble('answer', answer.reply);
			if (answer.open) {
				var link = make('a', 'action', words.go, node);
				link.href = answer.open;
			}
			var reader = canSpeak ? addReader(node, answer.reply) : null;
			// in the app a spoken question is answered aloud, and "open …" opens
			if (spoken && app && !panel.hidden) {
				reader.click();
				if (answer.open) location.href = answer.open;
			}
			showStart(node);
			if (answer.left !== undefined && answer.left <= 10) status.textContent = words.left + answer.left;
		}).catch(function (error) {
			waiting.remove();
			var node = bubble('error', error.shown || (navigator.onLine === false ? words.offline : words.busy));
			if (error.again === false) return showStart(node);
			var retry = make('button', 'action', words.retry, node);
			retry.type = 'button';
			retry.onclick = function () { if (!busy) { node.remove(); request(question, spoken); } };
			showStart(node);
		}).then(function () {
			clearTimeout(timer);
			setBusy(false);
		});
	}

	/* ---- voice: the app's, or the browser's where it has one (Android WebView has neither) ---- */

	var Recognition = app ? AppRecognition : window.SpeechRecognition || window.webkitSpeechRecognition;
	var canSpeak = !!app || ('speechSynthesis' in window && 'SpeechSynthesisUtterance' in window);
	var listener = null, reading = null;

	function stopSpeaking() {
		if (app) toApp({ type: 'hush' });
		else if (canSpeak) speechSynthesis.cancel();
		resetReader();
	}

	function resetReader() {
		if (reading) { icon(reading, 'read'); reading.lastChild.textContent = words.read; reading = null; }
	}

	function addReader(node, text) {
		var button = make('button', 'action', '', node);
		button.type = 'button';
		icon(button, 'read');
		make('span', '', words.read, button);
		button.onclick = function () {
			if (reading === button) return stopSpeaking();
			// the app replaces what it is saying by itself; a "stop" now would come back as "finished"
			if (app) resetReader(); else stopSpeaking();
			var done = function () { if (reading === button) resetReader(); };
			reading = button;
			icon(button, 'stop');
			button.lastChild.textContent = words.stop;
			if (app) {
				appSaid = done;
				toApp({ type: 'speak', text: text, lang: tamil ? 'ta-IN' : 'en-IN' });
				return;
			}
			var speech = new SpeechSynthesisUtterance(text);
			speech.lang = tamil ? 'ta-IN' : 'en-IN';
			speech.onend = speech.onerror = done;
			speechSynthesis.speak(speech);
		};
		return button;
	}

	function listen() {
		if (listener) { listener.stop(); return; }
		stopSpeaking();
		var heard = '', failed = '';
		listener = new Recognition();
		listener.lang = tamil ? 'ta-IN' : 'en-IN';
		listener.interimResults = true;
		listener.onresult = function (event) {
			heard = '';
			for (var i = 0; i < event.results.length; i++) heard += event.results[i][0].transcript;
			input.value = heard.slice(0, settings.maxQuestion);
			fit();
		};
		listener.onerror = function (event) { failed = event.error; };
		listener.onend = function () {
			listener = null;
			icon(mic, 'mic');
			mic.classList.remove('on');
			status.textContent = '';
			if (panel.hidden || failed === 'aborted') return;
			if (/not-allowed|service-not-allowed/.test(failed)) { status.textContent = words.micDenied; mic.hidden = true; input.focus(); }
			else if (heard.trim()) ask(heard, true);
			else status.textContent = words.micFailed;
		};
		try { listener.start(); } catch (error) { listener = null; status.textContent = words.micFailed; return; }
		icon(mic, 'stop');
		mic.classList.add('on');
		status.textContent = words.listening;
	}

	if (Recognition) {
		mic = iconButton('plain', 'mic', words.speak, form);
		form.insertBefore(mic, send);
		mic.onclick = listen;
	}

	/* ---- opening, closing, typing ---- */

	function fit() {
		input.style.height = 'auto';
		input.style.height = Math.min(input.scrollHeight + 2, 120) + 'px';
	}
	function open() {
		if (!panel.hidden) return;
		backdrop.hidden = panel.hidden = false;
		launcher.hidden = true;
		panel.focus({ preventScroll: true });
	}
	function close() {
		if (panel.hidden) return false;
		if (listener) listener.abort();
		stopSpeaking();
		backdrop.hidden = panel.hidden = true;
		launcher.hidden = false;
		launcher.focus({ preventScroll: true });
		return true;
	}
	// in the app this button replaces its microphone, so it listens at once; touching the box types instead
	if (app) icon(launcher, 'mic');
	launcher.onclick = function () {
		open();
		if (app && mic && !mic.hidden && !busy) listen();
	};
	input.onfocus = function () { if (app && listener) listener.abort(); };
	closeButton.onclick = backdrop.onclick = close;
	input.oninput = fit;
	input.onkeydown = function (event) {
		if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); ask(input.value); }
	};
	form.onsubmit = function (event) { event.preventDefault(); ask(input.value); };
	// the page's own shortcuts must not react to typing here
	['keydown', 'keyup', 'keypress'].forEach(function (type) {
		host.addEventListener(type, function (event) { event.stopPropagation(); });
	});
	panel.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') { close(); return; }
		if (event.key !== 'Tab') return;
		var items = Array.prototype.filter.call(panel.querySelectorAll('button,textarea,a'), function (item) { return !item.disabled && item.offsetParent; });
		var first = items[0], last = items[items.length - 1], now = root.activeElement;
		if (event.shiftKey && (now === first || now === panel)) { event.preventDefault(); last.focus(); }
		else if (!event.shiftKey && now === last) { event.preventDefault(); first.focus(); }
	});
	window.addEventListener('pagehide', stopSpeaking);

	document.body.appendChild(host);
	// the Android app looks for this to hide its own button, closes the panel with its back key and reports voice events
	window.DsjvAssistant = { open: open, close: close, ask: ask, readPage: readPage, fromApp: fromApp };
})();
