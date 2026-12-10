# 00 - Visão e Escopo (rascunho v0.1)

Sistema web de controle de projetos para indústrias. Rascunho para discussão; nada aqui está decidido até ser registrado em `04-decisoes.md`.

## 1. Objetivo
Centralizar projetos, cronogramas, tarefas, documentos e aprovações de empresas industriais, com segurança forte, rastreabilidade completa e aderência à LGPD e a normas de auditoria.

## 2. Premissas já definidas
- Hospedagem compartilhada Linux, PHP 8, MySQL (fase inicial).
- Backend em PHP; front-end em HTML, CSS e JavaScript puro.
- 1 a 5 usuários por empresa; várias empresas (multi-tenant).
- Algumas empresas seguirão normas; documentos e processos do sistema devem nascer em conformidade.
- Acesso externo de auditoria, controlado, por link único.
- Código versionado em repositório Git privado, com deploy automatizado e aprovação humana.

## 3. Perfis de acesso (proposta)
| Perfil | Pode |
|---|---|
| Administrador da plataforma | Gerir empresas, planos, suporte (sem ver conteúdo de projetos, salvo autorização registrada) |
| Administrador da empresa | Gerir usuários, perfis e projetos da própria empresa |
| Gerente de projeto | Criar/editar projetos, tarefas, aprovar documentos |
| Colaborador | Ver e atualizar o que lhe foi atribuído |
| Auditor externo | Somente leitura, escopo e prazo limitados, via link único |

## 4. Módulos (proposta, a priorizar)
1. Autenticação e 2FA
2. Empresas e usuários
3. Projetos
4. Cronograma e tarefas
5. Documentos com versionamento e hash de integridade
6. Fluxo de aprovação (registro: quem, quando, versão)
7. Comentários e notificações
8. Trilha de auditoria (imutável, exportável)
9. Portal do auditor externo
10. Relatórios e exportação
11. Painel de privacidade (LGPD): consentimentos, solicitações de titulares

## 5. MVP sugerido
Módulos 1, 2, 3, 4, 5 e 8, com 2FA obrigatório. Auditor externo e aprovações na fase 2.

## 6. Portal do auditor externo (requisitos)
- Link único gerado por administrador da empresa, com token aleatório de 256 bits; no banco guarda-se somente o hash.
- Escopo restrito (projetos/documentos escolhidos), somente leitura, download opcional.
- Validade curta (ex.: 7 dias), revogável a qualquer momento, limite de acessos opcional.
- Segundo fator no acesso (código enviado ao e-mail do auditor) e marca d'água nos documentos.
- Todo acesso registrado na trilha de auditoria.

## 7. Fora de escopo por ora
Aplicativo mobile, integrações ERP, assinatura digital ICP-Brasil.

## 8. Perguntas em aberto
- Framework PHP: Laravel ou micro-framework (Slim) + bibliotecas?
- Quais normas os primeiros clientes exigem (ISO 9001, 27001, outras)?
- Retenção de dados e política de exclusão ao encerrar contrato.
- Arquivos enviados: fora da pasta pública, com acesso mediado pelo PHP.
