# Projetos • contrato conversion-visual/1

O nome público é Convertion Visual. Os identificadores históricos `conversion-visual/1` e `conversion-visual/v1` são mantidos intencionalmente para compatibilidade.

## Fluxo de trabalho

1. Aprove a composição, textos, hierarquia e comportamento responsivo do protótipo. Um operador autorizado ou agente com acesso explícito ao WordPress de homologação traduz a proposta para itens e blocos do schema abaixo. Não há conversão automática de uma captura, HTML, conversa ou arquivo de design. Não use dados de outro cliente.
2. No painel Convertion Visual → Projetos, selecione somente os itens desejados. Ative a inclusão do site apenas se precisar dos menus alocados e da configuração global. Exporte e revise o JSON antes de transferir. O arquivo limita-se a títulos, conteúdo nativo compatível, composição visual e campos permitidos. Não inclui contas, senhas de aplicação, tokens de sessão, banco, arquivos binários ou dados privados não selecionados. Não coloque segredos em textos ou URLs. Verifique links, canônicas e possíveis dados pessoais do próprio conteúdo.
3. No destino, envie imagens pela biblioteca nativa. Abra o JSON ou cole-o. Informe o mapa com ID de origem como chave e ID de anexo local como inteiro, por exemplo {"42":305}. Não há download automático. Revise links externos, URLs não representadas no projeto e nomes de menu já ocupados. Todos os IDs de regras e páginas de leitura devem pertencer ao pacote.
4. Validar e comparar retorna o plano normalizado. Cada linha inclui id de destino (zero para novo), name, data e before com valores anteriores para revisão. Antes de confirmar confira todos os campos, menus, dispositivos e URLs. Validade da prévia de dez minutos, vinculada à conta e ao plano. Aplicar rascunhos é uma operação separada. Guarde o identificador batch. Os menus são criados imediatamente no WordPress sem alterar as posições atuais. Os links de menus nativos são itens publicados, mesmo com o menu sem posição. Não aplique diretamente em produção.
5. Revise os rascunhos e teste os modelos na home. A publicação é manual pelo painel. Depois de publicar as páginas de leitura, abra o link de configuração do lote ou admin.php?page=cvx&setup=1&batch=UUID no wp-admin. Revise logo, favicon, menus, SEO e leitura antes de Salvar configuração. Essa alteração global separada não faz parte da reversão do lote. Faça backup das opções antes da ativação.
6. Para editar pelo mesmo projeto, envie somente os itens já importados em rascunho e marque a atualização. Preserve as chaves. Remova menus já criados e referências sem correspondência. Uma nova prévia é obrigatória. Itens publicados são protegidos. Reverter lote exige o usuário original, confirmação e itens não alterados. Rascunhos criados vão para a lixeira e os atualizados recuperam título e composição. Menus novos sem uso e inalterados são excluídos. Não há desfazer transacional de outras ações do WordPress. Uma edição posterior, até mesmo restaurada, pode invalidar a assinatura de um lote anterior. Guarde cópias e use a revisão individual se necessário.

## API

POST com Content-Type application/json para o endereço REST nativo do site seguido de conversion-visual/v1/projects/ e da operação. Exemplos de rota usam /wp-json/ em sites com permalinks. A interface usa rest_url. Requer manage_options e edit_theme_options, além das capacidades para cada item. No navegador use cookie autenticado e X-WP-Nonce emitido para wp_rest. Para integração externa use Application Passwords revogáveis do WordPress via HTTPS, sem colocar senhas no projeto ou no cliente JavaScript. HTTP só é permitido para hosts locais de laboratório. Revogue o acesso ao encerrar. A exportação/importação de projetos não chama serviços externos; o verificador de atualizações, quando habilitado, faz apenas solicitações aos assets públicos de release do GitHub.

### POST /wp-json/conversion-visual/v1/projects/export

    {"ids":[7,9,11,13],"site":false}

### POST /wp-json/conversion-visual/v1/projects/preview

    {
      "project":{
        "schema":"conversion-visual/1",
        "items":[
          {"key":"aurora-sobre","source":1,"type":"page","name":"Sobre","post_content":"<!-- wp:paragraph --><p>Conheça o estúdio.</p><!-- /wp:paragraph -->",
           "data":{"blocks":[{"kind":"Título","text":"Nossa história","span":8,"tablet":10,"mobile":12},{"kind":"Texto","text":"Como começamos"}],"schema":"WebPage"}},
          {"key":"aurora-hero","source":2,"type":"cvx_model","name":"Hero sobre",
           "data":{"slot":"hero","include":"id:1","exclude":"","priority":40,
                   "blocks":[{"kind":"Título atual"}]}}
        ],
        "menus":[],
        "settings":{},
        "media":{}
      },
      "map":{},
      "update":false
    }

O exemplo deve ser revisado para evitar repetir o título do loop nativo. Os tipos são page, post e cvx_model. source é um inteiro positivo único no arquivo. key é estável e aceita letras ASCII, números, hífen e sublinhado até 64 caracteres. Para itens ainda não importados o exportador deriva a chave da URL do site e ID. A primeira importação cria cópias em rascunho mesmo no mesmo site. Novas tentativas com as mesmas chaves bloqueiam por padrão.

Use o exportador como referência para os campos opcionais. Menus são listas planas de objetos com source, name e links. Cada link tem label, url e item (zero ou referência ao source de página ou post). Apenas menus atribuídos são exportados, vínculos fora da seleção e URLs de menu com parâmetros ou credenciais são omitidos. Confira links após a publicação. A configuração é uma proposta completa, não um patch. Crie antes da prévia as categorias e tags necessárias no destino com o mesmo slug. Referências desconhecidas bloqueiam a importação. Limites por solicitação de 1 MiB, 80 itens, 150 blocos por item e 8 menus com até 100 links cada.

### POST /wp-json/conversion-visual/v1/projects/apply

Envie o mesmo corpo do preview com duas propriedades adicionais de primeiro nível. Use o valor de preview devolvido pelo servidor e confirm igual a APLICAR RASCUNHOS. Nunca confirme sem a aprovação humana para aquele plano. O resultado contém batch, ids e menus mapeados e setup. A associação posterior das configurações exige o painel.

### POST /wp-json/conversion-visual/v1/projects/rollback

    {"batch":"UUID-do-lote","confirm":"REVERTER UUID-do-lote"}

O registro local cvx_batch_UUID guarda autor interno, horário, estado, cópias anteriores, hashes e proposta de opções sem autoload. Ele não é exportado. O processamento usa trava de aplicação e compensação de falhas, sem garantia de transação de banco ou de reversão de efeitos externos de outros plugins. Não faça mudanças simultâneas. Após interrupção fatal, um administrador deve verificar os dados e a trava cvx_project_lock antes de nova tentativa. Erros de validação devolvem 400. A autenticação e permissões podem resultar em 401 ou 403.

Referências oficiais [Autenticação REST](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/) e [Rotas e endpoints](https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/).

## Portabilidade de conteúdo nativo

Campos adicionais opcionais do schema v1 são origin na raiz e permalink, post_content, post_excerpt, thumbnail e terms no item. O exportador inclui conteúdo nativo somente em páginas e posts selecionados, sem senha, publicados ou em rascunho. Ao atualizar um rascunho sem post_content os campos nativos permanecem. Enviar string vazia limpa o corpo. A prévia inclui native e before.native. O administrador deve conferir os dois antes de confirmar. O corpo é gravado no WordPress, sem replicá-lo no metadado visual. O histórico de lote preserva corpo, resumo, destaque e termos dos rascunhos atualizados.

Blocos de parágrafo, título, lista, citação, imagem com ID, galeria com imagens internas, grupos, colunas, botões, tabela e alguns blocos estáticos simples do núcleo passam por parse_blocks, lista de permissões e serialize_blocks. O conteúdo clássico aceita HTML restrito. A política recusa blocos dinâmicos, padrões sincronizados, shortcode, HTML personalizado, formulários de terceiros e código executável. Atributos e estilos fora da lista são removidos. Revise a marcação no Gutenberg, em especial galerias, estilos e componentes complexos. A transferência não garante edição sem aviso de validação para qualquer versão de bloco.

O exportador registra os permalinks selecionados. A prévia representa links internos correspondentes por https://cvx.invalid/item/ID e a gravação os troca pela consulta nativa de página ou post do destino. Nenhum acesso de rede busca esses endereços. Links internos sem página correspondente podem impedir a importação. Não há substituição em texto livre. O mapa media enumera IDs de origem e tipos de uso. Em map, associe cada ID de mídia ao anexo de imagem local correto. A marcação de imagem usa a URL completa e o ID local e descarta srcset da origem. A biblioteca de mídia fica independente da reversão.

Para artigos, terms no item associa category e post_tag a listas de slugs. Na raiz, terms associa taxonomia e ID de origem ao slug para condições de modelo. Exemplo de raiz {"category":{"7":"design"}}. A importação de term:category:7 passa a usar o ID local de design. Não transfere usuários, autoria, datas de publicação, taxonomias personalizadas, relação de página-pai, hierarquias de menu ou metadados arbitrários de outros plugins.

