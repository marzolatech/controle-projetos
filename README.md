# Controle de Projetos Industriais

Sistema web (Laravel 13, PHP 8.4, MySQL) para controle de projetos de indústrias, com foco em segurança, LGPD e aderência às normas ISO 9001 e ISO 27001 (esta última como padrão de construção).

Documentação do projeto: pasta [`docs/`](docs/) (escopo, segurança e LGPD, registro de decisões).

## Regras de trabalho

- `main` é protegida: toda mudança entra por pull request.
- Nenhum segredo no repositório. Senhas e chaves ficam no gerenciador de senhas, nos *secrets* do GitHub e no `.env` do servidor.
- Toda decisão relevante é registrada em `docs/04-decisoes.md`.

## Desenvolvimento local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
vendor/bin/pint        # estilo de código
```

Os testes usam SQLite em memória (definido no `phpunit.xml`); não precisam do MySQL.

## Ambientes

| Ambiente | Endereço | Observação |
|---|---|---|
| Homologação | https://homolog.marzolatech.com.br | Hospedagem compartilhada Locaweb, só dados fictícios, acesso por senha |
| Produção | a definir | Só com dados reais depois da migração para ambiente dedicado (ver `docs/04-decisoes.md`) |

## Estrutura no servidor (homologação)

```
/home/marzolatech1/
  homolog-app/            código do Laravel, fora da web (inclui .env e .htpasswd)
  public_html/homolog/    conteúdo de public/ (raiz do subdomínio)
```

## Como o deploy funciona

O deploy é **manual** e só funciona com a **janela de SSH aberta** no painel da Locaweb (o SSH fecha sozinho depois de 3 horas). O FTP da hospedagem não tem criptografia, então não é usado.

1. No painel da Locaweb, abrir o SSH.
2. No GitHub: *Actions → Deploy homologação → Run workflow*. Opções:
   - **simulação** (marcada por padrão): mostra o que mudaria, sem alterar nada;
   - **rodar migrations**: executa `php8.4 artisan migrate --force` no fim;
   - **backup solicitado**: obrigatório para migrations (backup manual no painel antes).
3. O workflow monta o pacote (dependências de produção, código fora da web + `public/`, `index.php` ajustado, regras de acesso da homologação no `.htaccess`), conecta por SSH com uma chave dedicada e envia com `rsync`.

O envio só transfere o que mudou, remove do servidor o que saiu do código e **preserva** `.env`, `.htpasswd`, `storage/` (dados, logs, sessões) e `.well-known/`. Ao final roda `optimize`, se o `.env` já existir.

Segurança do deploy: chave SSH exclusiva (com `restrict` no servidor), servidor identificado por impressão digital fixa (sem confiar na primeira conexão), caminhos de destino limitados por uma lista fixa no workflow, e a chave é apagada do executor ao terminar.

Arquivos: `.github/workflows/deploy-homologacao.yml`, `deploy/homologacao/htaccess-prepend.conf` e `deploy/homologacao/env.homologacao.example`. O `.env.example` da raiz é só para desenvolvimento local.

### Configuração no GitHub (uma vez)

Em *Settings → Environments → homologacao*:

| Tipo | Nome | Valor |
|---|---|---|
| Secret | `SSH_PRIVATE_KEY` | chave **privada** do deploy (arquivo inteiro, com as linhas BEGIN e END) |
| Variável | `SSH_HOST` | host do SSH/SFTP da hospedagem |
| Variável | `SSH_USER` | `marzolatech1` |
| Variável | `SSH_PORT` | `22` |
| Variável | `SSH_KNOWN_HOSTS` | saída de `ssh-keyscan -t ed25519 HOST` (linha pública) |
| Variável | `APP_REMOTE_DIR` | `homolog-app` |
| Variável | `WEB_REMOTE_DIR` | `public_html/homolog` |

Os secrets antigos `FTP_HOST`, `FTP_USER` e `FTP_PASS` devem ser **removidos**, e o usuário FTP `homologdeploy` apagado no painel.

### Chave de deploy (uma vez)

No computador: `ssh-keygen -t ed25519 -f "$HOME\.ssh\deploy_homolog" -C "deploy-homologacao-github"` (sem passphrase). No servidor, acrescentar a linha da chave **pública** em `~/.ssh/authorized_keys` com o prefixo `restrict `. A chave privada vai apenas para o secret acima e para o gerenciador de senhas.

### Primeira vez no servidor

1. Em uma janela de SSH, criar a senha de acesso da homologação: `htpasswd -c /home/marzolatech1/homolog-app/.htpasswd NOME_DO_USUARIO` (sem esse arquivo o site responde erro 500, de propósito).
2. Rodar o workflow em **simulação** e conferir a lista. Depois rodar de verdade (sem simulação, sem migrations).
3. No gerenciador de arquivos do painel, copiar `homolog-app/.env.homologacao.example` para `homolog-app/.env` e preencher à mão (banco, e-mail). Permissão 600.
4. No SSH, em `/home/marzolatech1/homolog-app`: `php8.4 artisan key:generate`.
5. Solicitar o backup manual no painel e rodar o workflow de novo, agora com **migrations** (e backup confirmado).

No servidor da Locaweb o PHP da linha de comando é o binário `php8.4` (o `php` puro não existe, e o Composer não está instalado).

### Releases seguintes

Abrir o SSH, rodar o workflow (primeiro em simulação, se houver dúvida). Se o pull request tem migrations: backup manual antes e marcar as duas opções.

## Primeiro administrador

Depois do deploy, do `.env` e das migrations, no SSH (a senha é pedida no terminal, nunca como argumento):

```
cd ~/homolog-app
php8.4 artisan app:criar-admin --nome="Seu Nome" --email=voce@exemplo.com.br
```

O comando só funciona enquanto não existir nenhum usuário. No primeiro login o sistema exige ativar o 2FA (QR code no aplicativo autenticador) e mostra os códigos de recuperação uma única vez: guarde-os no gerenciador de senhas.

## Empresas e usuários

Depois de entrar como administrador: **Painel → Empresas e usuários**.

1. *Nova empresa* (nome e CNPJ opcional).
2. Na página da empresa, *Gerar link de convite* (nome e e-mail do usuário). O link vale 24 horas, serve uma vez e **aparece só nessa tela**: copie e envie por um canal seguro.
3. O usuário abre o link, define a senha e, no primeiro acesso, ativa o 2FA.
4. Cada empresa tem no máximo 5 usuários (convites pendentes contam). É possível revogar convites e desativar usuários ou a empresa inteira.

Conferir a integridade da trilha de auditoria: `php8.4 artisan app:verificar-auditoria` (no servidor, com o SSH aberto).

## Equipe, cargos e segmentos normativos

Na empresa, quem tem a permissão certa vê no painel **Equipe e cargos** e **Segmentos normativos**.

- **Cargos prontos:** Administrador da empresa, Engenharia, Aprovador, Qualidade, Fabricação e processo, Leitor. Não se editam: duplique para ajustar. Cargos próprios podem ser criados, editados e apagados (se ninguém os usa).
- **Ajuste por usuário:** em *Cargo e permissões* marque ou desmarque permissões avulsas sobre o cargo.
- **Regras de segurança:** o que não foi concedido não existe; a empresa sempre mantém ao menos um administrador ativo; ninguém concede o que não tem; só administrador mexe em administrador; mudar cargo, permissão ou segmento pede a senha de novo e fica na auditoria.
- **Empresa com um usuário:** ele é administrador, com autonomia total. Ao convidar mais gente, escolha o cargo de cada um.
- **Segmentos normativos:** cada segmento fica *Obrigatório*, em *Aviso* ou *Desligado*, sempre com justificativa. O histórico aparece na própria tela. Não são desligáveis: isolamento entre empresas, 2FA, trilha de auditoria e imutabilidade de revisão liberada.

## Limitações conhecidas

- O deploy exige a janela de SSH aberta (decisão de segurança, mas também limitação da hospedagem).
- Arquivos colocados à mão na pasta do site (`public_html/homolog`) são removidos no próximo deploy, exceto `.well-known/`.
- A hospedagem compartilhada não serve para dados reais de clientes (ver `docs/03-seguranca-e-lgpd.md`).
- O servidor da Locaweb (OpenSSH 8.0) não oferece troca de chaves pós-quânticas; o cliente avisa na conexão. É limitação do provedor; o pacote enviado não contém segredos.
- Passkeys estão habilitadas no Fortify, mas ainda não têm tela; a recuperação de senha por e-mail está desativada até o SMTP existir.
