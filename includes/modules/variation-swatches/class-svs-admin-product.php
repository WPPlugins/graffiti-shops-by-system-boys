<?php
defined( 'ABSPATH' ) || exit;

class SVSW_Admin_Product {

	public function __construct() {
		add_action( 'woocommerce_product_option_terms', array( $this, 'product_option_terms' ), 10, 2 );
		add_action( 'admin_footer', array( $this, 'render_modal' ) );
		add_action( 'wp_ajax_svsw_add_new_term', array( $this, 'add_new_term_ajax' ) );

		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );
	}

	/**
	 * WooCommerce's own product-attribute template only renders the values
	 * <select> (and its native Select all/none buttons) when the attribute
	 * type is exactly "select" - for our swatch types it skips straight to
	 * this hook instead, so we have to render the values field ourselves.
	 */
	public function product_option_terms( $attribute, $index ) {
		if ( ! array_key_exists( $attribute->attribute_type, svsw()->types ) ) {
			return;
		}

		global $thepostid;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- solo lectura: $_POST['post_id'] llega aquí cuando WooCommerce recarga este panel por AJAX (al guardar el producto), y únicamente decide qué opción aparece "selected" al pintar el <select> de valores. No escribe nada.
		$product_id    = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : $thepostid;
		$taxonomy_name = wc_attribute_taxonomy_name( $attribute->attribute_name );
		$terms         = get_terms(
			array(
				'taxonomy'   => $taxonomy_name,
				'orderby'    => 'name',
				'hide_empty' => false,
			)
		);
		?>
		<select
			multiple="multiple"
			data-placeholder="<?php esc_attr_e( 'Selecciona valores', 'graffiti-shops-by-system-boys' ); ?>"
			class="multiselect attribute_values wc-enhanced-select"
			name="attribute_values[<?php echo esc_attr( $index ); ?>][]"
		>
			<?php foreach ( $terms as $term ) : ?>
				<option value="<?php echo esc_attr( $term->term_id ); ?>" <?php selected( has_term( $term->term_id, $taxonomy_name, $product_id ), true ); ?>>
					<?php echo esc_html( apply_filters( 'woocommerce_product_attribute_term_name', $term->name, $term ) ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<button type="button" class="button plus select_all_attributes"><?php esc_html_e( 'Seleccionar todos', 'graffiti-shops-by-system-boys' ); ?></button>
		<button type="button" class="button minus select_no_attributes"><?php esc_html_e( 'Deseleccionar todos', 'graffiti-shops-by-system-boys' ); ?></button>
		<button
			type="button"
			class="button fr plus svs-add-new-term"
			data-type="<?php echo esc_attr( $attribute->attribute_type ); ?>"
			data-taxonomy="<?php echo esc_attr( $taxonomy_name ); ?>"
		><?php esc_html_e( 'Añadir nuevo', 'graffiti-shops-by-system-boys' ); ?></button>
		<?php
	}

	/**
	 * Print the "add new term" modal markup once, on the product edit screen only.
	 */
	public function render_modal() {
		global $pagenow, $post;

		if ( 'post.php' !== $pagenow && 'post-new.php' !== $pagenow ) {
			return;
		}

		if ( isset( $post ) && 'product' !== get_post_type( $post ) ) {
			return;
		}
		?>
		<div id="svs-add-term-modal" class="svs-modal-container hidden">
			<div class="svs-modal">
				<button type="button" class="svs-modal-close" aria-label="<?php esc_attr_e( 'Cerrar', 'graffiti-shops-by-system-boys' ); ?>">&times;</button>
				<h2><?php esc_html_e( 'Añadir nuevo término', 'graffiti-shops-by-system-boys' ); ?></h2>
				<p>
					<label>
						<?php esc_html_e( 'Nombre', 'graffiti-shops-by-system-boys' ); ?>
						<input type="text" class="widefat svs-modal-name" />
					</label>
				</p>
				<p class="svs-modal-value-color">
					<label>
						<?php esc_html_e( 'Color', 'graffiti-shops-by-system-boys' ); ?>
						<input type="text" class="svs-modal-value svs-color-picker" />
					</label>
				</p>
				<p class="svs-modal-value-label">
					<label>
						<?php esc_html_e( 'Etiqueta', 'graffiti-shops-by-system-boys' ); ?>
						<input type="text" class="widefat svs-modal-value" />
					</label>
				</p>
				<div class="svs-modal-value-image">
					<input type="hidden" class="svs-modal-value" />
					<div class="svs-modal-image-preview"></div>
					<button type="button" class="button svs-modal-upload-image"><?php esc_html_e( 'Elegir imagen', 'graffiti-shops-by-system-boys' ); ?></button>
				</div>
				<p class="svs-modal-message"></p>
				<p>
					<button type="button" class="button button-primary svs-modal-submit"><?php esc_html_e( 'Añadir', 'graffiti-shops-by-system-boys' ); ?></button>
					<button type="button" class="button svs-modal-close"><?php esc_html_e( 'Cancelar', 'graffiti-shops-by-system-boys' ); ?></button>
					<span class="spinner"></span>
				</p>
				<input type="hidden" class="svs-modal-taxonomy" />
				<input type="hidden" class="svs-modal-type" />
				<?php wp_nonce_field( 'svsw_add_new_term', 'svsw_add_new_term_nonce' ); ?>
			</div>
			<div class="svs-modal-backdrop"></div>
		</div>
		<?php
	}

	public function add_new_term_ajax() {
		check_ajax_referer( 'svsw_add_new_term', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( __( 'No tienes permiso para hacer esto.', 'graffiti-shops-by-system-boys' ) );
		}

		$taxonomy = isset( $_POST['taxonomy'] ) ? sanitize_key( $_POST['taxonomy'] ) : '';
		$type     = isset( $_POST['type'] ) ? sanitize_key( $_POST['type'] ) : '';
		$name     = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$value    = isset( $_POST['value'] ) ? ( 'image' === $type ? absint( $_POST['value'] ) : sanitize_text_field( wp_unslash( $_POST['value'] ) ) ) : '';

		if ( ! taxonomy_exists( $taxonomy ) || ! $name || ! array_key_exists( $type, svsw()->types ) ) {
			wp_send_json_error( __( 'Faltan datos para crear el término.', 'graffiti-shops-by-system-boys' ) );
		}

		if ( term_exists( $name, $taxonomy ) ) {
			wp_send_json_error( __( 'Ya existe un término con ese nombre.', 'graffiti-shops-by-system-boys' ) );
		}

		$term = wp_insert_term( $name, $taxonomy );

		if ( is_wp_error( $term ) ) {
			wp_send_json_error( $term->get_error_message() );
		}

		update_term_meta( $term['term_id'], $type, $value );

		$created_term = get_term( $term['term_id'], $taxonomy );

		wp_send_json_success(
			array(
				'term_id' => $term['term_id'],
				'slug'    => $created_term->slug,
				'name'    => $created_term->name,
			)
		);
	}

	public function add_product_data_tab( $tabs ) {
		$tabs['svsw_swatches'] = array(
			'label'    => __( 'Swatches', 'graffiti-shops-by-system-boys' ),
			'target'   => 'svsw_swatches_data',
			'class'    => array( 'show_if_variable' ),
			'priority' => 61,
		);

		return $tabs;
	}

	public function render_product_data_panel() {
		global $post;
		?>
		<div id="svsw_swatches_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<?php
				woocommerce_wp_checkbox(
					array(
						'id'          => '_svsw_disabled',
						'label'       => __( 'Desactivar swatches', 'graffiti-shops-by-system-boys' ),
						'description' => __( 'Mostrar el desplegable de variación estándar en este producto en vez de los swatches.', 'graffiti-shops-by-system-boys' ),
						'value'       => get_post_meta( $post->ID, '_svsw_disabled', true ),
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Enganchado a woocommerce_process_product_meta: WooCommerce ya ha
	 * comprobado su propio nonce de edición de producto antes de disparar
	 * ese hook, así que no hace falta otro aquí.
	 */
	public function save_product_meta( $post_id ) {
		update_post_meta( $post_id, '_svsw_disabled', isset( $_POST['_svsw_disabled'] ) ? 'yes' : 'no' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
	}
}
