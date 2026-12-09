<?php
/**
 * Publicações: livros, e-books, estudos e relatórios.
 * Enquanto não houver nenhuma publicada, mostra três exemplos de como a página fica (marcados como exemplo).
 */
get_header();
$capa_css = function ( $titulo, $tipo, $n ) {
	$cores = array( array( '#00054c', '#d95924' ), array( '#5f1360', '#377f16' ), array( '#021e41', '#fc7307' ) );
	$c = $cores[ $n % 3 ];
	return '<div class="pub-capa-css" style="--c1:' . $c[0] . ';--c2:' . $c[1] . '"><span class="t">' . esc_html( $tipo ) . '</span><b>' . esc_html( $titulo ) . '</b><span class="m">Diálogos Estruturantes</span></div>';
};
$card = function ( $d, $n, $exemplo = false ) use ( $capa_css ) {
	$capa = $d['capa'] ?: $capa_css( $d['titulo'], $d['tipo'], $n );
	$tag = $d['url'] ? 'a href="' . esc_url( $d['url'] ) . '" data-componente="publicacao" data-posicao="' . ( $n + 1 ) . '"' : 'div';
	$fecha = $d['url'] ? 'a' : 'div';
	return '<article class="pub' . ( $exemplo ? ' pub-exemplo' : '' ) . '"><' . $tag . ' class="pub-link">'
		. '<div class="pub-capa">' . $capa . ( $exemplo ? '<span class="pub-selo-ex">Exemplo</span>' : '' ) . '</div>'
		. '<span class="chapeu laranja">' . esc_html( $d['tipo'] . ( $d['ano'] ? ' · ' . $d['ano'] : '' ) ) . '</span>'
		. '<h2 class="h4 t">' . esc_html( $d['titulo'] ) . '</h2>'
		. ( $d['autores'] ? '<p class="meta">' . esc_html( $d['autores'] ) . '</p>' : '' )
		. ( $d['resumo'] ? '<p class="resumo">' . esc_html( $d['resumo'] ) . '</p>' : '' )
		. '</' . $fecha . '></article>';
};
$itens = array();
while ( have_posts() ) {
	the_post();
	$id = get_the_ID();
	$itens[] = array(
		'titulo'  => get_the_title(),
		'tipo'    => (string) dt_campo( 'dp_pub_tipo', $id ) ?: 'Publicação',
		'ano'     => (string) dt_campo( 'dp_pub_ano', $id ),
		'autores' => (string) dt_campo( 'dp_pub_autores', $id ),
		'resumo'  => dt_linha_fina( $id ),
		'capa'    => has_post_thumbnail() ? get_the_post_thumbnail( $id, 'medium_large' ) : '',
		'url'     => get_permalink(),
	);
}
$exemplos = array(
	array( 'titulo' => 'Infraestrutura em debate: os grandes diálogos do setor', 'tipo' => 'Livro', 'ano' => '2027', 'autores' => 'Organização: Conselho Editorial Diálogos Estruturantes', 'resumo' => 'Coletânea com os principais artigos publicados na revista, revistos e comentados pelos autores.', 'capa' => '', 'url' => '' ),
	array( 'titulo' => 'Guia da reforma tributária para contratos de concessão', 'tipo' => 'E-book', 'ano' => '2027', 'autores' => 'Equipe Radar Tributário', 'resumo' => 'Perguntas e respostas sobre IBS e CBS nos contratos de infraestrutura, com checklist para revisar o equilíbrio econômico-financeiro.', 'capa' => '', 'url' => '' ),
	array( 'titulo' => 'Panorama dos portos brasileiros', 'tipo' => 'Estudo', 'ano' => '2027', 'autores' => 'Instituto IDEDIS', 'resumo' => 'Dados de movimentação, investimentos e gargalos dos principais portos do país, porto a porto.', 'capa' => '', 'url' => '' ),
);
?>
<section class="cab-agenda pub-cab"><div class="wrap">
	<p class="migalhas"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Início</a> / Publicações</p>
	<h1 class="titulo-secao">Publicações</h1>
	<p class="desc">Livros, e-books, estudos e relatórios da Diálogos Estruturantes e do Instituto IDEDIS.</p>
	<?php echo dt_idedis( 'cor', 'publicacoes' ); // phpcs:ignore ?>
</div></section>
<div class="wrap bloco">
	<?php if ( ! $itens ) : ?>
		<p class="pub-aviso"><b>Em breve.</b> As publicações aparecem aqui. Abaixo, três exemplos de como a página fica.</p>
	<?php endif; ?>
	<div class="pub-grade">
		<?php
		$lista = $itens ?: $exemplos;
		foreach ( $lista as $n => $d ) echo $card( $d, $n, ! $itens ); // phpcs:ignore
		?>
	</div>
	<?php echo dt_paginacao(); // phpcs:ignore ?>
</div>
<?php get_footer();
