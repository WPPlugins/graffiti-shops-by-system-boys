<?php
defined( 'ABSPATH' ) || exit;

/**
 * "Estilos de variaciones": ajustes globales de presentación (tipografía,
 * tamaño, borde redondeado, separación, sombreado, columnas) para la
 * rejilla de Bulk Variation Input en la página de producto. Deliberadamente
 * NO toca los swatches de Variation Swatches - se probó a incluirlos
 * también, pero el usuario prefirió dejarlos fuera de este módulo. Se
 * aplica vía un pequeño contrato de variables CSS (`--sapp-*`) que
 * `bulk-variations.css` consume directamente.
 *
 * Sin regresión al instalar: mientras la opción no exista en la base de
 * datos (el admin nunca ha guardado esta pantalla), no se inyecta ningún
 * CSS - la tienda se ve exactamente igual que antes de este módulo.
 *
 * Clase puramente estática (sin hooks propios): quien pinta la rejilla real
 * (bulk-variations-grid.php) e inyecta el CSS es el propio módulo Bulk
 * Variations, porque es el único punto que conoce a la vez los ajustes
 * guardados aquí Y el número real de variaciones de ESE producto concreto
 * (necesario para el modo "vertical", ver generate_css()).
 */
class SAPP_Plugin {

	const OPTION = 'sapp_style_settings';

	/**
	 * Lista blanca de fuentes - ni la pantalla de admin ni el guardado
	 * aceptan nada fuera de aquí, para no poder inyectar CSS arbitrario a
	 * través del campo de fuente.
	 */
	const FONTS = array(
		'inherit'                 => 'Heredar del tema',
		'Arial, sans-serif'       => 'Arial',
		'Georgia, serif'          => 'Georgia',
		'"Verdana", sans-serif'   => 'Verdana',
		'"Trebuchet MS", sans-serif' => 'Trebuchet MS',
		'"Courier New", monospace'   => 'Courier New',
	);

	/**
	 * Estilo visual de los botones +/- de cantidad. 'classic' es el diseño
	 * de siempre (botones redondos con borde, sueltos del campo de
	 * cantidad) - las otras tres son variaciones nuevas a probar, cada una
	 * con su propia clase CSS (`sapp-btn-{clave}`) en bulk-variations.css.
	 * Lista blanca: ni el formulario ni el guardado aceptan nada fuera de
	 * aquí.
	 */
	const BUTTON_STYLES = array(
		'classic' => 'Clásico (actual)',
		'pill'    => 'Píldora',
		'square'  => 'Cuadrado',
		'minimal' => 'Minimalista',
	);

	const DEFAULTS = array(
		'font'         => 'inherit',
		'scale'        => 100,
		'radius'       => 5,
		'gap'          => 8,
		'shadow'       => 2,
		'columns'      => 1,
		'direction'    => 'vertical',
		'button_style' => 'classic',
	);

	/**
	 * `false` si el admin nunca ha guardado esta pantalla - distinto de un
	 * array vacío, para poder distinguir "sin configurar todavía" de
	 * "configurado con los valores por defecto".
	 */
	public static function get_settings() {
		$settings = get_option( self::OPTION, false );

		return is_array( $settings ) ? $settings : false;
	}

	/**
	 * Para pintar el formulario/vista previa de admin, que siempre necesita
	 * algo válido que mostrar aunque no se haya guardado nunca.
	 */
	public static function get_settings_or_defaults() {
		$settings = self::get_settings();

		return false === $settings ? self::DEFAULTS : wp_parse_args( $settings, self::DEFAULTS );
	}

	/**
	 * Número de columnas ya saneado (1-4). Aparte de generate_css(), lo usa
	 * bulk-variations-grid.php para el data-attribute que JS lee como TOPE
	 * real al ajustar automáticamente el número de columnas si el nombre de
	 * una variación no cabe (ver sbbvFitColumns() en bulk-variations.js) -
	 * importante que JS lea siempre este valor de origen y nunca el que él
	 * mismo haya podido aplicar antes, o el ajuste automático solo podría
	 * bajar de golpe y no recuperarse nunca al ensanchar la ventana de nuevo.
	 */
	public static function get_max_columns( $settings ) {
		$settings = wp_parse_args( $settings, self::DEFAULTS );

		return max( 1, min( 4, absint( $settings['columns'] ) ) );
	}

	/**
	 * 'vertical' o 'horizontal', ya validado contra cualquier otro valor.
	 */
	public static function get_direction( $settings ) {
		$settings = wp_parse_args( $settings, self::DEFAULTS );

		return 'vertical' === $settings['direction'] ? 'vertical' : 'horizontal';
	}

	/**
	 * Clave de BUTTON_STYLES ya validada, con fallback a 'classic'.
	 */
	public static function get_button_style( $settings ) {
		$settings = wp_parse_args( $settings, self::DEFAULTS );

		return array_key_exists( $settings['button_style'], self::BUTTON_STYLES )
			? $settings['button_style']
			: self::DEFAULTS['button_style'];
	}

	/**
	 * Clase CSS a poner en un ancestro de .variation-input-group (`#matrix_form`
	 * en el frontend real, `#sapp-preview` en la vista previa de admin) - las
	 * reglas de cada estilo viven en bulk-variations.css como selectores
	 * `.sapp-btn-{clave} .variation-input-group ...`, así que basta con
	 * añadir esta única clase en cualquier punto por encima de la rejilla
	 * para que se apliquen, sin tocar cada botón uno a uno.
	 */
	public static function get_button_style_class( $settings ) {
		return 'sapp-btn-' . self::get_button_style( $settings );
	}

	/**
	 * Único generador del bloque de variables CSS - lo usan tanto el
	 * frontend real (bulk-variations-grid.php) como la vista previa inicial
	 * del admin (antes de que el JS tome el control tras el primer cambio).
	 * `$shadow` es el radio de desenfoque en px de un box-shadow fijo
	 * (1px 1px Npx gray) - 0 apaga la sombra del todo.
	 *
	 * `direction` decide el orden de relleno de la rejilla, pero SIEMPRE con
	 * CSS Grid en los dos casos (nunca layout multi-columna de CSS -
	 * `column-count`/`break-inside` resultó poco fiable entre navegadores:
	 * con varias filas y `break-inside:avoid`, el algoritmo de "balanceo"
	 * automático de altura de columnas podía colapsar la rejilla entera a
	 * altura cero al elegir 4 columnas):
	 * - horizontal (de siempre): `grid-auto-flow: row` - se rellena fila a
	 *   fila (color 1, color 2 a su derecha...).
	 * - vertical: `grid-auto-flow: column` - cada columna se rellena de
	 *   arriba a abajo antes de pasar a la siguiente. Grid necesita saber
	 *   CUÁNTAS filas tiene la rejilla para decidir cuándo saltar a la
	 *   siguiente columna (si no, coloca todo en una sola fila con muchas
	 *   columnas) - de ahí `$item_count`: quien llama pasa el número real de
	 *   `.variation-line` que va a pintar (el número exacto de variaciones
	 *   del producto en el frontend real, o el tamaño de la lista de
	 *   muestra en la vista previa de admin), y aquí se calcula
	 *   `ceil($item_count / $columns)` filas. Si no se pasa (`null`,
	 *   contexto en el que no se conoce de antemano), se usa `none` y la
	 *   rejilla se comporta como horizontal aunque el ajuste sea vertical -
	 *   evita "adivinar" un número de filas que podría ser peor que no
	 *   fijar ninguno.
	 */
	public static function generate_css( $settings, $selector = ':root', $item_count = null ) {
		$settings = wp_parse_args( $settings, self::DEFAULTS );

		$font      = isset( self::FONTS[ $settings['font'] ] ) ? $settings['font'] : self::DEFAULTS['font'];
		$scale     = max( 0.8, min( 1.5, ( (float) $settings['scale'] ) / 100 ) );
		$radius    = max( 0, min( 20, absint( $settings['radius'] ) ) );
		$gap       = max( 0, min( 30, absint( $settings['gap'] ) ) );
		$shadow    = max( 0, min( 10, absint( $settings['shadow'] ) ) );
		$columns   = self::get_max_columns( $settings );
		$direction = self::get_direction( $settings );
		$vertical  = 'vertical' === $direction;

		$shadow_value = $shadow > 0 ? sprintf( '1px 1px %dpx gray', $shadow ) : 'none';
		// Cuánto sitio hay que dejarle libre a la fila (ver --sapp-shadow-reach
		// más abajo, usado por .variation-line en bulk-variations.css) para
		// que la sombra no se corte en el borde derecho: el offset horizontal
		// fijo (1px) + el desenfoque configurado + 1px de margen. Sin esto, un
		// contenedor ajustado exactamente al 100% (típico si el tema aplica
		// overflow:hidden en algún ancestro para evitar scroll horizontal)
		// recorta la sombra justo en el borde - descubierto probando con
		// desenfoque alto.
		$shadow_reach = $shadow > 0 ? ( $shadow + 2 ) : 0;
		$auto_flow    = $vertical ? 'column' : 'row';

		$grid_rows = 'none';
		if ( $vertical && null !== $item_count && $item_count > 0 ) {
			$rows      = max( 1, (int) ceil( $item_count / $columns ) );
			$grid_rows = sprintf( 'repeat(%d, auto)', $rows );
		}

		return sprintf(
			'%1$s{--sapp-font-family:%2$s;--sapp-scale:%3$s;--sapp-border-radius:%4$dpx;--sapp-gap:%5$dpx;--sapp-shadow:%6$s;--sapp-shadow-reach:%7$dpx;--sapp-columns:%8$d;--sapp-auto-flow:%9$s;--sapp-grid-rows:%10$s;}',
			$selector,
			$font,
			$scale,
			$radius,
			$gap,
			$shadow_value,
			$shadow_reach,
			$columns,
			$auto_flow,
			$grid_rows
		);
	}
}
