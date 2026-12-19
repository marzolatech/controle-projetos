# 04 - Registro de Decisões

Formato: data, decisão, motivo, status. Atualizar ao fim de cada conversa.

## 2026-12-10

| # | Decisão | Motivo | Status |
|---|---|---|---|
| D1 | Backend em PHP com **Laravel**; front em HTML, CSS e JS puros | CSRF, hash de senha, rate limiting, 2FA (Fortify) e ORM já prontos reduzem risco | Decidido |
| D2 | Hospedagem inicial: Locaweb, Hospedagem II (Linux, Rocky Linux 8, PHP 8.5, MySQL, WAF ativo, Let's Encrypt) | Já contratada | Decidido, temporária |
| D3 | Domínio: marzolatech.com.br. Sugestão: `app.` (produção) e `homolog.` (homologação) | Separar ambientes e isolar do site existente | Proposto |
| D4 | Normas-alvo: ISO 9001 e ISO 27001. A 27001 é padrão de construção do sistema, sem certificação da Marzola Tech por ora | Exigência de clientes | Decidido |
| D5 | Repositório GitHub privado, conta com e-mail contato@marzolatech.com.br e 2FA | Versionamento e deploy controlado | Em andamento |
| D6 | Deploy via GitHub Actions, produção só após merge aprovado | Revisão humana | Proposto |
| D7 | Migrar para VPS/cloud dedicado antes de dados reais de clientes | Hospedagem compartilhada não dá controle de SO/firewall/isolamento | Proposto |

## 2026-12-11

| # | Decisão | Motivo | Status |
|---|---|---|---|
| D8 | Layout no servidor: código em `/home/marzolatech1/homolog-app` (fora da web) e `public/` em `public_html/homolog`; `index.php` ajustado no deploy | O painel só aceita raiz de subdomínio dentro de `public_html` | Decidido |
| D9 | Deploy por **SSH com rsync**, disparado manualmente durante a janela de SSH (3 h) da Locaweb. FTP e FTPS descartados: o FTP da hospedagem não tem TLS (verificado em 2026-12-11) | Transporte criptografado; a janela de SSH funciona como trava extra | Decidido |
| D10 | Segredos: `SSH_PRIVATE_KEY` nos Environment secrets do GitHub; host, usuário, porta e impressão digital do servidor como variáveis (não secretas); senhas de banco e e-mail e `APP_KEY` só no `.env` do servidor; tudo também no gerenciador de senhas | Mínimo de exposição | Decidido |
| D11 | PHP 8.4 na hospedagem; Laravel 13 (suporta PHP 8.3 a 8.5) | Compatibilidade com pacotes de terceiros | Decidido |
| D12 | Homologação com HTTPS obrigatório, senha de acesso (`.htpasswd`), `noindex` e cabeçalhos de segurança | Ambiente exposto à internet | Decidido |
| D13 | **Exceção temporária (risco aceito):** `main` protegida exigindo pull request, mas com 0 aprovações | Único usuário do repositório; reavaliar ao entrar a segunda pessoa (segregação de funções, ISO 27001 A.5.3) | Aceito, revisar |
| D14 | A chave de deploy entra como o usuário principal da hospedagem (único com SSH), com `restrict` em `authorized_keys`. Só funciona com a janela de SSH aberta | Limitação da hospedagem; mitigado pela chave exclusiva, impressão digital fixa e janela temporária. Rever na migração para VPS (usuário próprio, sem shell interativo) | Aceito, revisar |
| D15 | Arquivos de assistente de IA (AGENTS.md, CLAUDE.md) e workflows do esqueleto upstream do Laravel (auto-merge do Dependabot, issues, changelog) não entram no repositório | Evitam integração automática e instruções externas | Decidido |
| D16 | No servidor, comandos do artisan usam o binário `php8.4` (PHP 8.4.28, extensões do Laravel conferidas); `htpasswd` disponível; sem Composer no servidor | Verificado por SSH em 2026-12-11 | Decidido |
| D17 | O envio usa `--delete` com proteção de `.env`, `.htpasswd`, `storage/` e `.well-known/`, e os caminhos de destino são limitados por uma lista fixa no workflow. Modo simulação é o padrão | Evita apagar dados do servidor ou outro site da conta por erro de configuração | Decidido |
| D18 | O usuário FTP `homologdeploy` e os secrets `FTP_*` serão removidos | Conta que só fala FTP sem criptografia é risco sem benefício | A fazer |
| D19 | Conexão SSH fixada em `aes256-ctr` + `hmac-sha2-256` + chave de host ed25519. Chave de deploy testada em 2026-12-11 (login por chave aceito; sem terminal interativo por causa do `restrict`) | O padrão do cliente Windows falhou com "Corrupted MAC"; esta combinação conectou | Decidido |
| D20 | Primeiro administrador criado só por `php8.4 artisan app:criar-admin` (senha pedida no terminal, mín. 14 caracteres com maiúscula/minúscula/número/símbolo; recusa se já existir usuário). 2FA obrigatório: sem 2FA confirmado o usuário só acessa a tela de ativação. Recuperação de senha por e-mail desativada até configurar o SMTP | Cadastro público não existe; senha nunca passa por chat ou histórico do shell; ISO 27001 A.5.17 / A.8.5 | Decidido |
| D21 | `ini_set('pcre.jit', '0')` no topo de `public/index.php` | Na hospedagem compartilhada o PHP não consegue alocar memória do JIT do PCRE; o aviso vira exceção no Laravel e derruba a requisição com erro 500 (log: "Allocation of JIT memory failed"). Em VPS/cloud isso pode ser removido | Decidido |
| D22 | Convite por link: token aleatório de 48 caracteres, só o hash SHA-256 fica no banco, validade de 24 h, uso único, revogável; o link aparece uma única vez para o administrador. O usuário define a própria senha (mín. 14, com maiúscula/minúscula/número/símbolo) e ativa o 2FA no primeiro acesso. Com o SMTP configurado, o envio passa a ser por e-mail | Sem e-mail ainda; evita senha provisória circulando; ISO 27001 A.5.16 / A.5.17 | Decidido |
| D23 | Máximo de 5 usuários por empresa, contando convites pendentes. Usuário ou empresa desativados não entram e têm a sessão derrubada na próxima requisição. Administradores só são criados por `app:criar-admin` | Regra de negócio do escopo; menor privilégio (A.5.15, A.8.2) | Decidido |
| D24 | Trilha de auditoria `auditoria` só de inserção, com hash encadeado (cada registro inclui o hash do anterior); `php8.4 artisan app:verificar-auditoria` detecta alteração ou remoção. Registra login, falha de login (só o e-mail digitado), 2FA, empresas, convites e usuários; nunca senhas, tokens ou códigos. A coluna de dados é texto (o MySQL reordena JSON e quebraria o hash). Pendente: política de retenção (LGPD) e cópia externa dos hashes | ISO 27001 A.8.15; LGPD art. 37 | Decidido |
| D25 | Escopo é **engenharia** (projetos, itens, revisões, estruturas, cadastros de ferramentas e máquinas, roteiros, arquivos). Fora: estoque, custos, compras, PCP, faturamento (ERP) | Evitar escopo de ERP; foco no que a ISO 9001 8.3 e 7.5 cobram | Decidido |
| D26 | Revisões em letras (A, B, C…); revisão liberada é imutável; linhas da estrutura apontam para revisão fixa do filho; código automático por empresa; empresa de um único usuário tem autonomia total (liberação sem separação fica registrada) | Rastreabilidade e controle de mudanças (ISO 9001 8.5.2 e 8.5.6; ISO 10007) | Decidido |
| D27 | Ferramentas e máquinas têm status, calibração e manutenção preventiva; recurso vencido, parado ou baixado alerta no roteiro e, conforme o modo do segmento (obrigatório ou aviso), bloqueia a liberação de roteiro novo | ISO 9001 7.1.3 e 7.1.5 | Decidido |
| D28 | Permissões por área e ação, agrupadas em cargos editáveis, com ajustes por usuário (negar por padrão; sempre um administrador da empresa; mudanças auditadas com confirmação de senha). O administrador do sistema não vê dados de projeto por padrão. Links externos: só leitura, validade, hash do token, revogáveis e auditados | Menor privilégio; ISO 27001 A.5.15 e A.8.2 | Decidido |
| D29 | Segmentos normativos por empresa em três modos (obrigatório, aviso, desligado), com justificativa e auditoria; cada revisão liberada guarda os controles vigentes. Núcleo não desligável: isolamento, 2FA, auditoria, imutabilidade | Empresas em implantação ou fora da norma; evidência para auditoria | Decidido |
| D30 | Exigências por item via perfis de requisitos (Mecânico, Eletrônico, Firmware, Regulado…), não por tipo fixo de peça | Atender eletrônica e mecânica no mesmo sistema | Decidido |
| D31 | Cada revisão tem um roteiro padrão e pode ter roteiros alternativos (outras máquinas e condição de uso) | Pedido do usuário | Decidido |
| D32 | Implementado: permissões `area.acao` no código (`config/permissoes.php`), um Gate por permissão (`can:itens.ver`), cargos prontos por empresa (Administrador da empresa, Engenharia, Aprovador, Qualidade, Fabricação e processo, Leitor), ajustes por usuário, anti-escalonamento (só concede o que tem), último administrador protegido, mudança de cargo e de segmento exige confirmar a senha e vai para a auditoria. Cargos prontos não se editam: duplica-se. Empresa nova ganha os cargos automaticamente; na migração, o usuário mais antigo de cada empresa vira administrador e os demais, Leitor | Menor privilégio (ISO 27001 A.5.15, A.8.2) | Decidido |
| D33 | Isolamento entre empresas por escopo global `EscopoEmpresa` (trait `PertenceAEmpresa`): toda consulta de modelo de negócio filtra por `empresa_id`; usuário sem empresa (admin do sistema) não enxerga nada. Rota com dado de outra empresa responde 404 | Dados de uma empresa nunca podem vazar para outra, nem por erro de consulta | Implementado |
| D34 | Revisão liberada é imutável no modelo (`ItemRevisao`): só `liberada → obsoleta`; rascunho é o único apagável. A liberação grava hash SHA-256 do conteúdo e as regras em vigor (segmentos, avisos, checklist). `integridadeOk()` detecta alteração direta no banco | ISO 9001 7.5 e 8.5.6: evidência e rastreabilidade | Implementado |
| D35 | Liberação segue os segmentos da empresa: checklist por tipo e perfis (`projeto_desenvolvimento`, `eletronica_ipc`), descrição de mudança a partir da revisão B (`controle_mudancas`), separação de funções (`separacao_funcoes`, só com mais de um usuário ativo). Obrigatório bloqueia, aviso libera e registra, desligado ignora | Decisão do usuário: cada empresa liga ou desliga normas | Implementado |
| D36 | Código do item e do projeto: automático (`IT-000001`, `PRJ-000001`, sequência por empresa sem reaproveitar número) ou próprio no item (maiúsculo, único por empresa). Código e tipo não mudam; unidade, controle e perfis travam após a primeira liberação. Itens nunca são apagados | Rastreabilidade e hash estável | Implementado |
| D37 | Aprovações de fase de projeto: avançar ou devolver uma fase por vez, com parecer (obrigatório ao devolver; ao aprovar, só no modo obrigatório). Histórico em `projeto_portoes` e na trilha de auditoria | ISO 9001 8.3.4 e 8.3.5 | Implementado |
| D38 | Layout de painel (dashboard): topo com logo da empresa à esquerda e botão Sair à direita; menu lateral retrátil (preferência guardada no navegador); configurações e perfil no rodapé do menu, no bloco do usuário. Telas de login, convite e 2FA mantêm o layout simples | Pedido do usuário | Implementado |
| D39 | Logo da empresa e foto do usuário: só JPG, PNG ou WEBP até 2 MB; a imagem é lida e regravada como PNG redimensionado (descarta metadados e código embutido); SVG recusado. Guardadas fora da pasta pública e servidas só a usuários autenticados da própria empresa. Troca do logo exige permissão `configuracoes.alterar` e confirmação de senha | Upload seguro; reaproveitado nos anexos | Implementado |
| D40 | Perfil do usuário (função, setor, telefone, aniversário, foto): campos opcionais, editados só pelo próprio usuário; a trilha de auditoria guarda apenas os nomes dos campos alterados, nunca os valores | LGPD: minimização e finalidade | Implementado |
| D41 | Layout de dashboard v2: menu lateral azul-marinho com logo no topo e botões em bloco, cabeçalho com título, ações e Sair, cartões de resumo e janelas modais (`<dialog>` nativo, sem biblioteca) para criar empresa, projeto e item. Modal reabre com o erro quando a validação falha. Responsivo: em tela estreita o menu vira camada | Pedido do usuário (referência: painel de BI) | Implementado |
| D42 | Dispositivo confiável no 2FA: opt-in na tela do código (desmarcado por padrão), só com código do aplicativo (nunca com código de recuperação), 30 dias fixos (`DISPOSITIVO_CONFIAVEL_DIAS`, 0 desliga), até 5 por usuário. Cookie HttpOnly, SameSite Lax, Secure em HTTPS, token aleatório de 256 bits; o banco guarda só o hash. A senha continua obrigatória no login e ações sensíveis seguem pedindo senha. Revoga tudo ao trocar a senha, mudar o 2FA, usar código de recuperação ou desativar a conta; o usuário vê e remove os dispositivos no perfil. Não vale para o administrador do sistema. Tudo na trilha de auditoria | Pedido do usuário; reduz fricção sem abrir mão de senha, auditoria e revogação. Trade-off: roubo do navegador desbloqueado vale até a expiração | Implementado |
| D43 | Layout v3 (referência enviada pelo usuário): barra superior escura com logo, busca de itens, pendências, conta e Sair; barra de abas por seção com realce laranja, ambiente e relógio; trilho de ícones à esquerda com as páginas da seção (expansível); cartões brancos com gráficos em SVG. Em tela estreita ou celular deitado, abas e trilho viram a gaveta do menu hambúrguer, que fecha ao girar a tela. Rótulo do ambiente em `APP_AMBIENTE` | Pedido do usuário | Implementado |

## Pendências para verificar
- Saídas do SSH (`php -v`, `php -m`, caminho do binário, `htpasswd`) para conferir extensões e preparar o agendador.
- Apontar subdomínio para a pasta `public` do Laravel (fora de `public_html`).
- Backup: manual por enquanto; ativar o automático antes de dados reais.
- 2FA na conta da hospedagem, no webmail e no GitHub.
- Fora de escopo por ora: certificação ISO 27001 da Marzola Tech (a norma é padrão de construção).

## Mapeamento inicial das normas

### ISO 9001 (o sistema como ferramenta do cliente)
| Requisito | Funcionalidade |
|---|---|
| 7.5 Informação documentada | Controle de documentos: versões, aprovação, distribuição, obsoletos |
| 8.x Operação / projetos | Projetos, cronogramas, entradas e saídas, verificações |
| 9.1 Monitoramento | Indicadores e relatórios |
| 9.2 Auditoria interna | Módulo de auditorias e portal do auditor externo |
| 10.2 Não conformidade e ação corretiva | Registro de NC, causa, ação, eficácia |
| Registros | Trilha imutável, exportável |

### ISO 27001 (Anexo A, 2022) para o próprio sistema
| Tema | Controles-chave |
|---|---|
| Acesso | Mínimo privilégio, 2FA, revisão periódica de acessos |
| Criptografia | TLS, cifra de campos e arquivos, gestão de chaves |
| Logs e monitoramento | Trilha imutável, alertas |
| Backup | Cifrado, fora do servidor, restauração testada |
| Desenvolvimento seguro | Revisão, testes, análise estática, gestão de dependências |
| Fornecedores | Avaliação da hospedagem, e-mail e CDN |
| Incidentes | Plano, registro e comunicação (ANPD/LGPD) |
| SGSI | Escopo, análise de riscos, Declaração de Aplicabilidade, políticas, auditoria interna, análise crítica |

Nota: certificação ISO só é concedida por organismo certificador acreditado. O sistema apoia a conformidade; não a garante por si só.

## D44 - Telas de visitante, 2FA dentro do painel e confirmação de senha antes do formulário

- Login, desafio de 2FA e convite usam o mesmo quadro: barra escura com faixa laranja, cartão central e rodapé "acesso restrito, auditoria ativa". O botão de olho mostra a senha (`public/js/visitante.js`, sem JS inline).
- Não há "Manter sessão ativa" nem "Esqueceu a senha?": o primeiro cria um login longo fora do 2FA e o segundo só existe quando houver SMTP. O "dispositivo confiável" cobre a conveniência sem enfraquecer a sessão.
- A tela de ativação do 2FA e a de confirmação de senha ficam dentro do painel (mesmo topo e menus).
- Páginas que alteram configurações (dados da empresa, segmentos) pedem a confirmação de senha ao abrir a página (GET), não só no envio. Se a confirmação vence no envio, o Laravel volta à página e o arquivo enviado se perde sem aviso (era o "logo não aparece").
- Links sem sublinhado; links ao lado de botões ganham espaço à esquerda.

## D45 - Senha só ao salvar, sem código de recuperação no login e ajuda

- Dados da empresa e Segmentos normativos abrem sem senha. Ao salvar, a senha atual é pedida no próprio formulário (campo `senha_atual`, regra `current_password`, limite de 10 tentativas por minuto). Isso substitui a confirmação por redirecionamento (D44), que descartava o arquivo enviado. Cargos e usuários continuam com `password.confirm` na abertura.
- O desafio de 2FA só mostra o campo do código do aplicativo. "Esqueceu a senha?" e "Perdeu o acesso ao autenticador?" abrem uma janela modal: a redefinição é feita pelo administrador do sistema. O backend (Fortify) ainda aceita código de recuperação se o campo for enviado por fora da tela; falta decidir se isso será desligado e criar o fluxo de redefinição pelo administrador.
- Ícone de ajuda ao lado do sino abre janela com os informativos (conteúdo a publicar).

## D46 - Recuperação de acesso por e-mail (esqueci a senha e reenvio pelo administrador)

- O e-mail só é usado com `EMAIL_ATIVO=true` e `MAIL_*` no `.env` do servidor. Desligado, tudo funciona como antes (convite mostra o link uma vez, "Esqueceu a senha?" abre a janela de ajuda).
- Esqueci a senha: link de uso único, 60 minutos, token guardado só como hash (broker do Laravel), resposta igual exista o e-mail ou não, limite de 6 pedidos por 10 minutos por endereço, conta ou empresa inativa não recebe. Ao definir a nova senha: sessões abertas e dispositivos confiáveis caem, a auditoria registra e a pessoa recebe e-mail de aviso. O 2FA continua obrigatório (e-mail invadido sozinho não dá acesso).
- Perdeu o autenticador: códigos de recuperação (autoatendimento) ou o administrador usa "Perdeu o autenticador" na equipe. O autenticador só é removido quando a própria pessoa usa o link e define a nova senha (`redefinir_2fa_pendente`); até lá o atual segue valendo, para não deixar a conta sem 2FA.
- O administrador nunca vê nem define senha: o link vai para o e-mail da pessoa. Administrador da empresa age sobre a própria empresa (não sobre si mesmo; não administradores não agem sobre administradores); o administrador do sistema age sobre usuários de empresas (para o caso do administrador da empresa), com confirmação da identidade fora do sistema. Até 3 reenvios por usuário a cada 10 minutos. Tudo na auditoria.
- Com o e-mail ligado, o convite vai por e-mail e o link deixa de aparecer na tela (o administrador não pode aceitar o convite no lugar da pessoa).


- Ajuste (D46): o limite da recuperação passou a 20 pedidos por 10 minutos por endereço, separado para "pedir link" e "definir senha", com mensagem na própria tela (o limite de 6 dava 429 em testes e prejudicaria uma empresa inteira atrás do mesmo endereço). Todo campo de senha ganha o botão de olho por `public/js/senha-olho.js`. O logo/nome do topo é link (painel quando logado, login quando visitante).

## D47 - Navegação em duas camadas, entregável do projeto e subprojetos

- Navegação: na Visão Geral aparecem todas as abas; dentro de uma seção a barra mostra o botão voltar e o nome da seção, com um espaço livre (`@yield('barra-secao')`) para as opções de cada seção.
- Ciclo de vida (confirmado em 17/12): uma revisão vigente por item; só uma pessoa aprova; revisão aprovada é imutável e só muda por nova revisão. O projeto também passa por aprovações de fase (fases 0 a 7).
- **Entregável do projeto:** o vínculo projeto-item ganhou a marca "entregável". É o que liga o projeto da placa ao item "Placa PCB" e o projeto do molde ao item "Molde", que depois entram na estrutura (BOM) e nos roteiros de outros projetos por referência à revisão liberada, nunca por cópia.
- **Subprojetos:** qualquer projeto pode exigir outros. O vínculo diz "para entrar na fase X, o subprojeto precisa estar pelo menos na fase Y". Um subprojeto pode servir a vários projetos; o sistema recusa vínculo consigo mesmo, duplicado ou que feche um ciclo (direto ou indireto). Os dois projetos precisam ser da mesma empresa.
- Efeito na aprovação de fase do projeto pai, conforme o segmento "Projeto e desenvolvimento": **obrigatório** bloqueia; **aviso** deixa avançar só com justificativa no parecer (a exceção fica no histórico e na auditoria); **desligado** ignora. Devolver fase nunca é bloqueado.
- Revisões novas de um item reutilizado não alteram os produtos que já o usam: cada produto decide quando migrar (pedido de mudança, etapa futura).
- Pendente: Gantt com os subprojetos como linhas recolhíveis; aviso de "revisão nova disponível" nos produtos que usam um item.

## D48 - Projetos v2: foto, lista/fichas, edição direta e fases em abas

- **Lista de projetos:** coluna inicial de imagem (miniatura ou ícone), chave Lista/Fichas e caixa "Imagens" que mostra ou oculta a coluna. As duas escolhas ficam guardadas só no navegador da pessoa (localStorage, opcional).
- **Foto do projeto:** enviada na tela do projeto (JPG, PNG ou WebP, até 5 MB), regravada como PNG sem metadados EXIF em armazenamento privado e servida só a usuários da mesma empresa com permissão de ver projetos. Trocar ou remover apaga o arquivo antigo; tudo na auditoria.
- **Edição direta:** nome, descrição, responsável e datas viram campo ao clicar, com botão "Salvar" flutuante ao lado; Esc ou clicar fora cancela. Vai por `PATCH /projetos/{id}/campos/{campo}` com as mesmas regras do formulário; quem não pode editar vê texto simples. Sem JavaScript inline (CSP).
- **Fases em abas:** as 8 fases aparecem como abas navegáveis mesmo sem terem começado. Fases futuras mostram cadeado fechado e seus formulários ficam desabilitados; fase vigente e aprovadas mostram cadeado aberto. O bloqueio também vale no servidor, que só decide a fase vigente. Cada fase mostra o critério para concluir (`config/engenharia.php`) e seus registros.
- **Componentes no menu lateral:** Resumo e fases, Itens e estrutura, Subprojetos e Histórico viram páginas próprias, acessadas pelo menu à esquerda do projeto. Arquivos, Roteiros e Ferramentas aparecem como "em breve".
- Requer migração (`projetos.foto_path`): fazer backup manual no painel da Locaweb antes do deploy.

## D49 - Tarefas por fase e quadro Kanban

- Cada projeto tem tarefas (título, descrição, fase, andamento, responsável, início e fim). Andamento: A fazer, Em andamento, Concluída. Início e fim já alimentam o Gantt (próximo passo).
- O quadro mostra uma coluna por andamento; arrastar o cartão muda a coluna e a ordem (salvo na hora, auditado). Há filtro por fase e destaque para tarefas atrasadas.
- Mesma regra de bloqueio das fases: não se cria nem altera tarefa de fase futura (o servidor recusa). Leitores só veem.
- Concluir tarefas não bloqueia a aprovação de fase por enquanto; a aprovação continua sendo decisão de quem aprova.
- Requer migração (`projeto_tarefas`): backup manual na Locaweb antes do deploy.

## D50 - Cronograma (Gantt), dependências, caminho crítico e linha de base

- O Gantt é desenhado no servidor como um SVG (sem JavaScript e sem estilo inline, por causa da CSP). Escalas: dias, semanas e meses. Mostra fases como barras-resumo, tarefas por andamento, fins de semana e a linha de "hoje".
- **Dependências** fim-início com dias de espera (podem ser negativos). O sistema recusa tarefa de outro projeto, dependência repetida e ciclo. Se a sucessora começa antes do permitido, a seta fica vermelha tracejada e a tabela avisa "conflito" (não bloqueia, é aviso).
- **Caminho crítico:** tarefas com folga zero até o fim do projeto, só pelas dependências fim-início, com contorno vermelho.
- **Linha de base:** quem aprova fases pode guardar as datas atuais como plano original; aparece como barra cinza fina sob cada tarefa. Uma linha de base por projeto (salvar de novo substitui), registrada na auditoria.
- **Subprojetos** aparecem como linhas recolhíveis (recolhidos por padrão, até 3 níveis); o link ▸/▾ alterna sem recarregar o conteúdo salvo. Barra-resumo vem das datas das tarefas do subprojeto.
- Pendente: arrastar barras para mudar datas; os quatro tipos de dependência do MS Project.
- Requer migração (`projeto_tarefa_dependencias`, `base_inicio/base_fim`, `linha_de_base_*`): backup manual antes do deploy.

## D51 - Aprovação de fase em etapas, prazos e lembretes

- Cada projeto pode ter um **fluxo de aprovadores**: pessoas na mesma etapa aprovam em paralelo (todas precisam aprovar); etapas em ordem crescente são sequenciais. Só quem está na vez vota. Qualquer aprovador da etapa atual pode **devolver** a fase. Só entra no fluxo quem tem a permissão "Aprovar fases".
- A fase só muda quando a última etapa fecha. Cada mudança de fase (aprovada ou devolvida) abre uma **rodada** nova de votos; os votos ficam registrados e na auditoria (`voto_de_fase`).
- Sem aprovadores cadastrados, vale a regra simples de antes (uma pessoa com a permissão decide). Com fluxo, ninguém decide por fora dele: para mudar, edita-se o fluxo (auditado).
- **Prazo** em dias por aprovador, contado do início da etapa. A tela mostra "atrasado".
- **Lembretes por e-mail** (só com `EMAIL_ATIVO=true`): aviso quando a vez chega e um por dia se atrasar, só com o código do projeto. Comando `projetos:lembrar-aprovacoes`, agendado diariamente às 08:00 (Brasília). Na Locaweb precisa de um cron chamando `php8.4 artisan schedule:run` a cada minuto.
- Requer migração (`projeto_aprovadores`, `projeto_votos`, colunas em `projetos`).

## D52 - Campos personalizados e visões salvas

- Cada empresa cria até 20 campos extras para projetos (texto, número, data, lista de opções, sim/não) em Configurações > Campos do projeto. O tipo não muda depois; arquivar esconde o campo sem apagar valores.
- Aparecem na ficha do projeto, editáveis com um clique (mesma edição direta dos campos fixos), e viram filtros na lista.
- A lista de projetos filtra por texto (código ou nome), fase, responsável e campos extras. **Visões salvas** guardam um conjunto de filtros com um nome: pessoais, ou compartilhadas com a empresa por quem pode editar projetos. Quem criou remove; administrador remove as compartilhadas.
- Requer migração (`campos_projeto`, `projeto_campo_valores`, `visoes_projeto`).

## D53 - Calendário, indicadores, conversa com menções, atividade e horas

- **Calendário:** visão mensal das tarefas, de todos os projetos ou de um só, com filtro "só as minhas". Cada tarefa aparece em todos os dias entre início e fim (só no dia, se tiver uma data só).
- **Indicadores:** projetos por fase, tarefas por andamento, tarefas e aprovações atrasadas, aprovações esperando (e as suas), horas dos últimos 30 dias por projeto. Gráficos em SVG, sem JavaScript.
- **Conversa:** comentários no projeto ou numa tarefa, com menção a colegas da mesma empresa (escolhidos numa lista, sem adivinhar nomes no texto). O e-mail de menção só leva o código do projeto e o nome de quem escreveu, nunca o texto. Quem comenta precisa poder editar projetos; leitores só leem. Quem escreveu (ou o administrador) remove.
- **Atividade:** linha do tempo do projeto montada da trilha de auditoria, sem editar nada. Mostra resumo curto de cada evento (sem parecer completo).
- **Horas:** apontamento por data (1:30 ou 1,5), com tarefa opcional; totais do mês por pessoa e por tarefa. Não aceita data futura nem mais de 24 horas por registro. Cada pessoa remove os seus; administrador remove qualquer um.
- Requer migração (`projeto_comentarios`, `projeto_horas`).

## D54 - Revisão de layout 1 e CSS/JS versionados pelo caminho

- **Causa dos "estilos que não chegavam" em homologação:** o servidor entregava um `app.css` antigo (só valiam as regras até o bloco anterior ao Projetos v2). A versão ia na query (`?v=`), que caches de borda/hospedagem compartilhada costumam ignorar. Agora a versão vai no **caminho** (`/v1a2b3c4d/css/app.css`): o `.htaccess` remove o prefixo e cada mudança vira um endereço novo. Rota de apoio `assets.versionado` cobre o servidor embutido do PHP.
- **Chave (toggle) em todos os checkboxes**, com rótulo à esquerda e fundo laranja quando ligada. Sem mudar o HTML dos formulários.
- **Painel sem rolagem da página:** cabeçalho, barra de abas e menu lateral ficam fixos; só o conteúdo rola. O botão de expandir o menu fica na base.
- **Campos em uma linha** (rótulo à esquerda): busca/visões de projetos, filtro de fase das tarefas, adicionar aprovador, comentário e apontar horas. Menções viram um menu com chaves.
- **Calendário** ocupa a altura da tela, com setas cinza (as mesmas do menu) e arrasto horizontal: arrastar 25% da largura troca o mês (ajustado na D55). A navegação de mês das Horas usa as mesmas setas.
- **Indicadores** redesenhados (cartões de número, barras com `<progress>`, listas), sem inline style por causa da CSP.
- **Tela do projeto:** miniatura antes do nome (quadriculado com olho quando não há foto); clicar abre o modal com a foto e o editor (cortar, girar, espelhar, brilho, contraste) que roda no navegador; o servidor continua regravando a imagem sem metadados. Abas das fases em estilo fichário, fundidas ao cartão.
- Corrigido: a classe `.cartao` antiga (largura de 30 rem) vazava para os cartões do Kanban.

## D55 - Revisão de layout 2

- Nome do projeto editável com um clique no próprio título (a linha "Nome" da ficha saiu, era repetida). Campos em edição acompanham o tamanho do texto, e o botão Salvar fica ao lado.
- Abas das fases coladas na quina do cartão; a aba selecionada fica por cima e se funde ao cartão.
- Fase 0 aparece só como "Requisitos" (sem "0 ·") em todo lugar que mostra o rótulo da fase (`Projeto::rotuloDaFase`).
- Kanban ocupa a altura da tela; as zonas de soltar cobrem a coluna inteira.
- Cronograma: seletor Dias/Semanas/Meses sem barras, seleção em laranja. Conversa: menção por "pessoas", chave de largura fixa à direita. Calendário: arrasto de 25% troca o mês.
## D56 - Estrutura (BOM) multinível e consumíveis genéricos

- **Estrutura só em montagem.** Cada linha liga a revisão da montagem a um item filho, com quantidade, balão e observação. Peças e comprados não têm estrutura.
- **Só muda em rascunho.** Em revisão, liberada ou obsoleta a estrutura fica travada (guarda no modelo e no serviço).
- **Revisão do filho fixada na liberação.** Antes disso a linha acompanha a revisão vigente do filho. Ao liberar a montagem, a letra de cada filho é gravada e a estrutura entra no hash (só quando há linhas, para não mudar o hash de revisões antigas).
- **Liberação:** montagem sem componentes ou com filho sem revisão liberada segue o modo do segmento Projeto e desenvolvimento (obrigatório bloqueia, aviso alerta).
- **Sem referência circular:** antes de incluir, o sistema verifica se o filho já contém a montagem em qualquer nível (revisão corrente de cada item).
- **Vistas:** nível único (edição), árvore (multinível, com a revisão usada) e lista consolidada (folhas somadas por item; consumíveis à parte). Em Itens, "Onde é usado" lista as montagens que contêm o item.
- **Consumível genérico** (cola instantânea, fita isolante etc.): novo tipo de item. A quantidade é opcional ("conforme necessário"). Entra na estrutura, mas não na soma de quantidades. Não há custo nem estoque, por escopo (sem ERP).
- Requer migração (`estrutura_linhas`).
