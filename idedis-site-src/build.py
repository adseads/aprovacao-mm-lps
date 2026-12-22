# Gera o protótipo do site do IDEDIS (HTML estático) em ../idedis-site/
# Conteúdo: somente o que está na Ficha de produto e plano do novo site (22/12/2026), no Planejamento
# de redes (17/12/2026), no benchmark (16/12/2026), no discurso de apresentação (11/12/2026) e nas
# orientações da Janaina. O que falta aparece como "Pendente".
import json, os, html, shutil

SAIDA = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'idedis-site')
PORTAL = 'https://dialogosestruturantes.com.br'
DOMINIO = 'https://idedis.com'
INSTAGRAM = 'https://www.instagram.com/idedisoficial/'
VIDEO_SRC = ''  # MP4 (ex.: assets/video/apresentacao-idedis.mp4) ou link do YouTube

INDICE = []

# ------------------------------------------------------------------ ícones (traço, 24 × 24)
_IC = {
    'pesquisa': '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/>',
    'curso': '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
    'parceria': '<circle cx="9" cy="12" r="5"/><circle cx="15" cy="12" r="5"/>',
    'evento': '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'portal': '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'livro': '<path d="M4 5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2z"/><path d="M4 20V5"/>',
    'escudo': '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
    'balanca': '<path d="M12 3v18M6 21h12M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z"/>',
    'olho': '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'fonte': '<path d="M6 3h9l4 4v14H6z"/><path d="m9 14 2 2 4-4"/>',
    'moeda': '<circle cx="12" cy="12" r="9"/><path d="M12 6.5v11M15 9.2c-.4-.9-1.6-1.5-3-1.5-1.7 0-3 .8-3 2s1.3 1.7 3 2 3 .8 3 2-1.3 2-3 2c-1.4 0-2.6-.6-3-1.5"/>',
    'aviao': '<path d="M21 4 3 11l7 2 2 7z"/><path d="m10 13 4-4"/>',
    'sino': '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
    'pessoas': '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c1.8.8 3 2.6 3.5 5.2"/>',
    'globo': '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
    'predio': '<path d="M3 21h18M5 21V10M19 21V10M9.5 21V10M14.5 21V10M2 10l10-6 10 6z"/>',
    'empresa': '<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V4h8v3M3 13h18"/>',
    'apoio': '<path d="M12 21s-8-4.5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.5-8 11-8 11z"/>',
    'tela': '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
    'alvo': '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
    'externo': '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'seta': '<path d="m6 9 6 6 6-6"/>',
}


def ic(nome, cor='', tam=''):
    svg = f'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{_IC[nome]}</svg>'
    if tam == 'solto':
        return svg
    return f'<span class="ico {cor}">{svg}</span>'


def esc(t):
    return html.escape(t, quote=True)


def pend(txt):
    return f'<p class="pendente"><b>Pendente:</b> {txt}</p>'


def org(src, alt, variante='', legenda='', extra=''):
    fig = f'<figcaption>{legenda}</figcaption>' if legenda else ''
    return f'<figure class="org {variante}"{extra}><div class="img"><img src="{src}" alt="{esc(alt)}" loading="lazy"></div>{fig}</figure>'


# ------------------------------------------------------------------ estrutura de página
def pagina(rota, titulo, descricao, corpo, ativo=None, conteudo=None, indice_extra=''):
    prof = 0 if rota == '' else rota.count('/') + 1
    b = '../' * prof
    url = f'{DOMINIO}/{rota}/' if rota else f'{DOMINIO}/'
    titulo_doc = titulo if rota == '' else f'{titulo} | IDEDIS'
    INDICE.append({'t': titulo if rota else 'Início', 'd': descricao, 'u': '/' + (rota + '/' if rota else ''), 'k': indice_extra})

    def a(r, nome, cls=''):
        atual = ' aria-current="page"' if ativo == r else ''
        c = f' class="{cls}"' if cls else ''
        return f'<a href="{b}{r}/"{atual}{c}>{nome}</a>'

    cursos_atual = ' atual' if ativo == 'cursos' else ''
    portal_link = f'<a class="portal" href="{PORTAL}/" data-ev="outbound_dialogos">Portal {ic("externo", tam="solto").replace("<svg ", "<svg width=\"15\" height=\"15\" ")}</a>'
    menu = (a('instituto', 'O Instituto') + a('areas', 'Áreas de atuação') + a('pesquisa', 'Pesquisa') + a('conhecimento', 'Biblioteca') +
            f'<div class="sub"><button type="button" class="{cursos_atual.strip()}" aria-haspopup="true" onclick="location.href=\'{b}cursos/\'">Cursos {ic("seta", tam="solto").replace("<svg ", "<svg width=\"16\" height=\"16\" ")}</button>'
            f'<div class="sub-lista"><a href="{b}cursos/gratuitos/">Cursos gratuitos<small>Minicursos online</small></a>'
            f'<a href="{b}cursos/pagos/">Cursos pagos<small>Capacitação e extensão</small></a></div></div>' +
            a('eventos', 'Eventos') + a('parcerias', 'Parcerias') + portal_link)
    movel = (a('instituto', 'O Instituto') + a('areas', 'Áreas de atuação') + a('pesquisa', 'Pesquisa') + a('conhecimento', 'Biblioteca') +
             a('cursos', 'Cursos') + a('cursos/gratuitos', 'Cursos gratuitos', 'filho') + a('cursos/pagos', 'Cursos pagos', 'filho') +
             a('eventos', 'Eventos') + a('parcerias', 'Parcerias') + f'<a href="{PORTAL}/" data-ev="outbound_dialogos">Portal Diálogos Estruturantes ↗</a>' +
             '<div class="sub">' + a('imprensa', 'Imprensa') + a('dialogos-estruturantes', 'Revista, podcast e Radar') + a('contato', 'Contato') + '</div>')
    org_ld = ''
    if rota == '':
        org_ld = '<script type="application/ld+json">' + json.dumps({
            '@context': 'https://schema.org', '@type': 'Organization',
            'name': 'Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial',
            'alternateName': 'IDEDIS', 'url': DOMINIO + '/', 'logo': DOMINIO + '/assets/img/idedis-completa-colorida.png',
            'sameAs': [INSTAGRAM, PORTAL + '/'],
        }, ensure_ascii=False) + '</script>'
    attr = f' data-conteudo="{conteudo}"' if conteudo else ''
    doc = f'''<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{esc(titulo_doc)}</title>
<meta name="description" content="{esc(descricao)}">
<meta name="robots" content="noindex, nofollow">
<link rel="canonical" href="{url}">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="IDEDIS">
<meta property="og:title" content="{esc(titulo_doc)}">
<meta property="og:description" content="{esc(descricao)}">
<meta property="og:url" content="{url}">
<meta property="og:image" content="{DOMINIO}/assets/img/compartilhar.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="preload" href="{b}assets/fonts/inter-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{b}assets/site.css">
{org_ld}
</head>
<body{attr}>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<div class="prototipo">Protótipo para validação interna. Os avisos “Pendente” indicam informações que ainda precisam ser confirmadas.</div>
<header class="cab">
  <div class="cx">
    <a class="marca" href="{b}" aria-label="IDEDIS, página inicial"><img src="{b}assets/img/idedis-completa-colorida.png" alt="IDEDIS, Instituto Diálogos Estruturantes, Desenvolvimento e Integração Setorial" width="1200" height="336"></a>
    <nav class="menu" aria-label="Menu principal">{menu}</nav>
    <div class="cab-acoes">
      <button class="bt-ico" type="button" data-abrir-busca aria-label="Buscar no site"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button>
      <a class="bt cta-cab" href="{b}contato/">Contato</a>
      <button class="bt-ico abrir-menu" type="button" aria-expanded="false" aria-controls="menu-movel" aria-label="Abrir menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>
  </div>
  <nav class="menu-movel" id="menu-movel" aria-label="Menu">{movel}</nav>
</header>
<div class="busca" id="busca" hidden role="dialog" aria-modal="true" aria-label="Buscar no site">
  <div class="busca-cx">
    <button class="bt-ico busca-fechar" type="button" aria-label="Fechar busca">×</button>
    <label for="campo-busca">O que você procura?</label>
    <input id="campo-busca" type="search" autocomplete="off" placeholder="Ex.: portos, glossário, cursos">
    <ul aria-live="polite"></ul>
  </div>
</div>
<main id="conteudo">
{corpo}
</main>
<footer class="rod">
  <div class="cx">
    <div class="topo">
      <div>
        <a class="marca" href="{b}"><img src="{b}assets/img/idedis-completa-colorida.png" alt="IDEDIS" width="1200" height="336"></a>
        <p>Instituição privada, técnica e multidisciplinar dedicada à pesquisa aplicada, à formação e à articulação institucional.</p>
      </div>
      <div>
        <h2>Instituto</h2>
        <ul><li><a href="{b}instituto/">O Instituto</a></li><li><a href="{b}areas/">Áreas de atuação</a></li><li><a href="{b}pesquisa/">Pesquisa</a></li><li><a href="{b}parcerias/">Parcerias</a></li></ul>
      </div>
      <div>
        <h2>Conhecimento</h2>
        <ul><li><a href="{b}conhecimento/">Biblioteca de Conhecimento</a></li><li><a href="{b}cursos/">Cursos</a></li><li><a href="{b}eventos/">Eventos</a></li><li><a href="{b}dialogos-estruturantes/">Revista, podcast e Radar</a></li></ul>
      </div>
      <div>
        <h2>Fale com o Instituto</h2>
        <ul><li><a href="{b}contato/">Contato</a></li><li><a href="{b}imprensa/">Imprensa</a></li><li><a href="{INSTAGRAM}" rel="noopener">Instagram @idedisoficial</a></li><li><a href="{PORTAL}/" rel="noopener">Portal Diálogos Estruturantes</a></li></ul>
      </div>
    </div>
    <div class="base">
      <span>Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial</span>
      <span><a href="{b}privacidade/">Privacidade</a> &nbsp;|&nbsp; <a href="{b}termos/">Termos de uso</a></span>
    </div>
  </div>
</footer>
<script src="{b}assets/indice.js"></script>
<script src="{b}assets/site.js"></script>
</body>
</html>
'''
    pasta = os.path.join(SAIDA, rota)
    os.makedirs(pasta, exist_ok=True)
    with open(os.path.join(pasta, 'index.html'), 'w', encoding='utf-8') as f:
        f.write(doc)


def cab(b, trilha, h1, intro, foto=None, alt='', variante='', acoes=''):
    t = f'<p class="trilha"><a href="{b}">Início</a>' + ''.join(f' / <a href="{u}">{n}</a>' if u else f' / {n}' for n, u in trilha) + '</p>'
    fig = org(foto, alt, variante) if foto else ''
    cls = 'pg-cab' + ('' if foto else ' sem-foto')
    return f'<section class="{cls}"><div class="cx"><div>{t}<h1>{h1}</h1><p class="intro">{intro}</p>{acoes}</div>{fig}</div></section>'


# ------------------------------------------------------------------ conteúdo (dos documentos)
QUEM_SOMOS = ('O Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial é uma instituição privada, '
              'técnica e multidisciplinar dedicada à pesquisa aplicada, à formação e à articulação institucional. Busca compreender '
              'os desafios dos setores estruturantes e contribuir, com diferentes perspectivas e evidências, para decisões públicas e '
              'privadas mais bem fundamentadas.')
ORIGEM = ('A experiência de Menndel Macedo com tributação, regulação, economia e infraestrutura motivou a aproximação entre o texto '
          'das normas, a pesquisa, a decisão empresarial e a realidade operacional.')
CICLO = ['Ouvir o setor', 'Estudar o problema', 'Compreender a norma', 'Avaliar impactos', 'Propor caminhos', 'Formar profissionais', 'Acompanhar resultados']

SETORES = [
    ('agronegocio', 'Agronegócio', 'Como produção, rendimento, transporte e acesso a mercados se relacionam?', 'Grãos e pecuária.', 'agro-campo.jpg', 'Lavoura ao pôr do sol', 'agro'),
    ('infraestrutura', 'Infraestrutura', 'Como projetos, contratos e normas chegam à operação?', 'Construção pesada, consultorias de infraestrutura e concessões.', 'ponte.jpg', 'Ponte estaiada iluminada ao anoitecer', 'infra'),
    ('rodovias', 'Rodovias', 'Como a infraestrutura e os serviços rodoviários se conectam ao transporte de pessoas e cargas?', 'Concessões rodoviárias.', 'rodovias.jpg', 'Caminhões em rodovia', None),
    ('ferrovias', 'Ferrovias', 'Como as conexões ferroviárias integram territórios e cadeias produtivas?', 'Concessões ferroviárias.', 'ferrovias.jpg', 'Linha férrea ao lado de avenida em área urbana', None),
    ('portos', 'Portos', 'Como os terminais e a movimentação de cargas se conectam ao comércio e à logística?', 'Concessões portuárias.', 'portos.jpg', 'Terminal portuário com guindastes ao entardecer', 'portos'),
    ('aeroportos', 'Aeroportos', 'Como conectividade, serviços e regulação se relacionam com o desenvolvimento regional?', 'Concessões aeroportuárias.', None, '', None),
    ('telecomunicacoes', 'Telecomunicações', 'Como conectividade e infraestrutura digital afetam a integração econômica?', '', 'telecom.jpg', 'Corredor de servidores em um data center', None),
]
OPCOES_SETOR = [s[1] for s in SETORES] + ['Outro']
AED = ('Perspectiva transversal: investiga a interação de regras com incentivos, escolhas, custos e efeitos, sem reduzir toda '
       'questão jurídica a uma dimensão econômica.')

MATERIAIS = [
    {'slug': 'da-norma-a-realidade', 'titulo': 'Da norma à realidade', 'tipo': 'Guia', 'tipo_k': 'guia', 'cor': 'azul', 'foto': 'infraestrutura.jpg',
     'curto': 'Seis etapas, do texto da norma à operação, com o caso do Free Flow na Rio-Santos.',
     'resumo': 'Seis etapas para acompanhar o caminho de uma norma até a operação, com o caso da Lei nº 14.157/2021 e a implantação do Free Flow na Rio-Santos.',
     'encontra': ['Seis etapas, do texto da norma à operação', 'O caso da Lei nº 14.157/2021 e da implantação do Free Flow na Rio-Santos', 'Cronologia, hipóteses e limites'],
     'fontes': ['Lei nº 14.157/2021'], 'pdf': 'Guia em PDF'},
    {'slug': 'glossario', 'titulo': 'Glossário do desenvolvimento brasileiro', 'tipo': 'Glossário', 'tipo_k': 'glossario', 'cor': 'verde', 'foto': 'documento.jpg',
     'curto': 'Oito verbetes, de concessão a análise econômica do Direito, com exemplos e fontes.',
     'resumo': 'Oito verbetes para entender termos que aparecem no debate sobre desenvolvimento: concessão, regulação, produtividade, integração regional, logística, investimento, pesquisa aplicada e análise econômica do Direito.',
     'encontra': ['Índice com oito verbetes', 'Em cada termo: pergunta, definição simples, exemplo ilustrativo identificado, situação brasileira com fonte, aplicação e síntese', 'Glossário completo em PDF'],
     'fontes': [], 'pdf': 'Glossário completo em PDF'},
    {'slug': 'como-interpretar-uma-pesquisa', 'titulo': 'Como interpretar uma pesquisa ou estudo técnico?', 'tipo': 'Guia', 'tipo_k': 'guia', 'cor': 'roxo', 'foto': 'pesquisa.jpg',
     'curto': 'Seis critérios e exercícios para ler estudos, comparando o PNL 2035 e a PAM 2023.',
     'resumo': 'Seis critérios para ler uma pesquisa ou estudo técnico, com exercícios que comparam o PNL 2035 e a PAM 2023.',
     'encontra': ['Seis critérios de leitura', 'Comparação entre o PNL 2035 e a PAM 2023', 'Exercícios'],
     'fontes': ['PNL 2035', 'PAM 2023'], 'pdf': 'Guia em PDF'},
    {'slug': 'do-problema-a-pesquisa', 'titulo': 'Do problema à pesquisa', 'tipo': 'Guia com formulário', 'tipo_k': 'formulario', 'cor': 'marinho', 'foto': 'portos-navio.jpg',
     'curto': 'Oito etapas para chegar à pergunta de pesquisa, com formulário em PDF para preencher.',
     'resumo': 'Oito etapas para transformar um problema em pergunta de pesquisa, com o estudo Logística dos Transportes 2024 do IBGE, divulgado pela ANETRAMS. Inclui formulário em PDF para preencher no seu computador.',
     'encontra': ['Oito etapas, do problema à pergunta de pesquisa', 'O estudo Logística dos Transportes 2024 do IBGE, divulgado pela ANETRAMS', 'Formulário em PDF com 17 campos preenchíveis, para uso no seu computador. O site não coleta o que você escrever no formulário.'],
     'fontes': ['IBGE, Logística dos Transportes 2024', 'ANETRAMS'], 'pdf': 'Formulário preenchível em PDF'},
]
VERBETES = ['Concessão', 'Regulação', 'Produtividade', 'Integração regional', 'Logística', 'Investimento', 'Pesquisa aplicada', 'Análise econômica do Direito']

FRENTES = [
    ('Pesquisas', 'Investigações sobre problemas reais, estudos aplicados e científicos, notas e diagnósticos técnicos.', 'pesquisa/', 'azul', 'pesquisa', None),
    ('Cursos gratuitos', 'Minicursos online para aprofundar questões concretas.', 'cursos/gratuitos/', 'verde', 'curso', None),
    ('Cursos de capacitação', 'Formação profissional e programas de extensão.', 'cursos/pagos/', 'roxo', 'curso', None),
    ('Parcerias e convênios', 'Cooperação com academia, empresas, entidades e poder público.', 'parcerias/', 'verde', 'parceria', None),
    ('Eventos', 'Caravanas, Mesas Diálogos, premiações e demais encontros.', 'eventos/', 'roxo', 'evento', 'Primeiro encontro realizado em 11/12/2026'),
    ('Portal Diálogos Estruturantes', 'Revista, podcasts, Radar Diálogos e coberturas como instrumentos de difusão.', PORTAL + '/', 'azul', 'portal', 'No ar'),
]


# ------------------------------------------------------------------ componentes
def mat_card(m, b):
    return (f'<a class="mat {m["cor"]}" href="{b}conhecimento/{m["slug"]}/" data-item data-tipo="{m["tipo_k"]}">'
            f'<div class="thumb"><img src="{b}assets/img/{m["foto"]}" alt="" loading="lazy"></div>'
            f'<div><span class="etq tipo">{m["tipo"]}</span><h3>{m["titulo"]}</h3><p>{m["curto"]}</p><span class="mais">Receber o material</span></div></a>')


def setor_card(s, b, ancora=True):
    slug, nome, perg, rec, foto, alt, cat = s
    img = f'<div class="img"><img src="{b}assets/img/{foto}" alt="" loading="lazy"></div>' if foto else f'<div class="img cor">{ic("aviao", tam="solto")}</div>'
    return f'<a class="setor" href="{b}areas/#{slug}">{img}<h3>{nome}</h3><p>{perg}</p></a>'


def trilha_ciclo():
    return '<ol class="trilha-ciclo">' + ''.join(f'<li><span class="no">{i + 1}</span><b>{e}</b></li>' for i, e in enumerate(CICLO)) + '</ol>'


def video_bloco(titulo='Conheça o IDEDIS', sub='Vídeo de apresentação do Instituto'):
    return (f'<div class="video" data-src="{VIDEO_SRC}"><span class="roxo" aria-hidden="true"></span>'
            f'<button class="capa-video" type="button" aria-label="Assistir ao vídeo de apresentação do IDEDIS">'
            f'<span class="play" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="#051F40"><path d="M7 4.5v15l12-7.5z"/></svg></span>'
            f'<b>{titulo}</b><span>{sub}</span></button></div>')


def canais_html(b):
    canais = [
        ('Revista', 'Edições da Revista Diálogos Estruturantes.', f'{PORTAL}/revista/', 'revista.jpg', 'Capa da 6ª edição da Revista Diálogos Estruturantes', 'Ler as edições'),
        ('Podcast', 'Episódios com especialistas e lideranças dos setores.', f'{PORTAL}/podcast/', 'podcast.jpg', 'Gravação de episódio do podcast Diálogos Estruturantes em estúdio', 'Ouvir os episódios'),
        ('Radar Diálogos', 'A newsletter do Portal, com o resumo de todos os setores.', f'{PORTAL}/newsletter/', 'documento.jpg', '', 'Assinar o Radar'),
        ('Portal', 'Matérias, coberturas e análises sobre os setores estruturantes.', f'{PORTAL}/', 'cidade.jpg', '', 'Ir para o Portal'),
    ]
    return '<div class="canais">' + ''.join(
        f'<a class="canal" href="{u}" rel="noopener" data-ev="outbound_dialogos"><div class="img"><img src="{b}assets/img/{f}" alt="{esc(al)}" loading="lazy"></div><h3>{n}</h3><p>{t}</p><span class="mais">{c}</span></a>'
        for n, t, u, f, al, c in canais) + '</div>'


def bloco_portal():
    return (f'<div class="portal-ultimas"><h3>Mais recentes no Portal</h3><ul class="portal-lista" data-portal-ultimas>'
            f'<li><a href="{PORTAL}/">Carregando as matérias mais recentes do Portal…<small>dialogosestruturantes.com.br</small></a></li></ul></div>')


def select(nome, rotulo, opcoes, obrig=True):
    req = ' required' if obrig else ''
    return f'<label>{rotulo}<select name="{nome}"{req}><option value="">Escolha uma opção</option>' + ''.join(f'<option>{o}</option>' for o in opcoes) + '</select></label>'


CONSENT = 'Concordo em receber comunicações do IDEDIS e com o uso dos meus dados conforme a política de privacidade. Posso cancelar quando quiser.'


def form_lead(id_, titulo, apoio, botao, ev, extra_campos='', pendente_txt=''):
    """Formulário de captação (base no RD Station): nome, e-mail, WhatsApp, empresa, cargo e setor."""
    return f'''<form class="form destaque" data-form="{id_}" data-ev="{ev}" novalidate>
  <h2 style="font-size:24px">{titulo}</h2>
  <p class="apoio">{apoio}</p>
  {extra_campos}
  <label>Nome<input name="nome" autocomplete="name" required></label>
  <div class="linha2"><label>E-mail<input name="email" type="email" autocomplete="email" required></label><label>WhatsApp<input name="whatsapp" type="tel" autocomplete="tel" inputmode="tel"></label></div>
  <div class="linha2"><label>Empresa<input name="empresa" autocomplete="organization"></label><label>Cargo<input name="cargo" autocomplete="organization-title"></label></div>
  {select('setor', 'Setor em que atua', OPCOES_SETOR)}
  <label class="consent"><input type="checkbox" required> {CONSENT}</label>
  <button class="bt verde largo" type="submit">{botao}</button>
  <p class="form-msg" role="status" hidden></p>
  {pendente_txt}
</form>'''


def form_contato(id_, tipos, ev, extra=''):
    return f'''<form class="form" data-form="{id_}" data-ev="{ev}" novalidate>
  {select('tipo', 'Assunto', tipos)}
  <div class="linha2"><label>Nome<input name="nome" autocomplete="name" required></label><label>E-mail<input name="email" type="email" autocomplete="email" required></label></div>
  {extra}
  <label>Mensagem<textarea name="mensagem" required></textarea></label>
  <label class="consent"><input type="checkbox" required> Concordo com o uso dos meus dados para o Instituto responder a este contato, conforme a política de privacidade.</label>
  <div><button class="bt" type="submit">Enviar mensagem</button></div>
  <p class="form-msg" role="status" hidden></p>
</form>'''


PEND_RD = pend('integração do formulário com o RD Station (conversão por material/curso, tags de setor) e eventos de conversão no GTM.')


# ================================================================== HOME
def home():
    b = ''
    frentes = ''.join(
        f'<a class="cartao" href="{u if u.startswith("http") else b + u}"{" data-ev=\"outbound_dialogos\"" if u.startswith("http") else ""}>{ic(i, c)}<h3>{n}</h3><p>{t}</p>'
        + (f'<div class="etiquetas"><span class="etq status">{st}</span></div>' if st else '') + '<span class="mais">Saiba mais</span></a>'
        for n, t, u, c, i, st in FRENTES)
    corpo = f'''
<section class="hero">
  <div class="cx">
    <div>
      <h1>Conhecimento, diálogo e integração para o desenvolvimento do Brasil.</h1>
      <p class="intro">O IDEDIS aproxima pesquisa aplicada, formação e articulação institucional para compreender questões que impactam os setores estruturantes.</p>
      <div class="acoes"><a class="bt" href="conhecimento/">Explore o conhecimento</a><a class="bt sec" href="instituto/">Conheça o Instituto</a></div>
    </div>
    <div class="mosaico">
      <figure class="m-foto"><img src="assets/img/premio-telao.jpg" alt="Palco do II Prêmio Melhores do Ano Diálogos Estruturantes com a marca do IDEDIS no telão" width="1600" height="1067"></figure>
      <div class="m-roxo" aria-hidden="true"></div>
      <div class="m-azul" aria-hidden="true"></div>
      <p class="m-marinho">Apresentação do Instituto no II Prêmio Melhores do Ano, 11/12/2026</p>
      <div class="m-laranja" aria-hidden="true"></div>
      <div class="m-verde" aria-hidden="true"></div>
    </div>
  </div>
</section>

<section class="secao papel">
  <div class="cx dupla">
    <div>
      <h2>O que é o IDEDIS</h2>
      <p class="intro">{QUEM_SOMOS}</p>
      <p>{ORIGEM}</p>
      <div class="acoes"><a class="bt sec" href="instituto/">Conheça nossa atuação</a></div>
    </div>
    <div>{video_bloco()}{pend('arquivo do vídeo de apresentação (MP4) ou link do YouTube.')}</div>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Conhecimento para compreender decisões</h2><p class="intro">Guias e glossário gratuitos para entender como normas, pesquisas e setores se relacionam.</p></div><a class="link-seta" href="conhecimento/">Acesse a Biblioteca</a></div>
    <div class="mats">{''.join(mat_card(m, b) for m in MATERIAIS)}</div>
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <div class="topo-secao"><div><h2>Setores que se conectam</h2><p class="intro">Logística e integração setorial articulam as atividades dos setores estruturantes.</p></div></div>
    <div class="setores">{''.join(setor_card(s, b) for s in SETORES)}<a class="setor-mais" href="areas/"><b>Infraestrutura, produção e integração</b><span>Ver todas as áreas</span></a></div>
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <div class="topo-secao"><div><h2>Da escuta à aplicação</h2><p class="intro">O ciclo de trabalho proposto pelo Instituto parte da escuta dos setores e chega ao acompanhamento dos resultados.</p></div><a class="link-seta" href="pesquisa/">Conheça a pesquisa</a></div>
    <div style="margin-top:44px">{trilha_ciclo()}</div>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Nossas frentes de atuação</h2><p class="intro">Seis frentes que se complementam, da pesquisa à difusão do conhecimento.</p></div></div>
    <div class="frentes">{frentes}</div>
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <div class="topo-secao"><div><h2>Cursos do Instituto</h2><p class="intro">Formação para compreender questões concretas dos setores estruturantes.</p></div></div>
    <div class="grade g2">
      <a class="curso-tipo gratis" href="cursos/gratuitos/"><span class="etq">Gratuito</span><h3>Minicursos online</h3><p>Aprofunde questões concretas dos setores, online e sem custo.</p><span class="mais">Fazer minha pré-inscrição</span></a>
      <a class="curso-tipo pago" href="cursos/pagos/"><span class="etq">Capacitação</span><h3>Cursos de capacitação e extensão</h3><p>Formação profissional para quem atua nos setores estruturantes.</p><span class="mais">Entrar na lista de interesse</span></a>
    </div>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Conhecimento que circula</h2><p class="intro">A Revista Diálogos Estruturantes, os podcasts, o Radar Diálogos e o Portal são instrumentos de difusão do trabalho do Instituto.</p></div><a class="link-seta" href="{PORTAL}/" data-ev="outbound_dialogos">Ir para o Portal</a></div>
    {canais_html(b)}
    {bloco_portal()}
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <p class="citacao">A produção de conhecimento se fortalece com a troca entre setores, instituições e pessoas.</p>
    <div class="acoes"><a class="bt" href="parcerias/" data-ev="partnership_interest">Seja parceiro do Instituto</a><a class="bt sec" href="contato/">Fale com o Instituto</a></div>
  </div>
</section>'''
    pagina('', 'IDEDIS | Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial',
           'Pesquisa aplicada, formação e articulação institucional para compreender questões que impactam os setores estruturantes do Brasil.', corpo, indice_extra='inicio home')


# ================================================================== O INSTITUTO
def instituto():
    b = '../'
    valores = ['Rigor técnico', 'Independência intelectual', 'Pluralidade', 'Transparência', 'Diálogo', 'Respeito à ciência', 'Compromisso com o Brasil', 'Atenção à realidade de empresas e trabalhadores']
    principios = [
        ('balanca', 'azul', 'Respeito à independência da imprensa, da academia, de entidades representativas e do poder público.'),
        ('escudo', 'marinho', 'Sem posição partidária e sem representar interesses automaticamente.'),
        ('fonte', 'verde', 'Fontes, período, unidades, limites e autoria informados em cada publicação.'),
        ('moeda', 'roxo', 'Financiamento e conflito de interesse explicitados quando aplicável.'),
        ('olho', 'azul', 'Mantenedores e patrocinadores com condições transparentes, sem controle sobre conclusões.'),
    ]
    corpo = cab(b, [('O Instituto', None)], 'O Instituto', QUEM_SOMOS, f'{b}assets/img/premio-homenageados.jpg', 'Homenageados no palco do II Prêmio Melhores do Ano', 'b') + f'''
<section class="secao">
  <div class="cx dupla">
    <div>
      <h2>Por que o Instituto existe</h2>
      <p class="intro">Uma norma não termina quando é publicada. Ela passa a fazer parte das escolhas de empresas, profissionais, instituições e sociedade. Compreender essa relação está na origem da proposta do IDEDIS.</p>
      <p>{ORIGEM}</p>
      <p>Questões econômicas e setoriais complexas exigem interlocução, evidências e compreensão das consequências concretas das normas e das políticas.</p>
    </div>
    {video_bloco('O Instituto em poucos minutos', 'Vídeo de apresentação')}
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <div class="bento">
      <div class="b-proposito"><h3>Propósito</h3><p>Conectar conhecimento, experiência e instituições para aprimorar setores estratégicos e qualificar decisões que afetam o desenvolvimento brasileiro.</p></div>
      <div class="b-foto"><img src="{b}assets/img/premio-telao-vertical.jpg" alt="Palco do II Prêmio com a marca do IDEDIS no telão" loading="lazy"></div>
      <div class="b-missao"><h3>Missão</h3><p>Produzir, integrar e disseminar conhecimento aplicado; estudar problemas, sua trajetória e realidade presente, avaliar alternativas e contribuir para o aperfeiçoamento de normas e políticas públicas.</p></div>
      <div class="b-atuacao"><h3>Atuação</h3><p>Pesquisa aplicada, formação, articulação institucional e disseminação de conhecimento sobre setores estruturantes.</p></div>
      <div class="b-abrang"><h3>Abrangência</h3><p>Nacional, com perspectivas de atuação regional e cooperação internacional de mão dupla.</p></div>
      <div class="b-posic"><h3>Posicionamento</h3><p>Instituição técnica, independente, plural e conectada à realidade dos setores, parceira da academia, imprensa, entidades, empresas e poder público.</p></div>
    </div>
    <h2 style="margin-top:64px">Valores</h2>
    <ul class="valores">{''.join(f'<li>{v}</li>' for v in valores)}</ul>
  </div>
</section>

<section class="secao escura" id="ciclo">
  <div class="cx">
    <h2>Ciclo de atuação</h2>
    <p class="intro">O trabalho proposto pelo Instituto segue sete etapas, da escuta dos setores ao acompanhamento dos resultados.</p>
    <div style="margin-top:44px">{trilha_ciclo()}</div>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Independência</h2><p class="intro">Os princípios que orientam o trabalho e as publicações do Instituto.</p></div></div>
    <div class="principios">{''.join(f'<div class="cartao">{ic(i, c)}<p>{t}</p></div>' for i, c, t in principios)}</div>
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <blockquote style="margin:0">
      <p class="citacao">“O Instituto nasce como um centro de pesquisa, conhecimento, formação e articulação institucional dedicado aos temas que impactam o desenvolvimento do Brasil.”</p>
      <p class="citacao-autor">Apresentação do Instituto no II Prêmio Melhores do Ano Diálogos Estruturantes, 11/12/2026.</p>
    </blockquote>
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <h2>Equipe e governança</h2>
    {pend('equipe, coordenação acadêmica, governança e dados cadastrais (natureza jurídica e CNPJ). Publicar somente com informações validadas e fotos aprovadas.')}
    <div class="acoes"><a class="bt" href="{b}contato/">Fale com o Instituto</a></div>
  </div>
</section>'''
    pagina('instituto', 'O Instituto', 'Quem é o IDEDIS: origem, propósito, missão, valores, ciclo de atuação e princípios de independência.', corpo, 'instituto', 'institucional', 'quem somos missao valores proposito origem menndel independencia')


# ================================================================== ÁREAS
def areas():
    b = '../'
    cards = ''
    for slug, nome, perg, rec, foto, alt, cat in SETORES:
        img = f'<div class="img"><img src="{b}assets/img/{foto}" alt="{esc(alt)}" loading="lazy"></div>' if foto else f'<div class="img cor">{ic("aviao", tam="solto")}</div>'
        rec_h = f'<p class="rec">{rec}</p>' if rec else ''
        link = f'<a class="link-seta" href="{PORTAL}/category/{cat}/" rel="noopener" data-ev="outbound_dialogos">Matérias no Portal</a>' if cat else '<span class="espaco"></span>'
        ex = pend('agenda específica a validar.') if slug == 'telecomunicacoes' else ''
        ex += pend('foto profissional do setor.') if not foto else ''
        cards += f'<article class="area" id="{slug}">{img}<div class="corpo"><h2>{nome}</h2><p class="perg">{perg}</p>{rec_h}{ex}{link}</div></article>'
    corpo = cab(b, [('Áreas de atuação', None)], 'Áreas de atuação',
                'Infraestrutura, rodovias, ferrovias, portos, aeroportos, agronegócio e telecomunicações. Logística e integração setorial articulam essas atividades.',
                f'{b}assets/img/ponte.jpg', 'Ponte estaiada iluminada ao anoitecer', 'c') + f'''
<section class="secao">
  <div class="cx">
    <div class="areas">{cards}<a class="setor-mais" href="{b}parcerias/" data-ev="partnership_interest"><b>Tem uma questão do seu setor para estudar?</b><span>Proponha uma cooperação</span></a></div>
  </div>
</section>
'''
    pagina('areas', 'Áreas de atuação', 'Setores estruturantes em que o IDEDIS atua: agronegócio, infraestrutura, rodovias, ferrovias, portos, aeroportos e telecomunicações.', corpo, 'areas', 'setorial', ' '.join(s[1] for s in SETORES))


# ================================================================== PESQUISA
def pesquisa():
    b = '../'
    linhas = ''.join(f'<div class="linha prio"><small>Linha prioritária</small><b>{n}</b></div>' for n in ['Tributário', 'Regulatório', 'Economia'])
    linhas += ''.join(f'<div class="linha comp"><small>Linha de pesquisa</small><b>{n}</b></div>' for n in ['Trabalhista', 'Ambiental'])
    linhas += f'<div class="linha aed"><b>Análise econômica do Direito</b><p>{AED}</p></div>'
    ficha = [('Metodologia', 'verde', '72%'), ('Recorte', '', '55%'), ('Resumo e achados', '', '88%'), ('Limites', 'roxo', '64%'), ('Autoria', '', '46%'), ('Fontes', 'verde', '78%'), ('Financiador', 'roxo', '52%'), ('Conflitos de interesse', '', '40%')]
    corpo = cab(b, [('Pesquisa', None)], 'Pesquisa', 'Investigações sobre problemas reais, estudos aplicados e científicos, notas e diagnósticos técnicos.',
                f'{b}assets/img/pesquisa.jpg', 'Mãos sobre relatórios com gráficos') + f'''
<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Linhas de pesquisa</h2><p class="intro">Cinco linhas de pesquisa e uma perspectiva que atravessa todas elas.</p></div></div>
    <div class="linhas">{linhas}</div>
    {pend('pergunta de abertura de cada linha e sua relação com os setores.')}
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <h2>Como o Instituto trabalha</h2>
    <p class="intro">Da escuta dos setores ao acompanhamento dos resultados.</p>
    <div style="margin-top:44px">{trilha_ciclo()}</div>
  </div>
</section>

<section class="secao papel">
  <div class="cx dupla">
    <div>
      <h2>Toda publicação mostra como foi feita</h2>
      <p class="intro">Cada estudo traz uma ficha com metodologia, recorte, achados, limites, autoria, fontes e, quando houver, financiador e conflitos de interesse.</p>
      <p>Estudos encomendados informam quem encomendou ou financiou. Quem encomenda não controla as conclusões. As publicações do Instituto não exibem anúncios.</p>
    </div>
    <div class="doc-ficha" aria-label="Ilustração da ficha de uma publicação">
      <div class="topo">{ic('fonte', 'azul')}<div><b>Ficha da publicação</b><small>Modelo de informações de cada estudo</small></div></div>
      <dl>{''.join(f'<dt>{n}</dt><dd class="{c}" style="--w:{w}"><i></i></dd>' for n, c, w in ficha)}</dl>
    </div>
  </div>
</section>

<section class="secao">
  <div class="cx dupla">
    <div>
      <h2>Estudos e publicações</h2>
      <p class="intro">Ainda não há estudos publicados pelo Instituto. Tem uma questão do seu setor que merece ser estudada?</p>
      <div class="acoes"><a class="bt" href="{b}parcerias/" data-ev="partnership_interest">Proponha um estudo</a><a class="bt sec" href="{b}conhecimento/">Acesse a Biblioteca</a></div>
      {pend('quando houver estudo próprio ou em cooperação, autorizado, ele entra aqui com a ficha completa. Não usar cartões de estudos simulados.')}
    </div>
    {org(f'{b}assets/img/predio.jpg', "Edifício institucional com espelho d'água", 'c')}
  </div>
</section>'''
    pagina('pesquisa', 'Pesquisa', 'Linhas de pesquisa do IDEDIS, análise econômica do Direito, metodologia e princípios de publicação.', corpo, 'pesquisa', 'pesquisa', 'tributario regulatorio economia trabalhista ambiental analise economica do direito estudos')


# ================================================================== BIBLIOTECA
def conhecimento():
    b = '../'
    chips = '<button class="chip" type="button" data-valor="" aria-pressed="true">Todos</button>' + ''.join(
        f'<button class="chip" type="button" data-valor="{k}" aria-pressed="false">{n}</button>' for k, n in [('guia', 'Guias'), ('glossario', 'Glossário'), ('formulario', 'Formulários')])
    corpo = cab(b, [('Biblioteca de Conhecimento', None)], 'Biblioteca de Conhecimento',
                'Guias, glossário e materiais gratuitos para entender como normas, pesquisas e setores se relacionam.',
                f'{b}assets/img/documento.jpg', 'Mãos segurando documento impresso', 'b') + f'''
<section class="secao">
  <div class="cx">
    <div class="filtros" data-filtro="tipo" role="group" aria-label="Filtrar por formato"><span>Formato:</span>{chips}</div>
    <div class="mats">{''.join(mat_card(m, b) for m in MATERIAIS)}</div>
    <p class="sem-resultado" id="sem-resultado" hidden>Nenhum material com esse filtro. Escolha “Todos” para ver a Biblioteca completa.</p>
    {pend('PDFs aprovados. Classificar cada material por setor e linha de pesquisa para ativar esses filtros.')}
  </div>
</section>
<section class="secao papel">
  <div class="cx dupla" style="align-items:start">
    <div>
      <h2>Receba os próximos materiais</h2>
      <p class="intro">Cadastre-se para receber os novos guias e materiais do Instituto assim que forem publicados.</p>
      <div class="beneficios">
        <div class="beneficio">{ic('livro', 'verde')}<p>Guias e glossários gratuitos</p></div>
        <div class="beneficio">{ic('sino', 'roxo')}<p>Aviso de novos materiais</p></div>
        <div class="beneficio">{ic('alvo', 'azul')}<p>Conteúdo do seu setor</p></div>
      </div>
    </div>
    {form_lead('novos-materiais', 'Quero receber os materiais', 'Leva menos de um minuto.', 'Cadastrar', 'generate_lead', pendente_txt=PEND_RD)}
  </div>
</section>'''
    pagina('conhecimento', 'Biblioteca de Conhecimento', 'Materiais gratuitos do IDEDIS: guias e glossário para entender normas, pesquisas e setores estruturantes.', corpo, 'conhecimento', 'biblioteca', 'materiais guias glossario pdf download')
    for m in MATERIAIS:
        mat_pagina(m)


def mat_pagina(m):
    b = '../../'
    fontes = ''
    if m['fontes']:
        fontes = '<h2 style="margin-top:40px">Fontes citadas</h2><ul class="lista-check">' + ''.join(f'<li>{f}</li>' for f in m['fontes']) + '</ul>' + pend('links para os documentos originais.')
    extra = ''
    if m['slug'] == 'glossario':
        extra = '<h2 style="margin-top:40px">Verbetes</h2><div class="verbetes">' + ''.join(
            f'<div class="verbete"><h3>{v}</h3><p>Verbete em revisão.</p></div>' for v in VERBETES) + '</div>' + pend(
            'texto de cada verbete (pergunta, definição simples, exemplo, situação brasileira com fonte, aplicação e síntese), a partir do glossário aprovado.')
    outros = ''.join(mat_card(o, b) for o in MATERIAIS if o['slug'] != m['slug'])
    corpo = f'''
<section class="pg-cab"><div class="cx"><div>
  <p class="trilha"><a href="{b}">Início</a> / <a href="{b}conhecimento/">Biblioteca</a> / {m['titulo']}</p>
  <div class="etiquetas" style="margin-bottom:14px"><span class="etq tipo">{m['tipo']}</span><span class="etq">Gratuito</span></div>
  <h1>{m['titulo']}</h1><p class="intro">{m['resumo']}</p>
  <div class="acoes"><a class="bt verde" href="#receber">Quero receber o material</a></div></div>
  {org(f"{b}assets/img/{m['foto']}", '', 'b')}</div></section>
<section class="secao"><div class="cx mat-layout">
  <article class="leitura">
    <h2>O que você encontra</h2>
    <ul class="lista-check">{''.join(f'<li>{e}</li>' for e in m['encontra'])}</ul>
    {pend('prévia web do material (introdução, exemplos, aplicação e limites), a partir do PDF revisado.')}
    {extra}
    {fontes}
  </article>
  <aside class="mat-lado" id="receber">
    {form_lead('material-' + m['slug'], 'Receba o material', f"{m['pdf']}, gratuito. Preencha para receber.", 'Quero receber o material', 'download_material', pendente_txt=pend('entrega do PDF (download na tela e por e-mail) após aprovação do arquivo; integração com o RD Station.'))}
  </aside>
</div></section>
<section class="secao papel"><div class="cx">
  <div class="topo-secao"><div><h2>Outros materiais</h2></div><a class="link-seta" href="{b}conhecimento/">Ver a Biblioteca</a></div>
  <div class="mats">{outros}</div>
</div></section>'''
    pagina(f"conhecimento/{m['slug']}", m['titulo'], m['resumo'], corpo, 'conhecimento', 'material', ' '.join(m['encontra']) + (' ' + ' '.join(VERBETES) if m['slug'] == 'glossario' else ''))


# ================================================================== CURSOS
def cursos():
    b = '../'
    corpo = cab(b, [('Cursos', None)], 'Cursos', 'Formação para compreender questões concretas dos setores estruturantes, em minicursos online gratuitos e cursos de capacitação.',
                f'{b}assets/img/engenheira.jpg', 'Profissional com capacete analisando planta em obra', '',
                '<div class="acoes"><a class="bt verde" href="#pre-inscricao">Fazer minha pré-inscrição</a></div>') + f'''
<section class="secao">
  <div class="cx">
    <div class="grade g2">
      <a class="curso-tipo gratis" href="{b}cursos/gratuitos/"><span class="etq">Gratuito</span><h2>Minicursos online</h2><p>Acesso à formação e aprofundamento de questões concretas, online e sem custo.</p><span class="mais">Ver cursos gratuitos</span></a>
      <a class="curso-tipo pago" href="{b}cursos/pagos/"><span class="etq">Capacitação</span><h2>Cursos de capacitação e extensão</h2><p>Formação profissional e programas de extensão para quem atua nos setores estruturantes.</p><span class="mais">Ver cursos pagos</span></a>
    </div>
  </div>
</section>
<section class="secao papel" id="pre-inscricao">
  <div class="cx dupla" style="align-items:start">
    <div>
      <h2>Receba em primeira mão a abertura das inscrições</h2>
      <p class="intro">As inscrições ainda não estão abertas. Faça sua pré-inscrição e seja avisado assim que abrirem.</p>
      <div class="beneficios">
        <div class="beneficio">{ic('sino', 'verde')}<p>Aviso de abertura das inscrições</p></div>
        <div class="beneficio">{ic('curso', 'roxo')}<p>Temas, professores e datas assim que forem definidos</p></div>
        <div class="beneficio">{ic('alvo', 'azul')}<p>Cursos ligados ao seu setor</p></div>
      </div>
      {pend('temas, professores, datas, plataforma e número de vagas de cada curso. Não indicar certificado, gravação ou vagas sem confirmação.')}
    </div>
    {form_lead('pre-inscricao-cursos', 'Pré-inscrição', 'Escolha o tipo de curso que interessa a você.', 'Quero fazer minha pré-inscrição', 'generate_lead', select('tipo_curso', 'Tipo de curso', ['Cursos gratuitos', 'Cursos pagos', 'Os dois']), PEND_RD)}
  </div>
</section>'''
    pagina('cursos', 'Cursos', 'Cursos gratuitos e pagos do IDEDIS: minicursos online e cursos de capacitação e extensão.', corpo, 'cursos', 'cursos', 'cursos minicursos capacitacao extensao gratuito pago inscricao')

    for rota, tipo, cls, etq, h1, intro, foto, alt, botao, ben in [
        ('cursos/gratuitos', 'Cursos gratuitos', 'gratis', 'Gratuito', 'Cursos gratuitos', 'Minicursos online para aprofundar questões concretas dos setores estruturantes, sem custo.',
         'profissional.jpg', 'Profissional com capacete e colete de segurança', 'Quero fazer minha pré-inscrição',
         [('tela', 'verde', 'Online'), ('curso', 'roxo', 'Sem custo'), ('sino', 'azul', 'Aviso de abertura das inscrições')]),
        ('cursos/pagos', 'Cursos pagos', 'pago', 'Capacitação', 'Cursos de capacitação e extensão', 'Formação profissional e programas de extensão para quem atua nos setores estruturantes.',
         'predios.jpg', 'Edifícios corporativos vistos de baixo', 'Quero entrar na lista de interesse',
         [('empresa', 'roxo', 'Para profissionais dos setores'), ('curso', 'verde', 'Capacitação e extensão'), ('sino', 'azul', 'Aviso de abertura das inscrições')]),
    ]:
        bb = '../../'
        corpo = cab(bb, [('Cursos', f'{bb}cursos/'), (tipo, None)], h1, intro, f'{bb}assets/img/{foto}', alt, 'b',
                    f'<div class="acoes"><a class="bt verde" href="#inscricao">{botao}</a></div>') + f'''
<section class="secao">
  <div class="cx dupla" style="align-items:start" id="inscricao">
    <div>
      <span class="etq" style="background:var(--{'verde' if cls == 'gratis' else 'roxo'});color:#fff">{etq}</span>
      <h2 style="margin-top:14px">Próximas turmas</h2>
      <p class="intro">No momento, não há turmas com inscrições abertas. Deixe seus dados e avisamos você assim que abrirem.</p>
      <div class="beneficios">{''.join(f'<div class="beneficio">{ic(i, c)}<p>{t}</p></div>' for i, c, t in ben)}</div>
      {pend('cada curso entra aqui com tema, programa, público, modalidade, carga horária, datas, professores autorizados, valor ou condição e inscrição oficial.')}
    </div>
    {form_lead('lista-' + cls, 'Pré-inscrição' if cls == 'gratis' else 'Lista de interesse', 'Preencha e receba o aviso de abertura.', botao, 'generate_lead', '', PEND_RD)}
  </div>
</section>'''
        pagina(rota, tipo, intro, corpo, 'cursos', 'cursos', tipo.lower())


# ================================================================== EVENTOS
def eventos():
    b = '../'
    formatos = [('Caravanas', 'Encontros pelo Brasil, em parceria com entidades de classe, empresas e universidades, como porta de entrada para escuta e pesquisa regional.', 'globo', 'verde'),
                ('Mesas Diálogos', 'Encontros para apresentar e debater pesquisas e teses do Instituto com os setores.', 'pessoas', 'roxo'),
                ('Premiação', 'Reconhecimento de lideranças e iniciativas relevantes e encontro entre pessoas e instituições.', 'evento', 'azul')]
    corpo = cab(b, [('Eventos', None)], 'Eventos', 'Caravanas, Mesas Diálogos, premiações e outros encontros que aproximam setores, instituições e pessoas.',
                f'{b}assets/img/premio-telao.jpg', 'Palco do II Prêmio com a marca do IDEDIS no telão', 'c') + f'''
<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Formatos</h2><p class="intro">No momento, não há eventos com inscrições abertas.</p></div></div>
    <div class="grade g3">{''.join(f'<div class="cartao">{ic(i, c)}<h3>{n}</h3><p>{t}</p></div>' for n, t, i, c in formatos)}</div>
    {pend('lançamento oficial do Instituto (data e formato a confirmar). O coquetel é fechado: divulgar o lançamento, sem convite aberto ou inscrição pública.')}
  </div>
</section>
<section class="secao papel">
  <div class="cx">
    <div class="etiquetas" style="margin-bottom:12px"><span class="etq status">Realizado</span></div>
    <h2>II Prêmio Melhores do Ano Diálogos Estruturantes</h2>
    <p class="intro">Em 11 de dezembro de 2026, durante a premiação, o Instituto foi apresentado ao público.</p>
    <div class="fotos-evento" style="margin-top:32px">
      {org(f'{b}assets/img/premio-homenageados.jpg', 'Homenageados reunidos no palco do II Prêmio')}
      {org(f'{b}assets/img/premio-telao-vertical.jpg', 'Palco do II Prêmio com a marca do IDEDIS no telão', 'limpo')}
    </div>
    {pend('local do evento, créditos das fotos e link para a cobertura no Portal.')}
  </div>
</section>
<section class="secao escura">
  <div class="cx">
    <blockquote style="margin:0"><p class="citacao">“É uma oportunidade de reconhecer lideranças e iniciativas relevantes e promover o encontro entre pessoas e instituições que ajudam a construir o país.”</p>
    <p class="citacao-autor">Apresentação do Instituto no II Prêmio, 11/12/2026.</p></blockquote>
    <div class="acoes"><a class="bt" href="{b}parcerias/" data-ev="partnership_interest">Leve um evento para sua entidade</a></div>
  </div>
</section>'''
    pagina('eventos', 'Eventos', 'Agenda e registros dos encontros do IDEDIS: Caravanas, Mesas Diálogos e premiações.', corpo, 'eventos', 'evento', 'caravanas mesas dialogos premio premiacao agenda lancamento')


# ================================================================== PARCERIAS
def parcerias():
    b = '../'
    caminhos = [
        ('Entidades e empresas', 'Pesquisas, eventos, formação e troca de conhecimento com entidades de classe e empresas dos setores estruturantes.', 'empresa', 'verde'),
        ('Universidades e pesquisadores', 'Cooperação acadêmica, interlocução com especialistas e participação em pesquisas e formação.', 'curso', 'roxo'),
        ('Poder público', 'Cooperação técnica com órgãos públicos, sem vínculo partidário.', 'predio', 'azul'),
        ('Cooperação internacional', 'Cooperação de mão dupla para compartilhar conhecimento e desenvolver novas iniciativas.', 'globo', 'marinho'),
    ]
    corpo = cab(b, [('Parcerias', None)], 'Parcerias', 'Converse com o Instituto sobre possibilidades de cooperação em pesquisas, estudos técnicos, capacitação profissional e eventos.',
                f'{b}assets/img/cidade.jpg', 'Vista aérea de cidade com rodovias e área industrial', 'b',
                '<div class="acoes"><a class="bt verde" href="#conversar" data-ev="partnership_interest">Quero conversar sobre uma parceria</a></div>') + f'''
<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Caminhos de cooperação</h2><p class="intro">O Instituto atua em parceria com entidades de classe, empresas, universidades e poder público.</p></div></div>
    <div class="grade g4">{''.join(f'<div class="cartao">{ic(i, c)}<h3>{n}</h3><p>{t}</p></div>' for n, t, i, c in caminhos)}</div>
    <p style="margin-top:24px;color:var(--suave)">Os convênios são apresentados aqui depois de assinados, com o objeto e o papel de cada parte.</p>
    {pend('convênios formalizados, após assinatura e aprovação das assessorias dos parceiros.')}
  </div>
</section>
<section class="secao escura" id="mantenedores">
  <div class="cx dupla">
    <div>
      <h2>Seja mantenedor</h2>
      <p class="intro">O apoio recorrente de empresas e entidades sustenta as atividades do Instituto e o acesso ao conhecimento.</p>
      <div class="beneficios">
        <div class="beneficio">{ic('olho', 'verde')}<p>Condições transparentes</p></div>
        <div class="beneficio">{ic('escudo', 'roxo')}<p>Independência preservada: quem apoia não controla conclusões</p></div>
        <div class="beneficio">{ic('pessoas', 'azul')}<p>Interlocução direta com o Instituto</p></div>
      </div>
      <div class="acoes"><a class="bt" href="#conversar" data-ev="partnership_interest">Quero ser mantenedor</a></div>
    </div>
    {org(f'{b}assets/img/predios.jpg', 'Edifícios corporativos vistos de baixo', 'c')}
  </div>
</section>
<section class="secao papel" id="conversar">
  <div class="cx dupla" style="align-items:start">
    <div>
      <h2>Vamos conversar</h2>
      <p class="intro">Conte qual é o seu interesse. A mensagem é encaminhada à área responsável.</p>
      {pend('condições e contrapartidas para mantenedores, aprovadas. Não publicar cotas, valores ou selo antes disso.')}
    </div>
    {form_contato('parcerias', ['Entidade ou empresa', 'Universidade ou pesquisa', 'Poder público', 'Cooperação internacional', 'Mantenedor'], 'partnership_interest', '<label>Organização<input name="organizacao" autocomplete="organization" required></label>')}
  </div>
</section>'''
    pagina('parcerias', 'Parcerias', 'Parcerias do IDEDIS com entidades, empresas, universidades, poder público e mantenedores.', corpo, 'parcerias', 'institucional', 'parcerias convenios mantenedores cooperacao apoio articulacao')


# ================================================================== IMPRENSA
def imprensa():
    b = '../'
    extra = '''<div class="linha2"><label>Veículo<input name="veiculo" required></label><label>Prazo <small>(opcional)</small><input name="prazo"></label></div>'''
    corpo = cab(b, [('Imprensa', None)], 'Imprensa',
                'Queremos construir uma relação de parceria permanente com jornalistas e veículos de comunicação, colocando à sua disposição pesquisas, dados, análises e especialistas.',
                f'{b}assets/img/estudio.jpg', 'Estúdio de televisão com câmeras e mesa de corte', 'c') + f'''
<section class="secao">
  <div class="cx grade g3">
    <div class="cartao">{ic('livro', 'verde')}<h3>Kit de marca</h3><p>Logos oficiais do IDEDIS em alta resolução, nas versões colorida, branca e monocromática.</p><a class="bt sec" href="{b}assets/kit-marca-idedis.zip" download data-ev="download_material" style="align-self:flex-start;margin-top:8px">Baixar o kit</a></div>
    <div class="cartao">{ic('fonte', 'azul')}<h3>Sobre o Instituto</h3><p>{QUEM_SOMOS}</p></div>
    <div class="cartao">{ic('pesquisa', 'roxo')}<h3>Materiais de referência</h3><p>Guias e glossário da Biblioteca de Conhecimento para contextualizar reportagens.</p><a class="link-seta" href="{b}conhecimento/" style="align-self:flex-start;margin-top:auto">Ver a Biblioteca</a></div>
  </div>
  <div class="cx">{pend('releases aprovados, porta-vozes e especialistas autorizados, menções reais na imprensa (com link ao veículo) e contato de imprensa responsável.')}</div>
</section>
<section class="secao papel">
  <div class="cx dupla" style="align-items:start">
    <div><h2>Solicitação de pauta</h2><p class="intro">Envie sua pauta e o tipo de apoio de que precisa: dados, estudos ou especialistas.</p><p>A imprensa mantém sua autonomia. O Instituto responde conforme a disponibilidade de cada pedido.</p></div>
    {form_contato('imprensa', ['Dados', 'Estudo', 'Especialista'], 'press_request', extra)}
  </div>
</section>'''
    pagina('imprensa', 'Imprensa', 'Sala de imprensa do IDEDIS: kit de marca, informações sobre o Instituto e solicitação de pauta.', corpo, None, 'imprensa', 'jornalistas pauta kit de marca logo release')


# ================================================================== DIÁLOGOS ESTRUTURANTES
def dialogos():
    b = '../'
    corpo = cab(b, [('Revista, podcast e Radar', None)], 'Diálogos Estruturantes',
                'A Revista Diálogos Estruturantes, os podcasts e o portal são instrumentos de difusão do trabalho do Instituto.',
                f'{b}assets/img/podcast-estudio.jpg', 'Gravação do podcast Diálogos Estruturantes em estúdio', 'b',
                f'<div class="acoes"><a class="bt" href="{PORTAL}/" data-ev="outbound_dialogos">Ir para o Portal</a></div>') + f'''
<section class="secao">
  <div class="cx">{canais_html(b)}{bloco_portal()}</div>
</section>
<section class="secao papel">
  <div class="cx dupla">
    <div>
      <h2>Revista Diálogos Estruturantes</h2>
      <p class="intro">A 6ª edição, de novembro de 2026, trata do impacto dos conflitos internacionais no desenvolvimento do país.</p>
      <div class="acoes"><a class="bt" href="{PORTAL}/revista/" rel="noopener" data-ev="outbound_dialogos">Ler as edições no Portal</a><a class="bt sec" href="{PORTAL}/newsletter/" rel="noopener" data-ev="outbound_dialogos">Assinar o Radar Diálogos</a></div>
    </div>
    {org(f'{b}assets/img/revista.jpg', 'Capa da 6ª edição da Revista Diálogos Estruturantes', 'c')}
  </div>
</section>'''
    pagina('dialogos-estruturantes', 'Revista, podcast e Radar', 'Revista, podcasts, Radar Diálogos e Portal Diálogos Estruturantes: os canais de difusão do IDEDIS.', corpo, None, 'dialogos', 'revista podcast radar newsletter portal dialogos estruturantes')


# ================================================================== CONTATO E POLÍTICAS
def contato():
    b = '../'
    corpo = cab(b, [('Contato', None)], 'Contato', 'Escolha o assunto e envie sua mensagem. Ela é encaminhada à área responsável.') + f'''
<section class="secao">
  <div class="cx dupla" style="align-items:start">
    {form_contato('contato', ['Geral', 'Pesquisa', 'Cursos', 'Eventos', 'Parcerias', 'Mantenedor', 'Imprensa', 'Sugestão de tema ou pergunta'], 'form_submit_success', '<label>Organização <small>(opcional)</small><input name="organizacao" autocomplete="organization"></label>')}
    <div>
      <h2>Canais oficiais</h2>
      <ul class="lista-check">
        <li>Instagram: <a href="{INSTAGRAM}" rel="noopener">@idedisoficial</a></li>
        <li>Portal: <a href="{PORTAL}/" rel="noopener" data-ev="outbound_dialogos">dialogosestruturantes.com.br</a></li>
      </ul>
      {pend('e-mail institucional do IDEDIS, endereço da página no LinkedIn e destino do formulário (e-mail ou CRM). Não publicar telefone, WhatsApp ou endereço sem confirmação.')}
    </div>
  </div>
</section>'''
    pagina('contato', 'Contato', 'Fale com o IDEDIS: pesquisa, cursos, eventos, parcerias, mantenedores e imprensa.', corpo, None, 'contato', 'fale conosco email instagram')


def politicas():
    b = '../'
    for rota, titulo in [('privacidade', 'Política de privacidade'), ('termos', 'Termos de uso')]:
        corpo = cab(b, [(titulo, None)], titulo, 'Informações institucionais a validar.') + f'<section class="secao"><div class="cx leitura">{pend("texto aprovado pela área jurídica e de privacidade, incluindo cookies e uso dos dados dos formulários.")}</div></section>'
        pagina(rota, titulo, f'{titulo} do site do IDEDIS.', corpo)


if __name__ == '__main__':
    for velho in ('formacao', 'articulacao'):
        shutil.rmtree(os.path.join(SAIDA, velho), ignore_errors=True)
    home(); instituto(); areas(); pesquisa(); conhecimento(); cursos(); eventos(); parcerias(); imprensa(); dialogos(); contato(); politicas()
    with open(os.path.join(SAIDA, 'assets', 'indice.js'), 'w', encoding='utf-8') as f:
        f.write('(function(){var s=document.currentScript.src.replace(/assets\\/indice\\.js.*$/,"");window.IDEDIS_INDICE=' +
                json.dumps(INDICE, ensure_ascii=False) + '.map(function(i){i.u=s+i.u.replace(/^\\//,"");return i;});})();\n')
    print('páginas:', len(INDICE))
