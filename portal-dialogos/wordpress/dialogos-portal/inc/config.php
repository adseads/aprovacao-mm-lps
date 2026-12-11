<?php
/**
 * Configurações do portal: Configurações › Portal.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dp_config_padrao() {
	return array(
		'versao_home'      => 'v2',
		'anuncios_modo'    => 'previa',
		'nivel_padrao'     => 'equilibrada',
		'nivel_home'       => 'equilibrada',
		'trava_densidade'  => '1',
		'gtm_id'           => '',
		'gam_rede'         => '',
		'avisar_emails'    => '',
		'rede_instagram'   => 'https://www.instagram.com/dialogos.estruturantes/',
		'rede_linkedin'    => '',
		'rede_youtube'     => 'https://www.youtube.com/@DialogosEstruturantes',
		'rede_spotify'     => '',
		'nome_newsletter'  => 'Radar Diálogos Estruturantes',
		'disparo_newsletter' => 'rd',
		'rd_api_key'       => '',
		'rd_identificador' => 'newsletter-portal',
		'brevo_api_key'    => '',
		'brevo_lista_id'   => '',
		'brevo_template_id'=> '',
	);
}

function dp_config( $chave = null ) {
	$c = wp_parse_args( (array) get_option( 'dialogos_portal', array() ), dp_config_padrao() );
	return $chave ? ( $c[ $chave ] ?? null ) : $c;
}

add_action( 'admin_menu', function () {
	add_options_page( 'Portal Diálogos', 'Portal', 'manage_options', 'dialogos-portal', 'dp_tela_config' );
} );

add_action( 'admin_init', function () {
	register_setting( 'dialogos_portal', 'dialogos_portal', array(
		'sanitize_callback' => function ( $v ) {
			$p = dp_config_padrao();
			$out = array();
			foreach ( $p as $k => $padrao ) {
				$out[ $k ] = isset( $v[ $k ] ) ? sanitize_text_field( wp_unslash( $v[ $k ] ) ) : ( $k === 'trava_densidade' ? '0' : $padrao );
			}
			foreach ( array( 'rede_instagram', 'rede_linkedin', 'rede_youtube', 'rede_spotify' ) as $r ) {
				$out[ $r ] = esc_url_raw( trim( (string) wp_unslash( $v[ $r ] ?? '' ) ) );
			}
			$out['gam_rede'] = preg_replace( '/[^0-9,]/', '', $out['gam_rede'] );
			$out['avisar_emails'] = implode( ', ', array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', (string) ( $v['avisar_emails'] ?? '' ) ) ), 'is_email' ) );
			if ( ! in_array( $out['anuncios_modo'], array( 'desligado', 'previa', 'ativo' ), true ) ) {
				$out['anuncios_modo'] = 'previa';
			}
			if ( $out['gtm_id'] && ! preg_match( '/^GTM-[A-Z0-9]+$/', $out['gtm_id'] ) ) {
				add_settings_error( 'dialogos_portal', 'gtm', 'O ID do GTM deve ter o formato GTM-XXXXXXX.' );
				$out['gtm_id'] = '';
			}
			return $out;
		},
	) );
} );

function dp_tela_config() {
	$c = dp_config();
	$sel = function ( $nome, $opcoes ) use ( $c ) {
		echo '<select name="dialogos_portal[' . esc_attr( $nome ) . ']">';
		foreach ( $opcoes as $k => $rotulo ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $c[ $nome ], $k, false ), esc_html( $rotulo ) );
		}
		echo '</select>';
	};
	$niveis = array( 'nenhum' => 'Sem anúncios', 'leve' => 'Leve', 'equilibrada' => 'Equilibrada', 'intensiva' => 'Intensiva', 'hard' => 'Hard' );
	?>
	<div class="wrap">
		<h1>Portal Diálogos Estruturantes</h1>
		<?php settings_errors( 'dialogos_portal' ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'dialogos_portal' ); ?>
			<h2>Página inicial</h2>
			<table class="form-table">
				<tr><th>Versão da home</th><td><?php $sel( 'versao_home', array( 'v1' => 'V1: setores em faixas', 'v2' => 'V2: setores agrupados no topo' ) ); ?></td></tr>
				<tr><th>Nível de anúncios da home</th><td><?php $sel( 'nivel_home', $niveis ); ?></td></tr>
			</table>
			<h2>Anúncios</h2>
			<table class="form-table">
				<tr><th>Situação</th><td><?php $sel( 'anuncios_modo', array( 'desligado' => 'Desligados (portal sem nenhum anúncio)', 'previa' => 'Prévia (espaços numerados para todos)', 'ativo' => 'No ar (só os anúncios cadastrados)' ) ); ?>
					<p class="description">As peças de cada posição são cadastradas na Redação, em <a href="<?php echo esc_url( home_url( '/redacao/anuncios/' ) ); ?>">Anúncios</a>.</p></td></tr>
				<tr><th>Código da rede no Google Ad Manager</th><td><input type="text" class="regular-text" name="dialogos_portal[gam_rede]" value="<?php echo esc_attr( $c['gam_rede'] ); ?>" placeholder="21234567890">
					<p class="description">Ad Manager › Administrador › Configurações globais › Código da rede.</p></td></tr>
				<tr><th>Nível padrão das matérias</th><td><?php $sel( 'nivel_padrao', $niveis ); ?><p class="description">Usado quando a matéria não escolhe um nível.</p></td></tr>
				<tr><th>Trava de densidade</th><td><label><input type="checkbox" name="dialogos_portal[trava_densidade]" value="1" <?php checked( $c['trava_densidade'], '1' ); ?>> Retirar anúncios do fim da página quando a densidade passar de 45% no computador ou 28% no celular</label>
					<p class="description">Protege o site do bloqueio de anúncios do Chrome (Better Ads Standards). Recomendado deixar ligada.</p></td></tr>
			</table>
			<h2>Aviso de publicação</h2>
			<table class="form-table">
				<tr><th>Avisar por e-mail quando entrar no ar</th><td><textarea name="dialogos_portal[avisar_emails]" rows="3" class="large-text" placeholder="voce@menndel.com, marcio@…"><?php echo esc_textarea( $c['avisar_emails'] ); ?></textarea>
					<p class="description">Separe os e-mails por vírgula. Cada matéria, episódio ou publicação que entrar no ar (na hora ou agendada) gera um e-mail com o título e o link. Vazio = ninguém recebe.</p></td></tr>
			</table>
			<h2>Redes sociais</h2>
			<p>Os ícones aparecem no rodapé do portal. Deixe em branco a rede que não deve aparecer.</p>
			<table class="form-table">
				<?php foreach ( array( 'rede_instagram' => 'Instagram', 'rede_linkedin' => 'LinkedIn', 'rede_youtube' => 'YouTube', 'rede_spotify' => 'Spotify (página do podcast)' ) as $k => $r ) : ?>
				<tr><th><?php echo esc_html( $r ); ?></th><td><input type="url" class="regular-text" name="dialogos_portal[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( (string) $c[ $k ] ); ?>" placeholder="https://"></td></tr>
				<?php endforeach; ?>
			</table>
			<h2>Rastreamento</h2>
			<table class="form-table">
				<tr><th>ID do Google Tag Manager</th><td><input type="text" class="regular-text" name="dialogos_portal[gtm_id]" value="<?php echo esc_attr( $c['gtm_id'] ); ?>" placeholder="GTM-XXXXXXX"></td></tr>
			</table>
			<h2>Newsletter</h2>
			<table class="form-table">
				<tr><th>Nome da newsletter</th><td><input type="text" class="regular-text" name="dialogos_portal[nome_newsletter]" value="<?php echo esc_attr( $c['nome_newsletter'] ); ?>"></td></tr>
				<tr><th>Ferramenta de disparo</th><td><?php $sel( 'disparo_newsletter', array( 'rd' => 'RD Station (padrão)', 'brevo' => 'Brevo (o RD continua recebendo todas as inscrições)' ) ); ?>
					<p class="description">Toda inscrição vai sempre para o RD Station. Escolher Brevo só acrescenta o envio ao Brevo, com o e-mail de confirmação dele.</p></td></tr>
			</table>
			<h3>RD Station (sempre recebe as inscrições)</h3>
			<table class="form-table">
				<tr><th>Chave de API do RD Station</th><td><input type="password" class="regular-text" name="dialogos_portal[rd_api_key]" value="<?php echo esc_attr( $c['rd_api_key'] ); ?>" autocomplete="off">
					<p class="description">RD Station Marketing › Configurações da conta › Integrações › Chaves de API (chave pública).</p>
					<?php $erro = get_option( 'dp_rd_ultimo_erro' ); if ( $erro ) { printf( '<p style="color:#b32d2e"><strong>Último erro do RD (%s):</strong> %s</p>', esc_html( $erro['data'] ), esc_html( $erro['msg'] ) ); } ?></td></tr>
				<tr><th>Identificador da conversão</th><td><input type="text" class="regular-text" name="dialogos_portal[rd_identificador]" value="<?php echo esc_attr( $c['rd_identificador'] ); ?>">
					<p class="description">Nome da conversão no RD. Use para montar o segmento "inscritos da newsletter".</p></td></tr>
			</table>
			<h3>Brevo (opcional)</h3>
			<table class="form-table">
				<tr><th>Chave de API do Brevo</th><td><input type="password" class="regular-text" name="dialogos_portal[brevo_api_key]" value="<?php echo esc_attr( $c['brevo_api_key'] ); ?>" autocomplete="off">
					<p class="description">Brevo › Configurações › SMTP e API › Chaves de API. Sem a chave, as inscrições ficam guardadas em Ferramentas › Inscritos da newsletter.</p></td></tr>
				<tr><th>ID da lista no Brevo</th><td><input type="number" name="dialogos_portal[brevo_lista_id]" value="<?php echo esc_attr( $c['brevo_lista_id'] ); ?>"></td></tr>
				<tr><th>ID do modelo de confirmação (opt-in duplo)</th><td><input type="number" name="dialogos_portal[brevo_template_id]" value="<?php echo esc_attr( $c['brevo_template_id'] ); ?>"></td></tr>
			</table>
			<?php submit_button( 'Salvar' ); ?>
		</form>
		<hr>
		<h2>Texto legal</h2>
		<p>Substitui o conteúdo da página <strong>Privacidade e termos</strong> pela versão mais recente que vem com este plugin. Use depois de atualizar o plugin. Alterações feitas à mão nessa página serão sobrescritas.</p>
		<?php if ( isset( $_GET['legal'] ) ) { echo '<div class="notice notice-success inline"><p>Página Privacidade e termos atualizada.</p></div>'; } ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'dp_legal' ); ?>
			<input type="hidden" name="action" value="dp_legal">
			<?php submit_button( 'Atualizar texto legal', 'secondary' ); ?>
		</form>
		<hr>
		<h2>Configuração inicial</h2>
		<p>Cria as editorias, as páginas fixas (newsletter, confirmação, quem somos, privacidade e termos) e o menu, e ajusta os links permanentes. Pode ser usado mais de uma vez: o que já existe não é duplicado.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'dp_instalar' ); ?>
			<input type="hidden" name="action" value="dp_instalar">
			<?php submit_button( 'Criar estrutura inicial', 'secondary' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_dp_legal', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'dp_legal' ) ) {
		wp_die( 'Sem permissão.' );
	}
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $id || get_post_status( $id ) === false ) {
		$p  = get_page_by_path( 'privacidade-e-termos' );
		$id = $p ? $p->ID : 0;
	}
	if ( $id ) {
		wp_update_post( array( 'ID' => $id, 'post_content' => file_get_contents( DP_DIR . 'inc/legal.html' ) ) );
		if ( function_exists( 'litespeed_purge_all' ) ) { litespeed_purge_all(); }
		do_action( 'litespeed_purge_all' );
	}
	wp_safe_redirect( admin_url( 'options-general.php?page=dialogos-portal&legal=1' ) );
	exit;
} );
