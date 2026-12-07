<?php
/**
 * Ajustes automáticos que rodam uma única vez depois de atualizar o plugin.
 * 1. Editoria "No Direito" passa a se chamar "No Judiciário" (endereço /no-judiciario/; o antigo redireciona).
 * 2. Autores importados como Assinante viram Colaborador, para aparecerem na escolha de autores.
 * 3. Usuários importados com dois nomes ("Fulano e Beltrano") viram dois autores na mesma matéria.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DP_AJUSTES_VERSAO = 1;

add_action( 'init', function () {
	if ( (int) get_option( 'dp_ajustes', 0 ) >= DP_AJUSTES_VERSAO ) {
		return;
	}
	update_option( 'dp_ajustes', DP_AJUSTES_VERSAO );
	dp_ajuste_judiciario();
	dp_ajuste_colaboradores();
	dp_ajuste_autores_juntos();
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	}
	do_action( 'litespeed_purge_all' );
}, 20 );

function dp_ajuste_judiciario() {
	$t = get_term_by( 'slug', 'no-direito', 'category' );
	if ( ! $t || get_term_by( 'slug', 'no-judiciario', 'category' ) ) {
		return;
	}
	wp_update_term( $t->term_id, 'category', array( 'name' => 'No Judiciário', 'slug' => 'no-judiciario' ) );
}

/** Endereços antigos da editoria continuam funcionando. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore
	if ( preg_match( '~^/(?:category/)?no-direito(/.*)?$~', $path, $m ) ) {
		wp_safe_redirect( home_url( '/no-judiciario' . ( $m[1] ?? '/' ) ), 301 );
		exit;
	}
} );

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
