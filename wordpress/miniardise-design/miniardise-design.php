<?php
/**
 * Plugin Name: MiniarDise — Design animé
 * Description: Bandeau d'accueil animé « thé aux pignons » (photo détourée et animations légères), animations au défilement, fondus entre les sections, écran de chargement (logo + barre dorée) entre deux pages et barre de progression lors des chargements de données. Sans bibliothèque externe ; respecte le réglage « réduire les animations » ; ne bloque jamais l'affichage de la page.
 * Version: 1.2.0
 * Author: Epicerie Fine MiniarDise
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 *
 * @package MiniarDise
 */

defined( 'ABSPATH' ) || exit;

const MDS_VERSION = '1.2.0';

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
 * Scène : photo détourée (théière orientale ciselée, verre de thé à la menthe sur sa soucoupe, bol de pignons)
 * et animations calées dessus. Couches : halo doré derrière, photo, puis pignons, vapeur et éclats par-dessus.
 * Les coordonnées des animations sont celles de la photo (1332 × 1020).
 */
function mds_scene(): string {
	$img = plugin_dir_url( __FILE__ ) . 'assets/the-service-';
	$alt = 'Verre de thé à la menthe garni de pignons de pin sur une soucoupe dorée, théière orientale ciselée et bol de pignons';
	$fond = <<<'SVG'
<svg class="mds-l mds-l--fond" viewBox="0 0 1332 1020" aria-hidden="true" focusable="false">
<defs><radialGradient id="mds-g-halo" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#fff8e6"/><stop offset=".55" stop-color="#f6e7bf" stop-opacity=".55"/><stop offset="1" stop-color="#f6e7bf" stop-opacity="0"/></radialGradient>
<radialGradient id="mds-g-ombre" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#8a6420" stop-opacity=".2"/><stop offset="1" stop-color="#8a6420" stop-opacity="0"/></radialGradient>
<linearGradient id="mds-g-or" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4dc97"/><stop offset=".45" stop-color="#cfa64a"/><stop offset="1" stop-color="#8f6620"/></linearGradient></defs>
<ellipse cx="690" cy="540" rx="660" ry="520" fill="url(#mds-g-halo)"/>
<path class="mds-arche" d="M150 1000V560c0-280 230-500 516-500s516 220 516 500v440" fill="none" stroke="url(#mds-g-or)" stroke-width="3" stroke-opacity=".45"/>
<ellipse cx="455" cy="1002" rx="300" ry="26" fill="url(#mds-g-ombre)"/>
<ellipse cx="985" cy="938" rx="200" ry="20" fill="url(#mds-g-ombre)"/>
</svg>
SVG;
	$anim = <<<'SVG'
<svg class="mds-l mds-l--anim" viewBox="0 0 1332 1020" aria-hidden="true" focusable="false">
<defs><linearGradient id="mds-g-pignon" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fdf3dc"/><stop offset=".5" stop-color="#efdcae"/><stop offset="1" stop-color="#cfa56a"/></linearGradient>
<symbol id="mds-pn" viewBox="-6 -9 12 18"><path d="M0-8.6C3.4-7.6 4.4-1.6 2.5 4.8 1.5 7.6-1.5 7.6-2.5 4.8-4.4-1.6-3.4-7.6 0-8.6Z" fill="url(#mds-g-pignon)" stroke="#b58a4e" stroke-width=".5"/><path d="M-.9-5.6C-1.6-2-1.4 1.5-.5 4" fill="none" stroke="#fff" stroke-opacity=".8" stroke-width=".8" stroke-linecap="round"/></symbol></defs>
<g class="mds-vapeur" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round">
<path class="mds-v mds-v1" d="M395 290c-18-30 18-48 0-78s18-48 0-76"/>
<path class="mds-v mds-v2" d="M455 280c-18-30 18-48 0-78s18-48 0-78"/>
<path class="mds-v mds-v3" d="M660 196c-14-24 14-38 0-62s14-38 0-60"/>
</g>
<ellipse class="mds-onde" cx="398" cy="344" rx="16" ry="4" fill="none" stroke="#fff6d8" stroke-width="2.4"/>
<g class="mds-flotte">FLOTTE</g>
<g class="mds-chute">CHUTE</g>
</svg>
SVG;
	$eclats = <<<'SVG'
<svg class="mds-l mds-l--eclats" viewBox="0 0 1332 1020" aria-hidden="true" focusable="false">
<defs><symbol id="mds-etoile" viewBox="-5 -5 10 10"><path d="M0-5 1.1-1.1 5 0 1.1 1.1 0 5-1.1 1.1-5 0-1.1-1.1Z" fill="#fff4cc"/></symbol></defs>
<use class="mds-e mds-e1" href="#mds-etoile" x="1010" y="150" width="44" height="44"/>
<use class="mds-e mds-e2" href="#mds-etoile" x="300" y="560" width="30" height="30"/>
<use class="mds-e mds-e3" href="#mds-etoile" x="1160" y="430" width="38" height="38"/>
<use class="mds-e mds-e4" href="#mds-etoile" x="880" y="760" width="30" height="30"/>
<use class="mds-e mds-e5" href="#mds-etoile" x="560" y="880" width="26" height="26"/>
</svg>
SVG;
	$anim = str_replace( array( 'FLOTTE', 'CHUTE' ), array( mds_svg_flotte(), mds_svg_chute() ), $anim );
	return '<div class="mds-the">' . $fond
		. '<img class="mds-l mds-l--photo" src="' . esc_url( $img . '600.webp' ) . '" srcset="' . esc_url( $img . '600.webp' ) . ' 600w, ' . esc_url( $img . '900.webp' ) . ' 900w" sizes="(min-width: 900px) 560px, min(92vw, 420px)" width="600" height="459" alt="' . esc_attr( $alt ) . '" decoding="async" fetchpriority="high">'
		. $anim . $eclats . '</div>';
}

/** Pignons arrivés à la surface du thé (dans l'espace libre à gauche de la menthe). */
function mds_svg_flotte(): string {
	return '<use href="#mds-pn" x="357" y="311" width="30" height="64" transform="rotate(78 372 343)"/>'
		. '<use href="#mds-pn" x="404" y="317" width="30" height="64" transform="rotate(-84 419 349)"/>';
}

/** Pignons qui tombent dans le verre (point d'arrivée : 398, 344). */
function mds_svg_chute(): string {
	$out = '';
	for ( $i = 1; $i <= 4; $i++ ) {
		$out .= '<g transform="translate(390 40)"><g class="mds-c mds-c' . $i . '"><use href="#mds-pn" x="-15" y="-32" width="30" height="64"/></g></g>';
	}
	return $out;
}

/* ---------- Désinstallation propre ---------- */
register_uninstall_hook( __FILE__, 'mds_desinstaller' );
function mds_desinstaller(): void {
	delete_option( 'mds_reglages' );
}
