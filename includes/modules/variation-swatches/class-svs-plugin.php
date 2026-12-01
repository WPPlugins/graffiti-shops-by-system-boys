<?php
defined( 'ABSPATH' ) || exit;

class SVSW_Plugin {

	protected static $instance = null;

	public $types = array();

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->types = array(
			'color' => esc_html__( 'Color', 'graffiti-shops-by-system-boys' ),
			'image' => esc_html__( 'Imagen', 'graffiti-shops-by-system-boys' ),
			'label' => esc_html__( 'Etiqueta', 'graffiti-shops-by-system-boys' ),
		);

		add_filter( 'product_attributes_type_selector', array( $this, 'add_attribute_types' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'clear_product_cache' ) );
		add_action( 'woocommerce_save_product_variation', array( $this, 'clear_product_cache' ) );
	}

	public function add_attribute_types( array $types ) {
		return array_merge( $types, $this->types );
	}

	public function clear_product_cache( $product_id ) {
		delete_transient( 'svsw_variations_' . $product_id . '_0' );
		delete_transient( 'svsw_variations_' . $product_id . '_1' );
	}

	/**
	 * Look up a global attribute's row (including its configured swatch type)
	 * from a taxonomy name such as "pa_color".
	 */
	public function get_tax_attribute( $taxonomy ) {
		$attr_name = 0 === strpos( $taxonomy, 'pa_' ) ? substr( $taxonomy, 3 ) : $taxonomy;

		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			if ( $attribute->attribute_name === $attr_name ) {
				return $attribute;
			}
		}

		return null;
	}
}

function svsw() {
	return SVSW_Plugin::instance();
}
