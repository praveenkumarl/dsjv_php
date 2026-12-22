/* Loader shown while a PDF is prepared, styled after the app's splash screen.
   PdfLoader.show() / PdfLoader.hide() are counted, so nested steps share one loader. */
(function () {
	'use strict';
	if (window.PdfLoader) return;
	var count = 0;
	var overlay = null;
	var PINK = '#ff4fa3', SKY = '#4fc3f7', SKY_LIGHT = '#9be7ff', VIOLET = '#8e6cff', GOLD = '#ffd27a';

	function point(angle, radius) {
		return [(Math.cos(angle) * radius).toFixed(1), (Math.sin(angle) * radius).toFixed(1)];
	}

	/* zodiac mandala: ring, ticks, 12 rashi markers, lotus petals, 8-point star, 9 planets */
	function mandala() {
		var ticks = '', rashis = '', outer = '', inner = '', planets = '', i, a, p, q;
		for (i = 0; i < 72; i++) {
			a = i * Math.PI / 36;
			p = point(a, i % 6 ? 94 : 91);
			q = point(a, 98);
			ticks += '<line x1="' + p[0] + '" y1="' + p[1] + '" x2="' + q[0] + '" y2="' + q[1] + '" stroke="' + (i % 6 ? SKY_LIGHT : PINK) + '" stroke-width="' + (i % 6 ? 0.8 : 1.6) + '"/>';
		}
		for (i = 0; i < 12; i++) {
			p = point(i * Math.PI / 6, 86);
			rashis += '<path transform="translate(' + p + ')" d="M0-5L5 0 0 5-5 0Z" fill="#fff" stroke="' + (i % 2 ? SKY : PINK) + '" stroke-width="2"/>';
			var petal = '<path transform="rotate(' + i * 30 + ')" d="M0-46C17-58 13-72 0-80C-13-72-17-58 0-46Z"/>';
			outer += petal;
			inner += petal;
		}
		var colors = [GOLD, '#e6f6ff', '#ff5c8a', '#7cf5c8', GOLD, '#ffb6d9', SKY_LIGHT, VIOLET, SKY];
		for (i = 0; i < 9; i++) {
			p = point(i * Math.PI * 2 / 9, 110);
			planets += '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="6" fill="' + colors[i] + '" opacity=".35"/><circle cx="' + p[0] + '" cy="' + p[1] + '" r="3" fill="' + colors[i] + '"/>';
		}
		return '<svg viewBox="-120 -120 240 240" aria-hidden="true">'
			+ '<g fill="none" stroke="#fff" stroke-opacity=".12"><circle r="86"/><circle r="44"/><circle r="110"/></g>'
			+ '<g class="pl-turn"><circle r="100" fill="none" stroke="' + PINK + '" stroke-width="2" stroke-dasharray="180 30" opacity=".9"/>' + ticks + '</g>'
			+ '<g class="pl-back">' + rashis + '</g>'
			+ '<g class="pl-back pl-slow" fill="' + PINK + '22" stroke="' + PINK + '" stroke-width="1.2">' + outer + '</g>'
			+ '<g class="pl-turn pl-slow"><g transform="rotate(15) scale(.72)" fill="' + SKY + '22" stroke="' + SKY + '" stroke-width="1.4">' + inner + '</g></g>'
			+ '<g class="pl-turn pl-fast" fill="none" stroke="' + GOLD + '" stroke-opacity=".75" stroke-width="1.2"><rect x="-27" y="-27" width="54" height="54"/><rect x="-27" y="-27" width="54" height="54" transform="rotate(45)"/></g>'
			+ '<g class="pl-turn pl-planets">' + planets + '</g></svg>';
	}

	var CSS = '#pdfLoader{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;background:rgba(5,11,30,.55);animation:pl-in .25s ease-out}'
		+ '#pdfLoader .pl-wheel{position:relative;width:min(60vw,60vh,240px);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,#14123d 0,#0b1b3a 62%,rgba(11,27,58,0) 72%)}'
		+ '#pdfLoader svg{width:100%;height:100%;overflow:visible}'
		+ '#pdfLoader svg g{transform-origin:0 0}'
		+ '#pdfLoader img{position:absolute;left:33%;top:33%;width:34%;height:34%;margin:0;padding:0;border:0;border-radius:50%;object-fit:contain;background:#000;box-shadow:0 0 30px 4px rgba(255,79,163,.45),0 0 44px 8px rgba(79,195,247,.35)}'
		+ '#pdfLoader .pl-turn{animation:pl-spin 16s linear infinite}#pdfLoader .pl-back{animation:pl-spin 16s linear infinite reverse}'
		+ '#pdfLoader .pl-slow{animation-duration:32s}#pdfLoader .pl-fast{animation-duration:8s}#pdfLoader .pl-planets{animation-duration:8s}'
		+ '@keyframes pl-spin{to{transform:rotate(360deg)}}@keyframes pl-in{from{opacity:0}}';

	function build() {
		var english = /^en/i.test(document.documentElement.lang)
			|| (typeof window.currentLanguage !== 'undefined' && window.currentLanguage === 'english');
		if (!document.getElementById('pdfLoaderStyle')) {
			var style = document.createElement('style');
			style.id = 'pdfLoaderStyle';
			style.textContent = CSS;
			document.head.appendChild(style);
		}
		var node = document.createElement('div');
		node.id = 'pdfLoader';
		node.setAttribute('role', 'status');
		node.setAttribute('aria-label', english ? 'Preparing your PDF' : 'உங்கள் PDF தயாராகிறது');
		node.setAttribute('data-html2canvas-ignore', 'true');
		node.innerHTML = '<div class="pl-wheel">' + mandala() + '<img src="images/dsjv_splash_logo.png" alt=""></div>';
		return node;
	}

	window.PdfLoader = {
		show: function () {
			count += 1;
			if (overlay || !document.body) return;
			overlay = build();
			document.body.appendChild(overlay);
		},
		hide: function () {
			count = Math.max(0, count - 1);
			if (count || !overlay) return;
			overlay.remove();
			overlay = null;
		}
	};
})();
