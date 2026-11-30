// Oikode CT-Suite – Admin-Script
(function () {
	'use strict';

	// Auth-Methode: Token- vs. Passwort-Felder ein-/ausblenden.
	var radios = document.querySelectorAll('input[name="ct_auth_method"]');
	var tokenRows = document.querySelectorAll('.ok-auth-token');
	var pwdRows = document.querySelectorAll('.ok-auth-password');

	function refreshAuth() {
		var val = document.querySelector('input[name="ct_auth_method"]:checked');
		val = val ? val.value : 'token';
		tokenRows.forEach(function (r) { r.style.display = val === 'token' ? '' : 'none'; });
		pwdRows.forEach(function (r) { r.style.display = val === 'password' ? '' : 'none'; });
	}

	radios.forEach(function (r) { r.addEventListener('change', refreshAuth); });
	refreshAuth();

	// Media-Picker: .ok-media-field > hidden .ok-media-id + .ok-media-preview + Buttons.
	document.querySelectorAll('.ok-media-field').forEach(function (field) {
		var input = field.querySelector('.ok-media-id');
		var preview = field.querySelector('.ok-media-preview');
		var selectBtn = field.querySelector('.ok-media-select');
		var removeBtn = field.querySelector('.ok-media-remove');
		if (!input || !selectBtn) { return; }

		function setPreview(id) {
			if (preview) {
				if (id && window.okctsMedia && window.okctsMedia[id]) {
					preview.innerHTML = '<img src="' + window.okctsMedia[id] + '" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;">';
				} else {
					preview.innerHTML = '';
				}
			}
			if (removeBtn) { removeBtn.style.display = id ? '' : 'none'; }
		}

		selectBtn.addEventListener('click', function (e) {
			e.preventDefault();
			if (typeof wp === 'undefined' || !wp.media) { return; }
			var frame = wp.media({
				title: selectBtn.getAttribute('data-title') || 'Bild auswählen',
				button: { text: 'Verwenden' },
				multiple: false,
				library: { type: 'image' }
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				input.value = att.id;
				if (!window.okctsMedia) { window.okctsMedia = {}; }
				window.okctsMedia[att.id] = att.sizes && att.sizes.medium ? att.sizes.medium.url : att.url;
				setPreview(att.id);
			});
			frame.open();
		});

		if (removeBtn) {
			removeBtn.addEventListener('click', function (e) {
				e.preventDefault();
				input.value = '';
				setPreview('');
			});
		}
	});

	// Spalten-Filter (Excel-Stil): nur ein Dropdown gleichzeitig offen.
	document.querySelectorAll('.ok-col-filter').forEach(function (d) {
		d.addEventListener('toggle', function () {
			if (!d.open) { return; }
			document.querySelectorAll('.ok-col-filter[open]').forEach(function (other) {
				if (other !== d) { other.open = false; }
			});
		});
	});

	// Vorlagen-Select: .ok-template-select in derselben Tabellenzeile setzt
	// das zugehörige .ok-media-id-Feld + Vorschau.
	document.querySelectorAll('.ok-template-select').forEach(function (sel) {
		sel.addEventListener('change', function () {
			var row = sel.closest('tr');
			if (!row) { return; }
			var field = row.querySelector('.ok-media-field');
			if (!field) { return; }
			var input = field.querySelector('.ok-media-id');
			var preview = field.querySelector('.ok-media-preview');
			var removeBtn = field.querySelector('.ok-media-remove');
			var opt = sel.options[sel.selectedIndex];
			var imageId = opt && opt.value ? opt.value : '';
			var imageUrl = opt && opt.dataset.imageUrl ? opt.dataset.imageUrl : '';

			input.value = imageId;
			if (preview) {
				preview.innerHTML = imageUrl
					? '<img src="' + imageUrl + '" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;">'
					: '';
			}
			if (removeBtn) { removeBtn.style.display = imageId ? '' : 'none'; }
		});
	});
})();
