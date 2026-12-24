// bottom bar (app_nav.php): opens and closes the New, Saved and More sheets
(function () {
	var root = document.querySelector('.app-nav-root');
	if (!root) return;
	// a page shown inside another page uses the outer page's bar
	if (window.self !== window.top) { root.remove(); return; }

	document.documentElement.classList.add('has-app-nav');
	var backdrop = root.querySelector('.app-sheet-backdrop');
	var opener = null;

	function close(returnFocus) {
		if (!opener) return;
		document.getElementById(opener.getAttribute('aria-controls')).hidden = true;
		backdrop.hidden = true;
		opener.setAttribute('aria-expanded', 'false');
		if (returnFocus) opener.focus();
		opener = null;
	}

	function open(button) {
		var sheet = document.getElementById(button.getAttribute('aria-controls'));
		close(false);
		sheet.hidden = false;
		backdrop.hidden = false;
		button.setAttribute('aria-expanded', 'true');
		opener = button;
		sheet.focus({ preventScroll: true });
	}

	root.addEventListener('click', function (event) {
		var button = event.target.closest('[data-app-sheet]');
		if (button) {
			if (button === opener) close(true); else open(button);
		} else if (event.target === backdrop || event.target.closest('.app-sheet-close')) {
			close(true);
		} else if (event.target.closest('.app-sheet a')) {
			close(false);
		}
	});

	document.addEventListener('keydown', function (event) {
		if (!opener) return;
		if (event.key === 'Escape') { event.stopPropagation(); close(true); return; }
		if (event.key !== 'Tab') return;
		var items = document.getElementById(opener.getAttribute('aria-controls')).querySelectorAll('a, button');
		var first = items[0], last = items[items.length - 1];
		if (event.shiftKey && (document.activeElement === first || !Array.prototype.includes.call(items, document.activeElement))) { event.preventDefault(); last.focus(); }
		else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
	});

	// coming back with the phone's Back button must not show an open sheet
	window.addEventListener('pageshow', function () { close(false); });

	// the header may sit in a container that would trap a fixed bar, so the bar moves to the body
	function toBody() { if (root.parentElement !== document.body) document.body.appendChild(root); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', toBody); else toBody();
})();
