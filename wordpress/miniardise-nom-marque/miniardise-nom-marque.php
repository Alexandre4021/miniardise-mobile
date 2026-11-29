<?php
/**
 * Plugin Name: MiniarDise — Nom de la marque
 * Description: Écrit partout le nom exact « Epicerie Fine MiniarDise » (E sans accent, F et D majuscules). Outils → Nom de la marque : recherche dans la base (pages, produits, méta, Yoast, réglages, catégories), aperçu, correction en un clic avec sauvegarde et annulation. Corrige aussi à l'affichage les textes écrits en dur dans le thème et les extensions.
 * Version: 1.0.2
 * Author: Epicerie Fine MiniarDise
 * Requires at least: 6.4
 * Requires PHP: 7.4
 *
 * @package miniardise-nom-marque
 */

defined( 'ABSPATH' ) || exit;

const MNM_NOM    = 'Epicerie Fine MiniarDise';
const MNM_BACKUP = 'mnm_sauvegarde';

/**
 * Variantes fautives du nom : « Épicerie fine MiniarDise », « Epicerie fine Miniardise », « épicerie Fine Mignardise »…
 * Accent écrit tel quel, en entité HTML ou échappé en JSON ; espaces ordinaires ou insécables.
 */
function mnm_regex(): string {
	$e  = '(?:E|É|é|e|&Eacute;|&eacute;|&\#201;|&\#233;|\\\\u00c9|\\\\u00e9|\\\\u00C9|\\\\u00E9)';
	$sp = '(?:\s|&nbsp;|\x{00A0}|\\\\u00a0)+';
	// « [épicerie fine mignardise] » (titres Yoast) : les crochets autour du nom sont retirés aussi.
	return '/(\[\s*)?(?<![\w\/.@-])' . $e . 'picerie' . $sp . 'fine' . $sp . 'mi(?:niar|gnar)\s?dise(?![\w@])(?(1)\s*\])/iu';
}

/** Remplace les variantes fautives (une variante écrite tout en capitales reste en capitales). */
function mnm_fix( string $s ): string {
	if ( false === stripos( $s, 'picerie' ) ) {
		return $s;
	}
	$out = preg_replace_callback(
		mnm_regex(),
		static function ( $m ) use ( $s ) {
			$txt   = $m[0][0];
			$plain = preg_replace( '/[^A-Za-zÉé]/u', '', str_replace( array( '[', ']' ), '', $txt ) );
			$name  = ( $plain === mb_strtoupper( $plain ) ) ? 'EPICERIE FINE MINIARDISE' : MNM_NOM;
			// Crochets retirés juste après un signe (« rapide.[…] ») : une espace pour ne pas coller les mots.
			if ( '[' === $txt[0] && $m[0][1] > 0 && ! ctype_space( $s[ $m[0][1] - 1 ] ) && '>' !== $s[ $m[0][1] - 1 ] ) {
				$name = ' ' . $name;
			}
			return $name;
		},
		$s,
		-1,
		$count,
		PREG_OFFSET_CAPTURE
	);
	return is_string( $out ) ? $out : $s;
}

/** Une variante fautive est-elle présente ? (le nom exact ne compte pas) */
function mnm_has_error( string $s ): bool {
	return $s !== mnm_fix( $s );
}

/** Correction d'une valeur stockée : texte, JSON ou donnée sérialisée (re-sérialisée proprement). */
function mnm_fix_value( string $v ): string {
	if ( is_serialized( $v ) ) {
		$data = @unserialize( $v, array( 'allowed_classes' => false ) ); // phpcs:ignore
		if ( false === $data && 'b:0;' !== $v ) {
			return $v; // illisible : on n'y touche pas
		}
		$walk = static function ( $x ) use ( &$walk ) {
			if ( is_string( $x ) ) {
				return mnm_fix( $x );
			}
			if ( is_array( $x ) ) {
				foreach ( $x as $k => $y ) {
					$x[ $k ] = $walk( $y );
				}
			}
			return $x;
		};
		return serialize( $walk( $data ) ); // phpcs:ignore
	}
	return mnm_fix( $v );
}

/* ------------------------------------------------------------------ Affichage (textes écrits en dur) */

add_action(
	'template_redirect',
	static function () {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() ) {
			return;
		}
		// Pages où s'affichent les adresses saisies par les clients : laissées telles quelles.
		if ( ( function_exists( 'is_account_page' ) && is_account_page() ) || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) ) {
			return;
		}
		ob_start( 'mnm_fix' );
	},
	0
);
add_filter( 'woocommerce_email_from_name', 'mnm_fix' );

/* ------------------------------------------------------------------ Recherche dans la base */

/** Colonnes examinées : [ table, clé, colonne, condition SQL ]. */
function mnm_targets(): array {
	global $wpdb;
	$t = array(
		array( $wpdb->posts, 'ID', 'post_title', "post_type NOT IN ('revision','customize_changeset') AND post_type NOT LIKE 'shop\\_order%' AND post_type <> 'shop_subscription' AND post_status <> 'auto-draft'" ),
		array( $wpdb->posts, 'ID', 'post_content', "post_type NOT IN ('revision','customize_changeset') AND post_type NOT LIKE 'shop\\_order%' AND post_type <> 'shop_subscription' AND post_status <> 'auto-draft'" ),
		array( $wpdb->posts, 'ID', 'post_excerpt', "post_type NOT IN ('revision','customize_changeset') AND post_type NOT LIKE 'shop\\_order%' AND post_type <> 'shop_subscription' AND post_status <> 'auto-draft'" ),
		// Commandes et abonnements exclus : ce sont des archives (adresses saisies par les clients), on n'y touche jamais.
		array( $wpdb->postmeta, 'meta_id', 'meta_value', "meta_key NOT IN ('_edit_lock','_edit_last') AND post_id NOT IN (SELECT ID FROM $wpdb->posts WHERE post_type LIKE 'shop\\_order%' OR post_type = 'shop_subscription')" ),
		array( $wpdb->options, 'option_id', 'option_value', "option_name NOT LIKE '\\_transient%' AND option_name NOT LIKE '\\_site\\_transient%' AND option_name <> '" . MNM_BACKUP . "' AND option_name NOT LIKE '%sauvegarde%' AND option_name NOT LIKE '%journal%'" ), // sauvegardes d'annulation et journaux : historiques, non modifiés
		array( $wpdb->terms, 'term_id', 'name', '1=1' ),
		array( $wpdb->term_taxonomy, 'term_taxonomy_id', 'description', '1=1' ),
		array( $wpdb->termmeta, 'meta_id', 'meta_value', '1=1' ),
	);
	$yoast = $wpdb->prefix . 'yoast_indexable';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $yoast ) ) === $yoast ) {
		foreach ( array( 'title', 'description', 'breadcrumb_title', 'open_graph_title', 'open_graph_description', 'twitter_title', 'twitter_description' ) as $c ) {
			$t[] = array( $yoast, 'id', $c, '1=1' );
		}
	}
	return $t;
}

/** Lignes contenant une variante fautive : [ table, clé, id, colonne, ancien, nouveau, libellé ]. */
function mnm_scan(): array {
	global $wpdb;
	$found = array();
	foreach ( mnm_targets() as list( $table, $key, $col, $where ) ) {
		// Préfiltre SQL large (toute forme de « picerie » suivie de « fine »), puis filtre exact en PHP.
		$rows = $wpdb->get_results( "SELECT `$key` AS k, `$col` AS v FROM `$table` WHERE $where AND `$col` LIKE '%picerie%' AND `$col` LIKE '%fine%'" ); // phpcs:ignore
		foreach ( (array) $rows as $r ) {
			$old = (string) $r->v;
			$new = mnm_fix_value( $old );
			if ( $new !== $old ) {
				$found[] = array( $table, $key, (int) $r->k, $col, $old, $new, mnm_label( $table, (int) $r->k ) );
			}
		}
	}
	return $found;
}

/** Libellé lisible d'une ligne (titre de la page / du produit, nom de l'option…). */
function mnm_label( string $table, int $id ): string {
	global $wpdb;
	if ( $table === $wpdb->posts ) {
		return get_post_type( $id ) . ' « ' . get_the_title( $id ) . ' »';
	}
	if ( $table === $wpdb->postmeta ) {
		$m = $wpdb->get_row( $wpdb->prepare( "SELECT post_id, meta_key FROM $wpdb->postmeta WHERE meta_id = %d", $id ) );
		return $m ? $m->meta_key . ' de ' . get_post_type( (int) $m->post_id ) . ' « ' . get_the_title( (int) $m->post_id ) . ' »' : '';
	}
	if ( $table === $wpdb->options ) {
		return 'réglage ' . (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_id = %d", $id ) );
	}
	if ( $table === $wpdb->prefix . 'yoast_indexable' ) {
		return 'Yoast (cache SEO) n° ' . $id;
	}
	return 'catégorie / étiquette n° ' . $id;
}

/** Extrait autour de la première variante fautive. */
function mnm_excerpt( string $s ): string {
	if ( preg_match( mnm_regex(), $s, $m, PREG_OFFSET_CAPTURE ) ) {
		$start = max( 0, $m[0][1] - 50 );
		return ( $start ? '…' : '' ) . wp_strip_all_tags( substr( $s, $start, 140 ) ) . '…';
	}
	return '';
}

/* ------------------------------------------------------------------ Page Outils → Nom de la marque */

add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Nom de la marque', 'Nom de la marque', 'manage_options', 'mnm', 'mnm_page' );
	}
);

function mnm_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['mnm_do'] ) && check_admin_referer( 'mnm' ) ) {
		$do = sanitize_key( wp_unslash( $_POST['mnm_do'] ) );
		$msg = 'appliquer' === $do ? mnm_apply() : ( 'annuler' === $do ? mnm_undo() : '' );
	}
	$found  = mnm_scan();
	$backup = get_option( MNM_BACKUP, array() );
	echo '<div class="wrap"><h1>Nom de la marque : « ' . esc_html( MNM_NOM ) . ' »</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<p>Variantes recherchées : accent sur le E, « fine » ou « Miniardise » mal capitalisés, « Mignardise », espaces insécables, accents encodés (HTML/JSON). Les adresses (epiceriefineminiardise.fr) ne sont jamais modifiées.</p>';
	echo '<h2>' . count( $found ) . ' correction(s) à faire dans la base</h2>';
	if ( $found ) {
		echo '<table class="widefat striped"><thead><tr><th>Où</th><th>Champ</th><th>Extrait actuel</th></tr></thead><tbody>';
		foreach ( $found as $f ) {
			echo '<tr><td>' . esc_html( $f[6] ) . '</td><td>' . esc_html( $f[3] ) . '</td><td>' . esc_html( mnm_excerpt( $f[4] ) ) . '</td></tr>';
		}
		echo '</tbody></table><form method="post" style="margin-top:16px">';
		wp_nonce_field( 'mnm' );
		echo '<button class="button button-primary" name="mnm_do" value="appliquer">Corriger ces ' . count( $found ) . ' élément(s)</button> <span class="description">Les valeurs actuelles sont sauvegardées : la correction peut être annulée ici.</span></form>';
	}
	if ( $backup ) {
		echo '<form method="post" style="margin-top:24px">';
		wp_nonce_field( 'mnm' );
		echo '<p>Dernière correction : ' . esc_html( (string) ( $backup['date'] ?? '' ) ) . ', ' . count( (array) ( $backup['rows'] ?? array() ) ) . ' élément(s). <button class="button" name="mnm_do" value="annuler" onclick="return confirm(\'Remettre les anciennes valeurs ?\')">Annuler cette correction</button></p></form>';
	}
	echo '<p class="description">Les textes écrits dans le thème ou les extensions sont corrigés automatiquement à l\'affichage tant que cette extension est active.</p></div>';
}

function mnm_apply(): string {
	global $wpdb;
	$found = mnm_scan();
	$rows  = array();
	foreach ( $found as $f ) {
		list( $table, $key, $id, $col, $old, $new ) = $f;
		$ok = $wpdb->update( $table, array( $col => $new ), array( $key => $id ) );
		if ( false !== $ok ) {
			$rows[] = array( $table, $key, $id, $col, $old );
		}
	}
	update_option( MNM_BACKUP, array( 'date' => wp_date( 'd/m/Y H:i' ), 'rows' => $rows ), false );
	mnm_flush();
	return count( $rows ) . ' élément(s) corrigé(s). Caches vidés.';
}

function mnm_undo(): string {
	global $wpdb;
	$b = get_option( MNM_BACKUP, array() );
	$n = 0;
	foreach ( (array) ( $b['rows'] ?? array() ) as $r ) {
		list( $table, $key, $id, $col, $old ) = $r;
		if ( false !== $wpdb->update( $table, array( $col => $old ), array( $key => $id ) ) ) {
			++$n;
		}
	}
	delete_option( MNM_BACKUP );
	mnm_flush();
	return $n . ' élément(s) remis à leur ancienne valeur.';
}

function mnm_flush(): void {
	wp_cache_flush();
	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients();
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	do_action( 'litespeed_purge_all' );
}
