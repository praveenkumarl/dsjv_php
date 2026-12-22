/* Show every date as DD-MMM-YYYY. Only visible text changes; inputs, values and data stay as they are. */
(function () {
	'use strict';
	if (window.DateDisplay) return;
	var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
	var PATTERN = /\b(?:(\d{4})-(\d{2})-(\d{2})|(\d{1,2})([-.\/])(\d{1,2}|Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\5(\d{4}))\b/g;
	var SKIP = /^(SCRIPT|STYLE|TEXTAREA|INPUT)$/;

	function two(n) { return n < 10 ? '0' + n : String(n); }

	function monthNumber(value) {
		var named = MONTHS.indexOf(value);
		return named < 0 ? parseInt(value, 10) : named + 1;
	}

	function format(text) {
		return String(text).replace(PATTERN, function (match, y1, m1, d1, d2, sep, m2, y2) {
			var year = +(y1 || y2);
			var month = y1 ? parseInt(m1, 10) : monthNumber(m2);
			var day = parseInt(y1 ? d1 : d2, 10);
			if (month < 1 || month > 12 || day < 1 || day > 31) return match;
			return two(day) + '-' + MONTHS[month - 1] + '-' + year;
		});
	}

	/* reads DD-MM-YYYY, DD-MMM-YYYY and YYYY-MM-DD */
	function parse(text) {
		var parts = /(\d{4})-(\d{2})-(\d{2})/.exec(text || '');
		if (parts) return new Date(+parts[1], +parts[2] - 1, +parts[3]);
		parts = /(\d{1,2})[-.\/](\d{1,2}|[A-Z][a-z]{2})[-.\/](\d{4})/.exec(text || '');
		return parts ? new Date(+parts[3], monthNumber(parts[2]) - 1, +parts[1]) : null;
	}

	function convert(node) {
		var parent = node.parentNode;
		if (!parent || SKIP.test(parent.nodeName) || parent.isContentEditable) return;
		/* an option without a value uses its text as the value */
		if (parent.nodeName === 'OPTION' && !parent.hasAttribute('value')) return;
		var next = format(node.nodeValue);
		if (next !== node.nodeValue) node.nodeValue = next;
	}

	function apply(root) {
		if (!root) return;
		if (root.nodeType === 3) { convert(root); return; }
		var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
		var node;
		while ((node = walker.nextNode())) convert(node);
	}

	function start() {
		apply(document.body);
		new MutationObserver(function (changes) {
			changes.forEach(function (change) {
				if (change.type === 'characterData') convert(change.target);
				else Array.prototype.forEach.call(change.addedNodes, apply);
			});
		}).observe(document.body, { childList: true, subtree: true, characterData: true });
	}

	window.DateDisplay = { format: format, parse: parse, apply: apply };
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
	else start();
})();
