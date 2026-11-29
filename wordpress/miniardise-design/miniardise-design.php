<?php
/**
 * Plugin Name: MiniarDise — Design animé
 * Description: Bandeau d'accueil animé « thé aux pignons » (photo détourée et animations légères), animations au défilement, fondus entre les sections, écran de chargement (logo + barre dorée) entre deux pages et barre de progression lors des chargements de données. Sans bibliothèque externe ; respecte le réglage « réduire les animations » ; ne bloque jamais l'affichage de la page.
 * Version: 1.3.0
 * Author: Epicerie Fine MiniarDise
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 *
 * @package MiniarDise
 */

defined( 'ABSPATH' ) || exit;

const MDS_VERSION = '1.3.0';

/** Interrupteurs (Réglages → Lecture n'est pas utilisé : une option suffit, modifiable plus tard). */
function mds_reglages(): array {
	return wp_parse_args(
		(array) get_option( 'mds_reglages', array() ),
		array(
			'hero'      => 1,
			'loader'    => 1,
			'reveal'    => 1,
			'fondus'    => 1,
		)
	);
}

/* ---------- Fichiers ---------- */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_admin() ) {
			return;
		}
		$url = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'mds', $url . 'mds-' . MDS_VERSION . '.css', array( 'miniardise-or' ), MDS_VERSION );
		wp_enqueue_script( 'mds', $url . 'mds-' . MDS_VERSION . '.js', array(), MDS_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		$r = mds_reglages();
		wp_add_inline_script( 'mds', 'window.MDS=' . wp_json_encode( array( 'loader' => (int) $r['loader'], 'reveal' => (int) $r['reveal'] ) ) . ';', 'before' );
	},
	20
);

/* Classe « fondus entre sections » sur <body>. */
add_filter(
	'body_class',
	function ( $c ) {
		if ( mds_reglages()['fondus'] ) {
			$c[] = 'mds-fondus';
		}
		return $c;
	}
);

/* ---------- Écran de chargement (masqué par défaut, affiché seulement si la page suivante tarde) ---------- */
add_action(
	'wp_footer',
	function () {
		if ( ! mds_reglages()['loader'] ) {
			return;
		}
		$logo = get_template_directory_uri() . '/assets/img/logo-miniardise-160.webp';
		?>
<div class="mds-loader" id="mds-loader" hidden aria-hidden="true">
	<div class="mds-loader__box">
		<img class="mds-loader__logo" src="<?php echo esc_url( $logo ); ?>" width="88" height="88" alt="" decoding="async">
		<span class="mds-loader__brand">Epicerie Fine <strong>MiniarDise</strong></span>
		<span class="mds-loader__track"><span class="mds-loader__bar"></span></span>
	</div>
</div>
<div class="mds-topbar" id="mds-topbar" aria-hidden="true"></div>
		<?php
	},
	5
);

/* ---------- Bandeau « thé aux pignons », au-dessus du bandeau actuel de l'accueil ---------- */
add_filter(
	'mo_home_hero_html',
	function ( $html ) {
		if ( ! mds_reglages()['hero'] ) {
			return $html;
		}
		/*
		 * 1.2.0 : l'ancienne section de l'accueil (« Des fruits secs de qualité premium toute l'année » + carrousel)
		 * est retirée ; le carrousel s'ouvre désormais dans une fenêtre à l'entrée du site (MiniarDise Carrousel ≥ 1.4).
		 */
		return mds_hero();
	},
	20
);

function mds_hero(): string {
	$boutique = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/boutique/' );
	$pignons  = home_url( '/categorie-produit/pignon/' );
	$histoire = home_url( '/apropos/' );
	ob_start();
	?>
<section class="mds-hero" aria-labelledby="mds-hero-titre">
	<div class="mds-hero__wrap">
		<div class="mds-hero__texte">
			<p class="mds-hero__surtitre">Epicerie Fine depuis 2020</p>
			<h2 class="mds-hero__titre" id="mds-hero-titre">Fruits secs premium, <em>l’exigence du goût</em></h2>
			<p class="mds-hero__intro">Pistaches d’Alep, noisettes de France, noix de cajou du Vietnam, amandes, pignons de pin et pâtes de fruits secs : une sélection de qualité premium toute l’année, choisie pour son origine, son calibre et sa fraîcheur.</p>
			<div class="mds-hero__actions">
				<a class="mo-btn mds-hero__cta" href="<?php echo esc_url( $boutique ); ?>">Découvrir la boutique</a>
				<a class="mds-hero__lien" href="<?php echo esc_url( $histoire ); ?>">Notre histoire <span aria-hidden="true">→</span></a>
			</div>
			<ul class="mds-hero__atouts">
				<li>Livraison en 1 à 4 jours ouvrés</li>
				<li>Retrait gratuit à Cormeilles-en-Parisis</li>
				<li>Qualité pâtisserie</li>
			</ul>
		</div>
		<figure class="mds-hero__scene">
			<?php /* Légende placée avant la scène dans le code (affichée dessous) : aucun décalage pendant le chargement. */ ?>
			<figcaption class="mds-hero__legende">
				<span class="mds-hero__legende-titre">Le thé aux pignons, l’art de recevoir</span>
				<span class="mds-hero__legende-texte">Des pignons dorés versés dans un thé à la menthe brûlant : le geste de l’hospitalité. <a href="<?php echo esc_url( $pignons ); ?>">Nos pignons de pin</a></span>
			</figcaption>
			<?php echo mds_scene(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</figure>
	</div>
</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Scène : photo détourée (théière orientale ciselée, anse complète ; verre de thé à la menthe sur sa soucoupe ; bol de pignons).
 * 1.3.0 : la photo reste fixe et nette (aucune rotation 3D ni déplacement au sous-pixel qui la rendrait floue).
 * Animations, toutes sur le processeur graphique (transform / opacity) :
 *  - halo doré et arche derrière, en léger décalage avec le pointeur ou le défilement ;
 *  - reflet doré qui balaie le métal (masqué par la photo elle-même, donc jamais sur le fond) ;
 *  - vapeur douce au-dessus du verre et du bec de la théière.
 * Coordonnées du décor : celles de la photo (1428 × 1028).
 */
function mds_scene(): string {
	$dir = plugin_dir_url( __FILE__ ) . 'assets/the-service-v2-';
	$alt = 'Verre de thé à la menthe garni de pignons de pin sur une soucoupe dorée, théière orientale ciselée et bol de pignons';
	$fond = <<<'SVG'
<svg class="mds-l mds-l--fond" viewBox="0 0 1428 1028" aria-hidden="true" focusable="false">
<defs><radialGradient id="mds-g-halo" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#fff8e6"/><stop offset=".55" stop-color="#f6e7bf" stop-opacity=".55"/><stop offset="1" stop-color="#f6e7bf" stop-opacity="0"/></radialGradient>
<radialGradient id="mds-g-ombre" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#8a6420" stop-opacity=".22"/><stop offset="1" stop-color="#8a6420" stop-opacity="0"/></radialGradient>
<linearGradient id="mds-g-or" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4dc97"/><stop offset=".45" stop-color="#cfa64a"/><stop offset="1" stop-color="#8f6620"/></linearGradient></defs>
<ellipse class="mds-halo" cx="740" cy="520" rx="700" ry="520" fill="url(#mds-g-halo)"/>
<path class="mds-arche" d="M210 1028V590c0-292 230-530 515-530s515 238 515 530v438" fill="none" stroke="url(#mds-g-or)" stroke-width="3" stroke-opacity=".45"/>
</svg>
SVG;
	$ombres = '<svg class="mds-l mds-l--ombres" viewBox="0 0 1428 1028" aria-hidden="true" focusable="false"><ellipse cx="536" cy="1000" rx="300" ry="24" fill="url(#mds-g-ombre)"/><ellipse cx="988" cy="930" rx="210" ry="18" fill="url(#mds-g-ombre)"/></svg>';
	$src    = esc_url( $dir . '640.webp' );
	$srcset = esc_url( $dir . '640.webp' ) . ' 640w, ' . esc_url( $dir . '960.webp' ) . ' 960w, ' . esc_url( $dir . '1120.webp' ) . ' 1120w';
	$photo  = '<img class="mds-l mds-l--photo" src="' . $src . '" srcset="' . $srcset . '" sizes="(min-width: 900px) 560px, min(92vw, 440px)" width="640" height="461" alt="' . esc_attr( $alt ) . '" decoding="async" fetchpriority="high">';
	// Reflet : bande lumineuse masquée par la photo (même fichier, déjà en cache).
	$reflet = '<span class="mds-l mds-l--reflet" aria-hidden="true" style="--mds-masque:url(\'' . esc_url( $dir . '640.webp' ) . '\')"><span class="mds-reflet"></span></span>';
	$vapeur = '<span class="mds-l mds-l--vapeur" aria-hidden="true">'
		. '<span class="mds-vap mds-vap1"></span><span class="mds-vap mds-vap2"></span><span class="mds-vap mds-vap3"></span>'
		. '<span class="mds-vap mds-vap4"></span><span class="mds-vap mds-vap5"></span></span>';
	return '<div class="mds-the">' . $fond . $ombres . $photo . $reflet . $vapeur . '</div>';
}

/* ---------- Désinstallation propre ---------- */
register_uninstall_hook( __FILE__, 'mds_desinstaller' );
function mds_desinstaller(): void {
	delete_option( 'mds_reglages' );
}
