# 📋 Rastreador de Candidaturas

Sistema web para organizar candidaturas de estágio e emprego: em que empresas
você se candidatou, em que etapa cada processo está e quais estão parados há
tempo demais.

Faz parte de um conjunto de ferramentas que construí para a minha própria busca
de estágio: o [Radar de Vagas](https://github.com/Guslherx) **encontra** as
vagas, e o Rastreador **organiza** as candidaturas.

Feito em **PHP puro + MySQL**, sem framework, para dominar os fundamentos.

## Funcionalidades

- **Contas de usuário**: cadastro, login e logout; cada pessoa só vê as próprias candidaturas
- **CRUD completo** de candidaturas: empresa, vaga, link, data, bolsa e observações
- **Funil de status**: Enviada → Teste online → Entrevista → Aprovado / Recusado
- **Troca rápida de status** direto na lista
- **Histórico** de cada mudança de status, com data e hora
- **Painel** com total, taxa de resposta, entrevistas em andamento e candidaturas paradas
- **Alerta de follow-up** para candidaturas sem novidade há 14 dias ou mais
- **Busca** por empresa ou vaga e **filtro** por status
- **Tema claro/escuro** automático e layout para celular

## Segurança

| Ameaça | Proteção |
|---|---|
| SQL Injection | Todas as consultas usam *prepared statements* (PDO, sem emulação) |
| XSS | Todo dado exibido passa por `htmlspecialchars`; links só aceitam `http(s)`, o que bloqueia `javascript:` |
| CSRF | Todo formulário `POST` (criar, editar, status, excluir, sair) tem token validado com `hash_equals` |
| IDOR (acessar dados de outro usuário trocando o id na URL) | Toda consulta filtra por `usuario_id`: candidatura alheia é tratada como inexistente |
| Senhas | Guardadas só como hash (`password_hash` / `password_verify`) |
| Sequestro de sessão | `session_regenerate_id` no login; cookie `HttpOnly` e `SameSite=Lax` |
| Exclusão acidental | Excluir só via `POST` + CSRF + confirmação (nunca por link `GET`) |

## Banco de dados

```
usuarios 1 ──── N candidaturas 1 ──── N historico_status
```

- Chaves estrangeiras com `ON DELETE CASCADE`: apagar uma candidatura apaga o histórico dela
- Índice em `(usuario_id, status)`, a combinação usada no painel
- Mudanças de status e o registro no histórico acontecem na **mesma transação**

## Estrutura

```
index.php            Painel: resumo, funil, busca e lista
candidatura.php      Formulário de criar/editar + histórico
status.php           Troca rápida de status (POST)
excluir.php          Exclusão (POST)
login.php · cadastro.php · sair.php
includes/
  bootstrap.php      Carrega tudo o que as páginas precisam
  config.php         Conexão via variáveis de ambiente (padrão: XAMPP)
  conexao.php        PDO com utf8mb4 e exceções
  helpers.php        Sessão, CSRF, escape, mensagens e formatação
  auth.php           Cadastro, login e logout
  candidaturas.php   Funções do CRUD, validação e resumo do painel
  topo.php · rodape.php
database/
  schema.sql         Tabelas
  demo.sql           Dados de demonstração
```

## Como rodar (XAMPP)

1. Ligue o MySQL do XAMPP:
   ```bash
   sudo /opt/lampp/lampp startmysql
   ```
2. Crie o banco e (opcional) os dados de demonstração:
   ```bash
   /opt/lampp/bin/mysql -u root < database/schema.sql
   /opt/lampp/bin/mysql -u root < database/demo.sql
   ```
3. Suba o servidor e abra `http://localhost:8000`:
   ```bash
   php -S localhost:8000
   ```

Com os dados de demonstração, entre com **demo@exemplo.com** / **demo1234**,
ou crie sua própria conta.

Para outro MySQL, defina as variáveis de ambiente `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`.

## Evolução do projeto

Começou como um CRUD simples que escrevi à mão para estudar PHP e MySQL (um
"bloco de pensamentos"). Nesta versão ele virou um sistema completo, e os
problemas da primeira versão foram corrigidos:

- Campo de edição abria vazio (lia uma coluna que não existia)
- Valor sem escape no formulário de edição (XSS)
- Exclusão por link `GET`, sem confirmação
- Sem validação de dados nem tratamento de id inexistente
- Conexão sem `utf8mb4` e sem modo de exceções

## Tecnologias

PHP 8 · MySQL/MariaDB · PDO · HTML · CSS

---

Desenvolvido por **Guilherme Vieira**, com apoio de IA (Claude) para planejar,
revisar e explicar o código.
