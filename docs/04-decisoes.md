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

## Pendências para verificar
- Plano permite SSH? Composer disponível? Versão do PHP compatível com a versão do Laravel escolhida?
- Apontar subdomínio para a pasta `public` do Laravel (fora de `public_html`).
- Ativar o backup da hospedagem (hoje aparece desativado).
- 2FA na conta da hospedagem, no webmail e no GitHub.
- Definir se a certificação ISO 27001 é do nosso próprio serviço (SGSI da Marzola Tech) ou apenas apoio aos clientes.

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
