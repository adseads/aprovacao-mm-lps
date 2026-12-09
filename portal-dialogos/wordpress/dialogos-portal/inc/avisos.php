<?php
/**
 * Aviso por e-mail quando uma matéria, episódio ou publicação entra no ar,
 * na hora ou no horário agendado. Os e-mails ficam em Configurações › Portal › Aviso de publicação.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'transition_post_status', function ( $novo, $antigo, $post ) {
	if ( $novo !== 'publish' || $antigo === 'publish' || ! empty( $GLOBALS['dp_sem_aviso'] ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'episodio', 'publicacao' ), true ) || wp_is_post_revision( $post ) ) {
		return;
	}
	$para = array_filter( array_map( 'trim', explode( ',', (string) dp_config( 'avisar_emails' ) ) ), 'is_email' );
	if ( ! $para ) {
		return;
	}
	// Espera o WordPress gravar editoria, autores e campos antes de montar o e-mail.
	wp_schedule_single_event( time() + 30, 'dp_aviso_publicacao', array( $post->ID, $antigo === 'future' ? 'agendada' : 'agora' ) );
}, 10, 3 );

add_action( 'dp_aviso_publicacao', 'dp_enviar_aviso_publicacao', 10, 2 );

function dp_enviar_aviso_publicacao( $post_id, $como = 'agora' ) {
	$post = get_post( $post_id );
	if ( ! $post || $post->post_status !== 'publish' || get_post_meta( $post_id, '_dp_aviso_enviado', true ) ) {
		return;
	}
	$para = array_filter( array_map( 'trim', explode( ',', (string) dp_config( 'avisar_emails' ) ) ), 'is_email' );
	if ( ! $para ) {
		return;
	}
	update_post_meta( $post_id, '_dp_aviso_enviado', time() );
	$tipo   = array( 'post' => 'Matéria', 'episodio' => 'Episódio do podcast', 'publicacao' => 'Publicação' )[ $post->post_type ] ?? 'Conteúdo';
	$titulo = wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES );
	$link   = get_permalink( $post );
	$autor  = function_exists( 'dp_autores_nomes' ) && $post->post_type === 'post' ? dp_autores_nomes( $post ) : get_the_author_meta( 'display_name', $post->post_author );
	$ed     = function_exists( 'dp_editoria_principal' ) ? dp_editoria_principal( $post ) : null;
	$quando = wp_date( 'd/m/Y \à\s H\hi', strtotime( $post->post_date_gmt . ' UTC' ) );
	$assunto = '[Diálogos Estruturantes] No ar: ' . $titulo;
	$linhas = array(
		array( 'O quê', $tipo . ( $ed && ! is_wp_error( $ed ) ? ' · ' . $ed->name : '' ) ),
		array( 'Assinatura', $autor ),
		array( 'Entrou no ar', $quando . ( $como === 'agendada' ? ' (publicação agendada)' : '' ) ),
	);
	$tabela = '';
	foreach ( $linhas as $l ) {
		$tabela .= '<tr><td style="padding:4px 14px 4px 0;color:#5b6072">' . esc_html( $l[0] ) . '</td><td style="padding:4px 0;color:#1d2033"><b>' . esc_html( $l[1] ) . '</b></td></tr>';
	}
	$html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;border-top:4px solid #d95924;padding:20px 22px;background:#fff">'
		. '<p style="margin:0 0 6px;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#d95924;font-weight:700">Publicado no portal</p>'
		. '<h1 style="margin:0 0 14px;font-size:22px;line-height:1.25;color:#00054c">' . esc_html( $titulo ) . '</h1>'
		. '<table style="font-size:14px;margin:0 0 18px">' . $tabela . '</table>'
		. '<p style="margin:0 0 20px"><a href="' . esc_url( $link ) . '" style="background:#00054c;color:#fff;text-decoration:none;padding:11px 18px;font-weight:700;display:inline-block">Ver no portal</a></p>'
		. '<p style="margin:0;font-size:12px;color:#5b6072">Aviso automático do portal Diálogos Estruturantes. Para mudar quem recebe: Configurações › Portal › Aviso de publicação.</p></div>';
	wp_mail( $para, $assunto, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
}
