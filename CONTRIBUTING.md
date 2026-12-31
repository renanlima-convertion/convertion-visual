# Contribuir com o Convertion Visual

1. Faça fork/branch e mantenha alterações pequenas, explicáveis e testáveis. Leia README.md, Contrato.md, Projetos.md e docs/referencia.md.
2. Reproduza o problema em instalação de homologação com dados fictícios; não inclua banco de dados, conteúdo real, ZIPs de clientes, senhas ou tokens no repositório.
3. Escapar toda saída HTML; validar e sanitizar dados de entrada; revalidar capacidades no servidor, não confiar no JavaScript nem apenas no nonce. Preserve revisões e contrato de integração.
4. Teste PHP 8.1+ e WordPress 6.5+ (mínimos declarados), versão suportada recente, integração com o tema, cenário sem tema compatível, edição manual/nativa e desktop/tablet/celular. Para atualização, rode `tests/updater.php` conforme a referência de testes e simule manifestos inválidos, versões iguais/anteriores e ZIP corrompido.
5. No PR descreva motivo, arquivos, riscos, testes e o que não testou. Atualize README, referência e changelog. Não publique release automaticamente; o mantenedor valida e assina offline. Não use release como canal experimental.
