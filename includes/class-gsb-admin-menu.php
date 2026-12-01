<?php
defined( 'ABSPATH' ) || exit;

/**
 * Registers the shared top-level "GraffShops" admin menu. Modules with their
 * own screen add themselves as a submenu of GSSB_ADMIN_MENU_SLUG instead of
 * creating their own top-level entry.
 *
 * WordPress solo añade la entrada duplicada "GraffShops" (repitiendo el
 * título del nivel superior, vacía porque el callback de abajo es
 * __return_null) cuando hay al menos un submenú registrado bajo este slug
 * pero NINGUNO reutiliza el slug del propio padre como su slug de submenú -
 * por eso siempre debe haber exactamente un módulo haciendo ese truco: hoy
 * es Stock Manager (de pago) si está presente, o si no Appearance (gratis,
 * siempre presente) toma el relevo (ver GSSB_SMGR_Admin::register_submenu() /
 * SAPP_Admin::get_page_slug()). Cualquier módulo nuevo con pantalla propia
 * debe decidir aquí mismo si le toca a él asumir ese papel cuando ninguno de
 * los anteriores esté disponible.
 *
 * Segunda vuelta de tuerca de WordPress, aparte: el submenú que reutiliza el
 * slug del padre SIEMPRE se pinta en el sidebar con el $menu_title del
 * PADRE ("GraffShops"), ignorando por completo el $menu_title que se le
 * pase a add_submenu_page() para esa entrada - bug/comportamiento conocido
 * del core, no un fallo nuestro. Con un solo submenú nadie lo nota (un
 * único enlace "GraffShops" no llama la atención), pero en cuanto hay un
 * segundo submenú de verdad (p.ej. "Exportar catálogo" en la tienda de
 * referencia) se ve como un duplicado. fix_reused_slug_label(), enganchado
 * muy tarde para ir después de cualquier módulo, sobrescribe a mano esa
 * etiqueta en el array global $submenu con el texto real de quien haya
 * reclamado el hueco.
 */
class GSSB_Admin_Menu {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 5 );
		add_action( 'admin_menu', array( $this, 'fix_reused_slug_label' ), 999 );
	}

	public function register_menu() {
		add_menu_page(
			__( 'GraffShops', 'graffiti-shops-by-system-boys' ),
			__( 'GraffShops', 'graffiti-shops-by-system-boys' ),
			'manage_woocommerce',
			GSSB_ADMIN_MENU_SLUG,
			'__return_null',
			'dashicons-store',
			56
		);
	}

	/**
	 * Además de pintar mal la etiqueta, WordPress añade su PROPIA entrada
	 * automática (slug = el del padre) en cuanto add_menu_page() tiene algún
	 * submenú real registrado - aparte de la que registra explícitamente
	 * quien reutiliza ese slug (Estilos o Stock Manager) - así que sin
	 * deduplicar aparecen dos filas idénticas. Nos quedamos con una sola.
	 */
	public function fix_reused_slug_label() {
		global $submenu;

		if ( empty( $submenu[ GSSB_ADMIN_MENU_SLUG ] ) ) {
			return;
		}

		$label = class_exists( 'GSSB_SMGR_Admin' )
			? __( 'Stock Manager', 'graffiti-shops-by-system-boys' )
			: __( 'Estilos', 'graffiti-shops-by-system-boys' );

		$kept = false;

		foreach ( $submenu[ GSSB_ADMIN_MENU_SLUG ] as $key => $item ) {
			if ( GSSB_ADMIN_MENU_SLUG !== $item[2] ) {
				continue;
			}

			if ( $kept ) {
				unset( $submenu[ GSSB_ADMIN_MENU_SLUG ][ $key ] );
				continue;
			}

			$submenu[ GSSB_ADMIN_MENU_SLUG ][ $key ][0] = $label;
			$kept                                      = true;
		}

		$submenu[ GSSB_ADMIN_MENU_SLUG ] = array_values( $submenu[ GSSB_ADMIN_MENU_SLUG ] );
	}
}
