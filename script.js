//to avoid session timout, send a msg to server
var refreshTime = 600000; // every 10 minutes in milliseconds
window.setInterval( function() {
$.ajax({
	cache: false,
	type: "GET",
	url: "refreshSession.php",
	success: function(data) {
	}
});
}, refreshTime );

// Language selector helpers
function setLanguage(lang) {
	// set cookie for 1 year
	document.cookie = 'language=' + lang + ';path=/;max-age=' + (60*60*24*365);
	// update visible label if present
	var lbl = document.getElementById('currentLangLabel');
	if(lbl) lbl.textContent = (lang === 'english') ? 'E' : 'த';
	var message = (lang === 'english') ? 'Language changed to English' : 'தமிழ் மொழிக்கு மாற்றப்பட்டது';
	// Inform server (if logged-in) so DB and session are updated, then reload
	try {
		fetch('set_user_lang.php', {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: 'lang=' + encodeURIComponent(lang)
		}).then(function(resp){
			// Try to parse response and show toast, then reload shortly so user sees message
			resp.json().then(function(json){
				showToast(message, 900);
				setTimeout(function(){ window.location.reload(); }, 900);
			}).catch(function(){
				// fallback
				showToast(message, 700);
				setTimeout(function(){ window.location.reload(); }, 700);
			});
		}).catch(function(){
			// network error
			showToast(message, 700);
			setTimeout(function(){ window.location.reload(); }, 700);
		});
	} catch (e) {
		window.location.reload();
	}
}

// js/app-ui.js supplies showToast; this stands in on a page that does not load it.
if (!window.showToast) window.showToast = function(message, duration) {
	duration = duration || 1500;
	var existing = document.getElementById('siteToast');
	if (existing) existing.remove();
	var t = document.createElement('div');
	t.id = 'siteToast';
	t.className = 'site-toast';
	t.textContent = message;
	document.body.appendChild(t);
	// show animation
	requestAnimationFrame(function(){
		t.classList.add('visible');
	});
	setTimeout(function(){
		t.classList.remove('visible');
		setTimeout(function(){ if(t.parentNode) t.parentNode.removeChild(t); }, 300);
	}, duration);
};

function getCookie(name){
	var m = document.cookie.match('(^|;)\\s*'+name+'\\s*=\\s*([^;]+)');
	return m ? m.pop() : '';
}

var appTextSizeSteps = [100, 125, 150];
function getAppTextSize() {
	var stored = parseInt(getCookie('appTextSize'), 10);
	return appTextSizeSteps.indexOf(stored) === -1 ? 100 : stored;
}

function applyAppTextSize(size, persist) {
	if (appTextSizeSteps.indexOf(size) === -1) return;
	document.documentElement.style.setProperty('--app-text-size-adjust', size + '%');
	document.documentElement.style.setProperty('--app-text-scale', size / 100);
	if (persist) {
		document.cookie = 'appTextSize=' + size + ';path=/;max-age=' + (60*60*24*365) + ';SameSite=Lax';
	}
}

applyAppTextSize(getAppTextSize(), false);

function toggleLanguage(){
	var cur = getCookie('language') || 'tamil';
	var next = (cur === 'english') ? 'tamil' : 'english';
	setLanguage(next);
}

function toggleLangDropdown() {
	var dd = document.getElementById('langDropdown');
	if(!dd) return;
	dd.style.display = (dd.style.display === 'block') ? 'none' : 'block';
}

// close dropdown on outside click
document.addEventListener('click', function(e){
	var dd = document.getElementById('langDropdown');
	var btn = document.querySelector('.lang-btn');
	if(!dd || !btn) return;
	if(!btn.contains(e.target) && !dd.contains(e.target)) {
		dd.style.display = 'none';
	}
});

// Inject compact language links for mobile navbars (if not already present)
// Modern mobile FAB language control
document.addEventListener('DOMContentLoaded', function(){
	var columnMenu = document.querySelector('.column-menu');
	var appTopbar = columnMenu && columnMenu.querySelector('.app-topbar');
	if (appTopbar && appTopbar.parentElement !== columnMenu) {
		columnMenu.insertBefore(appTopbar, columnMenu.firstElementChild);
	}

	var pagePanel = document.querySelector('.app-page-panel');
	var pagePath = window.location.pathname.split('/').pop().toLowerCase();
	var currentLanguage = getCookie('language') || 'tamil';
	var isEnglish = currentLanguage === 'english';
	applyAppTextSize(getAppTextSize(), false);
	var isIndexPage = document.body.classList.contains('theme-index-preview')
		|| pagePath === 'index.php'
		|| pagePath === 'indexmobile.php';
	if (!pagePanel && !isIndexPage && !document.getElementById('panchangBody')
		&& document.querySelector('.column-menu, .column-body')) {
		pagePanel = document.createElement('nav');
		pagePanel.className = 'app-page-panel';
		pagePanel.setAttribute('aria-label', isEnglish ? 'Page actions' : 'பக்க செயல்கள்');
		var homeLink = document.createElement('a');
		var homeLabel = isEnglish ? 'Home' : 'முகப்பு';
		homeLink.className = 'app-panel-home';
		homeLink.href = 'index.php';
		homeLink.setAttribute('aria-label', homeLabel);
		homeLink.title = homeLabel;
		homeLink.innerHTML = '<i class="fa fa-home" aria-hidden="true"></i>';
		var homeText = document.createElement('span');
		homeText.className = 'app-panel-label';
		homeText.textContent = homeLabel;
		homeLink.appendChild(homeText);
		pagePanel.appendChild(homeLink);
		document.body.appendChild(pagePanel);
	}

	if (pagePanel) {
		if (pagePanel.classList.contains('app-page-panel-clean-nav')) {
			document.body.classList.add('app-overlay-navigation');
		}
		if (pagePanel.parentElement !== document.body) {
			document.body.appendChild(pagePanel);
		}
		document.body.classList.add('has-app-page-panel');

		var pdfTrigger = null;
		var pdfCandidates = document.querySelectorAll('a, button, input[type="button"], input[type="submit"]');
		for (var i = 0; i < pdfCandidates.length; i++) {
			var candidate = pdfCandidates[i];
			if (candidate.closest('.app-page-panel') || candidate.disabled ||
				candidate.getAttribute('data-app-pdf-trigger') === 'exclude') continue;
			var description = [
				candidate.id,
				candidate.getAttribute('aria-label'),
				candidate.getAttribute('title'),
				candidate.value,
				candidate.textContent,
				candidate.getAttribute('onclick'),
				candidate.getAttribute('href')
			].join(' ');
			if (/pdf|html2pdf|generatepdf/i.test(description)) {
				pdfTrigger = candidate;
				break;
			}
		}

		if (pdfTrigger && !pagePanel.querySelector('.app-panel-download')) {
			var downloadLabel = isEnglish ? 'Download PDF' : 'PDF பதிவிறக்கம்';
			var downloadButton = document.createElement('button');
			downloadButton.type = 'button';
			downloadButton.className = 'app-panel-download';
			downloadButton.setAttribute('aria-label', downloadLabel);
			downloadButton.setAttribute('title', downloadLabel);
			downloadButton.innerHTML = '<span class="app-pdf-download-icon" aria-hidden="true"><i class="fa fa-file-pdf-o app-pdf-download-file"></i><i class="fa fa-download app-pdf-download-arrow"></i></span>';
			var downloadText = document.createElement('span');
			downloadText.className = 'app-panel-label';
			downloadText.textContent = document.body.classList.contains('module-birth-chart') ? 'PDF' : downloadLabel;
			downloadButton.appendChild(downloadText);
			downloadButton.addEventListener('click', function(){
				pdfTrigger.click();
			});
			pagePanel.appendChild(downloadButton);
		}
	}

	var topbarTextSizeHost = document.querySelector('.app-topbar .language-switch');
	var textSizeHost = topbarTextSizeHost
		|| pagePanel
		|| document.querySelector('.panchang-bottom-nav')
		|| document.querySelector('#favoriteModules')
		|| document.querySelector('.bottom-nav');
	if (textSizeHost && !textSizeHost.querySelector('.app-text-size-trigger')) {
		var textSizeLabel = isEnglish ? 'Text size' : 'எழுத்து அளவு';
		var textSizeTrigger = document.createElement('button');
		textSizeTrigger.type = 'button';
		textSizeTrigger.className = 'app-text-size-trigger';
		textSizeTrigger.setAttribute('aria-label', textSizeLabel);
		textSizeTrigger.setAttribute('title', textSizeLabel);
		textSizeTrigger.setAttribute('aria-expanded', 'false');
		textSizeTrigger.setAttribute('aria-controls', 'appTextSizePopover');
		var textSizeSymbol = document.createElement('span');
		textSizeSymbol.className = 'app-text-size-symbol';
		textSizeSymbol.textContent = 'A';
		var textSizeSymbolSmall = document.createElement('span');
		textSizeSymbolSmall.className = 'app-text-size-symbol-small';
		textSizeSymbolSmall.textContent = 'A';
		textSizeSymbol.appendChild(textSizeSymbolSmall);
		textSizeTrigger.appendChild(textSizeSymbol);
		textSizeHost.appendChild(textSizeTrigger);

		var textSizePopover = document.createElement('div');
		textSizePopover.className = 'app-text-size-popover';
		textSizePopover.id = 'appTextSizePopover';
		if (!topbarTextSizeHost) textSizePopover.classList.add('app-text-size-popover-floating');
		textSizePopover.hidden = true;
		textSizePopover.setAttribute('role', 'group');
		textSizePopover.setAttribute('aria-label', textSizeLabel);
		var textSizeHeading = document.createElement('strong');
		textSizeHeading.className = 'app-text-size-heading';
		textSizeHeading.textContent = textSizeLabel;
		var textSizeActions = document.createElement('div');
		textSizeActions.className = 'app-text-size-actions';
		var textSizeOptions = isEnglish ? ['Normal', 'Medium', 'Big'] : ['இயல்பு', 'நடுத்தரம்', 'பெரியது'];
		var textSizeButtons = [];
		for (var sizeOptionIndex = 0; sizeOptionIndex < appTextSizeSteps.length; sizeOptionIndex++) {
			var textSizeOption = document.createElement('button');
			textSizeOption.type = 'button';
			textSizeOption.className = 'app-text-size-option';
			textSizeOption.textContent = textSizeOptions[sizeOptionIndex];
			textSizeOption.setAttribute('aria-pressed', 'false');
			textSizeOption.setAttribute('data-size-index', sizeOptionIndex);
			textSizeOption.addEventListener('click', function() {
				var selectedSizeIndex = parseInt(this.getAttribute('data-size-index'), 10);
				applyAppTextSize(appTextSizeSteps[selectedSizeIndex], true);
				refreshTextSizeControls();
			});
			textSizeActions.appendChild(textSizeOption);
			textSizeButtons.push(textSizeOption);
		}
		textSizePopover.appendChild(textSizeHeading);
		textSizePopover.appendChild(textSizeActions);
		textSizeHost.appendChild(textSizePopover);

		var refreshTextSizeControls = function() {
			var size = getAppTextSize();
			var selectedSizeIndex = appTextSizeSteps.indexOf(size);
			for (var i = 0; i < textSizeButtons.length; i++) {
				textSizeButtons[i].setAttribute('aria-pressed', i === selectedSizeIndex ? 'true' : 'false');
			}
		};
		textSizeTrigger.addEventListener('click', function(event) {
			event.stopPropagation();
			textSizePopover.hidden = !textSizePopover.hidden;
			textSizeTrigger.setAttribute('aria-expanded', textSizePopover.hidden ? 'false' : 'true');
		});
		textSizePopover.addEventListener('click', function(event) { event.stopPropagation(); });
		document.addEventListener('click', function() {
			textSizePopover.hidden = true;
			textSizeTrigger.setAttribute('aria-expanded', 'false');
		});
		document.addEventListener('keydown', function(event) {
			if (event.key === 'Escape' && !textSizePopover.hidden) {
				textSizePopover.hidden = true;
				textSizeTrigger.setAttribute('aria-expanded', 'false');
				textSizeTrigger.focus();
			}
		});
		refreshTextSizeControls();
	}

	if(document.querySelector('#menuPanel .lang-selector')) return;
	if(document.getElementById('panchangBody')) return;
	if(document.querySelector('#panchangDock .panchang-dock-language')) return;
	if(document.querySelector('.app-topbar .language-switch')) return;

	// Only add on small screens
	if(window.innerWidth > 768) return;

	// avoid duplicate
	if(document.getElementById('fabLang')) return;

	// Create FAB container
	var fab = document.createElement('div');
	fab.id = 'fabLang';
	fab.className = 'fab-lang';

	// Button
	var btn = document.createElement('button');
	btn.className = 'fab-btn';
	btn.setAttribute('aria-label','Language / மொழி');
	btn.setAttribute('title','Language / மொழி');
	btn.innerHTML = '<i class="fa fa-language" aria-hidden="true"></i>';
	fab.appendChild(btn);

	// Popover
	var pop = document.createElement('div');
	pop.className = 'fab-popover';

	// Determine current language from cookie or global var
	var curLang = getCookie('language') || (typeof currentLanguage !== 'undefined' ? currentLanguage : 'tamil');

	// Build options so we can mark the selected one
	var btnEn = document.createElement('button');
	btnEn.className = 'fab-option';
	btnEn.setAttribute('data-lang','english');
	btnEn.textContent = 'E';
	btnEn.setAttribute('aria-label', isEnglish ? 'English' : 'ஆங்கிலம்');
	btnEn.title = isEnglish ? 'English' : 'ஆங்கிலம்';
	if(curLang === 'english') btnEn.classList.add('selected');

	var btnTa = document.createElement('button');
	btnTa.className = 'fab-option';
	btnTa.setAttribute('data-lang','tamil');
	btnTa.textContent = 'த';
	btnTa.setAttribute('aria-label', isEnglish ? 'Tamil' : 'தமிழ்');
	btnTa.title = isEnglish ? 'Tamil' : 'தமிழ்';
	if(curLang === 'tamil') btnTa.classList.add('selected');

	pop.appendChild(btnEn);
	pop.appendChild(btnTa);
	fab.appendChild(pop);

	var menuContainer = document.querySelector('#appMenu .mobile')
		|| document.querySelector('#appMenu')
		|| document.querySelector('.column-menu .mobile')
		|| document.querySelector('.column-menu');

	if (menuContainer) {
		fab.classList.add('fab-inline');
		menuContainer.appendChild(fab);
	} else {
		document.body.appendChild(fab);
	}

	// Toggle popover
	btn.addEventListener('click', function(e){
		e.stopPropagation();
		pop.classList.toggle('open');
	});

	// option clicks
	pop.addEventListener('click', function(e){
		var t = e.target;
		if(t && t.classList.contains('fab-option')){
			var lang = t.getAttribute('data-lang');
			setLanguage(lang);
		}
	});

	// close when tapping outside
	document.addEventListener('click', function(e){
		if(!fab.contains(e.target)) pop.classList.remove('open');
	});
});