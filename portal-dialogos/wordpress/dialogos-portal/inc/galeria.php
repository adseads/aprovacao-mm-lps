<?php
/**
 * Galeria de fotos das matérias (coberturas de eventos): até DP_GALERIA_MAX fotos, guardadas no campo dp_galeria
 * (IDs separados por vírgula, na ordem escolhida). A Redação edita; o tema mostra.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'DP_GALERIA_MAX' ) ) {
	define( 'DP_GALERIA_MAX', 30 );
}

function dp_galeria_ids( $post_id ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, 'dp_galeria', true ) ) ) );
	return array_slice( array_values( array_unique( $ids ) ), 0, DP_GALERIA_MAX );
}

add_action( 'init', function () {
	foreach ( array( 'dp_galeria', 'dp_galeria_credito' ) as $k ) {
		register_post_meta( 'post', $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => function () {
			return current_user_can( 'edit_posts' );
		} ) );
	}
} );
