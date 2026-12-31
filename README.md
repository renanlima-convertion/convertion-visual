# Convertion Visual 1.0.1

Plugin de edição visual para páginas, posts e modelos, GPL-2.0-or-later. A versão 1.0.1 estende a versão inicial de homologação 1.0.0 com distribuição assinada. Teste em homologação antes de atualizar produção. Requer PHP 8.1+, WordPress 6.5+ com revisões e JavaScript. Teste com backup em staging. Instale WP Convertion Theme 1.0.0 e, em Plugins → Adicionar plugin → Enviar plugin, escolha o ZIP e ative. O diretório interno convertion-editor-visual atende à detecção do tema. Consulte Contrato.md para a especificação fornecida pelo tema.

## Comece aqui

Este plugin ajuda a criar e manter sites institucionais WordPress sem transformar o tema base em um conjunto rígido de páginas. O **tema** cuida do esqueleto e do fallback nativo; este **plugin** gerencia edição visual, identidade, menus, layouts, regras, SEO e portabilidade. A composição fica no banco de dados WordPress e não exige editar arquivos PHP para cada página.

- [Contrato com o tema](Contrato.md): posições, contexto e integração.
- [Guia de projetos](Projetos.md): exportação e importação de conteúdo autorizado, rascunhos, prévia e recuperação.
- [Referência de código](docs/referencia.md): arquivo por arquivo, finalidade de cada função, variáveis, callbacks, persistência e pontos de extensão.
- [Atualização segura](docs/atualizacoes.md): configuração única da chave pública, opções nativas de atualização, publicação assinada e recuperação.
- [Changelog](CHANGELOG.md): histórico de versões.

## Atualizações

Enquanto a seção Releases do GitHub estiver vazia, obtenha o [ZIP inicial 1.0.1](dist/convertion-visual-1.0.1.zip) pelo repositório oficial `renanlima-convertion/convertion-visual`, após autenticar o endereço do mantenedor por um canal confiável. Baixe também [SHA256SUMS](dist/SHA256SUMS); na pasta onde salvou ambos, execute `sha256sum -c SHA256SUMS` e só prossiga se o resultado indicar OK. O checksum verifica integridade, não autenticidade independente do repositório: confirme a procedência do ZIP antes de instalá-lo. Esse pacote inicial de bootstrap **não possui assinatura da chave de produção**, sendo uma instalação manual e confiável, realizada uma vez. A atualização posterior pelo WordPress exige a chave pública autenticada e futuras GitHub Releases estáveis assinadas conforme o guia abaixo.

A versão 1.0.1 possui mecanismo de descoberta e verificação de releases assinadas via GitHub. O WordPress oferece novas versões compatíveis e administra a instalação pelo próprio painel; se desejar, o administrador pode habilitar a opção nativa de atualização automática. A chave pública Ed25519 precisa ser instalada por canal confiável, uma vez, no wp-config.php. Sem essa configuração ou se o manifesto/hash for inválido, o atualizador falha fechado e não entrega pacote ao WordPress. Não há token do GitHub no WordPress nem assinatura automática a cada commit. Leia [todo o processo de publicação e atualização](docs/atualizacoes.md) antes de habilitar em produção. A primeira migração de 1.0.0 para 1.0.1 requer ZIP manual.

## Estrutura do repositório

| Arquivo ou pasta | Responsabilidade |
| --- | --- |
| convertion-editor-visual.php | Cabeçalho do plugin, tipos, slots, validação e inclusão dos módulos |
| admin.php + editor.js + admin.css | Painel de edição, mídia, formulários, AJAX e preferências |
| render.php + public.css + popup.js | Resolução de modelos, renderização, grade e exibição |
| seo.php | SEO/Open Graph/JSON-LD com detecção de plugins de SEO |
| projects.php + native.php | Exportação, prévia, aplicação de rascunhos, remapeamento e reversão |
| updater.php | Atualização nativa com assinatura Ed25519 e SHA-256 |
| tools/release.py | Empacotamento e assinatura offline por mantenedor |
| tests/ | Testes locais — não fazem parte do ZIP WordPress |
| docs/ | Guia de atualização e referência para manutenção |
| Contrato.md, Projetos.md | Contratos técnicos versionados |
| CONTRIBUTING.md, SECURITY.md, CHANGELOG.md, LICENSE | Contribuição, comunicação responsável, histórico e licença |

## Operação

1. Administradores com manage_options abrem Convertion Visual. Claro / escuro grava uma preferência individual. Em Configurar site escolha nome, descrição, mídia, páginas publicadas distintas e menus existentes. Crie os menus no link do WordPress e volte para atribuí-los. A página de posts só tem efeito com início estático.
2. Crie ou abra página ou post, arraste blocos ou clique para inserir e use as setas para ordenar. As colunas somam 12 por linha em cada dispositivo. Campos vazios usam o padrão. A prévia do canvas é aproximada. Acesse Ver no site para conferir a gravação no contexto real. Os blocos dinâmicos usam dados do servidor. Use WordPress no catálogo para editar o conteúdo nativo, categorias, imagem destacada e demais campos. O bloco Conteúdo posiciona o texto nativo uma vez, por padrão no fim. Os elementos visuais ficam no metadado revisionável _cvx. Conteúdo exclusivamente visual deixa de aparecer ao desativar o plugin, mas permanece salvo.
3. Publicar grava imediatamente. Rascunho em item publicado retira do ar. Alterações locais se perdem ao sair. Restauração afeta nome e metadado visual, incluindo regras e SEO, mantendo o status. Edição visual limitada a publicados e rascunhos. Até 150 blocos. Não há bloqueio de edições simultâneas.
4. Modelos são do tipo cvx_model. Duplicar cria rascunho. Testar na home força a posição da cópia salva para o administrador com nonce. Use somente em ambiente sem cache de páginas autenticadas. Para testar outras URLs publique em homologação. navigation e footer substituem regiões completas, ocultando menus internos. content substitui o loop. Inclua Título atual e Conteúdo em singulares e Artigos em listas. O tema filtra o HTML do modelo com wp_kses_post, o que pode retirar formulários, embeds ou atributos. Prefira loop nativo nesses casos. Para sidebar e breadcrumbs, habilite-os também em um modelo layout. A home não mostra breadcrumbs. Lateral vincula menu lateral. Seção é um título de seção em grade plana, sem aninhamento livre.
5. Incluir e Excluir aceitam listas por vírgulas, qualquer correspondência vale. Excluir vence. all vale no site, front_page para início estático, home para índice, page inclui início estático, single para artigo, singular para individuais, archive para arquivos, category, tag, author, date, search, empty, results, 404, index, id:42 para singular e term:category:3 para termo ou seu conteúdo. Ordem por ID alvo, termo/busca refinada, contexto, global. Empates por maior prioridade depois maior ID. Uma posição tem um vencedor, inclusive popup. A barra administrativa sinaliza disputas. Modelos não publicados ficam fora da seleção normal. Controles de dispositivo usam CSS no bloco, sem trocar vencedor por agente de usuário. Título atual, Conteúdo e Artigos ficam disponíveis em todos os dispositivos.
6. SEO em páginas e posts públicos sem senha herda item, tipo e geral. Não reutilize canonical global em conteúdos distintos. Index segue as restrições do WordPress. Off desliga schema. Metadados sociais usam imagem destacada. A detecção por constantes de Yoast, Rank Math, AIOSEO, SEOPress e The SEO Framework pode ser complementada pelo filtro cvx_external_seo. Confira o HTML final. Não há garantia de ranking.
7. Revisar proposta de texto aceita sugestão manual para o bloco selecionado, compara antes e depois e exige confirmação antes de aplicar ao canvas. Uma futura integração poderá preencher essa entrada mediante solicitação, limitando-se à substituição textual de até 5000 caracteres. Salvar continua explícito. Não há provedor, credenciais, geração autônoma ou execução de código.

## Onde mexer no código

| Quero alterar... | Funções de partida |
| --- | --- |
| Blocos permitidos, validação e modelos | `CVX_BLOCKS`, `CVX_SLOTS`, `cvx_clean`, `cvx_score`, `convertion_editor_get_render_manifest` |
| HTML final e grade | `cvx_render`, `cvx_model`, `the_content`, `convertion_base_render_slot` |
| Editor visual | `el`, `field`, `image`, `send`, `save`, `move`, `insert`, `paint`, `draw`; callback AJAX em admin.php |
| SEO | `cvx_provider` e callbacks do hook wp |
| Migração, regras e recuperação | `cvx_export_project`, `cvx_prepare_project`, `cvx_commit_project`, `cvx_reverse`, `cvx_route`, `cvx_fingerprint` |
| Conteúdo nativo | `cvx_native_html`, `cvx_native_blocks`, `cvx_prepare_native`, `cvx_port_url`, `cvx_finish_links` |
| Atualização e segurança de distribuição | `cvx_update_offer`, `cvx_update_validate`, `cvx_update_download`, `cvx_update_request`, `cvx_update_fetch` |

Os nomes acima são os primeiros pontos para investigar uma manutenção. **[A referência detalhada](docs/referencia.md)** explica todos os demais métodos, hooks, parâmetros e variáveis locais, incluindo os campos de `_cvx`, persistência, estruturas JS e integração. Não é necessário adivinhar o papel dos nomes curtos encontrados no PHP.

## Desenvolvimento e manutenção

Mantenha a pasta de instalação convertion-editor-visual e o arquivo principal com o mesmo nome para integração com o tema e atualizações. Instale o plugin apenas de pacote confiável em WordPress descartável com PHP 8.1 ou acima. Antes de alterar, consulte a referência que explica todas as funções e principais variáveis, inclusive armazenamento e callbacks. Execute os [testes de atualização em ambiente descartável](tests/README.md) antes de alterar o verificador. Para contribuições veja [CONTRIBUTING.md](CONTRIBUTING.md); para vulnerabilidades [SECURITY.md](SECURITY.md).

A publicação não deve conter dados reais de cliente, credenciais, arquivos wp-config.php, backups, dumps, fixtures de produção ou chaves privadas. As ferramentas de release e os testes pertencem ao repositório, não ao pacote de código que roda no servidor. O contrato tema/editor permanece em 1.0.0 apesar da evolução do plugin. O nome público correto é Convertion Visual; para preservar compatibilidade com projetos já existentes, os identificadores técnicos históricos `conversion-visual/1` (schema) e `conversion-visual/v1` (namespace REST), o diretório/arquivo `convertion-editor-visual/convertion-editor-visual.php` e os metadados/opções `cvx` não mudaram.

## Integração e limites

convertion_editor_get_render_manifest resolve a consulta atual uma vez no fluxo do tema. IDs cvx-N identificam modelos. render.php trata condições, layout, slots e composição. admin.php usa admin-ajax.php com nonce, capacidades e validação, com API de projetos separada em projects.php. seo.php usa as APIs de título, canonical e robots. Sem o tema compatível, o plugin ainda pode filtrar o conteúdo singular, mas não fornece regiões. Não desinstala dados. O catálogo e a seleção de modelos carregam todos os itens relevantes, sem paginação. Avalie desempenho em grandes acervos. Interface em português, sem catálogo gettext completo. Validação de acessibilidade e compatibilidade ainda parcial.

## Projetos

Em Projetos exporte uma seleção para JSON e valide um pacote antes de aplicar. Leia Projetos.md para o contrato da API REST, limites e recuperação. O arquivo transfere a composição visual e um subconjunto seguro do conteúdo nativo, inclusive parágrafos, títulos, imagens e links internos mapeados. Requer envio local das imagens e categorias e tags de destino pré-existentes. Não substitui um backup. Publicação e ativação das configurações são manuais.


## Licença

GNU GPL, versão 2 ou superior. Consulte LICENSE. WordPress é um projeto independente; não há afiliação oficial com WordPress.org.
