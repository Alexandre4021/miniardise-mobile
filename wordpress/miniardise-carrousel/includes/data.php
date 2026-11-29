<?php
/**
 * Données du carrousel : réglages + liste des photos.
 *
 * Option « mocar_settings » : speed (secondes), transition, ratio, autoplay.
 * Option « mocar_slides »   : liste ordonnée de diapositives :
 *   - photo   : [ id => n° de pièce jointe, link => URL ou '', alt, badge, fit ] ;
 *   - produit : [ product => n° de produit, kind => promo | arrivage, badge (vide = badge automatique), alt, fit ]
 *     (photo, lien et prix pris dans la fiche produit, toujours à jour).
 *
 * @package miniardise-carrousel
 */

defined( 'ABSPATH' ) || exit;

/** Types de transition proposés. */
function mocar_transitions(): array {
	return array(
		'fade'  => 'Fondu enchaîné',
		'slide' => 'Glissement horizontal',
		'zoom'  => 'Fondu avec léger zoom',
	);
}

/** Cadrage des photos dans le carrousel. */
function mocar_fits(): array {
	return array(
		'contain' => 'Photo entière, jamais coupée (recommandé)',
		'cover'   => 'Remplir le cadre (seulement si le format de la photo est presque celui du cadre, sinon photo entière)',
	);
}

/** Cadrage propre à une photo (vide = réglage général). */
function mocar_slide_fits(): array {
	return array(
		''        => 'Réglage général',
		'contain' => 'Photo entière (affiche, calendrier, texte)',
		'cover'   => 'Remplir le cadre (si le format est presque identique)',
	);
}

/** Dimensions d'origine d'une photo : [ largeur, hauteur ] (0 si inconnues). */
function mocar_image_size( int $id ): array {
	$m = wp_get_attachment_metadata( $id );
	$w = (int) ( $m['width'] ?? 0 );
	$h = (int) ( $m['height'] ?? 0 );
	return array( $w, $h );
}

/** Format réel d'une photo (« largeur/hauteur »), ou chaîne vide si inconnu. */
function mocar_image_ratio( int $id ): string {
	list( $w, $h ) = mocar_image_size( $id );
	return ( $w > 0 && $h > 0 ) ? $w . '/' . $h : '';
}

/** Format en nombre (largeur ÷ hauteur), 0 si inconnu. */
function mocar_ratio_value( string $ratio ): float {
	if ( preg_match( '#^(\d+(?:\.\d+)?)\s*/\s*(\d+(?:\.\d+)?)$#', $ratio, $m ) && (float) $m[2] > 0 ) {
		return (float) $m[1] / (float) $m[2];
	}
	return 0.0;
}

/* Bornes du cadre : ni plus haut que 4:5 (portrait), ni plus large que 16:9. */
const MOCAR_RATIO_MIN = 0.8;
const MOCAR_RATIO_MAX = 1.7778;
/* Écart de format toléré pour « Remplir le cadre » : au-delà, la photo est affichée entière (aucune coupe visible). */
const MOCAR_COVER_TOLERANCE = 0.05;
/* En dessous de cette largeur (px), une photo risque de paraître floue sur un écran haute définition. */
const MOCAR_MIN_WIDTH = 1200;

/**
 * Format du cadre réellement utilisé (largeur ÷ hauteur).
 * « Automatique » : moyenne géométrique des formats de toutes les photos, bornée entre 4:5 et 16:9.
 * Le cadre convient ainsi au mieux à toutes les photos, sans devenir démesuré avec une affiche en hauteur.
 */
function mocar_frame_ratio( array $slides, array $settings ): float {
	if ( 'auto' !== $settings['ratio'] ) {
		$r = mocar_ratio_value( $settings['ratio'] );
		return $r > 0 ? $r : 1.5;
	}
	$sum = 0.0;
	$n   = 0;
	foreach ( $slides as $slide ) {
		$r = mocar_ratio_value( mocar_image_ratio( (int) $slide['id'] ) );
		if ( $r > 0 ) {
			$sum += log( $r );
			++$n;
		}
	}
	$r = $n ? exp( $sum / $n ) : 1.5;
	return max( MOCAR_RATIO_MIN, min( MOCAR_RATIO_MAX, $r ) );
}

/** Cadrage effectif d'une photo : « Remplir » n'est appliqué que si la coupe reste imperceptible. */
function mocar_effective_fit( array $slide, float $frame, array $settings ): string {
	$fit = '' !== $slide['fit'] ? $slide['fit'] : $settings['fit'];
	if ( 'cover' !== $fit ) {
		return 'contain';
	}
	$r = mocar_ratio_value( mocar_image_ratio( (int) $slide['id'] ) );
	if ( $r <= 0 || $frame <= 0 || abs( log( $r / $frame ) ) > log( 1 + MOCAR_COVER_TOLERANCE ) ) {
		return 'contain';
	}
	return 'cover';
}

/** Fonds proposés autour d'une photo entière. */
function mocar_backgrounds(): array {
	return array(
		'uni'   => 'Fond uni champagne, aux couleurs du site (recommandé)',
		'blanc' => 'Fond blanc',
		'flou'  => 'Fond flouté tiré de la photo',
	);
}

/** Formats d'image proposés (largeur / hauteur). */
function mocar_ratios(): array {
	return array(
		'auto' => 'Automatique : équilibré pour toutes les photos (recommandé)',
		'3/2'  => 'Paysage 3:2 (comme la photo actuelle)',
		'4/3'  => 'Paysage 4:3',
		'16/9' => 'Large 16:9',
		'1/1'  => 'Carré 1:1',
		'4/5'  => 'Portrait 4:5',
		'2/3'  => 'Portrait 2:3',
	);
}

function mocar_default_settings(): array {
	return array(
		'speed'      => 5,
		'transition' => 'fade',
		'fit'        => 'contain',
		'ratio'      => 'auto',
		'bg'         => 'uni',
		'autoplay'   => 1,
		'display'    => 'popup',
		'pop_titre'  => 'Nos promotions et derniers arrivages',
	);
}

/** Où le carrousel est affiché. */
function mocar_displays(): array {
	return array(
		'popup'   => 'Fenêtre à l’entrée du site, une fois par visite, quelle que soit la page d’arrivée (recommandé)',
		'accueil' => 'Dans le bandeau de l’accueil (ancien affichage)',
	);
}

/** Types de diapositive produit et badge automatique associé. */
function mocar_kinds(): array {
	return array(
		'promo'    => 'Promotion',
		'arrivage' => 'Dernier arrivage',
	);
}

/**
 * Passage en 1.3.0 : les réglages qui coupaient ou agrandissaient les photos sont remis aux valeurs sûres
 * (photo entière, cadre automatique, fond uni). Exécuté une seule fois.
 */
function mocar_maybe_upgrade(): void {
	$done = (string) get_option( 'mocar_db_version', '' );
	if ( version_compare( $done, '1.3.0', '>=' ) ) {
		return;
	}
	$s = get_option( 'mocar_settings', array() );
	if ( is_array( $s ) && $s ) {
		$s['fit']   = 'contain';
		$s['ratio'] = 'auto';
		$s['bg']    = 'uni';
		update_option( 'mocar_settings', $s, false );
	}
	update_option( 'mocar_db_version', '1.3.0', false );
}

/** Passage en 1.4.0 : le carrousel quitte l'accueil pour la fenêtre d'entrée du site (réglable). Une seule fois. */
function mocar_maybe_upgrade_140(): void {
	if ( version_compare( (string) get_option( 'mocar_db_version', '' ), '1.4.0', '>=' ) ) {
		return;
	}
	$s = get_option( 'mocar_settings', array() );
	$s = is_array( $s ) ? $s : array();
	$s['display'] = 'popup';
	update_option( 'mocar_settings', $s, false );
	update_option( 'mocar_db_version', '1.4.0', false );
}
add_action( 'init', 'mocar_maybe_upgrade_140', 6 );
add_action( 'init', 'mocar_maybe_upgrade', 5 );

function mocar_get_settings(): array {
	$s = get_option( 'mocar_settings', array() );
	return mocar_sanitize_settings( is_array( $s ) ? $s : array() );
}

function mocar_sanitize_settings( array $in ): array {
	$d   = mocar_default_settings();
	$out = array();
	$out['speed']      = isset( $in['speed'] ) ? max( 2, min( 20, (int) round( (float) $in['speed'] ) ) ) : $d['speed'];
	$out['transition'] = ( isset( $in['transition'] ) && isset( mocar_transitions()[ $in['transition'] ] ) ) ? $in['transition'] : $d['transition'];
	$out['fit']        = ( isset( $in['fit'] ) && isset( mocar_fits()[ $in['fit'] ] ) ) ? $in['fit'] : $d['fit'];
	$out['ratio']      = ( isset( $in['ratio'] ) && isset( mocar_ratios()[ $in['ratio'] ] ) ) ? $in['ratio'] : $d['ratio'];
	$out['bg']         = ( isset( $in['bg'] ) && isset( mocar_backgrounds()[ $in['bg'] ] ) ) ? $in['bg'] : $d['bg'];
	$out['autoplay']   = array_key_exists( 'autoplay', $in ) ? ( empty( $in['autoplay'] ) ? 0 : 1 ) : $d['autoplay'];
	$out['display']    = ( isset( $in['display'] ) && isset( mocar_displays()[ $in['display'] ] ) ) ? $in['display'] : $d['display'];
	$titre             = isset( $in['pop_titre'] ) ? trim( sanitize_text_field( (string) $in['pop_titre'] ) ) : '';
	$out['pop_titre']  = '' !== $titre ? mb_substr( $titre, 0, 70 ) : $d['pop_titre'];
	return $out;
}

/** Produit WooCommerce publié et visible, ou null. */
function mocar_product( int $product_id ) {
	if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$p = wc_get_product( $product_id );
	if ( ! $p || 'publish' !== $p->get_status() || ! $p->is_visible() ) {
		return null;
	}
	return $p;
}

/**
 * Prix affichés : [ prix actuel, ancien prix (barré, seulement en promotion) ], en texte simple « 3,90 € ».
 * (get_price_html() contient des textes pour lecteurs d'écran qui s'afficheraient une fois les balises retirées.)
 * Produit à variantes : « Dès 3,90 € ».
 */
function mocar_prices( $p ): array {
	$fmt = static function ( $v ): string {
		if ( '' === (string) $v ) {
			return '';
		}
		$html = function_exists( 'wc_price' ) ? wc_price( (float) $v ) : number_format_i18n( (float) $v, 2 ) . ' €';
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	if ( $p->is_type( 'variable' ) ) {
		$min = $p->get_variation_price( 'min', true );
		$max = $p->get_variation_price( 'max', true );
		$now = ( $min !== $max ? 'Dès ' : '' ) . $fmt( $min );
		$old = $p->is_on_sale() ? $fmt( $p->get_variation_regular_price( 'min', true ) ) : '';
		return array( $now, $old !== $fmt( $min ) ? $old : '' );
	}
	$now = $fmt( wc_get_price_to_display( $p ) );
	$old = $p->is_on_sale() ? $fmt( wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) ) ) : '';
	return array( $now, $old );
}

/** Remise en % d'un produit en promotion (la plus forte pour un produit à variantes), 0 sinon. */
function mocar_discount( $p ): int {
	if ( ! $p || ! $p->is_on_sale() ) {
		return 0;
	}
	$pairs = array();
	if ( $p->is_type( 'variable' ) ) {
		foreach ( $p->get_available_variations( 'objects' ) as $v ) {
			$pairs[] = array( (float) $v->get_regular_price(), (float) $v->get_sale_price() );
		}
	} else {
		$pairs[] = array( (float) $p->get_regular_price(), (float) $p->get_sale_price() );
	}
	$best = 0;
	foreach ( $pairs as $pr ) {
		if ( $pr[0] > 0 && $pr[1] > 0 && $pr[1] < $pr[0] ) {
			$best = max( $best, (int) round( 100 * ( $pr[0] - $pr[1] ) / $pr[0] ) );
		}
	}
	return $best;
}

/** Badge automatique d'une diapositive produit. */
function mocar_auto_badge( string $kind, $p ): string {
	if ( 'promo' === $kind ) {
		$pc = mocar_discount( $p );
		return $pc > 0 ? 'Promo −' . $pc . ' %' : 'Promo';
	}
	return 'Nouvel arrivage';
}

/** Ligne brute normalisée (photo ou produit). */
function mocar_normalize_row( array $s ): array {
	return array(
		'id'      => (int) ( $s['id'] ?? 0 ),
		'product' => (int) ( $s['product'] ?? 0 ),
		'kind'    => isset( mocar_kinds()[ (string) ( $s['kind'] ?? '' ) ] ) ? (string) $s['kind'] : '',
		'link'    => (string) ( $s['link'] ?? '' ),
		'alt'     => (string) ( $s['alt'] ?? '' ),
		'badge'   => (string) ( $s['badge'] ?? '' ),
		'fit'     => isset( mocar_slide_fits()[ (string) ( $s['fit'] ?? '' ) ] ) ? (string) ( $s['fit'] ?? '' ) : '',
	);
}

/**
 * Diapositives dans l'ordre.
 * $front = true : seulement celles à afficher (photo existante ; produit publié avec photo ; promotion encore en cours),
 * complétées par les données du produit (photo, lien, nom, prix, badge automatique).
 * $front = false (console) : toutes, avec un état « masquée » et sa raison.
 */
function mocar_get_slides( bool $front = true ): array {
	$out = array();
	foreach ( (array) get_option( 'mocar_slides', array() ) as $raw ) {
		if ( ! is_array( $raw ) ) {
			continue;
		}
		$s           = mocar_normalize_row( $raw );
		$s['hidden'] = '';
		if ( $s['product'] ) {
			if ( '' === $s['kind'] ) {
				$s['kind'] = 'arrivage';
			}
			$p = mocar_product( $s['product'] );
			if ( ! $p ) {
				$s['hidden'] = 'Produit introuvable, brouillon ou masqué.';
			} elseif ( ! $p->get_image_id() ) {
				$s['hidden'] = 'Produit sans photo.';
			} elseif ( ! $p->is_in_stock() ) {
				$s['hidden'] = 'Rupture de stock : masqué sur le site (réapparaîtra au retour du stock).';
			} elseif ( 'promo' === $s['kind'] && ! $p->is_on_sale() ) {
				$s['hidden'] = 'Promotion terminée : masquée sur le site (elle réapparaîtra si le produit repasse en promotion).';
			}
			if ( $p ) {
				$s['id']    = (int) $p->get_image_id();
				$s['title'] = $p->get_name();
				list( $s['price'], $s['price_old'] ) = mocar_prices( $p );
				$s['href']  = (string) get_permalink( $p->get_id() );
				$s['auto']  = mocar_auto_badge( $s['kind'], $p );
				$s['show']  = '' !== $s['badge'] ? $s['badge'] : $s['auto'];
				if ( '' === $s['alt'] ) {
					$s['alt'] = $p->get_name();
				}
			}
		} else {
			if ( ! $s['id'] || ! wp_attachment_is_image( $s['id'] ) ) {
				$s['hidden'] = 'Photo supprimée de la médiathèque.';
			}
			$s['kind']      = '';
			$s['title']     = '';
			$s['price']     = '';
			$s['price_old'] = '';
			$s['show']  = $s['badge'];
			$s['auto']  = '';
		}
		if ( $front && '' !== $s['hidden'] ) {
			continue;
		}
		$out[] = $s;
	}
	return $out;
}

/** Lien autorisé : adresse http(s) complète ou chemin du site (« /boutique/ »). Sinon vide. */
function mocar_sanitize_link( string $url ): string {
	$url = trim( $url );
	if ( '' === $url ) {
		return '';
	}
	if ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return esc_url_raw( home_url( $url ) );
	}
	if ( preg_match( '#^[a-z][a-z0-9+.\-]*:(?!//)#i', $url ) || preg_match( '#^(?!https?://)[a-z][a-z0-9+.\-]*://#i', $url ) ) {
		return ''; // javascript:, mailto:, data:, ftp://… refusés
	}
	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	} elseif ( ! preg_match( '#^https?://#i', $url ) ) {
		$url = 'https://' . $url;
	}
	return (string) esc_url_raw( $url, array( 'http', 'https' ) );
}

function mocar_save_slides( array $slides ): void {
	$clean = array();
	foreach ( $slides as $s ) {
		$s = mocar_normalize_row( (array) $s );
		$row = array(
			'alt'   => sanitize_text_field( $s['alt'] ),
			'badge' => mb_substr( sanitize_text_field( $s['badge'] ), 0, 40 ),
			'fit'   => $s['fit'],
		);
		if ( $s['product'] && function_exists( 'wc_get_product' ) && wc_get_product( $s['product'] ) ) {
			$clean[] = array( 'product' => $s['product'], 'kind' => '' !== $s['kind'] ? $s['kind'] : 'arrivage' ) + $row;
		} elseif ( ! $s['product'] && $s['id'] && wp_attachment_is_image( $s['id'] ) ) {
			$clean[] = array( 'id' => $s['id'], 'link' => mocar_sanitize_link( $s['link'] ) ) + $row;
		}
	}
	update_option( 'mocar_slides', array_values( $clean ), false );
}

/**
 * Produits proposés dans la console : promotions en cours d'abord (remise décroissante), puis les plus récents.
 * Retourne [ [ id, nom, promo (bool), remise %, date, en stock ] … ].
 */
function mocar_product_choices(): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}
	$list = array();
	foreach ( wc_get_products( array( 'status' => 'publish', 'limit' => 300, 'orderby' => 'date', 'order' => 'DESC', 'type' => array( 'simple', 'variable' ) ) ) as $p ) {
		if ( ! $p->is_visible() ) {
			continue;
		}
		$list[] = array(
			'id'     => $p->get_id(),
			'name'   => $p->get_name(),
			'promo'  => $p->is_on_sale(),
			'remise' => mocar_discount( $p ),
			'date'   => $p->get_date_created() ? $p->get_date_created()->date_i18n( 'd/m/Y' ) : '',
			'stock'  => $p->is_in_stock(),
			'photo'  => (bool) $p->get_image_id(),
		);
	}
	return $list;
}

/** Lien effectif d'une photo : son lien, sinon la boutique. */
function mocar_slide_href( array $slide ): string {
	if ( ! empty( $slide['href'] ) ) {
		return $slide['href'];
	}
	if ( '' !== $slide['link'] ) {
		return $slide['link'];
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/boutique/' );
}
