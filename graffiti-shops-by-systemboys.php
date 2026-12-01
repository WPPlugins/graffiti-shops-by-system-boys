<?php

/**
 * Plugin Name: Graffiti Shops by System Boys
 * Plugin URI: https://systemboys.net/graffshops/
 * Description: Rejilla de variaciones en una sola pasada y swatches de color/imagen/etiqueta para tiendas WooCommerce de pintura en spray.
 * Version: 1.1.21
 * Author: System Boys
 * Author URI: https://systemboys.net
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * Text Domain: graffiti-shops-by-system-boys
 *
 * Plugin modular: cada funcionalidad vive en su propia carpeta bajo
 * includes/modules/, con su propio prefijo de clases/funciones para evitar
 * colisiones entre módulos.
 *
 */
defined( 'ABSPATH' ) || exit;
/**
 * Mecanismo estándar de Freemius para desactivar automáticamente la versión
 * gratuita cuando se activa la de pago (o viceversa) si un cliente llega a
 * tener las dos instaladas a la vez como carpetas de plugin separadas: el
 * archivo que se carga SEGUNDO encuentra que gssb_fs() ya existe (lo creó
 * el primero) y se limita a registrar su propio __FILE__ con
 * set_basename(), sin volver a definir nada de la lógica del plugin de
 * abajo - evita cargar dos veces los mismos hooks/clases. En una
 * instalación normal (un solo plugin activo, este) esta rama nunca se toma
 * y todo funciona exactamente igual que antes.
 */
if ( function_exists( 'gssb_fs' ) ) {
    gssb_fs()->set_basename( false, __FILE__ );
} else {
    /**
     * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE
     * `function_exists` CALL ABOVE TO PROPERLY WORK.
     */
    if ( !function_exists( 'gssb_fs' ) ) {
        // Create a helper function for easy SDK access.
        function gssb_fs() {
            global $gssb_fs;
            if ( !isset( $gssb_fs ) ) {
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';
                $gssb_fs = fs_dynamic_init( array(
                    'id'               => '40399',
                    'slug'             => 'graffiti-shops-by-system-boys',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_4f1f6c2d4c3c58884eb5a0b48a412',
                    'is_premium'       => false,
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'is_org_compliant' => true,
                    'trial'            => array(
                        'days'               => 14,
                        'is_require_payment' => false,
                    ),
                    'menu'             => array(
                        'slug'    => 'gssb-graffshops',
                        'support' => false,
                    ),
                    'is_live'          => true,
                ) );
            }
            return $gssb_fs;
        }

        // Init Freemius.
        gssb_fs();
        // Signal that SDK was initiated.
        do_action( 'gssb_fs_loaded' );
    }
    define( 'GSSB_VERSION', '1.1.21' );
    define( 'GSSB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
    define( 'GSSB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
    // Módulo: Bulk Variations.
    define( 'SBBV_VERSION', GSSB_VERSION );
    define( 'SBBV_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/bulk-variations/' );
    define( 'SBBV_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/bulk-variations/' );
    // Módulo: Variation Swatches.
    define( 'SVSW_VERSION', GSSB_VERSION );
    define( 'SVSW_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/variation-swatches/' );
    define( 'SVSW_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/variation-swatches/' );
    // Módulo: Stock Manager.
    define( 'GSSB_SMGR_VERSION', GSSB_VERSION );
    define( 'GSSB_SMGR_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/stock-manager/' );
    define( 'GSSB_SMGR_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/stock-manager/' );
    // Módulo: Catalog Seed (precarga de productos/atributos de fábrica).
    define( 'SCSD_VERSION', GSSB_VERSION );
    define( 'SCSD_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/catalog-seed/' );
    define( 'SCSD_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/catalog-seed/' );
    define( 'SCSD_IMAGES_DIR', GSSB_PLUGIN_DIR . 'assets/catalog-seed/images/' );
    // Módulo: Box (venta por caja).
    define( 'SBOX_VERSION', GSSB_VERSION );
    define( 'SBOX_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/box/' );
    define( 'SBOX_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/box/' );
    // Módulo: Pack Ahorro (cantidad total fija combinando variaciones).
    define( 'SPACK_VERSION', GSSB_VERSION );
    define( 'SPACK_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/pack/' );
    define( 'SPACK_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/pack/' );
    // Módulo: Pack Fijo (composición fija predefinida, puede combinar
    // componentes de productos distintos, precio único de conjunto).
    define( 'GSSB_SFPK_VERSION', GSSB_VERSION );
    define( 'GSSB_SFPK_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/fixed-pack/' );
    define( 'GSSB_SFPK_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/fixed-pack/' );
    // Módulo: Roles de negocio (crear roles de WordPress reales, marcarlos
    // como "de precio" y/o "de acceso B2B").
    define( 'SROLE_VERSION', GSSB_VERSION );
    define( 'SROLE_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/roles/' );
    define( 'SROLE_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/roles/' );
    // Módulo: B2B (productos/páginas visibles solo para clientes con un rol
    // marcado como "de acceso B2B" en el módulo de Roles).
    define( 'GSSB_B2B_VERSION', GSSB_VERSION );
    define( 'GSSB_B2B_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/b2b/' );
    define( 'GSSB_B2B_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/b2b/' );
    // Módulo: Estilos de variaciones (tipografía/tamaño/borde/columnas de la
    // rejilla Bulk Variations y los swatches, con vista previa en directo).
    define( 'SAPP_VERSION', GSSB_VERSION );
    define( 'SAPP_PLUGIN_DIR', GSSB_PLUGIN_DIR . 'includes/modules/appearance/' );
    define( 'SAPP_PLUGIN_URL', GSSB_PLUGIN_URL . 'assets/appearance/' );
    // Slug del menú de administración compartido "GraffShops". Los módulos con
    // pantalla propia añaden su submenú aquí (ver class-smgr-admin.php).
    define( 'GSSB_ADMIN_MENU_SLUG', 'gssb-graffshops' );
    // Se registra ya, a nivel de archivo, y no dentro de gssb_init() (que corre
    // en plugins_loaded prioridad 20): WooCommerce Blocks dispara
    // 'woocommerce_blocks_loaded' desde su propio plugins_loaded prioridad 10,
    // así que para cuando gssb_init() se ejecuta ese hook ya ha saltado y
    // cualquier add_action() hecho dentro llegaría tarde y nunca se
    // ejecutaría. Todos los archivos de plugins activos (incluido este) ya se
    // han cargado antes de que se dispare cualquier hook, así que registrar
    // esto aquí sí llega a tiempo. Ver SPACK_Plugin::enqueue_cart_item_price_script()
    // para el porqué de esta marca (aclarar el precio "por unidad" en el
    // bloque Cart/Checkout).
    add_action( 'woocommerce_blocks_loaded', 'gssb_register_pack_store_api_extension_data' );
    function gssb_register_pack_store_api_extension_data() {
        if ( !function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
            return;
        }
        woocommerce_store_api_register_endpoint_data( array(
            'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema::IDENTIFIER,
            'namespace'       => 'spack',
            'data_callback'   => function ( $cart_item ) {
                return array(
                    'is_pack' => !empty( $cart_item['spack_breakdown'] ),
                );
            },
            'schema_callback' => function () {
                return array(
                    'is_pack' => array(
                        'description' => __( 'Si esta línea del carrito es un desglose de Pack Ahorro.', 'graffiti-shops-by-system-boys' ),
                        'type'        => 'boolean',
                        'readonly'    => true,
                    ),
                );
            },
            'schema_type'     => ARRAY_A,
        ) );
    }

    /**
     * Los 6 módulos de pago (stock-manager, box, pack, fixed-pack, roles, b2b)
     * y el importador de Catalog Seed viven en el plan Premium o superior;
     * Roles y B2B, en cambio, son exclusivos del plan Pro (el más alto) - ver
     * los 3 planes configurados en el dashboard de Freemius. GSSB_FORCE_FREE_MODE
     * (guarda de prueba de la Fase 5 del plan de lanzamiento, activable a mano
     * en wp-config.php) fuerza el comportamiento solo-gratis sin depender de
     * tener una licencia/trial real activa en Local.
     */
    function gssb_is_premium_active() {
        if ( defined( 'GSSB_FORCE_FREE_MODE' ) && GSSB_FORCE_FREE_MODE ) {
            return false;
        }
        return gssb_fs()->can_use_premium_code__premium_only();
    }

    /**
     * $exact = true: solo el plan Pro, no "Pro o superior" (no hay nada por
     * encima). Ver cabecera de gssb_is_premium_active().
     */
    function gssb_is_pro_active() {
        return gssb_is_premium_active() && gssb_fs()->is_plan( 'pro', true );
    }

    add_action( 'plugins_loaded', 'gssb_init', 20 );
    function gssb_init() {
        if ( !class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', 'gssb_missing_woocommerce_notice' );
            return;
        }
        require_once GSSB_PLUGIN_DIR . 'includes/helpers.php';
        // Tarea diaria que borra de verdad (no solo oculta) los
        // atributos/variaciones de los productos importados con Catalog
        // Seed mientras la licencia no sea Premium/Pro - ver cabecera de
        // gssb_catalog_cleanup_unlicensed_products() en helpers.php. Se
        // programa siempre (barata, `wp_next_scheduled()` no hace consulta
        // extra) - es el propio callback quien decide cada vez si hay algo
        // que limpiar.
        if ( !wp_next_scheduled( 'gssb_catalog_cleanup_cron' ) ) {
            wp_schedule_event( time(), 'daily', 'gssb_catalog_cleanup_cron' );
        }
        add_action( 'gssb_catalog_cleanup_cron', 'gssb_catalog_cleanup_unlicensed_products' );
        if ( is_admin() ) {
            require_once GSSB_PLUGIN_DIR . 'includes/class-gsb-admin-menu.php';
            new GSSB_Admin_Menu();
            // Metabox lateral único que agrupa Box/Pack Ahorro/Pack Fijo/Acceso
            // B2B (antes 4 metaboxes sueltos que el cliente podía desordenar sin
            // querer) - solo pinta, cada módulo conserva su propio guardado.
            require_once GSSB_PLUGIN_DIR . 'includes/class-gsb-product-options-metabox.php';
            new GSSB_Product_Options_Metabox();
        }
        gssb_load_roles_module();
        gssb_load_b2b_module();
        // Sin el módulo B2B (plan Pro) activo, nadie puede tener acceso B2B -
        // cualquier producto/página/elemento de menú ya marcado como
        // restringido debe seguir oculto/bloqueado para todos, no volverse
        // visible/comprable por quedarse sin el código que lo restringe. Ver
        // cabecera de gssb_b2b_fallback_exclude_from_public_queries() en
        // helpers.php.
        if ( !gssb_is_pro_active() ) {
            add_action( 'pre_get_posts', 'gssb_b2b_fallback_exclude_from_public_queries' );
            add_action( 'template_redirect', 'gssb_b2b_fallback_block_direct_access' );
            add_filter(
                'woocommerce_add_to_cart_validation',
                'gssb_b2b_fallback_validate_add_to_cart',
                10,
                2
            );
            add_filter( 'wp_nav_menu_objects', 'gssb_filter_out_b2b_restricted_menu_items' );
        }
        // Red de seguridad de Catalog Seed: sin Premium/Pro, cualquier
        // producto ya marcado como importado (_scsd_imported) debe seguir
        // oculto/bloqueado para todos, igual que la red de B2B de arriba -
        // el importador solo bloquea importar más, no oculta por su cuenta
        // lo que ya se importó mientras la licencia estaba activa. Ver
        // cabecera de gssb_catalog_fallback_exclude_from_public_queries() en
        // helpers.php.
        if ( !gssb_is_premium_active() ) {
            add_action( 'pre_get_posts', 'gssb_catalog_fallback_exclude_from_public_queries' );
            add_action( 'template_redirect', 'gssb_catalog_fallback_block_direct_access' );
            add_filter(
                'woocommerce_add_to_cart_validation',
                'gssb_catalog_fallback_validate_add_to_cart',
                10,
                2
            );
            add_filter( 'woocommerce_attribute_taxonomies', 'gssb_catalog_fallback_filter_attribute_taxonomies' );
        }
        gssb_load_bulk_variations_module();
        gssb_load_box_module();
        gssb_load_pack_module();
        // Después de Box y Pack Ahorro (llama a métodos estáticos de los dos) -
        // ver la cabecera de la clase para por qué está deliberadamente
        // acoplada a ambos, algo que el resto de módulos evita entre sí. Esta
        // clase no tiene sentido sin Box/Pack Ahorro (Premium o superior).
        if ( gssb_is_premium_active() ) {
            require_once GSSB_PLUGIN_DIR . 'includes/class-gsb-cart-stock-guard.php';
            new GSSB_Cart_Stock_Guard();
        }
        gssb_load_fixed_pack_module();
        gssb_load_variation_swatches_module();
        gssb_load_stock_manager_module();
        gssb_load_catalog_seed_module();
        gssb_load_appearance_module();
    }

    function gssb_load_roles_module() {
        // Exclusivo del plan Pro (el más alto) - Premium no lo incluye.
        if ( !gssb_is_pro_active() ) {
            return;
        }
        require_once SROLE_PLUGIN_DIR . 'class-srole-plugin.php';
        require_once SROLE_PLUGIN_DIR . 'class-srole-user-profile.php';
        SROLE_Plugin::maybe_migrate_legacy_pricing_role();
        new SROLE_User_Profile();
        if ( is_admin() ) {
            require_once SROLE_PLUGIN_DIR . 'class-srole-admin.php';
            new SROLE_Admin();
        }
    }

    function gssb_load_b2b_module() {
        // Exclusivo del plan Pro (el más alto) - Premium no lo incluye.
        if ( !gssb_is_pro_active() ) {
            return;
        }
        require_once GSSB_B2B_PLUGIN_DIR . 'class-sb2b-visibility.php';
        require_once GSSB_B2B_PLUGIN_DIR . 'class-sb2b-menu.php';
        new GSSB_B2B_Visibility();
        new GSSB_B2B_Menu();
        if ( is_admin() ) {
            require_once GSSB_B2B_PLUGIN_DIR . 'class-sb2b-metabox.php';
            new GSSB_B2B_Metabox();
        }
    }

    function gssb_load_bulk_variations_module() {
        require_once SBBV_PLUGIN_DIR . 'class-sbbv-matrix.php';
        require_once SBBV_PLUGIN_DIR . 'class-sbbv-plugin.php';
        new SBBV_Plugin();
        if ( is_admin() ) {
            require_once SBBV_PLUGIN_DIR . 'class-sbbv-admin.php';
            new SBBV_Admin();
        }
    }

    function gssb_load_box_module() {
        if ( !gssb_is_premium_active() ) {
            return;
        }
        require_once SBOX_PLUGIN_DIR . 'class-sbox-plugin.php';
        new SBOX_Plugin();
        // is_admin() también es true durante peticiones a admin-ajax.php, que
        // es donde vive SBOX_Mirror_Ajax.
        if ( is_admin() ) {
            require_once SBOX_PLUGIN_DIR . 'class-sbox-admin.php';
            require_once SBOX_PLUGIN_DIR . 'class-sbox-mirror.php';
            require_once SBOX_PLUGIN_DIR . 'class-sbox-mirror-ajax.php';
            new SBOX_Admin();
            new SBOX_Mirror_Ajax();
        }
    }

    function gssb_load_pack_module() {
        if ( !gssb_is_premium_active() ) {
            return;
        }
        require_once SPACK_PLUGIN_DIR . 'class-spack-plugin.php';
        new SPACK_Plugin();
        // is_admin() también es true durante peticiones a admin-ajax.php, que
        // es donde vive SPACK_Mirror_Ajax.
        if ( is_admin() ) {
            require_once SPACK_PLUGIN_DIR . 'class-spack-admin.php';
            require_once SPACK_PLUGIN_DIR . 'class-spack-mirror.php';
            require_once SPACK_PLUGIN_DIR . 'class-spack-mirror-ajax.php';
            new SPACK_Admin();
            new SPACK_Mirror_Ajax();
        }
    }

    function gssb_load_fixed_pack_module() {
        if ( !gssb_is_premium_active() ) {
            return;
        }
        require_once GSSB_SFPK_PLUGIN_DIR . 'class-sfp-plugin.php';
        new GSSB_SFPK_Plugin();
        if ( is_admin() ) {
            require_once GSSB_SFPK_PLUGIN_DIR . 'class-sfp-admin.php';
            new GSSB_SFPK_Admin();
        }
    }

    function gssb_load_variation_swatches_module() {
        require_once SVSW_PLUGIN_DIR . 'class-svs-plugin.php';
        require_once SVSW_PLUGIN_DIR . 'class-svs-frontend.php';
        SVSW_Plugin::instance();
        new SVSW_Frontend();
        if ( is_admin() ) {
            require_once SVSW_PLUGIN_DIR . 'class-svs-admin-attributes.php';
            require_once SVSW_PLUGIN_DIR . 'class-svs-admin-product.php';
            new SVSW_Admin_Attributes();
            new SVSW_Admin_Product();
        }
    }

    function gssb_load_stock_manager_module() {
        if ( !gssb_is_premium_active() ) {
            return;
        }
        require_once GSSB_SMGR_PLUGIN_DIR . 'class-smgr-pricing.php';
        new GSSB_SMGR_Pricing();
        if ( !is_admin() ) {
            return;
        }
        require_once GSSB_SMGR_PLUGIN_DIR . 'class-smgr-admin.php';
        require_once GSSB_SMGR_PLUGIN_DIR . 'class-smgr-ajax.php';
        new GSSB_SMGR_Admin();
        new GSSB_SMGR_Ajax();
    }

    function gssb_load_catalog_seed_module() {
        // El importador es de pago; el bloque del exportador de más abajo NO
        // depende de esta guarda - es una herramienta privada del autor, ajena
        // a la dicotomía gratis/pago (ver su comentario).
        if ( gssb_is_premium_active() ) {
            require_once SCSD_PLUGIN_DIR . 'class-scs-importer.php';
        }
        if ( !is_admin() ) {
            return;
        }
        if ( gssb_is_premium_active() ) {
            require_once SCSD_PLUGIN_DIR . 'class-scs-admin.php';
            require_once SCSD_PLUGIN_DIR . 'class-scs-ajax.php';
            new SCSD_Admin();
            new SCSD_Ajax();
        }
        // Herramienta de exportación: solo para la tienda de referencia donde se
        // van montando los productos oficiales, nunca para las tiendas de los
        // clientes NI para ningún paquete público (ni el gratuito de
        // WordPress.org ni el de pago de Freemius) - por eso su código ya no
        // vive dentro de esta carpeta del plugin en absoluto (ver
        // graffshops-catalog-seed-exporter-privado/bootstrap.php, carpeta
        // hermana fuera del plugin). Se activa a mano en wp-config.php de la
        // tienda de referencia apuntando con ruta absoluta a ese bootstrap:
        // define( 'SCSD_EXPORTER_BOOTSTRAP', 'D:/ruta/fuera-del-plugin/bootstrap.php' );
        if ( defined( 'SCSD_EXPORTER_BOOTSTRAP' ) && SCSD_EXPORTER_BOOTSTRAP && file_exists( SCSD_EXPORTER_BOOTSTRAP ) ) {
            require_once SCSD_EXPORTER_BOOTSTRAP;
        }
    }

    function gssb_load_appearance_module() {
        require_once SAPP_PLUGIN_DIR . 'class-sapp-plugin.php';
        if ( is_admin() ) {
            require_once SAPP_PLUGIN_DIR . 'class-sapp-admin.php';
            new SAPP_Admin();
        }
    }

    function gssb_missing_woocommerce_notice() {
        ?>
		<div class="notice notice-error">
			<p><?php 
        esc_html_e( 'Graffiti Shops by System Boys requiere que WooCommerce esté activo.', 'graffiti-shops-by-system-boys' );
        ?></p>
		</div>
		<?php 
    }

    add_action( 'before_woocommerce_init', function () {
        if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    } );
    register_deactivation_hook( __FILE__, 'gssb_deactivate' );
    /**
     * Reset any attribute taxonomy left on a swatch type back to "select" so
     * WooCommerce's own admin screens don't choke on an unrecognized type once
     * this plugin (which registers those types via the Variation Swatches
     * module) is deactivated.
     */
    function gssb_deactivate() {
        wp_clear_scheduled_hook( 'gssb_catalog_cleanup_cron' );
        if ( !class_exists( 'WooCommerce' ) ) {
            return;
        }
        $default_types = array('text', 'select');
        foreach ( wc_get_attribute_taxonomies() as $attribute ) {
            if ( in_array( $attribute->attribute_type, $default_types, true ) ) {
                continue;
            }
            wc_update_attribute( $attribute->attribute_id, array(
                'type' => 'select',
            ) );
        }
    }

}