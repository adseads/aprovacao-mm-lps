<?php
/**
 * Template Name: Instituto IDEDIS
 * Página institucional do Instituto IDEDIS, responsável pela Diálogos Estruturantes.
 */
get_header();
the_post();
?>
<section class="inst-hero"><div class="wrap">
	<img class="inst-logo" src="<?php echo esc_url( DT_URI . '/assets/idedis-cor.png' ); ?>" alt="Instituto IDEDIS (Instituto Diálogos Estruturantes): desenvolvimento e integração setorial" width="1200" height="271">
	<h1 class="sr"><?php the_title(); ?></h1>
	<?php $f = has_excerpt() ? get_the_excerpt() : ''; if ( $f ) : ?><p class="fina"><?php echo esc_html( $f ); ?></p><?php endif; ?>
</div></section>
<div class="wrap com-lateral bloco">
	<div class="texto inst-texto"><?php the_content(); ?></div>
	<aside class="lateral">
		<section class="caixa inst-iniciativas">
			<h2 class="h4">Iniciativas do Instituto</h2>
			<a class="inst-ini" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( DT_URI . '/assets/logo.png' ); ?>" alt="Diálogos Estruturantes" width="260" height="59"><span>Portal, revista, podcast, newsletter e eventos</span></a>
			<ul>
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'edicao' ) ?: home_url( '/revista/' ) ); ?>">Revista</a></li>
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'episodio' ) ?: home_url( '/podcast/' ) ); ?>">Podcast</a></li>
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'publicacao' ) ?: home_url( '/publicacoes/' ) ); ?>">Publicações</a></li>
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'evento' ) ?: home_url( '/agenda/' ) ); ?>">Agenda</a></li>
			</ul>
		</section>
		<section class="caixa"><h2 class="h4">Fale com o Instituto</h2><p style="font-size:14px;margin:0 0 12px">Parcerias, associação e projetos.</p><a class="btn btn-marinho" href="mailto:contato@dialogosestruturantes.com.br" data-componente="instituto-contato" data-posicao="lateral">Escrever para o Instituto</a><p class="email-caixa">contato@dialogosestruturantes.com.br</p></section>
	</aside>
</div>
<?php get_footer();
