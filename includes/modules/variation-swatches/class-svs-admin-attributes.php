<?php
defined( 'ABSPATH' ) || exit;

class SVSW_Admin_Attributes {

	public function __construct() {
		add_action( 'init', array( $this, 'init_attribute_hooks' ), 20 );
		add_action( 'created_term', array( $this, 'save_term_meta' ), 10, 3 );
		add_action( 'edit_term', array( $this, 'save_term_meta' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Wire the add/edit form field hooks and the list table column for every
	 * global attribute taxonomy currently configured with a swatch type.
	 */
	public function init_attribute_hooks() {
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( ! array_key_exists( $attribute->attribute_type, svsw()->types ) ) {
				continue;
			}

			$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

			add_action( $taxonomy . '_add_form_fields', array( $this, 'add_term_fields' ) );
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'edit_term_fields' ), 10, 2 );
			add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'add_swatch_column' ) );
			add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'render_swatch_column' ), 10, 3 );
		}
	}

	private function get_attribute_type( $taxonomy ) {
		$attr = svsw()->get_tax_attribute( $taxonomy );

		return $attr ? $attr->attribute_type : '';
	}

	public function add_term_fields( $taxonomy ) {
		$type = $this->get_attribute_type( $taxonomy );

		if ( ! array_key_exists( $type, svsw()->types ) ) {
			return;
		}
		?>
		<div class="form-field svs-term-field svs-term-field-<?php echo esc_attr( $type ); ?>">
			<label for="svs-term-<?php echo esc_attr( $type ); ?>"><?php echo esc_html( svsw()->types[ $type ] ); ?></label>
			<?php $this->render_field_input( $type, '' ); ?>
		</div>
		<?php
	}

	public function edit_term_fields( $term, $taxonomy ) {
		$type = $this->get_attribute_type( $taxonomy );

		if ( ! array_key_exists( $type, svsw()->types ) ) {
			return;
		}

		$value = get_term_meta( $term->term_id, $type, true );
		?>
		<tr class="form-field svs-term-field svs-term-field-<?php echo esc_attr( $type ); ?>">
			<th scope="row"><label for="svs-term-<?php echo esc_attr( $type ); ?>"><?php echo esc_html( svsw()->types[ $type ] ); ?></label></th>
			<td><?php $this->render_field_input( $type, $value ); ?></td>
		</tr>
		<?php
	}

	private function render_field_input( $type, $value ) {
		if ( 'image' === $type ) {
			?>
			<div class="svs-image-picker">
				<input type="hidden" id="svs-term-image" name="image" class="svs-term-image-input" value="<?php echo esc_attr( $value ); ?>" />
				<div class="svs-image-preview"><?php echo $value ? wp_get_attachment_image( $value, array( 60, 60 ) ) : ''; ?></div>
				<button type="button" class="button svs-upload-image"><?php esc_html_e( 'Elegir imagen', 'graffiti-shops-by-system-boys' ); ?></button>
				<button type="button" class="button svs-remove-image<?php echo $value ? '' : ' hidden'; ?>"><?php esc_html_e( 'Quitar imagen', 'graffiti-shops-by-system-boys' ); ?></button>
			</div>
			<?php
		} else {
			?>
			<input
				type="text"
				id="svs-term-<?php echo esc_attr( $type ); ?>"
				name="<?php echo esc_attr( $type ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				class="<?php echo 'color' === $type ? 'svs-color-picker' : 'regular-text'; ?>"
			/>
			<?php
		}
	}

	/**
	 * Enganchado a created_term/edit_term: WordPress ya ha comprobado su
	 * propio nonce de la pantalla "Editar términos" (add-tag / edit-tag)
	 * antes de disparar estos hooks, así que no hace falta otro aquí.
	 */
	public function save_term_meta( $term_id, $tt_id, $taxonomy ) {
		if ( 0 !== strpos( $taxonomy, 'pa_' ) ) {
			return;
		}

		$type = $this->get_attribute_type( $taxonomy );

		if ( ! array_key_exists( $type, svsw()->types ) || ! isset( $_POST[ $type ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
			return;
		}

		if ( 'image' === $type ) {
			update_term_meta( $term_id, $type, absint( $_POST[ $type ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
		} else {
			update_term_meta( $term_id, $type, sanitize_text_field( wp_unslash( $_POST[ $type ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- ver comentario de arriba.
		}
	}

	public function add_swatch_column( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;

			if ( 'name' === $key ) {
				$new_columns['svs-swatch'] = __( 'Swatch', 'graffiti-shops-by-system-boys' );
			}
		}

		return $new_columns;
	}

	public function render_swatch_column( $content, $column, $term_id ) {
		if ( 'svs-swatch' !== $column ) {
			return $content;
		}

		// Read the taxonomy off the term itself rather than $_GET['taxonomy'] -
		// the latter is empty when WordPress re-renders this same row over
		// AJAX right after adding a new term (taxonomy travels as POST data
		// then, not as a query string), which left the column blank until a
		// full page reload.
		$term     = get_term( $term_id );
		$taxonomy = $term ? $term->taxonomy : '';
		$type     = $this->get_attribute_type( $taxonomy );

		if ( 'color' === $type ) {
			$color = get_term_meta( $term_id, 'color', true );

			return $color ? '<span class="svs-swatch-preview" style="background:' . esc_attr( $color ) . ';"></span>' : '';
		}

		if ( 'image' === $type ) {
			$image_id = get_term_meta( $term_id, 'image', true );

			return $image_id ? wp_get_attachment_image( $image_id, array( 40, 40 ) ) : '';
		}

		if ( 'label' === $type ) {
			return esc_html( get_term_meta( $term_id, 'label', true ) );
		}

		return $content;
	}

	public function enqueue_assets() {
		$screen = get_current_screen();

		if ( ! $screen ) {
			return;
		}

		$is_attribute_screen = 0 === strpos( (string) $screen->taxonomy, 'pa_' );
		$is_product_screen   = 'product' === $screen->post_type;

		if ( ! $is_attribute_screen && ! $is_product_screen ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_media();
		wp_enqueue_style( 'svs-admin', SVSW_PLUGIN_URL . 'css/admin.css', array(), SVSW_VERSION );
		wp_enqueue_script( 'svs-admin', SVSW_PLUGIN_URL . 'js/admin.js', array( 'jquery', 'wp-color-picker', 'wp-util' ), SVSW_VERSION, true );

		wp_localize_script(
			'svs-admin',
			'svsAdmin',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'selectImageTitle'  => __( 'Seleccionar imagen', 'graffiti-shops-by-system-boys' ),
				'i18nMissingName'   => __( 'Introduce un nombre.', 'graffiti-shops-by-system-boys' ),
				'i18nRequestFailed' => __( 'No se pudo crear el término, inténtalo de nuevo.', 'graffiti-shops-by-system-boys' ),
			)
		);
	}
}
