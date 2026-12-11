<?php
/**
 * Ajustes automáticos que rodam uma única vez depois de atualizar o plugin.
 * 1. Editoria "No Direito" passa a se chamar "No Judiciário" (endereço /no-judiciario/; o antigo redireciona).
 * 2. Autores importados como Assinante viram Colaborador, para aparecerem na escolha de autores.
 * 3. Usuários importados com dois nomes ("Fulano e Beltrano") viram dois autores na mesma matéria.
 * Etapa 2 (inc/ajustes-2.php): ajustes da planilha do webdesigner de 07/12/2026.
 * O relatório do que foi feito fica em Ferramentas › Ajustes do portal.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DP_AJUSTES_VERSAO = 5;

/** Etapa 5 (dia do lançamento: campanhas, newsletter, Expediente, fotos pequenas): depois da etapa 4. */
add_action( 'admin_init', function () {
	if ( (int) get_option( 'dp_ajustes', 0 ) !== 4 || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'dp_ajustes', 5 );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	require_once DP_DIR . 'inc/ajustes-5.php';
	dp_ajustes_5();
	dp_limpar_cache();
}, 8 );

/** Etapa 4 (Instituto garantido, Quem somos novo, 6ª edição completada): logo depois da etapa 3. */
add_action( 'admin_init', function () {
	if ( (int) get_option( 'dp_ajustes', 0 ) !== 3 || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'dp_ajustes', 4 );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	require_once DP_DIR . 'inc/ajustes-4.php';
	dp_ajustes_4();
	dp_limpar_cache();
}, 7 );

/** Etapa 3 (6ª edição, assinatura do Marinho, página do Instituto): logo depois da etapa 2. */
add_action( 'admin_init', function () {
	if ( (int) get_option( 'dp_ajustes', 0 ) !== 2 || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'dp_ajustes', 3 );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	require_once DP_DIR . 'inc/ajustes-3.php';
	dp_ajustes_3();
	dp_limpar_cache();
}, 6 );

/** Etapa 1 (leve): roda na primeira página aberta depois da atualização. */
add_action( 'init', function () {
	if ( (int) get_option( 'dp_ajustes', 0 ) >= 1 ) {
		return;
	}
	update_option( 'dp_ajustes', 1 );
	dp_ajuste_judiciario();
	dp_ajuste_colaboradores();
	dp_ajuste_autores_juntos();
	dp_limpar_cache();
}, 20 );

/** Etapa 2 (envia fotos): roda na primeira tela do painel aberta por um administrador. */
add_action( 'admin_init', function () {
	if ( (int) get_option( 'dp_ajustes', 0 ) >= 2 || (int) get_option( 'dp_ajustes', 0 ) < 1 || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'dp_ajustes', 2 );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	require_once DP_DIR . 'inc/ajustes-2.php';
	dp_ajustes_2();
	dp_limpar_cache();
}, 5 );

function dp_limpar_cache() {
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	}
	do_action( 'litespeed_purge_all' );
}

function dp_ajuste_judiciario() {
	$t = get_term_by( 'slug', 'no-direito', 'category' );
	if ( ! $t || get_term_by( 'slug', 'no-judiciario', 'category' ) ) {
		return;
	}
	wp_update_term( $t->term_id, 'category', array( 'name' => 'No Judiciário', 'slug' => 'no-judiciario' ) );
}

function dp_ajuste_colaboradores() {
	$assinantes = get_users( array( 'role' => 'subscriber', 'fields' => 'ID' ) );
	foreach ( $assinantes as $uid ) {
		$u = get_userdata( $uid );
		if ( $u && count( (array) $u->roles ) === 1 && count_user_posts( $uid, 'post' ) > 0 ) {
			$u->set_role( 'contributor' );
		}
	}
}

function dp_ajuste_autores_juntos() {
	foreach ( get_users( array( 'role__in' => array( 'subscriber', 'contributor' ) ) ) as $u ) {
		$nomes = preg_split( '/\s*,\s*|\s+e\s+/u', trim( $u->display_name ) );
		if ( count( $nomes ) < 2 || count( $nomes ) > DP_MAX_AUTORES ) {
			continue;
		}
		// Só separa quando cada parte parece um nome completo (nome e sobrenome).
		foreach ( $nomes as $n ) {
			if ( count( preg_split( '/\s+/', $n ) ) < 2 ) {
				continue 2;
			}
		}
		$posts = get_posts( array( 'author' => $u->ID, 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
		if ( ! $posts ) {
			continue;
		}
		$ids = array();
		foreach ( $nomes as $n ) {
			$id = dp_achar_autor_por_nome( $n ) ?: dp_criar_autor( $n );
			if ( $id ) {
				$ids[] = $id;
			}
		}
		if ( count( $ids ) !== count( $nomes ) ) {
			continue;
		}
		global $wpdb;
		foreach ( $posts as $pid ) {
			// Direto no banco, para a matéria não ganhar "Atualizado em".
			$wpdb->update( $wpdb->posts, array( 'post_author' => $ids[0] ), array( 'ID' => $pid ) );
			clean_post_cache( $pid );
			dp_salvar_coautores( $pid, array_slice( $ids, 1 ) );
		}
		// O usuário com os dois nomes fica sem matérias: vira Assinante para sair da lista de autores.
		$u->set_role( 'subscriber' );
	}
}

/* ---------- Relatório: Ferramentas › Ajustes do portal ---------- */
add_action( 'admin_menu', function () {
	add_management_page( 'Ajustes do portal', 'Ajustes do portal', 'manage_options', 'dp-ajustes', function () {
		delete_option( 'dp_ajustes_aviso' );
		$r = (array) get_option( 'dp_ajustes_relatorio', array() );
		echo '<div class="wrap"><h1>Ajustes do portal</h1><p>O que as atualizações do plugin fizeram sozinhas (planilha do webdesigner de 07/12, pedidos de 08/12 e 09/12 e ajustes do dia do lançamento, 11/12/2026). Os textos alterados guardam a versão anterior nas revisões de cada matéria.</p>';
		if ( ! $r ) {
			echo '<p>Nenhum ajuste registrado.</p></div>';
			return;
		}
		echo '<table class="widefat striped" style="max-width:980px"><tbody>';
		foreach ( $r as $l ) {
			printf( '<tr><td style="width:28px">%s</td><td>%s</td></tr>', $l[0] === 'ok' ? '✅' : '⚠️', esc_html( $l[1] ) );
		}
		echo '</tbody></table><p>⚠️ = precisa de uma ação sua ou da redação.</p></div>';
	} );
} );
add_action( 'admin_notices', function () {
	if ( get_option( 'dp_ajustes_aviso' ) && current_user_can( 'manage_options' ) ) {
		echo '<div class="notice notice-success"><p><b>Portal atualizado.</b> Os ajustes da planilha foram aplicados. <a href="' . esc_url( admin_url( 'tools.php?page=dp-ajustes' ) ) . '">Ver o que mudou</a></p></div>';
	}
} );
