/* One place to choose which PDF to download, shown as a bottom sheet. */
(function () {
	'use strict';
	var sheet = null;
	var lastFocus = null;

	function english() { return typeof currentLanguage !== 'undefined' && currentLanguage === 'english'; }

	var CHOICES = [
		['birth_chart_onepage', 'fa-file-text-o', 'ஒரு பக்க ஜாதகம்', 'One-page birth chart', 'முக்கிய விவரங்கள், ராசி, நவாம்சம், தசா', 'Key details, Rasi, Navamsam and dasa'],
		['birth_chart_full', 'fa-book', 'முழு ஜாதக அறிக்கை', 'Full birth chart', 'அனைத்து சக்கரங்கள், கிரக நிலைகள், பரிகாரம்', 'All charts, planet details and remedies'],
		['birth_chart_parigaaram', 'fa-leaf', 'பரிகாரங்கள்', 'Remedies', 'கோவில்கள் மற்றும் பரிகாரப் பட்டியல்', 'Temples and remedies'],
		['birth_chart_wallpaper', 'fa-picture-o', 'பிறப்பு வால்பேப்பர்', 'Birth wallpaper', 'உங்களுக்கு சாதகமான படங்கள்', 'Your favourable pictures']
	];

	function close() {
		if (!sheet) return;
		sheet.remove();
		sheet = null;
		document.removeEventListener('keydown', onKey);
		if (lastFocus && lastFocus.focus) lastFocus.focus();
	}

	function onKey(event) {
		if (event.key === 'Escape') close();
	}

	function node(tag, className, text) {
		var element = document.createElement(tag);
		element.className = className;
		if (text) element.textContent = text;
		return element;
	}

	// choices: another page's own list, in the same shape as CHOICES
	window.openBirthDownloadMenu = function (onChoose, choices) {
		if (sheet) return;
		var en = english();
		lastFocus = document.activeElement;
		sheet = node('div', 'bc-sheet-backdrop');
		var panel = node('div', 'bc-sheet');
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-modal', 'true');
		panel.setAttribute('aria-labelledby', 'bcSheetTitle');
		var head = node('div', 'bc-sheet-head');
		var title = node('h2', '', en ? 'Download PDF' : 'PDF பதிவிறக்கம்');
		title.id = 'bcSheetTitle';
		var shut = node('button', 'bc-sheet-close', '×');
		shut.type = 'button';
		shut.setAttribute('aria-label', en ? 'Close' : 'மூடு');
		shut.addEventListener('click', close);
		head.appendChild(title);
		head.appendChild(shut);
		panel.appendChild(head);
		(choices || CHOICES).forEach(function (choice) {
			var button = node('button', 'bc-sheet-option');
			button.type = 'button';
			button.setAttribute('data-download', choice[0]);
			var icon = node('i', 'fa ' + choice[1]);
			icon.setAttribute('aria-hidden', 'true');
			var copy = node('span', 'bc-sheet-copy');
			copy.appendChild(node('strong', '', en ? choice[3] : choice[2]));
			copy.appendChild(node('small', '', en ? choice[5] : choice[4]));
			button.appendChild(icon);
			button.appendChild(copy);
			button.addEventListener('click', function () {
				close();
				if (onChoose) onChoose(choice[0]);
				else requestBirthChartPdf(choice[0], null);
			});
			panel.appendChild(button);
		});
		sheet.appendChild(panel);
		sheet.addEventListener('click', function (event) {
			if (event.target === sheet) close();
		});
		document.body.appendChild(sheet);
		document.addEventListener('keydown', onKey);
		panel.querySelector('.bc-sheet-option').focus();
	};
})();
