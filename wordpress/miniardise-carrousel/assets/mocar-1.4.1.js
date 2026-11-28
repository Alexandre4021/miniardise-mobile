/* MiniarDise Carrousel 1.4.1 — défilement, flèches, points, pause, balayage tactile, agrandissement,
 * et fenêtre d'entrée du site (une fois par visite). Sans dépendance. */
(function () {
	'use strict';
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function init(root) {
		var slides = Array.prototype.slice.call(root.querySelectorAll('.mocar__slide'));
		var dots = Array.prototype.slice.call(root.querySelectorAll('.mocar__dot'));
		var track = root.querySelector('.mocar__track');
		var pauseBtn = root.querySelector('.mocar__pause');
		var isSlide = root.classList.contains('mocar--slide');
		var speed = Math.max(2000, parseInt(root.getAttribute('data-speed'), 10) || 5000);
		var auto = root.getAttribute('data-autoplay') === '1' && slides.length > 1;
		var current = 0, timer = null, userPaused = reduce, hover = false, focus = false;
		var cta = root.querySelector('.mocar__cta');
		var badge = root.querySelector('.mocar__badge');

		// Agrandissement plein écran de la photo affichée (affiches, calendriers : texte lisible sur téléphone)
		var zoomBtn = root.querySelector('.mocar__zoom');
		var lb = root.querySelector('.mocar__lb');
		if (zoomBtn && lb && typeof lb.showModal === 'function') {
			var lbImg = lb.querySelector('.mocar__lb-img');
			zoomBtn.addEventListener('click', function () {
				var s = slides[current];
				lbImg.src = s.getAttribute('data-full') || (s.querySelector('img') || {}).src || '';
				lbImg.alt = s.getAttribute('data-alt') || '';
				stop();
				lb.showModal();
			});
			lb.querySelector('.mocar__lb-close').addEventListener('click', function () { lb.close(); });
			lb.addEventListener('click', function (e) { if (e.target === lb) { lb.close(); } });
			lb.addEventListener('close', function () { lbImg.removeAttribute('src'); zoomBtn.focus(); restart(); });
		} else if (zoomBtn) {
			// Navigateur sans <dialog> : ouverture de la photo dans un nouvel onglet
			zoomBtn.addEventListener('click', function () { window.open(slides[current].getAttribute('data-full'), '_blank', 'noopener'); });
		}

		if (slides.length < 2) { return; }
		if (reduce && auto) { root.classList.add('is-paused'); }

		function go(i, fromUser) {
			var n = slides.length;
			current = ((i % n) + n) % n;
			slides.forEach(function (s, k) {
				var on = k === current;
				s.classList.toggle('is-active', on);
				if (on) { s.removeAttribute('aria-hidden'); } else { s.setAttribute('aria-hidden', 'true'); }
				var a = s.querySelector('a');
				if (a) { if (on) { a.removeAttribute('tabindex'); } else { a.setAttribute('tabindex', '-1'); } }
				if (on) { var img = s.querySelector('img[loading="lazy"]'); if (img) { img.loading = 'eager'; } }
			});
			// pré-charger la suivante
			var next = slides[(current + 1) % n].querySelector('img[loading="lazy"]');
			if (next) { next.loading = 'eager'; }
			dots.forEach(function (d, k) {
				d.classList.toggle('is-active', k === current);
				if (k === current) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
			});
			if (cta) {
				cta.href = slides[current].getAttribute('data-href') || cta.href;
				var ct = cta.querySelector('.mocar__cta-txt');
				if (ct) { ct.textContent = slides[current].getAttribute('data-cta') || ct.textContent; }
			}
			if (badge) {
				var b = slides[current].getAttribute('data-badge') || '';
				badge.textContent = b;
				badge.hidden = b === '';
			}
			if (isSlide) { track.style.transform = 'translateX(' + (-100 * current) + '%)'; }
			if (fromUser) { track.setAttribute('aria-live', 'polite'); }
			restart();
		}

		function stop() { if (timer) { clearTimeout(timer); timer = null; } }
		function restart() {
			stop();
			if (auto && !userPaused && !hover && !focus && !document.hidden && !(lb && lb.open)) {
				timer = setTimeout(function () { track.setAttribute('aria-live', 'off'); go(current + 1); }, speed);
			}
		}

		var prev = root.querySelector('.mocar__btn--prev');
		var nextBtn = root.querySelector('.mocar__btn--next');
		if (prev) { prev.addEventListener('click', function () { go(current - 1, true); }); }
		if (nextBtn) { nextBtn.addEventListener('click', function () { go(current + 1, true); }); }
		dots.forEach(function (d, k) { d.addEventListener('click', function () { go(k, true); }); });

		if (pauseBtn) {
			pauseBtn.addEventListener('click', function () {
				userPaused = !userPaused;
				root.classList.toggle('is-paused', userPaused);
				pauseBtn.setAttribute('aria-label', pauseBtn.getAttribute(userPaused ? 'data-label-play' : 'data-label-pause'));
				restart();
			});
			if (userPaused) { pauseBtn.setAttribute('aria-label', pauseBtn.getAttribute('data-label-play')); }
		}

		root.addEventListener('mouseenter', function () { hover = true; stop(); });
		root.addEventListener('mouseleave', function () { hover = false; restart(); });
		root.addEventListener('focusin', function () { focus = true; stop(); });
		root.addEventListener('focusout', function (e) { if (!root.contains(e.relatedTarget)) { focus = false; restart(); } });
		document.addEventListener('visibilitychange', restart);

		root.addEventListener('keydown', function (e) {
			if (lb && lb.open) { return; }
			if (e.key === 'ArrowLeft') { go(current - 1, true); }
			else if (e.key === 'ArrowRight') { go(current + 1, true); }
		});

		// Balayage tactile (sans bloquer le défilement vertical de la page)
		var x0 = null, y0 = null, moved = false, swiped = false;
		root.addEventListener('touchstart', function (e) { if (lb && lb.open) { x0 = null; return; } x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; moved = false; swiped = false; stop(); }, { passive: true });
		root.addEventListener('touchmove', function () { moved = true; }, { passive: true });
		root.addEventListener('touchend', function (e) {
			if (x0 === null) { return; }
			var dx = e.changedTouches[0].clientX - x0, dy = e.changedTouches[0].clientY - y0;
			if (moved && Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) { swiped = true; go(current + (dx < 0 ? 1 : -1), true); } else { restart(); }
			x0 = null;
		}, { passive: true });
		// Un balayage ne doit pas ouvrir le lien
		root.addEventListener('click', function (e) { if (swiped && e.target.closest('.mocar__link')) { e.preventDefault(); swiped = false; } }, true);

		restart();
	}

	/* Fenêtre d'entrée : contenu dans un <template> (rien n'est téléchargé avant l'ouverture),
	 * ouverte après un court délai, au plus une fois toutes les N heures (localStorage, sans cookie). */
	function popup() {
		var tpl = document.getElementById('mocar-pop-tpl');
		if (!tpl || !tpl.content || typeof HTMLDialogElement !== 'function') { return; }
		var KEY = 'mocar_vu', hours = parseFloat(tpl.getAttribute('data-hours')) || 12;
		var force = /[?&]mocar_voir=1\b/.test(location.search);
		var last = 0;
		try { last = parseInt(localStorage.getItem(KEY), 10) || 0; } catch (e) { return; }
		if (!force && last && Date.now() - last < hours * 3600 * 1000) { return; }
		var opened = false;
		function open() {
			if (opened) { return; }
			// Ne pas interrompre : autre fenêtre ouverte, saisie en cours, ou onglet en arrière-plan.
			if (document.querySelector('dialog[open]') || document.hidden ||
				(document.activeElement && /^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement.tagName))) {
				setTimeout(open, 2500); return;
			}
			opened = true;
			try { localStorage.setItem(KEY, String(Date.now())); } catch (e) { /* stockage refusé : on ouvre quand même une fois */ }
			var frag = tpl.content.cloneNode(true);
			var dlg = frag.querySelector('.mocar-pop');
			document.body.appendChild(frag);
			if (!dlg) { return; }
			var back = document.activeElement;
			function close() { dlg.classList.add('is-closing'); setTimeout(function () { if (dlg.open) { dlg.close(); } }, reduce ? 0 : 180); }
			dlg.querySelector('.mocar-pop__fermer').addEventListener('click', close);
			dlg.querySelector('.mocar-pop__plus-tard').addEventListener('click', close);
			dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } });
			dlg.addEventListener('cancel', function (e) { e.preventDefault(); close(); });
			dlg.addEventListener('close', function () {
				if (dlg.parentNode) { dlg.parentNode.removeChild(dlg); }
				if (back && back.focus) { try { back.focus({ preventScroll: true }); } catch (e) { /* rien */ } }
			});
			Array.prototype.forEach.call(dlg.querySelectorAll('.mocar'), init);
			dlg.showModal();
			var f = dlg.querySelector('.mocar-pop__fermer');
			if (f) { f.focus({ preventScroll: true }); }
		}
		var delay = force ? 300 : (parseInt(tpl.getAttribute('data-delay'), 10) || 1800);
		// Feuille de style chargée seulement maintenant (pas de ressource bloquante sur les pages).
		function css(cb) {
			var href = tpl.getAttribute('data-css');
			if (!href || document.querySelector('link[href^="' + href + '"]')) { cb(); return; }
			var l = document.createElement('link');
			l.rel = 'stylesheet'; l.href = href;
			l.onload = cb; l.onerror = function () { opened = true; }; // sans style : pas de fenêtre
			document.head.appendChild(l);
		}
		function arm() { setTimeout(function () { css(open); }, delay); }
		if (document.readyState === 'complete') { arm(); } else { window.addEventListener('load', arm, { once: true }); }
	}

	function boot() { Array.prototype.forEach.call(document.querySelectorAll('.mocar'), init); popup(); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
