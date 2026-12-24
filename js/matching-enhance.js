// fills the score card from the calculated mark and the pass/fail ticks in the results
document.addEventListener('DOMContentLoaded', function () {
	var card = document.querySelector('.mo-score');
	var mark = document.getElementById('matching_mark');
	if (!card || !mark) return;

	var percent = parseInt(mark.textContent, 10);
	if (isNaN(percent)) return;
	var tone = percent >= 60 ? 'good' : (percent >= 40 ? 'average' : 'poor');

	card.dataset.tone = tone;
	card.querySelector('.mo-score-ring').style.setProperty('--mo-percent', Math.min(percent, 100));
	card.querySelector('.mo-score-ring').textContent = percent + '%';
	card.querySelector('.mo-score-text strong').textContent = card.getAttribute('data-' + tone);

	var results = document.getElementById('matching-panel-results');
	// js/matching-pdf-rules.js has already marked each rule row
	var passed = results ? results.querySelectorAll('.mp-rule.mp-pass').length : 0;
	var failed = results ? results.querySelectorAll('.mp-rule.mp-fail').length : 0;
	card.querySelector('.mo-pass').textContent = '\u2713 ' + passed;
	card.querySelector('.mo-fail').textContent = '\u2715 ' + failed;
	card.hidden = false;
	buildSummary(results, percent, tone, card);
});

// replaces the plain "score" and "rating key" rows with one card: figure, scale and bands
function buildSummary(results, percent, tone, card) {
	var score = results && results.querySelector('[class*="divMatchingResult"]');
	if (!score) return;
	var scoreRow = score.parentElement;
	var keyRow = scoreRow.nextElementSibling;
	if (!keyRow || !keyRow.querySelector('.bi')) return;

	var bands = [['poor', '0-40'], ['average', '40-60'], ['good', '60-100']];
	var summary = document.createElement('div');
	summary.className = 'mo-summary-score';
	summary.dataset.tone = tone;
	summary.innerHTML = '<div class="mo-ss-head"><span></span><b></b></div>' +
		'<div class="mo-ss-scale"><i></i><i></i><i></i><u></u></div>' +
		'<div class="mo-ss-bands">' + bands.map(function (band) {
			return '<div data-band="' + band[0] + '"><strong></strong><small>' + band[1] + '</small></div>';
		}).join('') + '</div>';

	summary.querySelector('.mo-ss-head span').textContent = scoreRow.firstElementChild.textContent.trim();
	summary.querySelector('.mo-ss-head b').textContent = percent + '%';
	summary.querySelector('u').style.left = Math.max(2, Math.min(percent, 98)) + '%';
	// band names as the page already words them (Tamil or English)
	var names = keyRow.lastElementChild.textContent.split(/\(\d+-\d+\)/).map(function (name) { return name.trim(); }).filter(Boolean);
	Array.prototype.forEach.call(summary.querySelectorAll('[data-band]'), function (box, i) {
		box.querySelector('strong').textContent = names[i] || card.getAttribute('data-' + box.dataset.band);
		if (box.dataset.band === tone) box.classList.add('is-current');
	});

	scoreRow.parentElement.insertBefore(summary, scoreRow);
	scoreRow.remove();
	keyRow.remove();
}
