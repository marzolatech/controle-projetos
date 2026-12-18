# 06 · Fluxo de desenvolvimento de produto

Este documento descreve **como a engenharia trabalha** dentro do sistema: fases, aprovações de fase, papéis e registros. É um guia de processo, adaptável por empresa. Ele **não substitui** as normas citadas nem consultoria de certificação; confira sempre a edição vigente de cada norma.

## 1. Base normativa (referências, não exigências obrigatórias)

| Tema | Referência | Como o sistema apoia |
|---|---|---|
| Projeto e desenvolvimento | **ISO 9001:2015, cláusula 8.3** (planejamento, entradas, controles, saídas, mudanças) | Fases e aprovações de fase, revisões críticas registradas, verificação e validação com evidências |
| Informação documentada | ISO 9001:2015, 7.5 | Controle de versões, aprovação, acesso restrito, retenção |
| Identificação e rastreabilidade | ISO 9001:2015, 8.5.2 | Código único, revisão, hash, onde-usado |
| Controle de mudanças | ISO 9001:2015, 8.5.6 e 8.3.6 | Revisão imutável, pedidos de mudança com análise de impacto |
| Recursos de monitoramento e medição | ISO 9001:2015, 7.1.5 | Calibração de instrumentos e ferramentas, vencimentos, certificados |
| Infraestrutura | ISO 9001:2015, 7.1.3 | Cadastro e manutenção preventiva de máquinas |
| Fornecedores externos | ISO 9001:2015, 8.4 | Pacote de fabricação com manifesto e link auditado |
| Gestão de configuração | **ISO 10007** | Identificação, controle de mudanças, registro de situação, auditoria de configuração |
| Prática de revisão de desenhos | ASME Y14.35 (ou prática equivalente da empresa) | Revisões em letras, liberação e obsolescência |
| Desenho técnico e tolerâncias | ISO 128, ISO 1101, ISO 2768, ASME Y14.5 | Campo de norma e notas na revisão; desenhos como arquivos controlados |
| Análise de risco do projeto e do processo | FMEA (IEC 60812): DFMEA e PFMEA | Anexos e características críticas no roteiro |
| Eletrônica (se aplicável) | IPC-2221 (projeto de placas), IPC-A-610 e J-STD-001 (montagem e solda) | Tipos de arquivo (Gerber, BOM), critérios no plano de inspeção |
| Fornecimento automotivo (se aplicável) | APQP e PPAP (AIAG) | Aprovações de fase e evidências por fase |
| Produto regulado (se aplicável) | Ex.: ISO 13485, IEC 62304, ISO 14971 | Exige processo próprio; levantar antes de usar o sistema como evidência |

O sistema **registra e controla** o processo. A conformidade depende de a empresa executá-lo e de auditá-lo.

## 2. Visão geral das fases

```mermaid
flowchart LR
  F0[0 Requisitos] --> G0{{Aprovação 0}}
  G0 --> F1[1 Planejamento]
  F1 --> G1{{Aprovação 1}}
  G1 --> F2[2 Conceito]
  F2 --> G2{{Aprovação 2}}
  G2 --> F3[3 Projeto detalhado]
  F3 --> G3{{Aprovação 3}}
  G3 --> F4[4 Verificação e protótipo]
  F4 --> G4{{Aprovação 4}}
  G4 --> F5[5 Validação]
  F5 --> G5{{Aprovação 5}}
  G5 --> F6[6 Industrialização]
  F6 --> G6{{Aprovação 6 Liberação}}
  G6 --> F7[7 Produção e melhoria]
  F7 -. mudança .-> F3
```

Um projeto só avança de fase com a **aprovação de fase registrada** por um Aprovador. Falhas voltam para a fase anterior com registro do motivo.

## 3. Fases: entradas, atividades, saídas e aprovação de fase

### Fase 0 · Requisitos (entradas de projeto, 8.3.3)
- **Atividades:** levantar requisitos funcionais, de desempenho, legais e normativos, de segurança, do cliente e de uso; definir restrições (custo-alvo, prazo, ambiente).
- **Saídas:** documento de requisitos; lista de normas aplicáveis; riscos iniciais.
- **Aprovação 0:** requisitos completos, sem conflito e verificáveis.
- **No sistema:** projeto criado em *Planejamento*; requisitos anexados como documento controlado.

### Fase 1 · Planejamento (8.3.2)
- **Atividades:** etapas, responsáveis, recursos, interfaces, critérios de aceitação, plano de verificação e de validação, plano de riscos.
- **Saídas:** plano do projeto; matriz de responsabilidades.
- **Aprovação 1:** plano aprovado.
- **No sistema:** responsável, datas e fases do projeto; plano como anexo.

### Fase 2 · Conceito
- **Atividades:** alternativas, seleção, estimativa de viabilidade, **DFMEA** inicial.
- **Saídas:** conceito escolhido e justificativa; análise de riscos.
- **Aprovação 2:** conceito aprovado, riscos aceitos ou tratados.

### Fase 3 · Projeto detalhado (saídas, 8.3.5)
- **Atividades:** desenhos 2D, modelos 3D, esquemáticos e layout de placa, firmware, especificações, **estrutura (BOM)**, seleção de componentes e materiais; **DFM e DFA** (projeto para fabricação e montagem); tolerâncias.
- **Saídas:** itens em rascunho com estrutura e arquivos; lista de características críticas.
- **Aprovação 3:** análise crítica de projeto realizada (8.3.4), ata registrada.
- **No sistema:** itens, revisões em rascunho, estrutura, arquivos versionados, ata anexada.

### Fase 4 · Verificação e protótipo (8.3.4)
- **Pergunta:** *projetamos corretamente?* O projeto atende aos requisitos?
- **Atividades:** simulações, protótipos, ensaios de bancada, medições, comparação com cada requisito.
- **Saídas:** relatório de verificação com resultado por requisito; não conformidades tratadas.
- **Aprovação 4:** todos os requisitos verificados ou desvios aprovados.
- **No sistema:** revisões *em revisão*; relatórios anexados; correções geram nova revisão.

### Fase 5 · Validação (8.3.4)
- **Pergunta:** *projetamos a coisa certa?* O produto cumpre o uso pretendido?
- **Atividades:** testes em condições reais ou simuladas, lote piloto, aceitação do cliente quando houver.
- **Saídas:** relatório de validação; ajustes finais.
- **Aprovação 5:** validação aprovada.

### Fase 6 · Industrialização
- **Atividades:** **roteiros de fabricação**; definição de máquinas, ferramentas, dispositivos e instrumentos; **PFMEA** e plano de controle; instruções de trabalho; **inspeção do primeiro artigo**; capacidade do processo quando aplicável; qualificação de fornecedores de itens comprados (8.4).
- **Saídas:** roteiros completos e liberáveis; recursos cadastrados e válidos (calibração e manutenção em dia); relatório do primeiro artigo.
- **Aprovação 6 (liberação para produção):** revisões **liberadas** por Aprovador, com estrutura, roteiro e arquivos completos.
- **No sistema:** liberação da revisão A, geração do **pacote de fabricação**, compartilhamento com fornecedores por link auditado.

### Fase 7 · Produção e melhoria
- **Atividades:** acompanhar retorno de campo e não conformidades; tratar reclamações; planejar melhorias.
- **Mudanças (8.3.6 e 8.5.6):** toda alteração em item liberado segue o fluxo da seção 5 e gera **nova revisão**. Nada liberado é editado.
- **No sistema:** pedidos de mudança, nova revisão, anterior marcada como obsoleta.

## 4. Papéis

| Papel | Responsabilidade | Perfil no sistema |
|---|---|---|
| Gerente do projeto | Plano, prazos, aprovações de fase, comunicação | Aprovador |
| Engenharia (produto, eletrônica, software, processo) | Projeto, desenhos, estrutura, roteiros | Editor |
| Responsável técnico / aprovador | Análise crítica, liberação, aprovação de mudanças | Aprovador |
| Qualidade | Verificação, calibração, não conformidades, auditoria | Editor ou Aprovador |
| Fabricação / processo | Revisão de roteiros, recursos, primeiro artigo | Editor ou Leitor |
| Externos (fornecedor, auditor) | Receber o pacote ou consultar evidências | Link só de leitura, com validade |

Em empresas pequenas uma pessoa acumula papéis. A recomendação é manter, sempre que possível, **quem projeta separado de quem libera**; quando não for possível, o sistema permite e registra na auditoria.

## 5. Controle de mudanças

1. **Solicitação** (ECR): quem pede, motivo, urgência, itens afetados.
2. **Análise de impacto:** o *onde é usado* mostra montagens, roteiros e arquivos afetados; avaliar risco, custo de retrabalho, estoque existente, fornecedores e necessidade de nova verificação ou validação.
3. **Decisão** do Aprovador: aprovar, rejeitar ou pedir mais informações, com parecer.
4. **Implementação** (ECO): nova revisão em rascunho; ajustes na estrutura, no roteiro e nos arquivos.
5. **Verificação** da mudança e liberação da nova revisão.
6. **Comunicação e obsolescência:** a revisão anterior vira obsoleta; fornecedores recebem novo pacote; fica registrado a partir de qual lote ou data vale a nova.

## 6. Registros que o sistema gera (evidências)

Cada ação abaixo entra na trilha de auditoria íntegra do sistema (D24):
- aprovação das fases e quem aprovou;
- criação, envio para revisão, liberação e obsolescência de revisões;
- alterações de estrutura e de roteiro em rascunho;
- upload e download de arquivos, com hash;
- criação, uso e revogação de links externos;
- calibrações e manutenções de ferramentas e máquinas;
- pedidos de mudança e decisões.

## 7. Modelos iniciais (para entrar no sistema)

Listas de verificação editáveis por tipo de item e por fase:
- **Peça fabricada:** desenho, material especificado, tolerâncias gerais, acabamento, roteiro.
- **Montagem:** estrutura completa com filhos liberados, instrução de montagem, plano de inspeção.
- **Placa eletrônica:** esquemático, layout, Gerber, BOM, procedimento de teste, versão do firmware compatível.
- **Item comprado:** fabricante e código, critério de aceitação, ficha técnica.

Modelos de relatório: ata de análise crítica, relatório de verificação, relatório de validação, relatório do primeiro artigo, folha de revisão. A geração em PDF e Word vem depois da base de dados.

## 8. Decisões sobre o uso do fluxo

1. **Eletrônico e mecânico:** o sistema atende os dois. As exigências não ficam presas ao tipo da peça: cada item recebe **perfis de requisitos** (Mecânico, Eletrônico, Firmware, Produto regulado…) no cadastro, e a empresa pode criar os seus (docs/05, 3.11).
2. **Normas ligadas ou desligadas:** a empresa ativa ou desativa cada **segmento normativo** em três modos (obrigatório, aviso, desligado), com justificativa e auditoria. Isso atende empresas em implantação ou fora da norma, e mostra ao auditor, em cada revisão liberada, **quais controles valiam na época**. O núcleo de integridade (isolamento, 2FA, auditoria, imutabilidade) não é desligável.
3. **Roteiros:** cada revisão tem um **roteiro padrão**, com as máquinas padrão, e pode ter **roteiros alternativos** com outras máquinas e a condição de uso de cada um.
4. **Autonomia e cargos:** empresa com um único usuário tem autonomia total. Ao entrar o segundo, o administrador define cargos e permissões; a separação entre quem projeta e quem libera é um controle configurável (segmento), não uma regra fixa.

## 9. Perguntas em aberto

1. Quais segmentos normativos devem existir na primeira versão? Proposta: ISO 9001 projeto e desenvolvimento (8.3), controle de mudanças (8.5.6), calibração (7.1.5), manutenção (7.1.3), separação de funções, e eletrônica (IPC). APQP e produto regulado ficam para quando houver cliente que precise.
