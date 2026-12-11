<?php
/**
 * Até três autores por matéria e cadastro de autores (foto, cargo e mini currículo) pela Redação.
 * O primeiro autor é o autor do WordPress (post_author); o 2º e o 3º ficam em dp_coautores ("12,15").
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const DP_MAX_AUTORES = 3;

/** IDs dos autores da matéria, na ordem de assinatura. */
function dp_autores_ids( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	$ids = array( (int) $post->post_author );
	foreach ( explode( ',', (string) get_post_meta( $post->ID, 'dp_coautores', true ) ) as $c ) {
		$c = (int) $c;
		if ( $c && ! in_array( $c, $ids, true ) && get_userdata( $c ) ) {
			$ids[] = $c;
		}
	}
	return array_slice( array_values( array_filter( $ids ) ), 0, DP_MAX_AUTORES );
}

function dp_salvar_coautores( $post_id, $ids ) {
	$autor = (int) get_post_field( 'post_author', $post_id );
	$ok    = array();
	foreach ( (array) $ids as $i ) {
		$i = absint( $i );
		if ( $i && $i !== $autor && ! in_array( $i, $ok, true ) && get_userdata( $i ) ) {
			$ok[] = $i;
		}
	}
	$ok = array_slice( $ok, 0, DP_MAX_AUTORES - 1 );
	if ( $ok ) {
		update_post_meta( $post_id, 'dp_coautores', implode( ',', $ok ) );
	} else {
		delete_post_meta( $post_id, 'dp_coautores' );
	}
}

/** "Ana", "Ana e Bia", "Ana, Bia e Caio". */
function dp_juntar_nomes( $nomes ) {
	$nomes = array_values( array_filter( array_map( 'trim', (array) $nomes ) ) );
	if ( count( $nomes ) < 2 ) {
		return (string) ( $nomes[0] ?? '' );
	}
	$ultimo = array_pop( $nomes );
	return implode( ', ', $nomes ) . ' e ' . $ultimo;
}

function dp_autores_nomes( $post = null ) {
	return dp_juntar_nomes( array_map( function ( $id ) {
		return get_the_author_meta( 'display_name', $id );
	}, dp_autores_ids( $post ) ) );
}

/** Matérias em que a pessoa é 2ª ou 3ª autora. */
function dp_coautorias( $user_id ) {
	global $wpdb;
	$linhas = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", 'dp_coautores' ) );
	$ids = array();
	foreach ( (array) $linhas as $l ) {
		if ( in_array( (int) $user_id, array_map( 'intval', explode( ',', (string) $l->meta_value ) ), true ) ) {
			$ids[] = (int) $l->post_id;
		}
	}
	return $ids;
}

/** Página do autor: mostra também as matérias em que a pessoa é coautora. */
add_filter( 'posts_where', function ( $where, $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_author() ) {
		return $where;
	}
	$autor = (int) $q->get( 'author' );
	if ( ! $autor ) {
		$u = get_user_by( 'slug', (string) $q->get( 'author_name' ) );
		$autor = $u ? (int) $u->ID : 0;
	}
	$extra = $autor ? dp_coautorias( $autor ) : array();
	if ( ! $extra ) {
		return $where;
	}
	global $wpdb;
	$in = implode( ',', array_map( 'absint', $extra ) );
	return preg_replace( '~' . preg_quote( $wpdb->posts, '~' ) . '\.post_author IN \(([0-9, ]+)\)~', "({$wpdb->posts}.post_author IN ($1) OR {$wpdb->posts}.ID IN ($in))", $where, 1 );
}, 10, 2 );

/* ---------- Painel do WordPress: caixa "Mais autores" na matéria ---------- */
add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'dp_coautores', 'Mais autores (até 2)', function ( $post ) {
		$atuais = array_slice( dp_autores_ids( $post ), 1 );
		$users  = get_users( array( 'capability' => 'edit_posts', 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) );
		wp_nonce_field( 'dp_coautores', 'dp_coautores_nonce' );
		echo '<p style="margin-top:0">O autor principal é o do campo "Autor". Aqui entram o 2º e o 3º.</p>';
		for ( $n = 0; $n < DP_MAX_AUTORES - 1; $n++ ) {
			echo '<p><select name="dp_coautores[]" style="width:100%"><option value="0">Ninguém</option>';
			foreach ( $users as $u ) {
				printf( '<option value="%d"%s>%s</option>', (int) $u->ID, selected( (int) ( $atuais[ $n ] ?? 0 ), (int) $u->ID, false ), esc_html( $u->display_name ) );
			}
			echo '</select></p>';
		}
	}, 'post', 'side' );
} );
add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['dp_coautores_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_coautores_nonce'] ) ), 'dp_coautores' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	dp_salvar_coautores( $post_id, (array) ( $_POST['dp_coautores'] ?? array() ) );
} );

/* ---------- Cadastro de autores ---------- */

function dp_normalizar_nome( $s ) {
	$s = remove_accents( mb_strtolower( trim( (string) $s ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', $s ) );
}

function dp_achar_autor_por_nome( $nome ) {
	$chave = dp_normalizar_nome( $nome );
	if ( $chave === '' ) {
		return 0;
	}
	foreach ( get_users( array( 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
		if ( dp_normalizar_nome( $u->display_name ) === $chave ) {
			return (int) $u->ID;
		}
	}
	return 0;
}

/** Cria um autor sem acesso: Colaborador, senha aleatória, sem e-mail de aviso. */
function dp_criar_autor( $nome ) {
	$nome  = trim( $nome );
	$base  = sanitize_user( sanitize_title( $nome ), true ) ?: 'autor';
	$login = $base;
	for ( $i = 2; username_exists( $login ); $i++ ) {
		$login = $base . '-' . $i;
	}
	$partes = preg_split( '/\s+/', $nome );
	$id = wp_insert_user( array(
		'user_login'   => $login,
		'user_pass'    => wp_generate_password( 32, true, true ),
		'display_name' => $nome,
		'nickname'     => $nome,
		'first_name'   => array_shift( $partes ),
		'last_name'    => implode( ' ', $partes ),
		'role'         => 'contributor',
	) );
	return is_wp_error( $id ) ? 0 : (int) $id;
}

/**
 * Quem a Redação pode editar: o próprio perfil e articulistas (Colaborador, Autor ou Assinante).
 * Administradores editam qualquer perfil que não seja de outro administrador.
 */
function dp_autor_editavel( $uid ) {
	$u = get_userdata( $uid );
	if ( ! $u ) {
		return false;
	}
	if ( (int) $uid === get_current_user_id() ) {
		return true;
	}
	if ( user_can( $u, 'manage_options' ) ) {
		return false;
	}
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	return ! array_diff( (array) $u->roles, array( 'contributor', 'author', 'subscriber' ) );
}

function dp_foto_autor( $uid ) {
	$f = get_user_meta( $uid, 'dp_foto', true );
	return is_array( $f ) ? (int) ( $f['ID'] ?? 0 ) : (int) $f;
}

function dp_red_tela_autores() {
	$busca = isset( $_GET['busca'] ) ? sanitize_text_field( wp_unslash( $_GET['busca'] ) ) : '';
	$users = get_users( array(
		'capability' => 'edit_posts',
		'orderby'    => 'display_name',
		'search'     => $busca ? '*' . $busca . '*' : '',
		'search_columns' => array( 'display_name', 'user_login' ),
	) );
	?>
	<div class="red-cab"><h1>Autores</h1><a class="red-bt" href="<?php echo esc_url( dp_red_url( 'autor' ) ); ?>">Novo autor</a></div>
	<p class="red-dica">Foto, cargo e mini currículo de quem assina as matérias. A foto aparece no topo dos artigos de opinião. Os autores que vêm do sistema interno são atualizados por ele a cada hora, mas só nos dados que o sistema tem preenchidos.</p>
	<form class="red-filtros" method="get" action="<?php echo esc_url( dp_red_url( 'autores' ) ); ?>">
		<span></span>
		<label class="red-busca"><span class="sr">Buscar autores</span><input type="search" name="busca" value="<?php echo esc_attr( $busca ); ?>" placeholder="Buscar pelo nome"></label>
	</form>
	<table class="red-tabela red-autores">
		<thead><tr><th><span class="sr">Foto</span></th><th>Nome</th><th>Cargo</th><th>Matérias</th><th>Origem</th><th><span class="sr">Ações</span></th></tr></thead>
		<tbody>
		<?php foreach ( $users as $u ) :
			$foto = dp_foto_autor( $u->ID );
			$pode = dp_autor_editavel( $u->ID );
			$qtd  = (int) count_user_posts( $u->ID, 'post', true ) + count( dp_coautorias( $u->ID ) ); ?>
			<tr>
				<td class="red-mini"><?php echo $foto ? wp_get_attachment_image( $foto, array( 48, 64 ), false, array( 'alt' => '' ) ) : '<span class="red-sem-foto" title="Sem foto">?</span>'; // phpcs:ignore ?>
					<?php if ( $foto && dp_foto_pequena( $foto ) ) : ?><br><span class="red-foto-pequena" title="A foto tem menos de 450 px e fica borrada no topo dos artigos. Troque por uma maior.">Foto pequena</span><?php endif; ?></td>
				<td class="t"><?php if ( $pode ) : ?><a href="<?php echo esc_url( dp_red_url( 'autor', $u->ID ) ); ?>"><?php echo esc_html( $u->display_name ); ?></a><?php else : echo esc_html( $u->display_name ); endif; ?></td>
				<td><?php echo esc_html( (string) get_user_meta( $u->ID, 'dp_cargo', true ) ); ?></td>
				<td><?php echo (int) $qtd; ?></td>
				<td><?php echo get_user_meta( $u->ID, 'dp_si_chave', true ) ? 'Sistema interno' : 'Portal'; ?></td>
				<td class="acoes"><?php if ( $pode ) : ?><a href="<?php echo esc_url( dp_red_url( 'autor', $u->ID ) ); ?>">Editar</a><?php endif; ?>
					<a href="<?php echo esc_url( get_author_posts_url( $u->ID ) ); ?>" target="_blank" rel="noopener">Ver página</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function dp_red_tela_autor( $uid ) {
	$u     = $uid ? get_userdata( $uid ) : null;
	$foto  = $uid ? dp_foto_autor( $uid ) : 0;
	$voltar = dp_red_url( 'autores' );
	?>
	<form class="red-form" method="post" action="" id="red-form">
		<?php wp_nonce_field( 'dp_red_autor_' . $uid, 'dp_red_nonce' ); ?>
		<div class="red-cab"><h1><?php echo $u ? esc_html( $u->display_name ) : 'Novo autor'; ?></h1><a class="red-link" href="<?php echo esc_url( $voltar ); ?>">Voltar para Autores</a></div>
		<div class="red-grade">
			<div class="red-col-texto">
				<label class="red-campo"><span>Nome completo <small>(como aparece na assinatura)</small></span>
					<input type="text" name="nome" required maxlength="80" value="<?php echo esc_attr( $u ? $u->display_name : '' ); ?>"></label>
				<label class="red-campo"><span>Cargo ou função <small>(ex.: Advogada tributarista, sócia do escritório X)</small></span>
					<input type="text" name="cargo" maxlength="140" value="<?php echo esc_attr( $u ? (string) get_user_meta( $uid, 'dp_cargo', true ) : '' ); ?>"></label>
				<label class="red-campo"><span>Mini currículo <small>(até 600 caracteres)</small></span>
					<textarea name="bio" rows="6" maxlength="600"><?php echo esc_textarea( $u ? (string) $u->description : '' ); ?></textarea></label>
				<div class="red-botoes"><button type="submit" class="red-bt"><?php echo $u ? 'Salvar' : 'Cadastrar autor'; ?></button></div>
				<?php if ( ! $u ) : ?><p class="red-dica" style="margin-top:12px">O autor é cadastrado sem acesso ao portal: ele só aparece como assinatura. Para dar acesso a alguém da equipe, fale com a administração.</p><?php endif; ?>
			</div>
			<aside class="red-col-lado">
				<section class="red-caixa">
					<h2>Foto</h2>
					<div class="red-foto red-foto-retrato" id="red-foto"><?php echo $foto ? wp_get_attachment_image( $foto, 'medium' ) : '<span>Sem foto</span>'; // phpcs:ignore ?></div>
					<input type="hidden" name="foto" id="red-foto-id" value="<?php echo (int) $foto; ?>">
					<p><button type="button" class="red-bt sec" id="red-foto-bt">Escolher foto</button> <button type="button" class="red-link-perigo" id="red-foto-tirar" <?php echo $foto ? '' : 'hidden'; ?>>Tirar foto</button></p>
					<p class="red-dica">Vertical (3 × 4), de preferência com pelo menos 600 × 800 px, rosto centralizado e fundo neutro.</p>
				</section>
			</aside>
		</div>
	</form>
	<script>
	(function(){
		var frame, bt=document.getElementById('red-foto-bt'), tirar=document.getElementById('red-foto-tirar'), campo=document.getElementById('red-foto-id'), area=document.getElementById('red-foto');
		bt.addEventListener('click',function(){
			if(!window.wp||!wp.media){alert('O envio de fotos ainda está carregando. Tente de novo em alguns segundos.');return;}
			if(!frame){frame=wp.media({title:'Foto do autor',button:{text:'Usar esta foto'},library:{type:'image'},multiple:false});
				frame.on('select',function(){var a=frame.state().get('selection').first().toJSON();campo.value=a.id;var u=(a.sizes&&a.sizes.medium?a.sizes.medium.url:a.url);area.innerHTML='';var i=document.createElement('img');i.src=u;i.alt='';area.appendChild(i);tirar.hidden=false;});}
			frame.open();
		});
		tirar.addEventListener('click',function(){campo.value='0';area.innerHTML='<span>Sem foto</span>';tirar.hidden=true;});
	})();
	</script>
	<?php
}

function dp_red_salvar_autor() {
	$uid   = absint( get_query_var( 'dp_red_id' ) );
	$volta = function ( $erro ) use ( $uid ) {
		wp_safe_redirect( add_query_arg( 'erro', rawurlencode( $erro ), dp_red_url( 'autor', $uid ) ) );
		exit;
	};
	if ( ! isset( $_POST['dp_red_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dp_red_nonce'] ) ), 'dp_red_autor_' . $uid ) ) {
		$volta( 'A sessão expirou. Recarregue a página e salve de novo.' );
	}
	$nome = sanitize_text_field( wp_unslash( $_POST['nome'] ?? '' ) );
	if ( $nome === '' ) {
		$volta( 'Preencha o nome do autor.' );
	}
	if ( $uid ) {
		if ( ! dp_autor_editavel( $uid ) ) {
			$volta( 'Este perfil não pode ser editado pela Redação.' );
		}
	} else {
		$existe = dp_achar_autor_por_nome( $nome );
		if ( $existe ) {
			$volta( 'Já existe um autor com esse nome. Procure por ele na lista de Autores.' );
		}
		$uid = dp_criar_autor( $nome );
		if ( ! $uid ) {
			$volta( 'Não consegui cadastrar o autor. Tente de novo.' );
		}
	}
	$partes = preg_split( '/\s+/', $nome );
	wp_update_user( array(
		'ID'           => $uid,
		'display_name' => $nome,
		'nickname'     => $nome,
		'first_name'   => array_shift( $partes ),
		'last_name'    => implode( ' ', $partes ),
		'description'  => sanitize_textarea_field( wp_unslash( $_POST['bio'] ?? '' ) ),
	) );
	update_user_meta( $uid, 'dp_cargo', sanitize_text_field( wp_unslash( $_POST['cargo'] ?? '' ) ) );
	update_user_meta( $uid, '_dp_cargo', 'field_dp_cargo' );
	$foto = absint( $_POST['foto'] ?? 0 );
	if ( $foto && wp_attachment_is_image( $foto ) ) {
		update_user_meta( $uid, 'dp_foto', $foto );
		update_user_meta( $uid, '_dp_foto', 'field_dp_foto' );
	} else {
		delete_user_meta( $uid, 'dp_foto' );
	}
	wp_safe_redirect( add_query_arg( 'salvo', 'autor', dp_red_url( 'autor', $uid ) ) );
	exit;
}

/** Foto com menos de 450 px no lado menor: fica borrada no topo dos artigos de opinião (que pedem 450 × 600). */
function dp_foto_pequena( $id ) {
	$m = wp_get_attachment_metadata( (int) $id );
	$w = (int) ( $m['width'] ?? 0 );
	$h = (int) ( $m['height'] ?? 0 );
	return $w && $h && min( $w, $h ) < 450;
}
