<?php
/**
 * Ajustes da planilha do webdesigner (varredura de 07/12/2026), aplicados uma única vez.
 * Cada passo confere antes de mexer e anota o resultado no relatório (Ferramentas › Ajustes do portal).
 * Textos alterados guardam a versão anterior nas revisões do WordPress.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function dp_rel( $txt, $ok = true ) {
	$r = (array) get_option( 'dp_ajustes_relatorio', array() );
	$r[] = array( $ok ? 'ok' : 'atencao', $txt );
	update_option( 'dp_ajustes_relatorio', $r, false );
}

/** Matéria pelo endereço; aceita o começo do endereço quando o WordPress encurtou. */
function dp_post_por_slug( $slug, $tipo = 'post' ) {
	$p = get_page_by_path( $slug, OBJECT, $tipo );
	if ( $p ) {
		return $p;
	}
	global $wpdb;
	$id = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','draft','pending','future') AND post_name LIKE %s ORDER BY ID LIMIT 1", $tipo, $wpdb->esc_like( substr( $slug, 0, 40 ) ) . '%' ) );
	return $id ? get_post( $id ) : null;
}

/** Envia uma foto da pasta ajustes/fotos para a biblioteca de mídia (uma vez só). */
function dp_ajuste_foto( $nome, $titulo, $alt ) {
	$ja = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_dp_ajuste_foto', 'meta_value' => $nome ) );
	if ( $ja ) {
		return (int) $ja[0];
	}
	// "fotos/nome" é o padrão; "edicao-06/nome" ou "edicao-06/arquivo.pdf" pegam de outra pasta.
	$rel = strpos( $nome, '/' ) !== false ? $nome : 'fotos/' . $nome;
	$arq = DP_DIR . 'ajustes/' . $rel . ( preg_match( '/\.[a-z]{3,4}$/', $rel ) ? '' : '.jpg' );
	if ( ! file_exists( $arq ) ) {
		return 0;
	}
	$base = basename( $arq );
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $base );
	copy( $arq, $tmp );
	$id = media_handle_sideload( array( 'name' => $base, 'tmp_name' => $tmp ), 0, $titulo );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		dp_rel( 'Não consegui enviar a foto ' . $nome . ': ' . $id->get_error_message(), false );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_dp_ajuste_foto', $nome );
	return (int) $id;
}

/** Troca o texto da matéria sem mudar a data de atualização; o texto anterior fica nas revisões. */
function dp_trocar_conteudo( $post, $html ) {
	global $wpdb;
	if ( function_exists( 'wp_save_post_revision' ) ) {
		wp_save_post_revision( $post->ID );
	}
	$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => $post->ID ) );
	clean_post_cache( $post->ID );
}

function dp_ajustes_2() {
	delete_option( 'dp_ajustes_relatorio' );
	dp_ajuste2_editorias();
	dp_ajuste2_materias();
	dp_ajuste2_textos();
	dp_ajuste2_autores();
	dp_ajuste2_imagens();
	dp_ajuste2_revista();
	dp_ajuste2_site();
	flush_rewrite_rules( false );
	update_option( 'dp_ajustes_aviso', 1 );
}

/* ---------- 1. Editorias ---------- */
function dp_ajuste2_editorias() {
	$t = get_term_by( 'slug', 'tributos', 'category' );
	if ( $t && ! get_term_by( 'slug', 'radar-tributario', 'category' ) ) {
		wp_update_term( $t->term_id, 'category', array( 'name' => 'Radar Tributário', 'slug' => 'radar-tributario' ) );
		dp_rel( 'Editoria "Tributos" passou a se chamar "Radar Tributário" em todo o site (endereço /radar-tributario/; o antigo /tributos/ redireciona).' );
	} elseif ( ( $r = get_term_by( 'slug', 'radar-tributario', 'category' ) ) && $r->name !== 'Radar Tributário' ) {
		wp_update_term( $r->term_id, 'category', array( 'name' => 'Radar Tributário' ) );
	}
	if ( ! get_term_by( 'slug', 'na-midia', 'category' ) ) {
		wp_insert_term( 'Na Mídia', 'category', array( 'slug' => 'na-midia' ) );
		dp_rel( 'Criada a editoria "Na Mídia" (/na-midia/).' );
	}
	// Toda matéria ganha editoria principal: a que já define o endereço hoje (o endereço não muda).
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		if ( ! dp_editoria_principal( $id ) ) {
			$cats = wp_get_post_categories( $id );
			if ( $cats ) {
				sort( $cats );
				update_post_meta( $id, 'dp_editoria', (int) $cats[0] );
			}
		}
	}
}

/* ---------- 2. Matérias: editorias, chapéus e agenda ---------- */
function dp_ajuste2_materias() {
	$cat = function ( $slug ) {
		$t = get_term_by( 'slug', $slug, 'category' );
		return $t ? (int) $t->term_id : 0;
	};
	$regras = array(
		// slug => [principal, [secundárias], tag a acrescentar, texto do relatório]
		'ibs-cbs-produtor-rural-e-transportador-autonomo-ficam-dispensados-de-cnpj' => array( 'radar-tributario', array(), 'agro', 'IBS/CBS: editoria principal Radar Tributário; saiu de Infra e Agro (ficou a tag agro).' ),
		'secexconsenso-compor-e-ccaf-as-portas-e-os-limites-da-consensualidade-nas' => array( 'no-judiciario', array( 'regulacao' ), '', 'SecexConsenso: editoria principal No Judiciário, como na revista (Regulação como secundária).' ),
		'a-reforma-tributaria-e-o-preco-dos-servicos-publicos' => array( 'no-judiciario', array( 'radar-tributario' ), '', 'Reforma tributária e o preço dos serviços públicos: editoria principal No Judiciário (Radar Tributário como secundária).' ),
		'de-ormuz-aos-portos-brasileiros-os-custos-de-uma-crise-distante' => array( 'portos', array(), 'fertilizantes', 'De Ormuz: só em Portos, como na revista (ficou a tag fertilizantes).' ),
		'informacao-tambem-e-estrada-para-o-progresso' => array( 'na-midia', array(), '', 'Informação também é estrada para o progresso (Gustavo Uribe): movido para a editoria Na Mídia.' ),
	);
	foreach ( $regras as $slug => $r ) {
		$p = dp_post_por_slug( $slug );
		if ( ! $p ) {
			dp_rel( 'Não achei a matéria /' . $slug . '/ para ajustar a editoria.', false );
			continue;
		}
		$principal = $cat( $r[0] );
		if ( ! $principal ) {
			dp_rel( 'Não achei a editoria ' . $r[0] . '.', false );
			continue;
		}
		$ids = array_merge( array( $principal ), array_filter( array_map( $cat, $r[1] ) ) );
		wp_set_post_categories( $p->ID, $ids );
		update_post_meta( $p->ID, 'dp_editoria', $principal );
		if ( $r[2] ) {
			wp_set_post_tags( $p->ID, array( $r[2] ), true );
		}
		if ( $slug === 'informacao-tambem-e-estrada-para-o-progresso' && stripos( (string) get_post_meta( $p->ID, 'dp_chapeu', true ), 'mídia' ) !== false ) {
			delete_post_meta( $p->ID, 'dp_chapeu' );
		}
		dp_rel( $r[3] );
	}

	// Chapéu "Minuta ao Leitor" (nome interno) some do site.
	$n = 0;
	foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => 'dp_chapeu', 'meta_value' => 'Minuta ao Leitor', 'meta_compare' => 'LIKE' ) ) as $p ) {
		if ( get_post_meta( $p->ID, 'dp_modelo', true ) === 'explicador' ) {
			delete_post_meta( $p->ID, 'dp_chapeu' ); // o explicador já mostra "Entenda"
		} else {
			update_post_meta( $p->ID, 'dp_chapeu', 'Notícia' );
		}
		$n++;
	}
	if ( $n ) {
		dp_rel( $n . ' matéria(s) com o chapéu "Minuta ao Leitor" passaram a mostrar "Notícia" (ou "Entenda", no formato explicador).' );
	}

	// Agenda: "M&M Legis" → "M&M Lexis".
	global $wpdb;
	$n = 0;
	foreach ( get_posts( array( 'post_type' => 'evento', 'post_status' => 'any', 'numberposts' => -1 ) ) as $e ) {
		$mudou = false;
		foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $c ) {
			if ( strpos( $e->$c, 'Legis' ) !== false ) {
				$wpdb->update( $wpdb->posts, array( $c => str_replace( array( 'M&M Legis', 'M&amp;M Legis', 'M&#038;M Legis' ), array( 'M&M Lexis', 'M&amp;M Lexis', 'M&#038;M Lexis' ), $e->$c ) ), array( 'ID' => $e->ID ) );
				$mudou = true;
			}
		}
		foreach ( get_post_meta( $e->ID ) as $k => $vals ) {
			if ( strpos( $k, 'dp_' ) === 0 && is_string( $vals[0] ) && strpos( $vals[0], 'Legis' ) !== false ) {
				update_post_meta( $e->ID, $k, str_replace( 'Legis', 'Lexis', $vals[0] ) );
				$mudou = true;
			}
		}
		if ( $mudou ) {
			clean_post_cache( $e->ID );
			$n++;
		}
	}
	if ( $n ) {
		dp_rel( 'Agenda: "M&M Legis" corrigido para "M&M Lexis" em ' . $n . ' evento(s).' );
	}
}

/* ---------- 3. Textos da 7ª edição ---------- */
function dp_ajuste2_textos() {
	$textos = array(
		'um-ano-depois-o-pacto-ainda-espera-pelo-futuro' => 'Pacto: aspas em destaque de Claudio Medeiros (Sinicon) e Alex Carvalho (CNI); "Base da produtividade" em box com título separado e ligado ao termo; "Os signatários do Pacto" em box, uma entidade por linha, ligado ao "veja o quadro".',
		'a-conta-do-frete-ainda-nao-fecha' => 'Entrevista CNTA: as quatro perguntas numeradas; box "Mais rigor" ao lado da primeira resposta, com título separado e ligado à menção da Lei 15.485/2026; aspa em destaque com a frase inteira da revista; foto de Diumar Bueno.',
		'stf-tira-o-iss-da-conta-do-pis-e-da-cofins-prestadoras-de-servico-correm' => 'STF/ISS: chamada "Fale com o time" separada do box "Fique de olho!" num box comercial identificado, com link para o contato.',
	);
	foreach ( $textos as $slug => $txt ) {
		$p = dp_post_por_slug( $slug );
		if ( ! $p ) {
			dp_rel( 'Não achei a matéria /' . $slug . '/.', false );
			continue;
		}
		if ( strpos( $p->post_content, 'dp-ajuste-v2' ) !== false ) {
			continue;
		}
		$html = (string) file_get_contents( DP_DIR . 'ajustes/textos/' . $slug . '.html' );
		$html = preg_replace_callback( '~\{\{FOTO:([a-z0-9-]+)\}\}~', function ( $m ) {
			$id = dp_ajuste_foto( $m[1], 'Diumar Bueno', 'Diumar Bueno, presidente da CNTA' );
			return $id ? wp_get_attachment_image( $id, 'medium_large', false, array( 'class' => 'wp-image-' . $id ) ) : '';
		}, $html );
		$html = preg_replace_callback( '~\{\{URL:([^}]+)\}\}~', function ( $m ) {
			return esc_url( home_url( $m[1] ) );
		}, $html );
		dp_trocar_conteudo( $p, $html );
		dp_rel( $txt . ' O texto anterior ficou guardado nas revisões da matéria.' );
	}
}

/* ---------- 4. Autores: cargo, mini currículo e foto (7ª edição) ---------- */
function dp_ajuste2_autores() {
	$autores = array(
		'Helson Braga' => array( 'Presidente da Abrazpe', 'Presidente da Associação Brasileira de Zonas de Processamento de Exportação (Abrazpe), economista pós-doutor pela Universidade de Chicago e ex-professor da UFRJ.', 'helson-braga' ),
		'Raul Gouveia' => array( 'Professor do Global & National Security Policy Institute (Universidade do Novo México)', 'Professor da Global & National Security Policy Institute, na Universidade do Novo México (EUA), e doutor em economia pela Universidade de Illinois.', 'raul-gouveia' ),
		'Marília Fernanda de Souza Bernardes' => array( 'Diretora de Operações da Superservice e Diretora Executiva do OGMO Recife', 'Diretora de Operações da Superservice Inspeções e Operações Portuárias e Diretora Executiva do OGMO Recife. Engenheira de Produção, pós-graduada em Gerenciamento de Projetos e especialista Lean Six Sigma Black Belt.', 'marilia-bernardes' ),
		'Luciana Dutra' => array( 'Presidente da Anetrams', 'Presidente da Associação Nacional das Empresas de Engenharia em Infraestrutura, Transporte e Meio Ambiente (Anetrams). Especialista em Direito Público e MBA em Direito Empresarial, fundadora da Faculdade de Tecnologia Avançada.', 'luciana-dutra' ),
		'Gustavo Uribe' => array( 'Jornalista e apresentador da CNN Brasil', 'Jornalista de política e economia há mais de quinze anos, com especialização em marketing eleitoral. Já atuou em grandes publicações como Folha de S.Paulo, O Globo e O Estado de S. Paulo. Hoje é apresentador da CNN Brasil.', 'gustavo-uribe' ),
		'Tania Zanella' => array( 'Presidente do IPA e presidente executiva do Sistema OCB', 'Presidente do Instituto Pensar Agropecuária (IPA) e presidente executiva do Sistema OCB (Organização das Cooperativas Brasileiras). Bacharel em direito pela Universidade do Vale do Itajaí (Univali), pós-graduada em direito e gestão dos serviços sociais autônomos.', 'tania-zanella' ),
		'Murilo Jacoby Fernandes' => array( 'Advogado, diretor jurídico da Jacoby Fernandes & Reolon Advogados Associados', 'Advogado, professor e consultor. Diretor Jurídico da Jacoby Fernandes & Reolon Advogados Associados. Diretor Presidente do Instituto Protege. Diretor Jurídico da Associação das Empresas de Tecnologia para Contratações Governamentais (ATCG) e Presidente do Instituto Nacional da Contratação Pública (INCP).', 'murilo-jacoby-fernandes' ),
		'Waleska Lemos Morais' => array( 'Sócia do escritório Mattos Filho', 'Sócia do escritório Mattos Filho. Advogada tributarista especializada em assuntos que envolvem tributos indiretos, incentivos fiscais e questões aduaneiras.', 'waleska-lemos-morais' ),
	);
	foreach ( $autores as $nome => $a ) {
		$uid = dp_achar_autor_por_nome( $nome );
		if ( ! $uid && $nome === 'Tania Zanella' ) {
			$uid = dp_achar_autor_por_nome( 'Tânia Zanella' );
		}
		if ( ! $uid ) {
			dp_rel( 'Não achei o autor ' . $nome . ' no portal.', false );
			continue;
		}
		$feito = array();
		if ( trim( (string) get_user_meta( $uid, 'dp_cargo', true ) ) === '' ) {
			update_user_meta( $uid, 'dp_cargo', $a[0] );
			update_user_meta( $uid, '_dp_cargo', 'field_dp_cargo' );
			$feito[] = 'cargo';
		}
		if ( trim( (string) get_the_author_meta( 'description', $uid ) ) === '' ) {
			wp_update_user( array( 'ID' => $uid, 'description' => $a[1] ) );
			$feito[] = 'mini currículo';
		}
		if ( ! dp_foto_autor( $uid ) ) {
			$f = dp_ajuste_foto( $a[2], $nome, $nome );
			if ( $f ) {
				update_user_meta( $uid, 'dp_foto', $f );
				update_user_meta( $uid, '_dp_foto', 'field_dp_foto' );
				$feito[] = 'foto';
			}
		}
		if ( $feito ) {
			dp_rel( $nome . ': ' . implode( ', ', $feito ) . ' da 7ª edição.' );
		}
	}
	dp_rel( 'As fotos dos articulistas vieram da revista em tamanho pequeno (168 px). Troque pelas originais, em Redação › Autores, quando a redação enviar.', false );
}

/* ---------- 5. Imagens que faltavam ---------- */
function dp_ajuste2_imagens() {
	$capas = array(
		array( 'stf-tira-o-iss-da-conta-do-pis-e-da-cofins-prestadoras-de-servico-correm', 'stf-plenario', 'Plenário do Supremo Tribunal Federal', 'STF/ISS: foto do plenário do STF (a mesma da revista). Falta o crédito.', false ),
		array( 'zpe-em-mato-grosso-do-sul-sera-a-5a-a-operar-no-pais', 'zpe-ms', 'Operários em indústria siderúrgica', 'ZPE em Mato Grosso do Sul: foto da revista. Falta o crédito.', false ),
		array( 'a-reforma-tributaria-e-o-preco-dos-servicos-publicos', 'reforma-contratos', 'Mãos revisando contratos sobre a mesa', 'Reforma tributária: foto própria (a da revista), em vez da foto do prédio do TCU repetida em SecexConsenso. Falta o crédito.', true ),
	);
	$secex = dp_post_por_slug( 'secexconsenso-compor-e-ccaf-as-portas-e-os-limites-da-consensualidade-nas' );
	foreach ( $capas as $c ) {
		$p = dp_post_por_slug( $c[0] );
		if ( ! $p ) {
			continue;
		}
		$atual = (int) get_post_thumbnail_id( $p );
		if ( $atual && ! wp_get_attachment_image_url( $atual ) ) {
			$atual = 0; // aponta para uma imagem que não existe mais
		}
		$repetida = $c[4] && $secex && $atual && $atual === (int) get_post_thumbnail_id( $secex );
		if ( $atual && ! $repetida ) {
			continue;
		}
		$f = dp_ajuste_foto( $c[1], $c[2], $c[2] );
		if ( $f ) {
			set_post_thumbnail( $p, $f );
			dp_rel( $c[3] );
		}
	}
	// Podcast: foto dos convidados.
	foreach ( array( 'episodio-04' => array( 'renato-lacerda', 'Renato Lacerda' ), 'episodio-05' => array( 'rafael-sacchi', 'Rafael Sacchi' ), 'episodio-06' => array( 'ary-fortes', 'Ary Fortes' ) ) as $slug => $c ) {
		$ep = dp_post_por_slug( $slug, 'episodio' );
		if ( ! $ep || get_post_meta( $ep->ID, 'dp_convidado_foto', true ) ) {
			continue;
		}
		$f = dp_ajuste_foto( $c[0], $c[1], $c[1] );
		if ( $f ) {
			update_post_meta( $ep->ID, 'dp_convidado_foto', $f );
			update_post_meta( $ep->ID, '_dp_convidado_foto', 'field_dp_convidado_foto' );
			dp_rel( 'Podcast ' . $slug . ': foto do convidado ' . $c[1] . ' (da revista, pequena).' );
		}
	}
}

/* ---------- 6. Revista ---------- */
function dp_ajuste2_revista() {
	$e6 = dp_post_por_slug( 'edicao-06', 'edicao' );
	if ( $e6 && ! wp_get_attachment_image_url( (int) get_post_thumbnail_id( $e6 ) ) ) {
		$f = dp_ajuste_foto( 'revista-ed06', 'Capa da 6ª edição', 'Capa da 6ª edição da revista Diálogos Estruturantes' );
		if ( $f ) {
			set_post_thumbnail( $e6, $f );
			dp_rel( '6ª edição: capa colocada na lista de edições.' );
		}
	}
	foreach ( get_posts( array( 'post_type' => 'edicao', 'numberposts' => -1 ) ) as $e ) {
		$t = (int) get_post_thumbnail_id( $e );
		if ( $t && trim( (string) get_post_meta( $t, '_wp_attachment_image_alt', true ) ) === '' ) {
			$n = get_post_meta( $e->ID, 'dp_numero', true );
			update_post_meta( $t, '_wp_attachment_image_alt', 'Capa da ' . ( $n ? $n . 'ª edição' : 'edição' ) . ' da revista Diálogos Estruturantes' );
			dp_rel( 'Texto alternativo preenchido na capa da ' . ( $n ? $n . 'ª' : '' ) . ' edição.' );
		}
	}
	// Sumário da 7ª edição, na ordem da revista.
	$e7 = dp_post_por_slug( 'edicao-07', 'edicao' );
	if ( $e7 && ! get_post_meta( $e7->ID, 'dp_sumario', true ) ) {
		$sec = array(
			'Portos' => array( 'zpe-em-mato-grosso-do-sul-sera-a-5a-a-operar-no-pais', 'episodio:episodio-04', 'data-centers-e-zpes-o-nexo-virtuoso', 'de-ormuz-aos-portos-brasileiros-os-custos-de-uma-crise-distante' ),
			'Infra' => array( 'a-conta-do-frete-ainda-nao-fecha', 'um-ano-depois-o-pacto-ainda-espera-pelo-futuro', 'episodio:episodio-05', 'quem-decide-o-futuro-da-infraestrutura' ),
			'Na Mídia' => array( 'informacao-tambem-e-estrada-para-o-progresso' ),
			'Agro' => array( 'el-nino-pode-aumentar-custos-do-agronegocio-brasileiro', 'episodio:episodio-06', 'seguro-rural-protecao-para-produzir-em-tempos-de-incerteza' ),
			'No Judiciário' => array( 'secexconsenso-compor-e-ccaf-as-portas-e-os-limites-da-consensualidade-nas', 'a-reforma-tributaria-e-o-preco-dos-servicos-publicos' ),
			'Radar Tributário' => array( 'stf-tira-o-iss-da-conta-do-pis-e-da-cofins-prestadoras-de-servico-correm' ),
			'Eventos' => array( 'caravana-portuaria-discute-aplicacao-da-reforma-tributaria-no-setor' ),
		);
		$sumario = array();
		$faltou = array();
		foreach ( $sec as $nome => $slugs ) {
			$ids = array();
			foreach ( $slugs as $s ) {
				$tipo = 'post';
				if ( strpos( $s, 'episodio:' ) === 0 ) {
					$tipo = 'episodio';
					$s = substr( $s, 9 );
				}
				$p = dp_post_por_slug( $s, $tipo );
				if ( $p ) {
					$ids[] = $p->ID;
				} else {
					$faltou[] = $s;
				}
			}
			if ( $ids ) {
				$sumario[] = array( 'secao' => $nome, 'ids' => $ids );
			}
		}
		update_post_meta( $e7->ID, 'dp_sumario', wp_slash( wp_json_encode( $sumario, JSON_UNESCAPED_UNICODE ) ) );
		dp_rel( '7ª edição: sumário com links, na ordem da revista (Editorial, Portos, Infra, Na Mídia, Agro, No Judiciário, Radar Tributário, Eventos).' );
		if ( $faltou ) {
			dp_rel( 'Sumário da 7ª edição: não achei ' . implode( ', ', $faltou ) . '.', false );
		}
	}
}

/* ---------- 7. Site ---------- */
function dp_ajuste2_site() {
	$nome = (string) get_option( 'blogname' );
	if ( $nome === '' || stripos( $nome, 'dialogosestruturantes' ) !== false || stripos( $nome, '.com' ) !== false ) {
		update_option( 'blogname', 'Diálogos Estruturantes' );
		dp_rel( 'Nome do site: "' . $nome . '" virou "Diálogos Estruturantes". Os títulos das páginas passam a terminar em "– Diálogos Estruturantes".' );
	}
}
