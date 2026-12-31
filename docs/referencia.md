# Referência técnica e mapa de manutenção

## Como ler o código

O plugin usa PHP procedural com funções prefixadas por `cvx_`, callbacks dos hooks nativos WordPress e JavaScript puro no painel. As funções são pequenas e algumas linhas condensam várias operações. Os nomes de variáveis locais curtas abaixo têm significado apenas dentro de sua função; não são novas configurações públicas. A documentação é uma referência para ajudar a navegar, não uma promessa de API estável para todas as funções internas. O contrato público com o tema e o schema de projetos são versionados separadamente.

## Bootstrap: convertion-editor-visual.php

- `CVX_VERSION` é a versão instalada do plugin e versão de cache de arquivos JS/CSS. Deve coincidir com o cabeçalho Version. Não confundir com `contract_version` 1.0.0.
- `CVX_TYPES` é a lista fechada de tipos editáveis (página, post e modelo). `CVX_BLOCKS` define os blocos existentes. `CVX_SLOTS` enumera regiões/posições reconhecidas pelo tema. Alterar listas exige revisar edição, saneamento, renderização e exportação; teste também conteúdo já salvo.
- O callback de `init` registra o CPT não público cvx_model, administrável e com revisões, e o metadado visual _cvx. `$type` é o tipo registrado em cada iteração.
- `cvx_data($id)` lê a composição _cvx de um ID WordPress e devolve array, mesmo quando ausente.
- `cvx_fail()` interrompe com erro: exceção em REST, resposta de acesso negado fora dele.
- `cvx_choice($v,$choices)` exige escolha estritamente contida na lista; falha caso contrário.
- `cvx_clean($d)` valida e normaliza o payload visual. `$out` é o único conjunto que pode ser persistido; `$b` cada bloco, `$x` seus campos permitidos; `$k/$v` chave/valor; `$max` limita propriedades numéricas; `$s/$rule` são regras de inclusão/exclusão. Rejeita estruturas inesperadas e mais de 150 blocos. Sanea texto, URLs e cores; não trate esta função como sanitizador de HTML arbitrário.
- Os requires carregam os módulos render, admin, SEO, projetos/native e atualização uma vez no bootstrap. `ABSPATH` é verificado para impedir acesso direto.

### Estrutura _cvx

| Campo | Significado |
| --- | --- |
| title, description, social | Título de mecanismo de busca, descrição e título social |
| canonical, robots, schema | URL canônica, index/noindex e opção de schema WebPage/Article/Off |
| accent | Cor hexadecimal global quando usada no escopo geral |
| blocks | Lista ordenada de células, limite 150 |
| kind, text, url, media | Tipo/texto/URL e ID numérico de imagem ou menu, conforme bloco |
| span, tablet, mobile | Número de colunas de 12 para cada faixa |
| device | Vazio = sem ocultação; desktop/tablet/mobile = visibilidade restrita |
| color, bg, pad, size, width | Cor, fundo, padding/font-size em px e largura em % dentro de limites |
| slot, include, exclude, priority | Região, predicados de exibição, precedência; exclusão ganha |
| width, sidebar, columns, breadcrumb | Modo de largura, posição/ausência lateral, colunas de conteúdo (4–10) e presença de breadcrumb |

A largura tem dois sentidos em níveis diferentes, layout do modelo e estilo percentual do bloco. Nunca use _cvx para armazenar segredo, HTML executável ou configuração não validada.

## admin.php: painel e persistência

- Callback `admin_menu`: registra Convertion Visual para manage_options. `$hook` identifica a página e restringe o carregamento do CSS/JS. O callback de renderização cria o elemento #cvx.
- Callback `load-$hook`: prepara biblioteca de mídia, assets e contexto; `$id` item solicitado, `$items` catálogo autorizado, `$menus` mapa ID/nome, `$rev` últimas revisões sem autosave; `$settings` opções atuais ou proposta de lote, `$batch/$log` lote e registro autorizado. O objeto JS localizado CVX expõe api (REST de projetos), nonce REST, token AJAX, id, version (versão instalada), types/items/menus/locations/settings, slots/blocks/rev/data, dark, theme e provider. Nonces não substituem permissões e não devem ser exportados.
- Callback `wp_ajax_cvx`: verifica nonce cvx e manage_options antes de interpretar JSON `$p`; `$op` indica ação. Ação dark grava cvx_dark por usuário. setup exige edit_theme_options, valida `$s`, `$f/$b` páginas distintas publicadas, IDs de logo/ícone, `$loc` posições de menu, `$seo` escopos. Para páginas, posts e modelos, `$type/$cap` validam tipo e capacidade, `$id` existente ou novo, `$rev` revisão pertencente ao item, `$status` draft/publish, `$d/$args/$result` dados saneados, argumentos e ID/erro de gravação. A ação restore mantém status e cria revisões; publicar é explícito.

## render.php: regras e HTML público

- Filtro `convertion_base_editor_status`: apresenta estado active, contrato 1.0.0 e versão instalada.
- `cvx_score($rules,$c)`: pontua regras CSV para o contexto `$c` (type/object_id). `$score` maior correspondência; `$r` regra, `$id` objeto, `$tax/$term/$obj` taxonomia/termo/objeto WordPress. Pontuação 0 sem match, 1 all, 2 contexto, 3 termo/busca refinada, 4 ID.
- `convertion_editor_get_render_manifest($context)`: função do contrato; lista modelos publicados sem senha e escolhe um vencedor por slot. `$wins` guarda classificação [pontuação, prioridade, ID], `$matches` diagnósticos, `$resolved` estrutura de regiões. `$preview` autorizado pode substituir vencedor apenas na requisição. `$GLOBALS['cvx_matches']` alimenta aviso de disputa no admin bar. Não é armazenamento persistente.
- `cvx_preview_id()`: aceita ID e nonce na query apenas com capacidades, tipo e status válidos; devolve zero se não autorizado.
- Callback `template_redirect`: em prévia autorizada, evita cache e indexação. A constante DONOTCACHEPAGE é um sinal; o ambiente de cache deve respeitá-lo.
- `cvx_model($key)`: lê a chave cvx-N, revalida tipo, status, senha e autorização de prévia e retorna dados visuais.
- Filtro `convertion_base_layout`: combina propriedades permitidas do modelo com defaults `$base`; guarda `$GLOBALS['cvx_cols']` para CSS. `$key` é o ID sintético do modelo.
- Callback `wp_enqueue_scripts`: carrega public.css, JS de popup se requerido pelo tema; `$plan` é manifesto resolvido, `$n/$r` colunas, `$color` accent sanitizada. O CSS inline afeta somente grade e variável de cor.
- `cvx_render($d,$native)`: converte blocos já saneados em HTML. `$html` saída, `$used` impede duplicar o conteúdo nativo, `$b` bloco, `$t/$u/$id/$h` texto, URL, mídia e HTML daquele bloco; `$items/$p` posts públicos; `$style/$cls` estilo limitado e classes responsivas. `$native` vem dos filtros WordPress, não de texto cru do editor. Links e rótulos são escapados; o tema aplica wp_kses_post nos slots.
- Filtro `the_content`: não interfere fora de singular/loop principal ou em conteúdo protegido por senha; usa composição visual se existir.
- Filtro `convertion_base_render_slot`: integra modelo em região, recupera conteúdo nativo quando necessário, envolve popup; devolve `$html` original quando não há resultado.
- Callback `admin_bar_menu`: informa apenas ao administrador os slots com disputa; não muda precedência.

## seo.php: SEO sem duplicação deliberada

- `cvx_provider()`: identifica provedor externo por constantes conhecidas e pelo filtro cvx_external_seo; o retorno true desliga a camada própria.
- Callback `wp`: só roda em post/página singular não protegido e fora de admin/feed/prévia; `$id` é objeto e `$d` campos resolvidos por item > tipo > geral.
- Filtros aninhados `document_title_parts`, `get_canonical_url`, `wp_robots`: título, canônica restrita ao ID da requisição e noindex quando solicitado. Não força index contra a política nativa.
- Callback `wp_head`: constrói `$name/$url/$meta` para description e Open Graph, objeto `$obj` JSON-LD WebPage ou Article. Usa escape de atributos e codificação JSON; schema Off omite saída estruturada.

## projects.php: migração autorizada de conteúdo

- `cvx_require($ok,$message)`: valida condição e lança InvalidArgumentException se falso.
- `cvx_key($v)`: verifica chave estável ASCII de 1–64 caracteres.
- `cvx_hash($value)`: SHA-256 do JSON WordPress de um objeto. Não é assinatura de release nem autenticação; é digest de comparação.
- `cvx_fingerprint($id)`: digest de conteúdo, status, data, composição e snapshot nativo para detectar mudanças; `$p` é post atual.
- `cvx_find_key($key)`: busca _cvx_key inclusive em lixeira, falha diante de duplicata; `$list` IDs achados.
- `cvx_transfer_url($url)`: rejeita credenciais e parâmetros conhecidos de segredo. `$parts` componentes da URL. Não substitui revisão humana do pacote.
- `cvx_export_project($body)`: exporta 1–80 itens autorizados, composição e conteúdo nativo compatível, e configuração/menus opcionalmente. `$ids` IDs selecionados, `$out` envelope schema/origin/itens/menus/settings/media/terms. `$p/$d/$key/$native` post, composição, chave e snapshot; `$identity` mapeia mídia local para si para saneamento na exportação, `$s` configurações propostas, `$links` itens com alvos do pacote. Não exporta anexos binários.
- `cvx_text($v)`: saneia string de até 1024 bytes, usada em nomes/labels.
- `cvx_local_image($src,$map)`: resolve ID origem para anexo de imagem autorizado e existente; zero representa ausente.
- `cvx_prepare_project($body)`: valida schema, listas, duplicatas, acessos, URLs, mídia e taxonomias e prepara plano; `$p/$map` projeto/mapa, `$items/$menus/$s` dados, `$rows/$sources/$keys` linhas, tipos e conjunto de chaves, `$ctx` origem/links/mapa, `$menu_plan/$settings` menus e opções mapeadas. `$before` estado anterior incorporado para revisão; `$id` destino ou zero. Não grava.
- `cvx_menu_hash($id)`: digest de nome e itens/ordem de menu para comparar reversão.
- `cvx_reverse($log,$force)`: valida primeiro itens e menus inalterados; restaura estado anterior ou coloca novos rascunhos em lixeira; exclui menus criados. `$force` é interno, usado para compensar falha da própria gravação; não deve ser exposto por REST. `$before/$old` snapshot restaurado, `$mid/$hash` menu.
- `cvx_commit_project($plan)`: cria rascunhos e IDs, menus, remapeia referências e grava conteúdo/composição; `$batch` UUID, `$ids/$menus` mapas origem→destino, `$log` registro local de recuperação, `$r/$id/$src` linha/destino/origem, `$d/$native/$fields` conteúdo remapeado e campos permitidos, `$setup` proposta de identidade/leitura/SEO. Em exceção chama reversão compensatória; não é transação integral.
- `cvx_rest_access()`: exige HTTPS salvo localhost de laboratório, manage_options e edit_theme_options.
- `cvx_route($request)`: centraliza export/preview/apply/rollback. Valida JSON até 1 MiB. `$locked` sinaliza trava de exclusão mútua; `$body/$op` entrada/operação; `$digest` hash de usuário e plano; `$token` UUID da prévia de dez minutos; `$batch/$log` lote autorizado e confirmações explícitas. Retorna WP_Error 400 para dados inválidos e libera trava em finally.
- Callback `rest_api_init`: registra as quatro rotas POST sob conversion-visual/v1, com callback de permissão e processamento. Consulte Projetos.md para payloads e limites.

## native.php: subconjunto estático do Gutenberg

- `cvx_port_url($url,$ctx)`: resolve link para destino conhecido ou URL externa permitida. `$ctx` contém origin, links de origem e mapa de mídia. `$base/$anchor/$key/$host` partes normalizadas; links internos sem correspondência falham. O domínio cvx.invalid é só placeholder, nunca consultado.
- `cvx_finish_links($value,$ids)`: troca placeholders internos de origem pelo ID real de destino, usando query nativa.
- `cvx_block_piece($html,$ctx,$image)`: saneia trecho HTML estático, rejeita código/shortcode/comentários/embeds, limita tags/atributos; `$tags/$allowed/$safe/$processor` lista e processador de HTML do núcleo; `$src/$id/$url/$class` referência da imagem mapeada. Remove srcset/estilos e revalida links.
- `cvx_native_blocks($blocks,$ctx,$depth)`: percorre blocos permitidos recursivamente até profundidade 12, restringe atributos; `$name/$attrs/$keep` tipo/entrada/atributos aceitos; `$k/$v` propriedade e valor; `$image` ID original especial de core/image; `$piece` texto processado; ignora blocos dinâmicos recusando a importação.
- `cvx_native_html($html,$ctx)`: parseia/serializa o conteúdo sanitizado, limita 350.000 bytes e até mil marcadores de bloco; recusa shortcode residual.
- `cvx_term_record($tax,$id)`: gera slug de categoria/tag autorizada de origem.
- `cvx_dest_term($tax,$slug)`: acha termo de destino pelo slug e valida permissão; não cria automaticamente.
- `cvx_native_snapshot($id)`: captura post_content, post_excerpt, thumbnail e termos para exportação/restauração.
- `cvx_apply_native($id,$native)`: aplica ou remove imagem destacada e termos já verificados.
- `cvx_prepare_native($item,$ctx)`: prepara array `$n` de conteúdo, resumo, imagem e termos saneados; sem post_content, mantém conteúdo existente; modelo não pode usar esse campo.

## updater.php: transporte assinado

- `CVX_UPDATE_REPOSITORY/URI`: origem exata de atualização; não aceitar origem informada por visitante. `CVX_UPDATE_PLUGIN/SLUG`: nomes canônicos instalados. `CVX_UPDATE_CACHE`: prefixo do transient, com hash parcial de chave. `CVX_UPDATE_SENTINEL`: URL reservada incapaz de servir ZIP sem callback ativo. `CVX_UPDATE_MAX_MANIFEST/MAX_PACKAGE/HOSTS`: limites e hosts de redirecionamento. `CVX_UPDATE_PUBLIC_KEY` é fornecida em wp-config, nunca recebe valor padrão confiado do GitHub.
- `cvx_update_public_key()`: lê e valida base64 canônico e disponibilidade de verificador Ed25519. Sem chave retorna null.
- `cvx_update_version($value,$require_patch)`: exige versão estável numérica e tamanho limitado; mínimos podem omitir patch.
- `cvx_update_package_url($version)`: compõe a URL esperada do ZIP daquele tag; nunca usa caminho arbitrário de manifesto.
- `cvx_update_validate($raw,$encoded_signature,$key,$installed,$wp,$php)`: valida assinatura de bytes exatos, schema, campos, identidade, hash, versões e compatibilidade. `$signature` assinatura decodificada, `$m` metadados; devolve null se falha.
- `cvx_update_http_url($url)`: verifica protocolo, host permitido, porta e ausência de credenciais/fragmentos; `$p` URL parseada.
- `cvx_update_request($url,$limit,$file)`: busca manifesto/assinatura ou escreve arquivo temporário por streaming, valida cada redirecionamento, limita tamanho, assume TLS verificado; `$hop/$options/$response/$code/$location/$body/$size` tentativa, parâmetros, resposta e limites. Retorna WP_Error para falhas.
- `cvx_update_fetch($version)`: busca manifesto estável mais recente ou tag especificado; configuração pública `$key`, `$cache_key/$cached` cache por chave, `$raw/$sig` bytes e `$manifest` resultado. Revalida cache; busca por tag não usa cache.
- `cvx_update_offer($update,$plugin_data,$plugin_file,$locales)`: callback de update_plugins_github.com; mantém outros plugins intactos. Anuncia somente pacote verificado por URI, versão e compatibilidade, com URL reservada. `$m` manifesto.
- `cvx_update_download($reply,$package,$upgrader,$hook_extra)`: callback de upgrader_pre_download; identifica atualização exata deste plugin, rejeita URL diferente, exige assinatura do tag e compara SHA-256 `$hash`. Retorna WP_Error ou caminho temporário `$file` verificado. O próprio WordPress extrai e instala. Não altera preferência de autoatualização.

## editor.js: interface visual

- Variáveis de inicialização: `c=CVX` é contexto localizado do servidor; `root` elemento do painel; `base` URL interna; `id/params/item/type/model` identificação, filtros e modo; `data/blocks` estado ainda não persistido; `selected` índice do bloco; `device` faixa da prévia; `drag` índice/estado de arraste.
- `el(parent,tag,text,cls)`: cria elemento com texto via textContent e classe. `btn(parent,text,fn,cls)`: botão com callback. `link(parent,text,url)`: link. `field(parent,obj,k,label,opts,change)`: controle de formulário ligado à propriedade k em obj, com callback; opções podem selecionar, usar input ou textarea.
- `image(parent,obj,k,title,change)`: biblioteca de mídia + campo ID e thumbnail. `preview/show/a/frame/n` área, atualização, anexo, modal, input.
- `send(payload)`: AJAX autenticado ao servidor com nonce, trata sucesso/erro. `r/result` resposta HTTP e JSON.
- `seo(parent,obj,label)`: painel de campos SEO compartilhado.
- Barra `top`: navegação e alternância claro/escuro, ação com send não altera o tema público.
- Se Projects em URL: `form/chosen/picker` estado, itens e seleção; `api(op,payload)` REST autenticado; `action(name,fn)` botão com desativação durante chamada e erro; `preview` token pendente; `input/file/payload/out/batch` JSON, upload local limitado, parâmetros, diff e lote. Exportação baixa JSON local; apply/rollback exigem confirmação e resultado do servidor.
- Se Setup na URL: `s/pages/box` configurações, páginas publicadas e formulário; cria campos de identidade e SEO, mapeia menus, confirma lote e salva explicitamente.
- Sem item/tipo: `list/box/row` catálogo em três áreas. Navegação permite abrir conteúdo nativo em vez de editá-lo visualmente.
- `record/actions` título e barra do editor. `save(op,copy)` valida/solicita confirmação para retirar do ar, chama AJAX e navega ao ID salvo.
- `work/palette/stage/props/tools/canvas`: três colunas de paleta, prévia e propriedades, barra e região simulada. `move(from,to)` reordena blocos, `insert(kind,i)` insere bloco vazio com grade padrão.
- Eventos de drag/drop sobre palette/canvas: distinguem arraste de bloco novo e existente, `target/i` célula/posição; botão e teclado oferecem alternativa de ordenação.
- `paint()`: redesenha grade e células `n` para o dispositivo, calcula `span`, busca miniatura, controla seleção e drag. Prévia não representa todos os elementos dinâmicos do servidor.
- `draw()`: chama paint e monta propriedades para o bloco selecionado `b`; mudanças nos campos redesenham a prévia.
- A seção `settings` configura opções do modelo ou SEO do item; `choice/rev/sel` restauração; `patch/req` comparação e aplicação explícita de texto proposto, sem serviço de IA. Salvar é uma ação separada.

## popup.js e CSS

- Callback de cada .cvx-popup cria um dialog nativo. `box/dialog/close/previous` são elemento fornecido pelo tema, diálogo, botão fechar e foco anterior. Fechar restaura foco quando possível. Sem JS, a caixa original fica oculta.
- public.css: .cvx-row grade de 12 colunas, .cvx-cell célula, d*/t*/m* larguras por breakpoint, only-* visibilidade, .cvx-button botão, .cvx-popup/dialog apresentação. --cvx-accent pode receber cor global. O layout do tema é contratado via .cv-grid, .cv-right/.cv-left; evite redefinir classes de plugins terceiros.
- admin.css: escopa aparência a #cvx, classe dark e áreas de catálogo/editor; .bar ações, .catalog catálogo, .work/aside/main colunas, .canvas/.cell composição. A faixa desktop/tablet/mobile é simulada no editor; a renderização real usa CSS público. Revise contraste e ergonomia ao alterar.

## Persistência e ponto de extensão

| Chave | Onde | Finalidade |
| --- | --- | --- |
| _cvx | post_meta | composição visual/SEO, com revisões |
| _cvx_key | post_meta | chave estável de projeto importado |
| cvx_dark | user_meta | preferência visual individual |
| cvx_all, cvx_page, cvx_post | options | dados SEO e accent |
| cvx_batch_UUID | options, sem autoload | histórico local de lote e proposta de configuração |
| cvx_project_lock | options, sem autoload | trava de aplicação/reversão |
| cvx_preview_UUID | transient | digest da prévia; duração 10 min |
| cvx_signed_release_v1_HASH | site transient | bytes e assinatura dos metadados de atualização |
| blogname, blogdescription, site_icon, page_on_front/page_for_posts/show_on_front | options nativas | nome, identidade e leitura |
| custom_logo, nav_menu_locations | theme_mods nativos | logo e menus do tema atual |

Para inserir novo tipo de bloco, revise CVX_BLOCKS, cvx_clean, cvx_render, editor.js e exportação/importação; mantenha compatibilidade com drafts existentes. Se mudar schema de projetos ou contrato, documente migração, revise tema e atualização. Mudanças globais de conteúdo ou negócio demandam homologação separada; o atualizador só distribui código.
