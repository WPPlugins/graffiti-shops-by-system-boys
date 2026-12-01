<?php
/**
 * Bulk variations grid template.
 *
 * Punto de enganche con Variation Swatches for WooCommerce: $color viene de
 * get_term_meta( $term->term_id, 'color', true ) más abajo. No renombrar esa
 * llamada sin actualizar también el plugin de swatches (fase 2/3).
 *
 * Colores de textura (fase posterior, sin número asignado): si el término
 * no tiene `color` pero sí `image` (mismo meta que Variation Swatches usa
 * para su swatch de imagen), la fila usa esa foto como fondo en vez de un
 * color plano - ver el cálculo de $row_style más abajo, junto a $color.
 */

defined( 'ABSPATH' ) || exit;

global $post;

// Punto de enganche con el módulo Box (fases 6 y 8, de pago - ver
// class_exists() de abajo): si el producto vende por caja (modo
// independiente o modo espejo de SBOX_Plugin), $box_units trae las
// unidades por caja para que el JS de la rejilla sepa de cuánto en cuánto
// sumar/restar en cada celda - en modo espejo cada fila/color es su propia
// "caja" (0 o múltiplo exacto de $box_units), así que el mismo mecanismo
// sirve sin cambios. No renombrar sin actualizar
// SBOX_Plugin::get_units_per_box().
//
// class_exists() antes de llamar: esta plantilla es del módulo gratis
// (bulk-variations) y Box/Pack Ahorro son de pago - en una instalación
// solo-gratis esas clases no existen, así que llamarlas sin comprobar
// antes reventaría con un fatal error en CUALQUIER página de producto
// variable. Mismo criterio ya usado en includes/helpers.php.
$box_units = class_exists( 'SBOX_Plugin' ) ? SBOX_Plugin::get_units_per_box( $post->ID ) : 0;

// Punto de enganche con el módulo Pack Ahorro (fase 7, de pago): si el
// producto es un pack de cantidad fija, $pack_units trae el total exacto
// que hay que sumar entre todas las variaciones elegidas. No renombrar sin
// actualizar SPACK_Plugin::get_pack_units().
$pack_units = class_exists( 'SPACK_Plugin' ) ? SPACK_Plugin::get_pack_units( $post->ID ) : 0;

// Fase 9: "unidades por caja" opcional de Pack Ahorro (concepto propio,
// nunca coexiste con $box_units - Box y Pack Ahorro no se pueden activar a
// la vez en el mismo producto, ver SPACK_Admin::save_meta_box()). Si está
// puesto, cada color del desglose se compra en múltiplos de esta cifra, así
// que reutiliza sin cambios el mismo mecanismo de paso/redondeo de
// bulk-variations.js que ya usa Box (ese JS es agnóstico de qué módulo
// puso el número en data-box-units).
$pack_units_per_box = class_exists( 'SPACK_Plugin' ) ? SPACK_Plugin::get_units_per_box( $post->ID ) : 0;

// Unidades por caja, sea cual sea el módulo que las puso (nunca coexisten,
// ver comentario de $pack_units_per_box arriba) - se usa más abajo para que
// cada fila hable en CAJAS en vez de en unidades sueltas (disponibilidad,
// máximo, precio de la fila): "X disponibles", el tope del +/-, y el precio
// mostrado son todos por caja, que es como el cliente realmente compra este
// producto y confunde menos. La cantidad real en unidades para el
// carrito/stock se reconstruye en servidor al enviar el formulario - ver
// SBBV_Plugin::process_matrix_submission() y
// SPACK_Plugin::intercept_matrix_submission().
$units_per_box_for_display = $box_units ? $box_units : $pack_units_per_box;

// Precio total del pack: el "Total" en vivo de la rejilla debe mostrar
// siempre esa cifra en vez de sumar precio × cantidad de cada fila -
// resuelto por rol de precio del cliente actual (si tiene uno con precio
// propio para este pack) para que la vista previa coincida con lo que de
// verdad se le va a cobrar - ver
// SPACK_Plugin::resolve_pack_price_for_current_user() y sbbvUpdateTotal()
// en bulk-variations.js.
//
// Sin class_exists() propio aquí: $pack_units ya es 0 cuando SPACK_Plugin
// no existe (ver más arriba), y PHP no evalúa el lado derecho de un
// ternario cuya condición es falsa - la llamada nunca llega a hacerse.
$pack_fixed_price = $pack_units ? SPACK_Plugin::resolve_pack_price_for_current_user( $post->ID ) : null;

// Si el envío anterior de esta MISMA rejilla ha fallado (sobre stock,
// múltiplo de caja incorrecto, total de Pack Ahorro incompleto...), esta
// plantilla se vuelve a pintar en la MISMA petición (SBBV_Plugin::process_matrix_submission()
// no redirige cuando falla) - se recupera lo que el cliente ya había
// escrito, por variación, para no obligarle a rellenar la rejilla entera
// otra vez. Solo si hubo error: en un envío con éxito sin redirección
// (ajuste "Ver carrito" en vez de "Ir al carrito"), la rejilla se deja
// vacía a propósito, el pedido ya se añadió.
//
// Se usa SBBV_Plugin::$last_submission_failed en vez de
// wc_notice_count('error') directamente: WooCommerce ya ha impreso y
// VACIADO la cola de avisos más arriba en la página (cerca del principio,
// vía woocommerce_before_single_product) para cuando se llega aquí -
// wc_notice_count() siempre daría 0 en este punto, hubiera fallado o no.
$submitted_quantities = array();

// phpcs:ignore WordPress.Security.NonceVerification.Missing -- el nonce real ('sbbv_nonce') ya se comprueba en SBBV_Plugin::process_matrix_submission() (wp_loaded, prioridad 99, antes de pintar esta plantilla); si falla, añade un aviso de error y no llega a procesar order_info. Esto solo re-rellena los campos del formulario con lo que el cliente ya había escrito tras un envío fallido - no añade nada al carrito ni escribe en ningún sitio.
if ( isset( $_POST['add-variations-to-cart'], $_POST['order_info'] ) && SBBV_Plugin::$last_submission_failed ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- mismo caso que arriba: solo lectura para re-rellenar el formulario; cada valor se sanea dentro del bucle (absint()/wc_clean()) antes de usarse.
	foreach ( (array) wp_unslash( $_POST['order_info'] ) as $submitted_item ) {
		if ( empty( $submitted_item['variation_id'] ) || ! isset( $submitted_item['quantity'] ) ) {
			continue;
		}

		$submitted_quantities[ absint( $submitted_item['variation_id'] ) ] = wc_clean( $submitted_item['quantity'] );
	}
}

$matrix_data = sbbv_create_matrix( $post->ID );

$matrix           = $matrix_data['matrix'];
$matrix_rows      = $matrix_data['matrix_rows'];
$matrix_columns   = $matrix_data['matrix_columns'];
$row_attribute    = $matrix_data['row_attribute'];
$column_attribute = $matrix_data['column_attribute'];
$has_multiple_columns = count( $matrix_columns ) > 1;

$row_index  = 0;
$cell_index = 0;

// Punto de enganche con el módulo Estilos de variaciones (SAPP_Plugin):
// $sapp_button_style_class sigue haciendo falta aquí para las clases CSS
// del HTML de abajo. El CSS en sí (SAPP_Plugin::generate_css()) ya NO se
// imprime en esta plantilla - se encola como inline style desde
// SBBV_Plugin::maybe_enqueue_assets() (hook template_redirect, antes de
// que wp_head() imprima los estilos encolados; aquí, dentro del body vía
// woocommerce_before_variations_form, ya sería tarde para
// wp_add_inline_style()).
$sapp_settings           = SAPP_Plugin::get_settings();
$sapp_button_style_class = false !== $sapp_settings ? SAPP_Plugin::get_button_style_class( $sapp_settings ) : '';
?>

<?php do_action( 'woocommerce_bv_before_add_to_cart_form' ); ?>

<?php
/**
 * data-box-units va en el div contenedor, no en el <form> - <form
 * id="wholesale_form"> queda anidado dentro del <form> nativo de
 * WooCommerce (woocommerce_before_variations_form se dispara dentro de
 * él), y los navegadores descartan la etiqueta <form> interior al no
 * permitirse formularios anidados, aunque su contenido siga
 * funcionando (se envía a través del formulario nativo exterior). Un
 * div normal no tiene ese problema.
 */
?>
<div id="matrix_form" class="<?php echo esc_attr( $sapp_button_style_class ); ?>" data-box-units="<?php echo esc_attr( $box_units ? $box_units : ( $pack_units_per_box ? $pack_units_per_box : 1 ) ); ?>" data-pack-units="<?php echo esc_attr( $pack_units ? $pack_units : 0 ); ?>" data-pack-units-per-box="<?php echo esc_attr( $pack_units_per_box ? $pack_units_per_box : 0 ); ?>"<?php echo null !== $pack_fixed_price ? ' data-pack-fixed-price="' . esc_attr( $pack_fixed_price ) . '"' : ''; ?>>
	<form id="wholesale_form" action="" class="bulk_variations_form cart matrix" method="post" enctype="multipart/form-data">
		<?php
		/**
		 * data-sapp-max-columns/data-sapp-direction: el TOPE real
		 * configurado en GraffShops → Estilos, para que sbbvFitColumns()
		 * (bulk-variations.js) siempre sepa de dónde partir al recalcular
		 * cuántas columnas caben - deliberadamente NO lee esto de la
		 * variable CSS --sapp-columns via getComputedStyle(), porque esa es
		 * la misma que el propio JS sobreescribe al ajustar; leer de ahí
		 * crearía un "trinquete" (cada ajuste se convertiría en el techo del
		 * siguiente, sin poder recuperar columnas nunca más al ensanchar la
		 * ventana). Sin ajustes guardados, por defecto 1 columna/horizontal
		 * - igual que el resto del contrato --sapp-*.
		 */
		$sapp_max_columns = false !== $sapp_settings ? SAPP_Plugin::get_max_columns( $sapp_settings ) : 1;
		$sapp_direction   = false !== $sapp_settings ? SAPP_Plugin::get_direction( $sapp_settings ) : 'horizontal';
		?>
		<div class="variation-row" data-sapp-max-columns="<?php echo esc_attr( $sapp_max_columns ); ?>" data-sapp-direction="<?php echo esc_attr( $sapp_direction ); ?>">
			<?php foreach ( $matrix as $row => $columns ) : ?>
				<?php
				$column_index = 0;
				$term         = get_term_by( 'slug', $matrix_rows[ $row_index ], $row_attribute );
				$color        = $term ? get_term_meta( $term->term_id, 'color', true ) : '';
				$row_class    = ( 0 === $row_index % 2 ? '' : 'alt' ) . ( wc_hex_is_light( $color ) ? ' variation-col-light' : '' );

				// Colores transparentes (pinturas translúcidas, ej. Montana
				// GOLD 400ml Transparent): se detectan por el nombre/slug
				// del propio ATRIBUTO (contiene "transp"), no por el
				// término - todo un producto de este tipo es transparente
				// por igual, no hay términos normales mezclados en el mismo
				// atributo. Se usa el nombre del atributo a propósito (a
				// diferencia del resto del plugin, que evita inferir por
				// nombre/posición, ver CLAUDE.md): es una convención propia
				// nuestra al elegir Attribute Name/Slug al generar los CSV
				// de importación de este catálogo, no un dato externo del
				// fabricante que pueda variar sin control - ver memoria del
				// catálogo de productos.
				$is_transparent = $color && false !== stripos( $row_attribute, 'transp' );

				// Colores de textura (efectos especiales que no se pueden
				// representar con un hex - óxido, cemento, metalizado...): el
				// término no tiene `color` pero sí `image` (mismo meta que ya
				// usa Variation Swatches para su swatch de imagen,
				// SVSW_Admin_Attributes::render_field_input()) - se usa esa
				// foto como fondo de la fila en vez de un color plano. Con
				// $color vacío, wc_hex_is_light() de arriba ya devuelve false
				// (brightness 0), así que estas filas NUNCA llevan
				// variation-col-light y el texto sale blanco por defecto (ver
				// .variation-line-label en el CSS) - por eso hace falta
				// oscurecer la imagen para que ese blanco se siga leyendo
				// bien. El degradado ya no cubre toda la fila (tapaba
				// demasiado la textura) - probada también una versión "solo
				// arriba" (linear-gradient(to bottom, rgba(0,0,0,.6) 0%,
				// rgba(0,0,0,0) 33%)) y descartada, el usuario prefirió
				// volver a esta: un tercio a cada lado (izquierda, donde
				// vive el nombre, y derecha, donde están el +/- y la
				// cantidad) se desvanece a transparente hacia el 33%,
				// dejando el tercio central de la foto limpio.
				if ( $is_transparent ) {
					// El color sólido ocupa la mitad superior y se
					// desvanece a transparente del todo en la mitad
					// inferior (mismo hex, alpha 0) - deja ver el fondo de
					// la página por debajo, comunicando de un vistazo que
					// es una pintura translúcida. El primer stop al 50%
					// (no 0%) es a propósito: probado a ojo en devtools, un
					// desvanecido desde arriba del todo se veía demasiado
					// transparente. sscanf() sin variables por referencia
					// devuelve un array con los 3 componentes ya en base 10.
					$rgb       = sscanf( ltrim( $color, '#' ), '%02x%02x%02x' );
					$row_style = sprintf(
						'background-image: linear-gradient(to bottom, %1$s 50%%, rgba(%2$d,%3$d,%4$d,0) 100%%);',
						esc_attr( $color ),
						$rgb[0],
						$rgb[1],
						$rgb[2]
					);
				} elseif ( $color ) {
					$row_style = 'background-color: ' . esc_attr( $color ) . ';';
				} else {
					$image_id  = $term ? absint( get_term_meta( $term->term_id, 'image', true ) ) : 0;
					$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
					$row_style = $image_url
						? 'background-image: linear-gradient(to right, rgba(0,0,0,.6) 0%, rgba(0,0,0,0) 33%), linear-gradient(to left, rgba(0,0,0,.6) 0%, rgba(0,0,0,0) 33%), url(' . esc_url( $image_url ) . '); background-size: cover; background-position: center;'
						: '';
				}
				?>
				<?php foreach ( $columns as $key => $field_data ) : ?>
					<?php $column_index++; ?>

					<?php if ( $field_data ) : ?>
						<?php
						$variation        = wc_get_product( $field_data['variation_id'] );
						$managing_stock   = $variation->get_manage_stock() ? '1' : '0';
						$stock_quantity   = $variation->get_stock_quantity();
						$available_amount = $units_per_box_for_display && $stock_quantity
							? (int) floor( $stock_quantity / $units_per_box_for_display )
							: $stock_quantity;
						$vmsg             = $stock_quantity
							/* translators: %s: number of items (or boxes, for Box/"Pack de cajas") left in stock. */
							? sprintf( __( '%s disponibles', 'graffiti-shops-by-system-boys' ), $available_amount )
							: __( 'No disponible actualmente', 'graffiti-shops-by-system-boys' );

						// Con Box o "Pack de cajas", el campo de cantidad de esta
						// fila cuenta CAJAS, no unidades sueltas (el cliente compra
						// así este producto, hacerle sumar unidades era confuso) -
						// el máximo de esta fila se ajusta igual para que
						// $vmsg/data-max hablen en cajas, igual que el +/- del JS
						// (que no necesita saber nada de cajas, solo suma/resta 1).
						// La cantidad real en unidades se reconstruye en servidor
						// al enviar el formulario - ver
						// SBBV_Plugin::process_matrix_submission() y
						// SPACK_Plugin::intercept_matrix_submission().
						//
						// El PRECIO es distinto: en Box, el precio nativo de la
						// variación YA es el precio de la caja completa (así lo
						// introduce el vendedor, no un precio por unidad) - no hay
						// que multiplicarlo. En Pack Ahorro con "Pack de cajas" sí
						// hace falta, porque ahí el precio nativo derivado
						// (SPACK_Admin::get_derived_price_set()) es un precio POR
						// UNIDAD (precio total del pack ÷ unidades totales), así
						// que hay que multiplicarlo por las unidades de la caja
						// para que "1 caja" en esta fila cobre lo que corresponde.
						$row_price = $pack_units_per_box
							? $variation->get_price() * $pack_units_per_box
							: $variation->get_price();

						// esc_html() en cada trozo ANTES de concatenar, no al final: el
						// separador ' &ndash; ' es una entidad HTML literal a propósito
						// (debe pintarse como guion, no como texto "&ndash;") - escapar
						// el resultado final la escaparía dos veces.
						$cell_label = esc_html( sbbv_get_title( $row_attribute, $matrix_rows[ $row_index ] ) );
						if ( $has_multiple_columns ) {
							$cell_label .= ' &ndash; ' . esc_html( sbbv_get_title( $column_attribute, $key ) );
						}
						?>
						<div class="variation-line <?php echo esc_attr( $row_class ); ?>" data-index="<?php echo esc_attr( $row_index ); ?>" style="<?php echo $row_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ya escapado al construir $row_style. ?>">
							<div class="variation-line-label"><?php echo $cell_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ya escapado al construir $cell_label (esc_html() en cada trozo antes de concatenar el separador &ndash;). ?></div>

							<div class="variation-line-stock">
								<?php if ( ! $variation->is_in_stock() ) : ?>
									<span class="input-out-of-stock"><?php esc_html_e( 'Agotado', 'graffiti-shops-by-system-boys' ); ?></span>
								<?php else : ?>
									<span class="stock-text-full"><?php echo esc_html( $vmsg ); ?></span>
									<span class="stock-text-short">
										<?php
										/* translators: %s: number of items (or boxes) left in stock. */
										echo esc_html( sprintf( __( '%s disp.', 'graffiti-shops-by-system-boys' ), $available_amount ) );
										?>
									</span>
								<?php endif; ?>
							</div>

							<div class="variation-input-group">
								<div class="input-group-prepend">
									<input type="button" value="-" class="minus" rel="<?php echo esc_attr( $row_index ); ?>">
								</div>
								<input
									data-manage-stock="<?php echo esc_attr( $managing_stock ); ?>"
									data-purchasable="<?php echo $variation->is_purchasable() ? '1' : '0'; ?>"
									data-instock="<?php echo $variation->is_in_stock() ? '1' : '0'; ?>"
									data-backorders="<?php echo $variation->backorders_allowed() ? '1' : '0'; ?>"
									data-max="<?php echo esc_attr( $available_amount ); ?>"
									data-price="<?php echo esc_attr( $row_price ); ?>"
									data-vmsg="<?php echo esc_attr( $vmsg ); ?>"
									title="<?php echo esc_attr( sbbv_get_price_text( $row_price ) ); ?>"
									id="qty_input_<?php echo esc_attr( $cell_index ); ?>"
									data-column="<?php echo esc_attr( $column_index ); ?>"
									class="number qty_input"
									type="text"
									name="order_info[<?php echo esc_attr( $cell_index ); ?>][quantity]"
									<?php if ( isset( $submitted_quantities[ $field_data['variation_id'] ] ) ) : ?>
										value="<?php echo esc_attr( $submitted_quantities[ $field_data['variation_id'] ] ); ?>"
									<?php endif; ?>
									<?php disabled( ! $variation->is_in_stock() ); ?>
								/>
								<div class="input-group-append">
									<input type="button" value="+" class="plus" rel="<?php echo esc_attr( $row_index ); ?>">
								</div>
							</div>

							<input type="hidden" name="order_info[<?php echo esc_attr( $cell_index ); ?>][variation_id]" value="<?php echo esc_attr( $field_data['variation_id'] ); ?>" />
							<input type="hidden" name="order_info[<?php echo esc_attr( $cell_index ); ?>][variation_data][attribute_<?php echo esc_attr( $column_attribute ); ?>]" value="<?php echo esc_attr( $key ); ?>" />
							<input type="hidden" name="order_info[<?php echo esc_attr( $cell_index ); ?>][variation_data][attribute_<?php echo esc_attr( $row_attribute ); ?>]" value="<?php echo esc_attr( $row ); ?>" />
						</div>
					<?php endif; ?>
					<?php $cell_index++; ?>
				<?php endforeach; ?>
				<?php $row_index++; ?>
			<?php endforeach; ?>
		</div>

		<div class="form-actions">
			<?php if ( $pack_units ) : ?>
				<div class="sbbv-pack-counter" id="spack-counter">
					<?php if ( $pack_units_per_box ) : ?>
						<?php
						printf(
							/* translators: 1: cajas seleccionadas, 2: cajas totales del pack, 3: unidades seleccionadas, 4: unidades totales del pack. */
							esc_html__( 'Pack Ahorro: %1$s / %2$d cajas (%3$s / %4$d unidades)', 'graffiti-shops-by-system-boys' ),
							'<span id="spack-counter-current-boxes">0</span>',
							(int) ( $pack_units / $pack_units_per_box ),
							'<span id="spack-counter-current">0</span>',
							(int) $pack_units
						);
						?>
					<?php else : ?>
						<?php
						printf(
							/* translators: 1: unidades seleccionadas, 2: unidades totales del pack. */
							esc_html__( 'Pack Ahorro: %1$s / %2$d unidades', 'graffiti-shops-by-system-boys' ),
							'<span id="spack-counter-current">0</span>',
							(int) $pack_units
						);
						?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="sbbv-cart-total">
				<?php esc_html_e( 'Total', 'graffiti-shops-by-system-boys' ); ?>
				<span id="sbbv-cart-total-amount"><?php echo esc_html( sbbv_get_price_text( 0 ) ); ?></span>
			</div>
			<?php if ( ! $pack_units ) : ?>
				<?php
				/**
				 * "N artículos seleccionados" (o "N cajas / N artículos
				 * seleccionados" si el producto vende por caja, en
				 * cualquiera de sus dos modos - ver SBOX_Plugin). Se omite
				 * si el producto es Pack Ahorro: ese modo ya tiene su
				 * propio contador (#spack-counter) con la misma
				 * información, mostrarla dos veces sería redundante.
				 */
				?>
				<div class="sbbv-items-counter" id="sbbv-items-counter"></div>
			<?php endif; ?>
			<?php do_action( 'woocommerce_bv_before_add_to_cart_button' ); ?>
			<?php
			// Reutiliza a propósito el filtro nativo 'single_add_to_cart_text'
			// de WooCommerce (no es un hook propio sin prefijo - estamos
			// LEYENDO su valor, no definiéndolo) para que cualquier tema/plugin
			// que ya personalice el texto del botón nativo de WooCommerce
			// también afecte a este botón de la rejilla, por consistencia.
			// Texto de respaldo propio en vez del dominio 'woocommerce': un
			// plugin no puede traducir bajo el dominio de otro.
			?>
			<button type="submit" id="sbbv-submit-button" class="single_add_to_cart_button button alt"><?php echo esc_html( apply_filters( 'single_add_to_cart_text', __( 'Add to cart', 'graffiti-shops-by-system-boys' ), 'variable' ) ); ?></button>
			<?php do_action( 'woocommerce_bv_after_add_to_cart_button' ); ?>
		</div>

		<div>
			<?php wp_nonce_field( 'sbbv_add_to_cart', 'sbbv_nonce' ); ?>
			<input type="hidden" name="add-variations-to-cart" value="true" />
			<input type="hidden" name="product_id" value="<?php echo esc_attr( $post->ID ); ?>" />
		</div>
	</form>
</div>

<?php do_action( 'woocommerce_bv_after_add_to_cart_form' ); ?>
