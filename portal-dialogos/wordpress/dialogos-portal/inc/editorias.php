<?php
/**
 * Editoria principal da matéria (meta dp_editoria = ID da categoria).
 * Ela define o endereço (/editoria/titulo/), o selo e a cor. As outras editorias marcadas
 * são secundárias: a matéria aparece também na lista delas.
 * Endereços antigos (editoria renomeada ou matéria que trocou de editoria) redirecionam com 301.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Categoria principal válida da matéria, ou null. */
function dp_editoria_principal( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}
	$id = (int) get_post_meta( $post->ID, 'dp_editoria', true );
	if ( $id && has_category( $id, $post ) ) {
		return get_term( $id, 'category' );
	}
	return null;
}

function dp_definir_editoria( $post_id, $term_id ) {
	$term_id = (int) $term_id;
	if ( $term_id && get_term( $term_id, 'category' ) ) {
		update_post_meta( $post_id, 'dp_editoria', $term_id );
		wp_set_post_categories( $post_id, array_unique( array_merge( array( $term_id ), wp_get_post_categories( $post_id ) ) ) );
	}
}

/** O endereço usa a editoria principal. */
add_filter( 'post_link_category', function ( $cat, $cats, $post ) {
	$p = dp_editoria_principal( $post );
	return $p && ! is_wp_error( $p ) ? $p : $cat;
}, 10, 3 );

/** Matéria sem editoria principal: a primeira marcada passa a ser a principal ao salvar. */
add_action( 'save_post_post', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || dp_editoria_principal( $post_id ) ) {
		return;
	}
	$cats = wp_get_post_categories( $post_id );
	if ( $cats ) {
		sort( $cats );
		update_post_meta( $post_id, 'dp_editoria', (int) $cats[0] );
	}
}, 20 );

/* Painel do WordPress: escolha da editoria principal */
add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'dp_editoria', 'Editoria principal', function ( $post ) {
		$atual = dp_editoria_principal( $post );
		wp_nonce_field( 'dp_editoria', 'dp_editoria_nonce' );
		echo '<select name="dp_editoria" style="width:100%"><option value="0">Primeira marcada</option>';
		foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) {
			printf( '<option value="%d"%s>%s</option>', (int) $c->term_id, selected( $atual ? $atual->term_id : 0, $c->term_id, false ), esc_html( $c->name ) );
		}
		echo '</select><p class="description">Define o endereço, o selo e a cor da matéria. Marque-a também em Categorias.</p>';
	}, 'post', 'side', 'high' );
} );
add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['dp_editoria_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_editoria_nonce'] ) ), 'dp_editoria' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$id = absint( $_POST['dp_editoria'] ?? 0 );
	if ( $id ) {
		dp_definir_editoria( $post_id, $id );
	} else {
		delete_post_meta( $post_id, 'dp_editoria' );
	}
}, 15 );

/**
 * Endereços que deixaram de existir: editoria renomeada (/tributos/ → /radar-tributario/)
 * e matéria que mudou de editoria (/infra/titulo/ → /radar-tributario/titulo/).
 */
add_action( 'template_redirect', function () {
	// Matéria aberta por um endereço com outra editoria (/regulacao/titulo/ quando a principal é No Judiciário): vai para o endereço certo.
	if ( is_singular( 'post' ) && ! is_preview() ) {
		$certo = wp_parse_url( get_permalink(), PHP_URL_PATH );
		$pedido = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore
		if ( $certo && $pedido && trailingslashit( $pedido ) !== trailingslashit( $certo ) && substr_count( trim( $pedido, '/' ), '/' ) === 1 ) {
			$qs = (string) ( $_SERVER['QUERY_STRING'] ?? '' ); // phpcs:ignore
			wp_safe_redirect( get_permalink() . ( $qs !== '' ? '?' . $qs : '' ), 301 );
			exit;
		}
		return;
	}
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	$partes = $path === '' ? array() : explode( '/', $path );
	$antigos = array( 'no-direito' => 'no-judiciario', 'tributos' => 'radar-tributario' );
	if ( isset( $partes[0] ) && $partes[0] === 'category' ) {
		array_shift( $partes );
	}
	// Matéria: /qualquer-editoria/titulo/
	if ( count( $partes ) === 2 ) {
		$p = get_page_by_path( sanitize_title( $partes[1] ), OBJECT, 'post' );
		if ( $p && $p->post_status === 'publish' ) {
			wp_safe_redirect( get_permalink( $p ), 301 );
			exit;
		}
	}
	// Editoria renomeada (com ou sem /page/N/)
	if ( $partes && isset( $antigos[ $partes[0] ] ) ) {
		$partes[0] = $antigos[ $partes[0] ];
		wp_safe_redirect( home_url( '/' . implode( '/', $partes ) . '/' ), 301 );
		exit;
	}
} );
