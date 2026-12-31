# Atualização segura do Convertion Visual

## Como funciona (usuário do WordPress)

A instalação inicial confiável é a versão 1.0.1 ou posterior. Se estiver na 1.0.0, a migração inicial exige instalar o ZIP 1.0.1 manualmente uma vez, após backup e revisão da procedência. Use a pasta interna `convertion-editor-visual` e preserve o nome do arquivo principal. Não instale o ZIP "Source code" do GitHub: ele não foi preparado como pacote WordPress.

1. O mantenedor gera uma chave de assinatura Ed25519 offline e fornece somente a **chave pública base64** por canal confiável, independente do repositório. Nunca copie uma chave de uma página ou release sem verificar a procedência.
2. Com backup do arquivo `wp-config.php`, um administrador de infraestrutura configura uma única vez, antes do carregamento de `wp-settings.php`:

   ```php
   // Exemplo ilustrativo; substitua pelo valor AUTENTICADO de 44 caracteres.
   define('CVX_UPDATE_PUBLIC_KEY', 'CHAVE_PUBLICA_BASE64_VERIFICADA');
   ```

   Não compartilhe o arquivo `wp-config.php`: contém credenciais e senhas.
3. Em **Painel → Atualizações**, o próprio WordPress verifica se existe release mais nova, estável, compatível com PHP e WordPress. A atualização só é oferecida se o manifesto tiver assinatura válida e corresponder a este repositório.
4. Depois de testar em homologação com backup, poderá usar o controle nativo **Plugins → Convertion Visual → Ativar atualizações automáticas** (ou painel de rede, se aplicável). O plugin não modifica essa opção nem impõe cron próprio. Se o WordPress estiver configurado para proibir alterações de arquivos ou atualizações de fundo, essa política prevalece. É possível continuar atualizando pelo botão do próprio WordPress, sem baixar ZIPs a cada versão.
5. O verificador busca novamente a assinatura do tag anunciado no momento da instalação, baixa o ZIP em arquivo temporário, confere SHA-256 e só então o entrega ao instalador nativo. O WordPress gerencia permissões, extração e backup temporário da atualização. Não substitui backup completo nem garante rollback de dados ou código de terceiros.

**Sem chave pública verdadeira, sem verificador Ed25519 disponível, sem conexão HTTPS, sem release assinada ou se qualquer validação falhar, não haverá instalação automática.** O site continua usando a versão existente. Plugins inativos não executam as próprias verificações; ative o Convertion Visual para usar o recurso. Mesmo se uma resposta de atualização antiga persistir após desativação, o URL reservado `convertion-update.invalid` não fornece nenhum ZIP. Não tente liberar esse domínio na hospedagem. Para corrigir sem verificador ativo, use um pacote verificado manualmente.

## Publicação de uma nova versão (mantenedor)

O repositório é público, mas **a autorização para assinar e publicar é restrita ao mantenedor**. Um PR ou commit não vira atualização automaticamente. Use branch protegida, revisão de código, MFA e backup. Não guarde a chave privada em Git, GitHub Actions, banco, WordPress, ZIP, chat, documentos, logs ou pasta do projeto. Se necessário, guarde uma cópia cifrada sob custódia do mantenedor, com acesso independente ao GitHub.

### Primeira configuração, numa máquina de assinatura confiável

Pré-requisitos: Python 3.10+ e OpenSSL 3.x. Os comandos a seguir usam uma pasta **fora** do repositório, com acesso restrito. O OpenSSL solicitará uma senha local para cifrar a chave; não digite a senha como argumento de terminal.

```sh
umask 077
mkdir -p "$HOME/.convertion-release-keys"
openssl genpkey -algorithm ED25519 -aes-256-cbc -out "$HOME/.convertion-release-keys/editor.pem"
python3 tools/release.py public-key --key "$HOME/.convertion-release-keys/editor.pem"
```

Distribua apenas o resultado base64 de 32 bytes (44 caracteres). A chave pública é a âncora de confiança e deve ser autenticada antes de ser incluída em cada WordPress. A privada é irrecuperável se perdida sem backup; não gere novamente em cada versão. O tema possui chave independente.

### A cada versão

1. Teste o código em homologação. Atualize o cabeçalho `Version` e `CVX_VERSION` juntos (sem alterar o contrato com o tema 1.0.0 nem o schema de projetos, salvo migração deliberada e documentada); atualize `Requires at least` e `Requires PHP` se necessário. Atualize CHANGELOG.md. Revise a lista `RUNTIME` em `tools/release.py` sempre que criar ou remover arquivos que devem ir ao WordPress.
2. Crie o commit e tag estável `vX.Y.Z`. Verifique que está empacotando o código revisado daquele tag, não arquivos locais ainda não commitados.
3. Execute, indicando a versão real no nome do pacote, por exemplo 1.0.2:

   ```sh
   python3 tools/release.py build --out ../release-1.0.2
   python3 tools/release.py sign --zip ../release-1.0.2/convertion-visual-1.0.2.zip --key "$HOME/.convertion-release-keys/editor.pem" --out ../release-1.0.2
   ```

   A ferramenta usa lista explícita de arquivos, valida o ZIP, gera o manifesto com hash, assina os bytes exatos, verifica a assinatura localmente e não sobe nada. Examine os três arquivos resultantes. São somente `convertion-visual-1.0.2.zip`, `update.json` e `update.sig`.
4. No GitHub, crie uma Release do tag `v1.0.2`, inicialmente em rascunho. Anexe **todos os três arquivos** com os nomes exatos. Revisando arquivo, versão, changelog, compatibilidade e segurança, publique como release estável mais recente (não como prerelease). Ative releases imutáveis/proteção de tags e branches, se fornecido pela conta. Não reutilize tag nem substitua um ZIP já assinado. Correções são nova versão.
5. Teste o canal em WordPress de homologação com a chave pública já configurada, compare a versão instalada e confira a recuperação dos dados e layout. Só depois habilite atualização automática nos demais sites.

O manifesto é JSON com exatamente estas sete chaves (exemplo **não publicável**, hash ilustrativo):

```json
{
  "schema": 1,
  "repository": "renanlima-convertion/convertion-visual",
  "version": "1.0.2",
  "requires_wp": "6.5",
  "requires_php": "8.1",
  "package": "https://github.com/renanlima-convertion/convertion-visual/releases/download/v1.0.2/convertion-visual-1.0.2.zip",
  "sha256": "0000000000000000000000000000000000000000000000000000000000000000"
}
```

O manifesto assinado não deve ser reformatado após assinatura: `update.sig` é a assinatura Ed25519 dos **bytes exatos** de `update.json` (base64 de 64 bytes, tolera apenas espaço externo). O hash é do ZIP final (não dos arquivos descompactados). O verificador não utiliza URLs fora do repositório para a etapa inicial; só aceita redirecionamentos HTTPS seguros a hosts GitHub conhecidos e validados pelo WordPress. O manifesto tem limite de 8 KiB, assinatura de 256 bytes e ZIP de 32 MiB; o download é limitado e em streaming. Não envia senhas, conteúdo, informações de clientes ou tokens ao GitHub.

### Cache, erros e investigação

O WordPress tem seu próprio agendamento/cache. O Convertion Visual guarda bytes do manifesto + assinatura por até uma hora (cache de rede, por chave pública); erros são rechecados após cache curto de cinco minutos, além do agendamento do núcleo. A instalação não usa esse cache, solicita os dois assets específicos do tag e verifica novamente. Se uma release posterior for publicada, a próxima checagem do WordPress passa a anunciá-la. Não há downgrade para versão igual ou anterior à instalada. Pre-releases não entram neste canal.

Se a atualização não aparecer, confira a chave pública, presença de todos os assets, release marcada como latest, versões mínimas, extensão sodium (ou compatibilidade fornecida pelo WordPress), pasta correta, HTTPS e conectividade com o GitHub. Utilize **Painel → Atualizações → Verificar novamente**; aguarde cache. Em produção, mantenha o log sem detalhes sensíveis; no staging, observe o erro do instalador. Não desative assinatura ou SSL para corrigir falha.

### Segurança residual e recuperação

A assinatura com chave privada offline protege contra adulteração de pacote, inclusive uma troca de arquivos no GitHub sem a chave privada. Não garante que código legítimo assinado seja isento de falhas. Um invasor que roube a chave privada pode assinar código malicioso. Se perder/suspeitar de comprometimento, retire a constante antiga (bloqueia atualizações), desabilite autoatualização e distribua nova chave pública por um canal confiável; não aceite rotação de chave automaticamente pelo mesmo servidor. O WordPress deve ser atualizado, mantido com permissões restritas, MFA, backups e revisão de plugins. Um invasor com execução PHP no mesmo WordPress pode contornar qualquer proteção de plugin. A checagem não detecta se o GitHub ficou retendo uma versão antiga e não substitui monitoramento independente; pode haver atraso até o cron, cache e rede permitirem checar. Se a versão já instalada exigir reversão operacional, restaure pelo backup verificado — o atualizador intencionalmente rejeita versões menores.

## Referências

- [Cabeçalho Update URI](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/)
- [Filtro de descoberta de atualizações de terceiros](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/)
- [Filtro de pré-download no instalador nativo](https://developer.wordpress.org/reference/hooks/upgrader_pre_download/)
- [HTTP API segura](https://developer.wordpress.org/reference/functions/wp_safe_remote_get/)
- [Configuração WordPress](https://developer.wordpress.org/advanced-administration/wordpress/wp-config/)
