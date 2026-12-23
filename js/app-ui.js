/*
 * Shared screen elements used across the whole app: toast messages, the yes/no
 * dialog and the place search. No dependencies; include it before page scripts.
 * Styles live in css/app-ui.css and follow the selected theme.
 */
(function () {
	'use strict';
	if (window.AppUI) return;

	var scriptSrc = (document.currentScript && document.currentScript.src) || '';
	var appRoot = scriptSrc.replace(/js\/app-ui\.js.*$/, '');
	var version = (scriptSrc.match(/\?.*$/) || [''])[0];

	var link = document.createElement('link');
	link.rel = 'stylesheet';
	link.href = appRoot + 'css/app-ui.css' + version;
	(document.head || document.documentElement).appendChild(link);

	function isEnglish() {
		var match = document.cookie.match(/(?:^|;)\s*language\s*=\s*([^;]+)/);
		return !!match && match[1].toLowerCase() === 'english';
	}

	var copy = {
		english: {
			error: 'Something went wrong. Check your internet connection and try again.',
			offline: 'No internet connection. Check your network and try again.',
			ok: 'OK',
			cancel: 'Cancel',
			close: 'Close',
			placeHint: 'Type at least 3 letters of the town name.',
			searching: 'Searching…',
			noPlaces: 'No matching place. Check the spelling or try a nearby town.',
			searchFailed: 'Place search is not available. Check your internet connection.',
			retry: 'Try again',
			clear: 'Clear place',
			pick: 'Choose a place from the list.',
			pdfFailed: 'The PDF could not be created. Check your internet connection and try again.',
			pdfBusy: 'A PDF is already being prepared. Please wait.'
		},
		tamil: {
			error: 'ஏதோ தவறு நடந்துவிட்டது. இணைய இணைப்பைச் சரிபார்த்து மீண்டும் முயற்சிக்கவும்.',
			offline: 'இணைய இணைப்பு இல்லை. இணைப்பைச் சரிபார்த்து மீண்டும் முயற்சிக்கவும்.',
			ok: 'சரி',
			cancel: 'ரத்து',
			close: 'மூடு',
			placeHint: 'ஊர் பெயரின் குறைந்தது 3 எழுத்துகளைத் தட்டச்சு செய்யவும்.',
			searching: 'தேடுகிறது…',
			noPlaces: 'பொருத்தமான இடம் இல்லை. எழுத்துக்கூட்டலைச் சரிபார்க்கவும் அல்லது அருகிலுள்ள ஊரைத் தேடவும்.',
			searchFailed: 'இடத் தேடல் கிடைக்கவில்லை. இணைய இணைப்பைச் சரிபார்க்கவும்.',
			retry: 'மீண்டும் முயற்சி',
			clear: 'இடத்தை அழி',
			pick: 'பட்டியலிலிருந்து ஒரு இடத்தைத் தேர்ந்தெடுக்கவும்.',
			pdfFailed: 'PDF உருவாக்க முடியவில்லை. இணைய இணைப்பைச் சரிபார்த்து மீண்டும் முயற்சிக்கவும்.',
			pdfBusy: 'PDF ஏற்கனவே தயாராகிறது. சிறிது காத்திருக்கவும்.'
		}
	};

	function text(key) {
		return copy[isEnglish() ? 'english' : 'tamil'][key];
	}

	function whenReady(callback) {
		if (document.body && document.readyState !== 'loading') {
			callback();
		} else {
			document.addEventListener('DOMContentLoaded', callback);
		}
	}

	function create(tag, className, content) {
		var node = document.createElement(tag);
		if (className) node.className = className;
		if (content !== undefined) node.textContent = content;
		return node;
	}

	/* ---------- Toast ---------- */

	var icons = { info: 'i', success: '✓', warning: '!', error: '!' };
	var toastTimer = null;

	function toast(message, options) {
		options = options || {};
		var type = icons[options.type] ? options.type : 'info';
		var shown = String(message === undefined || message === null ? '' : message);
		var duration = options.duration
			|| Math.min(8000, Math.max(type === 'error' || type === 'warning' ? 4500 : 2500, shown.length * 70));

		if (!document.body) {
			whenReady(function () { toast(message, options); });
			return;
		}

		var existing = document.getElementById('siteToast');
		if (existing) existing.remove();
		window.clearTimeout(toastTimer);

		var box = create('div', 'app-toast app-toast--' + type);
		box.id = 'siteToast';
		box.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
		var icon = create('span', 'app-toast__icon', icons[type]);
		icon.setAttribute('aria-hidden', 'true');
		box.appendChild(icon);
		box.appendChild(create('span', 'app-toast__text', shown));
		box.addEventListener('click', hide);
		document.body.appendChild(box);
		window.requestAnimationFrame(function () { box.classList.add('is-visible'); });

		function hide() {
			box.classList.remove('is-visible');
			window.setTimeout(function () { if (box.parentNode) box.parentNode.removeChild(box); }, 250);
		}
		toastTimer = window.setTimeout(hide, duration);
	}

	/* Show a message on the next page, for when we are about to navigate away. */
	function toastNext(message, options) {
		try {
			window.sessionStorage.setItem('appUiToast', JSON.stringify({ message: message, options: options || {} }));
		} catch (error) {
			console.warn('Message could not be carried to the next page.', error);
		}
	}

	whenReady(function () {
		try {
			var pending = window.sessionStorage.getItem('appUiToast');
			if (!pending) return;
			window.sessionStorage.removeItem('appUiToast');
			var data = JSON.parse(pending);
			toast(data.message, data.options);
		} catch (error) {
			console.warn('Carried message could not be shown.', error);
		}
	});

	/* ---------- Yes / no dialog ---------- */

	var dialogQueue = Promise.resolve();

	function openDialog(message, options) {
		return new Promise(function (resolve) {
			var previous = document.activeElement;
			var overlay = create('div', 'app-dialog-overlay');
			var panel = create('div', 'app-dialog');
			panel.setAttribute('role', 'alertdialog');
			panel.setAttribute('aria-modal', 'true');
			panel.setAttribute('aria-describedby', 'appDialogMessage');
			if (options.title) {
				var title = create('h2', 'app-dialog__title', options.title);
				title.id = 'appDialogTitle';
				panel.setAttribute('aria-labelledby', 'appDialogTitle');
				panel.appendChild(title);
			}
			var body = create('p', 'app-dialog__message', message);
			body.id = 'appDialogMessage';
			panel.appendChild(body);

			var actions = create('div', 'app-dialog__actions');
			var cancel = create('button', 'app-dialog__button', options.cancelLabel || text('cancel'));
			cancel.type = 'button';
			var accept = create('button', 'app-dialog__button app-dialog__button--primary'
				+ (options.danger ? ' app-dialog__button--danger' : ''), options.okLabel || text('ok'));
			accept.type = 'button';
			actions.appendChild(cancel);
			actions.appendChild(accept);
			panel.appendChild(actions);
			overlay.appendChild(panel);

			function close(answer) {
				document.removeEventListener('keydown', onKey, true);
				overlay.remove();
				if (previous && typeof previous.focus === 'function') previous.focus();
				resolve(answer);
			}
			function onKey(event) {
				if (event.key === 'Escape') {
					event.preventDefault();
					event.stopPropagation();
					close(false);
				} else if (event.key === 'Tab') {
					event.preventDefault();
					(document.activeElement === cancel ? accept : cancel).focus();
				}
			}

			cancel.addEventListener('click', function () { close(false); });
			accept.addEventListener('click', function () { close(true); });
			overlay.addEventListener('click', function (event) {
				event.stopPropagation();
				if (event.target === overlay) close(false);
			});
			document.addEventListener('keydown', onKey, true);
			document.body.appendChild(overlay);
			(options.danger ? cancel : accept).focus();
		});
	}

	/* Resolves true only when the person confirms. Dialogs open one at a time. */
	function confirmDialog(message, options) {
		var result = dialogQueue.then(function () {
			return openDialog(String(message), options || {});
		});
		dialogQueue = result.catch(function () {});
		return result;
	}

	/* ---------- Field validation ---------- */

	function invalid(field, message) {
		var node = typeof field === 'string' ? document.getElementById(field) : field;
		if (message) toast(message, { type: 'warning' });
		if (!node) return;
		if (node.appPlace) {
			node.appPlace.markInvalid();
			return;
		}
		node.classList.add('app-invalid');
		if (typeof node.focus === 'function') node.focus();
		var clear = function () {
			node.classList.remove('app-invalid');
			node.removeEventListener('input', clear);
			node.removeEventListener('change', clear);
		};
		node.addEventListener('input', clear);
		node.addEventListener('change', clear);
	}

	/* ---------- Place search ---------- */

	var searchCount = 0;
	var glass = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.6-3.6"></path></svg>';

	function parsePlace(value) {
		var parts = String(value || '').split('|');
		return parts.length > 1 ? { place: parts[0], timezone: parts[1], country: parts[2] || '' } : null;
	}

	function label(value) {
		var parsed = parsePlace(value);
		if (!parsed) return String(value || '');
		return parsed.country ? parsed.place + ', ' + parsed.country : parsed.place;
	}

	/* The list, keyboard handling and requests shared by both kinds of field. */
	function searchList(input, onPick) {
		var listId = 'appPlaceList' + (++searchCount);
		var list = create('div', 'app-place__list');
		list.id = listId;
		list.setAttribute('role', 'listbox');
		list.hidden = true;
		var status = create('div', 'app-place__status');
		status.setAttribute('role', 'status');
		status.hidden = true;
		input.setAttribute('role', 'combobox');
		input.setAttribute('aria-autocomplete', 'list');
		input.setAttribute('aria-controls', listId);
		input.setAttribute('aria-expanded', 'false');
		input.setAttribute('autocomplete', 'off');

		var timer = null;
		var request = null;
		var sequence = 0;
		var active = -1;

		function close() {
			window.clearTimeout(timer);
			sequence += 1;
			if (request) request.abort();
			list.hidden = true;
			status.hidden = true;
			list.textContent = '';
			active = -1;
			input.setAttribute('aria-expanded', 'false');
			input.removeAttribute('aria-activedescendant');
		}

		function say(message, retry) {
			list.hidden = true;
			list.textContent = '';
			input.setAttribute('aria-expanded', 'false');
			status.textContent = message;
			if (retry) {
				var button = create('button', 'app-place__retry', text('retry'));
				button.type = 'button';
				button.addEventListener('mousedown', function (event) { event.preventDefault(); });
				button.addEventListener('click', function (event) {
					event.preventDefault();
					search();
				});
				status.appendChild(button);
			}
			status.hidden = false;
		}

		function pick(place) {
			close();
			onPick(place);
		}

		function show(places) {
			list.textContent = '';
			active = -1;
			places.forEach(function (place, index) {
				var option = create('button', 'app-place__option');
				option.type = 'button';
				option.id = listId + '-' + index;
				option.setAttribute('role', 'option');
				option.setAttribute('aria-selected', 'false');
				option.appendChild(create('span', 'app-place__name', place.place));
				option.appendChild(create('span', 'app-place__meta', place.country + ' · ' + place.timezone));
				/* keep focus in the field until the tap has registered */
				option.addEventListener('mousedown', function (event) { event.preventDefault(); });
				option.addEventListener('click', function (event) {
					event.preventDefault();
					event.stopPropagation();
					pick(place);
				});
				list.appendChild(option);
			});
			status.hidden = true;
			list.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		}

		function search() {
			var term = input.value.trim();
			if (request) request.abort();
			var current = ++sequence;
			request = window.AbortController ? new AbortController() : null;
			say(text('searching'));
			window.fetch(appRoot + 'backend-search.php?format=json&term=' + encodeURIComponent(term), {
				headers: { 'X-Requested-With': 'XMLHttpRequest' },
				credentials: 'same-origin',
				signal: request ? request.signal : undefined
			}).then(function (response) {
				if (!response.ok) throw new Error('Place search returned status ' + response.status);
				return response.json();
			}).then(function (places) {
				if (current !== sequence) return;
				if (!Array.isArray(places)) throw new Error('Place search returned an unexpected reply');
				if (places.length) {
					show(places);
				} else {
					say(text('noPlaces'));
				}
			}).catch(function (error) {
				if (current !== sequence || (error && error.name === 'AbortError')) return;
				console.error(error);
				say(navigator.onLine === false ? text('offline') : text('searchFailed'), true);
			});
		}

		function move(step) {
			var options = list.querySelectorAll('.app-place__option');
			if (list.hidden || !options.length) return;
			if (active >= 0) options[active].setAttribute('aria-selected', 'false');
			active = (active + step + options.length) % options.length;
			options[active].setAttribute('aria-selected', 'true');
			options[active].scrollIntoView({ block: 'nearest' });
			input.setAttribute('aria-activedescendant', options[active].id);
		}

		input.addEventListener('input', function () {
			close();
			var term = input.value.trim();
			if (!term) return;
			if (term.length < 3) {
				say(text('placeHint'));
				return;
			}
			timer = window.setTimeout(search, 250);
		});
		input.addEventListener('keydown', function (event) {
			if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
				event.preventDefault();
				move(event.key === 'ArrowDown' ? 1 : -1);
			} else if (event.key === 'Enter' && !list.hidden) {
				event.preventDefault();
				var options = list.querySelectorAll('.app-place__option');
				if (options.length) options[active < 0 ? 0 : active].click();
			} else if (event.key === 'Escape' && (!list.hidden || !status.hidden)) {
				event.preventDefault();
				event.stopPropagation();
				close();
			}
		});
		input.addEventListener('blur', function () {
			window.setTimeout(function () {
				var box = input.closest('.app-place');
				if (box && box.contains(document.activeElement)) return;
				close();
			}, 150);
		});

		return { list: list, status: status, close: close };
	}

	/* Magnifier, text field and clear button around an input. */
	function wrap(input) {
		var box = create('div', 'app-place');
		var control = create('div', 'app-place__control');
		var icon = create('span', 'app-place__icon');
		icon.innerHTML = glass;
		var clear = create('button', 'app-place__clear', '×');
		clear.type = 'button';
		clear.setAttribute('aria-label', text('clear'));
		input.parentNode.insertBefore(box, input);
		box.appendChild(control);
		control.appendChild(icon);
		control.appendChild(input);
		control.appendChild(clear);
		input.classList.add('app-place__input');
		clear.addEventListener('mousedown', function (event) { event.preventDefault(); });
		return { box: box, control: control, clear: clear };
	}

	/*
	 * For pages that keep their own hidden fields: the input stays as it is and
	 * the page is told what was chosen.
	 *   options.onSelect(place)  place = {place, timezone, country}
	 *   options.onInput()        the person is typing, so any earlier choice is stale
	 *   options.display(place)   text to leave in the field (default "Place, Country")
	 */
	function bindPlace(input, options) {
		if (!input || input.appPlace) return;
		options = options || {};
		var parts = wrap(input);
		var chosen = input.value;
		var list = searchList(input, function (place) {
			chosen = options.display ? options.display(place) : place.place + ', ' + place.country;
			input.value = chosen;
			input.setCustomValidity('');
			parts.box.classList.remove('is-invalid');
			sync();
			if (options.onSelect) options.onSelect(place);
		});
		parts.box.appendChild(list.status);
		parts.box.appendChild(list.list);

		function sync() {
			parts.clear.hidden = !input.value;
		}
		input.addEventListener('input', function () {
			parts.box.classList.remove('is-invalid');
			sync();
			if (options.onInput) options.onInput();
		});
		input.addEventListener('focus', function () {
			sync();
			input.select();
		});
		parts.clear.addEventListener('click', function () {
			input.value = '';
			list.close();
			sync();
			if (options.onInput) options.onInput();
			input.focus();
		});
		sync();

		input.appPlace = {
			markInvalid: function () {
				parts.box.classList.add('is-invalid');
				input.focus();
			},
			refresh: sync,
			close: list.close
		};
	}

	/*
	 * For fields that submit "Place|TimeZone|Country" themselves (data-place-search).
	 * The original input keeps its id, name and value and becomes hidden; a new
	 * field shows the friendly name. Page code that sets .value still works.
	 */
	function enhancePlace(source) {
		if (!source || source.appPlace) return;
		var native = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
		var display = create('input');
		/* "search" keeps old page handlers for text inputs away from this field */
		display.type = 'search';
		display.id = (source.id || 'appPlace' + searchCount) + '_search';
		display.placeholder = source.getAttribute('placeholder') || '';
		display.disabled = source.disabled;
		display.setAttribute('autocapitalize', 'words');
		display.setAttribute('enterkeyhint', 'search');
		var labelNode = source.id && document.querySelector('label[for="' + source.id + '"]');
		if (labelNode) {
			labelNode.htmlFor = display.id;
		} else {
			display.setAttribute('aria-label', source.getAttribute('aria-label') || display.placeholder);
		}

		var wrapper = source.parentNode;
		Array.prototype.slice.call(wrapper.children).forEach(function (child) {
			if (child.classList.contains('result')) child.remove();
		});
		source.parentNode.insertBefore(display, source);
		var parts = wrap(display);
		var chosen = parsePlace(native.get.call(source)) ? native.get.call(source) : '';

		function raw() {
			return native.get.call(source);
		}
		function show(value) {
			display.value = label(value);
			parts.clear.hidden = !display.value;
		}
		function store(value) {
			native.set.call(source, value);
			if (parsePlace(value)) {
				chosen = value;
				parts.box.classList.remove('is-invalid');
				note.hidden = true;
			}
		}

		var note = create('div', 'app-place__note', text('pick'));
		note.hidden = true;
		var list = searchList(display, function (place) {
			var value = [place.place, place.timezone, place.country].join('|');
			store(value);
			show(value);
			source.dispatchEvent(new Event('change', { bubbles: true }));
			source.dispatchEvent(new CustomEvent('place:select', { bubbles: true, detail: place }));
		});
		parts.box.appendChild(list.status);
		parts.box.appendChild(list.list);
		parts.box.appendChild(note);
		parts.box.appendChild(source);
		source.type = 'hidden';
		source.removeAttribute('onfocus');
		source.removeAttribute('onblur');

		Object.defineProperty(source, 'value', {
			configurable: true,
			get: raw,
			set: function (value) {
				store(value);
				show(raw());
			}
		});

		display.addEventListener('input', function () {
			/* same as before: what was typed is submitted and fails the page's check */
			native.set.call(source, display.value.trim());
			parts.clear.hidden = !display.value;
			parts.box.classList.remove('is-invalid');
			note.hidden = true;
		});
		display.addEventListener('focus', function () {
			display.select();
		});
		display.addEventListener('blur', function () {
			window.setTimeout(function () {
				if (parts.box.contains(document.activeElement)) return;
				if (!display.value.trim()) {
					if (chosen) {
						native.set.call(source, chosen);
						show(chosen);
					}
				} else if (!parsePlace(raw())) {
					note.hidden = false;
				}
			}, 160);
		});
		parts.clear.addEventListener('click', function () {
			display.value = '';
			native.set.call(source, '');
			parts.clear.hidden = true;
			note.hidden = true;
			list.close();
			display.focus();
		});
		show(raw());

		source.appPlace = {
			markInvalid: function () {
				parts.box.classList.add('is-invalid');
				display.focus();
			},
			close: list.close
		};
	}

	whenReady(function () {
		Array.prototype.forEach.call(document.querySelectorAll('input[data-place-search]'), enhancePlace);
	});

	window.AppUI = {
		isEnglish: isEnglish,
		text: text,
		toast: toast,
		toastNext: toastNext,
		confirm: confirmDialog,
		invalid: invalid,
		bindPlace: bindPlace,
		enhancePlace: enhancePlace
	};

	/* showToast(message, milliseconds) is the older form and still works. */
	window.showToast = function (message, options) {
		toast(message, typeof options === 'number' ? { duration: options } : options);
	};
	/* Safety net: anything that still calls alert() gets a toast, not a system dialog. */
	window.alert = function (message) {
		toast(message, { type: 'warning' });
	};
}());
