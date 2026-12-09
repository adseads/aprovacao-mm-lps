<?php
/**
 * Ajustes de 08/12/2026, aplicados uma única vez:
 * 1. 6ª edição da revista no portal, com data de setembro (matérias, artigos, podcasts, autores, fotos, PDF e sumário).
 * 2. Matérias assinadas como "Redação" passam a ser de Luiz Roberto Marinho.
 * 3. Página do Instituto IDEDIS, com o conteúdo público da ficha de produto.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
require_once DP_DIR . 'inc/ajustes-2.php';

function dp_ajustes_3() {
	$GLOBALS['dp_sem_aviso'] = true; // a importação não dispara e-mail de "publicado"
	dp_ajuste3_instituto(); // primeiro: é rápida e não pode ficar para trás se a importação demorar
	dp_ajuste3_marinho();
	dp_ajuste3_edicao_6();
	flush_rewrite_rules( false );
	update_option( 'dp_ajustes_aviso', 1 );
	unset( $GLOBALS['dp_sem_aviso'] );
}

function dp_meta_acf( $id, $campos ) {
	foreach ( $campos as $k => $v ) {
		if ( $v === '' || $v === null ) {
			continue;
		}
		update_post_meta( $id, $k, $v );
		update_post_meta( $id, '_' . $k, 'field_' . $k );
	}
}

function dp_ajuste3_autor( $nome, $dados ) {
	$uid = dp_achar_autor_por_nome( $nome ) ?: dp_criar_autor( $nome );
	if ( ! $uid ) {
		return 0;
	}
	if ( ! empty( $dados['cargo'] ) && trim( (string) get_user_meta( $uid, 'dp_cargo', true ) ) === '' ) {
		update_user_meta( $uid, 'dp_cargo', $dados['cargo'] );
		update_user_meta( $uid, '_dp_cargo', 'field_dp_cargo' );
	}
	if ( ! empty( $dados['bio'] ) && trim( (string) get_the_author_meta( 'description', $uid ) ) === '' ) {
		wp_update_user( array( 'ID' => $uid, 'description' => $dados['bio'] ) );
	}
	if ( ! empty( $dados['foto'] ) && ! dp_foto_autor( $uid ) ) {
		$f = dp_ajuste_foto( 'edicao-06/' . $dados['foto'], $nome, $nome );
		if ( $f ) {
			update_user_meta( $uid, 'dp_foto', $f );
			update_user_meta( $uid, '_dp_foto', 'field_dp_foto' );
		}
	}
	$u = get_userdata( $uid );
	if ( $u && in_array( 'subscriber', (array) $u->roles, true ) ) {
		$u->set_role( 'contributor' );
	}
	return $uid;
}

/* ---------- 1. 6ª edição ---------- */
function dp_ajuste3_edicao_6() {
	$dir = DP_DIR . 'ajustes/edicao-06/';
	$m = json_decode( (string) file_get_contents( $dir . 'edicao.json' ), true );
	if ( ! $m ) {
		dp_rel( '6ª edição: não consegui ler os dados da edição.', false );
		return;
	}
	$autores = array();
	foreach ( $m['autores'] as $nome => $d ) {
		$autores[ $nome ] = dp_ajuste3_autor( $nome, $d );
	}
	$marinho = dp_achar_autor_por_nome( 'Luiz Roberto Marinho' ) ?: dp_criar_autor( 'Luiz Roberto Marinho' );
	$autores['Luiz Roberto Marinho'] = $marinho;
	$cat = function ( $slug ) {
		$t = get_term_by( 'slug', $slug, 'category' );
		return $t ? (int) $t->term_id : 0;
	};

	$criados = array();
	$ids = array();
	foreach ( $m['itens'] as $it ) {
		$tipo = $it['tipo'];
		$existe = dp_post_por_slug( $it['slug'], $tipo );
		if ( $existe ) {
			$ids[ $it['slug'] ] = $existe->ID;
			continue;
		}
		$autor = $autores[ $it['autores'][0] ] ?? $marinho;
		$id = wp_insert_post( array(
			'post_type'     => $tipo,
			'post_status'   => 'publish',
			'post_title'    => $it['titulo'],
			'post_name'     => $it['slug'],
			'post_author'   => $autor,
			'post_date'     => $it['data'],
			'post_date_gmt' => get_gmt_from_date( $it['data'] ),
			'post_content'  => '',
			'post_excerpt'  => $it['linha_fina'],
		), true );
		if ( is_wp_error( $id ) ) {
			dp_rel( '6ª edição: não consegui criar "' . $it['titulo'] . '": ' . $id->get_error_message(), false );
			continue;
		}
		$ids[ $it['slug'] ] = $id;
		$criados[] = $it['titulo'];
		$cats = array_values( array_filter( array_merge( array( $cat( $it['editoria'] ) ), array_map( $cat, $it['outras'] ?? array() ) ) ) );
		if ( $cats ) {
			wp_set_post_categories( $id, $cats );
			update_post_meta( $id, 'dp_editoria', $cats[0] );
		}
		if ( ! empty( $it['temas'] ) ) {
			wp_set_post_tags( $id, $it['temas'] );
		}
		if ( $tipo === 'episodio' ) {
			dp_meta_acf( $id, array(
				'dp_numero'          => (string) $it['numero'],
				'dp_linha_fina'      => $it['linha_fina'],
				'dp_convidado'       => $it['convidado'],
				'dp_convidado_cargo' => $it['convidado_cargo'],
			) );
		} else {
			dp_meta_acf( $id, array(
				'dp_modelo'     => $it['modelo'],
				'dp_chapeu'     => $it['chapeu'] ?? '',
				'dp_linha_fina' => $it['linha_fina'],
				'dp_legenda'    => $it['legenda'] ?? '',
			) );
		}
		if ( ! empty( $it['foto'] ) ) {
			$f = dp_ajuste_foto( 'edicao-06/' . $it['foto'], $it['legenda'] ?? $it['titulo'], $it['legenda'] ?? $it['titulo'] );
			if ( $f ) {
				set_post_thumbnail( $id, $f );
			}
		}
		$coaut = array_slice( $it['autores'], 1 );
		if ( $coaut && $tipo === 'post' ) {
			dp_salvar_coautores( $id, array_filter( array_map( function ( $n ) use ( $autores ) { return $autores[ $n ] ?? 0; }, $coaut ) ) );
		}
	}
	// Textos (depois de criar tudo, para os links entre matérias funcionarem)
	global $wpdb;
	foreach ( $m['itens'] as $it ) {
		$id = $ids[ $it['slug'] ] ?? 0;
		if ( ! $id || trim( (string) get_post_field( 'post_content', $id ) ) !== '' ) {
			continue;
		}
		$html = (string) file_get_contents( $dir . $it['slug'] . '.html' );
		$html = preg_replace_callback( '~\{\{FOTO:([a-z0-9-]+)\}\}~', function ( $x ) {
			$f = dp_ajuste_foto( 'edicao-06/' . $x[1], $x[1], '' );
			return $f ? wp_get_attachment_image( $f, 'large', false, array( 'class' => 'wp-image-' . $f ) ) : '';
		}, $html );
		$html = preg_replace_callback( '~\{\{POST:([a-z0-9-]+)\}\}~', function ( $x ) use ( $ids ) {
			return isset( $ids[ $x[1] ] ) ? esc_url( get_permalink( $ids[ $x[1] ] ) ) : '#';
		}, $html );
		$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => $id ) );
		clean_post_cache( $id );
	}
	if ( $criados ) {
		dp_rel( '6ª edição: publicadas com data de 15/09/2026: ' . implode( '; ', $criados ) . '.' );
	}
	dp_rel( '6ª edição: os três podcasts entraram como episódios 01, 02 e 03 (na ordem da revista) e ainda sem vídeo nem link do Spotify. Confira a numeração e cole os links em Podcast › cada episódio.', false );
	dp_rel( '6ª edição: o nome do articulista ficou "Tarciso Dal Maso", como no texto da revista (a placa da foto diz "Dal Maso Jardim"). Confirme com a redação.', false );

	// Página da edição: carta da editora + editorial, capa, PDF, folhear, mês e sumário
	$e6 = dp_post_por_slug( 'edicao-06', 'edicao' );
	if ( ! $e6 ) {
		dp_rel( 'Não achei a página da 6ª edição (Revista › 6ª edição).', false );
		return;
	}
	if ( strpos( $e6->post_content, 'Carta da Editora' ) === false ) {
		dp_trocar_conteudo( $e6, (string) file_get_contents( $dir . 'carta-e-editorial.html' ) );
	}
	$wpdb->update( $wpdb->posts, array( 'post_date' => $m['data_edicao'], 'post_date_gmt' => get_gmt_from_date( $m['data_edicao'] ) ), array( 'ID' => $e6->ID ) );
	clean_post_cache( $e6->ID );
	$campos = array( 'dp_mes' => $m['mes'] );
	if ( ! get_post_meta( $e6->ID, 'dp_folhear', true ) ) {
		$campos['dp_folhear'] = $m['folhear'];
	}
	if ( ! get_post_meta( $e6->ID, 'dp_pdf', true ) ) {
		$pdf = dp_ajuste_foto( 'edicao-06/revista-dialogos-estruturantes-6a-edicao.pdf', 'Revista Diálogos Estruturantes — 6ª edição (PDF)', '' );
		if ( $pdf ) {
			$campos['dp_pdf'] = $pdf;
		}
	}
	dp_meta_acf( $e6->ID, $campos );
	// Capa: troca a montagem (revista em perspectiva) pela capa de frente, da própria revista
	$capa_atual = (int) get_post_thumbnail_id( $e6 );
	if ( ! $capa_atual || ! wp_get_attachment_image_url( $capa_atual ) || get_post_meta( $capa_atual, '_dp_ajuste_foto', true ) === 'revista-ed06' ) {
		$f = dp_ajuste_foto( 'edicao-06/capa-6a-edicao', 'Capa da 6ª edição', 'Capa da 6ª edição da revista Diálogos Estruturantes: O impacto dos conflitos internacionais no desenvolvimento do país' );
		if ( $f ) {
			set_post_thumbnail( $e6, $f );
		}
	}
	$sum = array();
	foreach ( $m['sumario'] as $sec ) {
		$lista = array();
		foreach ( $sec[1] as $s ) {
			$s = preg_replace( '/^episodio:/', '', $s );
			if ( isset( $ids[ $s ] ) ) {
				$lista[] = $ids[ $s ];
			}
		}
		if ( $lista ) {
			$sum[] = array( 'secao' => $sec[0], 'ids' => $lista );
		}
	}
	update_post_meta( $e6->ID, 'dp_sumario', wp_slash( wp_json_encode( $sum, JSON_UNESCAPED_UNICODE ) ) );
	dp_rel( '6ª edição: página com Carta da Editora, Editorial, sumário com links, capa, PDF para baixar, botão "Folhear a revista" (Heyzine) e mês corrigido para setembro de 2026.' );
	dp_rel( '6ª edição: a seção "O que vem por aí" (setembro a novembro) não entrou, porque as datas já passaram.', false );
}

/* ---------- 2. Assinatura de Luiz Roberto Marinho ---------- */
function dp_ajuste3_marinho() {
	$marinho = dp_achar_autor_por_nome( 'Luiz Roberto Marinho' );
	$redacao = dp_achar_autor_por_nome( 'Redação' );
	if ( ! $marinho || ! $redacao || $marinho === $redacao ) {
		return;
	}
	global $wpdb;
	$ids = get_posts( array( 'post_type' => array( 'post', 'episodio' ), 'post_status' => 'any', 'author' => $redacao, 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		$wpdb->update( $wpdb->posts, array( 'post_author' => $marinho ), array( 'ID' => $id ) );
		clean_post_cache( $id );
	}
	if ( $ids ) {
		dp_rel( count( $ids ) . ' matéria(s) assinadas como "Redação" passaram a ser de Luiz Roberto Marinho. Se alguma não for dele, troque o autor na Redação.' );
	}
}

/* ---------- 3. Página do Instituto IDEDIS ---------- */
function dp_ajuste3_instituto() {
	if ( get_page_by_path( 'instituto-idedis' ) ) {
		return;
	}
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Instituto IDEDIS',
		'post_name'    => 'instituto-idedis',
		'post_excerpt' => 'Pesquisa aplicada, formação e diálogo para aprimorar os setores estruturantes do Brasil e qualificar as decisões sobre leis, regulação e políticas públicas.',
		'post_content' => (string) file_get_contents( DP_DIR . 'ajustes/instituto.html' ),
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-instituto.php' );
		dp_rel( 'Página do Instituto IDEDIS publicada em /instituto-idedis/, com o conteúdo público da ficha de produto. Os selos "Uma iniciativa Instituto IDEDIS" do site levam a ela. Para editar: Páginas › Instituto IDEDIS.' );
	}
}
