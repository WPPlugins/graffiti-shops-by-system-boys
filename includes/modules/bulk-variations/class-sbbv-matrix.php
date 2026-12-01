<?php
defined( 'ABSPATH' ) || exit;

/**
 * Finds the variation that matches a given row/column combination in the grid.
 */
class SBBV_Matrix_Filter {

	private $available_variations;
	public $matched = array();
	public $row_attribute_name;
	public $column_attribute_name;

	public function __construct( $row_attribute_name, $column_attribute_name, $available_variations ) {
		$this->row_attribute_name    = $row_attribute_name;
		$this->column_attribute_name = $column_attribute_name;
		$this->available_variations  = $available_variations;
	}

	public function get_matches( $row_value, $column_value ) {
		$this->matched = array(
			0 => false,
			1 => false,
			2 => false,
		);

		foreach ( $this->available_variations as $variation ) {
			if ( $variation['attributes'][ $this->row_attribute_name ] == $row_value && $variation['attributes'][ $this->column_attribute_name ] == $column_value ) {
				$this->matched[0] = $variation;
			}

			if ( $variation['attributes'][ $this->row_attribute_name ] == $row_value && empty( $variation['attributes'][ $this->column_attribute_name ] ) ) {
				$this->matched[1] = $variation;
			}

			if ( $variation['attributes'][ $this->column_attribute_name ] == $column_value && empty( $variation['attributes'][ $this->row_attribute_name ] ) ) {
				$this->matched[1] = $variation;
			}

			if ( empty( $variation['attributes'][ $this->row_attribute_name ] ) && empty( $variation['attributes'][ $this->column_attribute_name ] ) ) {
				$this->matched[2] = $variation;
			}
		}

		$matches = array_filter( $this->matched );

		return array_shift( $matches );
	}
}

/**
 * Builds the row/column matrix data for a variable product.
 */
function sbbv_create_matrix( $post_id ) {
	$product = wc_get_product( $post_id );

	$attributes = $product->get_attributes();

	$row_attribute    = get_post_meta( $post_id, '_bv_y', true );
	$column_attribute = get_post_meta( $post_id, '_bv_x', true );

	$variation_attributes = $product->get_variation_attributes();

	$axis_values = array();

	foreach ( array( $row_attribute, $column_attribute ) as $axis_attribute ) {
		if ( isset( $attributes[ $axis_attribute ] ) && $attributes[ $axis_attribute ]->is_taxonomy() ) {
			$terms = wc_get_product_terms( $post_id, $axis_attribute, array( 'fields' => 'all' ) );

			foreach ( $terms as $term ) {
				if ( in_array( $term->slug, $variation_attributes[ $axis_attribute ], true ) ) {
					$axis_values[ $axis_attribute ][] = $term->slug;
				}
			}
		} else {
			$axis_values[ $axis_attribute ] = $variation_attributes[ $axis_attribute ];
		}
	}

	// Un producto sin atributos de variación (ej. recién vaciado por la
	// limpieza de licencia de Catalog Seed) deja $axis_values[...] sin
	// definir o vacío para alguno de los dos ejes - sin esta guarda,
	// array_values( null ) más abajo era un TypeError fatal.
	if ( empty( $axis_values[ $row_attribute ] ) || empty( $axis_values[ $column_attribute ] ) ) {
		return array(
			'row_attribute'    => sanitize_title( $row_attribute ),
			'column_attribute' => sanitize_title( $column_attribute ),
			'matrix_columns'   => array(),
			'matrix_rows'      => array(),
			'matrix'           => array(),
		);
	}

	$grid = array();
	foreach ( $axis_values[ $row_attribute ] as $row_value ) {
		foreach ( $axis_values[ $column_attribute ] as $column_value ) {
			$grid[ $row_value ][ $column_value ] = null;
		}
	}

	// get_available_variations() always returns sanitized attribute keys/values.
	$row_taxonomy    = sanitize_title( $row_attribute );
	$column_taxonomy = sanitize_title( $column_attribute );

	$available_variations = $product->get_available_variations();
	$filter                = new SBBV_Matrix_Filter( 'attribute_' . $row_taxonomy, 'attribute_' . $column_taxonomy, $available_variations );

	foreach ( $grid as $row_value => &$columns ) {
		foreach ( $columns as $column_value => &$variation_match ) {
			$variation_match = $filter->get_matches( $row_value, $column_value );
		}
	}
	unset( $columns, $variation_match );

	return array(
		'row_attribute'    => $row_taxonomy,
		'column_attribute' => $column_taxonomy,
		'matrix_columns'   => array_values( $axis_values[ $column_attribute ] ),
		'matrix_rows'      => array_values( $axis_values[ $row_attribute ] ),
		'matrix'           => $grid,
	);
}

/**
 * Resolves the human-readable label for a row/column attribute value.
 */
function sbbv_get_title( $taxonomy, $value ) {
	global $product;

	$attributes = $product->get_attributes();
	$result     = $value;

	if ( isset( $attributes[ $taxonomy ] ) ) {
		if ( $attributes[ $taxonomy ]->is_taxonomy() ) {
			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );
				if ( $term ) {
					$result = $term->name;
				}
			} else {
				$result = ucwords( $value );
			}
		} else {
			foreach ( $attributes[ $taxonomy ]->get_options() as $option ) {
				if ( sanitize_title( $option ) === $value ) {
					$value = $option;
					break;
				}
			}
			$result = $value;
		}
	}

	return esc_html( apply_filters( 'woocommerce_bulk_variations_get_title', $result, $taxonomy, $value ) );
}

/**
 * Plain-text formatted price, suitable for use inside an HTML attribute.
 */
function sbbv_get_price_text( $price ) {
	return wp_strip_all_tags( wc_price( $price ) );
}

function sbbv_add_to_cart_message( $count ) {
	if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
		$return_to = wp_get_referer() ? wp_get_referer() : home_url();

		$message = sprintf(
			'<a href="%s" class="button">%s</a> %s',
			esc_url( $return_to ),
			esc_html__( 'Seguir comprando →', 'graffiti-shops-by-system-boys' ),
			sprintf(
				/* translators: %s: número de productos añadidos al carrito. */
				esc_html__( '%s productos añadidos al carrito correctamente.', 'graffiti-shops-by-system-boys' ),
				$count
			)
		);
	} else {
		$message = sprintf(
			'<a href="%s" class="button">%s</a> %s',
			esc_url( get_permalink( wc_get_page_id( 'cart' ) ) ),
			// Texto propio en vez de reutilizar el dominio 'woocommerce': un
			// plugin no puede traducir bajo el dominio de otro, aunque el
			// texto en inglés sea idéntico al que ya usa WooCommerce.
			esc_html__( 'View Cart →', 'graffiti-shops-by-system-boys' ),
			sprintf(
				/* translators: %s: número de productos añadidos al carrito. */
				esc_html__( '%s productos añadidos al carrito correctamente.', 'graffiti-shops-by-system-boys' ),
				$count
			)
		);
	}

	wc_add_notice( apply_filters( 'woocommerce_bv_add_to_cart_message', $message ) );
}
