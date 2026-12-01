<?php
defined( 'ABSPATH' ) || exit;

/**
 * Pantalla "GraffShops → Estilos": ajustes globales de presentación de la
 * rejilla Bulk Variation Input (no toca los swatches de Variation
 * Swatches, a propósito), con vista previa en directo. Formulario clásico
 * con recarga de página al guardar (patrón PRG, igual que
 * SROLE_Admin/SCSD_Admin_Export) - la vista previa en sí no necesita AJAX,
 * se recalcula en el navegador (ver assets/appearance/js/admin.js).
 */
class SAPP_Admin {

	const PAGE_SLUG   = 'graffshops-styles';
	const ACTION_SAVE = 'sapp_save_settings';
	const CAPABILITY  = 'manage_woocommerce';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ), 30 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_' . self::ACTION_SAVE, array( $this, 'handle_save' ) );
	}

	/**
	 * Se guarda el hook exacto que devuelve add_submenu_page() (no se
	 * reconstruye el string a mano - el formato "{padre}_page_{slug}" de
	 * WordPress no es trivial de adivinar bien) para poder comparar contra
	 * él en enqueue_assets() sin arriesgarse a que no coincida nunca.
	 */
	private $page_hook = '';

	public function register_submenu() {
		$this->page_hook = add_submenu_page(
			GSSB_ADMIN_MENU_SLUG,
			__( 'Estilos', 'graffiti-shops-by-system-boys' ),
			__( 'Estilos', 'graffiti-shops-by-system-boys' ),
			self::CAPABILITY,
			self::get_page_slug(),
			array( $this, 'render_page' )
		);
	}

	/**
	 * Stock Manager (de pago) reutiliza GSSB_ADMIN_MENU_SLUG como su propio
	 * slug para quedarse con el primer hueco del menú "GraffShops" (ver
	 * GSSB_SMGR_Admin::register_submenu()) - si está presente, Estilos usa su
	 * propio slug de siempre. Si NO está (instalación solo-gratis, o build
	 * de pago sin Stock Manager), Estilos reclama ese mismo hueco en su
	 * lugar, para que WordPress no añada una entrada duplicada en blanco
	 * (ver cabecera de GSSB_Admin_Menu::register_menu()).
	 */
	private static function get_page_slug() {
		return class_exists( 'GSSB_SMGR_Admin' ) ? self::PAGE_SLUG : GSSB_ADMIN_MENU_SLUG;
	}

	/**
	 * Encola la hoja de estilo REAL de Bulk Variations (no una recreación
	 * aparte) para que la vista previa de esta pantalla sea pixel-perfect
	 * con lo que se ve en la tienda.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->page_hook ) {
			return;
		}

		wp_enqueue_style( 'sbbv-bulk-variations', SBBV_PLUGIN_URL . 'css/bulk-variations.css', array(), SBBV_VERSION );

		$css_path = SAPP_PLUGIN_DIR . 'css/admin.css';
		$js_path  = SAPP_PLUGIN_DIR . 'js/admin.js';

		wp_enqueue_style( 'sapp-admin', SAPP_PLUGIN_URL . 'css/admin.css', array( 'sbbv-bulk-variations' ), file_exists( $css_path ) ? filemtime( $css_path ) : SAPP_VERSION );
		wp_enqueue_script( 'sapp-admin', SAPP_PLUGIN_URL . 'js/admin.js', array( 'jquery' ), file_exists( $js_path ) ? filemtime( $js_path ) : SAPP_VERSION, true );

		// CSS de la vista previa en vivo (antes impreso directamente en
		// admin-page.php) colgado del handle de arriba. 20: número fijo de
		// colores de muestra que pinta esa plantilla (5 gamas × 4 tonos) -
		// tiene que coincidir con SAMPLE_COUNT en assets/appearance/js/admin.js.
		wp_add_inline_style( 'sapp-admin', SAPP_Plugin::generate_css( SAPP_Plugin::get_settings_or_defaults(), '#sapp-preview', 20 ) );
	}

	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes.', 'graffiti-shops-by-system-boys' ) );
		}

		$settings = SAPP_Plugin::get_settings_or_defaults();
		$fonts    = SAPP_Plugin::FONTS;

		$message_key = 'sapp_admin_message_' . get_current_user_id();
		$message     = get_transient( $message_key );
		delete_transient( $message_key );

		include SAPP_PLUGIN_DIR . 'templates/admin-page.php';
	}

	public function handle_save() {
		check_admin_referer( self::ACTION_SAVE );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'No tienes permisos suficientes.', 'graffiti-shops-by-system-boys' ) );
		}

		$font      = isset( $_POST['font'] ) ? sanitize_text_field( wp_unslash( $_POST['font'] ) ) : SAPP_Plugin::DEFAULTS['font'];
		$scale     = isset( $_POST['scale'] ) ? absint( $_POST['scale'] ) : SAPP_Plugin::DEFAULTS['scale'];
		$radius    = isset( $_POST['radius'] ) ? absint( $_POST['radius'] ) : SAPP_Plugin::DEFAULTS['radius'];
		$gap       = isset( $_POST['gap'] ) ? absint( $_POST['gap'] ) : SAPP_Plugin::DEFAULTS['gap'];
		$shadow    = isset( $_POST['shadow'] ) ? absint( $_POST['shadow'] ) : SAPP_Plugin::DEFAULTS['shadow'];
		$columns     = isset( $_POST['columns'] ) ? absint( $_POST['columns'] ) : SAPP_Plugin::DEFAULTS['columns'];
		$direction   = isset( $_POST['direction'] ) ? sanitize_key( wp_unslash( $_POST['direction'] ) ) : SAPP_Plugin::DEFAULTS['direction'];
		$button_style = isset( $_POST['button_style'] ) ? sanitize_key( wp_unslash( $_POST['button_style'] ) ) : SAPP_Plugin::DEFAULTS['button_style'];

		if ( ! array_key_exists( $font, SAPP_Plugin::FONTS ) ) {
			$font = SAPP_Plugin::DEFAULTS['font'];
		}

		if ( ! in_array( $direction, array( 'horizontal', 'vertical' ), true ) ) {
			$direction = SAPP_Plugin::DEFAULTS['direction'];
		}

		if ( ! array_key_exists( $button_style, SAPP_Plugin::BUTTON_STYLES ) ) {
			$button_style = SAPP_Plugin::DEFAULTS['button_style'];
		}

		$settings = array(
			'font'         => $font,
			'scale'        => max( 80, min( 150, $scale ) ),
			'radius'       => max( 0, min( 20, $radius ) ),
			'gap'          => max( 0, min( 30, $gap ) ),
			'shadow'       => max( 0, min( 10, $shadow ) ),
			'columns'      => max( 1, min( 4, $columns ) ),
			'direction'    => $direction,
			'button_style' => $button_style,
		);

		update_option( SAPP_Plugin::OPTION, $settings );

		set_transient(
			'sapp_admin_message_' . get_current_user_id(),
			array( 'type' => 'success', 'text' => __( 'Estilos guardados.', 'graffiti-shops-by-system-boys' ) ),
			MINUTE_IN_SECONDS
		);

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::get_page_slug() ) );
		exit;
	}
}
