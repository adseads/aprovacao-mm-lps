<?php
/**
 * Anúncios: posições numeradas, peça de cada posição e situação geral (desligado, prévia ou no ar).
 * Cada posição pode ter um anúncio interno (imagem e link), um bloco do Google Ad Manager
 * (programática) ou, só para administradores, o código de outra rede (AdSense etc.).
 * A tela fica na Redação: /redacao/anuncios/.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posições, na ordem em que aparecem nas páginas.
 * d: tamanho no computador; m: no celular (vazio = o mesmo); nivel: a partir de qual nível de anúncios aparece.
 */
function dp_posicoes() {
	static $p = null;
	if ( $p ) {
		return $p;
	}
	$lista = array(
		'topo'            => array( 'Topo da página', 'Todas as páginas, logo abaixo do menu', '970x90', '320x100', 'leve' ),
		'billboard'       => array( 'Billboard', 'Abaixo do topo, em todas as páginas', '970x250', '320x100', 'hard' ),
		'lateral-1'       => array( 'Capa: lateral', 'Capa, ao lado de Opinião', '300x250', '', 'equilibrada' ),
		'entre-blocos-1'  => array( 'Capa: faixa 1', 'Capa, depois de Notícias por setor', '970x90', '320x100', 'intensiva' ),
		'meio'            => array( 'Capa: faixa 2', 'Capa, antes da Agenda', '970x90', '320x100', 'intensiva' ),
		'lateral'         => array( 'Lateral', 'Matérias, editorias, temas, autores, podcast, revista e agenda', '300x250', '', 'equilibrada' ),
		'half-page'       => array( 'Lateral fixa (meia página)', 'Matérias e listas, acompanha a rolagem', '300x600', '', 'equilibrada' ),
		'inline-1'        => array( 'No texto 1', 'Matérias, depois do 2º parágrafo', '300x250', '', 'equilibrada' ),
		'mobile'          => array( 'No texto 1 (celular)', 'Matérias, depois do 2º parágrafo, só no celular', '320x100', '', 'equilibrada' ),
		'inline-2'        => array( 'No texto 2', 'Matérias, depois do 6º parágrafo', '300x250', '', 'intensiva' ),
		'entre-lista'     => array( 'Entre itens de lista', 'Editorias, temas, autores, busca e agenda', '728x90', '320x100', 'intensiva' ),
		'entre-episodios' => array( 'Entre episódios', 'Página do podcast', '728x90', '320x100', 'intensiva' ),
		'rodape'          => array( 'Faixa do rodapé', 'Fim de todas as páginas, antes do rodapé', '970x90', '320x100', 'equilibrada' ),
		'rodape-2'        => array( 'Rodapé grande', 'Fim de todas as páginas', '970x250', '320x100', 'hard' ),
		'ancora'          => array( 'Âncora', 'Fixo na base da tela, com botão de fechar', '728x90', '320x50', 'hard' ),
		'hard-inline'     => array( 'Hard: no texto, repetido', 'Matérias, a cada 2 parágrafos (5 no celular)', '300x250', '', 'hard' ),
		'hard-lateral'    => array( 'Hard: lateral extra', 'Coluna lateral, depois do primeiro bloco', '300x250', '', 'hard' ),
		'hard-half'       => array( 'Hard: lateral fixa extra', 'Fim da coluna lateral', '300x600', '', 'hard' ),
		'hard-lista'      => array( 'Hard: entre itens de lista', 'Listas, a cada 2 itens', '728x90', '320x100', 'hard' ),
		'hard-entre'      => array( 'Hard: entre seções', 'Capa e vitrines, entre as seções', '970x90', '320x100', 'hard' ),
	);
	$p = array();
	$n = 0;
	foreach ( $lista as $k => $v ) {
		$p[ $k ] = array( 'num' => ++$n, 'nome' => $v[0], 'onde' => $v[1], 'd' => $v[2], 'm' => $v[3], 'nivel' => $v[4] );
	}
	return $p;
}

/** "hard-inline-3" → "hard-inline". */
function dp_pos_chave( $pos ) {
	$pos = (string) $pos;
	$p   = dp_posicoes();
	if ( isset( $p[ $pos ] ) ) {
		return $pos;
	}
	$base = preg_replace( '/-\d+$/', '', $pos );
	return isset( $p[ $base ] ) ? $base : '';
}

function dp_pos_rotulo( $pos ) {
	$k = dp_pos_chave( $pos );
	if ( ! $k ) {
		return '';
	}
	$i = dp_posicoes()[ $k ];
	return 'Nº ' . $i['num'] . ' · ' . $i['nome'];
}

function dp_tamanho_txt( $t ) {
	return str_replace( 'x', ' × ', (string) $t );
}

/** desligado: portal sem nenhum anúncio; previa: espaços numerados para todos; ativo: só os anúncios cadastrados. */
function dp_anuncios_modo() {
	$m = dp_config( 'anuncios_modo' );
	return in_array( $m, array( 'desligado', 'previa', 'ativo' ), true ) ? $m : 'previa';
}

/** Equipe olhando o site com ?posicoes=1: mostra todas as posições numeradas, mesmo com os anúncios desligados. */
function dp_ver_posicoes() {
	return ! empty( $_GET['posicoes'] ) && is_user_logged_in() && current_user_can( 'edit_others_posts' ); // phpcs:ignore
}

function dp_anuncios_salvos() {
	return (array) get_option( 'dp_anuncios', array() );
}

function dp_anuncio_dados( $chave ) {
	$a = dp_anuncios_salvos()[ $chave ] ?? array();
	return wp_parse_args( (array) $a, array(
		'tipo' => 'vazio', 'img' => 0, 'img_m' => 0, 'link' => '', 'alt' => '', 'nova_aba' => '1',
		'inicio' => '', 'fim' => '', 'gam' => '', 'codigo' => '',
	) );
}

function dp_gam_rede() {
	return preg_replace( '/[^0-9,]/', '', (string) dp_config( 'gam_rede' ) );
}

function dp_gam_tamanhos( $t, $celular = false ) {
	$extra = array(
		'970x90'  => array( array( 970, 90 ), array( 728, 90 ) ),
		'970x250' => array( array( 970, 250 ), array( 970, 90 ), array( 728, 90 ) ),
		'728x90'  => array( array( 728, 90 ) ),
		'320x100' => array( array( 320, 100 ), array( 320, 50 ) ),
		'320x50'  => array( array( 320, 50 ) ),
		'300x600' => array( array( 300, 600 ), array( 300, 250 ) ),
	);
	if ( isset( $extra[ $t ] ) ) {
		return $extra[ $t ];
	}
	list( $w, $h ) = array_map( 'intval', explode( 'x', $t ) );
	return array( array( $w, $h ) );
}

/** O anúncio está dentro do período (quando há período)? */
function dp_anuncio_no_periodo( $a ) {
	$hoje = wp_date( 'Y-m-d' );
	if ( $a['inicio'] && $hoje < $a['inicio'] ) {
		return false;
	}
	if ( $a['fim'] && $hoje > $a['fim'] ) {
		return false;
	}
	return true;
}

/**
 * HTML da peça de uma posição, ou '' quando não há nada cadastrado (ou fora do período).
 * $instancia: número para o id do bloco do Ad Manager; '__N__' deixa o número para o JavaScript.
 */
function dp_anuncio_peca( $pos, $instancia = null ) {
	static $cont = 0;
	$chave = dp_pos_chave( $pos );
	if ( ! $chave ) {
		return '';
	}
	$a = dp_anuncio_dados( $chave );
	if ( ! dp_anuncio_no_periodo( $a ) ) {
		return '';
	}
	$info = dp_posicoes()[ $chave ];
	if ( $a['tipo'] === 'interno' && $a['img'] ) {
		$src = wp_get_attachment_image_url( (int) $a['img'], 'full' );
		if ( ! $src ) {
			return '';
		}
		$meta = wp_get_attachment_metadata( (int) $a['img'] );
		$src_m = $a['img_m'] ? wp_get_attachment_image_url( (int) $a['img_m'], 'full' ) : '';
		$img = '<picture>' . ( $src_m ? '<source media="(max-width:820px)" srcset="' . esc_url( $src_m ) . '">' : '' )
			. sprintf( '<img src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async">', esc_url( $src ), esc_attr( $a['alt'] ?: 'Anúncio' ), (int) ( $meta['width'] ?? 0 ), (int) ( $meta['height'] ?? 0 ) )
			. '</picture>';
		if ( $a['link'] ) {
			$img = sprintf( '<a class="ad-link" href="%s"%s rel="sponsored noopener" data-anuncio="%s">%s</a>', esc_url( $a['link'] ), $a['nova_aba'] ? ' target="_blank"' : '', esc_attr( $chave ), $img );
		}
		$larg = (int) explode( 'x', $info['d'] )[0];
		$larg_m = $info['m'] ? (int) explode( 'x', $info['m'] )[0] : $larg;
		return '<div class="ad-peca ad-interno" style="--w:' . $larg . 'px;--wm:' . $larg_m . 'px">' . $img . '</div>';
	}
	if ( $a['tipo'] === 'rodizio' ) {
		return function_exists( 'dp_campanhas_peca' ) ? dp_campanhas_peca( $chave, $info ) : '';
	}
	if ( $a['tipo'] === 'gam' && $a['gam'] && dp_gam_rede() ) {
		$GLOBALS['dp_usa_gam'] = true;
		$n    = $instancia ?? ++$cont;
		$rede = explode( ',', dp_gam_rede() )[0];
		$attr = sprintf( ' data-gam="%s" data-tam="%s"', esc_attr( '/' . $rede . '/' . $a['gam'] ), esc_attr( wp_json_encode( dp_gam_tamanhos( $info['d'] ) ) ) );
		if ( $info['m'] ) {
			$attr .= ' data-tam-m="' . esc_attr( wp_json_encode( dp_gam_tamanhos( $info['m'], true ) ) ) . '"';
		}
		return '<div class="ad-peca ad-gam" id="gam-' . esc_attr( $chave . '-' . $n ) . '"' . $attr . '></div>';
	}
	if ( $a['tipo'] === 'codigo' && trim( $a['codigo'] ) !== '' ) {
		return '<div class="ad-peca ad-codigo">' . $a['codigo'] . '</div>';
	}
	return '';
}

/** Dados para o JavaScript do tema montar os anúncios extras do nível Hard. */
function dp_anuncios_js() {
	$pecas = array();
	$rot   = array();
	foreach ( dp_posicoes() as $k => $i ) {
		if ( strpos( $k, 'hard-' ) !== 0 ) {
			continue;
		}
		$rot[ $k ] = 'Nº ' . $i['num'] . ' · ' . $i['nome'];
		$h = dp_anuncio_peca( $k, '__N__' );
		if ( $h ) {
			$pecas[ $k ] = $h;
		}
	}
	return array(
		'modo'   => dp_anuncios_modo(),
		'vagas'  => dp_anuncios_modo() === 'previa' || dp_ver_posicoes(),
		'numeros'=> dp_ver_posicoes(),
		'pecas'  => $pecas,
		'rotulos'=> $rot,
	);
}

/** Google Ad Manager: só carrega quando a página tem algum bloco de programática. */
add_action( 'wp_footer', function () {
	if ( empty( $GLOBALS['dp_usa_gam'] ) ) {
		return;
	}
	?>
<script async src="https://securepubads.g.doubleclick.net/tag/js/gpt.js"></script>
<script>
window.googletag=window.googletag||{cmd:[]};
(function(){
  googletag.cmd.push(function(){
    var p=googletag.pubads();
    p.collapseEmptyDivs();
    // Sem anúncio para entregar: some o espaço inteiro, com o rótulo "Publicidade".
    p.addEventListener('slotRenderEnded',function(ev){if(!ev.isEmpty)return;var el=document.getElementById(ev.slot.getSlotElementId());var ad=el&&el.closest('.ad,.ad-ancora');if(ad){(ad.closest('.ad-faixa,.ad-topo')||ad).style.display='none';}});
    p.enableLazyLoad({fetchMarginPercent:150,renderMarginPercent:50,mobileScaling:2});
    googletag.enableServices();
  });
  function definir(el){
    if(el.dataset.gamOk||el.offsetParent===null)return;
    el.dataset.gamOk='1';
    googletag.cmd.push(function(){
      var tam=JSON.parse(el.dataset.tam), s=googletag.defineSlot(el.dataset.gam, tam, el.id);
      if(!s)return;
      if(el.dataset.tamM){s.defineSizeMapping(googletag.sizeMapping().addSize([821,0],tam).addSize([0,0],JSON.parse(el.dataset.tamM)).build());}
      s.addService(googletag.pubads());
      googletag.display(el.id);
    });
  }
  window.dtGam=function(raiz){(raiz||document).querySelectorAll('[data-gam]').forEach(definir);if(raiz&&raiz.matches&&raiz.matches('[data-gam]'))definir(raiz);};
  window.addEventListener('load',function(){window.dtGam();});
  document.addEventListener('dt:nivel',function(){setTimeout(function(){window.dtGam();},120);});
})();
</script>
	<?php
}, 30 );

/* ======================= Telas da Redação ======================= */

function dp_red_tipo_txt( $a ) {
	$t = array( 'vazio' => 'Vazio', 'interno' => 'Anúncio interno', 'rodizio' => 'Campanhas em rodízio', 'gam' => 'Programática (Ad Manager)', 'codigo' => 'Código de outra rede' );
	return $t[ $a['tipo'] ] ?? 'Vazio';
}

function dp_red_tela_anuncios() {
	$modo  = dp_anuncios_modo();
	$admin = current_user_can( 'manage_options' );
	$c     = dp_config();
	$niveis = array( 'nenhum' => 'Sem anúncios', 'leve' => 'Leve', 'equilibrada' => 'Equilibrada', 'intensiva' => 'Intensiva', 'hard' => 'Hard' );
	$txt = array(
		'desligado' => array( 'Anúncios desligados', 'O portal está sem nenhum anúncio em todas as páginas. Você pode cadastrar as peças agora: elas só aparecem quando os anúncios forem colocados no ar.' ),
		'previa'    => array( 'Prévia', 'Todos os leitores veem os espaços de anúncio numerados (caixas cinza). Os espaços com peça cadastrada já mostram a peça. Use só antes do lançamento.' ),
		'ativo'     => array( 'Anúncios no ar', 'Só aparecem os espaços que têm peça cadastrada. Os vazios somem do site.' ),
	);
	$materia = get_posts( array( 'numberposts' => 1 ) );
	?>
	<div class="red-cab"><h1>Anúncios</h1></div>
	<section class="red-situacao <?php echo esc_attr( $modo ); ?>">
		<h2><?php echo esc_html( $txt[ $modo ][0] ); ?></h2>
		<p><?php echo esc_html( $txt[ $modo ][1] ); ?></p>
		<?php if ( $admin ) : ?>
		<form method="post" action="<?php echo esc_url( dp_red_url( 'anuncios' ) ); ?>" class="red-inline">
			<?php wp_nonce_field( 'dp_red_anuncios', 'dp_red_nonce' ); ?>
			<label class="red-campo"><span>Situação</span>
				<select name="modo">
					<option value="desligado" <?php selected( $modo, 'desligado' ); ?>>Desligados (portal sem anúncios)</option>
					<option value="previa" <?php selected( $modo, 'previa' ); ?>>Prévia (espaços numerados para todos)</option>
					<option value="ativo" <?php selected( $modo, 'ativo' ); ?>>No ar (só os cadastrados)</option>
				</select></label>
			<label class="red-campo"><span>Nível na capa</span><select name="nivel_home"><?php foreach ( $niveis as $k => $r ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['nivel_home'], $k ); ?>><?php echo esc_html( $r ); ?></option><?php endforeach; ?></select></label>
			<label class="red-campo"><span>Nível nas demais páginas</span><select name="nivel_padrao"><?php foreach ( $niveis as $k => $r ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['nivel_padrao'], $k ); ?>><?php echo esc_html( $r ); ?></option><?php endforeach; ?></select></label>
			<label class="red-campo"><span>Código da rede no Ad Manager</span><input type="text" name="gam_rede" value="<?php echo esc_attr( (string) $c['gam_rede'] ); ?>" placeholder="Ex.: 21234567890" inputmode="numeric"></label>
			<button type="submit" class="red-bt">Salvar</button>
		</form>
		<?php else : ?>
		<p class="red-dica">Só a administração liga ou desliga os anúncios. Você pode cadastrar as peças de cada posição abaixo.</p>
		<?php endif; ?>
	</section>
	<?php dp_red_quadro_campanhas(); ?>
	<div class="red-atalhos">
		<a class="red-bt sec" href="<?php echo esc_url( add_query_arg( array( 'posicoes' => 1, 'anuncios' => 'hard' ), home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Ver as posições na capa</a>
		<?php if ( $materia ) : ?><a class="red-bt sec" href="<?php echo esc_url( add_query_arg( array( 'posicoes' => 1, 'anuncios' => 'hard' ), get_permalink( $materia[0] ) ) ); ?>" target="_blank" rel="noopener">Ver as posições numa matéria</a><?php endif; ?>
		<?php $cat = get_categories( array( 'number' => 1, 'orderby' => 'count', 'order' => 'DESC' ) ); if ( $cat ) : ?><a class="red-bt sec" href="<?php echo esc_url( add_query_arg( array( 'posicoes' => 1, 'anuncios' => 'hard' ), get_category_link( $cat[0] ) ) ); ?>" target="_blank" rel="noopener">Ver as posições numa editoria</a><?php endif; ?>
	</div>
	<p class="red-dica">Os links acima abrem o site com todos os espaços numerados, no nível Hard, só para você. Na barra no canto da tela, troque o nível para ver quais posições aparecem em cada um.</p>
	<table class="red-tabela red-pos">
		<thead><tr><th>Nº</th><th>Posição</th><th>Tamanho</th><th>A partir do nível</th><th>O que está lá</th><th><span class="sr">Ações</span></th></tr></thead>
		<tbody>
		<?php foreach ( dp_posicoes() as $k => $i ) :
			$a = dp_anuncio_dados( $k );
			$fora = $a['tipo'] !== 'vazio' && ! dp_anuncio_no_periodo( $a ); ?>
			<tr>
				<td><span class="red-num"><?php echo (int) $i['num']; ?></span></td>
				<td class="t"><a href="<?php echo esc_url( dp_red_url( 'anuncio', $k ) ); ?>"><?php echo esc_html( $i['nome'] ); ?></a><br><small><?php echo esc_html( $i['onde'] ); ?></small></td>
				<td><?php echo esc_html( dp_tamanho_txt( $i['d'] ) ); ?><?php if ( $i['m'] ) : ?><br><small>Celular: <?php echo esc_html( dp_tamanho_txt( $i['m'] ) ); ?></small><?php endif; ?></td>
				<td><?php echo esc_html( $niveis[ $i['nivel'] ] ); ?></td>
				<td><span class="red-tipo t-<?php echo esc_attr( $a['tipo'] ); ?>"><?php echo esc_html( dp_red_tipo_txt( $a ) ); ?></span>
					<?php if ( $a['tipo'] === 'interno' && $a['img'] ) echo wp_get_attachment_image( (int) $a['img'], 'medium', false, array( 'alt' => '' ) ); // phpcs:ignore ?>
					<?php if ( $a['tipo'] === 'gam' ) : ?><br><small><?php echo esc_html( $a['gam'] ); ?></small><?php endif; ?>
					<?php if ( $a['tipo'] === 'rodizio' ) : $n_ar = count( array_filter( dp_campanhas(), function ( $c ) { return dp_campanha_estado( wp_parse_args( $c, array( 'pausada' => '', 'inicio' => '', 'fim' => '' ) ) ) === 'no-ar'; } ) ); ?><br><small><?php echo (int) $n_ar; ?> campanha(s) no ar</small><?php endif; ?>
					<?php if ( $fora ) : ?><br><small>Fora do período (<?php echo esc_html( trim( ( $a['inicio'] ? date_i18n( 'd/m/Y', strtotime( $a['inicio'] ) ) : '' ) . ' a ' . ( $a['fim'] ? date_i18n( 'd/m/Y', strtotime( $a['fim'] ) ) : '' ) ) ); ?>)</small><?php endif; ?></td>
				<td class="acoes"><a href="<?php echo esc_url( dp_red_url( 'anuncio', $k ) ); ?>"><?php echo $a['tipo'] === 'vazio' ? 'Colocar anúncio' : 'Trocar'; ?></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function dp_red_tela_anuncio( $k ) {
	$i      = dp_posicoes()[ $k ];
	$a      = dp_anuncio_dados( $k );
	$codigo = current_user_can( 'unfiltered_html' );
	$rede   = dp_gam_rede();
	$img    = function ( $campo, $rotulo, $tam ) use ( $a ) {
		$id = (int) $a[ $campo ];
		list( $w, $h ) = array_map( 'intval', explode( 'x', $tam ) );
		?>
		<div class="red-campo"><span><?php echo esc_html( $rotulo ); ?> <small>(<?php echo esc_html( dp_tamanho_txt( $tam ) ); ?> px; envie em <?php echo (int) ( $w * 2 ) . ' × ' . (int) ( $h * 2 ); ?> px para ficar nítido)</small></span>
			<div class="red-foto" data-img="<?php echo esc_attr( $campo ); ?>"><?php echo $id ? wp_get_attachment_image( $id, 'large' ) : '<span>Nenhuma imagem</span>'; // phpcs:ignore ?></div>
			<input type="hidden" name="<?php echo esc_attr( $campo ); ?>" value="<?php echo (int) $id; ?>">
			<p><button type="button" class="red-bt sec" data-escolher="<?php echo esc_attr( $campo ); ?>">Escolher imagem</button> <button type="button" class="red-link-perigo" data-tirar="<?php echo esc_attr( $campo ); ?>" <?php echo $id ? '' : 'hidden'; ?>>Tirar</button></p>
		</div>
		<?php
	};
	?>
	<form class="red-form" method="post" action="" id="red-form">
		<?php wp_nonce_field( 'dp_red_anuncio_' . $k, 'dp_red_nonce' ); ?>
		<div class="red-cab"><span class="red-num"><?php echo (int) $i['num']; ?></span><h1><?php echo esc_html( $i['nome'] ); ?></h1><a class="red-link" href="<?php echo esc_url( dp_red_url( 'anuncios' ) ); ?>">Voltar para Anúncios</a></div>
		<p class="red-dica"><b>Onde aparece:</b> <?php echo esc_html( $i['onde'] ); ?>. <b>Tamanho:</b> <?php echo esc_html( dp_tamanho_txt( $i['d'] ) ); ?><?php echo $i['m'] ? ' no computador e ' . esc_html( dp_tamanho_txt( $i['m'] ) ) . ' no celular' : ''; ?>. <b>Aparece a partir do nível:</b> <?php echo esc_html( ucfirst( $i['nivel'] ) ); ?>.</p>
		<div class="red-grade">
			<div class="red-col-texto">
				<fieldset class="red-campo"><legend>O que vai nesta posição</legend>
					<div class="red-tipos">
						<label><input type="radio" name="tipo" value="vazio" <?php checked( $a['tipo'], 'vazio' ); ?>><span><b>Vazio</b>Nenhum anúncio. Com os anúncios no ar, o espaço some do site.</span></label>
						<label><input type="radio" name="tipo" value="interno" <?php checked( $a['tipo'], 'interno' ); ?>><span><b>Anúncio interno</b>Uma imagem com link: evento, revista, patrocinador direto, campanha própria.</span></label>
						<label><input type="radio" name="tipo" value="rodizio" <?php checked( $a['tipo'], 'rodizio' ); ?>><span><b>Campanhas em rodízio</b>A cada visita, uma das campanhas no ar (cadastradas em Anúncios › Campanhas em rodízio) que tenha a peça deste tamanho.</span></label>
						<label><input type="radio" name="tipo" value="gam" <?php checked( $a['tipo'], 'gam' ); ?>><span><b>Programática (Google Ad Manager)</b>O Google escolhe e entrega o anúncio. Precisa do bloco criado no Ad Manager.</span></label>
						<?php if ( $codigo || $a['tipo'] === 'codigo' ) : ?>
						<label><input type="radio" name="tipo" value="codigo" <?php checked( $a['tipo'], 'codigo' ); ?> <?php disabled( ! $codigo ); ?>><span><b>Código de outra rede</b>Código pronto do AdSense ou de outra rede de anúncios.</span></label>
						<?php endif; ?>
					</div>
				</fieldset>

				<div class="tipo-campos" data-tipo="interno">
					<?php $img( 'img', $i['m'] ? 'Imagem para computador' : 'Imagem', $i['d'] ); ?>
					<?php if ( $i['m'] ) $img( 'img_m', 'Imagem para celular', $i['m'] ); ?>
					<label class="red-campo"><span>Link <small>(para onde o anúncio leva)</small></span>
						<input type="url" name="link" value="<?php echo esc_attr( $a['link'] ); ?>" placeholder="https://"></label>
					<label class="red-campo"><span>Descrição da imagem <small>(lida por quem usa leitor de tela; ex.: "Inscrições abertas para o II Prêmio")</small></span>
						<input type="text" name="alt" maxlength="140" value="<?php echo esc_attr( $a['alt'] ); ?>"></label>
					<label class="red-campo" style="font-weight:400"><input type="checkbox" name="nova_aba" value="1" <?php checked( $a['nova_aba'], '1' ); ?>> Abrir o link em nova aba</label>
					<div class="red-inline">
						<label class="red-campo"><span>Começa em <small>(opcional)</small></span><input type="date" name="inicio" value="<?php echo esc_attr( $a['inicio'] ); ?>"></label>
						<label class="red-campo"><span>Termina em <small>(opcional)</small></span><input type="date" name="fim" value="<?php echo esc_attr( $a['fim'] ); ?>"></label>
					</div>
					<p class="red-dica">Fora do período, o espaço fica vazio sozinho.</p>
				</div>

				<div class="tipo-campos" data-tipo="gam">
					<?php if ( ! $rede ) : ?><div class="red-aviso erro">Falta o código da rede do Ad Manager. Um administrador preenche em Anúncios, no quadro do topo.</div><?php endif; ?>
					<label class="red-campo"><span>Código do bloco de anúncios <small>(Ad Manager › Inventário › Blocos de anúncios)</small></span>
						<input type="text" name="gam" value="<?php echo esc_attr( $a['gam'] ?: 'dialogos_' . str_replace( '-', '_', $k ) ); ?>" pattern="[A-Za-z0-9_.\-/]+"></label>
					<p class="red-dica">O caminho completo fica <code>/<?php echo esc_html( $rede ?: 'código-da-rede' ); ?>/<?php echo esc_html( $a['gam'] ?: 'dialogos_' . str_replace( '-', '_', $k ) ); ?></code>. Crie o bloco no Ad Manager com os tamanhos <?php echo esc_html( implode( ', ', array_map( function ( $t ) { return $t[0] . '×' . $t[1]; }, array_merge( dp_gam_tamanhos( $i['d'] ), $i['m'] ? dp_gam_tamanhos( $i['m'] ) : array() ) ) ) ); ?>.</p>
				</div>

				<?php if ( $codigo ) : ?>
				<div class="tipo-campos" data-tipo="codigo">
					<label class="red-campo"><span>Código</span>
						<textarea name="codigo" rows="8" spellcheck="false" style="font-family:monospace"><?php echo esc_textarea( $a['codigo'] ); ?></textarea></label>
				</div>
				<?php endif; ?>

				<div class="red-botoes"><button type="submit" class="red-bt">Salvar</button></div>
			</div>
			<aside class="red-col-lado">
				<section class="red-caixa">
					<h2>Ver no site</h2>
					<p class="red-dica">Abre o site com os espaços numerados, só para você. Procure o <b>Nº <?php echo (int) $i['num']; ?></b>.</p>
					<p><a class="red-bt sec" href="<?php echo esc_url( add_query_arg( array( 'posicoes' => 1, 'anuncios' => 'hard' ), in_array( $k, array( 'lateral-1', 'entre-blocos-1', 'meio' ), true ) ? home_url( '/' ) : ( ( $m = get_posts( array( 'numberposts' => 1 ) ) ) ? get_permalink( $m[0] ) : home_url( '/' ) ) ) ); ?>" target="_blank" rel="noopener">Ver posição Nº <?php echo (int) $i['num']; ?></a></p>
				</section>
			</aside>
		</div>
	</form>
	<script>
	(function(){
		var f=document.getElementById('red-form');
		function mostrar(){var t=(f.querySelector('input[name=tipo]:checked')||{}).value;f.querySelectorAll('.tipo-campos').forEach(function(el){el.hidden=el.dataset.tipo!==t;});}
		f.addEventListener('change',function(e){if(e.target.name==='tipo')mostrar();});mostrar();
		var frames={};
		f.querySelectorAll('[data-escolher]').forEach(function(bt){
			var c=bt.dataset.escolher, campo=f.querySelector('input[name='+c+']'), area=f.querySelector('[data-img='+c+']'), tirar=f.querySelector('[data-tirar='+c+']');
			bt.addEventListener('click',function(){
				if(!window.wp||!wp.media){alert('O envio de imagens ainda está carregando. Tente de novo em alguns segundos.');return;}
				if(!frames[c]){frames[c]=wp.media({title:'Imagem do anúncio',button:{text:'Usar esta imagem'},library:{type:'image'},multiple:false});
					frames[c].on('select',function(){var a=frames[c].state().get('selection').first().toJSON();campo.value=a.id;area.innerHTML='';var i=document.createElement('img');i.src=a.url;i.alt='';area.appendChild(i);tirar.hidden=false;});}
				frames[c].open();
			});
			tirar.addEventListener('click',function(){campo.value='0';area.innerHTML='<span>Nenhuma imagem</span>';tirar.hidden=true;});
		});
	})();
	</script>
	<?php
}

function dp_red_salvar_anuncio( $tela ) {
	$limpar_cache = function () {
		if ( function_exists( 'litespeed_purge_all' ) ) {
			litespeed_purge_all();
		}
		do_action( 'litespeed_purge_all' );
	};
	if ( $tela === 'anuncios' ) {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['dp_red_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_red_nonce'] ) ), 'dp_red_anuncios' ) ) {
			wp_safe_redirect( add_query_arg( 'erro', rawurlencode( 'Só a administração muda a situação dos anúncios.' ), dp_red_url( 'anuncios' ) ) );
			exit;
		}
		$c = dp_config();
		$modo = sanitize_key( $_POST['modo'] ?? '' );
		if ( in_array( $modo, array( 'desligado', 'previa', 'ativo' ), true ) ) {
			$c['anuncios_modo'] = $modo;
		}
		foreach ( array( 'nivel_home', 'nivel_padrao' ) as $n ) {
			$v = sanitize_key( $_POST[ $n ] ?? '' );
			if ( isset( dp_niveis( false )[ $v ] ) ) {
				$c[ $n ] = $v;
			}
		}
		$c['gam_rede'] = preg_replace( '/[^0-9,]/', '', sanitize_text_field( wp_unslash( $_POST['gam_rede'] ?? '' ) ) );
		update_option( 'dialogos_portal', $c );
		$limpar_cache();
		wp_safe_redirect( add_query_arg( 'salvo', 'config', dp_red_url( 'anuncios' ) ) );
		exit;
	}

	$k = sanitize_key( get_query_var( 'dp_red_pos' ) );
	if ( strpos( $k, 'campanha-' ) === 0 ) {
		dp_red_salvar_campanha( substr( $k, 9 ) );
	}
	$volta = function ( $erro ) use ( $k ) {
		wp_safe_redirect( add_query_arg( 'erro', rawurlencode( $erro ), dp_red_url( 'anuncio', $k ) ) );
		exit;
	};
	if ( ! isset( dp_posicoes()[ $k ] ) || ! isset( $_POST['dp_red_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_red_nonce'] ) ), 'dp_red_anuncio_' . $k ) ) {
		$volta( 'A sessão expirou. Recarregue a página e salve de novo.' );
	}
	$antes = dp_anuncio_dados( $k );
	$pode_codigo = current_user_can( 'unfiltered_html' );
	// Quem não pode mexer em código não envia o tipo "código" (o botão fica desativado): mantém o que está.
	$tipo = isset( $_POST['tipo'] ) ? sanitize_key( $_POST['tipo'] ) : ( $antes['tipo'] === 'codigo' && ! $pode_codigo ? 'codigo' : 'vazio' );
	if ( ! in_array( $tipo, array( 'vazio', 'interno', 'rodizio', 'gam', 'codigo' ), true ) ) {
		$tipo = 'vazio';
	}
	if ( $tipo === 'codigo' && ! $pode_codigo && $antes['tipo'] !== 'codigo' ) {
		$volta( 'Seu usuário não pode colocar código de outra rede.' );
	}
	$data = function ( $n ) {
		$v = sanitize_text_field( wp_unslash( $_POST[ $n ] ?? '' ) );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	$img = function ( $n ) {
		$id = absint( $_POST[ $n ] ?? 0 );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	};
	$link = esc_url_raw( wp_unslash( $_POST['link'] ?? '' ), array( 'http', 'https' ) );
	$novo = array(
		'tipo'     => $tipo,
		'img'      => $img( 'img' ),
		'img_m'    => $img( 'img_m' ),
		'link'     => $link,
		'alt'      => sanitize_text_field( wp_unslash( $_POST['alt'] ?? '' ) ),
		'nova_aba' => empty( $_POST['nova_aba'] ) ? '' : '1',
		'inicio'   => $data( 'inicio' ),
		'fim'      => $data( 'fim' ),
		'gam'      => preg_replace( '~[^A-Za-z0-9_.\-/]~', '', sanitize_text_field( wp_unslash( $_POST['gam'] ?? '' ) ) ),
		'codigo'   => $pode_codigo ? (string) wp_unslash( $_POST['codigo'] ?? '' ) : $antes['codigo'],
	);
	$novo['gam'] = trim( $novo['gam'], '/' );
	if ( $tipo === 'interno' && ! $novo['img'] ) {
		$volta( 'Escolha a imagem do anúncio.' );
	}
	if ( $tipo === 'gam' && ! $novo['gam'] ) {
		$volta( 'Preencha o código do bloco de anúncios do Ad Manager.' );
	}
	if ( $novo['inicio'] && $novo['fim'] && $novo['fim'] < $novo['inicio'] ) {
		$volta( 'A data de término está antes da data de início.' );
	}
	$todos = dp_anuncios_salvos();
	$todos[ $k ] = $novo;
	update_option( 'dp_anuncios', $todos, false );
	$limpar_cache();
	wp_safe_redirect( add_query_arg( 'salvo', 'anuncio', dp_red_url( 'anuncio', $k ) ) );
	exit;
}
