<?php
/**
 * Uma publicação (livro, e-book, estudo, relatório).
 */
get_header();
the_post();
$id = get_the_ID();
$tipo = (string) dt_campo( 'dp_pub_tipo', $id ) ?: 'Publicação';
$ano = (string) dt_campo( 'dp_pub_ano', $id );
$autores = (string) dt_campo( 'dp_pub_autores', $id );
$link = (string) dt_campo( 'dp_pub_link', $id );
$botao = (string) dt_campo( 'dp_pub_botao', $id ) ?: 'Acessar a publicação';
?>
<div class="wrap pub-pagina">
	<p class="migalhas"><a href="<?php echo esc_url( get_post_type_archive_link( 'publicacao' ) ); ?>">Publicações</a> / <?php echo esc_html( $tipo ); ?></p>
	<div class="pub-topo">
		<div class="pub-capa"><?php echo has_post_thumbnail() ? get_the_post_thumbnail( $id, 'large' ) : '<div class="pub-capa-css" style="--c1:#00054c;--c2:#d95924"><span class="t">' . esc_html( $tipo ) . '</span><b>' . esc_html( get_the_title() ) . '</b><span class="m">Diálogos Estruturantes</span></div>'; // phpcs:ignore ?></div>
		<div>
			<span class="chapeu laranja"><?php echo esc_html( $tipo . ( $ano ? ' · ' . $ano : '' ) ); ?></span>
			<h1 class="h1"><?php the_title(); ?></h1>
			<?php $f = dt_linha_fina( $id ); if ( $f ) : ?><p class="fina"><?php echo esc_html( $f ); ?></p><?php endif; ?>
			<?php if ( $autores ) : ?><p class="assina"><?php echo esc_html( $autores ); ?></p><?php endif; ?>
			<?php if ( $link ) : ?><p><a class="btn btn-laranja" href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener" data-componente="publicacao-cta" data-posicao="<?php echo esc_attr( get_post_field( 'post_name' ) ); ?>"><?php echo esc_html( $botao ); ?></a></p><?php endif; ?>
		</div>
	</div>
	<div class="texto"><?php the_content(); ?></div>
	<div class="idedis-artigo"><?php echo dt_idedis( 'cor', 'publicacao' ); // phpcs:ignore ?></div>
</div>
<?php get_footer();
