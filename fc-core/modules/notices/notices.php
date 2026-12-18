<?php
/**
 * Avisos agrupados: los avisos de WordPress y de los plugins del escritorio se
 * recogen en una sola caja plegable «Avisos (N)», en lugar de salir uno debajo
 * de otro.
 *
 * Se hace en el navegador, después de que WordPress coloque los avisos bajo el
 * título, así que no toca cómo los pinta cada plugin. Se quedan fuera de la caja
 * los errores y los mensajes de lo que se acaba de hacer («Ajustes guardados»,
 * «Entrada actualizada»…), para que no pasen desapercibidos.
 *
 * @package FC_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Script y estilo de la caja.
 */
function fcc_notices_assets() {
	$data = array(
		/* translators: %d: número de avisos. */
		'label' => __( 'Avisos (%d)', 'fc-core' ),
		'hint'  => __( 'Pulsa para ver u ocultar los avisos de WordPress y de los plugins.', 'fc-core' ),
		'min'   => (int) apply_filters( 'fcc_notices_min', 2 ),
	);

	wp_add_inline_script( 'common', 'window.fccNotices=' . wp_json_encode( $data ) . ';' . fcc_notices_js(), 'after' );
	wp_add_inline_style( 'common', fcc_notices_css() );
}

/**
 * JavaScript que agrupa los avisos.
 *
 * @return string
 */
function fcc_notices_js() {
	return <<<'JS'
jQuery(function($){
	setTimeout(function(){
		var cfg=window.fccNotices,$end=$('.wp-header-end').first();
		if(!$end.length){$end=$('#wpbody-content .wrap h1, #wpbody-content .wrap h2').first();}
		if(!$end.length){$('html').addClass('fcc-notices-done');return;}
		var $all=$('#wpbody-content').find('div.notice, div.updated, div.error, div.update-nag').filter(function(){
			var $n=$(this);
			if($n.closest('.fcc-notices, .inline-edit-row, .media-modal, #screen-meta, .fcc-keep').length||$n.hasClass('inline')||$n.hasClass('below-h2')||$n.hasClass('hidden')){return false;}
			if(this.id&&/^(message|setting-error-|settings_updated)/.test(this.id)){return false;}
			if($n.hasClass('notice-error')||$n.hasClass('error')){return false;}
			return $n.css('display')!=='none';
		});
		if($all.length<cfg.min){$('html').addClass('fcc-notices-done');return;}
		var open=false;try{open=localStorage.getItem('fccNoticesOpen')==='1';}catch(e){}
		var $box=$('<details class="fcc-notices"><summary title="'+cfg.hint.replace(/"/g,'&quot;')+'"><span class="dashicons dashicons-bell" aria-hidden="true"></span> <span class="fcc-notices-label"></span></summary><div class="fcc-notices-body"></div></details>');
		$box.find('.fcc-notices-label').text(cfg.label.replace('%d',$all.length));
		$box.prop('open',open).find('.fcc-notices-body').append($all);
		$box.insertAfter($end);
		$box.on('toggle',function(){try{localStorage.setItem('fccNoticesOpen',this.open?'1':'0');}catch(e){}});
		$(document).on('click','.fcc-notices .notice-dismiss',function(){setTimeout(function(){var n=$box.find('.fcc-notices-body').children(':visible').length;if(!n){$box.remove();}else{$box.find('.fcc-notices-label').text(cfg.label.replace('%d',n));}},400);});
		$('html').addClass('fcc-notices-done');
	},0);
});
JS;
}

/**
 * Estilo de la caja. Mientras se agrupan, los avisos no se ven, para que no salten.
 *
 * @return string
 */
function fcc_notices_css() {
	return 'html:not(.fcc-notices-done) #wpbody-content>.wrap>div.notice:not(.notice-error):not(.inline),html:not(.fcc-notices-done) #wpbody-content>div.notice:not(.notice-error):not(.inline),html:not(.fcc-notices-done) #wpbody-content>div.updated:not([id^=message]){visibility:hidden;max-height:0;margin:0;padding:0;overflow:hidden;border:0}'
		. '.fcc-notices{margin:12px 0 10px;background:#fff;border:1px solid #c3c4c7;border-left:4px solid var(--wp-admin-theme-color,#2271b1);box-shadow:0 1px 1px rgba(0,0,0,.04)}'
		. '.fcc-notices>summary{cursor:pointer;padding:9px 12px;font-weight:600;list-style:none;display:flex;align-items:center;gap:6px}'
		. '.fcc-notices>summary::-webkit-details-marker{display:none}'
		. '.fcc-notices>summary:after{content:"\f140";font:normal 20px/1 dashicons;margin-left:auto;color:#646970}'
		. '.fcc-notices[open]>summary:after{content:"\f142"}'
		. '.fcc-notices>summary:focus-visible{outline:2px solid var(--wp-admin-theme-color,#2271b1);outline-offset:-2px}'
		. '.fcc-notices-body{padding:0 12px 4px;border-top:1px solid #f0f0f1}'
		. '.fcc-notices-body>div{margin:10px 0!important}';
}

if ( fcc_module_active( 'notices' ) && is_admin() ) {
	add_action( 'admin_enqueue_scripts', 'fcc_notices_assets' );
}
