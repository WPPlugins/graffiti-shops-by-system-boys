<?php
defined( 'ABSPATH' ) || exit;

/**
 * Cierra el hueco que queda cuando el MISMO stock real se puede consumir
 * desde varias "caras" del catálogo a la vez: el producto origen comprado
 * directamente, un Box en modo espejo de ese origen, y un desglose de Pack
 * Ahorro que también lo mire - las tres cosas pueden convivir en el mismo
 * carrito. Box y Pack Ahorro ya validan el stock del origen al añadir al
 * carrito (ver SBOX_Plugin::check_shared_stock()/check_box_stock() y
 * SPACK_Plugin::get_available_quantity(), ambos ahora conscientes del resto
 * del carrito vía gssb_get_cart_real_stock_demand()) - esta clase solo cubre
 * lo que ninguno de los dos vigila: comprar DIRECTAMENTE una variación
 * normal que además sea el origen de algún espejo.
 *
 * Se descarta aquí cualquier variación cuyo producto padre sea Box o Pack
 * Ahorro (ya vigilada por su propio módulo) - imprescindible además para no
 * disparar una segunda validación, con otros números, durante la llamada
 * interna de SPACK_Plugin::add_pack_to_cart() (que quita sus PROPIOS
 * filtros durante esa llamada a propósito, pero no tiene forma de quitar
 * este, registrado aparte).
 *
 * Deliberadamente acoplado a SBOX_Plugin y SPACK_Plugin (algo que el resto
 * del plugin evita entre módulos "hermanos") porque esta clase existe
 * precisamente para mirar el carrito de forma transversal - mismo criterio
 * ya aceptado para Stock Manager, que también alcanza otros módulos.
 */
class GSSB_Cart_Stock_Guard {

	/**
	 * Evita repetir el aviso de "hemos ajustado tu carrito" varias veces en
	 * la misma petición - enforce_real_stock_limits() puede dispararse más
	 * de una vez por página (el carrito recalcula totales varias veces).
	 */
	private $notified = false;

	/**
	 * Cart item key de la última línea cuya cantidad se ha cambiado en esta
	 * petición (woocommerce_after_cart_item_quantity_update, disparado
	 * dentro de WC_Cart::set_quantity() tanto por el carrito clásico como
	 * por el bloque Cart/Store API - los dos pasan por el mismo método).
	 * enforce_real_stock_limits() la usa para recortar PRIMERO la línea que
	 * el cliente acaba de tocar, no una distinta que ni siquiera está
	 * mirando en ese momento.
	 */
	private $last_updated_cart_item_key = '';

	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add' ), 20, 4 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_update' ), 20, 4 );
		add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'remember_updated_item' ) );

		// El carrito de esta tienda usa el bloque Cart (Store API): sus
		// botones +/- llaman a la validación interna propia de Store API,
		// que nunca dispara woocommerce_update_cart_validation (ese filtro
		// es solo del carrito clásico) - así que subir la cantidad de una
		// línea de Box (o de un producto normal) ahí se saltaba por
		// completo validate_update(). woocommerce_before_calculate_totals
		// sí se dispara siempre, lo use quien lo use (carrito clásico,
		// bloque Cart, o el propio Pack Ahorro para su precio - ver
		// SPACK_Plugin::set_pack_price()), así que aquí se recorta a mano
		// cualquier línea que deje la demanda total de una variación real
		// por encima de su stock, sea cual sea el camino que la haya
		// dejado así.
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'enforce_real_stock_limits' ), 20 );
	}

	public function validate_add( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( ! $passed || ! $quantity || ! $variation_id ) {
			return $passed;
		}

		return $this->check( $passed, $variation_id, $quantity, '' );
	}

	public function validate_update( $passed, $cart_item_key, $values, $quantity ) {
		if ( ! $passed || ! $quantity || empty( $values['variation_id'] ) ) {
			return $passed;
		}

		return $this->check( $passed, $values['variation_id'], $quantity, $cart_item_key );
	}

	public function remember_updated_item( $cart_item_key ) {
		$this->last_updated_cart_item_key = $cart_item_key;
	}

	private function check( $passed, $variation_id, $quantity, $exclude_cart_item_key ) {
		$variation = wc_get_product( $variation_id );

		if ( ! $variation || ! $variation->is_type( 'variation' ) || ! $variation->managing_stock() ) {
			return $passed;
		}

		$parent_id = $variation->get_parent_id();

		// class_exists() antes de cada llamada: esta clase se instancia
		// siempre (gssb_init() no depende de Box/Pack Ahorro para cargarla,
		// son módulos de pago) - en una instalación solo-gratis ninguna
		// variación puede pertenecer a un Box/Pack Ahorro (esas clases ni
		// existen), así que la condición simplemente nunca se cumple, sin
		// reventar por llamar a una clase inexistente en CUALQUIER
		// add-to-cart del carrito.
		if ( ( class_exists( 'SBOX_Plugin' ) && SBOX_Plugin::get_units_per_box( $parent_id ) )
			|| ( class_exists( 'SPACK_Plugin' ) && SPACK_Plugin::get_pack_units( $parent_id ) ) ) {
			return $passed; // ya vigilado por su propio módulo.
		}

		$elsewhere = gssb_get_cart_real_stock_demand( $exclude_cart_item_key );
		$reserved  = isset( $elsewhere[ $variation_id ] ) ? $elsewhere[ $variation_id ] : 0;
		$available = max( 0, (int) $variation->get_stock_quantity() - $reserved );

		if ( (int) $quantity > $available ) {
			$label = self::get_variation_label( $variation_id );

			wc_add_notice(
				$available > 0
					? sprintf(
						/* translators: 1: unidades disponibles teniendo en cuenta el resto del carrito, 2: nombre de la variación. */
						__( 'Solo puedes añadir %1$d unidades más de %2$s - el resto ya está reservado en tu carrito (en este mismo producto o en uno relacionado que comparte su stock).', 'graffiti-shops-by-system-boys' ),
						$available,
						$label
					)
					: sprintf(
						/* translators: %s: nombre de la variación. */
						__( 'No queda stock disponible de %s - ya está todo reservado en tu carrito (en este mismo producto o en uno relacionado que comparte su stock).', 'graffiti-shops-by-system-boys' ),
						$label
					),
				'error'
			);

			return false;
		}

		return $passed;
	}

	/**
	 * Nombre de la variación para el aviso: el color detectado
	 * (gssb_detect_color_term(), compartido con Box/Pack Ahorro/Stock
	 * Manager) si lo hay, si no el nombre completo formateado por
	 * WooCommerce - mismo criterio duplicado a propósito en
	 * SBOX_Plugin::get_variation_label() y SPACK_Plugin::get_variation_label().
	 */
	private static function get_variation_label( $variation_id ) {
		$variation = wc_get_product( $variation_id );

		if ( ! $variation ) {
			/* translators: %d: ID de la variación. */
			return sprintf( __( 'Variación #%d', 'graffiti-shops-by-system-boys' ), $variation_id );
		}

		$term = gssb_detect_color_term( $variation->get_attributes() );

		if ( $term ) {
			return $term->name;
		}

		return wc_get_formatted_variation( $variation, true );
	}

	/**
	 * Red de seguridad final: recorta cualquier línea editable (Box o un
	 * producto normal - un desglose de Pack Ahorro nunca hace falta, no
	 * tiene cantidad editable en el carrito, ver
	 * SPACK_Plugin::filter_store_api_quantity_editable()) que deje la
	 * demanda total de alguna variación real por encima de su stock. Se
	 * ejecuta en CADA recálculo de totales, así que aunque el bloque Cart
	 * deje pasar una subida por sus botones +/-, la siguiente vez que se
	 * recalculen los totales (que ocurre justo después, para poder mostrar
	 * el importe actualizado) la cantidad se corrige sola.
	 */
	public function enforce_real_stock_limits( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		foreach ( gssb_get_cart_real_stock_demand() as $real_id => $total ) {
			$origin = wc_get_product( $real_id );

			if ( ! $origin || ! $origin->managing_stock() ) {
				continue;
			}

			$capacity = max( 0, (int) $origin->get_stock_quantity() );

			if ( $total <= $capacity ) {
				continue;
			}

			$remaining = $this->trim_excess_demand( $cart, $real_id, $total - $capacity );

			if ( $remaining < $total - $capacity ) {
				$this->notify_trimmed();
			}
		}
	}

	/**
	 * Recorta líneas del carrito que consuman $real_id hasta eliminar
	 * $excess unidades reales de demanda, o hasta quedarse sin líneas que
	 * recortar. Devuelve el excedente que no se haya podido quitar (0 si se
	 * corrigió del todo). En modo caja, el recorte se redondea siempre
	 * hacia ARRIBA (no se puede quitar media caja) - mejor recortar de más
	 * que dejar sobreventa por un redondeo a la baja.
	 *
	 * Se recorta PRIMERO la línea que el cliente acaba de tocar
	 * ($last_updated_cart_item_key, ver remember_updated_item()) - sin
	 * esto, si en el carrito hay a la vez un Box y un producto normal
	 * compartiendo origen, subir la cantidad de UNO de los dos podía acabar
	 * recortando el OTRO en su lugar (siempre el primero en el orden del
	 * carrito), dejando al cliente sin darse cuenta de que había cambiado
	 * algo en un producto distinto al que estaba tocando.
	 */
	private function trim_excess_demand( $cart, $real_id, $excess ) {
		$cart_items   = $cart->get_cart();
		$ordered_keys = array_keys( $cart_items );

		if ( $this->last_updated_cart_item_key && isset( $cart_items[ $this->last_updated_cart_item_key ] ) ) {
			$ordered_keys = array_merge(
				array( $this->last_updated_cart_item_key ),
				array_diff( $ordered_keys, array( $this->last_updated_cart_item_key ) )
			);
		}

		foreach ( $ordered_keys as $cart_item_key ) {
			if ( $excess <= 0 ) {
				break;
			}

			$cart_item = $cart_items[ $cart_item_key ];

			if ( ! empty( $cart_item['spack_breakdown'] ) || empty( $cart_item['variation_id'] ) ) {
				continue;
			}

			$variation_id = $cart_item['variation_id'];

			if ( gssb_resolve_real_stock_variation_id( $variation_id ) !== $real_id ) {
				continue;
			}

			$variation = wc_get_product( $variation_id );

			// class_exists(): Box es de pago, esta clase se instancia
			// siempre - en solo-gratis nunca hay unidades por caja que
			// convertir, la cantidad ya está en unidades reales.
			$units_per_box = ( $variation && class_exists( 'SBOX_Plugin' ) )
				? SBOX_Plugin::get_units_per_box( SBOX_Plugin::resolve_box_product_id( $variation ) )
				: 0;
			$current_qty   = (int) $cart_item['quantity'];
			$real_units    = $units_per_box ? $current_qty * $units_per_box : $current_qty;
			$trim          = min( $excess, $real_units );

			if ( $trim <= 0 ) {
				continue;
			}

			$units_to_cut = $units_per_box ? (int) ceil( $trim / $units_per_box ) : $trim;
			$new_qty      = max( 0, $current_qty - $units_to_cut );

			if ( $new_qty < 1 ) {
				unset( $cart->cart_contents[ $cart_item_key ] );
			} else {
				$cart->cart_contents[ $cart_item_key ]['quantity'] = $new_qty;
			}

			$excess -= ( $current_qty - $new_qty ) * ( $units_per_box ? $units_per_box : 1 );
		}

		return $excess;
	}

	private function notify_trimmed() {
		if ( $this->notified ) {
			return;
		}

		$this->notified = true;

		wc_add_notice(
			__( 'Hemos ajustado la cantidad de algún producto de tu carrito porque ya no queda stock suficiente - puede que otro producto relacionado esté reservando parte de ese mismo stock.', 'graffiti-shops-by-system-boys' ),
			'error'
		);
	}
}
