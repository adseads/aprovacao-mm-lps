<?php
/**
 * Etapa 5 dos ajustes (dia do lançamento, 11/12/2026).
 * - Campanhas em rodízio com as peças da pasta "Anúncios portal – 5 campanhas".
 * - Posições vazias passam a mostrar as campanhas; anúncios no ar.
 * - Newsletter passa a se chamar Radar Diálogos Estruturantes.
 * - Expediente sem "Demais nomes a definir".
 * - Lista de autores com foto pequena.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once DP_DIR . 'inc/ajustes-2.php';

function dp_ajustes_5() {
	$GLOBALS['dp_sem_aviso'] = true;
	dp_ajuste5_campanhas();
	dp_ajuste5_newsletter();
	dp_ajuste5_textos();
	dp_ajuste5_fotos();
	update_option( 'dp_ajustes_aviso', 1 );
	unset( $GLOBALS['dp_sem_aviso'] );
}

/** Campanhas do lançamento. Links em branco ficam para a equipe colar na Redação. */
function dp_ajuste5_lista() {
	return array(
		'premiacao-hoje'       => array( 'Premiação 2026: hoje (11/12)', '', 'Hoje: Premiação Diálogos Estruturantes 2026. Infraestrutura, Portos, Aeroportos e Agro. 11/12, 10h30, B Hotel, Brasília.', '2026-12-11', '2026-12-11', '' ),
		'instituto-lancamento' => array( 'Lançamento do Instituto', '/instituto-idedis/', 'Nasce o Instituto Diálogos Estruturantes. Conheça o Instituto.', '2026-12-11', '', '' ),
		'agro-ribeiro'         => array( 'Agro Ribeiro Fazendas', '', 'Agro Ribeiro Fazendas: quem compra terra, compra muito mais que hectares. Conheça as fazendas.', '2026-12-11', '', '' ),
		'mm-lexis'             => array( 'M&M Lexis: publique seu livro', '', 'Publique seu livro pela M&M Lexis. Fale com a editora.', '2026-12-11', '', '' ),
		'premiacao-pos-evento' => array( 'Premiação 2026: pós-evento', '', 'Premiação 2026: conheça os homenageados. Ver cobertura.', '2026-12-12', '', '1' ),
	);
}

function dp_ajuste5_campanhas() {
	$todas = dp_campanhas();
	$novas = array();
	foreach ( dp_ajuste5_lista() as $id => $v ) {
		if ( isset( $todas[ $id ] ) ) {
			continue;
		}
		$imgs = array();
		foreach ( array_keys( dp_campanha_tamanhos() ) as $t ) {
			$img = dp_ajuste_foto( 'anuncios/anuncio-' . $id . '-' . $t . '.png', $v[0] . ' ' . $t, $v[2] );
			if ( $img ) {
				$imgs[ $t ] = $img;
			}
		}
		if ( ! $imgs ) {
			continue;
		}
		$todas[ $id ] = array( 'nome' => $v[0], 'link' => $v[1], 'alt' => $v[2], 'nova_aba' => strpos( $v[1], '/' ) === 0 ? '' : '1', 'inicio' => $v[3], 'fim' => $v[4], 'pausada' => $v[5], 'imgs' => $imgs );
		$novas[] = $v[0] . ( $v[5] ? ' (pausada)' : '' );
	}
	update_option( 'dp_campanhas', $todas, false );
	if ( $novas ) {
		dp_rel( 'Campanhas em rodízio cadastradas (Redação › Anúncios): ' . implode( '; ', $novas ) . '.' );
	}
	$sem_link = array();
	foreach ( $todas as $id => $c ) {
		if ( empty( $c['link'] ) && empty( $c['pausada'] ) ) {
			$sem_link[] = $c['nome'];
		}
	}
	if ( $sem_link ) {
		dp_rel( 'Campanhas sem link (o anúncio aparece, mas não leva a lugar nenhum): ' . implode( '; ', $sem_link ) . '. Cole o link em Redação › Anúncios › nome da campanha.', false );
	}
	if ( isset( $todas['premiacao-pos-evento'] ) && ! empty( $todas['premiacao-pos-evento']['pausada'] ) ) {
		dp_rel( 'A campanha "Premiação 2026: pós-evento" ficou pausada: a arte ainda tem a caixa "FOTO OFICIAL DO ENCONTRO" e "Foto: [crédito]". Troque as peças pela arte final e desmarque "Pausada".', false );
	}

	// Posições vazias passam a mostrar as campanhas.
	$pos = dp_anuncios_salvos();
	$n   = 0;
	foreach ( array_keys( dp_posicoes() ) as $k ) {
		$a = dp_anuncio_dados( $k );
		if ( $a['tipo'] === 'vazio' ) {
			$a['tipo'] = 'rodizio';
			$pos[ $k ] = $a;
			$n++;
		}
	}
	update_option( 'dp_anuncios', $pos, false );
	if ( $n ) {
		dp_rel( $n . ' posições de anúncio que estavam vazias passaram a mostrar as campanhas em rodízio. Quais aparecem em cada página depende do nível de anúncios.' );
	}
	$c = dp_config();
	if ( $c['anuncios_modo'] !== 'ativo' ) {
		$c['anuncios_modo'] = 'ativo';
		update_option( 'dialogos_portal', $c );
		dp_rel( 'Anúncios no ar (Redação › Anúncios › Situação: No ar). Para tirar todos de uma vez: Situação › Desligados.' );
	}
}

function dp_ajuste5_newsletter() {
	$c = dp_config();
	if ( in_array( trim( (string) $c['nome_newsletter'] ), array( '', 'A Minuta', 'Minuta' ), true ) ) {
		$c['nome_newsletter'] = 'Radar Diálogos Estruturantes';
		update_option( 'dialogos_portal', $c );
		dp_rel( 'Newsletter renomeada para Radar Diálogos Estruturantes (Configurações › Portal › Nome da newsletter).' );
	}
}

/** Trocas de texto nas páginas (o texto anterior fica nas revisões). */
function dp_ajuste5_textos() {
	$trocas = array(
		'newsletter A Minuta'                                 => 'newsletter Radar Diálogos Estruturantes',
		'Newsletter A Minuta'                                 => 'Newsletter Radar Diálogos Estruturantes',
		'<strong>Newsletter A Minuta</strong>'                => '<strong>Newsletter Radar Diálogos Estruturantes</strong>',
		' Demais nomes a definir.'                            => '',
		'Demais nomes a definir.'                             => '',
	);
	$paginas = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1 ) );
	$mudou   = array();
	foreach ( $paginas as $p ) {
		$novo = strtr( $p->post_content, $trocas );
		if ( $novo !== $p->post_content ) {
			wp_save_post_revision( $p->ID );
			wp_update_post( array( 'ID' => $p->ID, 'post_content' => $novo ) );
			$mudou[] = $p->post_title;
		}
	}
	if ( $mudou ) {
		dp_rel( 'Textos atualizados (nome da newsletter e Expediente sem "Demais nomes a definir"): ' . implode( ', ', $mudou ) . '.' );
	}
}

function dp_ajuste5_fotos() {
	$pequenas = array();
	foreach ( get_users( array( 'number' => -1, 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
		$f = function_exists( 'dp_foto_autor' ) ? dp_foto_autor( $u->ID ) : 0;
		if ( $f && dp_foto_pequena( $f ) ) {
			$m = wp_get_attachment_metadata( $f );
			$pequenas[] = $u->display_name . ' (' . (int) $m['width'] . ' × ' . (int) $m['height'] . ' px)';
		}
	}
	if ( $pequenas ) {
		dp_rel( 'Fotos de autor pequenas, que ficam borradas no topo dos artigos (o ideal é 900 × 1200 px ou maior): ' . implode( '; ', $pequenas ) . '. Troque em Redação › Autores (aparecem com a etiqueta "Foto pequena").', false );
	}
}
