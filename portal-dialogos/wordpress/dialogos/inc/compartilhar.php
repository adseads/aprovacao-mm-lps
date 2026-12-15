<?php
/**
 * Prévia de link (Open Graph e Twitter Card): é o que o WhatsApp, LinkedIn, Facebook e X leem
 * para mostrar foto, título e resumo quando alguém compartilha um link do portal.
 * Se um plugin de SEO (Yoast, Rank Math, AIOSEO, SEOPress) estiver ativo, ele cuida disso e este arquivo não faz nada.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_image_size( 'dt-og', 1200, 630, true );
} );

/** Imagem 1200 × 630 da foto destacada. Fotos antigas, de antes deste tamanho existir, ganham a versão na primeira visita. */
function dt_og_imagem( $att_id ) {
	$att_id = (int) $att_id;
	if ( ! $att_id ) {
		return null;
	}
	$meta = wp_get_attachment_metadata( $att_id );
	if ( empty( $meta['sizes']['dt-og'] ) && ! empty( $meta['width'] ) && $meta['width'] >= 600 ) {
		$arq = get_attached_file( $att_id );
		if ( $arq && file_exists( $arq ) ) {
			$novo = image_make_intermediate_size( $arq, 1200, 630, true );
			if ( $novo ) {
				$meta['sizes']['dt-og'] = $novo;
				wp_update_attachment_metadata( $att_id, $meta );
			}
		}
	}
	$img = wp_get_attachment_image_src( $att_id, empty( $meta['sizes']['dt-og'] ) ? 'large' : 'dt-og' );
	if ( ! $img ) {
		return null;
	}
	$alt = trim( (string) get_post_meta( $att_id, '_wp_attachment_image_alt', true ) );
	return array( 'url' => $img[0], 'w' => (int) $img[1], 'h' => (int) $img[2], 'alt' => $alt );
}

function dt_og_resumo( $texto ) {
	$texto = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $texto ) ) );
	return mb_strlen( $texto ) > 200 ? rtrim( mb_substr( $texto, 0, 197 ) ) . '…' : $texto;
}

add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		return;
	}
	$site   = get_bloginfo( 'name' );
	$tipo   = 'website';
	$titulo = wp_get_document_title();
	$resumo = get_bloginfo( 'description' );
	$url    = home_url( add_query_arg( array() ) );
	$img    = null;
	$extra  = array();

	if ( is_singular() ) {
		$p      = get_queried_object();
		$titulo = get_the_title( $p );
		$url    = get_permalink( $p );
		$fina   = function_exists( 'dt_linha_fina' ) ? dt_linha_fina( $p ) : '';
		$resumo = $fina ?: ( has_excerpt( $p ) ? get_the_excerpt( $p ) : wp_trim_words( $p->post_content, 35, '…' ) );
		$img    = dt_og_imagem( get_post_thumbnail_id( $p ) );
		if ( in_array( $p->post_type, array( 'post', 'episodio', 'publicacao', 'edicao' ), true ) ) {
			$tipo    = 'article';
			$extra[] = array( 'article:published_time', get_post_time( 'c', true, $p ) );
			$extra[] = array( 'article:modified_time', get_post_modified_time( 'c', true, $p ) );
			if ( function_exists( 'dt_ed' ) && function_exists( 'dt_ed_info' ) ) {
				$ed = dt_ed( $p );
				if ( $ed && ! in_array( $ed, array( 'uncategorized', 'sem-categoria' ), true ) ) {
					$extra[] = array( 'article:section', dt_ed_info( $ed )[0] );
				}
			}
		}
	} elseif ( is_category() || is_tax() || is_tag() ) {
		$t      = get_queried_object();
		$titulo = single_term_title( '', false ) . ' | ' . $site;
		$resumo = term_description( $t ) ?: $resumo;
		$url    = get_term_link( $t );
	} elseif ( is_front_page() ) {
		$titulo = $site;
	}
	if ( ! $img ) {
		$img = array( 'url' => get_theme_file_uri( 'assets/compartilhar.jpg' ), 'w' => 1200, 'h' => 630, 'alt' => $site );
	}
	$resumo = dt_og_resumo( $resumo );
	$tags   = array(
		array( 'og:locale', 'pt_BR' ),
		array( 'og:site_name', $site ),
		array( 'og:type', $tipo ),
		array( 'og:title', $titulo ),
		array( 'og:description', $resumo ),
		array( 'og:url', is_wp_error( $url ) ? home_url( '/' ) : $url ),
		array( 'og:image', $img['url'] ),
		array( 'og:image:secure_url', $img['url'] ),
		array( 'og:image:width', $img['w'] ),
		array( 'og:image:height', $img['h'] ),
		array( 'og:image:alt', $img['alt'] ?: $titulo ),
	);
	echo "\n<!-- Prévia de link (Open Graph) -->\n";
	foreach ( array_merge( $tags, $extra ) as $t ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $t[0] ), esc_attr( (string) $t[1] ) );
	}
	foreach ( array( 'twitter:card' => 'summary_large_image', 'twitter:title' => $titulo, 'twitter:description' => $resumo, 'twitter:image' => $img['url'] ) as $k => $v ) {
		printf( '<meta name="%s" content="%s">' . "\n", esc_attr( $k ), esc_attr( $v ) );
	}
}, 5 );
