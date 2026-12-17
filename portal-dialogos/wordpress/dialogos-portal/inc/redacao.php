<?php
/**
 * Redação: área própria do portal para escrever e publicar, fora do painel do WordPress.
 *   /redacao/              lista de matérias
 *   /redacao/nova/         matéria nova
 *   /redacao/editar/123/   editar a matéria 123
 *   /redacao/autores/      autores (foto, cargo e mini currículo)
 *   /redacao/anuncios/     posições de anúncio numeradas
 *   /entrar/               atalho para o login
 * Quem não é administrador entra direto na Redação e não vê o painel do WordPress.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DP_RED_VERSAO_ROTAS = '3';

/* ---------- Rotas ---------- */
add_action( 'init', function () {
	add_rewrite_rule( '^redacao/?$', 'index.php?dp_redacao=lista', 'top' );
	add_rewrite_rule( '^redacao/nova/?$', 'index.php?dp_redacao=nova', 'top' );
	add_rewrite_rule( '^redacao/editar/([0-9]+)/?$', 'index.php?dp_redacao=editar&dp_red_id=$matches[1]', 'top' );
	add_rewrite_rule( '^redacao/autores/?$', 'index.php?dp_redacao=autores', 'top' );
	add_rewrite_rule( '^redacao/autores/novo/?$', 'index.php?dp_redacao=autor&dp_red_id=0', 'top' );
	add_rewrite_rule( '^redacao/autores/editar/([0-9]+)/?$', 'index.php?dp_redacao=autor&dp_red_id=$matches[1]', 'top' );
	add_rewrite_rule( '^redacao/anuncios/?$', 'index.php?dp_redacao=anuncios', 'top' );
	add_rewrite_rule( '^redacao/anuncios/([a-z0-9-]+)/?$', 'index.php?dp_redacao=anuncio&dp_red_pos=$matches[1]', 'top' );
	add_rewrite_rule( '^entrar/?$', 'index.php?dp_redacao=entrar', 'top' );
	// Se algo regravou os endereços sem as rotas da Redação (troca de domínio, ativação de plugin), refaz sozinho.
	$regras = get_option( 'rewrite_rules' );
	if ( get_option( 'dp_red_rotas' ) !== DP_RED_VERSAO_ROTAS || ( is_array( $regras ) && ! isset( $regras['^entrar/?$'] ) ) ) {
		flush_rewrite_rules( false );
		update_option( 'dp_red_rotas', DP_RED_VERSAO_ROTAS );
	}
} );
add_filter( 'query_vars', function ( $v ) {
	$v[] = 'dp_redacao';
	$v[] = 'dp_red_id';
	$v[] = 'dp_red_pos';
	return $v;
} );

function dp_red_url( $tela = '', $id = 0 ) {
	if ( $tela === 'nova' ) {
		return home_url( '/redacao/nova/' );
	}
	if ( $tela === 'editar' ) {
		return home_url( '/redacao/editar/' . (int) $id . '/' );
	}
	if ( $tela === 'autores' ) {
		return home_url( '/redacao/autores/' );
	}
	if ( $tela === 'autor' ) {
		return home_url( $id ? '/redacao/autores/editar/' . (int) $id . '/' : '/redacao/autores/novo/' );
	}
	if ( $tela === 'anuncios' ) {
		return home_url( '/redacao/anuncios/' );
	}
	if ( $tela === 'anuncio' ) {
		return home_url( '/redacao/anuncios/' . sanitize_key( $id ) . '/' );
	}
	return home_url( '/redacao/' );
}

function dp_red_pode() {
	return is_user_logged_in() && current_user_can( 'edit_posts' );
}

/* ---------- Quem não é administrador fica na Redação ---------- */
add_filter( 'login_redirect', function ( $destino, $pedido, $user ) {
	if ( $user instanceof WP_User && ! user_can( $user, 'manage_options' ) && user_can( $user, 'edit_posts' ) ) {
		return dp_red_url();
	}
	return $destino;
}, 20, 3 );

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || current_user_can( 'manage_options' ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	global $pagenow;
	// Liberadas: envio de imagens e o próprio perfil (senha e verificação em duas etapas).
	if ( in_array( $pagenow, array( 'async-upload.php', 'media-upload.php', 'profile.php', 'admin-post.php' ), true ) ) {
		return;
	}
	wp_safe_redirect( dp_red_url() );
	exit;
} );

add_filter( 'show_admin_bar', function ( $mostrar ) {
	return current_user_can( 'manage_options' ) ? $mostrar : false;
} );

/* ---------- Tela de login com a marca do portal ---------- */
add_action( 'login_head', function () {
	$logo = get_theme_file_uri( 'assets/logo.png' );
	echo '<style id="dp-login">
	body.login{background:#f2f3f7;font-family:"Public Sans",system-ui,-apple-system,"Segoe UI",sans-serif}
	body.login h1 a,body.login .wp-login-logo a{background:url(' . esc_url( $logo ) . ') center/contain no-repeat!important;width:260px!important;height:60px!important;margin-bottom:28px}
	.login form{border:0;border-top:4px solid #00054c;box-shadow:0 8px 30px rgba(0,5,76,.08);border-radius:2px}
	.login label{color:#00054c;font-weight:600}
	body.login .button-primary{background:#d95924!important;border-color:#d95924!important;color:#fff!important;font-weight:700;text-shadow:none;box-shadow:none}
	body.login .button-primary:hover,body.login .button-primary:focus{background:#b9481a!important;border-color:#b9481a!important}
	body.login .wp-hide-pw,body.login .wp-hide-pw .dashicons{color:#00054c}
	.login #nav a,.login #backtoblog a{color:#00054c}
	input:focus{border-color:#00054c!important;box-shadow:0 0 0 1px #00054c!important}
	.language-switcher{display:none}
	.dp-idedis{text-align:center;margin:26px 0 0;font:600 12px/1.4 system-ui,sans-serif;color:#5b6072}
	.dp-idedis img{display:block;margin:8px auto 0;width:170px;height:auto}
	</style>';
} );
add_action( 'login_footer', function () {
	echo '<p class="dp-idedis">Uma iniciativa<img src="' . esc_url( get_theme_file_uri( 'assets/idedis-cor-curto.png' ) ) . '" alt="Instituto IDEDIS"></p>';
} );
add_filter( 'login_headerurl', function () {
	return home_url( '/' );
} );
add_filter( 'login_headertext', function () {
	return 'Diálogos Estruturantes · Redação';
} );

/* ---------- Telas da Redação ---------- */
add_action( 'template_redirect', function () {
	$tela = get_query_var( 'dp_redacao' );
	if ( ! $tela ) {
		return;
	}
	nocache_headers();
	if ( $tela === 'entrar' ) {
		wp_safe_redirect( dp_red_pode() ? dp_red_url() : wp_login_url( dp_red_url() ) );
		exit;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( home_url( add_query_arg( array() ) ) ) );
		exit;
	}
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Seu usuário não tem acesso à Redação. Fale com a administração do portal.', 'Sem acesso', array( 'response' => 403 ) );
	}
	// Autores e anúncios: só quem edita matérias de outras pessoas (editores e administradores).
	if ( in_array( $tela, array( 'autores', 'autor', 'anuncios', 'anuncio' ), true ) && ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Só editores e administradores mexem em autores e anúncios.', 'Sem acesso', array( 'response' => 403 ) );
	}
	if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
		if ( $tela === 'autor' ) {
			dp_red_salvar_autor();
		} elseif ( $tela === 'anuncio' || $tela === 'anuncios' ) {
			dp_red_salvar_anuncio( $tela );
		} else {
			dp_red_salvar();
		}
		exit;
	}
	if ( $tela === 'lista' ) {
		dp_red_pagina( 'Matérias', 'dp_red_tela_lista' );
	} elseif ( $tela === 'autores' ) {
		dp_red_pagina( 'Autores', 'dp_red_tela_autores' );
	} elseif ( $tela === 'autor' ) {
		$uid = absint( get_query_var( 'dp_red_id' ) );
		if ( $uid && ! dp_autor_editavel( $uid ) ) {
			wp_die( 'Este perfil não pode ser editado pela Redação.', 'Sem acesso', array( 'response' => 403 ) );
		}
		dp_red_pagina( $uid ? 'Editar autor' : 'Novo autor', function () use ( $uid ) {
			dp_red_tela_autor( $uid );
		}, true );
	} elseif ( $tela === 'anuncios' ) {
		dp_red_pagina( 'Anúncios', 'dp_red_tela_anuncios' );
	} elseif ( $tela === 'anuncio' ) {
		$pos = sanitize_key( get_query_var( 'dp_red_pos' ) );
		if ( strpos( $pos, 'campanha-' ) === 0 ) {
			$cid = substr( $pos, 9 );
			if ( $cid !== 'nova' && ! dp_campanha( $cid ) ) {
				wp_die( 'Esta campanha não existe.', 'Não encontrada', array( 'response' => 404 ) );
			}
			dp_red_pagina( 'Campanha', function () use ( $cid ) {
				dp_red_tela_campanha( $cid );
			}, true );
			exit;
		}
		if ( ! isset( dp_posicoes()[ $pos ] ) ) {
			wp_die( 'Esta posição de anúncio não existe.', 'Não encontrada', array( 'response' => 404 ) );
		}
		dp_red_pagina( 'Anúncio', function () use ( $pos ) {
			dp_red_tela_anuncio( $pos );
		}, true );
	} else {
		$id = $tela === 'editar' ? absint( get_query_var( 'dp_red_id' ) ) : 0;
		if ( $id && ( get_post_type( $id ) !== 'post' || ! current_user_can( 'edit_post', $id ) ) ) {
			wp_die( 'Esta matéria não existe ou você não pode editá-la.', 'Sem acesso', array( 'response' => 403 ) );
		}
		dp_red_pagina( $id ? 'Editar matéria' : 'Nova matéria', function () use ( $id ) {
			dp_red_tela_editor( $id );
		}, true );
	}
	exit;
} );

/* ---------- Esqueleto da página ---------- */
function dp_red_pagina( $titulo, $corpo, $editor = false ) {
	if ( $editor ) {
		wp_enqueue_media();
		wp_enqueue_editor();
	}
	$u = wp_get_current_user();
	// Monta o corpo antes do cabeçalho: o editor de texto registra aqui os estilos e scripts que o cabeçalho imprime.
	ob_start();
	call_user_func( $corpo );
	$html_corpo = ob_get_clean();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( $titulo ); ?> · Redação · Diálogos Estruturantes</title>
<?php wp_print_styles(); wp_print_head_scripts(); ?>
<style><?php echo dp_red_css(); // phpcs:ignore ?></style>
</head>
<body class="red">
<header class="red-topo"><div class="red-wrap">
	<a class="red-marca" href="<?php echo esc_url( dp_red_url() ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/logo-branco.png' ) ); ?>" alt="Diálogos Estruturantes" width="170" height="38"><span>Redação</span></a>
	<nav class="red-nav">
		<a href="<?php echo esc_url( dp_red_url() ); ?>">Matérias</a>
		<a class="red-bt-novo" href="<?php echo esc_url( dp_red_url( 'nova' ) ); ?>">Nova matéria</a>
		<?php if ( current_user_can( 'edit_others_posts' ) ) : ?><a href="<?php echo esc_url( dp_red_url( 'autores' ) ); ?>">Autores</a><a href="<?php echo esc_url( dp_red_url( 'anuncios' ) ); ?>">Anúncios</a><?php endif; ?>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">Ver o portal</a>
		<?php if ( current_user_can( 'manage_options' ) ) : ?><a href="<?php echo esc_url( admin_url() ); ?>">Painel do WordPress</a><?php endif; ?>
		<span class="red-quem"><?php echo esc_html( $u->display_name ); ?> · <a href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>">Perfil e segurança</a> · <a href="<?php echo esc_url( wp_logout_url( wp_login_url() ) ); ?>">Sair</a></span>
	</nav>
</div></header>
<main class="red-wrap red-main">
	<?php if ( isset( $_GET['salvo'] ) ) : ?><div class="red-aviso ok" role="status"><?php echo esc_html( dp_red_msg( sanitize_key( $_GET['salvo'] ) ) ); ?></div><?php endif; ?>
	<?php if ( isset( $_GET['erro'] ) ) : ?><div class="red-aviso erro" role="alert"><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['erro'] ) ) ); ?></div><?php endif; ?>
	<?php echo $html_corpo; // phpcs:ignore -- montado acima com escapes próprios ?>
</main>
<?php
	if ( $editor ) {
		wp_print_media_templates();
	}
	wp_print_footer_scripts();
	?>
</body></html>
	<?php
}

function dp_red_msg( $k ) {
	$m = array(
		'draft'   => 'Rascunho salvo.',
		'pending' => 'Enviada para revisão. Quem pode publicar vai ver a matéria na lista como "Aguardando revisão".',
		'publish' => 'Matéria publicada.',
		'future'  => 'Matéria agendada.',
		'lixeira' => 'Matéria movida para a lixeira.',
		'autor'   => 'Autor salvo.',
		'anuncio' => 'Anúncio salvo. Limpe o cache do site para ele aparecer para todos.',
		'campanha'=> 'Campanha salva. O cache do site foi limpo.',
		'config'  => 'Configuração dos anúncios salva. Limpe o cache do site para valer para todos.',
	);
	return $m[ $k ] ?? 'Salvo.';
}

function dp_red_status( $s ) {
	$m = array( 'draft' => 'Rascunho', 'pending' => 'Aguardando revisão', 'publish' => 'Publicada', 'future' => 'Agendada', 'private' => 'Privada' );
	return $m[ $s ] ?? $s;
}

/* ---------- Lista ---------- */
function dp_red_tela_lista() {
	$filtro = isset( $_GET['situacao'] ) ? sanitize_key( $_GET['situacao'] ) : '';
	$busca  = isset( $_GET['busca'] ) ? sanitize_text_field( wp_unslash( $_GET['busca'] ) ) : '';
	$pag    = max( 1, absint( $_GET['pag'] ?? 1 ) );
	$args   = array(
		'post_type'      => 'post',
		'post_status'    => $filtro && in_array( $filtro, array( 'draft', 'pending', 'publish', 'future' ), true ) ? $filtro : array( 'draft', 'pending', 'publish', 'future' ),
		'posts_per_page' => 30,
		'paged'          => $pag,
		's'              => $busca,
		'orderby'        => 'modified',
		'order'          => 'DESC',
	);
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		$args['author'] = get_current_user_id();
	}
	$q = new WP_Query( $args );
	$abas = array( '' => 'Todas', 'draft' => 'Rascunhos', 'pending' => 'Aguardando revisão', 'future' => 'Agendadas', 'publish' => 'Publicadas' );
	?>
	<div class="red-cab"><h1>Matérias</h1><a class="red-bt" href="<?php echo esc_url( dp_red_url( 'nova' ) ); ?>">Nova matéria</a></div>
	<form class="red-filtros" method="get" action="<?php echo esc_url( dp_red_url() ); ?>">
		<div class="red-abas">
		<?php foreach ( $abas as $k => $rot ) : ?>
			<a class="<?php echo $filtro === $k ? 'ativo' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'situacao' => $k ?: null, 'busca' => $busca ?: null ), dp_red_url() ) ); ?>"><?php echo esc_html( $rot ); ?></a>
		<?php endforeach; ?>
		</div>
		<?php if ( $filtro ) : ?><input type="hidden" name="situacao" value="<?php echo esc_attr( $filtro ); ?>"><?php endif; ?>
		<label class="red-busca"><span class="sr">Buscar matérias</span><input type="search" name="busca" value="<?php echo esc_attr( $busca ); ?>" placeholder="Buscar pelo título"></label>
	</form>
	<?php if ( ! $q->have_posts() ) : ?>
		<p class="red-vazio">Nenhuma matéria aqui. <a href="<?php echo esc_url( dp_red_url( 'nova' ) ); ?>">Escreva a primeira.</a></p>
	<?php else : ?>
	<table class="red-tabela">
		<thead><tr><th>Título</th><th>Situação</th><th>Editoria</th><th>Autor</th><th>Atualizada</th><th><span class="sr">Ações</span></th></tr></thead>
		<tbody>
		<?php foreach ( $q->posts as $p ) :
			$cats = wp_list_pluck( get_the_category( $p->ID ), 'name' ); ?>
			<tr>
				<td class="t"><a href="<?php echo esc_url( dp_red_url( 'editar', $p->ID ) ); ?>"><?php echo esc_html( $p->post_title ?: '(sem título)' ); ?></a><?php if ( is_sticky( $p->ID ) ) : ?> <span class="red-tipo t-gam">Manchete</span><?php endif; ?></td>
				<td><span class="red-sit s-<?php echo esc_attr( $p->post_status ); ?>"><?php echo esc_html( dp_red_status( $p->post_status ) ); ?></span></td>
				<td><?php echo esc_html( implode( ', ', $cats ) ); ?></td>
				<td><?php echo esc_html( dp_autores_nomes( $p ) ); ?></td>
				<td><?php echo esc_html( get_the_modified_date( 'd/m/Y H:i', $p ) ); ?></td>
				<td class="acoes"><a href="<?php echo esc_url( dp_red_url( 'editar', $p->ID ) ); ?>">Editar</a>
					<a href="<?php echo esc_url( $p->post_status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ); ?>" target="_blank" rel="noopener"><?php echo $p->post_status === 'publish' ? 'Ver' : 'Pré-visualizar'; ?></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $q->max_num_pages > 1 ) : ?>
		<nav class="red-pag">
			<?php for ( $i = 1; $i <= $q->max_num_pages; $i++ ) : ?>
				<a class="<?php echo $i === $pag ? 'ativo' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'pag', $i ) ); ?>"><?php echo (int) $i; ?></a>
			<?php endfor; ?>
		</nav>
	<?php endif; endif;
}

/* ---------- Editor ---------- */
function dp_red_tela_editor( $id ) {
	$p      = $id ? get_post( $id ) : null;
	$m      = function ( $k ) use ( $id ) {
		return $id ? (string) get_post_meta( $id, $k, true ) : '';
	};
	$modelo = $m( 'dp_modelo' ) ?: 'materia';
	$cats   = $id ? wp_get_post_categories( $id ) : array();
	$tags   = $id ? implode( ', ', wp_get_post_tags( $id, array( 'fields' => 'names' ) ) ) : '';
	$thumb  = $id ? (int) get_post_thumbnail_id( $id ) : 0;
	$autor  = $p ? (int) $p->post_author : get_current_user_id();
	$galeria = $id ? dp_galeria_ids( $id ) : array();
	$pode_publicar = current_user_can( 'publish_posts' );
	$status = $p ? $p->post_status : 'draft';
	$modelos = array( 'materia' => 'Matéria', 'materia_video' => 'Matéria com vídeo', 'explicador' => 'Entenda (explicador)', 'opiniao' => 'Opinião (artigo)', 'parceiro' => 'Conteúdo de parceiro' );
	// Todas as editorias, menos "Sem categoria" (a editoria padrão do portal é Infra, que precisa aparecer).
	$editorias = array_values( array_filter( get_categories( array( 'hide_empty' => false ) ), function ( $c ) {
		return ! in_array( $c->slug, array( 'uncategorized', 'sem-categoria' ), true );
	} ) );
	$autores = get_users( array( 'capability' => 'edit_posts', 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) );
	$escolhidos = $p ? dp_autores_ids( $p ) : array( $autor );
	$pode_autor = current_user_can( 'edit_others_posts' );
	?>
	<form class="red-form" method="post" action="" id="red-form">
		<?php wp_nonce_field( 'dp_red_salvar_' . $id, 'dp_red_nonce' ); ?>
		<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
		<div class="red-cab">
			<h1><?php echo $id ? 'Editar matéria' : 'Nova matéria'; ?></h1>
			<?php if ( $p ) : ?><span class="red-sit s-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( dp_red_status( $status ) ); ?></span><?php endif; ?>
		</div>
		<div class="red-grade">
			<div class="red-col-texto">
				<label class="red-campo"><span>Chapéu <small>(opcional, palavra curta acima do título)</small></span>
					<input type="text" name="chapeu" maxlength="40" value="<?php echo esc_attr( $m( 'dp_chapeu' ) ); ?>"></label>
				<label class="red-campo red-titulo"><span>Título</span>
					<input type="text" name="titulo" required maxlength="160" value="<?php echo esc_attr( $p ? $p->post_title : '' ); ?>" placeholder="Título da matéria"></label>
				<label class="red-campo"><span>Linha fina <small>(até 2 linhas, logo abaixo do título)</small></span>
					<textarea name="linha_fina" rows="2" maxlength="220"><?php echo esc_textarea( $m( 'dp_linha_fina' ) ); ?></textarea></label>
				<div class="red-campo"><span>Texto</span>
					<p class="red-dica">O título da matéria já é o título principal (H1) da página. Dentro do texto, use <b>Intertítulo (H2)</b> para dividir as seções e <b>Subtítulo (H3)</b> dentro delas.</p>
					<?php
					wp_editor( $p ? $p->post_content : '', 'red_texto', array(
						'textarea_name' => 'texto',
						'textarea_rows' => 22,
						'media_buttons' => true,
						'wpautop'       => false,
						'quicktags'     => array( 'buttons' => 'strong,em,link,ul,ol,li,close' ),
						'tinymce'       => array(
							'block_formats'   => 'Parágrafo=p;Intertítulo (H2)=h2;Subtítulo (H3)=h3;Título menor (H4)=h4',
							'toolbar1'        => 'formatselect,bold,italic,underline,strikethrough,superscript,subscript,|,bullist,numlist,blockquote,hr,|,alignleft,aligncenter,alignright,|,link,unlink',
							'toolbar2'        => 'styleselect,pastetext,removeformat,charmap,|,undo,redo,|,wp_help',
							'style_formats'   => wp_json_encode( array(
								array( 'title' => 'Quadro (box)', 'block' => 'p', 'classes' => 'quadro' ),
								array( 'title' => 'Quadro comercial (identificado)', 'block' => 'p', 'classes' => 'quadro comercial' ),
								array( 'title' => 'Pergunta de entrevista (numerada)', 'block' => 'p', 'classes' => 'pergunta' ),
								array( 'title' => 'Citação em destaque', 'block' => 'blockquote', 'wrapper' => true ),
							) ),
							'content_style'   => 'body{font-family:Georgia,serif;font-size:18px;line-height:1.6;color:#1d2033;max-width:720px;margin:16px auto}h2{font-size:26px;color:#00054c}h3{font-size:21px;color:#00054c}h4{font-size:18px;color:#00054c}blockquote{border-left:4px solid #d95924;margin:1em 0;padding:.2em 1em;font-style:italic}p.quadro{background:#f2f3f7;border-left:4px solid #d95924;padding:12px 16px;font-family:system-ui,sans-serif;font-size:16px}p.quadro strong:first-child{display:block}p.quadro.comercial{border-left-color:#00054c}p.quadro.comercial{background:#fff;border:1px solid #dfe2ea;border-left:4px solid #00054c}p.pergunta{color:#00054c;border-top:1px solid #dfe2ea;padding-top:12px}a{color:#1b5ec2}',
							'paste_as_text'   => false,
							'wordpress_adv_hidden' => false,
						),
					) );
					?>
				</div>
				<div class="red-campo cond" data-modelo="explicador"><span>Em resumo <small>(só no modelo Entenda; um item por linha)</small></span>
					<textarea name="em_resumo" rows="4"><?php echo esc_textarea( $m( 'dp_em_resumo' ) ); ?></textarea></div>
			</div>
			<aside class="red-col-lado">
				<section class="red-caixa">
					<h2>Publicação</h2>
					<?php if ( $pode_publicar ) : ?>
						<label class="red-campo"><span>Data e hora <small>(deixe em branco para publicar agora; uma data futura agenda)</small></span>
							<input type="datetime-local" name="data" value="<?php echo $p && in_array( $status, array( 'future', 'publish' ), true ) ? esc_attr( get_the_date( 'Y-m-d\TH:i', $p ) ) : ''; ?>"></label>
					<?php endif; ?>
					<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
						<label class="red-check-manchete"><input type="checkbox" name="manchete" value="1" <?php checked( $p && is_sticky( $p->ID ) ); ?>> <span><b>Manchete da capa</b><small>Vira o destaque principal da home assim que estiver publicada. Se for agendada, a manchete atual fica até a hora marcada.</small></span></label>
					<?php endif; ?>
					<div class="red-botoes">
						<button type="submit" name="acao" value="draft" class="red-bt sec">Salvar rascunho</button>
						<?php if ( $pode_publicar ) : ?>
							<button type="submit" name="acao" value="publish" class="red-bt"><?php echo $status === 'publish' ? 'Atualizar publicação' : 'Publicar'; ?></button>
						<?php else : ?>
							<button type="submit" name="acao" value="pending" class="red-bt">Enviar para revisão</button>
						<?php endif; ?>
					</div>
					<?php if ( $p ) : ?>
						<p class="red-links"><a href="<?php echo esc_url( $status === 'publish' ? get_permalink( $p ) : get_preview_post_link( $p ) ); ?>" target="_blank" rel="noopener"><?php echo $status === 'publish' ? 'Ver no portal' : 'Pré-visualizar'; ?></a>
						<?php if ( current_user_can( 'delete_post', $id ) ) : ?> · <button type="submit" name="acao" value="lixeira" class="red-link-perigo" formnovalidate onclick="return confirm('Mover esta matéria para a lixeira? Dá para recuperar depois pelo painel do WordPress.');">Mover para a lixeira</button><?php endif; ?></p>
					<?php endif; ?>
				</section>
				<section class="red-caixa">
					<h2>Formato</h2>
					<label class="red-campo"><span>Modelo da página</span>
						<select name="modelo" id="red-modelo"><?php foreach ( $modelos as $k => $rot ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $modelo, $k ); ?>><?php echo esc_html( $rot ); ?></option><?php endforeach; ?></select></label>
					<label class="red-campo cond" data-modelo="materia_video"><span>Link do vídeo no YouTube</span>
						<input type="url" name="video" value="<?php echo esc_attr( $m( 'dp_video' ) ); ?>" placeholder="https://www.youtube.com/watch?v=…"></label>
					<label class="red-campo cond" data-modelo="parceiro"><span>Nome do parceiro</span>
						<input type="text" name="patrocinador" value="<?php echo esc_attr( $m( 'dp_patrocinador' ) ); ?>"></label>
					<label class="red-campo cond" data-modelo="parceiro"><span>Site do parceiro</span>
						<input type="url" name="patrocinador_link" value="<?php echo esc_attr( $m( 'dp_patrocinador_link' ) ); ?>"></label>
				</section>
				<section class="red-caixa">
					<h2>Editoria e temas</h2>
					<?php $principal = $p && function_exists( 'dp_editoria_principal' ) ? dp_editoria_principal( $p ) : null; $principal = $principal ? (int) $principal->term_id : ( $cats[0] ?? 0 ); ?>
					<label class="red-campo"><span>Editoria principal <small>(define o endereço, o selo e a cor)</small></span>
						<select name="editoria_principal" required><option value="">Escolha</option><?php foreach ( $editorias as $c ) : ?><option value="<?php echo (int) $c->term_id; ?>" <?php selected( $principal, (int) $c->term_id ); ?>><?php echo esc_html( $c->name ); ?></option><?php endforeach; ?></select></label>
					<fieldset class="red-campo"><legend>Também aparece em <small>(opcional)</small></legend>
						<div class="red-checks"><?php foreach ( $editorias as $c ) : ?><label><input type="checkbox" name="editorias[]" value="<?php echo (int) $c->term_id; ?>" <?php checked( in_array( $c->term_id, $cats, true ) && (int) $c->term_id !== $principal ); ?>> <?php echo esc_html( $c->name ); ?></label><?php endforeach; ?></div></fieldset>
					<label class="red-campo"><span>Temas <small>(separe por vírgula)</small></span>
						<input type="text" name="temas" value="<?php echo esc_attr( $tags ); ?>" placeholder="Reforma tributária, Concessões"></label>
				</section>
				<section class="red-caixa">
					<h2>Autores</h2>
					<?php for ( $n = 0; $n < DP_MAX_AUTORES; $n++ ) :
						if ( $n === 0 && ! $pode_autor ) : ?>
					<p class="red-campo"><span>Autor principal</span><?php echo esc_html( get_the_author_meta( 'display_name', $autor ) ); ?><input type="hidden" name="autores[]" value="<?php echo (int) $autor; ?>"></p>
						<?php continue; endif; ?>
					<label class="red-campo"><span><?php echo $n === 0 ? 'Autor principal' : 'Autor ' . ( $n + 1 ) . ' <small>(opcional)</small>'; // phpcs:ignore ?></span>
						<select name="autores[]">
							<?php if ( $n > 0 ) : ?><option value="0">Ninguém</option><?php endif; ?>
							<?php foreach ( $autores as $a ) : ?><option value="<?php echo (int) $a->ID; ?>" <?php selected( (int) ( $escolhidos[ $n ] ?? 0 ), (int) $a->ID ); ?>><?php echo esc_html( $a->display_name ); ?></option><?php endforeach; ?>
						</select></label>
					<?php endfor; ?>
					<p class="red-dica">Até três pessoas. As fotos e os mini currículos ficam em <?php echo $pode_autor ? '<a href="' . esc_url( dp_red_url( 'autores' ) ) . '">Autores</a>' : 'Autores'; // phpcs:ignore ?>. Quem não está na lista precisa ser cadastrado lá primeiro.</p>
				</section>
				<section class="red-caixa">
					<h2>Foto de capa</h2>
					<div class="red-foto" id="red-foto"><?php echo $thumb ? wp_get_attachment_image( $thumb, 'medium' ) : '<span>Nenhuma foto escolhida</span>'; ?></div>
					<input type="hidden" name="foto" id="red-foto-id" value="<?php echo (int) $thumb; ?>">
					<p><button type="button" class="red-bt sec" id="red-foto-bt">Escolher foto</button> <button type="button" class="red-link-perigo" id="red-foto-tirar" <?php echo $thumb ? '' : 'hidden'; ?>>Tirar foto</button></p>
					<label class="red-campo"><span>Legenda e crédito</span>
						<input type="text" name="legenda" value="<?php echo esc_attr( $m( 'dp_legenda' ) ); ?>" placeholder="Descrição. Foto: Nome/Agência"></label>
					<label class="red-campo"><span>Descrição da foto <small>(texto alternativo, para quem usa leitor de tela)</small></span>
						<input type="text" name="foto_alt" maxlength="200" value="<?php echo esc_attr( $thumb ? (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) : '' ); ?>" placeholder="O que aparece na foto"></label>
				</section>
				<section class="red-caixa" id="red-caixa-galeria">
					<h2>Galeria de fotos <small>(até <?php echo (int) DP_GALERIA_MAX; ?> fotos)</small></h2>
					<p class="red-dica">Para eventos e coberturas. A galeria aparece no fim do texto. Para colocá-la em outro ponto, escreva <b>[galeria]</b> numa linha sozinha dentro do texto.</p>
					<ul class="red-galeria" id="red-galeria"><?php foreach ( $galeria as $gid ) : $mini = wp_get_attachment_image_url( $gid, 'thumbnail' ); if ( ! $mini ) continue; ?>
						<li draggable="true" data-id="<?php echo (int) $gid; ?>"><img src="<?php echo esc_url( $mini ); ?>" alt=""><button type="button" class="red-gal-tirar" aria-label="Tirar esta foto da galeria">×</button></li>
					<?php endforeach; ?></ul>
					<input type="hidden" name="galeria" id="red-galeria-ids" value="<?php echo esc_attr( implode( ',', $galeria ) ); ?>">
					<p class="red-gal-acoes"><button type="button" class="red-bt sec" id="red-galeria-bt">Adicionar fotos</button>
						<span class="red-gal-conta" id="red-galeria-conta"></span>
						<button type="button" class="red-link-perigo" id="red-galeria-limpar">Tirar todas</button></p>
					<label class="red-campo"><span>Crédito das fotos <small>(aparece abaixo da galeria)</small></span>
						<input type="text" name="galeria_credito" maxlength="160" value="<?php echo esc_attr( $m( 'dp_galeria_credito' ) ); ?>" placeholder="Fotos: Nome/Agência"></label>
					<p class="red-dica">Dá para escolher várias fotos de uma vez (segure Ctrl ou Shift, ou arraste os arquivos para a janela). Arraste as miniaturas para mudar a ordem. A legenda de cada foto é o campo <b>Legenda</b> que aparece à direita quando você clica na foto, na janela de envio.</p>
				</section>
			</aside>
		</div>
	</form>
	<script>
	(function(){
		var mudou=false;
		var sel=document.getElementById('red-modelo');
		function mostrar(){document.querySelectorAll('.cond').forEach(function(el){el.hidden=el.getAttribute('data-modelo')!==sel.value;});}
		sel.addEventListener('change',mostrar);mostrar();
		var frame, bt=document.getElementById('red-foto-bt'), tirar=document.getElementById('red-foto-tirar'), campo=document.getElementById('red-foto-id'), area=document.getElementById('red-foto');
		bt.addEventListener('click',function(){
			if(!window.wp||!wp.media){alert('O envio de fotos ainda está carregando. Tente de novo em alguns segundos.');return;}
			if(!frame){frame=wp.media({title:'Foto de capa',button:{text:'Usar esta foto'},library:{type:'image'},multiple:false});
				frame.on('select',function(){var a=frame.state().get('selection').first().toJSON();campo.value=a.id;var u=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);area.innerHTML='';var i=document.createElement('img');i.src=u;i.alt='';area.appendChild(i);tirar.hidden=false;});}
			frame.open();
		});
		tirar.addEventListener('click',function(){campo.value='0';area.innerHTML='<span>Nenhuma foto escolhida</span>';tirar.hidden=true;});
		// Galeria de fotos
		var MAX=<?php echo (int) DP_GALERIA_MAX; ?>, lista=document.getElementById('red-galeria'), gIds=document.getElementById('red-galeria-ids'), gConta=document.getElementById('red-galeria-conta'), gBt=document.getElementById('red-galeria-bt'), gLimpar=document.getElementById('red-galeria-limpar'), gFrame, arrastando=null;
		function gAtualizar(){var ids=[].map.call(lista.children,function(li){return li.getAttribute('data-id');});gIds.value=ids.join(',');gConta.textContent=ids.length?ids.length+' de '+MAX+' fotos':'Nenhuma foto na galeria';gLimpar.hidden=!ids.length;gBt.disabled=ids.length>=MAX;gBt.textContent=ids.length>=MAX?'Limite de '+MAX+' fotos':'Adicionar fotos';mudou=true;}
		function gItem(id,url){var li=document.createElement('li');li.draggable=true;li.setAttribute('data-id',id);var i=document.createElement('img');i.src=url;i.alt='';li.appendChild(i);var b=document.createElement('button');b.type='button';b.className='red-gal-tirar';b.setAttribute('aria-label','Tirar esta foto da galeria');b.textContent='×';li.appendChild(b);return li;}
		gBt.addEventListener('click',function(){
			if(!window.wp||!wp.media){alert('O envio de fotos ainda está carregando. Tente de novo em alguns segundos.');return;}
			if(!gFrame){gFrame=wp.media({title:'Fotos da galeria (até '+MAX+')',button:{text:'Adicionar à galeria'},library:{type:'image'},multiple:'add'});
				gFrame.on('open',function(){gFrame.state().get('selection').reset();});
				gFrame.on('select',function(){
					var ja={};[].forEach.call(lista.children,function(li){ja[li.getAttribute('data-id')]=1;});
					var sobra=MAX-lista.children.length, fora=0;
					gFrame.state().get('selection').each(function(m){var a=m.toJSON();if(ja[a.id])return;if(sobra<=0){fora++;return;}var u=(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);lista.appendChild(gItem(a.id,u));ja[a.id]=1;sobra--;});
					gAtualizar();
					if(fora)alert('A galeria aceita até '+MAX+' fotos. '+fora+(fora>1?' fotos ficaram':' foto ficou')+' de fora.');
				});}
			gFrame.open();
		});
		lista.addEventListener('click',function(e){var b=e.target.closest('.red-gal-tirar');if(b){b.parentNode.remove();gAtualizar();}});
		gLimpar.addEventListener('click',function(){if(confirm('Tirar todas as fotos da galeria? As fotos continuam guardadas na biblioteca.')){lista.innerHTML='';gAtualizar();}});
		lista.addEventListener('dragstart',function(e){arrastando=e.target.closest('li');if(arrastando){arrastando.classList.add('arrastando');e.dataTransfer.effectAllowed='move';try{e.dataTransfer.setData('text/plain','');}catch(x){}}});
		lista.addEventListener('dragend',function(){if(arrastando)arrastando.classList.remove('arrastando');arrastando=null;gAtualizar();});
		lista.addEventListener('dragover',function(e){if(!arrastando)return;e.preventDefault();var alvo=e.target.closest('li');if(!alvo||alvo===arrastando)return;var r=alvo.getBoundingClientRect();var depois=(e.clientX-r.left)>r.width/2;lista.insertBefore(arrastando,depois?alvo.nextSibling:alvo);});
		gAtualizar();mudou=false;
		var f=document.getElementById('red-form');
		f.addEventListener('input',function(){mudou=true;});
		f.addEventListener('submit',function(){mudou=false;});
		window.addEventListener('beforeunload',function(e){if(mudou||(window.tinymce&&tinymce.get('red_texto')&&tinymce.get('red_texto').isDirty())){e.preventDefault();e.returnValue='';}});
	})();
	</script>
	<?php
}

/* ---------- Salvar ---------- */
function dp_red_salvar() {
	$id   = absint( $_POST['id'] ?? 0 );
	$volta = function ( $erro ) use ( $id ) {
		wp_safe_redirect( add_query_arg( 'erro', rawurlencode( $erro ), $id ? dp_red_url( 'editar', $id ) : dp_red_url( 'nova' ) ) );
		exit;
	};
	if ( ! isset( $_POST['dp_red_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_red_nonce'] ) ), 'dp_red_salvar_' . $id ) ) {
		$volta( 'A sessão expirou. Copie seu texto, recarregue a página e salve de novo.' );
	}
	if ( $id && ( get_post_type( $id ) !== 'post' || ! current_user_can( 'edit_post', $id ) ) ) {
		$volta( 'Você não pode editar esta matéria.' );
	}
	$acao = sanitize_key( $_POST['acao'] ?? 'draft' );

	if ( $acao === 'lixeira' ) {
		if ( ! $id || ! current_user_can( 'delete_post', $id ) ) {
			$volta( 'Você não pode apagar esta matéria.' );
		}
		wp_trash_post( $id );
		wp_safe_redirect( add_query_arg( 'salvo', 'lixeira', dp_red_url() ) );
		exit;
	}

	$titulo = sanitize_text_field( wp_unslash( $_POST['titulo'] ?? '' ) );
	if ( $titulo === '' ) {
		$volta( 'A matéria precisa de um título.' );
	}
	$status = 'draft';
	if ( $acao === 'publish' && current_user_can( 'publish_posts' ) ) {
		$status = 'publish';
	} elseif ( $acao === 'pending' || $acao === 'publish' ) {
		$status = 'pending';
	}

	$dados = array(
		'post_type'    => 'post',
		'post_title'   => $titulo,
		'post_content' => wp_kses_post( wp_unslash( $_POST['texto'] ?? '' ) ),
		'post_excerpt' => sanitize_textarea_field( wp_unslash( $_POST['linha_fina'] ?? '' ) ),
		'post_status'  => $status,
	);
	if ( $id ) {
		$dados['ID'] = $id;
	}
	// Autores: só quem pode editar matérias de outros escolhe o autor principal; o 2º e o 3º qualquer um escolhe.
	$lista_autores = array_map( 'absint', (array) ( $_POST['autores'] ?? array() ) );
	$autor = $lista_autores[0] ?? 0;
	if ( $autor && current_user_can( 'edit_others_posts' ) && user_can( $autor, 'edit_posts' ) ) {
		$dados['post_author'] = $autor;
	} elseif ( ! $id ) {
		$dados['post_author'] = get_current_user_id();
	}
	// Data: agendar ou corrigir a data de publicação.
	$data = sanitize_text_field( wp_unslash( $_POST['data'] ?? '' ) );
	if ( $status === 'publish' && $data && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $data ) ) {
		$local = str_replace( 'T', ' ', $data ) . ':00';
		$dados['post_date']     = $local;
		$dados['post_date_gmt'] = get_gmt_from_date( $local );
		$dados['edit_date']     = true;
	}

	$novo = $id ? wp_update_post( wp_slash( $dados ), true ) : wp_insert_post( wp_slash( $dados ), true );
	if ( is_wp_error( $novo ) ) {
		$volta( 'Não consegui salvar: ' . $novo->get_error_message() );
	}
	$id = (int) $novo;

	// Manchete da capa (post fixo do WordPress). A anterior fica como reserva enquanto a nova não está publicada.
	if ( current_user_can( 'edit_others_posts' ) ) {
		$fixos = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
		if ( ! empty( $_POST['manchete'] ) ) {
			$reserva = array_values( array_filter( $fixos, fn( $f ) => $f !== $id && get_post_status( $f ) === 'publish' ) );
			// Publicada agora: só ela. Agendada: a manchete atual fica de reserva até a hora marcada.
			update_option( 'sticky_posts', get_post_status( $id ) === 'publish' ? array( $id ) : array_merge( array( $id ), array_slice( $reserva, 0, 1 ) ) );
		} elseif ( in_array( $id, $fixos, true ) ) {
			unstick_post( $id );
		}
	}

	$coautores = array_filter( array_slice( $lista_autores, 1 ), fn( $u ) => $u && user_can( $u, 'edit_posts' ) );
	dp_salvar_coautores( $id, $coautores );

	$principal = absint( $_POST['editoria_principal'] ?? 0 );
	$cats = array_values( array_filter( array_map( 'absint', (array) ( $_POST['editorias'] ?? array() ) ) ) );
	if ( $principal ) {
		$cats = array_values( array_unique( array_merge( array( $principal ), $cats ) ) );
	}
	if ( $cats ) {
		wp_set_post_categories( $id, $cats );
	}
	if ( $principal ) {
		update_post_meta( $id, 'dp_editoria', $principal );
	}
	$temas = array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['temas'] ?? '' ) ) ) ) );
	wp_set_post_tags( $id, $temas );

	$foto = absint( $_POST['foto'] ?? 0 );
	if ( $foto && wp_attachment_is_image( $foto ) ) {
		set_post_thumbnail( $id, $foto );
		if ( isset( $_POST['foto_alt'] ) ) {
			update_post_meta( $foto, '_wp_attachment_image_alt', sanitize_text_field( wp_unslash( $_POST['foto_alt'] ) ) );
		}
	} else {
		delete_post_thumbnail( $id );
	}

	if ( isset( $_POST['galeria'] ) ) {
		$galeria = array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) wp_unslash( $_POST['galeria'] ) ) ), 'wp_attachment_is_image' ) ) ), 0, DP_GALERIA_MAX );
		update_post_meta( $id, 'dp_galeria', implode( ',', $galeria ) );
		update_post_meta( $id, 'dp_galeria_credito', sanitize_text_field( wp_unslash( $_POST['galeria_credito'] ?? '' ) ) );
	}

	$modelos = array( 'materia', 'materia_video', 'explicador', 'opiniao', 'parceiro' );
	$modelo  = in_array( $_POST['modelo'] ?? '', $modelos, true ) ? sanitize_key( $_POST['modelo'] ) : 'materia';
	$meta = array(
		'dp_modelo'            => $modelo,
		'dp_chapeu'            => sanitize_text_field( wp_unslash( $_POST['chapeu'] ?? '' ) ),
		'dp_linha_fina'        => sanitize_textarea_field( wp_unslash( $_POST['linha_fina'] ?? '' ) ),
		'dp_legenda'           => sanitize_text_field( wp_unslash( $_POST['legenda'] ?? '' ) ),
		'dp_video'             => esc_url_raw( wp_unslash( $_POST['video'] ?? '' ) ),
		'dp_em_resumo'         => sanitize_textarea_field( wp_unslash( $_POST['em_resumo'] ?? '' ) ),
		'dp_patrocinador'      => sanitize_text_field( wp_unslash( $_POST['patrocinador'] ?? '' ) ),
		'dp_patrocinador_link' => esc_url_raw( wp_unslash( $_POST['patrocinador_link'] ?? '' ) ),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
		update_post_meta( $id, '_' . $k, 'field_' . $k ); // referência do ACF, para o painel do WordPress mostrar os mesmos campos
	}

	$final = get_post_status( $id );
	wp_safe_redirect( add_query_arg( 'salvo', $final, dp_red_url( 'editar', $id ) ) );
	exit;
}

/* ---------- Visual ---------- */
function dp_red_css() {
	return '
:root{--marinho:#00054c;--laranja:#d95924;--tinta:#1d2033;--suave:#5b6072;--linha:#dfe2ea;--fundo:#f2f3f7}
*{box-sizing:border-box}
body.red{margin:0;background:var(--fundo);color:var(--tinta);font:15px/1.5 "Public Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.red-wrap{max-width:1240px;margin:0 auto;padding:0 16px}
.red-topo{background:var(--marinho);color:#fff}
.red-topo .red-wrap{display:flex;flex-wrap:wrap;align-items:center;gap:10px 24px;padding-top:12px;padding-bottom:12px}
.red-marca{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none}
.red-marca img{height:auto;display:block}
.red-marca span{font-weight:700;letter-spacing:.5px;border-left:1px solid rgba(255,255,255,.35);padding-left:12px}
.red-nav{display:flex;flex-wrap:wrap;align-items:center;gap:6px 18px;flex:1}
.red-nav a{color:#fff;text-decoration:none;font-weight:600}
.red-nav a:hover{text-decoration:underline}
.red-nav .red-bt-novo{background:var(--laranja);padding:7px 14px;border-radius:3px}
.red-quem{margin-left:auto;color:#c9cbe0;font-size:14px}
.red-quem a{color:#fff;font-weight:500}
.red-main{padding-top:24px;padding-bottom:60px}
.red-cab{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px}
.red-cab h1{font:700 28px/1.2 Georgia,serif;color:var(--marinho);margin:0}
.red-bt{display:inline-block;background:var(--laranja);color:#fff;border:0;border-radius:3px;padding:10px 16px;font:700 15px/1 inherit;font-family:inherit;text-decoration:none;cursor:pointer}
.red-bt:hover{background:#b9481a}
.red-bt.sec{background:#fff;color:var(--marinho);border:1px solid var(--marinho)}
.red-bt.sec:hover{background:var(--fundo)}
.red-cab .red-bt{margin-left:auto}
.red-aviso{padding:12px 16px;margin:0 0 18px;border-left:4px solid;background:#fff}
.red-aviso.ok{border-color:#209961}
.red-aviso.erro{border-color:#b3261e;color:#b3261e}
.red-filtros{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:12px}
.red-abas{display:flex;flex-wrap:wrap;gap:4px}
.red-abas a{padding:7px 12px;border-radius:3px;color:var(--marinho);text-decoration:none;font-weight:600}
.red-abas a.ativo{background:var(--marinho);color:#fff}
.red-busca input{padding:8px 10px;border:1px solid var(--linha);border-radius:3px;min-width:240px;font:inherit}
.red-tabela{width:100%;border-collapse:collapse;background:#fff}
.red-tabela th,.red-tabela td{text-align:left;padding:11px 12px;border-bottom:1px solid var(--linha);vertical-align:top}
.red-tabela th{font-size:13px;color:var(--suave);font-weight:600;background:#fafbfc}
.red-tabela td.t a{font-weight:700;color:var(--marinho);text-decoration:none}
.red-tabela td.t a:hover{text-decoration:underline}
.red-tabela td.acoes{white-space:nowrap}
.red-tabela td.acoes a{color:#1b5ec2;margin-right:10px}
.red-sit{display:inline-block;font-size:12px;font-weight:700;padding:3px 8px;border-radius:20px;background:var(--fundo);color:var(--suave)}
.red-sit.s-publish{background:#e5f4e4;color:#1e6b3a}
.red-sit.s-pending{background:#f9eeda;color:#8a5300}
.red-sit.s-future{background:#e7f1fb;color:#1b5ec2}
.red-vazio{background:#fff;padding:30px;text-align:center}
.red-pag{display:flex;gap:6px;margin-top:14px}
.red-pag a{padding:6px 10px;background:#fff;color:var(--marinho);text-decoration:none}
.red-pag a.ativo{background:var(--marinho);color:#fff}
.red-grade{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:22px;align-items:start}
.red-col-texto{background:#fff;padding:22px;border-top:4px solid var(--marinho)}
.red-campo{display:block;margin:0 0 16px;border:0;padding:0}
.red-campo>span,.red-campo legend{display:block;font-weight:700;color:var(--marinho);margin-bottom:6px}
.red-campo small{font-weight:400;color:var(--suave)}
.red-campo input[type=text],.red-campo input[type=url],.red-campo input[type=datetime-local],.red-campo input[type=date],.red-campo input[type=search],.red-campo select,.red-campo textarea{width:100%;padding:9px 10px;border:1px solid #c4c8d4;border-radius:3px;font:inherit;background:#fff}
.red-campo input:focus,.red-campo select:focus,.red-campo textarea:focus{outline:2px solid var(--marinho);outline-offset:0;border-color:var(--marinho)}
.red-titulo input{font:700 26px/1.25 Georgia,serif;color:var(--marinho);padding:10px 12px}
.red-dica{margin:0 0 8px;color:var(--suave);font-size:14px}
.red-col-lado{display:flex;flex-direction:column;gap:14px;position:sticky;top:14px}
.red-caixa{background:#fff;padding:16px}
.red-caixa h2{font:700 16px/1.2 inherit;font-family:inherit;color:var(--marinho);margin:0 0 12px;padding-bottom:8px;border-bottom:1px solid var(--linha)}
.red-botoes{display:flex;flex-wrap:wrap;gap:8px}
.red-links{margin:12px 0 0;font-size:14px}
.red-links a{color:#1b5ec2}
.red-link-perigo{background:none;border:0;padding:0;color:#b3261e;text-decoration:underline;cursor:pointer;font:inherit;font-size:14px}
.red-checks{display:grid;grid-template-columns:1fr 1fr;gap:4px 10px}
.red-checks label{font-weight:400;color:var(--tinta)}
.red-foto{background:var(--fundo);min-height:120px;display:flex;align-items:center;justify-content:center;margin-bottom:8px;color:var(--suave);font-size:14px}
.red-foto img{width:100%;height:auto;display:block}
.red-galeria{list-style:none;margin:0 0 8px;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
.red-galeria li{position:relative;aspect-ratio:1;background:var(--fundo);cursor:grab;border-radius:3px;overflow:hidden}
.red-galeria li.arrastando{opacity:.35}
.red-galeria img{width:100%;height:100%;object-fit:cover;display:block;pointer-events:none}
.red-gal-tirar{position:absolute;top:3px;right:3px;width:22px;height:22px;border:0;border-radius:50%;background:rgba(0,5,76,.85);color:#fff;font-size:15px;line-height:22px;padding:0;cursor:pointer}
.red-gal-tirar:hover,.red-gal-tirar:focus-visible{background:var(--laranja)}
.red-gal-acoes{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px}
.red-gal-conta{font-size:13px;color:var(--suave)}
.red-link{color:#1b5ec2;margin-left:auto}
.red-check-manchete{display:flex;gap:10px;align-items:flex-start;background:#fff6f1;border:1px solid #f1cdb9;padding:10px 12px;margin:0 0 14px;cursor:pointer}
.red-check-manchete input{margin-top:3px;width:18px;height:18px;accent-color:#d95924}
.red-check-manchete small{display:block;color:var(--suave);font-size:12.5px;line-height:1.4;margin-top:2px}
.red-mini img{width:48px;height:64px;object-fit:cover;display:block}
.red-sem-foto{display:grid;place-items:center;width:48px;height:64px;background:var(--fundo);color:var(--suave);font-weight:700}
.red-foto-retrato{aspect-ratio:3/4;min-height:0}
.red-foto-retrato img{height:100%;object-fit:cover}
.red-autores td{vertical-align:middle}
.red-num{display:inline-grid;place-items:center;min-width:34px;height:34px;border-radius:50%;background:var(--marinho);color:#fff;font-weight:800}
.red-pos td{vertical-align:middle}
.red-pos .vazio{color:var(--suave)}
.red-pos img{max-height:46px;max-width:160px;display:block}
.red-tipo{display:inline-block;font-size:12px;font-weight:700;padding:3px 8px;border-radius:20px}
.red-tipo.t-interno{background:#e5f4e4;color:#1e6b3a}
.red-tipo.t-gam{background:#e7f1fb;color:#1b5ec2}
.red-tipo.t-codigo{background:#f9eeda;color:#8a5300}
.red-tipo.t-vazio{background:var(--fundo);color:var(--suave)}
.red-tipo.t-rodizio{background:#efedff;color:#4b3aa8}
.red-campanhas{margin:0 0 24px}
.red-cab-sec{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.red-cab-sec h2{margin:0}
.red-mini-camp img{width:72px;height:auto;display:block}
.red-estado{display:inline-block;font-size:12px;font-weight:700;padding:3px 8px;border-radius:20px;background:var(--fundo);color:var(--suave)}
.red-estado.e-no-ar{background:#e5f4e4;color:#1e6b3a}
.red-estado.e-agendada{background:#e7f1fb;color:#1b5ec2}
.red-estado.e-pausada{background:#f9eeda;color:#8a5300}
.red-falta{color:#b3261e;font-weight:700}
.red-sub{font-size:18px;margin:28px 0 6px}
.red-pecas{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}
.red-peca .red-foto{min-height:70px}
.red-peca .red-foto img{max-width:100%;height:auto}
.red-sem-foto.pequena,.red-foto-pequena{display:inline-block;font-size:11px;font-weight:700;color:#8a5300;background:#f9eeda;padding:2px 6px;border-radius:12px;margin-top:4px}
.red-tipos{display:grid;gap:8px;margin:0 0 16px}
.red-tipos label{display:flex;gap:10px;align-items:flex-start;padding:12px;border:1px solid var(--linha);border-radius:3px;cursor:pointer;font-weight:400}
.red-tipos label:has(input:checked){border-color:var(--marinho);background:#f6f7fb}
.red-tipos b{display:block;color:var(--marinho)}
.red-situacao{background:#fff;padding:16px 18px;margin:0 0 18px;border-left:4px solid var(--laranja)}
.red-situacao.desligado{border-left-color:#b3261e}
.red-situacao.ativo{border-left-color:#209961}
.red-situacao h2{margin:0 0 6px;font-size:18px;color:var(--marinho)}
.red-situacao p{margin:0 0 10px}
.red-inline{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:end}
.red-inline .red-campo{margin:0;min-width:200px}
.red-atalhos{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px}
.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}
[hidden]{display:none!important}
.wp-editor-wrap{border:1px solid #c4c8d4}
:focus-visible{outline:3px solid var(--laranja);outline-offset:2px}
@media (max-width:900px){.red-grade{grid-template-columns:1fr}.red-col-lado{position:static}.red-quem{margin-left:0;width:100%}.red-tabela th:nth-child(3),.red-tabela td:nth-child(3),.red-tabela th:nth-child(5),.red-tabela td:nth-child(5){display:none}}
';
}
