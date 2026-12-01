# Relatório de segurança

Data: 01/12/2026. Escopo: aplicação Laravel + Inertia (código deste repositório) e configuração de produção na Hostinger.
Os testes de intrusão foram feitos **somente em ambiente local** (nenhum teste destrutivo em produção).

## Resumo

- **Testes automatizados:** 112 (782 verificações), todos passando, incluindo testes de intrusão baseados no OWASP Top 10 e no OWASP API Top 10.
- **Dependências:** `composer audit` e `npm audit` não apontam nenhuma vulnerabilidade conhecida.
- **Análise estática:** Larastan nível 5. O único bug real encontrado foi corrigido; os demais apontamentos são inferência de tipos (casts de enum e relações genéricas), descritos na seção "Riscos residuais".
- **Vulnerabilidades críticas ou altas conhecidas sem tratamento:** nenhuma.

## Vulnerabilidades encontradas e corrigidas durante o desenvolvimento

| # | Achado | Severidade | Correção |
|---|---|---|---|
| 1 | As imagens privadas saíam com `Cache-Control: public` (padrão do `BinaryFileResponse`): a CDN da Hostinger poderia armazená-las e servi-las a visitantes | Alta | `setPrivate()` + `Vary: Cookie`; teste automatizado |
| 2 | A rota padrão `storage/{path}` do Laravel 13 servia o disco privado (por URL assinada) | Média | `serve => false`; teste que confere se toda rota de escrita está no grupo `web` |
| 3 | Um listener de cache que retornava `false` interrompia o listener de auditoria (exclusões não eram auditadas) | Média | Closures sem retorno; teste |
| 4 | O login revelava a existência da conta pelo tempo de resposta (hash falso inválido) | Baixa | Verificação contra um hash Argon2id real gerado na hora |
| 5 | A CSP `upgrade-insecure-requests` quebrava fluxos em HTTP local | Baixa | Enviada só em HTTPS |
| 6 | Faltava a relação `DeliveryZone::store` (erro 500 em Minha conta) | Funcional | Corrigido; teste |
| 7 | Carregamento parcial de `Store` causava erro 500 em Configurações | Funcional | Modelo completo; teste de todas as páginas do painel |

## Testes de intrusão executados (todos aprovados)

| Ataque testado | Resultado |
|---|---|
| Burlar idade: data futura, inexistente ou inválida, menor com a caixa marcada, campos `age`/`is_adult` forjados, 17 anos e 364 dias, 29/02, data alterada direto no banco | Recusado no servidor; o catálogo continua bloqueado após a alteração no banco |
| Escalada no cadastro (`role`, `roles`, `status`, `email_verified_at`, `permissions`) | Ignorados; sempre Cliente pendente |
| Gerente promovendo a si mesmo ou outros para Proprietário/Super Admin; gerente gerenciando superior; proprietário delegando permissão que não possui | Recusado e auditado |
| IDOR: pedido, carrinho e endereço de outro cliente; produto, pedido e auditoria de outra loja; número sequencial do pedido | 404 |
| Entregador atualizando entrega de outro entregador | 403 |
| Cozinha alterando preço / acessando pedidos completos | 403 (o preço não muda) |
| Visitante acessando catálogo, carrinho, checkout e imagens (HTML e JSON) | 302 para o login / 401; nenhum dado de produto |
| Páginas públicas expondo nome, preço ou ID de produto | Nenhuma ocorrência |
| Manipulação de preço, total, taxa, `user_id` e `status` no checkout | Ignorados; recalculados no servidor |
| Estoque insuficiente (produto e variação), loja fechada, produto despublicado, endereço fora da área ou de outro cliente | Pedido recusado |
| SQL injection na busca (`' OR 1=1 --`, `%`, `_`, `DROP TABLE`) | Sem efeito; consultas parametrizadas e curingas escapados |
| XSS em nome e descrição de produto e no formulário de contato | Escapado (JSON da página com `JSON_HEX_TAG`, React escapa a saída, CSP com nonce) |
| Upload: PHP com extensão `.jpg`, SVG, imagem com PHP anexado, nome com `../` | Recusado ou re-codificado em WebP com nome UUID; o payload é descartado |
| `image_path` forjado (`../../.env`) | Ignorado (não preenchível em massa) |
| Força bruta / credential stuffing | Bloqueio após 5 tentativas mesmo com a senha correta |
| Enumeração de contas (login, cadastro, recuperação de senha, reenvio de verificação) | Mesma resposta para conta existente ou não |
| Reuso de token de redefinição de senha e de link de verificação; link adulterado ou expirado | Recusado / sem efeito |
| Adulterar auditoria (model, SQL direto, rota) | Bloqueado (exceção + trigger); após remover o trigger, a cadeia HMAC detecta o registro alterado |
| Injeção de fórmula na exportação CSV (`=HYPERLINK`) | Neutralizada com apóstrofo |
| Acessos negados em massa | Bloqueio temporário (429) + alerta crítico |
| CSRF | Middleware `PreventRequestForgery` ativo em todas as rotas de escrita (verificado por teste) |

## Controles implementados (por categoria)

- **Autenticação:**
  - senhas com Argon2id (hashes antigos são migrados no login) e política de no mínimo 10 caracteres com maiúsculas, minúsculas e números;
  - regeneração da sessão no login, sessão criptografada e cookies `HttpOnly`, `Secure` e `SameSite=Lax`;
  - expiração da sessão em 120 min, "lembrar-me" com token rotativo do Laravel e logout que invalida a sessão e o token CSRF;
  - revogação de sessões ao trocar a senha, mudar perfil ou suspender a conta, além do botão "encerrar outras sessões".
- **2FA (TOTP, RFC 6238):** obrigatório para o Super Administrador e opcional para a equipe; códigos de recuperação de uso único guardados com hash; reautenticação para operações críticas.
- **Autorização:** RBAC com permissões por loja (`permission:` em cada rota do painel), revalidação nos controllers e serviços, hierarquia anti-escalada e isolamento por loja (seção 4 de [ACESSO-E-AUDITORIA.md](ACESSO-E-AUDITORIA.md)).
- **Entrada de dados:** Form Requests em todas as escritas; nada é preenchido em massa em campos sensíveis (`status`, `email_verified_at`, papéis, totais e status de pedidos são `forceFill` controlados no servidor); `Model::shouldBeStrict()` em desenvolvimento.
- **Banco de dados:**
  - acesso somente pelo backend, por `127.0.0.1` (o MySQL da Hostinger está com "Conexões externas: desativado");
  - credenciais apenas no `.env` do servidor (`chmod 600`, fora da web, fora do Git);
  - CHECK constraints, chaves estrangeiras, transações com bloqueio de linha e triggers de append-only na auditoria.
- **Arquivos:** imagens em disco privado, re-codificadas, servidas com autorização; `.htaccess` bloqueia arquivos ocultos; o código fica fora do document root.
- **Cabeçalhos:** CSP com nonce, HSTS, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP; `X-Powered-By` removido.
- **Erros:** `APP_DEBUG=false` em produção; páginas de erro sem detalhes técnicos; logs sem senhas nem tokens (o Laravel não guarda campos sensíveis na sessão após erros de validação).
- **CORS:** não há API de origem cruzada; todas as requisições são same-origin, com cookies e CSRF.

## Riscos residuais e recomendações

1. **E-mail transacional não configurado** (`MAIL_MAILER=log`): sem SMTP, clientes não recebem o link de verificação e o cadastro fica sem efeito prático. **Ação:** criar uma caixa de e-mail no hPanel e preencher `MAIL_*` no `.env` do servidor (ver [DEPLOY.md](DEPLOY.md)).
2. **A maioridade é autodeclarada** (data de nascimento). Ela é verificada matematicamente, mas não comprova identidade. **Mitigação:** conferência de documento na entrega ou retirada (informada nos Termos e no painel do entregador). Para comprovação on-line, contratar um provedor de verificação documental.
3. **Imutabilidade da auditoria** depende do controle de quem tem acesso administrativo ao banco e à `APP_KEY` (ver seção 7 de [ACESSO-E-AUDITORIA.md](ACESSO-E-AUDITORIA.md)). Recomenda-se exportar periodicamente para um armazenamento WORM externo.
4. **Usuário do banco com privilégios amplos no próprio schema:** a Hostinger compartilhada concede `ALL PRIVILEGES` no banco ao usuário da aplicação e não permite criar um usuário só com DML pelo hPanel. As migrations precisam de DDL. Avaliar um VPS se for necessário separar os usuários de migração e de execução.
5. **Firewall e portas** são gerenciados pela Hostinger (hospedagem compartilhada). O banco não é exposto externamente.
6. **Sem antivírus nos uploads:** mitigado pela re-codificação obrigatória em WebP, que destrói payloads.
7. **Larastan nível 5:** cerca de 200 apontamentos de inferência de tipos (casts de enum e relações sem PHPDoc genérico). Os testes provam o comportamento; tratar como dívida técnica, adicionando PHPDoc `@property` e generics.
8. **Pagamento on-line não implementado** (pagamento presencial). Integrar um gateway exigirá uma revisão de segurança específica (webhooks assinados, idempotência).
9. **Validação jurídica:** a venda on-line de acessórios para tabacaria deve ser validada por advogado (Lei 9.294/96, RDC ANVISA 855/2024 e legislação estadual). O sistema mantém a regra de que só produtos com classificação jurídica **aprovada** podem ser publicados.

## Manutenção contínua

- A cada atualização: `composer audit`, `npm audit`, `php artisan test` e `vendor/bin/phpstan analyse`.
- Verificar a integridade da auditoria diariamente (agendada) e revisar os eventos críticos e suspeitos no painel semanalmente.
- Trocar a senha do banco e a `APP_KEY` se houver suspeita de vazamento. Trocar a `APP_KEY` invalida sessões, segredos de 2FA e a verificação da cadeia da auditoria; nesse caso, exporte a auditoria antes da troca.
