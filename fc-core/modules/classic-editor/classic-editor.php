<?php
/**
 * Editor clásico: cambia el editor de bloques (Gutenberg) por el clásico en
 * todos los tipos de contenido o solo en los que se elijan en su ficha.
 *
 * Opción fcc_classic_editor:
 * - mode: 'all' (todos los tipos que usan el editor) o 'selected'.
 * - types: tipos elegidos cuando mode es 'selected'.
 *
 * Solo toca el editor de contenido: los widgets, el editor del sitio y los tipos
 * internos de WordPress (wp_block, wp_navigation…) siguen con bloques.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajustes guardados, con sus valores por defecto.
 *
 * @return array{mode: string, types: string[]}
 */
function fcc_classic_editor_settings() {
	$value = get_option( 'fcc_classic_editor', array() );
	$value = is_array( $value ) ? $value : array();

	return array(
		'mode'  => isset( $value['mode'] ) && 'selected' === $value['mode'] ? 'selected' : 'all',
		'types' => isset( $value['types'] ) && is_array( $value['types'] ) ? array_values( array_map( 'strval', $value['types'] ) ) : array(),
	);
}

/**
 * Tipos de contenido que pueden usar el editor de bloques: los que tienen
 * editor y salen en la API REST (sin ella WordPress ya usa el clásico).
 *
 * @return array Clave => nombre visible.
 */
function fcc_classic_editor_post_types() {
	$out = array();

	foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
		// Los tipos internos de WordPress (patrones, menús de navegación…) se quedan con bloques.
		if ( 'attachment' === $type->name || 0 === strpos( $type->name, 'wp_' ) || empty( $type->show_in_rest ) || ! post_type_supports( $type->name, 'editor' ) ) {
			continue;
		}

		$out[ $type->name ] = $type->labels->name;
	}

	return $out;
}

/**
 * ¿Va con el editor clásico este tipo de contenido?
 *
 * @param string $post_type Tipo de contenido.
 * @return bool
 */
function fcc_classic_editor_applies( $post_type ) {
	$post_type = (string) $post_type;

	if ( 0 === strpos( $post_type, 'wp_' ) ) {
		return false;
	}

	$settings = fcc_classic_editor_settings();

	return 'all' === $settings['mode'] || in_array( $post_type, $settings['types'], true );
}

/**
 * Quita el editor de bloques donde toca.
 *
 * @param bool   $use_block_editor Si WordPress iba a usar el editor de bloques.
 * @param string $post_type        Tipo de contenido.
 * @return bool
 */
function fcc_classic_editor_filter( $use_block_editor, $post_type ) {
	return fcc_classic_editor_applies( $post_type ) ? false : $use_block_editor;
}

/**
 * Línea de estado de la tarjeta y la ficha.
 *
 * @return string
 */
function fcc_classic_editor_status() {
	$settings = fcc_classic_editor_settings();

	if ( 'all' === $settings['mode'] ) {
		return __( 'Editor clásico en todos los tipos de contenido.', 'fc-core' );
	}

	$types = array_intersect_key( fcc_classic_editor_post_types(), array_flip( $settings['types'] ) );

	if ( ! $types ) {
		return __( 'No hay ningún tipo de contenido elegido: todos siguen con el editor de bloques.', 'fc-core' );
	}

	/* translators: %s: lista de tipos de contenido. */
	return sprintf( __( 'Editor clásico en: %s.', 'fc-core' ), implode( ', ', $types ) );
}

/**
 * Aviso si además está el plugin Classic Editor, que hace lo mismo.
 *
 * @return string
 */
function fcc_classic_editor_alert() {
	if ( ! class_exists( 'Classic_Editor' ) ) {
		return '';
	}

	return esc_html__( 'El plugin «Classic Editor» también está activo y puede pisar estos ajustes: desactívalo, este módulo lo sustituye.', 'fc-core' );
}

/*
 * Pestaña «Editor clásico».
 */

/**
 * Pestaña.
 *
 * @param array $tabs Pestañas.
 * @return array
 */
function fcc_classic_editor_settings_tab( $tabs ) {
	$tabs['editor-clasico'] = __( 'Editor clásico', 'fc-core' );

	return $tabs;
}

/**
 * Limpia los ajustes.
 *
 * @param mixed $value Datos del formulario.
 * @return array
 */
function fcc_classic_editor_sanitize( $value ) {
	$value   = is_array( $value ) ? $value : array();
	$allowed = array_keys( fcc_classic_editor_post_types() );
	$types   = isset( $value['types'] ) && is_array( $value['types'] ) ? array_map( 'sanitize_key', $value['types'] ) : array();

	return array(
		'mode'  => isset( $value['mode'] ) && 'selected' === $value['mode'] ? 'selected' : 'all',
		'types' => array_values( array_intersect( $types, $allowed ) ),
	);
}

/**
 * Registra los ajustes.
 */
function fcc_classic_editor_register_settings() {
	$page = fcc_settings_page( 'editor-clasico' );

	register_setting(
		$page,
		'fcc_classic_editor',
		array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'fcc_classic_editor_sanitize',
		)
	);

	add_settings_section( 'fcc_classic_editor', __( 'Dónde se usa el editor clásico', 'fc-core' ), 'fcc_classic_editor_section_intro', $page );
	add_settings_field( 'fcc_classic_editor_mode', __( 'Tipos de contenido', 'fc-core' ), 'fcc_classic_editor_field_mode', $page, 'fcc_classic_editor' );
}

/**
 * Introducción de la sección.
 */
function fcc_classic_editor_section_intro() {
	echo '<p>' . esc_html__( 'El contenido que ya está hecho con bloques se ve en el editor clásico como HTML con comentarios <!-- wp:… -->. No se pierde, pero conviene no tocar esos comentarios.', 'fc-core' ) . '</p>';
}

/**
 * Campo: todos o solo los elegidos.
 */
function fcc_classic_editor_field_mode() {
	$settings = fcc_classic_editor_settings();
	$types    = fcc_classic_editor_post_types();
	?>
	<fieldset>
		<legend class="screen-reader-text"><?php esc_html_e( 'Tipos de contenido', 'fc-core' ); ?></legend>
		<p>
			<label>
				<input type="radio" name="fcc_classic_editor[mode]" value="all" <?php checked( 'all', $settings['mode'] ); ?>>
				<?php esc_html_e( 'Todos', 'fc-core' ); ?>
			</label>
		</p>
		<p>
			<label>
				<input type="radio" name="fcc_classic_editor[mode]" value="selected" <?php checked( 'selected', $settings['mode'] ); ?>>
				<?php esc_html_e( 'Solo los que marque:', 'fc-core' ); ?>
			</label>
		</p>
		<ul style="margin: 0.5em 0 0 1.75em;">
			<?php foreach ( $types as $name => $label ) : ?>
				<li>
					<label>
						<input type="checkbox" name="fcc_classic_editor[types][]" value="<?php echo esc_attr( $name ); ?>" <?php checked( in_array( $name, $settings['types'], true ) ); ?>>
						<?php echo esc_html( $label ); ?> <code><?php echo esc_html( $name ); ?></code>
					</label>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="description"><?php esc_html_e( 'Las casillas solo cuentan con «Solo los que marque». Los tipos que no salen aquí ya usan el editor clásico o no tienen editor.', 'fc-core' ); ?></p>
	</fieldset>
	<?php
}

if ( fcc_module_active( 'classic-editor' ) ) {
	add_filter( 'use_block_editor_for_post_type', 'fcc_classic_editor_filter', 100, 2 );
	add_filter( 'fcc_settings_tabs', 'fcc_classic_editor_settings_tab', 8 );
	add_action( 'fcc_register_settings', 'fcc_classic_editor_register_settings' );
}
