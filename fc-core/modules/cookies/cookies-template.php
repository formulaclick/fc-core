<?php
/**
 * Plantilla del aviso de cookies. El tema puede poner la suya en
 * fc-core/cookies.php, con la misma estructura de atributos data-fcc-*:
 *
 * - [data-fcc-banner]: primera capa. Botones [data-fcc-accept], [data-fcc-reject]
 *   y [data-fcc-settings].
 * - dialog[data-fcc-panel]: segunda capa. Una casilla [data-fcc-category="clave"]
 *   por categoría y botones [data-fcc-accept], [data-fcc-reject] y [data-fcc-save].
 * - [data-fcc-float]: botón flotante opcional para reabrir el panel.
 *
 * Variable disponible: $fcc_cookies (text, policy_url, categories, float).
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

$fcc_cookie_icon = '<svg aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5Z"/><path d="M8.5 8.5h.01M16 15.5h.01M12 12h.01M11 17h.01M7 14h.01"/></svg>';
?>
<div class="fcc-cookies" data-fcc-cookies hidden>
	<section class="fcc-cookies__banner" data-fcc-banner role="region" aria-labelledby="fcc-cookies-title" hidden>
		<p class="fcc-cookies__title" id="fcc-cookies-title"><?php esc_html_e( 'Usamos cookies', 'fc-core' ); ?></p>
		<p class="fcc-cookies__text">
			<?php echo esc_html( $fcc_cookies['text'] ); ?>
			<?php if ( $fcc_cookies['policy_url'] ) : ?>
				<a href="<?php echo esc_url( $fcc_cookies['policy_url'] ); ?>"><?php esc_html_e( 'Política de cookies', 'fc-core' ); ?></a>
			<?php endif; ?>
		</p>
		<div class="fcc-cookies__actions">
			<button type="button" class="fcc-cookies__btn" data-fcc-reject><?php esc_html_e( 'Rechazar', 'fc-core' ); ?></button>
			<button type="button" class="fcc-cookies__btn" data-fcc-accept><?php esc_html_e( 'Aceptar', 'fc-core' ); ?></button>
			<button type="button" class="fcc-cookies__btn fcc-cookies__btn--ghost" data-fcc-settings><?php esc_html_e( 'Configurar', 'fc-core' ); ?></button>
		</div>
	</section>

	<dialog class="fcc-cookies__panel" data-fcc-panel aria-labelledby="fcc-cookies-panel-title">
		<div class="fcc-cookies__panel-head">
			<p class="fcc-cookies__title" id="fcc-cookies-panel-title"><?php esc_html_e( 'Configurar cookies', 'fc-core' ); ?></p>
			<button type="button" class="fcc-cookies__close" data-fcc-close aria-label="<?php esc_attr_e( 'Cerrar', 'fc-core' ); ?>">&times;</button>
		</div>
		<p class="fcc-cookies__text">
			<?php esc_html_e( 'Elige qué cookies aceptas. Puedes cambiar tu elección cuando quieras.', 'fc-core' ); ?>
			<?php if ( $fcc_cookies['policy_url'] ) : ?>
				<a href="<?php echo esc_url( $fcc_cookies['policy_url'] ); ?>"><?php esc_html_e( 'Política de cookies', 'fc-core' ); ?></a>
			<?php endif; ?>
		</p>

		<ul class="fcc-cookies__list">
			<li class="fcc-cookies__item">
				<div class="fcc-cookies__item-head">
					<span class="fcc-cookies__item-title" id="fcc-cookies-cat-necesarias"><?php esc_html_e( 'Necesarias', 'fc-core' ); ?></span>
					<span class="fcc-cookies__always"><?php esc_html_e( 'Siempre activas', 'fc-core' ); ?></span>
				</div>
				<p class="fcc-cookies__item-text"><?php esc_html_e( 'Hacen funcionar la web y recuerdan tu elección sobre las cookies. No se pueden desactivar.', 'fc-core' ); ?></p>
			</li>
			<?php foreach ( $fcc_cookies['categories'] as $fcc_key => $fcc_category ) : ?>
				<?php $fcc_services = fcc_cookies_category_services( $fcc_key ); ?>
				<li class="fcc-cookies__item">
					<div class="fcc-cookies__item-head">
						<label class="fcc-cookies__item-title" for="fcc-cookies-cat-<?php echo esc_attr( $fcc_key ); ?>"><?php echo esc_html( $fcc_category['label'] ); ?></label>
						<input type="checkbox" role="switch" class="fcc-cookies__switch" id="fcc-cookies-cat-<?php echo esc_attr( $fcc_key ); ?>" data-fcc-category="<?php echo esc_attr( $fcc_key ); ?>">
					</div>
					<p class="fcc-cookies__item-text">
						<?php echo esc_html( $fcc_category['description'] ); ?>
						<?php if ( $fcc_services ) : ?>
							<?php /* translators: %s: lista de servicios. */ ?>
							<span class="fcc-cookies__services"><?php echo esc_html( sprintf( __( 'Servicios: %s.', 'fc-core' ), implode( ', ', $fcc_services ) ) ); ?></span>
						<?php endif; ?>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>

		<div class="fcc-cookies__actions">
			<button type="button" class="fcc-cookies__btn" data-fcc-reject><?php esc_html_e( 'Rechazar todas', 'fc-core' ); ?></button>
			<button type="button" class="fcc-cookies__btn" data-fcc-accept><?php esc_html_e( 'Aceptar todas', 'fc-core' ); ?></button>
			<button type="button" class="fcc-cookies__btn fcc-cookies__btn--ghost" data-fcc-save><?php esc_html_e( 'Guardar selección', 'fc-core' ); ?></button>
		</div>
	</dialog>

	<?php if ( $fcc_cookies['float'] ) : ?>
		<button type="button" class="fcc-cookies__float" data-fcc-float aria-label="<?php esc_attr_e( 'Configurar cookies', 'fc-core' ); ?>" title="<?php esc_attr_e( 'Configurar cookies', 'fc-core' ); ?>" hidden><?php echo $fcc_cookie_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG fijo. ?></button>
	<?php endif; ?>
</div>
