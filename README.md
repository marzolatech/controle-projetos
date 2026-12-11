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

1. Um pull request é aprovado e integrado na `main`.
2. O workflow `Deploy homologação` monta o pacote: instala as dependências de produção, separa o código (`homolog-app`) da parte pública, ajusta o `index.php` e junta as regras de acesso da homologação ao `.htaccess`.
3. O pacote é enviado por **FTPS** com `lftp`. O envio falha se a conexão não for criptografada ou se o certificado não for válido.
4. O deploy **não apaga** nada no servidor e **nunca** toca em `.env`, `.htpasswd` nem em `storage/logs`.

Arquivos do deploy: `.github/workflows/deploy-homologacao.yml`, `deploy/homologacao/htaccess-prepend.conf` e `deploy/homologacao/env.homologacao.example`. O `.env.example` da raiz é só para desenvolvimento local.

### Configuração no GitHub (uma vez)

Em *Settings → Environments → homologacao*:

| Tipo | Nome | Valor |
|---|---|---|
| Secret | `FTP_HOST` | host FTPS da hospedagem |
| Secret | `FTP_USER` | usuário de FTP exclusivo do deploy |
| Secret | `FTP_PASS` | senha desse usuário |
| Variável | `APP_REMOTE_DIR` | `homolog-app` |
| Variável | `WEB_REMOTE_DIR` | `public_html/homolog` |

### Primeira vez no servidor

Antes do primeiro deploy, em uma janela de SSH (3 horas):

1. Criar a senha de acesso da homologação: `htpasswd -c /home/marzolatech1/homolog-app/.htpasswd NOME_DO_USUARIO`
   (sem esse arquivo o site responde erro 500, de propósito: fica fechado).

Depois do primeiro deploy:

1. No gerenciador de arquivos do painel, copiar `homolog-app/.env.homologacao.example` para `homolog-app/.env` e preencher à mão (banco, e-mail). Permissão 600.
2. Em uma janela de SSH, dentro de `/home/marzolatech1/homolog-app`. No servidor da Locaweb o PHP da linha de comando é o binário `php8.4` (o comando `php` puro não existe, e o Composer também não está instalado):
   ```bash
   php8.4 artisan key:generate
   php8.4 artisan migrate --force
   chmod -R u+rwX,g+rX storage bootstrap/cache
   php8.4 artisan optimize
   ```
3. Solicitar um backup manual no painel **antes** de cada migration.

### Releases seguintes

- Se o pull request tem migrations: backup manual, abrir janela de SSH e rodar `php8.4 artisan migrate --force` e `php8.4 artisan optimize`.
- Se não tem: nenhuma ação no servidor.

## Limitações conhecidas

- O deploy envia o pacote inteiro a cada vez (sem apagar arquivos removidos). Se ficar lento, passamos a enviar o `vendor` só quando o `composer.lock` mudar.
- Arquivos removidos do código continuam no servidor até serem apagados à mão.
- A hospedagem compartilhada não serve para dados reais de clientes (ver `docs/03-seguranca-e-lgpd.md`).
