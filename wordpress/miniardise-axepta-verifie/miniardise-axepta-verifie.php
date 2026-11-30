<?php
/**
 * Plugin Name: MiniarDise — Paiements Axepta vérifiés
 * Description: Masque l'alerte « Axepta BNP Paribas - Transactions manquantes » pour les commandes dont le paiement a été vérifié sur le portail Axepta (historique des transactions perdu lors d'une restauration). L'alerte reste affichée dès qu'une autre commande est concernée. Bloque la note « Alerte : Aucune transaction trouvée… » que l'extension Axepta ajoute toutes les heures à ces commandes. Ajoute une note « paiement vérifié » dans chaque commande de la liste.
 * Version: 1.1.0
 * Author: Epicerie Fine MiniarDise
 * Requires at least: 6.4
 * Requires PHP: 7.4
 *
 * @package miniardise-axepta-verifie
 */

defined( 'ABSPATH' ) || exit;

/**
 * Commandes vérifiées sur le portail Axepta le 30/11/2026 (montants encaissés, confirmés par le gérant).
 * Pour en ajouter : filtre « mav_commandes_verifiees ».
 */
function mav_verifiees(): array {
	return array_map( 'intval', (array) apply_filters( 'mav_commandes_verifiees', array( 6121, 6069, 6067, 6065, 6032 ) ) );
}

/**
 * Décide si un bloc HTML d'avis doit être retiré : uniquement l'alerte « Transactions manquantes »
 * dont TOUTES les commandes citées sont vérifiées. Tout autre avis est rendu tel quel.
 */
function mav_filtrer( string $html ): string {
	if ( false === strpos( $html, 'Transactions manquantes' ) ) {
		return $html;
	}
	// Chaque avis est traité séparément (un callback peut en afficher plusieurs).
	return (string) preg_replace_callback(
		'#<div\b[^>]*class="[^"]*\bnotice\b[^"]*"[^>]*>.*?</div>#s',
		static function ( $m ) {
			$bloc = $m[0];
			if ( false === strpos( $bloc, 'Transactions manquantes' ) ) {
				return $bloc;
			}
			preg_match_all( '#post\.php\?post=(\d+)|[?&]id=(\d+)|Commande\s*\#(\d+)#', $bloc, $ids );
			$cites = array_unique( array_filter( array_map( 'intval', array_merge( $ids[1], $ids[2], $ids[3] ) ) ) );
			if ( ! $cites ) {
				return $bloc; // format inconnu : on ne masque rien
			}
			return array_diff( $cites, mav_verifiees() ) ? $bloc : '';
		},
		$html
	);
}

/**
 * Enveloppe les fonctions d'avis de l'extension Axepta : leur sortie passe par mav_filtrer().
 * Appelé juste avant l'affichage des avis, quand toutes les extensions ont branché leurs fonctions.
 */
function mav_envelopper( string $hook ): void {
	global $wp_filter;
	if ( empty( $wp_filter[ $hook ] ) || ! ( $wp_filter[ $hook ] instanceof WP_Hook ) ) {
		return;
	}
	foreach ( $wp_filter[ $hook ]->callbacks as $prio => $cbs ) {
		foreach ( $cbs as $id => $cb ) {
			if ( ! mav_est_axepta( $cb['function'] ) ) {
				continue;
			}
			$orig = $cb['function'];
			$wp_filter[ $hook ]->callbacks[ $prio ][ $id ]['function'] = static function () use ( $orig ) {
				ob_start();
				call_user_func_array( $orig, func_get_args() );
				echo mav_filtrer( (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML déjà produit par l'extension Axepta
			};
		}
	}
}

/** La fonction appartient-elle à l'extension Axepta (nom de classe, de fonction ou fichier source) ? */
function mav_est_axepta( $fn ): bool {
	try {
		if ( is_array( $fn ) ) {
			$cls = is_object( $fn[0] ) ? get_class( $fn[0] ) : (string) $fn[0];
			if ( false !== stripos( $cls, 'axepta' ) || false !== stripos( $cls, 'bnpp' ) ) {
				return true;
			}
			$file = ( new ReflectionMethod( $fn[0], $fn[1] ) )->getFileName();
		} elseif ( is_string( $fn ) ) {
			if ( false !== stripos( $fn, 'axepta' ) ) {
				return true;
			}
			$file = function_exists( $fn ) ? ( new ReflectionFunction( $fn ) )->getFileName() : '';
		} elseif ( $fn instanceof Closure ) {
			$file = ( new ReflectionFunction( $fn ) )->getFileName();
		} else {
			return false;
		}
		return (bool) $file && false !== strpos( wp_normalize_path( (string) $file ), '/plugins/axepta-bnp-paribas/' );
	} catch ( Throwable $e ) {
		return false;
	}
}

add_action(
	'in_admin_header',
	static function () {
		mav_envelopper( 'admin_notices' );
		mav_envelopper( 'all_admin_notices' );
	},
	PHP_INT_MAX
);

/* Note « paiement vérifié » dans chaque commande de la liste (une seule fois par commande). */
add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$faites = (array) get_option( 'mav_notes', array() );
		$maj    = false;
		foreach ( mav_verifiees() as $id ) {
			if ( in_array( $id, $faites, true ) ) {
				continue;
			}
			$order = wc_get_order( $id );
			if ( $order ) {
				$order->add_order_note( 'Paiement vérifié sur le portail Axepta BNP Paribas (montant encaissé). La transaction n’apparaît plus dans l’extension car son historique a été perdu lors d’une restauration du site. Alerte « transaction manquante » masquée pour cette commande.' );
			}
			$faites[] = $id;
			$maj      = true;
		}
		if ( $maj ) {
			update_option( 'mav_notes', $faites, false );
		}
	}
);

/** Texte de la note répétée chaque heure par l'extension Axepta. */
const MAV_NOTE_ALERTE = 'Aucune transaction trouvée pour cette commande payée via Axepta';

/**
 * Cette note est-elle l'alerte Axepta répétée sur une commande vérifiée ?
 * Seule cette note, sur ces commandes-là, est concernée : toute autre note est conservée.
 */
function mav_note_a_bloquer( $comment ): bool {
	return is_object( $comment )
		&& 'order_note' === $comment->comment_type
		&& in_array( (int) $comment->comment_post_ID, mav_verifiees(), true )
		&& false !== strpos( wp_strip_all_tags( (string) $comment->comment_content ), MAV_NOTE_ALERTE );
}

/*
 * La note est retirée dès son enregistrement (WooCommerce n'offre pas de moyen d'annuler l'ajout d'une note).
 * Les notes déjà présentes ne sont pas touchées.
 */
add_action(
	'wp_insert_comment',
	static function ( $id, $comment ) {
		if ( mav_note_a_bloquer( $comment ) ) {
			wp_delete_comment( (int) $id, true );
		}
	},
	10,
	2
);

