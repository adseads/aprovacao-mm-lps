<?php
/**
 * Galeria de fotos da matéria (coberturas de eventos). As fotos vêm do campo dp_galeria, preenchido na Redação.
 * Aparece no fim do texto, ou onde a redação escrever [galeria]. Clique abre a foto em tela cheia, com setas.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_image_size( 'dt-galeria', 1600, 1600, false );
} );

function dt_galeria_ids( $post_id ) {
	if ( function_exists( 'dp_galeria_ids' ) ) {
		return dp_galeria_ids( $post_id );
	}
	return array_slice( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, 'dp_galeria', true ) ) ) ), 0, 30 );
}

function dt_galeria_html( $post_id ) {
	$ids = array_values( array_filter( dt_galeria_ids( $post_id ), 'wp_attachment_is_image' ) );
	if ( ! $ids ) {
		return '';
	}
	$total   = count( $ids );
	$visiveis = 9;
	$itens   = '';
	foreach ( $ids as $i => $id ) {
		$grande  = wp_get_attachment_image_src( $id, 'dt-galeria' );
		$legenda = trim( wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ) );
		$alt     = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) ?: $legenda;
		$img     = wp_get_attachment_image( $id, $i === 0 ? 'large' : 'dt-card', false, array( 'loading' => 'lazy', 'alt' => $alt, 'sizes' => $i === 0 ? '(max-width: 700px) 100vw, 520px' : '(max-width: 700px) 50vw, 260px' ) );
		$mais    = ( $i === $visiveis - 1 && $total > $visiveis ) ? '<span class="galeria-mais" aria-hidden="true">+' . ( $total - $visiveis + 1 ) . '</span>' : '';
		$itens  .= sprintf(
			'<li%s><a href="%s" data-w="%d" data-h="%d" data-legenda="%s" aria-label="%s">%s%s</a></li>',
			$i >= $visiveis ? ' class="extra" hidden' : '',
			esc_url( $grande[0] ), (int) $grande[1], (int) $grande[2], esc_attr( $legenda ),
			esc_attr( sprintf( 'Abrir foto %d de %d%s', $i + 1, $total, $mais ? ' e ver as demais' : '' ) ),
			$img, $mais
		);
	}
	$credito = trim( (string) get_post_meta( $post_id, 'dp_galeria_credito', true ) );
	return '<figure class="galeria" data-galeria>'
		. '<div class="galeria-cab"><h2 class="galeria-tit">Galeria de fotos</h2><span>' . esc_html( $total . ( $total > 1 ? ' fotos' : ' foto' ) ) . '</span></div>'
		. '<ul class="galeria-grade">' . $itens . '</ul>'
		. ( $credito ? '<figcaption>' . esc_html( $credito ) . '</figcaption>' : '' )
		. '</figure>';
}

add_shortcode( 'galeria', function () {
	$GLOBALS['dt_galeria_usada'] = true;
	return dt_galeria_html( get_the_ID() );
} );

/** Coloca a galeria no fim do texto quando a redação não marcou outro ponto com [galeria]. */
function dt_conteudo_com_galeria( $conteudo, $post_id ) {
	if ( ! empty( $GLOBALS['dt_galeria_usada'] ) ) {
		return $conteudo;
	}
	return $conteudo . dt_galeria_html( $post_id );
}
