<?php
/**
 * Espaços de anúncio. Cada espaço tem um nível mínimo:
 * todos (leve em diante), eq (equilibrada em diante), int (intensiva em diante), hard.
 * O CSS mostra ou esconde conforme a classe ads-* do <body>.
 * Os anúncios extras do Hard (a cada 2 parágrafos, listas e lateral) entram pelo assets/portal.js.
 *
 * O que vai em cada espaço vem do plugin (Redação › Anúncios):
 * - com peça cadastrada, mostra a peça;
 * - sem peça, mostra a caixa cinza numerada só na Prévia ou para a equipe com ?posicoes=1;
 * - com os anúncios no ar, espaço sem peça não aparece.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dt_ver_posicoes() {
	return function_exists( 'dp_ver_posicoes' ) && dp_ver_posicoes();
}

/** Mostra caixas cinza nos espaços sem peça? */
function dt_mostra_vagas() {
	$modo = function_exists( 'dp_anuncios_modo' ) ? dp_anuncios_modo() : 'previa';
	return $modo === 'previa' || dt_ver_posicoes();
}

function dt_ad_rotulo( $pos ) {
	return function_exists( 'dp_pos_rotulo' ) ? dp_pos_rotulo( $pos ) : '';
}

/** Caixa cinza com o número e o nome da posição. */
function dt_ad_vaga( $w, $h, $pos, $mw = 320, $mh = 100 ) {
	$rot = dt_ad_rotulo( $pos );
	$partes = $rot ? explode( ' · ', $rot, 2 ) : array();
	$num = $partes ? '<b class="ad-n">' . esc_html( $partes[0] ) . '</b>' : '';
	$nome = isset( $partes[1] ) ? '<span class="ad-nome">' . esc_html( $partes[1] ) . '</span>' : '';
	if ( $w >= 728 ) {
		return sprintf( '<div class="ad-box ad-wide" style="--ar:%1$d/%2$d;--mw:%1$dpx"><span class="d">%5$s%6$s<span class="ad-tam">%1$d × %2$d</span></span><span class="m">%5$s<span class="ad-tam">%3$d × %4$d</span></span></div>', $w, $h, $mw, $mh, $num, $nome );
	}
	return sprintf( '<div class="ad-box" style="aspect-ratio:%1$d/%2$d;max-width:%1$dpx">%3$s%4$s<span class="ad-tam">%1$d × %2$d</span></div>', $w, $h, $num, $nome );
}

function dt_ad( $w, $h, $pos, $cls = '', $nivel = 'todos' ) {
	if ( dt_nivel() === 'nenhum' ) {
		return '';
	}
	$nv   = array( 'todos' => '', 'eq' => ' nv-eq', 'int' => ' nv-int', 'hard' => ' nv-hard' )[ $nivel ];
	$peca = function_exists( 'dp_anuncio_peca' ) ? dp_anuncio_peca( $pos ) : '';
	if ( $peca ) {
		$num = dt_ver_posicoes() ? '<span class="ad-num">' . esc_html( dt_ad_rotulo( $pos ) ) . '</span>' : '';
		return sprintf( '<div class="ad tem-peca %s%s" data-componente="anuncio" data-posicao="%s"><span class="ad-label">Publicidade</span>%s%s</div>', esc_attr( $cls ), $nv, esc_attr( $pos ), $num, $peca );
	}
	if ( ! dt_mostra_vagas() ) {
		return '';
	}
	return sprintf( '<div class="ad %s%s" data-componente="anuncio" data-posicao="%s" data-tamanho="%dx%d"><span class="ad-label">Publicidade</span>%s</div>', esc_attr( $cls ), $nv, esc_attr( $pos ), $w, $h, dt_ad_vaga( $w, $h, $pos ) );
}

function dt_ad_topo() {
	$t = dt_ad( 970, 90, 'topo' );
	$b = dt_ad( 970, 250, 'billboard' );
	return ( $t ? '<div class="ad-topo">' . $t . '</div>' : '' ) . ( $b ? '<div class="ad-faixa wrap nv-hard">' . $b . '</div>' : '' );
}
function dt_ad_faixa( $pos, $nivel ) {
	$a = dt_ad( 970, 90, $pos );
	return $a ? '<div class="ad-faixa wrap nv-' . ( $nivel === 'eq' ? 'eq' : 'int' ) . '">' . $a . '</div>' : '';
}
function dt_ad_lat( $pos = 'lateral' ) { return dt_ad( 300, 250, $pos, '', 'eq' ); }
function dt_ad_half( $pos = 'half-page', $nivel = 'eq' ) { return dt_ad( 300, 600, $pos, '', $nivel ); }
function dt_ad_inline( $pos, $nivel = 'eq' ) { return dt_ad( 300, 250, $pos, 'ad-inline', $nivel ); }
function dt_ad_mobile( $pos = 'mobile' ) { return dt_ad( 320, 100, $pos, 'ad-inline only-mobile', 'eq' ); }

function dt_ad_rodape_hard() {
	$a = dt_ad( 970, 250, 'rodape-2' );
	return $a ? '<div class="ad-faixa wrap nv-hard">' . $a . '</div>' : '';
}
function dt_ad_ancora() {
	if ( dt_nivel() === 'nenhum' ) return '';
	$peca = function_exists( 'dp_anuncio_peca' ) ? dp_anuncio_peca( 'ancora' ) : '';
	if ( ! $peca && ! dt_mostra_vagas() ) return '';
	$miolo = $peca ?: dt_ad_vaga( 728, 90, 'ancora', 320, 50 );
	return '<div class="ad-ancora nv-hard' . ( $peca ? ' tem-peca' : '' ) . '" data-componente="anuncio" data-posicao="ancora">'
		. '<button type="button" class="fecha-ancora" aria-label="Fechar anúncio">×</button>'
		. '<span class="ad-label">Publicidade</span>' . $miolo . '</div>';
}

/** Barra de prévia dos níveis: só para quem edita o portal. */
function dt_barra_niveis() {
	if ( ! current_user_can( 'edit_posts' ) || dt_nivel() === 'nenhum' ) return '';
	$b = '';
	foreach ( array( 'leve' => 'Leve', 'equilibrada' => 'Equilibrada', 'intensiva' => 'Intensiva', 'hard' => 'Hard' ) as $k => $n ) {
		$b .= '<button type="button" data-nivel="' . $k . '">' . $n . '</button>';
	}
	return '<div class="nivel-bar" role="group" aria-label="Prévia do nível de anúncios"><span>' . ( dt_ver_posicoes() ? 'Posições (só você vê)' : 'Prévia (só editores)' ) . '</span>' . $b . '</div>';
}

/**
 * Anúncios dentro do texto: equilibrada após o 2º parágrafo; intensiva também após o 6º.
 */
function dt_conteudo_com_anuncios( $html ) {
	if ( dt_nivel() === 'nenhum' ) return $html;
	$partes = preg_split( '~(</p>)~i', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	$out = '';
	$n = 0;
	for ( $i = 0; $i < count( $partes ); $i++ ) {
		$out .= $partes[ $i ];
		if ( strtolower( $partes[ $i ] ) === '</p>' ) {
			$n++;
			if ( $n === 2 ) $out .= dt_ad_inline( 'inline-1' ) . dt_ad_mobile();
			if ( $n === 6 ) $out .= dt_ad_inline( 'inline-2', 'int' );
		}
	}
	return $out;
}
