# 05 · Modelo de dados de engenharia

Estado: **proposta para revisão** (nenhuma tabela deste documento foi criada ainda).
Escopo: engenharia de produto e processo. **Fora do escopo (ERP):** estoque, custos, compras, planejamento e controle de produção, faturamento.

## 1. Princípios

1. **Tudo pertence a uma empresa.** Toda tabela de negócio tem `empresa_id`, e toda consulta é filtrada por ela (escopo global no modelo) mais política de acesso. Cada módulo ganha testes de isolamento: o usuário da empresa A nunca lê, grava nem baixa nada da empresa B.
2. **Revisão liberada é imutável.** Depois de liberada, nada nela muda. Qualquer mudança cria a próxima revisão. A imutabilidade é imposta no código, por testes e pela trilha de auditoria.
3. **Separação de funções como controle configurável** (ver 3.11): quando ativo, quem editou uma revisão não a libera. Empresa com um único usuário tem autonomia total e a auditoria registra que a liberação foi feita sem separação.
7. **Controles dependem da empresa, a integridade não.** Segmentos de norma podem ser ligados, em aviso ou desligados (3.11). Isolamento entre empresas, 2FA, trilha de auditoria e imutabilidade de revisão liberada ficam **sempre ativos**.
4. **Arquivos fora da pasta pública**, com nome aleatório, hash SHA-256, verificação do conteúdo real e download sempre como anexo. Cada download é auditado.
5. **Auditoria de tudo que importa**, usando a trilha com hash encadeado que já existe (decisão D24).
6. **Códigos automáticos por empresa** (ex.: `FT-000123`), com opção de código próprio quando a empresa já tem o seu. Código nunca é reaproveitado.

## 2. Cargos e permissões

Modelo em três camadas, para ser flexível sem virar uma matriz impossível de administrar:

1. **Permissão** (camada básica, fixa no código): *área* + *ação*.
   - Áreas: projetos, itens e revisões, estruturas, roteiros, ferramentas, máquinas e processos, arquivos, links externos, pedidos de mudança, relatórios e auditoria, usuários e cargos, configurações e segmentos normativos.
   - Ações: ver, criar, editar, enviar para revisão, liberar, baixar arquivos, compartilhar externamente, obsoletar ou excluir, exportar.
2. **Cargo** (pacote de permissões, editável por empresa). Vêm prontos e podem ser copiados e ajustados: *Administrador da empresa*, *Engenharia*, *Aprovador*, *Qualidade*, *Fabricação e processo*, *Leitor*.
3. **Ajustes por usuário**: ligar ou desligar permissões avulsas sobre o cargo, sempre com a mudança auditada.

Regras de segurança do modelo:
- **Negar por padrão:** o que não foi concedido não existe.
- Sempre existe ao menos um *Administrador da empresa*; o último não pode ser removido nem rebaixado.
- Mudar cargo ou permissão exige confirmar a senha de novo e fica na trilha de auditoria (quem, quando, de quê para quê).
- **Empresa com um único usuário:** ele é Administrador da empresa e tem todas as permissões. Ao convidar o segundo usuário, o sistema abre a tela de cargos e recomenda a atribuição, mas **não remove nada automaticamente**: o administrador decide.
- Com a separação de funções ativa (3.11), vale também uma verificação por registro: quem editou uma revisão não a libera, mesmo que tenha a permissão de liberar.
- Uma única lista central de permissões alimenta as políticas de acesso, e há teste de matriz por cargo para impedir regressão.
- Fase posterior: restringir um usuário a **projetos específicos**.

O administrador do sistema (Marzola Tech) gerencia empresas e convites e **não** vê dados de projeto por padrão. Acesso de suporte, se um dia for necessário, é concedido pela empresa, com prazo e auditoria.

## 3. Entidades

### 3.1 Projetos
`projetos`: empresa, código (`PRJ-001`), nome, descrição, responsável, status (planejamento, em desenvolvimento, em industrialização, em produção, concluído, cancelado), fase atual (ver `06-fluxo-de-desenvolvimento.md`), datas planejadas e reais.
`projeto_fases`: histórico de fases e aprovações de fase: quem aprovou, quando, parecer, pendências. Um projeto só avança de fase com a aprovação registrada.
`projeto_itens`: vínculo entre projeto e itens (um item pode estar em mais de um projeto).

### 3.2 Itens (cadastro de peças e montagens)
`itens`: empresa, código, descrição, **tipo** (peça fabricada, montagem, comprado, matéria-prima), unidade, tipo de controle (lote, série, nenhum), fabricante e código do fabricante (para itens comprados), observações. Só dados de engenharia: sem preço nem estoque.

`item_revisoes`: item, **revisão** (A, B, C…), **status** (*rascunho → em revisão → liberada → obsoleta*), descrição da mudança, dados técnicos (material, massa, dimensões, norma ou especificação, tratamento, acabamento, notas), criado por, enviado para revisão por, **liberado por**, liberado em, hash do conteúdo no momento da liberação.
Regras:
- Só existe uma revisão liberada vigente por item. Liberar uma nova marca a anterior como obsoleta (continua consultável).
- Rascunho pode ser editado; *em revisão* só volta a rascunho por decisão de quem analisa; *liberada* nunca é alterada.
- Para liberar: estrutura e roteiro completos, todos os filhos da estrutura **liberados**, recursos do roteiro ativos, e a lista de verificação do tipo do item cumprida (ex.: peça fabricada exige desenho; montagem exige estrutura).

### 3.3 Estrutura (lista de materiais, BOM)
`estrutura_linhas`: revisão pai, item filho, **revisão fixa do filho**, quantidade, unidade, posição (número de balão), observação.
- Multinível: o filho pode ser outra montagem, com a sua própria estrutura.
- **Sem ciclo:** uma montagem não pode conter a si mesma, direta ou indiretamente (validado ao gravar a linha).
- Só se edita linha de revisão em rascunho.
- Ação "atualizar para a última liberada" troca a revisão do filho numa linha e fica auditada.
- Consultas previstas: árvore completa, **onde é usado** (de baixo para cima), **comparação entre revisões** (linhas adicionadas, removidas e alteradas) e lista consolidada com quantidades acumuladas.

### 3.4 Ferramentas
`ferramentas`: empresa, código, descrição, **tipo** (ferramenta de corte, dispositivo/gabarito, molde ou matriz, instrumento de medição, gabarito de teste), fabricante, número de série, localização, **status** (ativa, em manutenção, em calibração, baixada).
Controle de calibração e vida (ISO 9001, 7.1.5): `exige_calibracao`, intervalo em dias, última e próxima calibração, certificado (arquivo), vida útil prevista e usos acumulados (opcional).
`ferramenta_eventos`: histórico de calibrações, manutenções, reparos e baixas, com responsável, data e anexo.

### 3.5 Máquinas
`maquinas`: empresa, código, descrição, **processo principal** (usinagem CNC, torno, injeção, corte, dobra, solda, montagem SMT, montagem manual, teste, programação de firmware…), fabricante, modelo, número de série, setor ou localização, **limites e capacidades** (campo livre estruturado: curso, tonelagem, envelope, diâmetro máximo…), **status** (operacional, em manutenção, parada, baixada).
Manutenção preventiva (ISO 9001, 7.1.3): intervalo, última e próxima manutenção. `maquina_eventos` guarda o histórico, como nas ferramentas.

### 3.6 Processos
`processos`: catálogo da empresa (corte, usinagem, solda, montagem, inspeção, pintura, SMT, programação, teste funcional…), usado nas operações. Vem com uma lista inicial editável.

### 3.7 Roteiros de fabricação
Roteiros **pertencem a uma revisão de item** e são liberados junto com ela.
`roteiros`: revisão, **tipo** (*padrão* ou *alternativo*), nome, **condição de uso** (obrigatória no alternativo: por que e quando usar, por exemplo "máquina A parada" ou "lote acima de 500"). Cada revisão tem **um roteiro padrão** e zero ou mais alternativos.
`roteiro_operacoes`: roteiro, **número da operação** (10, 20, 30…), processo, tipo (fabricação, inspeção, teste), descrição, instruções de trabalho, tempos de preparação e de execução (minutos), observações de segurança e qualidade, e a **máquina da operação**. No roteiro padrão ficam as máquinas padrão; um roteiro alternativo traz as suas máquinas.
`operacao_ferramentas`: ferramentas, dispositivos e instrumentos usados, com observação (ex.: torque, programa).
`operacao_caracteristicas`: características de inspeção (descrição, valor nominal, tolerância, método, instrumento), base do plano de controle.
`operacao_arquivos`: arquivos de apoio da operação (programa CNC, desenho de detalhe, foto de referência).

Controle de recursos: ferramenta com **calibração vencida** ou máquina **em manutenção ou baixada** gera alerta no roteiro e no pacote de fabricação. Conforme o segmento normativo (3.11), isso só avisa ou **bloqueia a liberação** de um roteiro novo. Em roteiro já liberado aparece o aviso, e a decisão de seguir é humana.

### 3.8 Arquivos
`arquivos`: empresa, nome, **tipo de documento** (desenho, modelo 3D, esquemático, Gerber, programa CNC, instrução de trabalho, planilha, certificado, relatório, imagem, outro), formato.
`arquivo_versoes`: arquivo, número da versão, nome original, tipo real verificado, tamanho, SHA-256, caminho armazenado (aleatório), enviado por e em.
`vinculos_arquivo`: liga um arquivo a **revisão de item, projeto, ferramenta, máquina ou operação**. Arquivo ligado a uma revisão liberada fica travado na versão da liberação.
Tipos aceitos: PDF, DOCX, XLSX, CSV, DWG, DXF, STEP/STP, STL, JPG, PNG, WEBP (PPTX e Gerber como tipos opcionais). Recusados: `.doc`, `.xls`, formatos com macro, SVG, HTML, executáveis e ZIP (ZIP só depois, com limites rígidos).
Limites iniciais: 20 MB para documentos e imagens, 50 MB para DWG, DXF e STEP, configuráveis. A hospedagem compartilhada pode impor um limite menor; no servidor dedicado isso melhora.

### 3.9 Pacote de fabricação e compartilhamento externo
Pacote de fabricação: a partir de uma revisão **liberada**, reúne os arquivos liberados da revisão e de todos os itens da estrutura, mais um manifesto (lista de itens, revisões, quantidades, roteiro e hashes de conferência). Gerado em fluxo, sem carregar tudo na memória.
`compartilhamentos`: empresa, escopo (pacote de um item, projeto ou arquivo), finalidade (fornecedor, auditor), destinatário (nome, organização, e-mail), **token (só o hash fica salvo)**, expira em, limite de downloads, revogado em, criado por.
`compartilhamento_acessos`: cada acesso e download (data, IP, o que baixou). Link só de leitura, uso controlado, revogável, e o auditor externo usa o mesmo mecanismo.

### 3.10 Pedidos de mudança (fase posterior)
`pedidos_mudanca`: solicitação, motivo, itens afetados (a consulta "onde é usado" mostra o impacto), análise, decisão do aprovador, implementação (nova revisão) e verificação. Fica por último porque depende do resto.

### 3.11 Segmentos normativos e perfis de requisitos

Para não prender o sistema a uma norma nem a um tipo de peça, as regras de conformidade são **configuráveis**:

**Segmentos normativos (por empresa).** Cada segmento é um conjunto de controles ligado a uma referência, por exemplo: projeto e desenvolvimento (ISO 9001, 8.3), controle de mudanças (8.5.6), recursos de medição e calibração (7.1.5), manutenção de máquinas (7.1.3), gestão de configuração (ISO 10007), separação de funções na liberação, requisitos para eletrônica (IPC), aprovações de fase de APQP, requisitos para produto regulado.
Cada segmento tem três modos:
- **Obrigatório:** o controle bloqueia a ação (por exemplo, impede liberar com calibração vencida).
- **Aviso:** o sistema alerta e deixa seguir, registrando que seguiu com o alerta.
- **Desligado:** não se aplica, para empresas em fase de implantação ou fora da norma.

Salvaguardas:
- Só quem tem a permissão de *configurações e segmentos* altera o modo, **com justificativa**, e a mudança fica na trilha de auditoria (quem, quando, de quê para quê, por quê).
- Desligar não apaga dados nem histórico.
- Cada revisão liberada guarda **quais controles estavam vigentes** na hora da liberação. Assim, o auditor vê exatamente sob quais regras foi liberada, e nunca se reescreve o passado.
- Relatórios e o painel mostram a **situação por segmento** (em conformidade, com pendências, desligado). O sistema não afirma conformidade com segmento desligado.
- Existe um núcleo que **não é desligável**: isolamento entre empresas, 2FA, trilha de auditoria e imutabilidade de revisão liberada.

**Perfis de requisitos (por item).** Em vez de amarrar regras ao *tipo* do item, cada item recebe uma ou mais **habilitações**, escolhidas no cadastro. Exemplos: *Mecânico*, *Eletrônico (placa)*, *Firmware*, *Produto regulado*. Uma peça pode ter mais de uma, e os dois tipos de empresa (eletrônica e mecânica) usam o mesmo sistema.
Cada perfil define: campos extras do cadastro, lista de verificação para liberar, tipos de arquivo esperados (por exemplo Gerber no eletrônico, desenho com tolerâncias no mecânico) e características de inspeção sugeridas. Os perfis vêm prontos e são editáveis por empresa.
Regra de composição: as exigências de um item são a soma do **perfil escolhido** com os **segmentos normativos ativos** da empresa, aplicando em cada controle o modo (obrigatório, aviso ou desligado).

Tabelas (já implementadas): `cargos` (empresa, nome, descrição, `administrador`, `sistema`, permissões em JSON), `users.cargo_id` e `users.permissoes_ajustes` (JSON com concedida/negada por permissão), `convites.cargo_id`, `empresa_segmentos` (empresa, segmento, modo, alterado por, justificativa). O histórico de mudanças de segmento é lido da trilha de auditoria (`segmento_alterado`). Ainda por implementar: `perfis_requisitos`, `item_perfis` e `revisao_controles_vigentes`.

## 4. Numeração

`sequencias`: empresa, tipo (item, projeto, ferramenta, máquina), prefixo, último número. A geração do próximo código usa bloqueio de linha para não repetir.

## 5. Auditoria e segurança desta camada

- Eventos registrados: criação e edição de cadastros, envio de revisão, liberação, obsolescência, upload e download de arquivos, criação, uso e revogação de links externos, mudança de perfil.
- Nunca registrar conteúdo de arquivos, tokens ou senhas.
- Hash do conteúdo na liberação: permite provar depois que a revisão liberada não foi alterada.
- LGPD: os dados técnicos são da empresa. Dados pessoais ficam limitados a nome e e-mail de usuários e destinatários de links. A política de retenção da trilha é uma pendência já registrada.

## 6. Ordem de construção

Situação: o passo 1 está dividido. Cadastro de projetos, itens e revisões com liberação, aprovações de fase e regras por segmento já foi feito (D33 a D37). Anexos com upload seguro é a próxima fatia.

1. Cargos e permissões, segmentos normativos (configuração), perfis de requisitos, projetos, itens, revisões e anexos com upload seguro. A base de permissões e de regras vem primeiro porque todo o resto passa por ela.
2. Cadastros de ferramentas, máquinas e processos, com calibração e manutenção.
3. Estrutura em árvore, onde-usado e comparação de revisões.
4. Roteiros de fabricação ligando máquinas, ferramentas, características de inspeção e arquivos.
5. Pacote de fabricação e links externos.
6. Importação por Excel e CSV (itens, estruturas, ferramentas, máquinas) com modelos e prévia de erros.
7. Documentos em PDF e Word (lista de materiais, roteiro impresso, folha de revisão).
8. Pedidos de mudança e aprovações de fase de projeto.

Cada passo entra com testes (inclusive de isolamento entre empresas) e passa pela homologação antes do próximo. Dados reais só entram depois da migração para servidor dedicado.
