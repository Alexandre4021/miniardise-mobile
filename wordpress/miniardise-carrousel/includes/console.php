<?php
/**
 * Console de gestion du carrousel — administrateurs uniquement.
 *
 *  - Administration WordPress : menu « Carrousel accueil ».
 *  - Mobile : https://site/gestion-carrousel/ (page autonome, pensée pour le téléphone).
 *    Non connecté → page de connexion WordPress (identifiant + mot de passe du back-office), puis retour ici.
 *    Connecté sans droit d'administration → accès refusé.
 *
 * Les deux consoles affichent le même formulaire, envoyé à admin-post.php (action « mocar_save »),
 * protégé par jeton (nonce) et contrôle du droit « manage_options ».
 *
 * @package miniardise-carrousel
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ Accès mobile */

function mocar_register_rewrite(): void {
	add_rewrite_rule( '^' . MOCAR_SLUG_MOBILE . '/?$', 'index.php?mocar_console=1', 'top' );
}
add_action( 'init', 'mocar_register_rewrite' );

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'mocar_console';
		return $vars;
	}
);

function mocar_mobile_url(): string {
	return get_option( 'permalink_structure' ) ? home_url( '/' . MOCAR_SLUG_MOBILE . '/' ) : add_query_arg( 'mocar_console', '1', home_url( '/' ) );
}

add_action(
	'template_redirect',
	static function () {
		if ( ! get_query_var( 'mocar_console' ) ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'X-Frame-Options: SAMEORIGIN', true );
		if ( ! is_user_logged_in() ) {
			auth_redirect(); // connexion WordPress puis retour sur la console
		}
		if ( ! current_user_can( MOCAR_CAP ) ) {
			wp_die( 'Accès réservé aux administrateurs du site.', 'Accès refusé', array( 'response' => 403 ) );
		}
		mocar_mobile_page();
		exit;
	},
	1
);

function mocar_mobile_page(): void {
	$css = MOCAR_URL . 'assets/mocar-admin-' . MOCAR_VERSION . '.css?ver=' . MOCAR_VERSION;
	$js  = MOCAR_URL . 'assets/mocar-admin-' . MOCAR_VERSION . '.js?ver=' . MOCAR_VERSION;
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#f1e2bd">
<title>Carrousel promotions — MiniarDise</title>
<link rel="stylesheet" href="<?php echo esc_url( $css ); ?>">
</head>
<body class="mocar-mobile">
<header class="mocar-top">
	<div>
		<strong>Carrousel promotions</strong>
		<span><?php echo esc_html( wp_get_current_user()->display_name ); ?></span>
	</div>
	<nav>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">Voir le site</a>
		<a href="<?php echo esc_url( wp_logout_url( mocar_mobile_url() ) ); ?>">Déconnexion</a>
	</nav>
</header>
<main class="mocar-console-wrap">
	<?php mocar_console_html( 'mobile' ); ?>
</main>
<script src="<?php echo esc_url( $js ); ?>"></script>
</body>
</html>
	<?php
}

/* ------------------------------------------------------------------ Administration */

add_action(
	'admin_menu',
	static function () {
		$hook = add_menu_page(
			'Carrousel : promotions et arrivages',
			'Carrousel promos',
			MOCAR_CAP,
			'mocar',
			static function () {
				echo '<div class="wrap"><h1>Carrousel : promotions et derniers arrivages</h1>';
				echo '<p class="mocar-mobile-link">Gestion depuis le téléphone : <a href="' . esc_url( mocar_mobile_url() ) . '" target="_blank" rel="noopener">' . esc_html( mocar_mobile_url() ) . '</a> <span>(réservé aux administrateurs, identifiant et mot de passe du back-office)</span></p>';
				mocar_console_html( 'admin' );
				echo '</div>';
			},
			'dashicons-images-alt2',
			58
		);
		add_action(
			'admin_print_scripts-' . $hook,
			static function () {
				wp_enqueue_media();
				wp_enqueue_style( 'mocar-admin', MOCAR_URL . 'assets/mocar-admin-' . MOCAR_VERSION . '.css', array(), MOCAR_VERSION );
				wp_enqueue_script( 'mocar-admin', MOCAR_URL . 'assets/mocar-admin-' . MOCAR_VERSION . '.js', array( 'jquery' ), MOCAR_VERSION, true );
			}
		);
	}
);

/* ------------------------------------------------------------------ Formulaire commun */

function mocar_notice_key(): string {
	return 'mocar_notice_' . get_current_user_id();
}

function mocar_console_html( string $context ): void {
	$slides   = mocar_get_slides( false );
	$settings = mocar_get_settings();
	$choices  = mocar_product_choices();
	$used     = array();
	foreach ( $slides as $sl ) {
		if ( $sl['product'] ) {
			$used[ $sl['product'] ] = true;
		}
	}
	$notice   = get_transient( mocar_notice_key() );
	delete_transient( mocar_notice_key() );
	$shop     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/boutique/' );
	$max_mo   = (int) floor( wp_max_upload_size() / MB_IN_BYTES );
	$visible  = array_values( array_filter( $slides, static function ( $sl ) { return '' === $sl['hidden']; } ) );
	$frame    = $visible ? mocar_frame_ratio( $visible, $settings ) : 0.0;
	?>
	<div class="mocar-console mocar-console--<?php echo esc_attr( $context ); ?>">
		<?php if ( is_array( $notice ) ) : ?>
			<div class="mocar-notice mocar-notice--<?php echo esc_attr( $notice['type'] ); ?>" role="status"><?php echo esc_html( $notice['text'] ); ?></div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="mocar-form">
			<input type="hidden" name="action" value="mocar_save">
			<input type="hidden" name="context" value="<?php echo esc_attr( $context ); ?>">
			<?php wp_nonce_field( 'mocar_save', 'mocar_nonce' ); ?>
			<?php /* Bouton par défaut : la touche Entrée enregistre (et ne déplace pas une photo). */ ?>
			<button type="submit" name="do" value="save" class="mocar-default-submit" tabindex="-1" aria-hidden="true">Enregistrer</button>

			<section class="mocar-card">
				<h2>Diapositives <span class="mocar-count"><?php echo (int) count( $visible ); ?> affichée(s) sur <?php echo (int) count( $slides ); ?></span></h2>
				<?php if ( ! $slides ) : ?>
					<p class="mocar-empty">Aucune diapositive : la fenêtre ne s'ouvre pas. Ajoutez des produits ou des photos ci-dessous.</p>
				<?php endif; ?>
				<ol class="mocar-list">
					<?php foreach ( $slides as $i => $slide ) : ?>
						<li class="mocar-item<?php echo $slide['product'] ? ' mocar-item--produit' : ''; ?><?php echo '' !== $slide['hidden'] ? ' is-hidden' : ''; ?>">
							<?php if ( $slide['product'] ) : ?>
							<input type="hidden" name="slides[<?php echo (int) $i; ?>][product]" value="<?php echo (int) $slide['product']; ?>">
							<div class="mocar-item__thumb"><?php echo $slide['id'] ? wp_get_attachment_image( $slide['id'], 'thumbnail', false, array( 'loading' => 'lazy' ) ) : ''; // phpcs:ignore ?></div>
							<div class="mocar-item__fields">
								<p class="mocar-item__nom"><strong><?php echo esc_html( $slide['title'] ?? ( '#' . $slide['product'] ) ); ?></strong>
									<?php if ( ! empty( $slide['price'] ) ) : ?><span><?php echo esc_html( $slide['price'] ); ?></span><?php endif; ?></p>
								<?php if ( '' !== $slide['hidden'] ) : ?>
									<p class="mocar-warn"><?php echo esc_html( $slide['hidden'] ); ?></p>
								<?php endif; ?>
								<label>Type
									<select name="slides[<?php echo (int) $i; ?>][kind]">
										<?php foreach ( mocar_kinds() as $key => $label ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $slide['kind'], $key ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<label>Badge
									<input type="text" name="slides[<?php echo (int) $i; ?>][badge]" value="<?php echo esc_attr( $slide['badge'] ); ?>" maxlength="40" placeholder="<?php echo esc_attr( (string) ( $slide['auto'] ?? '' ) ); ?>">
								</label>
								<small>Vide = badge automatique « <?php echo esc_html( (string) ( $slide['auto'] ?? '' ) ); ?> » (remise calculée sur le prix du produit). Photo, nom, prix et lien viennent de la fiche produit.</small>
								<input type="hidden" name="slides[<?php echo (int) $i; ?>][alt]" value="<?php echo esc_attr( $slide['alt'] === ( $slide['title'] ?? '' ) ? '' : $slide['alt'] ); ?>">
							</div>
							<?php else : ?>
							<input type="hidden" name="slides[<?php echo (int) $i; ?>][id]" value="<?php echo (int) $slide['id']; ?>">
							<div class="mocar-item__thumb"><?php echo wp_get_attachment_image( $slide['id'], 'medium', false, array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
								<?php
								list( $pw, $ph ) = mocar_image_size( (int) $slide['id'] );
								if ( $pw && $ph ) :
									?>
									<small class="mocar-dim"><?php echo (int) $pw . ' × ' . (int) $ph; ?> px</small>
								<?php endif; ?>
							</div>
							<div class="mocar-item__fields">
								<?php if ( $pw && max( $pw, $ph ) < MOCAR_MIN_WIDTH ) : ?>
									<p class="mocar-warn">Photo petite (<?php echo (int) $pw . ' × ' . (int) $ph; ?> px) : elle risque de paraître floue. Préférez une version d'au moins <?php echo (int) MOCAR_MIN_WIDTH; ?> px sur le plus grand côté.</p>
								<?php endif; ?>
								<?php if ( 'cover' === ( '' !== $slide['fit'] ? $slide['fit'] : $settings['fit'] ) && 'contain' === mocar_effective_fit( $slide, $frame, $settings ) ) : ?>
									<p class="mocar-info">Format trop différent du cadre : cette photo est affichée entière pour ne rien couper.</p>
								<?php endif; ?>
								<label>Lien de la photo
									<input type="url" inputmode="url" name="slides[<?php echo (int) $i; ?>][link]" value="<?php echo esc_attr( $slide['link'] ); ?>" placeholder="<?php echo esc_attr( $shop ); ?>">
								</label>
								<small>Vide = lien vers la boutique.</small>
								<label>Badge (étiquette posée sur la photo)
									<input type="text" name="slides[<?php echo (int) $i; ?>][badge]" value="<?php echo esc_attr( $slide['badge'] ); ?>" maxlength="40" placeholder="Ex. : Nouveau, -10 %, Récolte 2026">
								</label>
								<small>Vide = pas de badge. 40 caractères maximum.</small>
								<label>Cadrage de cette photo
									<select name="slides[<?php echo (int) $i; ?>][fit]">
										<?php foreach ( mocar_slide_fits() as $key => $label ) : ?>
											<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $slide['fit'], $key ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</label>
								<small>Affiche ou visuel avec du texte : choisissez « Photo entière ».</small>
								<label>Description (lecteurs d'écran / référencement)
									<input type="text" name="slides[<?php echo (int) $i; ?>][alt]" value="<?php echo esc_attr( $slide['alt'] ); ?>" maxlength="160" placeholder="Ex. : Bol de pistaches d'Alep">
								</label>
							</div>
							<?php endif; ?>
							<div class="mocar-item__actions">
								<span class="mocar-pos"><?php echo (int) $i + 1; ?></span>
								<button type="submit" name="do" value="up:<?php echo (int) $i; ?>" class="mocar-btn mocar-btn--icon" aria-label="Monter la diapositive <?php echo (int) $i + 1; ?>" <?php disabled( 0 === $i ); ?>>↑</button>
								<button type="submit" name="do" value="down:<?php echo (int) $i; ?>" class="mocar-btn mocar-btn--icon" aria-label="Descendre la diapositive <?php echo (int) $i + 1; ?>" <?php disabled( count( $slides ) - 1 === $i ); ?>>↓</button>
								<button type="submit" name="do" value="delete:<?php echo (int) $i; ?>" class="mocar-btn mocar-btn--danger" data-confirm="<?php echo esc_attr( $slide['product'] ? 'Retirer ce produit du carrousel ? (le produit reste en boutique)' : 'Retirer cette photo du carrousel ? (elle reste dans la médiathèque)' ); ?>">Retirer</button>
							</div>
						</li>
					<?php endforeach; ?>
				</ol>

				<div class="mocar-add mocar-add--produit">
					<h3>Ajouter un produit</h3>
					<label>Produit
						<select name="add_product" id="mocar-add-product">
							<option value="">— Choisir un produit —</option>
							<?php
							$groups = array(
								'Promotions en cours' => array_filter( $choices, static function ( $c ) { return $c['promo']; } ),
								'Tous les produits (du plus récent au plus ancien)' => $choices,
							);
							foreach ( $groups as $glabel => $items ) :
								if ( ! $items ) {
									continue;
								}
								?>
								<optgroup label="<?php echo esc_attr( $glabel ); ?>">
									<?php foreach ( $items as $c ) :
										$extra = array();
										if ( $c['promo'] ) {
											$extra[] = $c['remise'] ? 'promo −' . $c['remise'] . ' %' : 'promo';
										}
										if ( $c['date'] ) {
											$extra[] = 'ajouté le ' . $c['date'];
										}
										if ( ! $c['stock'] ) {
											$extra[] = 'rupture';
										}
										if ( ! $c['photo'] ) {
											$extra[] = 'sans photo';
										}
										if ( isset( $used[ $c['id'] ] ) ) {
											$extra[] = 'déjà dans le carrousel';
										}
										?>
										<option value="<?php echo (int) $c['id']; ?>" data-promo="<?php echo $c['promo'] ? '1' : '0'; ?>"><?php echo esc_html( $c['name'] . ( $extra ? ' (' . implode( ', ', $extra ) . ')' : '' ) ); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php endforeach; ?>
						</select>
					</label>
					<label>Afficher comme
						<select name="add_kind" id="mocar-add-kind">
							<?php foreach ( mocar_kinds() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<div class="mocar-add__btns">
						<button type="submit" name="do" value="add_product" class="mocar-btn mocar-btn--gold">+ Ajouter ce produit</button>
						<button type="submit" name="do" value="add_promos" class="mocar-btn">Ajouter toutes les promotions en cours</button>
					</div>
					<small>Les promotions disparaissent seules de la fenêtre à la fin de la promotion, et tout produit en rupture est masqué jusqu'au retour du stock.</small>
				</div>

				<div class="mocar-add">
					<h3>Ajouter une photo (visuel, affiche…)</h3>
					<label class="mocar-file">
						<span class="mocar-btn mocar-btn--gold">+ Ajouter des photos</span>
						<input type="file" name="mocar_new[]" accept="image/jpeg,image/png,image/webp" multiple data-autosubmit>
					</label>
					<small>JPEG, PNG ou WebP, 10 photos par envoi. Les photos du téléphone sont réduites automatiquement avant l'envoi (limite du serveur : <?php echo (int) $max_mo; ?> Mo). Pour une image nette : 1600 px conseillés sur le plus grand côté (1200 px minimum). Les photos sont toujours affichées entières ; une affiche reste lisible grâce au bouton « Agrandir » sous le carrousel.</small>
					<?php if ( 'admin' === $context ) : ?>
						<button type="button" class="mocar-btn" id="mocar-media">Choisir dans la médiathèque</button>
						<div id="mocar-media-ids"></div>
					<?php endif; ?>
				</div>
			</section>

			<section class="mocar-card">
				<h2>Affichage</h2>
				<fieldset>
					<legend>Où afficher le carrousel</legend>
					<?php foreach ( mocar_displays() as $key => $label ) : ?>
						<label class="mocar-radio"><input type="radio" name="settings[display]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $settings['display'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label>Titre de la fenêtre
					<input type="text" name="settings[pop_titre]" value="<?php echo esc_attr( $settings['pop_titre'] ); ?>" maxlength="70">
				</label>
				<small>La fenêtre s'ouvre près de 2 secondes après l'arrivée, au plus une fois toutes les 12 heures par visiteur, jamais dans le panier, la commande ou le compte client.</small>
			</section>

			<section class="mocar-card">
				<h2>Défilement</h2>
				<label><span>Durée d'affichage de chaque photo : <output id="mocar-speed-out"><?php echo (int) $settings['speed']; ?></output> s</span>
					<input type="range" name="settings[speed]" id="mocar-speed" min="2" max="20" step="1" value="<?php echo (int) $settings['speed']; ?>">
				</label>
				<fieldset>
					<legend>Transition</legend>
					<?php foreach ( mocar_transitions() as $key => $label ) : ?>
						<label class="mocar-radio"><input type="radio" name="settings[transition]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $settings['transition'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<fieldset>
					<legend>Cadrage des photos</legend>
					<?php foreach ( mocar_fits() as $key => $label ) : ?>
						<label class="mocar-radio"><input type="radio" name="settings[fit]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $settings['fit'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label>Fond autour d'une photo entière
					<select name="settings[bg]">
						<?php foreach ( mocar_backgrounds() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['bg'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>Format du cadre
					<select name="settings[ratio]">
						<?php foreach ( mocar_ratios() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['ratio'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<?php if ( $frame ) : ?>
					<small>Cadre actuel : <?php echo esc_html( number_format_i18n( $frame, 2 ) ); ?> (largeur ÷ hauteur). Sa hauteur est limitée pour ne jamais dépasser l'écran.</small>
				<?php endif; ?>
				<input type="hidden" name="settings[autoplay]" value="0">
				<label class="mocar-check"><input type="checkbox" name="settings[autoplay]" value="1" <?php checked( $settings['autoplay'], 1 ); ?>> Défilement automatique (le visiteur peut toujours le mettre en pause)</label>
			</section>

			<div class="mocar-save">
				<button type="submit" name="do" value="save" class="mocar-btn mocar-btn--primary">Enregistrer</button>
				<a class="mocar-btn" href="<?php echo esc_url( add_query_arg( 'mocar_voir', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Voir sur le site</a>
			</div>
		</form>
	</div>
	<?php
}

/* ------------------------------------------------------------------ Enregistrement */

add_action( 'admin_post_mocar_save', 'mocar_handle_save' );

function mocar_handle_save(): void {
	if ( ! current_user_can( MOCAR_CAP ) ) {
		wp_die( 'Accès réservé aux administrateurs du site.', 'Accès refusé', array( 'response' => 403 ) );
	}
	check_admin_referer( 'mocar_save', 'mocar_nonce' );

	$context = ( isset( $_POST['context'] ) && 'mobile' === $_POST['context'] ) ? 'mobile' : 'admin';
	$back    = 'mobile' === $context ? mocar_mobile_url() : admin_url( 'admin.php?page=mocar' );
	$msgs    = array();
	$type    = 'success';

	// 1. Photos existantes (liens, descriptions, ordre, suppression).
	$slides = array();
	foreach ( (array) wp_unslash( $_POST['slides'] ?? array() ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( is_array( $row ) ) {
			$slides[] = array(
				'id'      => (int) ( $row['id'] ?? 0 ),
				'product' => (int) ( $row['product'] ?? 0 ),
				'kind'    => (string) ( $row['kind'] ?? '' ),
				'link'    => (string) ( $row['link'] ?? '' ),
				'alt'   => (string) ( $row['alt'] ?? '' ),
				'badge' => (string) ( $row['badge'] ?? '' ),
				'fit'   => (string) ( $row['fit'] ?? '' ),
			);
		}
	}
	$do = isset( $_POST['do'] ) ? sanitize_text_field( wp_unslash( $_POST['do'] ) ) : 'save';
	if ( preg_match( '/^(up|down|delete):(\d+)$/', $do, $m ) && isset( $slides[ (int) $m[2] ] ) ) {
		$i = (int) $m[2];
		if ( 'delete' === $m[1] ) {
			array_splice( $slides, $i, 1 );
			$msgs[] = 'Diapositive retirée du carrousel.';
		} else {
			$j = 'up' === $m[1] ? $i - 1 : $i + 1;
			if ( isset( $slides[ $j ] ) ) {
				list( $slides[ $i ], $slides[ $j ] ) = array( $slides[ $j ], $slides[ $i ] );
				$msgs[] = 'Ordre modifié.';
			}
		}
	}

	// 1 bis. Produits ajoutés (un produit choisi, ou toutes les promotions en cours).
	$in_list = array();
	foreach ( $slides as $sl ) {
		if ( ! empty( $sl['product'] ) ) {
			$in_list[ (int) $sl['product'] ] = true;
		}
	}
	if ( 'add_product' === $do ) {
		$pid  = absint( $_POST['add_product'] ?? 0 );
		$kind = sanitize_key( wp_unslash( $_POST['add_kind'] ?? 'arrivage' ) );
		$kind = isset( mocar_kinds()[ $kind ] ) ? $kind : 'arrivage';
		if ( ! $pid || ! function_exists( 'wc_get_product' ) || ! wc_get_product( $pid ) ) {
			$type   = 'error';
			$msgs[] = 'Choisissez un produit dans la liste.';
		} elseif ( isset( $in_list[ $pid ] ) ) {
			$type   = 'error';
			$msgs[] = 'Ce produit est déjà dans le carrousel.';
		} else {
			$slides[] = array( 'product' => $pid, 'kind' => $kind, 'badge' => '', 'alt' => '', 'fit' => '' );
			$msgs[]   = 'Produit ajouté.';
			if ( 'promo' === $kind && ! wc_get_product( $pid )->is_on_sale() ) {
				$msgs[] = 'Attention : ce produit n’est pas en promotion, il restera masqué tant qu’aucun prix promo n’est défini.';
			}
		}
	} elseif ( 'add_promos' === $do ) {
		$n = 0;
		foreach ( mocar_product_choices() as $c ) {
			if ( $c['promo'] && ! isset( $in_list[ $c['id'] ] ) ) {
				$slides[] = array( 'product' => $c['id'], 'kind' => 'promo', 'badge' => '', 'alt' => '', 'fit' => '' );
				++$n;
			}
		}
		$msgs[] = $n ? sprintf( '%d promotion(s) ajoutée(s).', $n ) : 'Aucune nouvelle promotion en cours à ajouter.';
	}

	// 2. Photos choisies dans la médiathèque (administration).
	foreach ( (array) ( $_POST['add_ids'] ?? array() ) as $id ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$id = absint( $id );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$slides[] = array( 'id' => $id, 'link' => '', 'alt' => '', 'badge' => '', 'fit' => '' );
		}
	}

	// 3. Nouvelles photos envoyées depuis l'ordinateur ou le téléphone.
	$added  = 0;
	$errors = array();
	if ( ! empty( $_FILES['mocar_new']['name'] ) && is_array( $_FILES['mocar_new']['name'] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$files = $_FILES['mocar_new']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);
		$n = min( 10, count( $files['name'] ) );
		for ( $k = 0; $k < $n; $k++ ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $files['error'][ $k ] ) {
				continue;
			}
			$_FILES['mocar_one'] = array(
				'name'     => $files['name'][ $k ],
				'type'     => $files['type'][ $k ],
				'tmp_name' => $files['tmp_name'][ $k ],
				'error'    => $files['error'][ $k ],
				'size'     => $files['size'][ $k ],
			);
			$id = media_handle_upload( 'mocar_one', 0, array(), array( 'test_form' => false, 'mimes' => $mimes ) );
			if ( is_wp_error( $id ) ) {
				$errors[] = sanitize_file_name( (string) $files['name'][ $k ] ) . ' : ' . $id->get_error_message();
			} elseif ( wp_attachment_is_image( $id ) ) {
				$slides[] = array( 'id' => (int) $id, 'link' => '', 'alt' => '', 'badge' => '', 'fit' => '' );
				++$added;
			}
		}
		unset( $_FILES['mocar_one'] );
	}
	if ( $added ) {
		$msgs[] = sprintf( _n( '%d photo ajoutée.', '%d photos ajoutées.', $added ), $added );
	}
	if ( $errors ) {
		$type   = 'error';
		$msgs[] = 'Non ajoutée(s) : ' . implode( ' ; ', $errors );
	}

	mocar_save_slides( $slides );

	// 4. Réglages.
	$in = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore
	update_option( 'mocar_settings', mocar_sanitize_settings( (array) $in ), false );

	if ( ! $msgs ) {
		$msgs[] = 'Modifications enregistrées.';
	}
	// Vider le cache de page de l'accueil (WP Fastest Cache / WP-Optimize / LiteSpeed) si présent.
	do_action( 'wpfc_clear_all_cache' );
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	if ( class_exists( 'WP_Optimize' ) && function_exists( 'WP_Optimize' ) && method_exists( WP_Optimize(), 'get_page_cache' ) ) {
		WP_Optimize()->get_page_cache()->purge();
	}

	set_transient( mocar_notice_key(), array( 'type' => $type, 'text' => implode( ' ', $msgs ) ), 120 );
	wp_safe_redirect( $back );
	exit;
}
