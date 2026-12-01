<?php
defined( 'ABSPATH' ) || exit;

class SBBV_Admin {

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_meta_box' ) );
	}

	public function enqueue_assets() {
		$screen = get_current_screen();

		if ( $screen && 'product' === $screen->post_type ) {
			wp_enqueue_style( 'sbbv-admin', SBBV_PLUGIN_URL . 'css/bulk-variations-admin.css', array(), SBBV_VERSION );
			wp_enqueue_script( 'sbbv-admin', SBBV_PLUGIN_URL . 'js/admin.js', array( 'jquery' ), SBBV_VERSION, true );
		}
	}

	/**
	 * Estático (sin depender de $this): lo llama GSSB_Product_Options_Metabox
	 * desde el metabox unificado "GraffShops" en vez de registrar su propio
	 * add_meta_box() por separado - ver includes/class-gsb-product-options-metabox.php
	 * para la condición de cuándo se muestra esta sección (producto
	 * variable; el aviso de "solo 2 atributos" de aquí abajo sigue
	 * decidiendo si se ve la configuración o solo ese aviso).
	 */
	public static function render_meta_box( $post ) {
		$product = wc_get_product( $post->ID );

		$current_type = get_post_meta( $post->ID, '_bv_type', true );
		$current_x    = get_post_meta( $post->ID, '_bv_x', true );
		$current_y    = get_post_meta( $post->ID, '_bv_y', true );
		$enabled      = 'matrix' === $current_type;

		// Un producto Box o Pack Ahorro ya sincronizado en modo espejo
		// muestra su propia rejilla de Bulk Variation Input para repartir
		// unidades/cajas entre colores (ver cabecera de SBOX_Plugin/
		// SPACK_Plugin) - cambiar aquí filas/columnas descuadraría esa
		// rejilla con las variaciones espejo ya creadas, así que se deja
		// ver pero no tocar, igual que el resto de controles que ya se
		// bloquean tras sincronizar.
		//
		// class_exists() antes de cada llamada: bulk-variations es del
		// módulo gratis, Box/Pack Ahorro son de pago - en una instalación
		// solo-gratis esas clases no existen, y abrir CUALQUIER producto
		// variable en el admin reventaría con un fatal error sin esta
		// comprobación.
		$mirror_locked = ( class_exists( 'SBOX_Plugin' ) && SBOX_Plugin::has_mirror_variations( $post->ID ) )
			|| ( class_exists( 'SPACK_Plugin' ) && SPACK_Plugin::has_mirror_variations( $post->ID ) );

		$axis_attributes = $product->get_variation_attributes();

		$available_axis_attributes = array();
		foreach ( $axis_attributes as $name => $attribute ) {
			if ( taxonomy_exists( $name ) ) {
				$tax                                 = get_taxonomy( $name );
				$available_axis_attributes[ $name ]  = $tax->label;
			} else {
				$available_axis_attributes[ $name ] = $name;
			}
		}
		asort( $available_axis_attributes );
		array_unshift( $available_axis_attributes, __( 'Select Variation Attribute...', 'graffiti-shops-by-system-boys' ) );
		?>
		<div id="product_views" class="panel">
			<div class="woocommerce_product_views">
				<?php if ( count( $axis_attributes ) > 2 || 1 === count( $axis_attributes ) ) : ?>
					<p>
						<?php esc_html_e( 'Bulk variation forms only support products with two variation attributes.', 'graffiti-shops-by-system-boys' ); ?>
						<input type="hidden" name="_bv_type" value="0" />
					</p>
				<?php else : ?>
					<p>
						<label>
							<?php if ( $mirror_locked ) : ?>
								<input type="hidden" name="_bv_type" value="<?php echo esc_attr( $current_type ); ?>" />
							<?php endif; ?>
							<input type="checkbox" id="sbbv-enabled" <?php echo $mirror_locked ? '' : 'name="_bv_type"'; ?> value="matrix" <?php checked( $enabled ); ?> <?php disabled( $mirror_locked ); ?> />
							<?php esc_html_e( 'Activar', 'graffiti-shops-by-system-boys' ); ?>
						</label>
						<?php if ( $mirror_locked ) : ?>
							<?php echo wc_help_tip( __( 'Ya sincronizado en modo espejo (Box o Pack Ahorro) - no se puede cambiar sin descuadrar la rejilla ya creada.', 'graffiti-shops-by-system-boys' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_help_tip() es el helper nativo de WooCommerce, ya escapa internamente el texto que recibe (esc_attr() sobre el title del tooltip) antes de devolver el HTML. ?>
						<?php endif; ?>
					</p>
					<p id="sbbv-columns-row" <?php echo $enabled ? '' : 'style="display:none;"'; ?>>
						<label><?php esc_html_e( 'Columns:', 'graffiti-shops-by-system-boys' ); ?></label>
						<?php if ( $mirror_locked ) : ?>
							<input type="hidden" name="_bv_x" value="<?php echo esc_attr( $current_x ); ?>" />
						<?php endif; ?>
						<select class="bv-select-max-width" <?php echo $mirror_locked ? '' : 'name="_bv_x"'; ?> <?php disabled( $mirror_locked ); ?>>
							<?php foreach ( $available_axis_attributes as $name => $label ) : ?>
								<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $current_x, $name ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p id="sbbv-rows-row" <?php echo $enabled ? '' : 'style="display:none;"'; ?>>
						<label><?php esc_html_e( 'Rows:', 'graffiti-shops-by-system-boys' ); ?></label>
						<?php if ( $mirror_locked ) : ?>
							<input type="hidden" name="_bv_y" value="<?php echo esc_attr( $current_y ); ?>" />
						<?php endif; ?>
						<select class="bv-select-max-width" <?php echo $mirror_locked ? '' : 'name="_bv_y"'; ?> <?php disabled( $mirror_locked ); ?>>
							<?php foreach ( $available_axis_attributes as $name => $label ) : ?>
								<option value="<?php echo esc_attr( $name ); ?>" <?php selected( $current_y, $name ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Enganchado a woocommerce_process_product_meta: WooCommerce ya ha
	 * comprobado su propio nonce de edición de producto antes de disparar
	 * ese hook, así que no hace falta otro aquí - mismo criterio en los
	 * save_meta_box() de Box/Pack Ahorro/Pack Fijo/B2B.
	 */
	public function save_meta_box( $post_id ) {
		if ( isset( $_POST['_bv_type'] ) && 'matrix' === $_POST['_bv_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
			update_post_meta( $post_id, '_bv_type', 'matrix' );
			update_post_meta( $post_id, '_bv_x', isset( $_POST['_bv_x'] ) ? sanitize_text_field( wp_unslash( $_POST['_bv_x'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
			update_post_meta( $post_id, '_bv_y', isset( $_POST['_bv_y'] ) ? sanitize_text_field( wp_unslash( $_POST['_bv_y'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
		} else {
			delete_post_meta( $post_id, '_bv_type' );
			delete_post_meta( $post_id, '_bv_x' );
			delete_post_meta( $post_id, '_bv_y' );
		}
	}
}
