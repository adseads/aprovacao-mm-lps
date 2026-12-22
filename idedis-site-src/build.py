# Gera o protótipo do site do IDEDIS (HTML estático) em ../idedis-site/
# Conteúdo: somente o que está na Ficha de produto e plano do novo site (22/12/2026), no Planejamento
# de redes (17/12/2026), no benchmark (16/12/2026) e no discurso de apresentação (11/12/2026).
# O que falta aparece como "Pendente".
import json, os, html

SAIDA = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'idedis-site')
PORTAL = 'https://dialogosestruturantes.com.br'
DOMINIO = 'https://idedis.com'
INSTAGRAM = 'https://www.instagram.com/idedisoficial/'

MENU = [
    ('instituto', 'O Instituto'),
    ('areas', 'Áreas de atuação'),
    ('pesquisa', 'Pesquisa'),
    ('conhecimento', 'Biblioteca'),
    ('formacao', 'Formação'),
    ('eventos', 'Eventos'),
    ('articulacao', 'Articulação'),
]
SECUNDARIO = [('imprensa', 'Imprensa'), ('dialogos-estruturantes', 'Diálogos Estruturantes'), ('contato', 'Contato')]

INDICE = []  # para a busca


def esc(t):
    return html.escape(t, quote=True)


def pend(txt):
    return f'<p class="pendente"><b>Pendente:</b> {txt}</p>'


def pagina(rota, titulo, descricao, corpo, menu_ativo=None, conteudo=None, indice_extra=''):
    prof = 0 if rota == '' else rota.count('/') + 1
    b = '../' * prof
    url = f'{DOMINIO}/{rota}/' if rota else f'{DOMINIO}/'
    titulo_doc = titulo if rota == '' else f'{titulo} | IDEDIS'
    INDICE.append({'t': titulo, 'd': descricao, 'u': '/' + (rota + '/' if rota else ''), 'k': indice_extra})

    def item(r, nome):
        atual = ' aria-current="page"' if menu_ativo == r else ''
        return f'<a href="{b}{r}/"{atual}>{nome}</a>'

    menu = ''.join(item(r, n) for r, n in MENU)
    movel = ''.join(item(r, n) for r, n in MENU) + '<div class="sub">' + ''.join(item(r, n) for r, n in SECUNDARIO) + '</div>'
    org = ''
    if rota == '':
        org = '<script type="application/ld+json">' + json.dumps({
            '@context': 'https://schema.org', '@type': 'Organization',
            'name': 'Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial',
            'alternateName': 'IDEDIS', 'url': DOMINIO + '/',
            'logo': DOMINIO + '/assets/img/idedis-completa-colorida.png',
            'sameAs': [INSTAGRAM, PORTAL + '/'],
        }, ensure_ascii=False) + '</script>'
    attr_conteudo = f' data-conteudo="{conteudo}"' if conteudo else ''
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
{org}
</head>
<body{attr_conteudo}>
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
    <input id="campo-busca" type="search" autocomplete="off" placeholder="Ex.: portos, glossário, pesquisa">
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
        <ul>
          <li><a href="{b}instituto/">O Instituto</a></li>
          <li><a href="{b}areas/">Áreas de atuação</a></li>
          <li><a href="{b}pesquisa/">Pesquisa</a></li>
          <li><a href="{b}articulacao/">Articulação</a></li>
        </ul>
      </div>
      <div>
        <h2>Conhecimento</h2>
        <ul>
          <li><a href="{b}conhecimento/">Biblioteca de Conhecimento</a></li>
          <li><a href="{b}formacao/">Formação</a></li>
          <li><a href="{b}eventos/">Eventos</a></li>
          <li><a href="{b}dialogos-estruturantes/">Diálogos Estruturantes</a></li>
        </ul>
      </div>
      <div>
        <h2>Fale com o Instituto</h2>
        <ul>
          <li><a href="{b}contato/">Contato</a></li>
          <li><a href="{b}imprensa/">Imprensa</a></li>
          <li><a href="{INSTAGRAM}" rel="noopener">Instagram @idedisoficial</a></li>
          <li><a href="{PORTAL}/" rel="noopener">Portal Diálogos Estruturantes</a></li>
        </ul>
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


def cab(rota_trilha, h1, intro, foto=None, alt='', legenda=''):
    trilha = '<p class="trilha"><a href="' + rota_trilha[0] + '">Início</a>' + ''.join(f' / <a href="{u}">{n}</a>' if u else f' / {n}' for n, u in rota_trilha[1:]) + '</p>'
    fig = ''
    if foto:
        fig = f'<figure><img src="{foto}" alt="{esc(alt)}" width="1600" height="1067"></figure>'
    cls = 'pg-cab' + ('' if foto else ' sem-foto')
    return f'<section class="{cls}"><div class="cx"><div>{trilha}<h1>{h1}</h1><p class="intro">{intro}</p></div>{fig}</div></section>'


# --------------------------------------------------------------- dados (dos documentos)
QUEM_SOMOS = ('O Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial é uma instituição privada, '
              'técnica e multidisciplinar dedicada à pesquisa aplicada, à formação e à articulação institucional. Busca compreender '
              'os desafios dos setores estruturantes e contribuir, com diferentes perspectivas e evidências, para decisões públicas e '
              'privadas mais bem fundamentadas.')
ORIGEM = ('A experiência de Menndel Macedo com tributação, regulação, economia e infraestrutura motivou a aproximação entre o texto '
          'das normas, a pesquisa, a decisão empresarial e a realidade operacional.')
CICLO = ['Ouvir o setor', 'Estudar o problema', 'Compreender a norma', 'Avaliar impactos', 'Propor caminhos', 'Formar profissionais', 'Acompanhar resultados']

SETORES = [
    # slug, nome, pergunta, recortes, foto, alt, categoria no portal
    ('agronegocio', 'Agronegócio', 'Como produção, rendimento, transporte e acesso a mercados se relacionam?', 'Grãos e pecuária.', 'agro-campo.jpg', 'Lavoura ao pôr do sol', 'agro'),
    ('infraestrutura', 'Infraestrutura', 'Como projetos, contratos e normas chegam à operação?', 'Construção pesada, consultorias de infraestrutura e concessões.', 'infraestrutura.jpg', 'Obra de pavimentação de rodovia', 'infra'),
    ('rodovias', 'Rodovias', 'Como a infraestrutura e os serviços rodoviários se conectam ao transporte de pessoas e cargas?', 'Concessões rodoviárias.', 'rodovias.jpg', 'Caminhões em rodovia', None),
    ('ferrovias', 'Ferrovias', 'Como as conexões ferroviárias integram territórios e cadeias produtivas?', 'Concessões ferroviárias.', 'ferrovias.jpg', 'Linha férrea ao lado de avenida em área urbana', None),
    ('portos', 'Portos', 'Como os terminais e a movimentação de cargas se conectam ao comércio e à logística?', 'Concessões portuárias.', 'portos.jpg', 'Terminal portuário com guindastes e navios ao entardecer', 'portos'),
    ('aeroportos', 'Aeroportos', 'Como conectividade, serviços e regulação se relacionam com o desenvolvimento regional?', 'Concessões aeroportuárias.', None, '', None),
    ('telecomunicacoes', 'Telecomunicações', 'Como conectividade e infraestrutura digital afetam a integração econômica?', '', 'telecom.jpg', 'Corredor de servidores em um data center', None),
]

LINHAS = [
    ('Tributário', True), ('Regulatório', True), ('Economia', True), ('Trabalhista', False), ('Ambiental', False),
]
AED = ('A análise econômica do Direito é perspectiva transversal: investiga a interação de regras com incentivos, escolhas, custos '
       'e efeitos, sem reduzir toda questão jurídica a uma dimensão econômica.')

MATERIAIS = [
    {
        'slug': 'da-norma-a-realidade', 'titulo': 'Da norma à realidade', 'tipo': 'Guia', 'tipo_k': 'guia',
        'resumo': 'Seis etapas para acompanhar o caminho de uma norma até a operação, com o caso da Lei nº 14.157/2021 e a implantação do Free Flow na Rio-Santos.',
        'encontra': ['Seis etapas, do texto da norma à operação', 'O caso da Lei nº 14.157/2021 e da implantação do Free Flow na Rio-Santos', 'Cronologia, hipóteses e limites'],
        'fontes': ['Lei nº 14.157/2021'], 'setores': '', 'cor': 'azul', 'foto': 'rodovias.jpg',
        'pdf': 'Guia em PDF',
    },
    {
        'slug': 'glossario', 'titulo': 'Glossário do desenvolvimento brasileiro', 'tipo': 'Glossário', 'tipo_k': 'glossario',
        'resumo': 'Oito verbetes para entender termos que aparecem no debate sobre desenvolvimento: concessão, regulação, produtividade, integração regional, logística, investimento, pesquisa aplicada e análise econômica do Direito.',
        'encontra': ['Índice pesquisável com oito verbetes', 'Em cada termo: pergunta, definição simples, exemplo ilustrativo identificado, situação brasileira com fonte, aplicação e síntese', 'PDF completo'],
        'fontes': [], 'setores': '', 'cor': 'verde', 'foto': 'documento.jpg', 'pdf': 'Glossário completo em PDF',
    },
    {
        'slug': 'como-interpretar-uma-pesquisa', 'titulo': 'Como interpretar uma pesquisa ou estudo técnico?', 'tipo': 'Guia', 'tipo_k': 'guia',
        'resumo': 'Seis critérios para ler uma pesquisa ou estudo técnico, com exercícios que comparam o PNL 2035 e a PAM 2023.',
        'encontra': ['Seis critérios de leitura', 'Comparação entre o PNL 2035 e a PAM 2023', 'Exercícios'],
        'fontes': ['PNL 2035', 'PAM 2023'], 'setores': '', 'cor': 'roxo', 'foto': 'pesquisa.jpg', 'pdf': 'Guia em PDF',
    },
    {
        'slug': 'do-problema-a-pesquisa', 'titulo': 'Do problema à pesquisa', 'tipo': 'Guia com formulário', 'tipo_k': 'formulario',
        'resumo': 'Oito etapas para transformar um problema em pergunta de pesquisa, com o estudo Logística dos Transportes 2024 do IBGE, divulgado pela ANETRAMS. Inclui formulário em PDF para preencher no seu computador.',
        'encontra': ['Oito etapas, do problema à pergunta de pesquisa', 'O estudo Logística dos Transportes 2024 do IBGE, divulgado pela ANETRAMS', 'Formulário em PDF com 17 campos preenchíveis, para uso no seu computador. O site não coleta o que você escrever no formulário.'],
        'fontes': ['IBGE, Logística dos Transportes 2024', 'ANETRAMS'], 'setores': '', 'cor': 'marinho', 'foto': 'portos-navio.jpg',
        'pdf': 'Formulário preenchível em PDF',
    },
]
VERBETES = ['Concessão', 'Regulação', 'Produtividade', 'Integração regional', 'Logística', 'Investimento', 'Pesquisa aplicada', 'Análise econômica do Direito']

FRENTES = [
    ('Pesquisas', 'Investigações sobre problemas reais, estudos aplicados e científicos, notas e diagnósticos técnicos.', 'pesquisa/', 'azul', None),
    ('Cursos online gratuitos', 'Acesso à formação e aprofundamento de questões concretas.', 'formacao/', 'roxo', None),
    ('Cursos de capacitação', 'Formação profissional e programas de extensão.', 'formacao/', 'roxo', None),
    ('Parcerias institucionais e convênios', 'Cooperação com academia, empresas, entidades e poder público.', 'articulacao/', 'verde', None),
    ('Eventos', 'Caravanas, Mesas Diálogos, premiações e demais encontros.', 'eventos/', 'verde', 'Primeiro encontro realizado em 11/12/2026'),
    ('Portal Diálogos Estruturantes', 'Revista, podcasts, Radar Diálogos e coberturas como instrumentos de difusão.', 'dialogos-estruturantes/', 'azul', 'No ar'),
]


def card_material(m, b):
    setores = ' '.join(m['setores'].split())
    nomes_set = {s[0]: s[1] for s in SETORES}
    etq_set = ''.join(f'<span class="etq">{nomes_set[s]}</span>' for s in m['setores'].split())
    return f'''<a class="cartao com-foto material {m['cor']}" href="{b}conhecimento/{m['slug']}/" data-item data-tipo="{m['tipo_k']}" data-setor="{setores}">
  <div class="capa"><img src="{b}assets/img/{m['foto']}" alt="" loading="lazy"><b>{m['tipo']}</b></div>
  <div class="corpo"><h3>{m['titulo']}</h3><p>{m['resumo']}</p><div class="etiquetas">{etq_set}</div><span class="mais">Ver o material</span></div>
</a>'''


def bloco_portal(b, escuro=False):
    return f'''<div class="portal-ultimas"><h3>Mais recentes no Portal</h3>
<ul class="portal-lista" data-portal-ultimas><li><a href="{PORTAL}/">Carregando as matérias mais recentes do Portal…<small>dialogosestruturantes.com.br</small></a></li></ul></div>'''


# =============================================================== HOME
def home():
    b = ''
    setores_html = ''
    for i, (slug, nome, perg, rec, foto, alt, cat) in enumerate(SETORES):
        grande = ' grande' if i == 0 else ''
        if foto:
            img = f'<img src="assets/img/{foto}" alt="" loading="lazy">'
            cls = 'setor' + grande
        else:
            img = ''
            cls = 'setor sem-foto roxo' + grande
        setores_html += f'<a class="{cls}" href="areas/#{slug}">{img}<div class="txt"><h3>{nome}</h3><p>{perg}</p></div></a>'
    frentes_html = ''
    for nome, txt, url, cor, status in FRENTES:
        st = f'<div class="etiquetas"><span class="etq status">{status}</span></div>' if status else ''
        frentes_html += f'<a class="cartao frente {cor}" href="{url}"><h3>{nome}</h3><p>{txt}</p>{st}<span class="mais">Saiba mais</span></a>'
    corpo = f'''
<section class="hero">
  <div class="cx">
    <div>
      <h1>Conhecimento, diálogo e integração para o desenvolvimento do Brasil.</h1>
      <p class="intro">O IDEDIS aproxima pesquisa aplicada, formação e articulação institucional para compreender questões que impactam os setores estruturantes.</p>
      <div class="acoes"><a class="bt" href="conhecimento/">Explore o conhecimento</a><a class="bt sec" href="instituto/">Conheça o Instituto</a></div>
    </div>
    <div class="mosaico" aria-label="Imagens do Instituto e dos setores">
      <figure class="m-foto"><img src="assets/img/premio-telao.jpg" alt="Palco do II Prêmio Melhores do Ano Diálogos Estruturantes com a marca do IDEDIS no telão" width="1600" height="1067"></figure>
      <div class="m-roxo" aria-hidden="true"></div>
      <figure class="m-a"><img src="assets/img/portos.jpg" alt="Terminal portuário" loading="lazy"></figure>
      <figure class="m-b"><img src="assets/img/agro.jpg" alt="Lavoura" loading="lazy"></figure>
      <div class="m-verde" aria-hidden="true"></div>
      <div class="m-laranja" aria-hidden="true"></div>
      <p class="m-marinho">Apresentação do Instituto no II Prêmio Melhores do Ano, 11/12/2026</p>
    </div>
  </div>
</section>

<section class="secao papel">
  <div class="cx dupla">
    <div>
      <h2>O que é o IDEDIS</h2>
      <p class="intro">{QUEM_SOMOS}</p>
      <p>{ORIGEM}</p>
      <div class="acoes"><a class="link-seta" href="instituto/">Conheça nossa atuação</a></div>
    </div>
    <figure><img src="assets/img/premio-homenageados.jpg" alt="Homenageados reunidos no palco do II Prêmio Melhores do Ano Diálogos Estruturantes" loading="lazy" width="1600" height="1006"><figcaption>II Prêmio Melhores do Ano Diálogos Estruturantes, em que o Instituto foi apresentado ao público.</figcaption></figure>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Conhecimento para compreender decisões</h2><p class="intro">Guias e glossário gratuitos para entender como normas, pesquisas e setores se relacionam.</p></div><a class="link-seta" href="conhecimento/">Acesse a Biblioteca</a></div>
    <div class="grade g4">{''.join(card_material(m, b) for m in MATERIAIS)}</div>
    {pend('os quatro materiais estão em revisão. Publicar e liberar os downloads somente após a aprovação final.')}
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <div class="topo-secao"><div><h2>Setores que se conectam</h2><p class="intro">Infraestrutura, rodovias, ferrovias, portos, aeroportos, agronegócio e telecomunicações. Logística e integração setorial articulam essas atividades.</p></div><a class="link-seta" href="areas/">Ver as áreas de atuação</a></div>
    <div class="setores">{setores_html}</div>
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <div class="topo-secao"><div><h2>Da escuta à aplicação</h2><p class="intro">O ciclo de trabalho proposto pelo Instituto parte da escuta dos setores e chega ao acompanhamento dos resultados.</p></div><a class="link-seta" href="pesquisa/">Conheça a pesquisa</a></div>
    <ol class="ciclo">{''.join(f'<li>{e}</li>' for e in CICLO)}</ol>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Nossas frentes de atuação</h2><p class="intro">Seis frentes que se complementam, da pesquisa à difusão do conhecimento.</p></div></div>
    <div class="grade g3">{frentes_html}</div>
    {pend('confirmar o status público de cada frente antes do lançamento. Só Portal e Eventos têm algo já realizado ou no ar.')}
  </div>
</section>

<section class="secao papel">
  <div class="cx dupla inv">
    <div>
      <h2>Formação e eventos</h2>
      <p class="intro">Minicursos online gratuitos para aprofundar questões concretas, cursos de capacitação para profissionais e encontros como Caravanas, Mesas Diálogos e premiações.</p>
      <p>No momento, não há cursos nem eventos com inscrições abertas.</p>
      <div class="acoes"><a class="bt sec" href="formacao/">Formação</a><a class="bt sec" href="eventos/">Eventos</a></div>
      {pend('quando houver curso ou evento confirmado, ele entra aqui com data, formato e inscrição oficial. Manifestação de interesse só com fluxo de cadastro ativo.')}
    </div>
    <figure><img src="assets/img/predio.jpg" alt="Edifício institucional moderno com espelho d'água" loading="lazy"></figure>
  </div>
</section>

<section class="secao">
  <div class="cx">
    <div class="topo-secao"><div><h2>Conhecimento que circula</h2><p class="intro">A Revista Diálogos Estruturantes, os podcasts, o Radar Diálogos e o Portal são instrumentos de difusão do trabalho do Instituto.</p></div><a class="link-seta" href="dialogos-estruturantes/">Diálogos Estruturantes</a></div>
    {canais_html(b)}
    {bloco_portal(b)}
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <p class="citacao">A produção de conhecimento se fortalece com a troca entre setores, instituições e pessoas.</p>
    <div class="acoes"><a class="bt" href="articulacao/" data-ev="partnership_interest">Converse com o Instituto</a></div>
  </div>
</section>
'''
    pagina('', 'IDEDIS | Instituto Diálogos Estruturantes para o Desenvolvimento e a Integração Setorial',
           'Pesquisa aplicada, formação e articulação institucional para compreender questões que impactam os setores estruturantes do Brasil.',
           corpo, indice_extra='inicio home')


def canais_html(b):
    canais = [
        ('Revista', 'Edições da Revista Diálogos Estruturantes.', f'{PORTAL}/revista/', 'revista.jpg', 'Capa da 6ª edição da Revista Diálogos Estruturantes', 'Ler as edições'),
        ('Podcast', 'Episódios com especialistas e lideranças dos setores.', f'{PORTAL}/podcast/', 'podcast.jpg', 'Gravação de episódio do podcast Diálogos Estruturantes em estúdio', 'Ouvir os episódios'),
        ('Radar Diálogos', 'A newsletter do Portal, com o resumo de todos os setores.', f'{PORTAL}/newsletter/', 'documento.jpg', '', 'Conhecer a newsletter'),
        ('Portal', 'Matérias, coberturas e análises sobre os setores estruturantes.', f'{PORTAL}/', 'cidade.jpg', '', 'Ir para o Portal'),
    ]
    out = '<div class="canais">'
    for nome, txt, url, foto, alt, cta in canais:
        out += f'<a class="cartao com-foto" href="{url}" rel="noopener" data-ev="outbound_dialogos"><div class="foto"><img src="{b}assets/img/{foto}" alt="{esc(alt)}" loading="lazy"></div><div class="corpo"><h3>{nome}</h3><p>{txt}</p><span class="mais">{cta}</span></div></a>'
    return out + '</div>'


# =============================================================== O INSTITUTO
def instituto():
    b = '../'
    valores = ['Rigor técnico', 'Independência intelectual', 'Pluralidade', 'Transparência', 'Diálogo', 'Respeito à ciência', 'Compromisso com o Brasil', 'Atenção à realidade de empresas e trabalhadores']
    corpo = cab([b, ('O Instituto', None)], 'O Instituto', QUEM_SOMOS, f'{b}assets/img/premio-telao.jpg', 'Palco do II Prêmio com a marca do IDEDIS no telão') + f'''
<section class="secao">
  <div class="cx dupla">
    <div class="leitura">
      <h2>Por que o Instituto existe</h2>
      <p class="intro">Uma norma não termina quando é publicada. Ela passa a fazer parte das escolhas de empresas, profissionais, instituições e sociedade. Compreender essa relação está na origem da proposta do IDEDIS.</p>
      <p>{ORIGEM}</p>
      <p>Questões econômicas e setoriais complexas exigem interlocução, evidências e compreensão das consequências concretas das normas e das políticas.</p>
    </div>
    <figure><img src="{b}assets/img/premio-homenageados.jpg" alt="Homenageados no palco do II Prêmio Melhores do Ano" loading="lazy"><figcaption>II Prêmio Melhores do Ano Diálogos Estruturantes, 11/12/2026.</figcaption></figure>
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <dl class="ficha">
      <dt>Propósito</dt><dd>Conectar conhecimento, experiência e instituições para aprimorar setores estratégicos e qualificar decisões que afetam o desenvolvimento brasileiro.</dd>
      <dt>Missão</dt><dd>Produzir, integrar e disseminar conhecimento aplicado; estudar problemas, sua trajetória e realidade presente, avaliar alternativas e contribuir para o aperfeiçoamento de normas e políticas públicas.</dd>
      <dt>Atuação</dt><dd>Pesquisa aplicada, formação, articulação institucional e disseminação de conhecimento sobre setores estruturantes.</dd>
      <dt>Abrangência</dt><dd>Nacional, com perspectivas de atuação regional e cooperação internacional de mão dupla.</dd>
      <dt>Posicionamento</dt><dd>Instituição técnica, independente, plural e conectada à realidade dos setores, parceira da academia, imprensa, entidades, empresas e poder público.</dd>
    </dl>
    <h2 style="margin-top:56px">Valores</h2>
    <ul class="valores">{''.join(f'<li>{v}</li>' for v in valores)}</ul>
  </div>
</section>

<section class="secao escura" id="ciclo">
  <div class="cx">
    <h2>Ciclo de atuação</h2>
    <p class="intro">O trabalho proposto pelo Instituto segue sete etapas, da escuta dos setores ao acompanhamento dos resultados.</p>
    <ol class="ciclo" style="margin-top:32px">{''.join(f'<li>{e}</li>' for e in CICLO)}</ol>
  </div>
</section>

<section class="secao">
  <div class="cx dupla">
    <div>
      <h2>Independência</h2>
      <ul class="lista-check">
        <li>Respeito à independência da imprensa, da academia, de entidades representativas e do poder público.</li>
        <li>Sem posição partidária e sem representar interesses automaticamente.</li>
        <li>Fontes, período, unidades, limites e autoria informados em cada publicação.</li>
        <li>Financiamento e conflito de interesse explicitados quando aplicável.</li>
        <li>Mantenedores e patrocinadores com condições transparentes, sem controle sobre conclusões.</li>
      </ul>
    </div>
    <div>
      <blockquote style="margin:0">
        <p class="citacao">“O Instituto nasce como um centro de pesquisa, conhecimento, formação e articulação institucional dedicado aos temas que impactam o desenvolvimento do Brasil.”</p>
        <p class="citacao-autor">Apresentação do Instituto no II Prêmio Melhores do Ano Diálogos Estruturantes, 11/12/2026.</p>
      </blockquote>
    </div>
  </div>
</section>

<section class="secao papel">
  <div class="cx">
    <h2>Equipe e governança</h2>
    {pend('equipe, coordenação acadêmica, governança e dados cadastrais (natureza jurídica e CNPJ). Publicar somente com informações validadas e fotos aprovadas.')}
    <div class="acoes"><a class="bt" href="{b}contato/">Contato institucional</a></div>
  </div>
</section>
'''
    pagina('instituto', 'O Instituto', 'Quem é o IDEDIS: origem, propósito, missão, valores, ciclo de atuação e princípios de independência.', corpo, 'instituto', 'institucional', 'quem somos missao valores proposito origem menndel')


# =============================================================== ÁREAS
def areas():
    b = '../'
    nav = ''.join(f'<a class="chip" href="#{s[0]}">{s[1]}</a>' for s in SETORES)
    blocos = ''
    for i, (slug, nome, perg, rec, foto, alt, cat) in enumerate(SETORES):
        papel = ' papel' if i % 2 == 0 else ''
        inv = ' inv' if i % 2 else ''
        if foto:
            fig = f'<figure><img src="{b}assets/img/{foto}" alt="{esc(alt)}" loading="lazy"></figure>'
        else:
            fig = f'<figure style="background:var(--roxo);aspect-ratio:4/3;display:grid;place-items:center;color:#fff;font-weight:800;font-size:28px">{nome}</figure>'
        rec_html = f'<p><b>Recortes:</b> {rec}</p>' if rec else ''
        portal = f'<p><a class="link-seta" href="{PORTAL}/category/{cat}/" rel="noopener" data-ev="outbound_dialogos">Matérias sobre {nome.lower()} no Portal</a></p>' if cat else ''
        extra = pend('agenda específica de telecomunicações a validar.') if slug == 'telecomunicacoes' else ''
        extra += pend('foto real ou licenciada do setor.') if not foto else ''
        blocos += f'''<section class="secao{papel}" id="{slug}"><div class="cx dupla{inv}"><div>
<h2>{nome}</h2><p class="intro">{perg}</p>{rec_html}
<p>Linhas de pesquisa do Instituto: Tributário, Regulatório, Economia, Trabalhista e Ambiental, com a análise econômica do Direito como perspectiva transversal.</p>
{portal}{extra}</div>{fig}</div></section>'''
    corpo = cab([b, ('Áreas de atuação', None)], 'Áreas de atuação',
                'Infraestrutura, rodovias, ferrovias, portos, aeroportos, agronegócio e telecomunicações. Logística e integração setorial articulam essas atividades.',
                f'{b}assets/img/portos-navio.jpg', 'Navio atracado em terminal portuário') + f'''
<section class="secao" style="padding:28px 0"><div class="cx"><nav class="filtros" aria-label="Setores"><span>Ir para:</span>{nav}</nav>
{pend('conteúdos e iniciativas de cada setor entram aqui à medida que forem publicados. Validar se as linhas de pesquisa se aplicam igualmente a todos os setores.')}</div></section>
{blocos}'''
    pagina('areas', 'Áreas de atuação', 'Setores estruturantes em que o IDEDIS atua: agronegócio, infraestrutura, rodovias, ferrovias, portos, aeroportos e telecomunicações.', corpo, 'areas', 'setorial', ' '.join(s[1] for s in SETORES))


# =============================================================== PESQUISA
def pesquisa():
    b = '../'
    linhas = ''
    for nome, prio in LINHAS:
        etq = '<div class="etiquetas"><span class="etq infra">Linha prioritária</span></div>' if prio else ''
        linhas += f'<div class="cartao frente {"azul" if prio else ""}"><h3>{nome}</h3>{etq}</div>'
    corpo = cab([b, ('Pesquisa', None)], 'Pesquisa',
                'Investigações sobre problemas reais, estudos aplicados e científicos, notas e diagnósticos técnicos.',
                f'{b}assets/img/pesquisa.jpg', 'Mãos sobre relatórios com gráficos') + f'''
<section class="secao">
  <div class="cx">
    <h2>Linhas de pesquisa</h2>
    <p class="intro">Tributário, Regulatório e Economia são as linhas prioritárias. Trabalhista e Ambiental completam o conjunto.</p>
    <div class="grade g3" style="margin-top:28px">{linhas}
      <div class="cartao frente roxo"><h3>Análise econômica do Direito</h3><p>{AED}</p></div>
    </div>
    {pend('pergunta de abertura de cada linha e sua relação com os setores.')}
  </div>
</section>

<section class="secao escura">
  <div class="cx">
    <h2>Como o Instituto trabalha</h2>
    <p class="intro">O ciclo de trabalho parte da escuta dos setores e chega ao acompanhamento dos resultados.</p>
    <ol class="ciclo" style="margin-top:32px">{''.join(f'<li>{e}</li>' for e in CICLO)}</ol>
  </div>
</section>

<section class="secao">
  <div class="cx dupla">
    <div>
      <h2>O que cada publicação informa</h2>
      <ul class="lista-check">
        <li>Metodologia e recorte</li><li>Resumo, achados e limites</li><li>Autoria e fontes</li><li>Financiador e conflitos de interesse, quando houver</li>
      </ul>
      <p>Estudos encomendados informam quem encomendou ou financiou. Quem encomenda não controla as conclusões.</p>
      <p>As publicações do Instituto não exibem anúncios.</p>
    </div>
    <div>
      <h2>Estudos e publicações</h2>
      <p>Ainda não há estudos publicados pelo Instituto. Enquanto isso, a Biblioteca de Conhecimento reúne guias e um glossário gratuitos.</p>
      <div class="acoes"><a class="bt" href="{b}conhecimento/">Acesse a Biblioteca</a><a class="bt sec" href="{b}articulacao/" data-ev="partnership_interest">Proponha uma cooperação</a></div>
      {pend('quando houver estudo próprio ou em cooperação, autorizado, ele entra aqui com ficha metodológica. Não usar cartões de estudos simulados.')}
    </div>
  </div>
</section>
'''
    pagina('pesquisa', 'Pesquisa', 'Linhas de pesquisa do IDEDIS, análise econômica do Direito, metodologia e princípios de publicação.', corpo, 'pesquisa', 'pesquisa', 'tributario regulatorio economia trabalhista ambiental analise economica do direito estudos')


# =============================================================== BIBLIOTECA
def conhecimento():
    b = '../'
    nomes_set = {s[0]: s[1] for s in SETORES}
    usados = []
    for m in MATERIAIS:
        for s in m['setores'].split():
            if s not in usados:
                usados.append(s)
    chips_tipo = '<button class="chip" type="button" data-valor="" aria-pressed="true">Todos</button>' + ''.join(
        f'<button class="chip" type="button" data-valor="{k}" aria-pressed="false">{n}</button>' for k, n in [('guia', 'Guias'), ('glossario', 'Glossário'), ('formulario', 'Formulários')])
    chips_set = '<button class="chip" type="button" data-valor="" aria-pressed="true">Todos</button>' + ''.join(
        f'<button class="chip" type="button" data-valor="{s}" aria-pressed="false">{nomes_set[s]}</button>' for s in usados)
    corpo = cab([b, ('Biblioteca de Conhecimento', None)], 'Biblioteca de Conhecimento',
                'Guias, glossário e materiais gratuitos para entender como normas, pesquisas e setores se relacionam. Cada material tem página própria para ler no celular, com o PDF como complemento.',
                f'{b}assets/img/documento.jpg', 'Mãos segurando documento impresso') + f'''
<section class="secao">
  <div class="cx">
    <div class="filtros" data-filtro="tipo" role="group" aria-label="Filtrar por formato"><span>Formato:</span>{chips_tipo}</div>
    <div class="grade g2">{''.join(card_material(m, b) for m in MATERIAIS)}</div>
    <p class="sem-resultado" id="sem-resultado" hidden>Nenhum material com esses filtros. Escolha “Todos” para ver a Biblioteca completa.</p>
    {pend('materiais em revisão; os downloads ficam desativados até a aprovação final. Classificar cada material por setor e linha de pesquisa para ativar os filtros por setor e por linha.')}
  </div>
</section>
<section class="secao papel">
  <div class="cx dupla">
    <div>
      <h2>Acesso livre</h2>
      <p class="intro">O conteúdo essencial e os PDFs gratuitos autorizados ficam disponíveis sem cadastro.</p>
      <p>Para receber avisos de novos materiais, você poderá deixar seu contato de forma voluntária, separado do acesso aos materiais.</p>
      {pend('formulário voluntário de avisos e política de dados, após definir o CRM ou a newsletter.')}
    </div>
    <div>
      <h2>Sugira uma questão</h2>
      <p>Tem uma pergunta sobre normas, setores ou pesquisa que gostaria de ver explicada? Envie sua sugestão ao Instituto.</p>
      <div class="acoes"><a class="bt sec" href="{b}contato/">Enviar sugestão</a></div>
    </div>
  </div>
</section>'''
    pagina('conhecimento', 'Biblioteca de Conhecimento', 'Materiais gratuitos do IDEDIS: guias e glossário para entender normas, pesquisas e setores estruturantes.', corpo, 'conhecimento', 'biblioteca', 'materiais guias glossario pdf download')

    for m in MATERIAIS:
        mat_pagina(m)


def mat_pagina(m):
    b = '../../'
    nomes_set = {s[0]: s[1] for s in SETORES}
    etq = f'<span class="etq tipo">{m["tipo"]}</span>' + ''.join(f'<span class="etq">{nomes_set[s]}</span>' for s in m['setores'].split())
    fontes = ''
    if m['fontes']:
        fontes = '<h2>Fontes citadas</h2><ul class="lista-check">' + ''.join(f'<li>{f}</li>' for f in m['fontes']) + '</ul>' + pend('links para os documentos originais.')
    extra = ''
    if m['slug'] == 'glossario':
        extra = '<h2 style="margin-top:40px">Verbetes</h2><div class="verbetes">' + ''.join(
            f'<div class="verbete" id="{v.lower().replace(" ", "-")}"><h3>{v}</h3><p>Verbete em revisão.</p></div>' for v in VERBETES) + '</div>' + pend(
            'texto de cada verbete (pergunta, definição simples, exemplo, situação brasileira com fonte, aplicação e síntese), a partir do glossário aprovado. Avaliar uma página por termo.')
    corpo = f'''
<section class="pg-cab"><div class="cx"><div>
  <p class="trilha"><a href="{b}">Início</a> / <a href="{b}conhecimento/">Biblioteca</a> / {m['titulo']}</p>
  <div class="etiquetas" style="margin-bottom:14px">{etq}</div>
  <h1>{m['titulo']}</h1><p class="intro">{m['resumo']}</p></div>
  <figure><img src="{b}assets/img/{m['foto']}" alt="" width="1600" height="1067"></figure></div></section>
<section class="secao"><div class="cx mat-layout">
  <article class="leitura">
    <h2>O que você encontra</h2>
    <ul class="lista-check">{''.join(f'<li>{e}</li>' for e in m['encontra'])}</ul>
    {pend('versão web completa do material (introdução acessível, exemplos, aplicação e limites), a partir do PDF revisado.')}
    {extra}
    {fontes}
  </article>
  <aside class="mat-lado">
    <h2>Baixar o material</h2>
    <p>{m['pdf']}, gratuito e sem cadastro.</p>
    <button class="bt" type="button" disabled>PDF em aprovação</button>
    <p style="font-size:14px;color:var(--suave);margin-top:14px">O botão de download será ativado quando o arquivo for aprovado (evento de medição: download_material).</p>
    <hr style="border:0;border-top:1px solid var(--linha);margin:20px 0">
    <a class="link-seta" href="{b}conhecimento/">Ver outros materiais</a>
  </aside>
</div></section>'''
    pagina(f"conhecimento/{m['slug']}", m['titulo'], m['resumo'], corpo, 'conhecimento', 'material', ' '.join(m['encontra']) + (' ' + ' '.join(VERBETES) if m['slug'] == 'glossario' else ''))


# =============================================================== FORMAÇÃO
def formacao():
    b = '../'
    corpo = cab([b, ('Formação', None)], 'Formação', 'Formação para compreender questões concretas dos setores estruturantes, em minicursos online gratuitos e cursos de capacitação.',
                f'{b}assets/img/engenheira.jpg', 'Profissional com capacete analisando planta em obra') + f'''
<section class="secao">
  <div class="cx">
    <div class="grade g2">
      <div class="cartao frente roxo"><h3>Minicursos online gratuitos</h3><p>Acesso à formação e aprofundamento de questões concretas.</p></div>
      <div class="cartao frente roxo"><h3>Cursos de capacitação</h3><p>Formação profissional e programas de extensão, com condições e matrícula informadas quando estiverem disponíveis.</p></div>
    </div>
    <h2 style="margin-top:56px">Cursos</h2>
    <p class="intro">No momento, não há cursos com inscrições abertas.</p>
    {pend('cada curso entra com tema, programa, público, modalidade, carga horária e datas, docentes autorizados, requisitos, valor ou condição real e link oficial de inscrição. Não indicar certificado, gravação ou vagas sem confirmação.')}
    {pend('formulário de manifestação de interesse, se houver fluxo de cadastro ativo.')}
  </div>
</section>
<section class="secao papel"><div class="cx dupla">
  <div><h2>Conheça os materiais gratuitos</h2><p class="intro">Enquanto os cursos não abrem, a Biblioteca de Conhecimento reúne guias e um glossário gratuitos.</p><div class="acoes"><a class="bt" href="{b}conhecimento/">Acesse a Biblioteca</a></div></div>
  <figure><img src="{b}assets/img/predio.jpg" alt="Edifício institucional moderno com espelho d'água" loading="lazy"></figure>
</div></section>'''
    pagina('formacao', 'Formação', 'Minicursos online gratuitos e cursos de capacitação do IDEDIS.', corpo, 'formacao', 'formacao', 'cursos minicursos capacitacao extensao')


# =============================================================== EVENTOS
def eventos():
    b = '../'
    corpo = cab([b, ('Eventos', None)], 'Eventos', 'Caravanas, Mesas Diálogos, premiações e outros encontros que aproximam setores, instituições e pessoas.',
                f'{b}assets/img/premio-homenageados.jpg', 'Homenageados no palco do II Prêmio Melhores do Ano') + f'''
<section class="secao">
  <div class="cx">
    <h2>Agenda</h2>
    <p class="intro">No momento, não há eventos com inscrições abertas.</p>
    {pend('lançamento oficial do Instituto (data e formato a confirmar). O coquetel é fechado: divulgar o lançamento, sem convite aberto ou inscrição pública.')}
    <div class="grade g3" style="margin-top:36px">
      <div class="cartao frente verde"><h3>Caravanas</h3><p>Encontros pelo Brasil, em parceria com entidades de classe, empresas e universidades, como porta de entrada para escuta e pesquisa regional.</p></div>
      <div class="cartao frente verde"><h3>Mesas Diálogos</h3><p>Encontros para apresentar e debater pesquisas e teses do Instituto com os setores.</p></div>
      <div class="cartao frente verde"><h3>Premiação</h3><p>Reconhecimento de lideranças e iniciativas relevantes e encontro entre pessoas e instituições.</p></div>
    </div>
  </div>
</section>
<section class="secao papel">
  <div class="cx">
    <div class="etiquetas" style="margin-bottom:12px"><span class="etq status">Realizado</span></div>
    <h2>II Prêmio Melhores do Ano Diálogos Estruturantes</h2>
    <p class="intro">Em 11 de dezembro de 2026, durante a premiação, o Instituto foi apresentado ao público.</p>
    <div class="fotos-evento" style="margin-top:28px">
      <figure><img src="{b}assets/img/premio-homenageados.jpg" alt="Homenageados reunidos no palco do II Prêmio" loading="lazy"></figure>
      <figure><img src="{b}assets/img/premio-telao-vertical.jpg" alt="Palco do II Prêmio com a marca do IDEDIS no telão" loading="lazy"></figure>
    </div>
    <blockquote style="margin:40px 0 0">
      <p class="citacao">“A premiação de hoje representa esse compromisso. É uma oportunidade de reconhecer lideranças e iniciativas relevantes e promover o encontro entre pessoas e instituições que ajudam a construir o país.”</p>
      <p class="citacao-autor">Apresentação do Instituto no II Prêmio, 11/12/2026.</p>
    </blockquote>
    {pend('local do evento, créditos das fotos e link para a cobertura no Portal.')}
  </div>
</section>'''
    pagina('eventos', 'Eventos', 'Agenda e registros dos encontros do IDEDIS: Caravanas, Mesas Diálogos e premiações.', corpo, 'eventos', 'evento', 'caravanas mesas dialogos premio premiacao agenda lancamento')


# =============================================================== ARTICULAÇÃO
def form_html(id_, campos_extra='', tipos=None, ev='form_submit_success'):
    opts = ''.join(f'<option>{t}</option>' for t in (tipos or []))
    sel = f'<label>Tipo de interesse<select name="tipo" required><option value="">Escolha uma opção</option>{opts}</select></label>' if tipos else ''
    return f'''<form class="form" data-form="{id_}" data-ev="{ev}" novalidate>
  {sel}
  <div class="linha2"><label>Nome<input name="nome" autocomplete="name" required></label><label>E-mail<input name="email" type="email" autocomplete="email" required></label></div>
  {campos_extra}
  <label>Mensagem<textarea name="mensagem" required></textarea></label>
  <label class="consent"><input type="checkbox" required> Concordo com o uso dos meus dados para o Instituto responder a este contato, conforme a política de privacidade.</label>
  <div><button class="bt" type="submit">Enviar mensagem</button></div>
  <p class="form-msg" role="status" hidden></p>
</form>'''


def articulacao():
    b = '../'
    caminhos = [
        ('Entidades e empresas', 'Pesquisas, eventos, formação e troca de conhecimento com entidades de classe e empresas dos setores estruturantes.', 'verde'),
        ('Universidades e pesquisadores', 'Cooperação acadêmica, interlocução com especialistas e participação em pesquisas e formação.', 'roxo'),
        ('Poder público', 'Cooperação técnica com órgãos públicos, sem vínculo partidário.', 'azul'),
        ('Cooperação internacional', 'Cooperação de mão dupla para compartilhar conhecimento e desenvolver novas iniciativas.', 'azul'),
    ]
    cards = ''.join(f'<div class="cartao frente {c}"><h3>{n}</h3><p>{t}</p></div>' for n, t, c in caminhos)
    corpo = cab([b, ('Articulação', None)], 'Articulação institucional', 'Converse com o Instituto sobre possibilidades de cooperação.',
                f'{b}assets/img/premio-telao.jpg', 'Palco do II Prêmio com a marca do IDEDIS') + f'''
<section class="secao">
  <div class="cx">
    <h2>Caminhos de cooperação</h2>
    <p class="intro">O Instituto atua em parceria com entidades de classe, empresas, universidades e poder público em pesquisas, estudos técnicos, capacitação profissional e eventos.</p>
    <div class="grade g2" style="margin-top:28px">{cards}</div>
    <p style="margin-top:28px">Os convênios são apresentados aqui somente depois de assinados, com o objeto e o papel de cada parte.</p>
    {pend('convênios formalizados, após assinatura e aprovação das assessorias dos parceiros.')}
  </div>
</section>
<section class="secao papel" id="mantenedores">
  <div class="cx dupla">
    <div>
      <h2>Mantenedores</h2>
      <p class="intro">O apoio recorrente de empresas e entidades pode sustentar as atividades do Instituto e o acesso ao conhecimento.</p>
      <ul class="lista-check">
        <li>Condições transparentes</li>
        <li>Independência preservada: quem apoia não controla conclusões</li>
        <li>Interlocução privada com o Instituto</li>
      </ul>
      {pend('condições e contrapartidas aprovadas. Não publicar cotas, valores ou selo de mantenedor antes disso.')}
    </div>
    <figure><img src="{b}assets/img/cidade.jpg" alt="Vista aérea de cidade com rodovias e área industrial" loading="lazy"></figure>
  </div>
</section>
<section class="secao">
  <div class="cx dupla" style="align-items:start">
    <div>
      <h2>Converse com o Instituto</h2>
      <p class="intro">Conte qual é o seu interesse. A mensagem é encaminhada à área responsável.</p>
    </div>
    {form_html('articulacao', '<label>Organização <small>(opcional)</small><input name="organizacao" autocomplete="organization"></label>', ['Entidade ou empresa', 'Universidade ou pesquisa', 'Poder público', 'Cooperação internacional', 'Mantenedor'], 'partnership_interest')}
  </div>
</section>'''
    pagina('articulacao', 'Articulação institucional', 'Cooperação do IDEDIS com entidades, empresas, universidades, poder público e mantenedores.', corpo, 'articulacao', 'institucional', 'parcerias convenios mantenedores cooperacao apoio')


# =============================================================== IMPRENSA
def imprensa():
    b = '../'
    campos = '''<div class="linha2"><label>Veículo<input name="veiculo" required></label><label>Prazo <small>(opcional)</small><input name="prazo"></label></div>
  <label>Do que você precisa<select name="interesse" required><option value="">Escolha uma opção</option><option>Dados</option><option>Estudo</option><option>Especialista</option></select></label>'''
    corpo = cab([b, ('Imprensa', None)], 'Imprensa',
                'Queremos construir uma relação de parceria permanente com jornalistas e veículos de comunicação, colocando à sua disposição pesquisas, dados, análises e especialistas.',
                f'{b}assets/img/estudio.jpg', 'Estúdio de televisão com câmeras e mesa de corte') + f'''
<section class="secao">
  <div class="cx grade g3">
    <div class="cartao"><h3>Kit de marca</h3><p>Logos oficiais do IDEDIS em alta resolução, em versões colorida, branca e monocromática.</p><a class="bt sec" href="{b}assets/kit-marca-idedis.zip" download data-ev="download_material" style="align-self:flex-start;margin-top:8px">Baixar o kit (ZIP)</a></div>
    <div class="cartao"><h3>Sobre o Instituto</h3><p>{QUEM_SOMOS}</p></div>
    <div class="cartao"><h3>Materiais de referência</h3><p>Guias e glossário da Biblioteca de Conhecimento, para contextualizar reportagens.</p><a class="link-seta" href="{b}conhecimento/" style="align-self:flex-start">Ver a Biblioteca</a></div>
  </div>
  <div class="cx">
    {pend('releases institucionais aprovados, porta-vozes e especialistas autorizados, menções reais na imprensa (com link ao veículo) e contato de imprensa responsável.')}
  </div>
</section>
<section class="secao papel">
  <div class="cx dupla" style="align-items:start">
    <div><h2>Solicitação de pauta</h2><p class="intro">Envie sua pauta e o tipo de apoio de que precisa: dados, estudos ou especialistas.</p><p>A imprensa mantém sua autonomia. O Instituto responde conforme a disponibilidade de cada pedido.</p></div>
    {form_html('imprensa', campos, None, 'press_request')}
  </div>
</section>'''
    pagina('imprensa', 'Imprensa', 'Sala de imprensa do IDEDIS: kit de marca, informações sobre o Instituto e solicitação de pauta.', corpo, None, 'imprensa', 'jornalistas pauta kit de marca logo release')


# =============================================================== DIÁLOGOS ESTRUTURANTES
def dialogos():
    b = '../'
    corpo = cab([b, ('Diálogos Estruturantes', None)], 'Diálogos Estruturantes',
                'A Revista Diálogos Estruturantes, os podcasts e o portal são instrumentos de difusão do trabalho do Instituto.',
                f'{b}assets/img/podcast-estudio.jpg', 'Gravação do podcast Diálogos Estruturantes em estúdio') + f'''
<section class="secao">
  <div class="cx">
    {canais_html(b)}
    {bloco_portal(b)}
  </div>
</section>
<section class="secao papel">
  <div class="cx dupla">
    <div>
      <h2>Revista Diálogos Estruturantes</h2>
      <p class="intro">A 6ª edição, de novembro de 2026, trata do impacto dos conflitos internacionais no desenvolvimento do país.</p>
      <div class="acoes"><a class="bt" href="{PORTAL}/revista/" rel="noopener" data-ev="outbound_dialogos">Ler as edições no Portal</a><a class="bt sec" href="{PORTAL}/newsletter/" rel="noopener" data-ev="outbound_dialogos">Assinar o Radar Diálogos</a></div>
    </div>
    <figure><img src="{b}assets/img/revista.jpg" alt="Capa da 6ª edição da Revista Diálogos Estruturantes" loading="lazy" style="aspect-ratio:1/1"></figure>
  </div>
</section>'''
    pagina('dialogos-estruturantes', 'Diálogos Estruturantes', 'Revista, podcasts, Radar Diálogos e Portal Diálogos Estruturantes: os canais de difusão do IDEDIS.', corpo, None, 'dialogos', 'revista podcast radar newsletter portal')


# =============================================================== CONTATO
def contato():
    b = '../'
    corpo = cab([b, ('Contato', None)], 'Contato', 'Escolha o assunto e envie sua mensagem. Ela é encaminhada à área responsável.') + f'''
<section class="secao">
  <div class="cx dupla" style="align-items:start">
    {form_html('contato', '<label>Organização <small>(opcional)</small><input name="organizacao" autocomplete="organization"></label>', ['Geral', 'Pesquisa', 'Formação', 'Evento', 'Cooperação', 'Mantenedor', 'Imprensa', 'Sugestão de tema ou pergunta'])}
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
    pagina('contato', 'Contato', 'Fale com o IDEDIS: pesquisa, formação, eventos, cooperação, mantenedores e imprensa.', corpo, None, 'contato', 'fale conosco email instagram')


def politicas():
    b = '../'
    for rota, titulo in [('privacidade', 'Política de privacidade'), ('termos', 'Termos de uso')]:
        corpo = cab([b, (titulo, None)], titulo, 'Informações institucionais a validar.') + f'<section class="secao"><div class="cx leitura">{pend("texto aprovado pela área jurídica e de privacidade, incluindo cookies e uso dos dados dos formulários.")}</div></section>'
        pagina(rota, titulo, f'{titulo} do site do IDEDIS.', corpo, None, None)


if __name__ == '__main__':
    home(); instituto(); areas(); pesquisa(); conhecimento(); formacao(); eventos(); articulacao(); imprensa(); dialogos(); contato(); politicas()
    # Índice da busca (URLs relativas à raiz do site; ajustadas no navegador)
    with open(os.path.join(SAIDA, 'assets', 'indice.js'), 'w', encoding='utf-8') as f:
        f.write('(function(){var s=document.currentScript.src.replace(/assets\\/indice\\.js.*$/,"");window.IDEDIS_INDICE=' +
                json.dumps(INDICE, ensure_ascii=False) + '.map(function(i){i.u=s+i.u.replace(/^\\//,"");return i;});})();\n')
    print('páginas:', len(INDICE))
