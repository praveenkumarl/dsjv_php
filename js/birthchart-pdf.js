(function(root) {
	'use strict';

	function parseDate(value) {
		if (value instanceof Date) {
			return Date.UTC(value.getFullYear(), value.getMonth(), value.getDate());
		}
		var text = String(value || '');
		var match = text.match(/^(\d{2})-(\d{2})-(\d{4})$/);
		if (match) {
			return Date.UTC(Number(match[3]), Number(match[2]) - 1, Number(match[1]));
		}
		match = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
		return match ? Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : NaN;
	}

	function formatDate(date) {
		var day = String(date.getUTCDate()).padStart(2, '0');
		var month = String(date.getUTCMonth() + 1).padStart(2, '0');
		return day + '-' + month + '-' + date.getUTCFullYear();
	}

	function formatLocalDate(date) {
		var day = String(date.getDate()).padStart(2, '0');
		var month = String(date.getMonth() + 1).padStart(2, '0');
		return day + '-' + month + '-' + date.getFullYear();
	}

	function layoutDashaTrack(dashas, birthDate, today) {
		var birth = parseDate(birthDate);
		var now = parseDate(today || new Date());
		var normalized = (dashas || []).map(function(dasha) {
			return {
				lord: dasha.lord,
				key: dasha.key,
				start: parseDate(dasha.start),
				end: parseDate(dasha.end)
			};
		}).filter(function(dasha) {
			return Number.isFinite(dasha.start) && Number.isFinite(dasha.end) && dasha.end > birth;
		}).sort(function(first, second) {
			return first.start - second.start;
		});

		if (!Number.isFinite(birth) || normalized.length === 0) {
			return { segments: [], nowLeft: 0 };
		}

		var finalEnd = normalized.reduce(function(end, dasha) {
			return Math.max(end, dasha.end);
		}, birth);
		var duration = finalEnd - birth;
		if (duration <= 0) {
			return { segments: [], nowLeft: 0 };
		}

		var segments = [];
		normalized.forEach(function(dasha, index) {
			var start = Math.max(birth, dasha.start);
			var nextStart = index + 1 < normalized.length ? normalized[index + 1].start : dasha.end;
			var end = Math.min(finalEnd, nextStart);
			if (end <= start) return;
			segments.push({
				lord: dasha.lord,
				key: dasha.key,
				start: formatDate(new Date(start)),
				end: formatDate(new Date(end)),
				left: ((start - birth) / duration) * 100,
				width: ((end - start) / duration) * 100
			});
		});

		return {
			segments: segments,
			nowLeft: Math.max(0, Math.min(100, ((now - birth) / duration) * 100))
		};
	}

	function renderDashaTracks() {
		var tracks = root.document.querySelectorAll('[data-bc-timeline]');
		Array.prototype.forEach.call(tracks, function(track) {
			var dashas;
			try {
				dashas = JSON.parse(track.getAttribute('data-bc-timeline') || '[]');
			} catch (error) {
				console.error('[birthchart-pdf] Invalid dasha timeline data', error);
				return;
			}

			var birthDate = track.getAttribute('data-bc-birth');
			var now = new Date();
			var today = parseDate(now);
			var layout = layoutDashaTrack(dashas, birthDate, now);
			var years = track.parentNode.querySelector('.bc-track-years');
			track.textContent = '';
			if (years) years.textContent = '';

			layout.segments.forEach(function(segment, index) {
				var item = root.document.createElement('span');
				item.className = 'bc-segment bc-segment-' + segment.key;
				item.style.left = segment.left + '%';
				item.style.width = segment.width + '%';
				var isLast = index === layout.segments.length - 1;
				if (today >= parseDate(segment.start)
					&& (today < parseDate(segment.end) || (isLast && today <= parseDate(segment.end)))) {
					item.classList.add('bc-segment-current');
				}
				var label = root.document.createElement('span');
				label.className = 'bc-segment-label';
				label.textContent = segment.lord;
				item.appendChild(label);
				item.setAttribute('aria-label', segment.lord + ' ' + segment.start + '–' + segment.end);
				track.appendChild(item);

				if (years) {
					var tick = root.document.createElement('span');
					tick.className = 'bc-year-tick';
					tick.style.left = segment.left + '%';
					tick.textContent = segment.start.slice(-4);
					years.appendChild(tick);
				}
			});

			var marker = root.document.createElement('span');
			marker.className = 'bc-today-marker';
			marker.style.left = layout.nowLeft + '%';
			marker.setAttribute('aria-hidden', 'true');
			track.appendChild(marker);

			var markerLabel = root.document.createElement('span');
			markerLabel.className = 'bc-today-label';
			markerLabel.style.left = Math.max(5, Math.min(95, layout.nowLeft)) + '%';
			markerLabel.textContent = (track.getAttribute('data-bc-today-label') || 'Today')
				+ ' ' + formatLocalDate(now);
			track.parentNode.appendChild(markerLabel);

			if (years) {
				var lastTick = root.document.createElement('span');
				lastTick.className = 'bc-year-end';
				lastTick.textContent = layout.segments.length ? layout.segments[layout.segments.length - 1].end.slice(-4) : '';
				years.appendChild(lastTick);
			}
		});

		var timestamp = root.document.getElementById('currentDateTime');
		if (timestamp) {
			var parts = new Intl.DateTimeFormat('en-IN', {
				weekday: 'long', day: '2-digit', month: 'long', year: 'numeric',
				hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true
			}).formatToParts(new Date());
			var part = {};
			parts.forEach(function(entry) { part[entry.type] = entry.value; });
			timestamp.textContent = part.weekday + ', ' + part.day + ' ' + part.month + ' ' + part.year
				+ ' at ' + part.hour + ':' + part.minute + ':' + part.second + ' ' + part.dayPeriod;
		}
	}

	root.layoutDashaTrack = layoutDashaTrack;
	if (typeof module === 'object' && module.exports) {
		module.exports = { layoutDashaTrack: layoutDashaTrack };
	}
	if (root.document) {
		if (root.document.readyState === 'loading') {
			root.document.addEventListener('DOMContentLoaded', renderDashaTracks);
		} else {
			renderDashaTracks();
		}
	}
})(typeof window !== 'undefined' ? window : globalThis);
