<?php
defined( 'ABSPATH' ) || exit;

class SVSW_Frontend {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'woocommerce_before_variations_form', array( $this, 'render_available_variations' ) );
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'get_swatch_html' ), 100, 2 );
		add_filter( 'svsw_swatch_html', array( $this, 'swatch_html' ), 10, 4 );
	}

	public function enqueue_scripts() {
		wp_enqueue_style( 'svs-frontend', SVSW_PLUGIN_URL . 'css/frontend.css', array(), SVSW_VERSION );
		wp_enqueue_script( 'svs-frontend', SVSW_PLUGIN_URL . 'js/frontend.js', array( 'jquery' ), SVSW_VERSION, true );
	}

	/**
	 * Replace WooCommerce's default variation dropdown with swatch markup.
	 * Hooked on woocommerce_dropdown_variation_attribute_options_html.
	 */
	public function get_swatch_html( $html, $args ) {
		$attr = svsw()->get_tax_attribute( $args['attribute'] );

		if ( empty( $attr ) || ! array_key_exists( $attr->attribute_type, svsw()->types ) ) {
			return $html;
		}

		if ( ! $args['product'] instanceof WC_Product_Variable || $this->is_disabled_variation_swatches( $args['product'] ) ) {
			return $html;
		}

		$options            = $args['options'];
		$product            = $args['product'];
		$attribute_tax_name = $args['attribute'];
		$class              = 'variation-selector variation-select-' . $attr->attribute_type;
		$swatches           = '';

		if ( empty( $options ) && ! empty( $attribute_tax_name ) ) {
			$attributes = $product->get_variation_attributes();
			$options    = isset( $attributes[ $attribute_tax_name ] ) ? $attributes[ $attribute_tax_name ] : array();
		}

		if ( ! empty( $options ) && taxonomy_exists( $attribute_tax_name ) ) {
			$terms = $this->get_product_variation_terms( $product, $attribute_tax_name, $options );

			foreach ( $terms as $term ) {
				$swatches .= apply_filters( 'svsw_swatch_html', '', $term, $attr->attribute_type, $args );
			}
		}

		if ( ! empty( $swatches ) ) {
			$class   .= ' hidden';
			$swatches = '<div class="svs-swatches" data-attribute_name="attribute_' . esc_attr( $attribute_tax_name ) . '">' . $swatches . '</div>';
			$html     = '<div class="' . esc_attr( $class ) . '">' . $html . '</div>' . $swatches;
		}

		return $html;
	}

	/**
	 * Terms of this attribute that are actually used by the product's
	 * variations, in the product's configured order. Cached for products
	 * with a large number of variations.
	 */
	private function get_product_variation_terms( $product, $attribute_tax_name, $options ) {
		if ( count( $product->get_children() ) > 100 ) {
			$cache_key = 'svsw_terms_' . $product->get_id() . '_' . $attribute_tax_name;
			$terms     = wp_cache_get( $cache_key );

			if ( false === $terms ) {
				$terms = wc_get_product_terms( $product->get_id(), $attribute_tax_name, array( 'fields' => 'all' ) );
				wp_cache_set( $cache_key, $terms, '', HOUR_IN_SECONDS );
			}
		} else {
			$terms = wc_get_product_terms( $product->get_id(), $attribute_tax_name, array( 'fields' => 'all' ) );
		}

		return array_filter(
			$terms,
			function ( $term ) use ( $options ) {
				return in_array( $term->slug, $options, true );
			}
		);
	}

	/**
	 * Render a single swatch. Hooked on svsw_swatch_html.
	 */
	public function swatch_html( $html, $term, $type, $args ) {
		$selected = sanitize_title( $args['selected'] ) === $term->slug ? 'selected' : '';
		$name     = esc_html( apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $args['attribute'], $args['product'] ) );
		$class    = 'swatch-type-' . $type;

		switch ( $type ) {
			case 'color':
				$color = get_term_meta( $term->term_id, 'color', true );
				$html  = sprintf(
					'<div class="swatch-item-wrapper"><div class="swatch swatch-shape-circle %1$s swatch-color swatch-%2$s %3$s" style="background:%4$s;" data-value="%2$s" title="%5$s"><span class="text">%6$s</span></div></div>',
					esc_attr( $class ),
					esc_attr( $term->slug ),
					$selected,
					esc_attr( $color ),
					esc_attr( $name ),
					$name
				);
				break;

			case 'image':
				$attach_id = get_term_meta( $term->term_id, 'image', true );
				$image_url = $attach_id ? wp_get_attachment_image_url( $attach_id, 'large' ) : wc_placeholder_img_src( 'large' );
				$html      = sprintf(
					'<div class="swatch-item-wrapper"><div class="swatch swatch-shape-circle %1$s swatch-image swatch-%2$s %3$s" data-value="%2$s" style="background-image:url(%4$s);" title="%5$s"></div></div>',
					esc_attr( $class ),
					esc_attr( $term->slug ),
					$selected,
					esc_url( $image_url ),
					esc_attr( $name )
				);
				break;

			case 'label':
			default:
				$label = get_term_meta( $term->term_id, 'label', true );
				$label = $label ? $label : $name;
				$html  = sprintf(
					'<div class="swatch-item-wrapper"><div class="swatch %1$s swatch-label swatch-%2$s %3$s" data-value="%2$s"><span class="text">%4$s</span></div></div>',
					esc_attr( $class ),
					esc_attr( $term->slug ),
					$selected,
					esc_html( $label )
				);
				break;
		}

		return apply_filters( 'svsw_swatch_item_html', $html, $term, $type, $selected, $name );
	}

	private function is_disabled_variation_swatches( $product ) {
		return 'yes' === get_post_meta( $product->get_id(), '_svsw_disabled', true );
	}

	/**
	 * Dump the product's variation data into a hidden element so the
	 * frontend JS can grey out swatches without an AJAX round-trip.
	 * For products with many variations (200+ colors is common here),
	 * a lighter "smart" payload is built and cached instead of WooCommerce's
	 * full per-variation dataset.
	 */
	public function render_available_variations() {
		global $product;

		if ( ! $product instanceof WC_Product_Variable ) {
			return;
		}

		$threshold         = apply_filters( 'svsw_large_product_threshold', 100, $product );
		$skip_out_of_stock = 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' );

		if ( count( $product->get_children() ) > $threshold ) {
			$cache_key  = 'svsw_variations_' . $product->get_id() . '_' . (int) $skip_out_of_stock;
			$variations = get_transient( $cache_key );

			if ( false === $variations ) {
				$variations = $this->get_smart_variations( $product, $skip_out_of_stock );
				set_transient( $cache_key, $variations, 30 * MINUTE_IN_SECONDS );
			}
		} else {
			$variations = $this->get_full_variations( $product, $skip_out_of_stock );
		}

		if ( empty( $variations ) ) {
			return;
		}

		$variations_json = wp_json_encode( $variations );
		$variations_attr = function_exists( 'wc_esc_json' ) ? wc_esc_json( $variations_json ) : _wp_specialchars( $variations_json, ENT_QUOTES, 'UTF-8', true );
		?>
		<div class="svs-placeholder-element hidden svs-available-product-variation" data-product_variations="<?php echo $variations_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $variations_attr ya pasó por wc_esc_json() (o _wp_specialchars() como fallback) justo arriba, el mismo patrón que usa el propio WooCommerce para JSON embebido en un atributo HTML. ?>"></div>
		<?php
	}

	private function get_full_variations( $product, $skip_out_of_stock ) {
		$available_variations = array();

		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( ! $variation || ! $variation->exists() || ( $skip_out_of_stock && ! $variation->is_in_stock() ) ) {
				continue;
			}

			if ( apply_filters( 'woocommerce_hide_invisible_variations', true, $product->get_id(), $variation ) && ! $variation->variation_is_visible() ) {
				continue;
			}

			$available_variations[] = $product->get_available_variation( $variation_id );
		}

		return array_values( array_filter( $available_variations ) );
	}

	private function get_smart_variations( $product, $skip_out_of_stock ) {
		$variation_ids = $product->get_children();

		if ( empty( $variation_ids ) ) {
			return array();
		}

		if ( is_callable( '_prime_post_caches' ) ) {
			_prime_post_caches( $variation_ids );
		}

		$smart_variations = array();

		foreach ( $variation_ids as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( ! $variation || ! $variation->exists() || ( $skip_out_of_stock && ! $variation->is_in_stock() ) ) {
				continue;
			}

			if ( apply_filters( 'woocommerce_hide_invisible_variations', true, $product->get_id(), $variation ) && ! $variation->variation_is_visible() ) {
				continue;
			}

			$smart_variations[] = $this->create_minimal_variation_data( $variation, $product );
		}

		return array_values( array_filter( $smart_variations ) );
	}

	/**
	 * A trimmed-down version of WC_Product_Variable::get_available_variation()
	 * with only the fields the frontend JS actually reads, for products where
	 * building the full dataset for every variation would be wasteful.
	 */
	private function create_minimal_variation_data( $variation, $parent_product ) {
		$stock_qty = $variation->managing_stock() ? $variation->get_stock_quantity() : '';

		return apply_filters(
			'woocommerce_available_variation',
			array(
				'attributes'            => $variation->get_variation_attributes(),
				'availability_html'     => wc_get_stock_html( $variation ),
				'backorders_allowed'    => $variation->backorders_allowed(),
				'display_price'         => wc_get_price_to_display( $variation ),
				'display_regular_price' => wc_get_price_to_display( $variation, array( 'price' => $variation->get_regular_price() ) ),
				'image'                 => $this->get_variation_image_data( $variation, $parent_product ),
				'image_id'              => $variation->get_image_id(),
				'is_in_stock'           => $variation->is_in_stock(),
				'is_purchasable'        => $variation->is_purchasable(),
				'is_virtual'            => $variation->is_virtual(),
				'max_qty'               => $stock_qty > 0 ? $stock_qty : '',
				'min_qty'               => $variation->get_min_purchase_quantity(),
				'price_html'            => $variation->get_price_html(),
				'sku'                   => $variation->get_sku(),
				'variation_id'          => $variation->get_id(),
				'variation_is_active'   => $variation->variation_is_active(),
				'variation_is_visible'  => $variation->variation_is_visible(),
			),
			$parent_product,
			$variation
		);
	}

	private function get_variation_image_data( $variation, $parent_product ) {
		$variation_image_id = $variation->get_image_id();

		if ( ! $variation_image_id || $variation_image_id === $parent_product->get_image_id() ) {
			return array( 'src' => '' );
		}

		$single = wp_get_attachment_image_src( $variation_image_id, 'woocommerce_single' );
		$full   = wp_get_attachment_image_src( $variation_image_id, 'full' );

		return array(
			'src'        => $single ? $single[0] : '',
			'src_w'      => $single ? $single[1] : 0,
			'src_h'      => $single ? $single[2] : 0,
			'srcset'     => wp_get_attachment_image_srcset( $variation_image_id, 'woocommerce_single' ),
			'sizes'      => wp_get_attachment_image_sizes( $variation_image_id, 'woocommerce_single' ),
			'title'      => get_the_title( $variation_image_id ),
			'alt'        => get_post_meta( $variation_image_id, '_wp_attachment_image_alt', true ),
			'caption'    => wp_get_attachment_caption( $variation_image_id ),
			'full_src'   => $full ? $full[0] : '',
			'full_src_w' => $full ? $full[1] : 0,
			'full_src_h' => $full ? $full[2] : 0,
		);
	}
}
