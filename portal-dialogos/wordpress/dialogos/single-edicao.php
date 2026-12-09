<?php
/**
 * Edição da revista: capa, editorial e sumário (o texto da edição no editor).
 */
get_header();
the_post();
$num = dt_campo( 'dp_numero' );
$pdf = dt_campo( 'dp_pdf' );
$folhear = dt_campo( 'dp_folhear' );
echo dt_ad_topo(); // phpcs:ignore
?>
<div class="wrap">
<section class="ed-cab"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?>
<div><p class="migalhas"><a href="<?php echo esc_url( get_post_type_archive_link( 'edicao' ) ); ?>">Revista</a> / <?php echo esc_html( $num ? $num . 'ª edição' : get_the_title() ); ?></p>
	<?php if ( dt_campo( 'dp_mes' ) ) : ?><span class="chapeu laranja"><?php echo esc_html( dt_campo( 'dp_mes' ) ); ?></span><?php endif; ?>
	<h1 class="h1"><?php echo esc_html( $num ? $num . 'ª edição' : get_the_title() ); ?></h1>
	<?php if ( $num ) : ?><p class="fina"><?php the_title(); ?></p><?php endif; ?>
	<div style="display:flex;gap:10px;flex-wrap:wrap">
		<?php if ( $folhear ) : ?><a class="btn btn-laranja" href="<?php echo esc_url( $folhear ); ?>" target="_blank" rel="noopener" data-componente="edicao" data-posicao="folhear">Folhear a revista</a><?php endif; ?>
		<?php if ( $pdf ) : ?><a class="btn btn-linha" href="<?php echo esc_url( $pdf ); ?>" data-componente="edicao" data-posicao="pdf">Baixar PDF</a><?php endif; ?>
	</div></div></section>
</div>
<?php
// Sumário com links, na ordem da revista (meta dp_sumario: [{secao, ids}]).
$sumario = json_decode( (string) get_post_meta( get_the_ID(), 'dp_sumario', true ), true );
$html_sumario = '';
if ( is_array( $sumario ) && $sumario ) {
	$html_sumario = '<nav class="sumario-ed" aria-labelledby="h-sumario"><h2 id="h-sumario">Nesta edição</h2><ol>';
	$html_sumario .= '<li><span class="sec">Editorial</span><a href="#editorial">' . esc_html( preg_replace( '~^Editorial:\s*~', '', wp_strip_all_tags( (string) ( preg_match( '~<h2[^>]*>(.*?)</h2>~s', get_the_content(), $h ) ? $h[1] : 'Editorial' ) ) ) ) . '</a></li>';
	foreach ( $sumario as $sec ) {
		foreach ( (array) $sec['ids'] as $k => $pid ) {
			$sp = get_post( (int) $pid );
			if ( ! $sp || $sp->post_status !== 'publish' ) continue;
			$tit = $sp->post_type === 'episodio' ? 'Podcast: ' . get_the_title( $sp ) : get_the_title( $sp );
			$html_sumario .= '<li>' . ( $k === 0 ? '<span class="sec">' . esc_html( $sec['secao'] ) . '</span>' : '<span class="sec"></span>' ) . '<a href="' . esc_url( get_permalink( $sp ) ) . '" data-componente="sumario-edicao" data-posicao="' . esc_attr( sanitize_title( $sec['secao'] ) ) . '">' . esc_html( $tit ) . '</a></li>';
		}
	}
	$html_sumario .= '</ol></nav>';
}
?>
<div class="wrap com-lateral bloco"><div class="editorial texto"><?php echo $html_sumario; // phpcs:ignore ?><div id="editorial"><?php the_content(); ?></div></div>
<aside class="lateral"><?php echo dt_ad_lat(); // phpcs:ignore ?><div class="caixa caixa-idedis"><?php echo dt_idedis( 'cor', 'edicao', false ); // phpcs:ignore ?></div><div class="gruda"><?php echo dt_form_minuta( 'lateral-edicao', true ) . dt_ad_half( 'half-page', 'int' ); // phpcs:ignore ?></div></aside></div>
<?php get_footer();
