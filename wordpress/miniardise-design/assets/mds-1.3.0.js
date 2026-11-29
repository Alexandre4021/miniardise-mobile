/* MiniarDise — Design animé 1.3.0 (sans dépendance, chargé en différé) */
(function () {
	'use strict';
	var cfg = window.MDS || { loader: 1, reveal: 1 };
	var doc = document.documentElement;
	var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------- 1. Écran de chargement entre deux pages ---------- */
	var loader = document.getElementById('mds-loader');
	var minuterie = null;
	var garde = null;

	function montrer() {
		if (!loader) { return; }
		loader.hidden = false;
		void loader.offsetWidth; // démarre la transition
		loader.classList.add('is-on');
		// Sécurité : si aucune nouvelle page n'arrive, l'écran ne reste jamais affiché.
		clearTimeout(garde);
		garde = setTimeout(cacher, 12000);
	}
	function cacher() {
		clearTimeout(minuterie);
		clearTimeout(garde);
		if (!loader) { return; }
		loader.classList.remove('is-on');
		loader.hidden = true;
	}
	function bientot(e) {
		clearTimeout(minuterie);
		minuterie = setTimeout(function () {
			// Un autre script (WooCommerce : retrait d'un article, panier…) a pris le clic en charge
			// sans changer de page : pas d'écran de chargement.
			if (e && e.defaultPrevented) { return; }
			montrer();
		}, 250); // page rapide : rien ne s'affiche
	}
	function lienInterne(a, e) {
		if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return false; }
		if (a.target && a.target !== '_self') { return false; }
		if (a.hasAttribute('download') || a.getAttribute('href') === null) { return false; }
		var href = a.getAttribute('href');
		if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript):/i.test(href)) { return false; }
		var u;
		try { u = new URL(a.href, location.href); } catch (err) { return false; }
		if (u.origin !== location.origin) { return false; }
		if (u.pathname === location.pathname && u.search === location.search) { return false; }
		if (/\/wp-admin\/|\/wp-login\.php|add-to-cart=|remove_item=|undo_item=|remove_coupon=|\.(pdf|zip|jpe?g|png|webp)$/i.test(u.pathname + u.search)) { return false; }
		if (a.classList.contains('ajax_add_to_cart') || a.classList.contains('remove') || a.hasAttribute('data-product_id') || a.getAttribute('role') === 'button') { return false; }
		if (a.closest('.woocommerce-product-gallery, .woocommerce-cart-form, .woocommerce-mini-cart, .widget_shopping_cart')) { return false; }
		return true;
	}
	if (cfg.loader && loader) {
		document.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a');
			if (lienInterne(a, e)) { bientot(e); }
		});
		document.addEventListener('submit', function (e) {
			var f = e.target;
			if (!e.defaultPrevented && f && f.method && f.method.toLowerCase() === 'get' && !f.target) { bientot(e); }
		});
		window.addEventListener('pageshow', cacher); // retour arrière : la page revient du cache
		window.addEventListener('pagehide', function () { clearTimeout(minuterie); });
		// La page s'est mise à jour sans rechargement (panier WooCommerce…) : on retire l'écran.
		if (window.jQuery) {
			window.jQuery(document.body).on('updated_wc_div updated_cart_totals wc_cart_emptied removed_from_cart', cacher);
		}
	}

	/* ---------- 2. Barre fine pendant les chargements de données ---------- */
	var barre = document.getElementById('mds-topbar');
	var enCours = 0;
	function debut() {
		if (!barre) { return; }
		if (enCours++ === 0) { barre.classList.remove('is-done'); void barre.offsetWidth; barre.classList.add('is-on'); }
	}
	function fin() {
		if (!barre || enCours === 0) { return; }
		if (--enCours === 0) {
			barre.classList.add('is-done');
			barre.classList.remove('is-on');
			setTimeout(function () { if (enCours === 0) { barre.classList.remove('is-done'); } }, 600);
		}
	}
	if (barre) {
		if (window.jQuery) {
			window.jQuery(document).on('ajaxSend', debut).on('ajaxComplete', fin);
		}
		if (window.fetch) {
			var f0 = window.fetch;
			window.fetch = function (ressource) {
				var url = typeof ressource === 'string' ? ressource : (ressource && ressource.url) || '';
				var suivi = !/google|facebook|doubleclick|analytics|pixel/i.test(url);
				if (suivi) { debut(); }
				return f0.apply(this, arguments).finally(function () { if (suivi) { fin(); } });
			};
		}
	}

	if (reduit) { return; } // au-delà : uniquement des effets de mouvement

	/* ---------- 3. Apparition au défilement ---------- */
	if (cfg.reveal && 'IntersectionObserver' in window) {
		var cibles = document.querySelectorAll(
			'.mo-home-products .mo-section__head, .mo-card, .mo-home-content .fx-section, .mo-home-content .fx-col, ' +
			'.moav-home, .mo-section__head, .mo-footer .mo-wrap > *'
		);
		var hauteur = window.innerHeight;
		var obs = new IntersectionObserver(function (entrees) {
			entrees.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-in'); obs.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		var parGrille = new Map();
		doc.classList.add('mds-js');
		Array.prototype.forEach.call(cibles, function (el) {
			if (el.getBoundingClientRect().top < hauteur) { return; } // déjà visible : on n'y touche pas
			if (el.closest('.mds-r')) { return; }
			var parent = el.parentElement;
			var rang = parGrille.get(parent) || 0;
			parGrille.set(parent, rang + 1);
			if (el.classList.contains('mo-card')) { el.style.setProperty('--mds-d', (rang % 4) * 0.08 + 's'); }
			el.classList.add('mds-r');
			obs.observe(el);
		});
		// Sécurité : tout élément présent à l'écran est affiché tout de suite (mise en page qui bouge au chargement, navigateur lent…)
		var verifier = function () {
			var h = window.innerHeight;
			Array.prototype.forEach.call(document.querySelectorAll('.mds-r:not(.is-in)'), function (el) {
				var r = el.getBoundingClientRect();
				if (r.top < h && r.bottom > 0) { el.classList.add('is-in'); obs.unobserve(el); }
			});
		};
		requestAnimationFrame(verifier);
		window.addEventListener('load', verifier);
		setTimeout(verifier, 600);
		window.addEventListener('scroll', verifier, { passive: true });
		window.addEventListener('resize', verifier, { passive: true });
	}

	/* ---------- 4. Relief 3D du bandeau ---------- */
	var hero = document.querySelector('.mds-hero');
	var scene = hero && hero.querySelector('.mds-the');
	if (!hero || !scene) { return; }

	if ('IntersectionObserver' in window) {
		new IntersectionObserver(function (e) {
			hero.classList.toggle('is-paused', !e[0].isIntersecting);
		}).observe(hero);
	}

	var cible = { x: 0, y: 0 };
	var prevu = false;
	function appliquer() {
		prevu = false;
		scene.style.setProperty('--mx', cible.x.toFixed(3));
		scene.style.setProperty('--my', cible.y.toFixed(3));
	}
	function planifier() { if (!prevu) { prevu = true; requestAnimationFrame(appliquer); } }

	if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
		hero.addEventListener('pointermove', function (e) {
			var r = scene.getBoundingClientRect();
			cible.x = Math.max(-1, Math.min(1, (e.clientX - (r.left + r.width / 2)) / (r.width / 1.2)));
			cible.y = Math.max(-1, Math.min(1, (e.clientY - (r.top + r.height / 2)) / (r.height / 1.2)));
			planifier();
		});
		hero.addEventListener('pointerleave', function () { cible.x = 0; cible.y = 0; planifier(); });
	} else {
		// Téléphone : léger relief au défilement (sans capteur, aucune autorisation demandée)
		window.addEventListener('scroll', function () {
			var r = hero.getBoundingClientRect();
			if (r.bottom < 0 || r.top > window.innerHeight) { return; }
			cible.y = Math.max(-1, Math.min(1, -r.top / Math.max(1, r.height)));
			cible.x = cible.y * 0.4;
			planifier();
		}, { passive: true });
	}
})();
