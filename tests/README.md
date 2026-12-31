# Testes de manutenção

Execute exclusivamente em laboratório descartável, sem base de produção. O harness usa Python 3.10+, Node e o wp-playground-cli (WordPress com SQLite e PHP compilado para WASM). Use uma pasta nova fora do repositório, permitindo baixar o WordPress no primeiro uso:

```sh
python3 tests/run-updater.py --lab ../cvx-test-2026 --playground wp-playground-cli
```

O script instala o ZIP atual em WordPress descartável pelo instalador nativo, cria uma atualização fictícia 1.0.2, gera chave Ed25519 somente em memória e substitui o transporte HTTP por respostas locais. Não envia mensagens ao GitHub nem publica uma release. Testa assinatura real, rejeições, redirecionamento, compatibilidade e downgrade, descoberta nativa, preferência de autoatualização, hash, verificação repetida e instalação da fixture. O teste 1.0.2 é específico de 1.0.1; ajuste as versões ao avançar. O resultado fica em result.json. O transporte HTTPS real, políticas de produção, MySQL e cron automático exigem validação independente em homologação. O Playground pode usar o verificador de compatibilidade Ed25519 do WordPress, e não a extensão nativa do PHP.
