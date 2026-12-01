<?php
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Estilos de variaciones', 'graffiti-shops-by-system-boys' ); ?></h1>
	<p><?php esc_html_e( 'Ajusta el aspecto de la rejilla de Bulk Variation Input en la página de producto. Los cambios se ven al instante aquí abajo, pero solo se aplican de verdad en la tienda al pulsar "Guardar".', 'graffiti-shops-by-system-boys' ); ?></p>

	<?php if ( $message ) : ?>
		<div class="notice notice-<?php echo 'error' === $message['type'] ? 'error' : 'success'; ?>">
			<p><?php echo esc_html( $message['text'] ); ?></p>
		</div>
	<?php endif; ?>

	<div id="sapp-layout" style="margin-top:20px;">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( SAPP_Admin::ACTION_SAVE ); ?>">
			<?php wp_nonce_field( SAPP_Admin::ACTION_SAVE ); ?>

			<div id="sapp-filters">
				<div class="sapp-field">
					<label for="sapp-font"><?php esc_html_e( 'Tipografía', 'graffiti-shops-by-system-boys' ); ?></label>
					<select id="sapp-font" name="font" data-sapp-control="font">
						<?php foreach ( $fonts as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['font'], $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="sapp-field">
					<label for="sapp-scale"><?php esc_html_e( 'Tamaño', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<input type="range" id="sapp-scale" name="scale" min="80" max="150" step="5" value="<?php echo esc_attr( $settings['scale'] ); ?>" data-sapp-control="scale" />
						<output id="sapp-scale-output" for="sapp-scale"><?php echo esc_html( $settings['scale'] ); ?>%</output>
					</span>
				</div>

				<div class="sapp-field">
					<label for="sapp-radius"><?php esc_html_e( 'Borde redondeado', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<input type="range" id="sapp-radius" name="radius" min="0" max="20" step="1" value="<?php echo esc_attr( $settings['radius'] ); ?>" data-sapp-control="radius" />
						<output id="sapp-radius-output" for="sapp-radius"><?php echo esc_html( $settings['radius'] ); ?>px</output>
					</span>
				</div>

				<div class="sapp-field">
					<label for="sapp-gap"><?php esc_html_e( 'Separación', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<input type="range" id="sapp-gap" name="gap" min="0" max="30" step="1" value="<?php echo esc_attr( $settings['gap'] ); ?>" data-sapp-control="gap" />
						<output id="sapp-gap-output" for="sapp-gap"><?php echo esc_html( $settings['gap'] ); ?>px</output>
					</span>
				</div>

				<div class="sapp-field">
					<label for="sapp-shadow"><?php esc_html_e( 'Sombreado', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<input type="range" id="sapp-shadow" name="shadow" min="0" max="10" step="1" value="<?php echo esc_attr( $settings['shadow'] ); ?>" data-sapp-control="shadow" />
						<output id="sapp-shadow-output" for="sapp-shadow"><?php echo esc_html( 0 === (int) $settings['shadow'] ? __( 'Sin sombra', 'graffiti-shops-by-system-boys' ) : $settings['shadow'] ); ?></output>
					</span>
				</div>

				<div class="sapp-field">
					<label><?php esc_html_e( 'Columnas de la rejilla', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<?php foreach ( array( 1, 2, 3, 4 ) as $n ) : ?>
							<label style="margin-right:10px; font-weight:normal;">
								<input type="radio" name="columns" value="<?php echo esc_attr( $n ); ?>" data-sapp-control="columns" <?php checked( (int) $settings['columns'], $n ); ?> />
								<?php echo esc_html( $n ); ?>
							</label>
						<?php endforeach; ?>
					</span>
				</div>

				<div class="sapp-field">
					<label><?php esc_html_e( 'Orden', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<label style="margin-right:10px; font-weight:normal;">
							<input type="radio" name="direction" value="vertical" data-sapp-control="direction" <?php checked( $settings['direction'], 'vertical' ); ?> />
							<?php esc_html_e( 'Vertical', 'graffiti-shops-by-system-boys' ); ?>
						</label>
						<label style="font-weight:normal;">
							<input type="radio" name="direction" value="horizontal" data-sapp-control="direction" <?php checked( $settings['direction'], 'horizontal' ); ?> />
							<?php esc_html_e( 'Horizontal', 'graffiti-shops-by-system-boys' ); ?>
						</label>
					</span>
				</div>

				<div class="sapp-field">
					<label><?php esc_html_e( 'Estilo de botones +/-', 'graffiti-shops-by-system-boys' ); ?></label>
					<span>
						<?php foreach ( SAPP_Plugin::BUTTON_STYLES as $value => $label ) : ?>
							<label style="margin-right:10px; font-weight:normal;">
								<input type="radio" name="button_style" value="<?php echo esc_attr( $value ); ?>" data-sapp-control="button_style" <?php checked( $settings['button_style'], $value ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</span>
				</div>
			</div>
			<p class="description"><?php esc_html_e( 'La separación es el espacio entre variaciones; 0 en el sombreado lo quita del todo. La rejilla siempre vuelve a 1 columna en pantallas de móvil, sea cual sea el ajuste de arriba.', 'graffiti-shops-by-system-boys' ); ?></p>

			<?php submit_button( __( 'Guardar', 'graffiti-shops-by-system-boys' ) ); ?>
		</form>

		<div style="margin-top:30px;">
			<h2><?php esc_html_e( 'Vista previa', 'graffiti-shops-by-system-boys' ); ?></h2>

			<?php
			// 20 filas de muestra (5 gamas de color x 4 tonos) - el número
			// tiene que coincidir con SAMPLE_COUNT en assets/appearance/js/admin.js,
			// que recalcula esta misma cuenta al vuelo según el usuario mueve
			// los controles.
			$sample_colors = array(
				array( '#fff59d', true, 'Amarillo Pastel' ), array( '#ffeb3b', true, 'Amarillo Canario' ), array( '#fbc02d', true, 'Amarillo Mostaza' ), array( '#f57f17', false, 'Amarillo Quemado' ),
				array( '#ffcc80', true, 'Naranja Pastel' ), array( '#ff9800', true, 'Naranja' ), array( '#f57c00', true, 'Naranja Quemado' ), array( '#e65100', false, 'Naranja Oscuro' ),
				array( '#ef9a9a', true, 'Rojo Pastel' ), array( '#e53935', false, 'Rojo Fuego' ), array( '#c62828', false, 'Rojo Oscuro' ), array( '#b71c1c', false, 'Granate' ),
				array( '#a5d6a7', true, 'Verde Pastel' ), array( '#66bb6a', true, 'Verde Hierba' ), array( '#2e7d32', false, 'Verde Bosque' ), array( '#1b5e20', false, 'Verde Oscuro' ),
				array( '#90caf9', true, 'Azul Pastel' ), array( '#42a5f5', true, 'Azul Cielo' ), array( '#1565c0', false, 'Azul Marino' ), array( '#0d47a1', false, 'Azul Oscuro' ),
			);
			?>
			<div id="sapp-preview" class="<?php echo esc_attr( SAPP_Plugin::get_button_style_class( $settings ) ); ?>" style="border:1px solid #ccd0d4; background:#fff; padding:20px;">
				<div class="variation-row">
					<?php
					foreach ( $sample_colors as $color_data ) :
						list( $color, $is_light, $label ) = $color_data;
						?>
						<div class="variation-line<?php echo $is_light ? ' variation-col-light' : ''; ?>" style="background-color: <?php echo esc_attr( $color ); ?>;">
							<div class="variation-line-label"><?php echo esc_html( $label ); ?></div>
							<div class="variation-line-stock"><span class="stock-text-full"><?php esc_html_e( '12 disponibles', 'graffiti-shops-by-system-boys' ); ?></span></div>
							<div class="variation-input-group">
								<div class="input-group-prepend"><input type="button" value="-" /></div>
								<input type="text" value="0" readonly />
								<div class="input-group-append"><input type="button" value="+" /></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>
</div>
