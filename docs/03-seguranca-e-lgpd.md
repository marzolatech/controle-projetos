# 03 - Segurança e LGPD (rascunho v0.1)

Princípio: defesa em camadas. Nenhum sistema é invulnerável; o objetivo é reduzir superfície de ataque, detectar cedo, limitar dano e se recuperar rápido.

## 1. Limites da hospedagem compartilhada (importante)
Em hospedagem compartilhada não controlamos o sistema operacional, o isolamento entre contas nem o firewall. Por isso:
- Usar só para desenvolvimento, homologação e piloto com dados fictícios ou de baixo risco.
- Antes de dados reais de clientes: migrar para VPS/cloud dedicado, com SSH, firewall e backups sob nosso controle.
- Exigir da hospedagem: PHP 8.2+, SSH, HTTPS (Let's Encrypt), MySQL suportado, backups, datacenter informado (LGPD).
- Colocar Cloudflare (ou similar) na frente: WAF, proteção DDoS, rate limit.

## 2. Autenticação
- Senhas com Argon2id (`password_hash`), tamanho mínimo, verificação contra senhas vazadas.
- 2FA obrigatório (TOTP; futuramente passkeys/WebAuthn); códigos de recuperação de uso único, armazenados com hash.
- Bloqueio progressivo por tentativas (conta e IP), mensagens de erro genéricas.
- Sessão: cookie `HttpOnly`, `Secure`, `SameSite=Strict`; novo ID no login; expiração por inatividade; encerramento remoto de sessões.
- Recuperação de senha com token de uso único e curta validade.

## 3. Autorização e isolamento
- Permissão verificada no servidor em toda requisição (nunca confiar no front).
- Todo registro tem `empresa_id`; toda consulta filtra por empresa. Testes automatizados contra vazamento entre empresas.
- Privilégio mínimo; usuário do banco da aplicação sem permissão de DDL.

## 4. Proteção da aplicação (OWASP Top 10)
- SQL: somente PDO com prepared statements.
- XSS: escape de saída, CSP restritiva, sem JS inline.
- CSRF: token em toda ação que altera estado.
- Upload: lista branca de tipos, verificação de conteúdo, renomear arquivos, guardar fora da pasta pública, servir via PHP com checagem de permissão.
- Cabeçalhos: HSTS, X-Content-Type-Options, Referrer-Policy, Permissions-Policy.
- Rate limiting em login, recuperação de senha e API.
- Dependências: `composer audit`, Dependabot.

## 5. Dados
- TLS em todo tráfego.
- Criptografia de campos sensíveis (libsodium) e dos arquivos em repouso; chaves fora do repositório e da pasta pública.
- Backups diários cifrados, cópia fora do servidor, teste de restauração periódico.
- Segredos em arquivo/variáveis fora do `public_html`; nunca no Git.

## 6. Auditoria e logs
- Trilha de login, alterações, downloads, aprovações e acessos de auditor.
- Registros apenas inseridos (sem UPDATE/DELETE), com encadeamento de hash para detectar adulteração.
- Retenção conforme Marco Civil (logs de acesso) e política interna.

## 7. Desenvolvimento seguro
- Git privado, `main` protegida, merge só por pull request.
- CI: testes, análise estática (PHPStan/Psalm), varredura de segredos, `composer audit`.
- Revisão de segurança e pentest antes de dados reais.

## 8. Resposta a incidentes
- Plano escrito: detecção, contenção, avaliação, comunicação à ANPD e aos titulares (LGPD art. 48), lições aprendidas.
- Canal publicado para reporte de vulnerabilidades.

## 9. LGPD (checklist)
- Papéis: em geral a empresa cliente é controladora e nós operadores; formalizar em DPA.
- Mapeamento dos dados pessoais tratados (usuários, auditores) e base legal de cada um.
- Encarregado (DPO) nomeado e canal do titular.
- Direitos do titular: acesso, correção, exclusão, portabilidade.
- Minimização de dados; RIPD quando aplicável.
- Transferência internacional: verificar onde estão hospedagem, e-mail e CDN.

## 10. Documentos a produzir (com revisão de advogado)
1. Termos de Uso
2. Política de Privacidade
3. Política de Segurança da Informação
4. Contrato SaaS com SLA e responsabilidades
5. NDA / sigilo industrial e propriedade intelectual
6. DPA (acordo de tratamento de dados)
7. Política de retenção e descarte
8. Plano de resposta a incidentes
9. Termo de aceite eletrônico (registrar versão, data/hora, IP e usuário)

Aviso: rascunhos técnicos; a validade jurídica depende de revisão por advogado especializado em direito digital e LGPD.
