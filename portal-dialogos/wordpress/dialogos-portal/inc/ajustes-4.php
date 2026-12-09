<?php
/**
 * Etapa 4 dos ajustes (pedidos de 09/12/2026).
 * - Garante a página do Instituto IDEDIS (se a etapa 3 não chegou a criá-la).
 * - Completa a 6ª edição, caso a etapa 3 tenha parado no meio (só cria o que falta).
 * - Novo texto do Quem somos, a partir da ficha de produto do Diálogos Estruturantes.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once DP_DIR . 'inc/ajustes-2.php';
require_once DP_DIR . 'inc/ajustes-3.php';

function dp_ajustes_4() {
	$GLOBALS['dp_sem_aviso'] = true;
	$tinha = (bool) get_page_by_path( 'instituto-idedis' );
	dp_ajuste3_instituto();
	if ( $tinha ) {
		dp_rel( 'Página do Instituto IDEDIS conferida: está em /instituto-idedis/ (Páginas › Instituto IDEDIS).' );
	}
	$p = get_page_by_path( 'instituto-idedis' );
	if ( $p && $p->post_status !== 'publish' ) {
		wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'publish' ) );
		dp_rel( 'Página do Instituto IDEDIS estava como rascunho; foi publicada.' );
	}
	dp_ajuste4_quem_somos();
	// 6ª edição: só refaz se algum item ficou faltando (etapa 3 interrompida).
	$m = json_decode( (string) file_get_contents( DP_DIR . 'ajustes/edicao-06/edicao.json' ), true );
	$faltam = 0;
	foreach ( (array) ( $m['itens'] ?? array() ) as $it ) {
		if ( ! dp_post_por_slug( $it['slug'], $it['tipo'] ) ) {
			$faltam++;
		}
	}
	if ( $faltam ) {
		dp_ajuste3_edicao_6();
	}
	flush_rewrite_rules( false );
	update_option( 'dp_ajustes_aviso', 1 );
	unset( $GLOBALS['dp_sem_aviso'] );
}

function dp_ajuste4_quem_somos() {
	$p = get_page_by_path( 'quem-somos' );
	if ( ! $p ) {
		return;
	}
	// Só troca se o texto ainda é o original da instalação (ninguém editou à mão).
	if ( strpos( $p->post_content, 'publicação da M&amp;M Lexis Editora, com sede em Brasília' ) === false ) {
		if ( ! get_page_by_path( 'quem-somos-texto-novo' ) ) {
			wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => 'Quem somos (texto novo para copiar)',
				'post_name'    => 'quem-somos-texto-novo',
				'post_content' => (string) file_get_contents( DP_DIR . 'ajustes/quem-somos.html' ),
			) );
		}
		dp_rel( 'Quem somos: o texto já tinha sido editado por alguém, então não troquei. O texto novo, feito a partir da ficha de produto, ficou no rascunho "Quem somos (texto novo para copiar)" em Páginas: copie o que quiser para o Quem somos e depois apague o rascunho.', false );
		return;
	}
	wp_save_post_revision( $p->ID );
	wp_update_post( array( 'ID' => $p->ID, 'post_content' => (string) file_get_contents( DP_DIR . 'ajustes/quem-somos.html' ) ) );
	dp_rel( 'Quem somos reescrito a partir da ficha de produto: plataforma, como nasceu, missão, os quatro pilares, formatos e público. Expediente, princípios, Anuncie e Contato mantidos. O texto anterior fica nas revisões da página.' );
}
