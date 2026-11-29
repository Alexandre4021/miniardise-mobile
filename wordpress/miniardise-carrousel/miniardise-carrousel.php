<?php
/**
 * Plugin Name:       MiniarDise Carrousel
 * Description:       Carrousel « promotions et derniers arrivages » : fenêtre à l'entrée du site (une fois par visite, toutes pages sauf panier, commande et compte) ou bandeau de l'accueil. Produits choisis dans la boutique avec badges automatiques (Promo −X %, Nouvel arrivage), photos libres, ordre, vitesse et transition. Gestion dans l'administration et depuis un lien mobile réservé aux administrateurs.
 * Version:           1.4.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Epicerie Fine MiniarDise
 * Text Domain:       miniardise-carrousel
 *
 * @package miniardise-carrousel
 */

defined( 'ABSPATH' ) || exit;

define( 'MOCAR_VERSION', '1.4.2' );
define( 'MOCAR_FILE', __FILE__ );
define( 'MOCAR_DIR', plugin_dir_path( __FILE__ ) );
define( 'MOCAR_URL', plugin_dir_url( __FILE__ ) );
define( 'MOCAR_CAP', 'manage_options' );          // administrateurs uniquement
define( 'MOCAR_SLUG_MOBILE', 'gestion-carrousel' ); // https://site/gestion-carrousel/

require MOCAR_DIR . 'includes/data.php';
require MOCAR_DIR . 'includes/front.php';
require MOCAR_DIR . 'includes/console.php';

register_activation_hook(
	__FILE__,
	static function () {
		mocar_register_rewrite();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=mocar' ) ) . '">Gérer le carrousel</a>' );
		return $links;
	}
);
