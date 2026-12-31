# Contribuir com o Convertion Visual

1. Faça fork/branch e mantenha alterações pequenas, explicáveis e testáveis. Leia README.md, docs/Contrato.md, docs/Projetos.md e docs/referencia.md.
2. Reproduza o problema em instalação de homologação com dados fictícios; não inclua banco de dados, conteúdo real, arquivos de clientes, senhas ou tokens no repositório.
3. Escapar toda saída HTML; validar e sanitizar dados de entrada; revalidar capacidades no servidor, não confiar no JavaScript nem apenas no nonce. Preserve revisões e contrato de integração.
4. Teste PHP 8.1+ e WordPress 6.5+ (mínimos declarados), versão suportada recente, integração com o tema, cenário sem tema compatível, edição manual/nativa e desktop/tablet/celular. Rode a ferramenta oficial Plugin Check e testes de regressão no WordPress.
5. No PR descreva motivo, arquivos, riscos, testes e o que não testou. Atualize README, referência e changelog. Não publique automaticamente; o mantenedor deve validar a versão conforme as diretrizes do WordPress.org.
