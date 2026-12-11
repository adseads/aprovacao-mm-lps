<?php
/**
 * Campanhas internas em rodízio.
 * Uma campanha é um conjunto de peças do mesmo anúncio em vários tamanhos, com link e período.
 * Toda posição marcada como "Campanhas em rodízio" mostra, a cada visita, uma das campanhas no ar
 * que tenha a peça do tamanho daquela posição. O sorteio é feito no navegador, para funcionar
 * mesmo com a página em cache, e espalha as campanhas pelas posições da mesma página.
 * Tela: Redação › Anúncios › Campanhas em rodízio.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Tamanhos de peça que uma campanha pode ter (todos os usados pelas posições). */
function dp_campanha_tamanhos() {
	return array(
		'970x90'  => 'Faixa larga',
		'970x250' => 'Billboard',
		'728x90'  => 'Faixa (leaderboard)',
		'300x250' => 'Retângulo',
		'300x600' => 'Meia página',
		'320x100' => 'Celular, faixa alta',
		'320x50'  => 'Celular, faixa baixa',
	);
}

function dp_campanhas() {
	$c = get_option( 'dp_campanhas', array() );
	return is_array( $c ) ? $c : array();
}

function dp_campanha( $id ) {
	$c = dp_campanhas()[ $id ] ?? null;
	if ( ! $c ) {
		return null;
	}
	return wp_parse_args( $c, array( 'nome' => '', 'link' => '', 'alt' => '', 'nova_aba' => '1', 'inicio' => '', 'fim' => '', 'pausada' => '', 'imgs' => array() ) );
}

/** pausada | agendada | no-ar | encerrada */
function dp_campanha_estado( $c ) {
	if ( ! empty( $c['pausada'] ) ) {
		return 'pausada';
	}
	$hoje = wp_date( 'Y-m-d' );
	if ( ! empty( $c['fim'] ) && $hoje > $c['fim'] ) {
		return 'encerrada';
	}
	if ( ! empty( $c['inicio'] ) && $hoje < $c['inicio'] ) {
		return 'agendada';
	}
	return 'no-ar';
}

function dp_campanha_estado_txt( $e ) {
	$t = array( 'pausada' => 'Pausada', 'agendada' => 'Agendada', 'no-ar' => 'No ar', 'encerrada' => 'Encerrada' );
	return $t[ $e ] ?? $e;
}

/** Peça de uma campanha para uma posição (computador + celular), ou '' se faltar o tamanho. */
function dp_campanha_html( $id, $c, $chave, $d, $m ) {
	$img_d = (int) ( $c['imgs'][ $d ] ?? 0 );
	if ( ! $img_d ) {
		return '';
	}
	$src = wp_get_attachment_image_url( $img_d, 'full' );
	if ( ! $src ) {
		return '';
	}
	list( $w, $h ) = array_map( 'intval', explode( 'x', $d ) );
	$img_m = $m ? (int) ( $c['imgs'][ $m ] ?? 0 ) : 0;
	$src_m = $img_m ? wp_get_attachment_image_url( $img_m, 'full' ) : '';
	$alt   = $c['alt'] ?: $c['nome'];
	$html  = '<picture>' . ( $src_m ? '<source media="(max-width:820px)" srcset="' . esc_url( $src_m ) . '">' : '' )
		. sprintf( '<img src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async">', esc_url( $src ), esc_attr( $alt ), $w, $h )
		. '</picture>';
	if ( $c['link'] ) {
		$href = strpos( $c['link'], '/' ) === 0 ? home_url( $c['link'] ) : $c['link']; // "/instituto-idedis/" vale em qualquer domínio
		$html = sprintf( '<a class="ad-link" href="%s"%s rel="sponsored noopener" data-anuncio="%s" data-campanha="%s">%s</a>', esc_url( $href ), $c['nova_aba'] ? ' target="_blank"' : '', esc_attr( $chave ), esc_attr( $id ), $html );
	}
	return $html;
}

/**
 * HTML de uma posição em rodízio. Vão para o navegador as campanhas que ainda não terminaram
 * (com início e fim), e ele escolhe entre as que estão no período no dia da visita.
 */
function dp_campanhas_peca( $chave, $info ) {
	$hoje  = wp_date( 'Y-m-d' );
	$lista = array();
	$agora = '';
	foreach ( dp_campanhas() as $id => $c ) {
		$c = dp_campanha( $id );
		if ( $c['pausada'] || ( $c['fim'] && $hoje > $c['fim'] ) ) {
			continue;
		}
		$h = dp_campanha_html( $id, $c, $chave, $info['d'], $info['m'] );
		if ( ! $h ) {
			continue;
		}
		$lista[] = array( 'id' => $id, 'i' => $c['inicio'], 'f' => $c['fim'], 'h' => $h );
		if ( ! $agora && ( ! $c['inicio'] || $hoje >= $c['inicio'] ) ) {
			$agora = $h;
		}
	}
	if ( ! $lista ) {
		return '';
	}
	$GLOBALS['dp_usa_rodizio'] = true;
	$larg   = (int) explode( 'x', $info['d'] )[0];
	$larg_m = $info['m'] ? (int) explode( 'x', $info['m'] )[0] : $larg;
	return '<div class="ad-peca ad-interno ad-rodizio" style="--w:' . $larg . 'px;--wm:' . $larg_m . 'px" data-rodizio="' . esc_attr( wp_json_encode( $lista ) ) . '">' . $agora . '</div>';
}

/** Sorteio no navegador: confere a data de Brasília e espalha as campanhas pelas posições da página. */
add_action( 'wp_footer', function () {
	if ( empty( $GLOBALS['dp_usa_rodizio'] ) ) {
		return;
	}
	?>
<script>
(function(){
  var usos = {};
  function hoje(){ try { return new Intl.DateTimeFormat('en-CA',{timeZone:'America/Sao_Paulo'}).format(new Date()); } catch(e){ return new Date().toISOString().slice(0,10); } }
  function esconder(el){ var ad = el.closest('.ad,.ad-ancora'); if (ad) { (ad.closest('.ad-faixa,.ad-topo') || ad).style.display = 'none'; } }
  function rodar(raiz){
    var d = hoje();
    var els = (raiz && raiz.querySelectorAll) ? raiz.querySelectorAll('[data-rodizio]') : [];
    if (raiz && raiz.matches && raiz.matches('[data-rodizio]')) els = [raiz];
    Array.prototype.forEach.call(els, function(el){
      if (el.dataset.rodOk) return; el.dataset.rodOk = '1';
      var lista; try { lista = JSON.parse(el.dataset.rodizio); } catch(e){ return; }
      lista = lista.filter(function(c){ return (!c.i || d >= c.i) && (!c.f || d <= c.f); });
      if (!lista.length) { el.innerHTML = ''; esconder(el); return; }
      // Menos usada na página primeiro; empate decidido por sorteio.
      lista.sort(function(a,b){ return ((usos[a.id]||0) - (usos[b.id]||0)) || (Math.random() - 0.5); });
      // Só conta o que o leitor vê: posições escondidas pelo nível de anúncios não "gastam" a campanha.
      var c = lista[0]; if (el.offsetParent !== null) usos[c.id] = (usos[c.id]||0) + 1;
      el.innerHTML = c.h;
    });
  }
  window.dpRodizio = rodar;
  rodar(document);
  if (window.MutationObserver) {
    new MutationObserver(function(ms){ ms.forEach(function(m){ Array.prototype.forEach.call(m.addedNodes, function(n){ if (n.nodeType === 1) rodar(n); }); }); })
      .observe(document.body, {childList:true, subtree:true});
  }
})();
</script>
	<?php
}, 31 );

/* ======================= Telas da Redação ======================= */

/** Quadro "Campanhas em rodízio" no alto da tela de Anúncios. */
function dp_red_quadro_campanhas() {
	$lista = dp_campanhas();
	$posicoes = 0;
	foreach ( dp_posicoes() as $k => $i ) {
		if ( dp_anuncio_dados( $k )['tipo'] === 'rodizio' ) {
			$posicoes++;
		}
	}
	?>
	<section class="red-caixa red-campanhas">
		<div class="red-cab-sec"><h2>Campanhas em rodízio</h2><a class="red-bt" href="<?php echo esc_url( dp_red_url( 'anuncio', 'campanha-nova' ) ); ?>">Nova campanha</a></div>
		<p class="red-dica">Cada campanha tem as peças em vários tamanhos. As <b><?php echo (int) $posicoes; ?> posições</b> marcadas como "Campanhas em rodízio" mostram, a cada visita, uma das campanhas no ar, espalhando as campanhas pela página. Fora do período ou pausada, a campanha sai sozinha.</p>
		<?php if ( ! $lista ) : ?>
			<p>Nenhuma campanha cadastrada.</p>
		<?php else : ?>
		<table class="red-tabela">
			<thead><tr><th><span class="sr">Peça</span></th><th>Campanha</th><th>Período</th><th>Situação</th><th>Link</th><th><span class="sr">Ações</span></th></tr></thead>
			<tbody>
			<?php foreach ( $lista as $id => $c ) :
				$c = dp_campanha( $id );
				$e = dp_campanha_estado( $c );
				$mini = (int) ( $c['imgs']['300x250'] ?? ( $c['imgs'] ? reset( $c['imgs'] ) : 0 ) ); ?>
				<tr>
					<td class="red-mini-camp"><?php echo $mini ? wp_get_attachment_image( $mini, 'medium', false, array( 'alt' => '' ) ) : ''; // phpcs:ignore ?></td>
					<td class="t"><a href="<?php echo esc_url( dp_red_url( 'anuncio', 'campanha-' . $id ) ); ?>"><?php echo esc_html( $c['nome'] ); ?></a><br><small><?php echo (int) count( array_filter( $c['imgs'] ) ); ?> de <?php echo (int) count( dp_campanha_tamanhos() ); ?> tamanhos</small></td>
					<td><?php echo esc_html( dp_red_periodo_txt( $c ) ); ?></td>
					<td><span class="red-estado e-<?php echo esc_attr( $e ); ?>"><?php echo esc_html( dp_campanha_estado_txt( $e ) ); ?></span></td>
					<td><?php echo $c['link'] ? '<small>' . esc_html( wp_parse_url( $c['link'], PHP_URL_HOST ) ?: $c['link'] ) . '</small>' : '<small class="red-falta">Sem link</small>'; ?></td>
					<td class="acoes"><a href="<?php echo esc_url( dp_red_url( 'anuncio', 'campanha-' . $id ) ); ?>">Editar</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</section>
	<?php
}

function dp_red_periodo_txt( $c ) {
	$f = function ( $d ) {
		return $d ? date_i18n( 'd/m/Y', strtotime( $d ) ) : '';
	};
	if ( ! $c['inicio'] && ! $c['fim'] ) {
		return 'Sem prazo';
	}
	if ( $c['inicio'] && $c['fim'] ) {
		return $c['inicio'] === $c['fim'] ? 'Só em ' . $f( $c['inicio'] ) : $f( $c['inicio'] ) . ' a ' . $f( $c['fim'] );
	}
	return $c['inicio'] ? 'A partir de ' . $f( $c['inicio'] ) : 'Até ' . $f( $c['fim'] );
}

function dp_red_tela_campanha( $id ) {
	$nova = $id === 'nova';
	$c    = $nova ? array( 'nome' => '', 'link' => '', 'alt' => '', 'nova_aba' => '1', 'inicio' => '', 'fim' => '', 'pausada' => '', 'imgs' => array() ) : dp_campanha( $id );
	?>
	<form class="red-form" method="post" action="" id="red-form">
		<?php wp_nonce_field( 'dp_red_campanha_' . $id, 'dp_red_nonce' ); ?>
		<div class="red-cab"><h1><?php echo $nova ? 'Nova campanha' : esc_html( $c['nome'] ); ?></h1><a class="red-link" href="<?php echo esc_url( dp_red_url( 'anuncios' ) ); ?>">Voltar para Anúncios</a></div>
		<div class="red-grade">
			<div class="red-col-texto">
				<label class="red-campo"><span>Nome da campanha <small>(só a equipe vê)</small></span>
					<input type="text" name="nome" required maxlength="80" value="<?php echo esc_attr( $c['nome'] ); ?>"></label>
				<label class="red-campo"><span>Link <small>(site, WhatsApp, e-mail ou página do portal)</small></span>
					<input type="text" inputmode="url" name="link" value="<?php echo esc_attr( $c['link'] ); ?>" placeholder="https://… , e-mail ou /pagina-do-portal/"></label>
				<label class="red-campo"><span>Descrição da imagem <small>(lida por quem usa leitor de tela)</small></span>
					<input type="text" name="alt" maxlength="140" value="<?php echo esc_attr( $c['alt'] ); ?>"></label>
				<label class="red-campo" style="font-weight:400"><input type="checkbox" name="nova_aba" value="1" <?php checked( $c['nova_aba'], '1' ); ?>> Abrir o link em nova aba</label>
				<div class="red-inline">
					<label class="red-campo"><span>Começa em <small>(opcional)</small></span><input type="date" name="inicio" value="<?php echo esc_attr( $c['inicio'] ); ?>"></label>
					<label class="red-campo"><span>Termina em <small>(opcional; o último dia em que aparece)</small></span><input type="date" name="fim" value="<?php echo esc_attr( $c['fim'] ); ?>"></label>
				</div>
				<label class="red-campo" style="font-weight:400"><input type="checkbox" name="pausada" value="1" <?php checked( $c['pausada'], '1' ); ?>> <b>Pausada</b>: não aparece no site, mesmo dentro do período</label>

				<h2 class="red-sub">Peças</h2>
				<p class="red-dica">Envie cada tamanho no dobro da medida para ficar nítido (ex.: 970 × 90 em 1940 × 180 px). Tamanho que faltar: a campanha só não entra nas posições daquele tamanho.</p>
				<div class="red-pecas">
				<?php foreach ( dp_campanha_tamanhos() as $t => $rot ) :
					$img = (int) ( $c['imgs'][ $t ] ?? 0 ); ?>
					<div class="red-campo red-peca">
						<span><?php echo esc_html( dp_tamanho_txt( $t ) ); ?> <small><?php echo esc_html( $rot ); ?></small></span>
						<div class="red-foto" data-img="img_<?php echo esc_attr( $t ); ?>"><?php echo $img ? wp_get_attachment_image( $img, 'medium' ) : '<span>Sem peça</span>'; // phpcs:ignore ?></div>
						<input type="hidden" name="img_<?php echo esc_attr( $t ); ?>" value="<?php echo (int) $img; ?>">
						<p><button type="button" class="red-bt sec" data-escolher="img_<?php echo esc_attr( $t ); ?>">Escolher</button> <button type="button" class="red-link-perigo" data-tirar="img_<?php echo esc_attr( $t ); ?>" <?php echo $img ? '' : 'hidden'; ?>>Tirar</button></p>
					</div>
				<?php endforeach; ?>
				</div>
				<div class="red-botoes"><button type="submit" class="red-bt">Salvar campanha</button>
					<?php if ( ! $nova ) : ?><button type="submit" name="excluir" value="1" class="red-link-perigo" onclick="return confirm('Excluir esta campanha? As imagens continuam na biblioteca de mídia.');">Excluir campanha</button><?php endif; ?></div>
			</div>
			<aside class="red-col-lado">
				<section class="red-caixa">
					<h2>Onde aparece</h2>
					<p class="red-dica">Em todas as posições marcadas como "Campanhas em rodízio" na tela de Anúncios, de acordo com o nível de anúncios de cada página. Depois de salvar, limpe o cache do site.</p>
				</section>
			</aside>
		</div>
	</form>
	<script>
	(function(){
		var f=document.getElementById('red-form'), frames={};
		f.querySelectorAll('[data-escolher]').forEach(function(bt){
			var c=bt.dataset.escolher, campo=f.querySelector('input[name="'+c+'"]'), area=f.querySelector('[data-img="'+c+'"]'), tirar=f.querySelector('[data-tirar="'+c+'"]');
			bt.addEventListener('click',function(){
				if(!window.wp||!wp.media){alert('O envio de imagens ainda está carregando. Tente de novo em alguns segundos.');return;}
				if(!frames[c]){frames[c]=wp.media({title:'Peça da campanha',button:{text:'Usar esta imagem'},library:{type:'image'},multiple:false});
					frames[c].on('select',function(){var a=frames[c].state().get('selection').first().toJSON();campo.value=a.id;area.innerHTML='';var i=document.createElement('img');i.src=a.url;i.alt='';area.appendChild(i);tirar.hidden=false;});}
				frames[c].open();
			});
			tirar.addEventListener('click',function(){campo.value='0';area.innerHTML='<span>Sem peça</span>';tirar.hidden=true;});
		});
	})();
	</script>
	<?php
}

function dp_red_salvar_campanha( $id ) {
	$volta = function ( $erro ) use ( $id ) {
		wp_safe_redirect( add_query_arg( 'erro', rawurlencode( $erro ), dp_red_url( 'anuncio', 'campanha-' . $id ) ) );
		exit;
	};
	if ( ! isset( $_POST['dp_red_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_red_nonce'] ) ), 'dp_red_campanha_' . $id ) ) {
		$volta( 'A sessão expirou. Recarregue a página e salve de novo.' );
	}
	$todas = dp_campanhas();
	if ( $id !== 'nova' && ! isset( $todas[ $id ] ) ) {
		$volta( 'Esta campanha não existe mais.' );
	}
	if ( $id !== 'nova' && ! empty( $_POST['excluir'] ) ) {
		unset( $todas[ $id ] );
		update_option( 'dp_campanhas', $todas, false );
		dp_limpar_cache();
		wp_safe_redirect( add_query_arg( 'salvo', 'campanha', dp_red_url( 'anuncios' ) ) );
		exit;
	}
	$data = function ( $n ) {
		$v = sanitize_text_field( wp_unslash( $_POST[ $n ] ?? '' ) );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	$nome = sanitize_text_field( wp_unslash( $_POST['nome'] ?? '' ) );
	if ( $nome === '' ) {
		$volta( 'Dê um nome à campanha.' );
	}
	$imgs = array();
	foreach ( array_keys( dp_campanha_tamanhos() ) as $t ) {
		$v = absint( $_POST[ 'img_' . $t ] ?? 0 );
		if ( $v && wp_attachment_is_image( $v ) ) {
			$imgs[ $t ] = $v;
		}
	}
	if ( ! $imgs ) {
		$volta( 'Escolha pelo menos uma peça.' );
	}
	$nova = array(
		'nome'     => $nome,
		'link'     => dp_campanha_link( wp_unslash( $_POST['link'] ?? '' ) ),
		'alt'      => sanitize_text_field( wp_unslash( $_POST['alt'] ?? '' ) ),
		'nova_aba' => empty( $_POST['nova_aba'] ) ? '' : '1',
		'inicio'   => $data( 'inicio' ),
		'fim'      => $data( 'fim' ),
		'pausada'  => empty( $_POST['pausada'] ) ? '' : '1',
		'imgs'     => $imgs,
	);
	if ( $nova['inicio'] && $nova['fim'] && $nova['fim'] < $nova['inicio'] ) {
		$volta( 'A data de término está antes da data de início.' );
	}
	if ( $id === 'nova' ) {
		$base = sanitize_title( $nome ) ?: 'campanha';
		$id   = $base;
		$n    = 2;
		while ( isset( $todas[ $id ] ) || $id === 'nova' ) {
			$id = $base . '-' . $n++;
		}
	}
	$todas[ $id ] = $nova;
	update_option( 'dp_campanhas', $todas, false );
	dp_limpar_cache();
	wp_safe_redirect( add_query_arg( 'salvo', 'campanha', dp_red_url( 'anuncio', 'campanha-' . $id ) ) );
	exit;
}

/** Link da campanha: endereço completo, e-mail (mailto:) ou caminho do próprio portal ("/instituto-idedis/"). */
function dp_campanha_link( $v ) {
	$v = trim( (string) $v );
	if ( $v === '' ) {
		return '';
	}
	if ( preg_match( '~^/[^/]~', $v ) ) {
		return preg_replace( '~[^A-Za-z0-9/_\-.?=&#%]~', '', $v );
	}
	if ( is_email( $v ) ) {
		return 'mailto:' . $v;
	}
	if ( ! preg_match( '~^(https?:|mailto:)~i', $v ) ) {
		$v = 'https://' . $v;
	}
	return esc_url_raw( $v, array( 'http', 'https', 'mailto' ) );
}
