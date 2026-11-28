<?php
/**
 * Plugin Name: MiniarDise — Design animé
 * Description: Bandeau d'accueil animé « thé aux pignons » (dessin vectoriel en relief, sans image lourde), animations au défilement, fondus entre les sections, écran de chargement (logo + barre dorée) entre deux pages et barre de progression lors des chargements de données. Sans bibliothèque externe ; respecte le réglage « réduire les animations » ; ne bloque jamais l'affichage de la page.
 * Version: 1.1.0
 * Author: Epicerie Fine MiniarDise
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 *
 * @package MiniarDise
 */

defined( 'ABSPATH' ) || exit;

const MDS_VERSION = '1.1.0';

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
		return mds_hero() . $html;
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
			<p class="mds-hero__surtitre">Épicerie fine depuis 2020</p>
			<h2 class="mds-hero__titre" id="mds-hero-titre">Fruits secs premium, <em>l’exigence du goût</em></h2>
			<p class="mds-hero__intro">Pistaches d’Alep, noisettes de France, noix de cajou du Vietnam, amandes, pignons de pin et pâtes de fruits secs : une sélection rigoureuse, choisie pour son origine, son calibre et sa fraîcheur.</p>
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
 * Scène : photo détourée (théière orientale, verre de thé, plateau ciselé) et animations calées dessus.
 * Couches : décor doré derrière, photo, puis filet de thé, pignons, vapeur et éclats par-dessus.
 * Les coordonnées des animations sont celles de la photo (1254 × 1254).
 */
function mds_scene(): string {
	$img = plugin_dir_url( __FILE__ ) . 'assets/the-pignons-';
	$alt = 'Théière orientale dorée et verre de thé à la menthe sur un plateau ciselé, avec des pignons de pin';
	$fond = <<<'SVG'
<svg class="mds-l mds-l--fond" viewBox="0 0 1254 1254" aria-hidden="true" focusable="false">
<defs><radialGradient id="mds-g-halo" cx="50%" cy="52%" r="50%"><stop offset="0" stop-color="#fff6dc"/><stop offset=".6" stop-color="#f3dfa8" stop-opacity=".5"/><stop offset="1" stop-color="#f3dfa8" stop-opacity="0"/></radialGradient>
<linearGradient id="mds-g-or" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4dc97"/><stop offset=".45" stop-color="#cfa64a"/><stop offset="1" stop-color="#8f6620"/></linearGradient></defs>
<circle cx="627" cy="660" r="610" fill="url(#mds-g-halo)"/>
<path class="mds-arche" d="M190 1130V600c0-255 196-460 437-460s437 205 437 460v530" fill="none" stroke="url(#mds-g-or)" stroke-width="3.5" stroke-opacity=".6"/>
<path d="M230 1130V610c0-228 177-412 397-412s397 184 397 412v520" fill="none" stroke="#d6b66a" stroke-width="2.2" stroke-opacity=".45" stroke-dasharray="5 16"/>
</svg>
SVG;
	$anim = <<<'SVG'
<svg class="mds-l mds-l--anim" viewBox="0 0 1254 1254" aria-hidden="true" focusable="false">
<defs><linearGradient id="mds-g-pignon" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fbedd0"/><stop offset=".5" stop-color="#e8cc94"/><stop offset="1" stop-color="#bf8f4e"/></linearGradient>
<linearGradient id="mds-g-filet" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d9962f"/><stop offset="1" stop-color="#b8661a"/></linearGradient>
<symbol id="mds-pn" viewBox="-6 -9 12 18"><path d="M0-8.6C3.4-7.6 4.4-1.6 2.5 4.8 1.5 7.6-1.5 7.6-2.5 4.8-4.4-1.6-3.4-7.6 0-8.6Z" fill="url(#mds-g-pignon)" stroke="#a8783a" stroke-width=".6"/><path d="M-.9-5.6C-1.6-2-1.4 1.5-.5 4" fill="none" stroke="#fff" stroke-opacity=".75" stroke-width=".8" stroke-linecap="round"/></symbol></defs>
<g class="mds-filet">
<path class="mds-filet__corps" d="M893 404C912 412 918 452 917 540" fill="none" stroke="url(#mds-g-filet)" stroke-width="7" stroke-linecap="round" opacity=".9"/>
<path class="mds-filet__flux" d="M893 404C912 412 918 452 917 540" fill="none" stroke="#ffd98a" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="16 14"/>
<ellipse class="mds-onde" cx="917" cy="543" rx="12" ry="3.4" fill="none" stroke="#fff3cf" stroke-width="2.2"/>
</g>
<g class="mds-flotte">FLOTTE</g>
<g class="mds-chute">CHUTE</g>
<g class="mds-vapeur" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round">
<path class="mds-v mds-v1" d="M950 470c-16-28 16-44 0-72s16-44 0-70"/>
<path class="mds-v mds-v2" d="M985 465c-16-28 16-44 0-72s16-44 0-74"/>
</g>
</svg>
SVG;
	$eclats = <<<'SVG'
<svg class="mds-l mds-l--eclats" viewBox="0 0 1254 1254" aria-hidden="true" focusable="false">
<defs><symbol id="mds-etoile" viewBox="-5 -5 10 10"><path d="M0-5 1.1-1.1 5 0 1.1 1.1 0 5-1.1 1.1-5 0-1.1-1.1Z" fill="#f6df9c"/></symbol></defs>
<use class="mds-e mds-e1" href="#mds-etoile" x="1150" y="250" width="40" height="40"/>
<use class="mds-e mds-e2" href="#mds-etoile" x="90" y="300" width="30" height="30"/>
<use class="mds-e mds-e3" href="#mds-etoile" x="1190" y="720" width="34" height="34"/>
<use class="mds-e mds-e4" href="#mds-etoile" x="640" y="40" width="26" height="26"/>
</svg>
SVG;
	$anim = str_replace( array( 'FLOTTE', 'CHUTE' ), array( mds_svg_flotte(), mds_svg_chute() ), $anim );
	return '<div class="mds-the">' . $fond
		. '<img class="mds-l mds-l--photo" src="' . esc_url( $img . '480.webp' ) . '" srcset="' . esc_url( $img . '480.webp' ) . ' 480w, ' . esc_url( $img . '720.webp' ) . ' 720w" sizes="(min-width: 900px) 460px, min(72vw, 270px)" width="480" height="480" alt="' . esc_attr( $alt ) . '" decoding="async" fetchpriority="high">'
		. $anim . $eclats . '</div>';
}

/** Pignons flottant à la surface du thé (partie visible, à gauche de la menthe). */
function mds_svg_flotte(): string {
	return '<use href="#mds-pn" x="867" y="518" width="22" height="46" transform="rotate(80 878 541)"/><use href="#mds-pn" x="899" y="523" width="22" height="46" transform="rotate(-82 910 546)"/><use href="#mds-pn" x="931" y="516" width="22" height="46" transform="rotate(96 942 539)"/><use href="#mds-pn" x="961" y="523" width="22" height="46" transform="rotate(-86 972 546)"/><use href="#mds-pn" x="882" y="530" width="22" height="46" transform="rotate(-95 893 553)"/><use href="#mds-pn" x="915" y="532" width="22" height="46" transform="rotate(84 926 555)"/><use href="#mds-pn" x="947" y="531" width="22" height="46" transform="rotate(-98 958 554)"/>';
}

/** Pignons qui tombent dans le verre. */
function mds_svg_chute(): string {
	return '<g transform="translate(868 185)"><g class="mds-c mds-c1"><use href="#mds-pn" x="-11" y="-23" width="22" height="46"/></g></g><g transform="translate(868 185)"><g class="mds-c mds-c2"><use href="#mds-pn" x="-11" y="-23" width="22" height="46"/></g></g><g transform="translate(868 185)"><g class="mds-c mds-c3"><use href="#mds-pn" x="-11" y="-23" width="22" height="46"/></g></g><g transform="translate(868 185)"><g class="mds-c mds-c4"><use href="#mds-pn" x="-11" y="-23" width="22" height="46"/></g></g><g transform="translate(868 185)"><g class="mds-c mds-c5"><use href="#mds-pn" x="-11" y="-23" width="22" height="46"/></g></g>';
}

/* ---------- Désinstallation propre ---------- */
register_uninstall_hook( __FILE__, 'mds_desinstaller' );
function mds_desinstaller(): void {
	delete_option( 'mds_reglages' );
}
