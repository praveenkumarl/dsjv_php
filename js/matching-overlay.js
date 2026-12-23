/* Bride / groom / both toggle for the matching chart. Display only. */
document.addEventListener('click', function (event) {
	var button = event.target.closest && event.target.closest('.mo-view');
	var table = document.getElementById('chart');
	if (!button || !table) return;
	var view = button.getAttribute('data-view');
	table.setAttribute('data-view', view);
	document.querySelectorAll('.mo-view').forEach(function (other) {
		other.setAttribute('aria-pressed', String(other === button));
	});
	var centre = table.querySelector('.app-chart-centre');
	if (!centre) return;
	if (view === 'both') {
		delete centre.dataset.signature; // js/chart-format.js rebuilds the two names
	} else {
		centre.textContent = button.getAttribute('data-name') || button.textContent.trim();
	}
});

/* Edit opens and closes the bride / groom input fields. */
document.addEventListener('click', function (event) {
	var button = event.target.closest && event.target.closest('.mo-edit');
	if (!button) return;
	var collapsed = document.getElementById('matchingChart').classList.toggle('is-collapsed');
	button.setAttribute('aria-expanded', String(!collapsed));
});
