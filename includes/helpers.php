<?php
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'gssb_detect_color_term' ) ) {
	/**
	 * Busca, entre los atributos de una variación (formato nativo
	 * taxonomía => slug de WC_Product_Variation::get_attributes(), SIN
	 * prefijo "attribute_"), el primero cuyo término tenga la meta "color"
	 * O "image" rellena (mismo criterio para las dos - un color de textura,
	 * que no se puede representar con un hex, se guarda solo con "image" y
	 * tiene que detectarse exactamente igual que uno normal con "color", ver
	 * bulk-variations-grid.php). Mismo criterio usado en varios módulos de
	 * este plugin para detectar "cuál de los atributos de esta variación es
	 * el color" - no vale asumir que es el primero en orden, NI que su tipo
	 * esté puesto a "Color" en Productos → Atributos (en esta tienda hay
	 * productos donde ninguno de los atributos tiene ese tipo configurado,
	 * aunque uno sí tenga color real guardado en el term meta).
	 *
	 * Devuelve el WP_Term encontrado (con ->name y ->taxonomy) o null si
	 * ninguno de los atributos tiene color ni imagen.
	 */
	function gssb_detect_color_term( array $variation_attributes ) {
		foreach ( $variation_attributes as $taxonomy => $value ) {
			if ( '' === $value || ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			$term = get_term_by( 'slug', $value, $taxonomy );

			if ( $term && ( get_term_meta( $term->term_id, 'color', true ) || get_term_meta( $term->term_id, 'image', true ) ) ) {
				return $term;
			}
		}

		return null;
	}
}

if ( ! function_exists( 'gssb_is_special_product' ) ) {
	/**
	 * true si $product_id ya tiene activado alguno de los tres módulos de
	 * "producto especial" (Box, Pack Ahorro o Pack Fijo). Se usa para
	 * excluir estos productos de los buscadores de "producto origen" de
	 * Box/Pack Ahorro - encadenar uno de estos módulos sobre otro sería
	 * redundante y confuso (ej. un Pack Ahorro que deriva stock de una
	 * Caja, que a su vez deriva de otro sitio). Lee las metas en crudo, sin
	 * llamar a las clases de cada módulo, para no acoplarlos entre sí -
	 * mismo criterio que ya se sigue en el resto del plugin.
	 */
	function gssb_is_special_product( $product_id ) {
		return 'yes' === get_post_meta( $product_id, '_box_enabled', true )
			|| 'yes' === get_post_meta( $product_id, '_pack_enabled', true )
			|| 'yes' === get_post_meta( $product_id, '_sfpk_enabled', true );
	}
}

if ( ! function_exists( 'gssb_get_pricing_roles' ) ) {
	/**
	 * Única fuente de verdad para "qué roles tienen precio propio", usada
	 * tanto por la pantalla de Stock Manager (para pintar una columna por
	 * rol) como por GSSB_SMGR_Pricing/SPACK_Plugin/SPACK_Admin (para aplicar el
	 * precio real de cara al cliente). Por defecto viene de
	 * SROLE_Plugin::get_pricing_roles() (roles creados desde GraffShops →
	 * Roles), pero el filtro `gssb_smgr_pricing_roles` se mantiene como capa de
	 * override final para no romper a nadie que ya lo estuviera usando antes
	 * de que existiera el módulo de roles.
	 *
	 * class_exists(): Roles es exclusivo del plan Pro, pero Stock Manager y
	 * Pack Ahorro (que llaman a esta función) son Premium - con licencia
	 * Premium sin Pro, SROLE_Plugin no existe. Sin esta guarda, calcular el
	 * precio de CUALQUIER variación con Stock Manager o Pack Ahorro activos
	 * (Premium) pero sin Roles (Pro) daba un fatal error - bug real
	 * encontrado probando una licencia Premium real en Local.
	 */
	function gssb_get_pricing_roles() {
		$roles = class_exists( 'SROLE_Plugin' ) ? SROLE_Plugin::get_pricing_roles() : array();

		return apply_filters( 'gssb_smgr_pricing_roles', $roles );
	}
}

if ( ! function_exists( 'gssb_resolve_real_stock_variation_id' ) ) {
	/**
	 * Variación que de verdad "posee" el stock que $variation_id consume:
	 * ella misma si gestiona su propio stock (modo independiente, o
	 * cualquier producto normal), o la variación de ORIGEN si
	 * $variation_id es un espejo de Box o Pack Ahorro (nunca las dos metas
	 * a la vez, y nunca encadenadas - ver validate_stock_origin() de cada
	 * módulo). Meta leída en crudo, sin llamar a las clases de cada módulo,
	 * para no acoplarlos entre sí (mismo criterio que gssb_is_special_product()).
	 * La usa GSSB_Cart_Stock_Guard, y las propias validaciones de Box/Pack
	 * Ahorro, para poder sumar en una sola cifra la demanda real de un
	 * carrito que mezcla líneas nativas, de Box y de Pack Ahorro sobre el
	 * mismo origen - ver gssb_get_cart_real_stock_demand().
	 */
	function gssb_resolve_real_stock_variation_id( $variation_id ) {
		$box_origin = absint( get_post_meta( $variation_id, '_box_origin_variation_id', true ) );

		if ( $box_origin ) {
			return $box_origin;
		}

		$pack_origin = absint( get_post_meta( $variation_id, '_pack_origin_variation_id', true ) );

		return $pack_origin ? $pack_origin : absint( $variation_id );
	}
}

if ( ! function_exists( 'gssb_get_cart_real_stock_demand' ) ) {
	/**
	 * Cuánto stock REAL (unidades sueltas) tiene reservado ahora mismo el
	 * carrito completo, agrupado por la variación que de verdad lo
	 * gestiona (ver gssb_resolve_real_stock_variation_id()) - sumando por
	 * igual una línea nativa (producto/variación normal, incluido un
	 * producto origen comprado directamente), una línea de Box (cajas ×
	 * unidades por caja) y cada entrada del desglose de un Pack Ahorro (ya
	 * en unidades reales). Da igual la "cara" del catálogo por la que se
	 * compró: todo cuenta contra el mismo origen.
	 *
	 * Sin esto, cada módulo validaba el stock del origen en el momento de
	 * añadir al carrito mirando solo el stock crudo (sin descontar lo que
	 * OTRAS líneas del mismo carrito ya tuvieran reservado de ese mismo
	 * origen) - como el stock real no se descuenta hasta confirmar el
	 * pedido, dos líneas distintas (ej. el origen comprado directamente y
	 * un Box espejo del mismo origen) podían "ver" el mismo stock
	 * disponible a la vez y, combinadas, dejarlo en negativo al finalizar
	 * la compra.
	 *
	 * $exclude_cart_item_key deja fuera una línea concreta - imprescindible
	 * al AUMENTAR la cantidad de una línea ya en el carrito, para no sumar
	 * dos veces su propia demanda anterior contra sí misma.
	 */
	function gssb_get_cart_real_stock_demand( $exclude_cart_item_key = '' ) {
		$demand = array();

		if ( ! WC()->cart ) {
			return $demand;
		}

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( $cart_item_key === $exclude_cart_item_key ) {
				continue;
			}

			// Desglose de Pack Ahorro: cada entrada ya está en unidades
			// reales, y sus variaciones siempre son espejo de un origen
			// (Pack Ahorro ya no tiene modo independiente).
			if ( ! empty( $cart_item['spack_breakdown'] ) && is_array( $cart_item['spack_breakdown'] ) ) {
				foreach ( $cart_item['spack_breakdown'] as $variation_id => $quantity ) {
					$real_id            = gssb_resolve_real_stock_variation_id( $variation_id );
					$demand[ $real_id ] = ( isset( $demand[ $real_id ] ) ? $demand[ $real_id ] : 0 ) + (int) $quantity;
				}
				continue;
			}

			if ( empty( $cart_item['variation_id'] ) ) {
				continue; // producto simple: sin variación real que compartir con nada.
			}

			$variation_id = $cart_item['variation_id'];
			$variation    = wc_get_product( $variation_id );

			if ( ! $variation ) {
				continue;
			}

			// Línea de Box: la cantidad nativa de la línea es número de
			// cajas (ver cabecera de SBOX_Plugin), hay que pasarla a
			// unidades reales antes de sumarla.
			$units_per_box = class_exists( 'SBOX_Plugin' )
				? SBOX_Plugin::get_units_per_box( SBOX_Plugin::resolve_box_product_id( $variation ) )
				: 0;

			$real_units = $units_per_box ? ( (int) $cart_item['quantity'] ) * $units_per_box : (int) $cart_item['quantity'];
			$real_id    = gssb_resolve_real_stock_variation_id( $variation_id );

			$demand[ $real_id ] = ( isset( $demand[ $real_id ] ) ? $demand[ $real_id ] : 0 ) + $real_units;
		}

		return $demand;
	}
}

if ( ! function_exists( 'gssb_filter_out_b2b_restricted_menu_items' ) ) {
	/**
	 * Quita de $sorted_menu_items cualquier elemento marcado como "Solo
	 * visible para clientes B2B" (meta `_sb2b_restricted`, ver
	 * GSSB_B2B_Menu::render_field()), y en cascada cualquier hijo suyo directo o
	 * indirecto, para no dejar submenús huérfanos flotando sin su padre.
	 *
	 * Vive en helpers.php (sin llamar a ninguna clase de ningún módulo de
	 * pago, solo post meta en crudo) para poder usarse en DOS sitios: aquí
	 * mismo, desde GSSB_B2B_Menu::filter_menu_items() cuando el visitante no
	 * tiene acceso B2B; y desde el bootstrap principal como red de
	 * seguridad cuando el módulo B2B (plan Pro) no está activo en absoluto
	 * - sin esta segunda llamada, un elemento ya marcado como restringido
	 * en algún momento pasaría a verse por TODO EL MUNDO en cuanto el
	 * módulo se desactiva (por licencia caducada, o en la versión gratis/
	 * Premium), en vez de seguir oculto - fallo real encontrado probando el
	 * plan Free en Local.
	 */
	function gssb_filter_out_b2b_restricted_menu_items( array $sorted_menu_items ) {
		$hidden_ids = array();

		foreach ( $sorted_menu_items as $item ) {
			if ( 'yes' === get_post_meta( $item->ID, '_sb2b_restricted', true ) ) {
				$hidden_ids[] = (int) $item->ID;
			}
		}

		if ( empty( $hidden_ids ) ) {
			return $sorted_menu_items;
		}

		$changed = true;

		while ( $changed ) {
			$changed = false;

			foreach ( $sorted_menu_items as $item ) {
				if ( in_array( (int) $item->menu_item_parent, $hidden_ids, true ) && ! in_array( (int) $item->ID, $hidden_ids, true ) ) {
					$hidden_ids[] = (int) $item->ID;
					$changed      = true;
				}
			}
		}

		return array_values(
			array_filter(
				$sorted_menu_items,
				function ( $item ) use ( $hidden_ids ) {
					return ! in_array( (int) $item->ID, $hidden_ids, true );
				}
			)
		);
	}
}

if ( ! function_exists( 'gssb_b2b_fallback_exclude_from_public_queries' ) ) {
	/**
	 * Red de seguridad para cuando el módulo B2B (plan Pro) NO está activo -
	 * ver gssb_filter_out_b2b_restricted_menu_items() para el porqué
	 * completo. Como Roles se apaga siempre a la vez que B2B (mismo
	 * gssb_is_pro_active()), nadie puede tener acceso B2B en este escenario,
	 * así que aquí se restringe a TODO EL MUNDO sin comprobar
	 * SROLE_Plugin::user_has_b2b_access() (ni siquiera existe esa clase).
	 * Registrado desde el bootstrap principal SOLO cuando
	 * ! gssb_is_pro_active() - con el módulo real activo, esto bloquearía
	 * también a los clientes B2B de verdad, que sí deben pasar.
	 *
	 * Réplica reducida de GSSB_B2B_Visibility::exclude_from_public_queries().
	 */
	function gssb_b2b_fallback_exclude_from_public_queries( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! ( is_shop() || is_product_taxonomy() || is_search() ) ) {
			return;
		}

		$meta_query   = (array) $query->get( 'meta_query' );
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_sb2b_restricted',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_sb2b_restricted',
				'value'   => 'yes',
				'compare' => '!=',
			),
		);

		$query->set( 'meta_query', $meta_query );
	}
}

if ( ! function_exists( 'gssb_b2b_fallback_block_direct_access' ) ) {
	/**
	 * Réplica reducida de GSSB_B2B_Visibility::block_direct_access() - 404
	 * genérico en vez del 403 "Contenido B2B" del módulo real, porque sin
	 * Roles no existe ningún camino real de acceso que ofrecer (sería
	 * engañoso invitar a "iniciar sesión" cuando ninguna cuenta puede tener
	 * ese acceso). Ver gssb_b2b_fallback_exclude_from_public_queries().
	 */
	function gssb_b2b_fallback_block_direct_access() {
		if ( is_admin() || ! is_singular( array( 'product', 'page' ) ) ) {
			return;
		}

		if ( 'yes' !== get_post_meta( get_queried_object_id(), '_sb2b_restricted', true ) ) {
			return;
		}

		status_header( 404 );
		nocache_headers();

		wp_die(
			esc_html__( 'La página solicitada no existe.', 'graffiti-shops-by-system-boys' ),
			esc_html__( 'No encontrado', 'graffiti-shops-by-system-boys' ),
			array( 'response' => 404 )
		);
	}
}

if ( ! function_exists( 'gssb_b2b_fallback_validate_add_to_cart' ) ) {
	/**
	 * Réplica reducida de GSSB_B2B_Visibility::validate_add_to_cart(). Ver
	 * gssb_b2b_fallback_exclude_from_public_queries().
	 */
	function gssb_b2b_fallback_validate_add_to_cart( $passed, $product_id ) {
		if ( 'yes' !== get_post_meta( $product_id, '_sb2b_restricted', true ) ) {
			return $passed;
		}

		wc_add_notice( __( 'Este producto no está disponible.', 'graffiti-shops-by-system-boys' ), 'error' );

		return false;
	}
}

if ( ! function_exists( 'gssb_catalog_fallback_exclude_from_public_queries' ) ) {
	/**
	 * Red de seguridad para cuando la licencia NO es Premium/Pro - mismo
	 * criterio que gssb_b2b_fallback_exclude_from_public_queries() de
	 * arriba, pero para los productos que creó el importador de Catalog
	 * Seed (meta `_scsd_imported`, ver SCSD_Importer::upsert_product()) en
	 * vez de los restringidos a B2B. Sin esta red, un producto importado
	 * mientras el cliente pagaba Premium/Pro quedaría disponible para
	 * siempre en cuanto cancelara, aunque el módulo (y su exigencia de
	 * licencia) siga presente - el importador solo BLOQUEA importar más,
	 * no oculta lo ya importado por su cuenta.
	 *
	 * Réplica reducida del mismo patrón, registrada desde el bootstrap
	 * principal solo cuando ! gssb_is_premium_active().
	 */
	function gssb_catalog_fallback_exclude_from_public_queries( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! ( is_shop() || is_product_taxonomy() || is_search() ) ) {
			return;
		}

		$meta_query   = (array) $query->get( 'meta_query' );
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_scsd_imported',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_scsd_imported',
				'value'   => 'yes',
				'compare' => '!=',
			),
		);

		$query->set( 'meta_query', $meta_query );
	}
}

if ( ! function_exists( 'gssb_catalog_fallback_block_direct_access' ) ) {
	/**
	 * Réplica reducida de gssb_b2b_fallback_block_direct_access() para
	 * productos importados (`_scsd_imported`) - solo `product`, a
	 * diferencia de la de B2B, porque esta marca nunca se pone en páginas.
	 * Ver gssb_catalog_fallback_exclude_from_public_queries().
	 */
	function gssb_catalog_fallback_block_direct_access() {
		if ( is_admin() || ! is_singular( 'product' ) ) {
			return;
		}

		if ( 'yes' !== get_post_meta( get_queried_object_id(), '_scsd_imported', true ) ) {
			return;
		}

		status_header( 404 );
		nocache_headers();

		wp_die(
			esc_html__( 'La página solicitada no existe.', 'graffiti-shops-by-system-boys' ),
			esc_html__( 'No encontrado', 'graffiti-shops-by-system-boys' ),
			array( 'response' => 404 )
		);
	}
}

if ( ! function_exists( 'gssb_catalog_fallback_validate_add_to_cart' ) ) {
	/**
	 * Réplica reducida de gssb_b2b_fallback_validate_add_to_cart() para
	 * productos importados. Ver
	 * gssb_catalog_fallback_exclude_from_public_queries().
	 */
	function gssb_catalog_fallback_validate_add_to_cart( $passed, $product_id ) {
		if ( 'yes' !== get_post_meta( $product_id, '_scsd_imported', true ) ) {
			return $passed;
		}

		wc_add_notice( __( 'Este producto no está disponible.', 'graffiti-shops-by-system-boys' ), 'error' );

		return false;
	}
}

if ( ! function_exists( 'gssb_catalog_fallback_filter_attribute_taxonomies' ) ) {
	/**
	 * Red de seguridad para los ATRIBUTOS GLOBALES (no solo los productos
	 * de arriba) - quita de golpe cualquier taxonomía creada por Catalog
	 * Seed (opción `scsd_imported_taxonomies`, ver
	 * SCSD_Importer::register_missing_taxonomy()) del resultado de
	 * wc_get_attribute_taxonomies(). Como esa función es la que usa tanto
	 * la propia pantalla de WordPress Productos → Atributos
	 * (WC_Admin_Attributes::output()) como el desplegable de "añadir
	 * atributo" al editar un producto y los puntos de lectura de
	 * variation-swatches, un único filtro los oculta de todos esos sitios
	 * a la vez - sin esto, un cliente sin Premium/Pro podría seguir
	 * asignando gratis a un producto nuevo toda la biblioteca de
	 * atributos/colores que vino del catálogo de pago.
	 *
	 * Solo oculta - no borra nada (ver gssb_catalog_cleanup_unlicensed_products()
	 * para el borrado real, vía el cron diario).
	 */
	function gssb_catalog_fallback_filter_attribute_taxonomies( $attribute_taxonomies ) {
		$imported = get_option( 'scsd_imported_taxonomies', array() );

		if ( empty( $imported ) ) {
			return $attribute_taxonomies;
		}

		return array_filter(
			$attribute_taxonomies,
			function ( $attribute ) use ( $imported ) {
				return ! in_array( $attribute->attribute_name, $imported, true );
			}
		);
	}
}

if ( ! function_exists( 'gssb_catalog_seed_wipe_product' ) ) {
	/**
	 * Borra de verdad los datos del catálogo importado de un producto
	 * concreto y lo deja en borrador - a diferencia de las funciones
	 * `gssb_catalog_fallback_*` de arriba (que solo ocultan de cara al
	 * público, sin tocar la base de datos), esto es el golpe permanente:
	 * sin atributos/variaciones ni precio/stock, el producto no es
	 * utilizable aunque alguien burle el ocultamiento.
	 *
	 * Variable: se borran TODAS sus variaciones (`wp_delete_post` con
	 * force=true, no a la papelera - igual que hace
	 * find_active_product_id_by_sku() al tratar la papelera como "SKU
	 * libre", dejarlas en la papelera habría bloqueado la reimportación) y
	 * se vacía el array de atributos del producto. Simple: se vacía el
	 * precio/stock del propio producto (no hay variación que lo contenga).
	 *
	 * Deliberadamente NO se toca nombre/descripción/imágenes/categorías -
	 * decisión explícita del usuario para que SCSD_Importer::upsert_product()
	 * pueda reconstruir el catálogo solo al reimportar tras recuperar la
	 * licencia, sin necesitar ningún cambio en esa clase:
	 * add_missing_variations() ya sabe reconstruir desde cero un atributo
	 * sin valores o una variación que falte (ver su cabecera), y un
	 * producto simple vacío de precio/stock queda indistinguible de uno
	 * recién importado (el importador nunca pone precio/stock de fábrica,
	 * eso siempre lo rellena el cliente) - no hace falta ninguna lógica de
	 * "sanado" nueva en ningún caso.
	 */
	function gssb_catalog_seed_wipe_product( $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return;
		}

		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $variation_id ) {
				wp_delete_post( $variation_id, true );
			}

			$product->set_attributes( array() );
		} else {
			$product->set_regular_price( '' );
			$product->set_sale_price( '' );
			$product->set_manage_stock( false );
			$product->set_stock_quantity( null );
			$product->set_stock_status( 'outofstock' );
		}

		$product->set_status( 'draft' );
		$product->update_meta_data( '_scsd_wiped', 'yes' );
		$product->save();

		wc_delete_product_transients( $product_id );
	}
}

if ( ! function_exists( 'gssb_catalog_seed_wipe_attribute_taxonomy' ) ) {
	/**
	 * Borra de verdad un atributo global creado por Catalog Seed (opción
	 * `scsd_imported_taxonomies`, ver SCSD_Importer::register_missing_taxonomy())
	 * - o, si el cliente le añadió algún término propio después, solo los
	 * términos que sí vinieron del catálogo (`_scsd_imported` en su term
	 * meta, ver SCSD_Importer::ensure_attributes_and_terms()).
	 *
	 * El llamante (gssb_catalog_cleanup_unlicensed_products()) debe
	 * asegurarse de que la taxonomía esté registrada en ESTA petición antes
	 * de llamar aquí - con la red de seguridad de
	 * gssb_catalog_fallback_filter_attribute_taxonomies() activa (licencia
	 * no Premium/Pro, que es justo cuando se llama a esta función), la
	 * taxonomía nunca llega a registrarse por su cuenta durante el `init`
	 * normal.
	 *
	 * Devuelve true si no queda nada más que revisar para este slug
	 * (taxonomía borrada del todo, o ya no existía) - false si queda algo
	 * pendiente (caso mixto, día siguiente se vuelve a comprobar).
	 */
	function gssb_catalog_seed_wipe_attribute_taxonomy( $slug ) {
		$taxonomy = wc_attribute_taxonomy_name( $slug );

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return true;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return false;
		}

		$all_imported = true;

		foreach ( $terms as $term ) {
			if ( 'yes' !== get_term_meta( $term->term_id, '_scsd_imported', true ) ) {
				$all_imported = false;
				break;
			}
		}

		if ( $all_imported ) {
			// Caso normal: la taxonomía entera es nuestra (ningún término
			// ajeno) - wc_delete_attribute() ya borra el atributo Y todos
			// sus términos de una sola vez (función oficial de WooCommerce,
			// la misma que usa su propia pantalla de admin al borrar un
			// atributo a mano).
			$attribute_id = wc_attribute_taxonomy_id_by_name( $slug );

			if ( $attribute_id ) {
				wc_delete_attribute( $attribute_id );
			}

			return true;
		}

		// Caso mixto: el cliente añadió algún término propio a esta
		// taxonomía después de importarla - se deja la taxonomía y sus
		// términos ajenos intactos, solo se borran los nuestros uno a uno.
		foreach ( $terms as $term ) {
			if ( 'yes' === get_term_meta( $term->term_id, '_scsd_imported', true ) ) {
				wp_delete_term( $term->term_id, $taxonomy );
			}
		}

		return false;
	}
}

if ( ! function_exists( 'gssb_catalog_cleanup_unlicensed_products' ) ) {
	/**
	 * Callback de la tarea cron diaria `gssb_catalog_cleanup_cron`
	 * (programada desde el bootstrap principal, siempre - el propio
	 * callback decide si hay algo que hacer). Limpia con
	 * gssb_catalog_seed_wipe_product() cada producto marcado como
	 * importado (`_scsd_imported`) que todavía no se haya limpiado
	 * (`_scsd_wiped` todavía no puesta) - la segunda meta evita repetir el
	 * trabajo cada día sobre productos ya vacíos, y deja de tener efecto
	 * en cuanto una reimportación futura reconstruye el producto. Hace lo
	 * mismo con los atributos globales creados por el importador (opción
	 * `scsd_imported_taxonomies`), vía gssb_catalog_seed_wipe_attribute_taxonomy().
	 *
	 * Vuelve a comprobar la licencia aquí (y no solo al programar el
	 * cron) porque la tarea puede llevar programada desde hace tiempo y
	 * dispararse en cualquier momento - si para entonces el cliente ya
	 * ha vuelto a pagar, no debe borrar nada.
	 */
	function gssb_catalog_cleanup_unlicensed_products() {
		if ( gssb_is_premium_active() ) {
			return;
		}

		$product_ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array(
						'key'   => '_scsd_imported',
						'value' => 'yes',
					),
					array(
						'key'     => '_scsd_wiped',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		foreach ( $product_ids as $product_id ) {
			gssb_catalog_seed_wipe_product( $product_id );
		}

		$imported_taxonomies = get_option( 'scsd_imported_taxonomies', array() );

		if ( empty( $imported_taxonomies ) ) {
			return;
		}

		// La red de seguridad de gssb_catalog_fallback_filter_attribute_taxonomies()
		// está activa ahora mismo (solo se llega aquí sin Premium/Pro) y ya
		// ha impedido que WC_Post_Types::register_taxonomies() registre
		// estas taxonomías durante el `init` normal de esta petición -
		// quitamos el filtro y limpiamos la caché (mismo atajo que ya usa
		// SCSD_Importer::register_missing_taxonomy() para el mismo
		// problema) para poder ver/borrar el estado real.
		remove_filter( 'woocommerce_attribute_taxonomies', 'gssb_catalog_fallback_filter_attribute_taxonomies' );
		delete_transient( 'wc_attribute_taxonomies' );

		if ( class_exists( 'WC_Cache_Helper' ) ) {
			wp_cache_delete( WC_Cache_Helper::get_cache_prefix( 'woocommerce-attributes' ) . 'attributes', 'woocommerce-attributes' );
		}

		$remaining = array();

		foreach ( $imported_taxonomies as $slug ) {
			$taxonomy = wc_attribute_taxonomy_name( $slug );

			if ( ! taxonomy_exists( $taxonomy ) ) {
				register_taxonomy(
					$taxonomy,
					array( 'product' ),
					array(
						'hierarchical'          => false,
						'update_count_callback' => '_update_post_term_count',
						'show_ui'               => false,
						'query_var'             => false,
						'rewrite'               => false,
						'public'                => false,
						'capabilities'          => array(
							'manage_terms' => 'manage_product_terms',
							'edit_terms'   => 'edit_product_terms',
							'delete_terms' => 'delete_product_terms',
							'assign_terms' => 'assign_product_terms',
						),
					)
				);
			}

			if ( ! gssb_catalog_seed_wipe_attribute_taxonomy( $slug ) ) {
				$remaining[] = $slug;
			}
		}

		update_option( 'scsd_imported_taxonomies', $remaining, false );

		add_filter( 'woocommerce_attribute_taxonomies', 'gssb_catalog_fallback_filter_attribute_taxonomies' );
	}
}

if ( ! function_exists( 'gssb_pricing_role_label' ) ) {
	/**
	 * Nombre legible de un rol de precio para las cabeceras de columna de
	 * Stock Manager - usa el label guardado en el módulo de Roles si lo
	 * gestiona; si no (ej. añadido por fuera vía el filtro
	 * gssb_smgr_pricing_roles, o Roles/Pro no está activo - ver
	 * gssb_get_pricing_roles()), cae al slug capitalizado de siempre.
	 */
	function gssb_pricing_role_label( $role ) {
		$label = class_exists( 'SROLE_Plugin' ) ? SROLE_Plugin::get_label( $role ) : '';

		return '' !== $label ? $label : ucfirst( str_replace( '_', ' ', $role ) );
	}
}
