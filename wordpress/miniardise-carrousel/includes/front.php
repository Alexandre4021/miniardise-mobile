<?php
/**
 * Affichage public du carrousel.
 *
 * Deux modes (réglage « display ») :
 *  - popup   : fenêtre ouverte à l'entrée du site, une fois par visite, quelle que soit la page d'arrivée.
 *              Le contenu est placé dans un <template> : rien n'est téléchargé (images comprises) tant que la
 *              fenêtre ne s'ouvre pas. Aucun effet sur le chargement, le CLS ni le contenu indexé de la page.
 *  - accueil : ancien affichage, à la place de la première image du bandeau d'accueil (filtre « mo_home_hero_html »).
 * Utilisable aussi ailleurs avec le code court [mo_carrousel].
 *
 * @package miniardise-carrousel
 */

defined( 'ABSPATH' ) || exit;

function mocar_enqueue_front(): void {
	wp_enqueue_style( 'mocar', MOCAR_URL . 'assets/mocar-' . MOCAR_VERSION . '.css', array(), MOCAR_VERSION );
	wp_enqueue_script( 'mocar', MOCAR_URL . 'assets/mocar-' . MOCAR_VERSION . '.js', array(), MOCAR_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

/** Pages où la fenêtre ne s'ouvre jamais : tunnel d'achat et compte client (ne pas gêner une commande). */
function mocar_popup_allowed(): bool {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || get_query_var( 'mocar_console' ) ) {
		return false;
	}
	if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) {
		return false;
	}
	return (bool) apply_filters( 'mocar_popup_allowed', true );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$s = mocar_get_settings();
		if ( 'popup' === $s['display'] ) {
			if ( mocar_popup_allowed() && mocar_get_slides() ) {
				// Script différé seulement : la feuille de style est chargée par le script juste avant l'ouverture
				// (aucune ressource bloquante ajoutée aux pages).
				wp_enqueue_script( 'mocar', MOCAR_URL . 'assets/mocar-' . MOCAR_VERSION . '.js', array(), MOCAR_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			}
		} elseif ( is_front_page() && mocar_get_slides() ) {
			mocar_enqueue_front();
		}
	}
);

/**
 * HTML du carrousel (chaîne vide si aucune diapositive).
 *
 * @param string $context 'accueil' (bandeau) ou 'popup' (fenêtre d'entrée).
 */
function mocar_render( string $context = 'accueil' ): string {
	$slides = mocar_get_slides();
	if ( ! $slides ) {
		return '';
	}
	$popup = 'popup' === $context;
	$s     = mocar_get_settings();
	$count = count( $slides );
	$frame = mocar_frame_ratio( $slides, $s );
	if ( $popup ) {
		// Dans la fenêtre : cadre presque carré (photos produit), pour garder le nom et le prix visibles sans défiler.
		$frame = max( 1.0, min( 1.5, $frame ) );
	}
	$uid   = 'mocar-' . wp_unique_id();
	$first = '';

	ob_start();
	?>
	<div class="mocar mocar--<?php echo esc_attr( $s['transition'] ); ?> mocar--bg-<?php echo esc_attr( $s['bg'] ); ?><?php echo $popup ? ' mocar--popup' : ''; ?>" id="<?php echo esc_attr( $uid ); ?>"
		role="region" aria-roledescription="carrousel" aria-label="<?php echo esc_attr( $popup ? $s['pop_titre'] : 'Nos fruits secs en images' ); ?>"
		data-speed="<?php echo esc_attr( (string) ( $s['speed'] * 1000 ) ); ?>"
		data-autoplay="<?php echo esc_attr( (string) ( $count > 1 ? $s['autoplay'] : 0 ) ); ?>"
		style="--mocar-ratio: <?php echo esc_attr( number_format( $frame, 4, '.', '' ) ); ?>;">
		<div class="mocar__viewport">
			<div class="mocar__track" aria-live="off">
				<?php foreach ( $slides as $i => $slide ) :
					$alt = '' !== $slide['alt'] ? $slide['alt'] : (string) get_post_meta( $slide['id'], '_wp_attachment_image_alt', true );
					/*
					 * Netteté : « 1536x1536 » avec srcset ; « sizes » fidèle à la largeur réelle
					 * (≈ 640 px dans le bandeau, ≈ 520 px dans la fenêtre, pleine largeur sur mobile).
					 */
					$img = wp_get_attachment_image(
						$slide['id'],
						'1536x1536',
						false,
						array(
							'class'         => 'mocar__img',
							'alt'           => $alt,
							'loading'       => 0 === $i ? 'eager' : 'lazy',
							'fetchpriority' => ( 0 === $i && ! $popup ) ? 'high' : 'auto',
							'decoding'      => 0 === $i ? 'sync' : 'async',
							'sizes'         => $popup ? '(max-width: 600px) 92vw, 540px' : '(max-width: 899px) 100vw, 640px',
							'draggable'     => 'false',
						)
					);
					$href  = mocar_slide_href( $slide );
					$show  = (string) $slide['show'];
					$name  = '' !== $slide['title'] ? $slide['title'] : $alt;
					$label = '' !== $name ? 'Voir : ' . $name : ( '' !== $show ? 'Voir : ' . $show : 'Voir la boutique' );
					$fit   = $slide['product'] ? 'contain' : mocar_effective_fit( $slide, $frame, $s );
					$bg    = ( 'contain' === $fit && 'flou' === $s['bg'] ) ? wp_get_attachment_image_url( $slide['id'], 'large' ) : '';
					$full  = (string) wp_get_attachment_image_url( $slide['id'], 'full' );
					if ( 0 === $i ) {
						$first = $href;
					}
					?>
					<div class="mocar__slide mocar__slide--<?php echo esc_attr( $fit ); ?><?php echo $slide['product'] ? ' mocar__slide--produit mocar__slide--' . esc_attr( $slide['kind'] ) : ''; ?><?php echo 0 === $i ? ' is-active' : ''; ?>" role="group" aria-roledescription="diapositive"
						aria-label="<?php echo esc_attr( sprintf( '%d sur %d', $i + 1, $count ) ); ?>"<?php echo 0 === $i ? '' : ' aria-hidden="true"'; ?>
						data-href="<?php echo esc_url( $href ); ?>" data-full="<?php echo esc_url( $full ); ?>" data-badge="<?php echo esc_attr( $show ); ?>" data-alt="<?php echo esc_attr( $alt ); ?>"
						data-cta="<?php echo esc_attr( $slide['product'] ? 'Voir le produit' : 'Découvrir' ); ?>">
						<?php if ( $bg ) : ?>
							<span class="mocar__bg" aria-hidden="true" style="background-image:url('<?php echo esc_url( $bg ); ?>')"></span>
						<?php endif; ?>
						<a class="mocar__link" href="<?php echo esc_url( $href ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"<?php echo 0 === $i ? '' : ' tabindex="-1"'; ?>>
							<?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</a>
						<?php if ( '' !== $show ) : ?>
							<span class="mocar__etiquette mocar__etiquette--<?php echo esc_attr( $slide['kind'] ? $slide['kind'] : 'photo' ); ?>" aria-hidden="true"><?php echo esc_html( $show ); ?></span>
						<?php endif; ?>
						<?php if ( $slide['product'] ) : ?>
							<div class="mocar__produit">
								<span class="mocar__nom"><?php echo esc_html( $slide['title'] ); ?></span>
								<?php if ( '' !== $slide['price'] ) : ?>
									<span class="mocar__prix">
										<?php if ( ! empty( $slide['price_old'] ) ) : ?>
											<del class="mocar__prix-avant"><span class="screen-reader-text">Prix initial : </span><?php echo esc_html( $slide['price_old'] ); ?></del>
											<span class="screen-reader-text">Prix promo : </span>
										<?php endif; ?>
										<?php echo esc_html( $slide['price'] ); ?>
									</span>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( $count > 1 ) : ?>
				<button type="button" class="mocar__btn mocar__btn--prev" aria-controls="<?php echo esc_attr( $uid ); ?>" aria-label="Précédent"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
				<button type="button" class="mocar__btn mocar__btn--next" aria-controls="<?php echo esc_attr( $uid ); ?>" aria-label="Suivant"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
			<?php endif; ?>
		</div>
		<?php /* Barre sous la photo : points, agrandir, lien. */ ?>
		<div class="mocar__foot">
			<?php if ( $count > 1 ) : ?>
				<div class="mocar__bar">
					<button type="button" class="mocar__pause" aria-label="Mettre le défilement en pause" data-label-play="Relancer le défilement" data-label-pause="Mettre le défilement en pause"><svg class="mocar__ico-pause" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/></svg><svg class="mocar__ico-play" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M8 5l11 7-11 7z" fill="currentColor"/></svg></button>
					<div class="mocar__dots">
						<?php for ( $i = 0; $i < $count; $i++ ) : ?>
							<button type="button" class="mocar__dot<?php echo 0 === $i ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( 'Afficher la diapositive %d', $i + 1 ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>></button>
						<?php endfor; ?>
					</div>
				</div>
			<?php endif; ?>
			<div class="mocar__actions">
				<?php if ( ! $popup ) : ?>
					<button type="button" class="mocar__zoom" aria-label="Agrandir la photo" title="Agrandir la photo"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M15.5 15.5L21 21M10.5 7.5v6M7.5 10.5h6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
				<?php endif; ?>
				<a class="mocar__cta" href="<?php echo esc_url( $first ); ?>"><span class="mocar__cta-txt"><?php echo esc_html( $slides[0]['product'] ? 'Voir le produit' : 'Découvrir' ); ?></span><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
			</div>
		</div>
		<?php if ( ! $popup ) : ?>
			<dialog class="mocar__lb" aria-label="Photo agrandie">
				<button type="button" class="mocar__lb-close" aria-label="Fermer"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button>
				<img class="mocar__lb-img" alt="Photo du carrousel agrandie" decoding="async">
			</dialog>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/* ------------------------------------------------------------------ Fenêtre d'entrée */

add_action(
	'wp_footer',
	static function () {
		$s = mocar_get_settings();
		if ( 'popup' !== $s['display'] || ! mocar_popup_allowed() ) {
			return;
		}
		$carousel = mocar_render( 'popup' );
		if ( '' === $carousel ) {
			return;
		}
		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/boutique/' );
		?>
		<template id="mocar-pop-tpl" data-delay="1800" data-hours="12" data-css="<?php echo esc_url( MOCAR_URL . 'assets/mocar-' . MOCAR_VERSION . '.css' ); ?>">
			<dialog class="mocar-pop" aria-labelledby="mocar-pop-titre">
				<div class="mocar-pop__boite">
					<button type="button" class="mocar-pop__fermer" aria-label="Fermer la fenêtre"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg></button>
					<p class="mocar-pop__sur">Epicerie Fine MiniarDise</p>
					<h2 class="mocar-pop__titre" id="mocar-pop-titre"><?php echo esc_html( $s['pop_titre'] ); ?></h2>
					<?php echo $carousel; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="mocar-pop__bas">
						<a class="mocar-pop__boutique" href="<?php echo esc_url( $shop ); ?>">Voir toute la boutique</a>
						<button type="button" class="mocar-pop__plus-tard">Continuer ma visite</button>
					</p>
				</div>
			</dialog>
		</template>
		<?php
	},
	50
);

/* Ancien affichage : remplacement de l'image du bandeau d'accueil (mode « accueil » seulement). */
add_filter(
	'mo_home_hero_html',
	static function ( $html ) {
		if ( 'accueil' !== mocar_get_settings()['display'] ) {
			return $html;
		}
		$carousel = mocar_render( 'accueil' );
		if ( '' === $carousel ) {
			return $html;
		}
		$replaced = preg_replace_callback(
			'#<figure class="fx-figure[^"]*">.*?</figure>#s',
			static function () use ( $carousel ) {
				return $carousel;
			},
			(string) $html,
			1,
			$n
		);
		return ( $n && is_string( $replaced ) ) ? $replaced : $html;
	}
);

add_shortcode(
	'mo_carrousel',
	static function () {
		mocar_enqueue_front();
		return mocar_render( 'accueil' );
	}
);
