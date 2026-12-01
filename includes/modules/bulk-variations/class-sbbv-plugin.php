<?php
defined( 'ABSPATH' ) || exit;

class SBBV_Plugin {

	/**
	 * true si el envío de ESTA petición ha fallado (algún aviso de error,
	 * propio o de Box/Pack Ahorro al interceptar la rejilla). Se calcula en
	 * capture_submission_result(), justo al terminar wp_loaded - MUCHO antes
	 * de que se pinte nada de la página. Público para que
	 * bulk-variations-grid.php pueda leerlo al re-pintar la rejilla.
	 *
	 * Hace falta esta bandera aparte porque wc_notice_count() no sirve ahí:
	 * WooCommerce imprime y VACÍA la cola de avisos cerca del principio de
	 * la página (woocommerce_before_single_product), muy por encima de
	 * donde se pinta la rejilla (woocommerce_before_variations_form) - para
	 * cuando la plantilla comprobaría wc_notice_count('error'), siempre
	 * daría 0 aunque sí haya fallado, y la rejilla se quedaría vacía en vez
	 * de recuperar la selección que el cliente ya había hecho.
	 */
	public static $last_submission_failed = false;

	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_enqueue_assets' ) );
		add_action( 'woocommerce_before_variations_form', array( $this, 'render_bulk_form' ), 999 );

		if ( isset( $_POST['add-variations-to-cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- solo decide si registrar los hooks de abajo; el nonce real ('sbbv_nonce') se verifica dentro de process_matrix_submission() antes de leer o procesar nada más.
			add_action( 'wp_loaded', array( $this, 'process_matrix_submission' ), 99 );
			add_action( 'wp_loaded', array( $this, 'capture_submission_result' ), 100 );
		}
	}

	public function capture_submission_result() {
		self::$last_submission_failed = wc_notice_count( 'error' ) > 0;
	}

	public function is_bulk_variation_form() {
		global $post;

		if ( ! $post || ! is_product() ) {
			return false;
		}

		if ( ! get_post_meta( $post->ID, '_bv_type', true ) ) {
			return false;
		}

		$product = wc_get_product( $post->ID );

		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return false;
		}

		return apply_filters( 'woocommerce_bv_render_form', true );
	}

	public function maybe_enqueue_assets() {
		if ( $this->is_bulk_variation_form() ) {
			global $post;

			$css_path = SBBV_PLUGIN_DIR . 'css/bulk-variations.css';
			$js_path  = SBBV_PLUGIN_DIR . 'js/bulk-variations.js';

			// filemtime() en vez de SBBV_VERSION (una constante fija): así el
			// navegador detecta cualquier cambio en estos archivos y no sirve
			// una copia vieja en caché entre ediciones durante el desarrollo.
			wp_enqueue_style( 'sbbv-bulk-variations', SBBV_PLUGIN_URL . 'css/bulk-variations.css', array(), file_exists( $css_path ) ? filemtime( $css_path ) : SBBV_VERSION );
			wp_enqueue_script( 'sbbv-bulk-variations', SBBV_PLUGIN_URL . 'js/bulk-variations.js', array( 'jquery' ), file_exists( $js_path ) ? filemtime( $js_path ) : SBBV_VERSION, true );

			wp_localize_script(
				'sbbv-bulk-variations',
				'sbbvSettings',
				array(
					'currencySymbol'    => get_woocommerce_currency_symbol(),
					'currencyPosition'  => get_option( 'woocommerce_currency_pos' ),
					'decimalSeparator'  => wc_get_price_decimal_separator(),
					'thousandSeparator' => wc_get_price_thousand_separator(),
					'decimals'          => wc_get_price_decimals(),
				)
			);

			// CSS de Estilos de variaciones (SAPP_Plugin): se cuelga aquí, ya
			// enganchado al handle de arriba, antes de que wp_head() imprima
			// los estilos encolados - en template_redirect es pronto de sobra
			// (bulk-variations-grid.php, donde antes se imprimía este CSS
			// directamente, se pinta mucho más tarde, dentro del body, cuando
			// ya sería tarde para wp_add_inline_style()). Repite el mismo
			// cálculo de "número de celdas" que hace la plantilla
			// (sbbv_create_matrix() es barato, solo lee datos ya cacheados de
			// WooCommerce) en vez de compartir estado entre dos hooks
			// distintos.
			$sapp_settings = SAPP_Plugin::get_settings();

			if ( false !== $sapp_settings ) {
				$matrix_data = sbbv_create_matrix( $post->ID );
				$item_count  = 0;

				foreach ( $matrix_data['matrix'] as $matrix_row ) {
					foreach ( $matrix_row as $field_data ) {
						if ( $field_data ) {
							$item_count++;
						}
					}
				}

				wp_add_inline_style( 'sbbv-bulk-variations', SAPP_Plugin::generate_css( $sapp_settings, '#matrix_form', $item_count ) );
			}
		}
	}

	public function render_bulk_form() {
		if ( $this->is_bulk_variation_form() ) {
			wc_get_template(
				'single-product/bulk-variations-grid.php',
				array(),
				'',
				SBBV_PLUGIN_DIR . 'templates/'
			);
		}
	}

	public function process_matrix_submission() {
		// wp_verify_nonce() es "pluggable" (se puede sobrescribir) - no basta
		// con wp_unslash(), hace falta sanitize_text_field() también antes de
		// pasarle el valor, no hay que fiarse de que su implementación saneé
		// nada por su cuenta.
		if ( ! isset( $_POST['sbbv_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sbbv_nonce'] ) ), 'sbbv_add_to_cart' ) ) {
			wc_add_notice( __( 'La comprobación de seguridad ha fallado, inténtalo de nuevo.', 'graffiti-shops-by-system-boys' ), 'error' );
			return;
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;

		// Saneado aquí mismo, no más adelante: $items se pasa tal cual al
		// filtro 'sbbv_matrix_submission_intercepted' unas líneas más abajo
		// (para que otros módulos, ej. Pack Ahorro, puedan interceptar el
		// envío) - cualquier hook de ese filtro debe recibir ya valores
		// limpios, no fiarse de que cada consumidor saneé por su cuenta.
		$raw_items = isset( $_POST['order_info'] ) ? (array) wp_unslash( $_POST['order_info'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- el nonce ya se ha verificado un poco más arriba; cada campo de cada item se sanea en el array_map() de abajo (absint()/sanitize_key()/wc_clean()), no al leer el array en bruto.
		$items     = array_map(
			function ( $item ) {
				// variation_data (attribute_{taxonomía} => valor) es lo que
				// valida el bucle de abajo: hay que conservarlo aquí, si no
				// cada celda se marca como "atributos que faltan".
				$variation_data = array();

				if ( ! empty( $item['variation_data'] ) && is_array( $item['variation_data'] ) ) {
					foreach ( $item['variation_data'] as $taxonomy => $value ) {
						$variation_data[ sanitize_key( $taxonomy ) ] = wc_clean( $value );
					}
				}

				return array(
					'variation_id'   => ! empty( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0,
					'quantity'       => ! empty( $item['quantity'] ) ? wc_clean( $item['quantity'] ) : '',
					'variation_data' => $variation_data,
				);
			},
			$raw_items
		);

		$adding_to_cart = $product_id ? wc_get_product( $product_id ) : false;

		if ( ! $adding_to_cart ) {
			wc_add_notice( __( 'No se ha introducido ninguna cantidad.', 'graffiti-shops-by-system-boys' ), 'error' );
			return;
		}

		/**
		 * Permite a otros módulos (ej. Pack Ahorro) sustituir por completo el
		 * envío normal de esta rejilla (una línea de carrito por variación)
		 * por su propia lógica - por ejemplo, agrupar todo en una sola línea
		 * combinada. Si algún hook devuelve true, se entiende que ya se ha
		 * encargado de todo (validación, mensajes, añadir al carrito) y no
		 * se hace nada más aquí. Por defecto no cambia nada.
		 */
		if ( apply_filters( 'sbbv_matrix_submission_intercepted', false, $product_id, $items ) ) {
			return;
		}

		// Producto por cajas: el campo de la rejilla ya cuenta CAJAS
		// directamente, y el precio nativo de la variación YA es el precio
		// de una caja completa - así que esta cantidad se añade al carrito
		// tal cual (número de cajas), sin multiplicar por nada. La cantidad
		// real en unidades para restar del stock se reconstruye aparte,
		// solo en ese cálculo - ver SBOX_Plugin::filter_order_item_stock_quantity().
		$added_count  = 0;
		$failed_count = 0;

		foreach ( $items as $item ) {
			$quantity = ! empty( $item['quantity'] ) ? floatval( $item['quantity'] ) : 0;

			if ( ! $quantity ) {
				continue;
			}

			$variation_id = ! empty( $item['variation_id'] ) ? absint( $item['variation_id'] ) : 0;

			if ( ! $variation_id ) {
				$failed_count++;
				continue;
			}

			$variation = wc_get_product( $variation_id );

			if ( ! $variation ) {
				$failed_count++;
				continue;
			}

			$variations           = array();
			$missing_attributes   = array();
			$variation_attributes = $variation->get_variation_attributes();

			foreach ( $adding_to_cart->get_attributes() as $attribute ) {
				if ( ! $attribute->get_variation() ) {
					continue;
				}

				$taxonomy = 'attribute_' . sanitize_title( $attribute->get_name() );

				if ( ! isset( $item['variation_data'][ $taxonomy ] ) ) {
					$missing_attributes[] = wc_attribute_label( $attribute->get_name() );
					continue;
				}

				$value = $attribute->is_taxonomy()
					? sanitize_title( $item['variation_data'][ $taxonomy ] )
					: wc_clean( $item['variation_data'][ $taxonomy ] );

				$valid_value = isset( $variation_attributes[ $taxonomy ] ) ? $variation_attributes[ $taxonomy ] : '';

				if ( '' === $valid_value || $valid_value === $value ) {
					$variations[ $taxonomy ] = $value;
				} else {
					$missing_attributes[] = wc_attribute_label( $attribute->get_name() );
				}
			}

			if ( ! empty( $missing_attributes ) ) {
				$failed_count++;
				continue;
			}

			$passed_validation = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations );
			$added              = $passed_validation ? WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variations ) : false;

			if ( $added ) {
				$added_count++;
			} else {
				$failed_count++;
			}
		}

		if ( $added_count ) {
			sbbv_add_to_cart_message( $added_count );
		}

		// Solo se añade este aviso genérico si ninguna validación propia
		// (Box/Pack Ahorro, ambas más específicas - nombran la variación
		// exacta) ya ha dejado su propio aviso por fila - si no, el cliente
		// veía dos mensajes seguidos por el mismo fallo, uno de ellos este
		// genérico (y, hasta ahora, en inglés por error - el resto de la
		// interfaz está en español directamente en el código, sin fichero
		// de traducción, así que esta cadena se había quedado suelta).
		if ( $failed_count && 0 === wc_notice_count( 'error' ) ) {
			wc_add_notice(
				sprintf(
					/* translators: %s: cantidad de artículos que no se han podido añadir al carrito. */
					__( 'No se han podido añadir %s artículos al carrito - revisa las cantidades y que el producto tenga stock disponible.', 'graffiti-shops-by-system-boys' ),
					$failed_count
				),
				'error'
			);
		}

		if ( ! $added_count && ! $failed_count ) {
			wc_add_notice( __( 'No se ha introducido ninguna cantidad.', 'graffiti-shops-by-system-boys' ), 'error' );
		}

		if ( 0 === $failed_count && 0 === wc_notice_count( 'error' ) ) {
			$redirect_url = apply_filters( 'woocommerce_add_to_cart_redirect', false );

			if ( $redirect_url ) {
				wp_safe_redirect( $redirect_url );
				exit;
			}

			if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
				wp_safe_redirect( WC()->cart->get_cart_url() );
				exit;
			}
		}
	}
}
