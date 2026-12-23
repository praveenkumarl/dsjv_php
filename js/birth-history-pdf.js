/* PDF download from the saved charts list. The chosen chart is built in a hidden frame,
   so the reports and their file names are the same as on the birth chart page. */
(function () {
	'use strict';
	var FRAME = 'historyPdfFrame';
	var REPORTS = {
		birth_chart_onepage: 'One-Page-Birth-Chart',
		birth_chart_full: 'Full-Birth-Chart',
		birth_chart_parigaaram: 'Remedies',
		birth_chart_wallpaper: 'Birth-Wallpaper'
	};
	var job = null; // the chart and report chosen last

	function english() { return birthHistoryMessages.language === 'English'; }
	// read by the shared download menu
	if (typeof window.currentLanguage === 'undefined') window.currentLanguage = english() ? 'english' : 'tamil';

	function loader(on) {
		if (window.PdfLoader) PdfLoader[on ? 'show' : 'hide']();
	}

	function fail(current) {
		if (current !== job) return;
		discard();
		alert(english() ? 'The PDF could not be generated. Please try again.' : 'PDF உருவாக்க முடியவில்லை. மீண்டும் முயற்சிக்கவும்.');
	}

	function discard() {
		if (!job) return;
		clearTimeout(job.timer);
		if (job.frame) job.frame.remove();
		if (job.busy) loader(false);
		job = null;
	}

	function done(current) {
		if (current !== job || !current.busy) return;
		current.busy = false;
		clearTimeout(current.timer);
		loader(false);
	}

	function busy(current) {
		if (!current.busy) {
			current.busy = true;
			loader(true);
		}
		clearTimeout(current.timer);
		current.timer = setTimeout(function () { fail(current); }, 90000);
	}

	// Load the birth chart page for one saved chart without leaving the list.
	function openChart(current) {
		return new Promise(function (resolve, reject) {
			var frame = document.createElement('iframe');
			frame.name = FRAME;
			frame.title = 'PDF';
			frame.tabIndex = -1;
			frame.setAttribute('aria-hidden', 'true');
			frame.style.cssText = 'position:fixed;left:-1200px;top:0;width:820px;height:1123px;border:0;opacity:0;pointer-events:none;';
			current.frame = frame;
			document.body.appendChild(frame);
			frame.addEventListener('load', function () {
				var page = frame.contentWindow;
				var tries = 0;
				(function ready() {
					if (current !== job) return;
					if (page.location.href !== 'about:blank' && page.document.readyState === 'complete' &&
						typeof page.dispatchBirthChartPdf === 'function') {
						setTimeout(function () { resolve(page); }, 500);
					} else if (++tries > 50) {
						reject(new Error('The chart could not be opened.'));
					} else {
						setTimeout(ready, 200);
					}
				})();
			});
			var form = document.getElementById('hiddenViewBirthChart');
			var values = {
				birthPlace: 'data-place', birthName: 'data-name', birthSex: 'data-sex',
				birthDate: 'data-date', birthTime: 'data-time', birthNotes: 'data-notes',
				birthRowId: 'data-birth-chart-row'
			};
			Object.keys(values).forEach(function (id) {
				document.getElementById(id).value = current.card.getAttribute(values[id]) || '';
			});
			document.getElementById('birthLanguage').value = birthHistoryMessages.language;
			document.getElementById('birthNumerology').value = '0';
			form.action = 'Birth_Chart.php';
			form.target = FRAME;
			form.submit();
			form.target = '';
		});
	}

	// In the app, hand the finished file to the app and then clear the loader.
	function connectBridge(current, page) {
		var bridge = window.FlutterPdfBridge;
		if (!bridge) return;
		page.FlutterPdfBridge = {
			postMessage: function (message) {
				bridge.postMessage(message);
				var data = {};
				try { data = JSON.parse(message); } catch (error) { /* not JSON */ }
				if (!data.type) done(current);
			}
		};
	}

	function generate(current) {
		busy(current);
		var page = current.page;
		var run = page.dispatchBirthChartPdf(current.action, null);
		Promise.resolve(run).then(function () {
			// the one-page report works in a frame of its own; wait for that to finish
			(function settle() {
				if (current !== job) return;
				if (page.document.getElementById('onePageBirthChartPdfFrame')) return setTimeout(settle, 500);
				done(current);
			})();
		}).catch(function () { fail(current); });
	}

	function choose(card, action) {
		discard();
		var current = job = { card: card, action: action, busy: false };
		busy(current);
		openChart(current).then(function (page) {
			if (current !== job) return;
			current.page = page;
			connectBridge(current, page);
			if (!window.FlutterPdfBridge) return generate(current);
			// Ask only once the chart is ready, so the app's time limit covers just the PDF.
			done(current);
			window.FlutterPdfBridge.postMessage(JSON.stringify({
				type: 'open_pdf_options',
				filename: page.birthPdfName(REPORTS[action]),
				action: action
			}));
		}).catch(function () { fail(current); });
	}

	// The app calls this when Download or Share is tapped.
	window.displayOnePagePanchang = function () {
		if (job && job.page && !job.busy) generate(job);
	};

	document.addEventListener('click', function (event) {
		var button = event.target.closest && event.target.closest('[data-chart-pdf]');
		if (!button) return;
		var card = button.closest('.birth-chart-card');
		window.openBirthDownloadMenu(function (action) { choose(card, action); });
	});
})();
