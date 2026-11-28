/* MiniarDise Carrousel — console : vitesse affichée, confirmations, envoi auto des photos, médiathèque. */
(function () {
	'use strict';
	var form = document.querySelector('.mocar-form');
	if (!form) { return; }

	var range = document.getElementById('mocar-speed');
	var out = document.getElementById('mocar-speed-out');
	if (range && out) { range.addEventListener('input', function () { out.textContent = range.value; }); }

	// Produit choisi : type « Promotion » proposé d'office s'il est en promotion
	var addP = document.getElementById('mocar-add-product'), addK = document.getElementById('mocar-add-kind');
	if (addP && addK) {
		addP.addEventListener('change', function () {
			var o = addP.options[addP.selectedIndex];
			if (o && o.value) { addK.value = o.getAttribute('data-promo') === '1' ? 'promo' : 'arrivage'; }
		});
	}

		// Confirmation avant suppression
	form.addEventListener('click', function (e) {
		var b = e.target.closest('[data-confirm]');
		if (b && !window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); }
	});

	// Choix des photos = envoi immédiat (en conservant les autres modifications du formulaire)
	var file = form.querySelector('input[type="file"][data-autosubmit]');
	if (file) {
		// Réduction dans le navigateur (photos de téléphone souvent > 3 Mo) : 2000 px max, JPEG qualité 0,86.
		var MAXPX = 2000;
		function shrink(f) {
			return new Promise(function (resolve) {
				if (!/^image\/(jpeg|png|webp)$/.test(f.type) || !window.createImageBitmap || !window.DataTransfer) { resolve(f); return; }
				createImageBitmap(f).then(function (bmp) {
					var k = Math.min(1, MAXPX / Math.max(bmp.width, bmp.height));
					if (k === 1 && f.size < 1.5 * 1024 * 1024) { resolve(f); return; }
					var c = document.createElement('canvas');
					c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
					c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
					c.toBlob(function (blob) {
						if (!blob || blob.size >= f.size) { resolve(f); return; }
						resolve(new File([blob], f.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
					}, 'image/jpeg', 0.86);
				}).catch(function () { resolve(f); });
			});
		}
		var busy = false;
		file.addEventListener('change', function () {
			if (busy || !file.files || !file.files.length) { return; }
			busy = true;
			var label = file.parentNode.querySelector('.mocar-btn');
			if (label) { label.textContent = 'Préparation des photos…'; }
			Promise.all(Array.prototype.slice.call(file.files, 0, 10).map(shrink)).then(function (list) {
				try {
					var dt = new DataTransfer();
					list.forEach(function (f) { dt.items.add(f); });
					file.files = dt.files;
				} catch (e) { /* navigateur ancien : envoi des originaux */ }
				if (label) { label.textContent = 'Envoi en cours…'; }
				form.querySelector('.mocar-default-submit').click();
			});
		});
	}

	// Médiathèque WordPress (administration uniquement)
	var mediaBtn = document.getElementById('mocar-media');
	if (mediaBtn && window.wp && wp.media) {
		var frame;
		mediaBtn.addEventListener('click', function () {
			if (!frame) {
				frame = wp.media({ title: 'Ajouter au carrousel', button: { text: 'Ajouter au carrousel' }, library: { type: 'image' }, multiple: true });
				frame.on('select', function () {
					var box = document.getElementById('mocar-media-ids');
					frame.state().get('selection').each(function (att) {
						var i = document.createElement('input');
						i.type = 'hidden'; i.name = 'add_ids[]'; i.value = att.id;
						box.appendChild(i);
					});
					form.querySelector('.mocar-default-submit').click();
				});
			}
			frame.open();
		});
	}
})();
