// used by the PDF and the screen: lays out each rule as: name | details | pass or fail; the calculated text is only rearranged
document.addEventListener('DOMContentLoaded', function () {
	var rows = document.querySelectorAll('#onepage .divTableRow > .divMatchingHeading, #matchingResults .divTableRow > .divPanchangHeading');
	Array.prototype.forEach.call(rows, function (name) {
		var row = name.parentElement;
		var value = name.nextElementSibling;
		var detail = value && value.querySelector('.divStarMatch');
		if (!detail) return;

		var mark = '';
		Array.prototype.slice.call(value.childNodes).forEach(function (node) {
			if (node !== detail) { mark += node.textContent; value.removeChild(node); }
		});
		mark = mark.trim();
		if (!/[\u2705\u274C]/.test(mark)) return;
		var failed = mark.indexOf('\u274C') !== -1;
		var score = mark.match(/\(\d+\/\d+\)/);

		var status = document.createElement('div');
		status.className = 'mp-status';
		status.innerHTML = '<b>' + (failed ? '\u2715' : '\u2713') + '</b>' + (score ? '<small>' + score[0].slice(1, -1) + '</small>' : '');
		row.appendChild(status);
		row.classList.add('mp-rule', failed ? 'mp-fail' : 'mp-pass');

		var lines = detail.innerHTML.split(/<br\s*\/?>/i).map(function (line) { return line.trim(); });
		while (lines.length && !lines[0]) lines.shift();
		var bride = Math.max(lines.indexOf('பெண்'), lines.indexOf('Female'));
		var groom = Math.max(lines.indexOf('ஆண்'), lines.indexOf('Male'));

		if (bride !== -1 && groom > bride) {
			// bride and groom lists side by side
			var column = function (list) {
				return '<div>' + list.filter(Boolean).map(function (line, i) { return i ? line : '<em>' + line + '</em>'; }).join('<br>') + '</div>';
			};
			detail.innerHTML = lines.slice(0, bride).filter(Boolean).join('<br>') +
				'<div class="mp-split">' + column(lines.slice(bride, groom)) + column(lines.slice(groom)) + '</div>';
		} else if (lines.length > 6 && lines.every(function (line) { return /[\u2714\u2716]/.test(line); })) {
			// star matches as a two-column checklist
			detail.innerHTML = '<div class="mp-checks">' + lines.map(function (line) {
				var bad = line.indexOf('\u2716') !== -1;
				return '<span class="' + (bad ? 'mp-no' : 'mp-yes') + '"><i>' + (bad ? '\u2715' : '\u2713') + '</i>' +
					line.replace(/[\u2714\u2716]/g, '').replace(/பொருத்தம்| Match(ing)?\b/g, '').trim() + '</span>';
			}).join('') + '</div>';
		} else {
			detail.innerHTML = lines.join('<br>');
		}
	});
});
