<?php
defined( 'ABSPATH' ) || exit;

/**
 * Un único metabox lateral que agrupa Bulk Variation Input, Box, Pack
 * Ahorro, Pack Fijo y Acceso B2B - antes eran metaboxes independientes en
 * la barra lateral, y al ser widgets de WordPress arrastrables por
 * separado, el cliente podía moverlos sin querer y liarse. Aquí siguen
 * "separados" visualmente (un título + separador por sección), pero como
 * un único bloque que no se puede desordenar.
 *
 * Cambio puramente de PRESENTACIÓN: cada módulo conserva su propia lógica
 * de guardado tal cual (woocommerce_process_product_meta para Bulk
 * Variation Input/Box/Pack Ahorro/Pack Fijo, save_post para B2B), sus
 * propios AJAX y su propio encolado de assets - lo único que cambia es que
 * ya no registran su propio add_meta_box(), y sus render_meta_box() pasan
 * a ser estáticos para poder llamarlos aquí sin depender de una instancia
 * guardada en ningún sitio (ver SBBV_Admin/SBOX_Admin/SPACK_Admin/
 * GSSB_SFPK_Admin/GSSB_B2B_Metabox).
 */
class GSSB_Product_Options_Metabox {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Las 2 reglas CSS del metabox son estáticas (sin variables PHP) - un
	 * handle "vacío" (sin archivo real, solo para colgar CSS inline) es
	 * más simple que crear un .css de un par de líneas para esto. Se
	 * encola en cualquier pantalla de admin (coste insignificante) en vez
	 * de restringir por post_type, para no tener que mantener la lista de
	 * pantallas sincronizada con add_meta_box() de más abajo.
	 */
	public function enqueue_assets() {
		wp_register_style( 'gssb-admin-metabox', false, array(), GSSB_VERSION );
		wp_enqueue_style( 'gssb-admin-metabox' );
		wp_add_inline_style(
			'gssb-admin-metabox',
			'.gsb-metabox-section-title{ margin:0 0 8px; font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.03em; color:#646970; } .gsb-metabox-divider{ margin:16px 0; border:none; border-top:1px solid #dcdcde; }'
		);
	}

	public function add_meta_box() {
		// B2B (el único módulo que usa 'page') es de pago - en una
		// instalación solo-gratis ni siquiera tiene sentido registrar el
		// metabox en las páginas, no habría nada que mostrar ahí.
		$post_types = class_exists( 'GSSB_B2B_Metabox' ) ? array( 'product', 'page' ) : array( 'product' );

		add_meta_box(
			'gsb-product-options',
			__( 'GraffShops', 'graffiti-shops-by-system-boys' ),
			array( $this, 'render_meta_box' ),
			$post_types,
			'side',
			'default'
		);
	}

	public function render_meta_box( $post ) {
		// Una página solo puede tener B2B (los otros tres son cosas de
		// producto de WooCommerce) - se pinta sola, sin títulos ni
		// separadores de por medio, tal como se veía en su metabox propio.
		// class_exists() de más: add_meta_box() ya no registra esto para
		// páginas si B2B (de pago) no está cargado, pero por si algo más
		// llegara a invocar este callback con una página, mejor no reventar.
		if ( 'page' === $post->post_type ) {
			if ( class_exists( 'GSSB_B2B_Metabox' ) ) {
				GSSB_B2B_Metabox::render_meta_box( $post );
			}
			return;
		}

		$product = wc_get_product( $post->ID );

		$sections = array();

		/*
		 * Bulk Variation Input no es un "modo" de producto como los de abajo
		 * (no excluye ni compite con ninguno) - es la rejilla base para
		 * cualquier producto variable con exactamente 2 atributos de
		 * variación (mismo criterio y mismo mensaje de "no soportado" que ya
		 * tenía su metabox propio - ver SBBV_Admin::render_meta_box()). Va
		 * primero por ser la configuración más general de las cinco.
		 */
		if ( $product && $product->is_type( 'variable' ) ) {
			$sections[] = array( __( 'Bulk Variation Input', 'graffiti-shops-by-system-boys' ), array( 'SBBV_Admin', 'render_meta_box' ) );
		}

		/*
		 * Mismas condiciones exactas que tenían los metaboxes independientes
		 * de cada módulo (ver SBOX_Admin::add_meta_box() /
		 * SPACK_Admin::add_meta_box() / GSSB_SFPK_Admin::add_meta_box() en su
		 * historial) - OJO, no son simétricas a propósito: Box/Pack Ahorro
		 * se OCULTAN si el producto todavía no resuelve a un objeto válido
		 * (p. ej. en el instante de crear uno nuevo), mientras que Pack Fijo
		 * se MUESTRA por defecto en ese mismo caso (todo producto nuevo
		 * arranca como "simple" en WooCommerce). No simplificar esta lógica
		 * sin volver a comprobar ese matiz.
		 */
		// class_exists() en las cuatro: Box/Pack Ahorro/Pack Fijo/B2B son
		// módulos de pago - en una instalación solo-gratis ninguna de estas
		// clases existe, y $sections[] con un callback a una clase
		// inexistente reventaría al llegar al call_user_func() de más abajo.
		if ( $product && ! $product->is_type( array( 'grouped', 'external' ) ) ) {
			if ( class_exists( 'SBOX_Admin' ) ) {
				$sections[] = array( __( 'Producto por cajas', 'graffiti-shops-by-system-boys' ), array( 'SBOX_Admin', 'render_meta_box' ) );
			}
			if ( class_exists( 'SPACK_Admin' ) ) {
				$sections[] = array( __( 'Pack Ahorro', 'graffiti-shops-by-system-boys' ), array( 'SPACK_Admin', 'render_meta_box' ) );
			}
		}

		if ( ( ! $product || $product->is_type( 'simple' ) ) && class_exists( 'GSSB_SFPK_Admin' ) ) {
			$sections[] = array( __( 'Pack Fijo', 'graffiti-shops-by-system-boys' ), array( 'GSSB_SFPK_Admin', 'render_meta_box' ) );
		}

		if ( class_exists( 'GSSB_B2B_Metabox' ) ) {
			$sections[] = array( __( 'Acceso B2B', 'graffiti-shops-by-system-boys' ), array( 'GSSB_B2B_Metabox', 'render_meta_box' ) );
		}

		$last_index = count( $sections ) - 1;

		foreach ( $sections as $index => $section ) {
			list( $title, $callback ) = $section;
			?>
			<div class="gsb-metabox-section">
				<h4 class="gsb-metabox-section-title"><?php echo esc_html( $title ); ?></h4>
				<?php call_user_func( $callback, $post ); ?>
			</div>
			<?php if ( $index !== $last_index ) : ?>
				<hr class="gsb-metabox-divider" />
			<?php endif; ?>
			<?php
		}
	}
}
