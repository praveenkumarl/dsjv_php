/* Turns a long <select data-chart-picker> into a list that can be searched. The select stays the
   source of truth: its value and change event work exactly as before. */
(function () {
	'use strict';
	var LIMIT = 100; // rows drawn at once; typing narrows the rest

	function enhance(select) {
		if (select.dataset.pickerReady) return;
		select.dataset.pickerReady = '1';
		var english = document.documentElement.lang.indexOf('en') === 0 || select.dataset.lang === 'english';
		var box = document.createElement('div');
		var button = document.createElement('button');
		var panel = document.createElement('div');
		var search = document.createElement('input');
		var list = document.createElement('ul');
		var note = document.createElement('small');

		box.className = 'chart-picker';
		button.type = 'button';
		button.className = 'chart-picker-button';
		button.setAttribute('aria-expanded', 'false');
		if (select.id) button.id = select.id + 'Button';
		panel.className = 'chart-picker-panel';
		panel.hidden = true;
		search.type = 'search';
		search.autocomplete = 'off';
		search.placeholder = english ? 'Search name, date or place' : 'பெயர், தேதி, ஊர் தேடவும்';
		search.setAttribute('aria-label', search.placeholder);
		panel.append(search, list, note);
		box.append(button, panel);
		select.after(box);
		select.hidden = true;
		select.style.display = 'none';
		var label = select.id && document.querySelector('label[for="' + select.id + '"]');
		if (label && button.id) label.htmlFor = button.id;

		function sync() {
			var option = select.options[select.selectedIndex];
			var name = document.createElement('span');
			button.textContent = '';
			name.textContent = option ? option.textContent.trim() : '';
			button.append(name);
			if (option && option.dataset.sub) {
				var sub = document.createElement('small');
				sub.textContent = option.dataset.sub;
				button.append(sub);
			}
		}
		function close() {
			panel.hidden = true;
			button.setAttribute('aria-expanded', 'false');
		}
		function pick(value) {
			var changed = select.value !== value;
			select.value = value;
			sync();
			close();
			button.focus();
			if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
		}
		function matches() {
			var words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
			return Array.prototype.filter.call(select.options, function (option) {
				var text = (option.textContent + ' ' + (option.dataset.sub || '')).toLowerCase();
				return !option.hasAttribute('data-placeholder') && words.every(function (word) { return text.indexOf(word) !== -1; });
			});
		}
		function draw() {
			var found = matches();
			list.textContent = '';
			found.slice(0, LIMIT).forEach(function (option) {
				var row = document.createElement('li');
				var choose = document.createElement('button');
				var name = document.createElement('span');
				choose.type = 'button';
				name.textContent = option.textContent.trim();
				choose.append(name);
				if (option.dataset.sub) {
					var sub = document.createElement('small');
					sub.textContent = option.dataset.sub;
					choose.append(sub);
				}
				if (option.value === select.value) choose.setAttribute('aria-current', 'true');
				choose.addEventListener('click', function () { pick(option.value); });
				row.append(choose);
				list.append(row);
			});
			var charts = found.filter(function (option) { return option.value !== ''; }).length;
			note.textContent = !found.length
				? (english ? 'No match' : 'பொருத்தம் இல்லை')
				: found.length > LIMIT ? (english ? 'Type to narrow ' + charts + ' charts' : charts + ' ஜாதகங்கள்; தேட தட்டச்சு செய்யவும்') : '';
		}

		button.addEventListener('click', function () {
			if (!panel.hidden) { close(); return; }
			search.value = '';
			draw();
			panel.hidden = false;
			button.setAttribute('aria-expanded', 'true');
			search.focus();
		});
		search.addEventListener('input', draw);
		search.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter') return;
			event.preventDefault(); // Enter picks the first match instead of sending the form
			var first = matches()[0];
			if (first) pick(first.value);
		});
		box.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') { close(); button.focus(); }
		});
		document.addEventListener('click', function (event) {
			if (!box.contains(event.target)) close();
		});
		select.addEventListener('change', sync);
		sync();
	}

	window.ChartPicker = enhance;
	Array.prototype.forEach.call(document.querySelectorAll('select[data-chart-picker]'), enhance);
}());
