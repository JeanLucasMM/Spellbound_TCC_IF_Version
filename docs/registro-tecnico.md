# Spellbound — registro de desenvolvimento acadêmico

## V1.0.0 — 27/11/2026

- Instalação limpa de Laravel 13.44.1 (esqueleto Laravel 13.0.0), PHP 8.4.23, Composer 2.10.1, Node.js 24.18.0, npm 11.16.0 e Git 2.55.0 no Windows, com Visual Studio Code.
- Banco MySQL em instância MySQL80, schema exclusivo `spellbound_tcc`, utf8mb4 / utf8mb4_unicode_ci. Migrations iniciais de usuários, cache e jobs concluídas conforme log.
- Primeiro commit de implementação: `7615fcb`, branch main, publicado no repositório acadêmico.
- Repositório principal separado; reaproveitamento seletivo de código, sem importar banco de dados, credenciais ou módulos alheios ao grimório.

## V1.0.1 — autenticação

- Instalação do Laravel Breeze com Blade, relatada como concluída pelo desenvolvedor; resultado detalhado dos testes ainda não arquivado neste registro.
- Adaptação da identidade visual das telas de autenticação do projeto original: paleta vinho e pergaminho, cartão central, formulários responsivos e interface em português.
- Tema claro padrão e opção de tema escuro, com preferência local no navegador. Sem alterar rotas, controllers, modelos ou migrations do Breeze nesta adaptação visual.
- O desenvolvedor confirmou o funcionamento local da adaptação. Saída detalhada dos testes e compilação não arquivada. Entrega de e-mails de recuperação ainda depende de configuração e teste.

## V1.0.2 — painel e navegação

- Reutilização da identidade visual aprovada na V1.0.1 nas páginas inicial e autenticadas.
- Navegação direta entre início, perfil e encerramento de sessão, sem seleção de modo Mestre/Player. O perfil e o logout utilizam as rotas e controllers do Breeze.
- Componentes Blade compartilhados para marca e alternância de tema. Preferência local em navegador e suporte à classe `dark` nas páginas Breeze.
- Nenhuma alteração de banco de dados, rotas, controllers ou dependências nesta etapa. O gerenciamento de personagens será implementado na etapa seguinte.
- O desenvolvedor confirmou o funcionamento local e solicitou maior fidelidade visual ao projeto original. O GitHub consultado antes desta adaptação continha apenas o código da V1.0.0.
- Diretriz de implementação: código simples, sem comentários narrativos desnecessários, com a documentação acadêmica mantida separadamente.

## V1.0.2.1 — padronização visual

- Reaproveitamento da geometria e da paleta do Hub e da navegação lateral do Spellbound original, consultados no repositório Projeto-1 (dashboard, player-navigation e índice de personagens).
- Barra lateral de 56 px, monograma S, cabeçalho com identidade da conta, tipografia Georgia e superfícies em pergaminho; adaptação ao tema escuro já existente.
- Painel inicial sem módulos de Mestre, campanha ou combate. A seção de personagens apresenta um estado vazio até a implementação do cadastro; não há links para rotas inexistentes.
- Preservados os formulários de autenticação aprovados, o seletor de tema, os controllers, as rotas e o banco de dados. Nenhuma dependência adicional.
- Compilação Blade e teste visual local pendentes nesta revisão.

## Delimitação acadêmica

Autenticação, personagens simplificados, biblioteca e grimório, espaços de magia, conjuração e conteúdo personalizado. Excluem-se campanhas, combate, NPCs, inventário, modo mestre e ficha completa. A documentação técnica definitiva e a revisão do artigo serão produzidas a partir da implementação consolidada. A eficácia e a redução do esforço cognitivo dependem de avaliação e não são presumidas.

## V1.0.3 — perfil e biblioteca de feitiços

- Perfil adaptado ao layout autenticado com a paleta vinho/pergaminho, temas claro e escuro, formulários em português e confirmação de exclusão de conta. Mantidos controllers, validações e rotas de autenticação do Breeze.
- Biblioteca independente de personagens, com criação, edição e exclusão de coleções homebrew e de feitiços; busca por nome, círculo e escola. Coleções oficiais são consultáveis, mas somente coleções pessoais podem ser alteradas pelo usuário autenticado.
- Duas entidades iniciais: `spell_collections` (usuário opcional, nome e tipo) e `spells` (chave estrangeira da coleção e dados de conjuração). O nome de uma coleção pessoal é único por usuário. A exclusão de coleção não vazia é recusada na interface e no controller.
- Coleções como “Campanha do Jean” são agrupamentos pessoais, não um módulo de campanhas. Os feitiços não pertencem a um personagem; o vínculo muitos-para-muitos com personagens será implementado posteriormente.
- Importação de fontes externas e licenciamento ainda pendentes; nenhum catálogo de terceiros distribuído nesta versão. Previsão de fontes oficiais organizadas por livro, com homebrews separados por coleção.
- Testes de autorização e operações de biblioteca preparados para execução local. Validação funcional, compilação Blade e migrations no ambiente do desenvolvedor ainda pendentes.


## V1.0.4 — catálogo e personagens

- V1.0.3 confirmada funcional pelo desenvolvedor. Biblioteca reorganizada com base nos arquivos `characters/components/spells/overview.blade.php`, `catalog-modal.blade.php` e `detail-modal.blade.php` do Spellbound original: gavetas por círculo, linhas compactas com selo e informações de conjuração, área de leitura independente. Os componentes Blade de linha e leitura são compartilhados entre biblioteca e grimório.
- Cadastro, listagem, edição e exclusão de personagens com nome, classe de conjuração e nível de 1 a 20. A categoria de conjuração deriva da classe selecionada; multiclasses e cálculo de espaços de magia ficam fora desta entrega. Não há fichas completas.
- Criadas as tabelas `characters` e `character_spells`, com chaves estrangeiras, exclusão em cascata dos vínculos e restrição de unicidade do par personagem/feitiço. O mesmo feitiço pode ser vinculado a diferentes personagens, com estado de preparação independente. Remover o vínculo ou excluir o personagem não exclui o feitiço da biblioteca.
- Busca e filtro por coleção permitem adicionar feitiços existentes, sem criar homebrews dentro da ficha. Controllers validam propriedade do personagem e visibilidade do feitiço. Exclusão de feitiço da biblioteca remove seus vínculos.
- Testes de CRUD, reutilização e autorização preparados; execução completa do Laravel e avaliação visual local pendentes. Importação de conteúdo externo, cálculo de espaços de magia e conjuração permanecem pendentes.


## V1.0.5 — identidade do personagem no grimório

- Cabeçalho adaptado da estrutura visual de `characters/components/spells/overview.blade.php` e da identidade de `hero-header.blade.php` do Spellbound original: retrato, nome, classe e nível, ações compactas e contadores de feitiços. Sem dependências da ficha completa.
- Cadastro e edição recebem imagem opcional em JPG, PNG ou WebP, até 2 MB e dimensões máximas de 4000 × 4000 pixels. A coluna `characters.image_path` armazena o caminho; o arquivo é mantido no disco local privado e servido por rota autenticada com autorização do proprietário. Não há nova tabela.
- Retrato compartilhado no painel e no grimório, com prévia local, substituição e remoção. Exclusão individual do personagem remove o arquivo; limpeza de arquivos após exclusão da conta inteira ainda deve ser tratada na revisão de segurança. Não há editor de recorte ou zoom nesta etapa.
- Cálculo de espaços, CD, ataque e conjuração permanecem pendentes. Testes de upload, autorização e substituição preparados; execução completa de Blade e PHPUnit depende do ambiente Laravel.


## V1.0.6 — configuração de conjuração

- Classe de texto livre com sugestões opcionais, progressão de conjuração independente e atributo configurável. Reaproveitamento do conceito de perfil livre e bônus separados do modal de configuração de conjuração do Spellbound original, mantendo um único perfil por personagem.
- Cinco colunas adicionais em `characters`: progressão, atributo, valor do atributo, bônus de CD e bônus de ataque. Os valores derivados não são armazenados: proficiência por nível, modificador do atributo, CD e ataque são calculados pelo modelo. Prévia reativa no formulário e apresentação no cabeçalho do grimório.
- Personagens existentes são preservados e recebem progressão/atributo conforme a classe anteriormente cadastrada, valor inicial 10 e bônus zero; o usuário deve ajustar os valores reais. Progressão personalizada fica disponível para a futura implementação dos espaços de magia, ainda não implementados.
- Testes de cadastro de classe livre, cálculo e validação de entradas preparados; execução completa no ambiente Laravel pendente.

## V1.0.7 — revisão visual do grimório

- Cabeçalho expandido para a largura útil da área de trabalho, com identidade do personagem, busca e filtro de preparados, CD e ataque centralizados. Reaproveitada a organização de `overview.blade.php` do Spellbound original, com gavetas de círculo e selos geométricos dourados.
- Catálogo de adição transferido para uma janela modal com lista paginada e prévia, inspirado em `catalog-modal.blade.php`. A leitura individual segue a composição de `detail-modal.blade.php`. A preparação pode ser alterada diretamente na linha, mantendo o estado de cada vínculo.
- Mantidas as tabelas, rotas e regras de autorização anteriores. Busca no grimório ocorre na interface; o catálogo continua filtrado e paginado no servidor. Não foram adicionados espaços de magia, conjuração, descansos ou dependências nesta revisão. Validação visual e execução completa de testes locais pendentes.


## V1.0.8 — espaços de magia e conjuração

- V1.0.7 aprovada pelo desenvolvedor. Reutilizadas as tabelas de progressão e as regras de recuperação de `SpellcastingProgressionService.php` e `SpellRestRecoveryService.php` do projeto original, além dos marcadores de `overview.blade.php`. Um único perfil por personagem, sem multiclasses.
- A tabela `character_spell_slots` possui chave estrangeira de personagem, tipo (comum ou pacto), círculo, capacidade e quantidade disponível, com unicidade por personagem/tipo/círculo. A capacidade segue a progressão selecionada; o estado é preservado entre sessões. Progressão personalizada permite definir capacidades de 0 a 20 por círculo. Ao mudar a progressão, os espaços são sincronizados; espaços novos começam disponíveis e aumentos de capacidade adicionam apenas a diferença.
- Descanso curto recupera espaços de pacto; descanso longo recupera todos. Conjuração por espaço exige feitiço preparado e espaço disponível de círculo igual ou superior; truques e rituais elegíveis não gastam espaços. A concentração ativa é registrada por uma FK opcional em `characters`, com confirmação de substituição e encerramento manual. A remoção do vínculo encerra a concentração correspondente. Não há cronômetro de combate nem automação de efeitos.
- Operações autorizadas por proprietário e serializadas por transação com bloqueio do personagem. A seleção de espaço e a disponibilidade são verificadas no servidor. A progressão de pacto não inclui Arcanum Místico; usos gratuitos individuais, multiclasses, limites de preparação e temporizadores não fazem parte desta entrega.
- Catálogo externo ainda pendente. Testes de progressão, consumo, recuperação, concentração e autorização preparados para execução local. Não se presume validação de usabilidade nem execução integral de PHPUnit/Blade no ambiente de preparação do pacote.

## V1.0.9 — Formulário e catálogo externo

- Formulário de criação/edição dividido em identidade e conjuração, com grade responsiva, retrato compacto e resumo calculado preservado.
- Importador Artisan `spells:import`, adaptado de `FiveEToolsClient`, `FiveEToolsSpellImporter`, `FiveEToolsSpellNormalizer`, `FiveEToolsTextFormatter` e `SpellStructuredContentRenderer` do projeto original; sem tabela de histórico de importações. O código de fonte identifica a coleção e a chave externa identifica o feitiço por fonte e nome. Reimportação atualiza o registro existente sem excluir vínculos nem homebrews. Cada fonte é importada em uma transação.
- Descrições e aprimoramentos estruturados são armazenados em JSON, além do texto normalizado. O leitor compartilhado apresenta listas, tabelas e dados destacados, com escaping do conteúdo. Metadados de escola, tempo, alcance e duração são normalizados em português; os textos externos não são traduzidos automaticamente. A adaptação não inclui o glossário interativo completo do original.
- O padrão importa apenas registros marcados `srd52`; outras fontes/conteúdos exigem autorização expressa (`--include-non-srd`). A marcação de origem não substitui a conferência da licença e da correspondência ao SRD. Conteúdo de terceiros não é distribuído no pacote. Antes de publicação acadêmica, conferir os textos com o SRD 5.2 e incluir a atribuição exigida pela licença CC BY 4.0 (https://dnd.wizards.com/resources/systems-reference-document). Nomes e descrições das fontes são preservados para rastreabilidade.
- Testes com respostas HTTP simuladas preparados. O acesso remoto e a execução integral das migrations/testes no Laravel ainda precisam ser validados localmente.

### Validação local da V1.0.9 — 28/11/2026

- Migration de campos de importação executada com sucesso; cache Blade compilado. PHPUnit: 42 testes aprovados, 205 asserções, 0 falhas, 6,42 s. Evidência: log do terminal enviado pelo desenvolvedor.
- Consulta do índice remoto via Artisan retornou 19 fontes. Primeira importação XPHB: 339 registros marcados SRD 5.2; 52 ignorados. Importação ampliada posterior: 391 registros XPHB, 647 registros das demais fontes, total 1.038 confirmado por consulta SQL. Última execução: nenhum registro ignorado, 391 atualizados. Inclui 69 registros WoW (Universes Beyond), não necessariamente 1.038 feitiços distintos nem exclusivamente conteúdo oficial da Wizards. A classificação anterior `official` é técnica, não declaração de licença. Não publicar material protegido sem autorização; o pacote não contém os dados importados.
- Números e resultados acima são evidências de execução local da V1.0.9, não da V1.0.10 e não demonstram usabilidade ou redução de carga cognitiva por si sós.

## V1.0.10 — Fontes e leitura

- Nomes das 19 fontes consultados no mapeamento `SOURCE_JSON_TO_FULL` do 5etools (`js/parser.js`). A apresentação mantém os nomes traduzidos previamente definidos e separa WoW (Universes Beyond) das demais fontes, sem alterar a classificação persistida nem a licença. Homebrews permanecem privados e organizados por coleção.
- Catálogo do personagem permite ativar/desativar coleções e mostrar versões anteriores. Preferências por conta persistidas na sessão, sem novas tabelas. Por padrão todas as fontes visíveis são habilitadas e, quando XPHB está habilitado, ocorrências com o mesmo nome em outras fontes oficiais são ocultadas no catálogo. Não são excluídas nem modificadas. Homebrews e outros universos não são deduplicados. A biblioteca continua apresentando todas as versões por fonte.
- Leitor compartilhado utiliza uma adaptação de `Dnd2024RulesGlossary` e `SpellRulesTextRenderer` do projeto original, preservando as estruturas de parágrafo, lista, tabela e incremento já importadas. Dados, tipos de dano e termos de regras recebem destaque; glossário de 2024 em português, consultável por hover/foco. O glossário não representa regras específicas de 2014; descrição da fonte não é traduzida automaticamente. Não há nova dependência nem migration.
- Preparados testes de preferência de fonte, proteção de conteúdo privado, persistência na sessão e segurança do HTML. Execução integral do Laravel e avaliação visual local pendentes.

### Diretriz de documentação acadêmica

Consolidar primeiro o código funcional. Após encerramento do desenvolvimento, elaborar regras de negócio, requisitos funcionais/não funcionais, casos de uso, diagramas de classes, sequência e modelo relacional a partir da versão final real. Na metodologia do artigo descrever a instalação limpa do Laravel, reaproveitamento seletivo do Spellbound original, arquitetura MVC, MySQL, importação HTTP/JSON, normalização, persistência, controle de acesso, testes automatizados e avaliação com participantes. Separar resultados de testes funcionais de resultados de usabilidade; revisar as referências bibliográficas e licenças antes da publicação. Sem comentários narrativos desnecessários no código-fonte.

## V1.0.11 — Interação e personalização do grimório

- Leitura em abas (Feitiço, Origem & usos, Imagem) e confirmação de conjuração independente, baseadas nos componentes originais enviados pelo desenvolvedor. Destaques de tipos de dano removidos; dados e glossário preservados.
- Operações do grimório usam Fetch, FormData, respostas JSON e fragmentos Blade autorizados. Atualizam regiões da interface sem navegação de página, preservando filtros, gavetas e posição do catálogo. Validações, transações e proteção CSRF continuam no Laravel.
- Anotações pessoais e caminho da imagem são campos opcionais em `character_spells`; a personalização é individual por personagem/feitiço, sem duplicar o catálogo. Imagens ficam no disco privado e são servidas por rota autenticada com verificação de proprietário e vínculo. Upload limitado por tipo, dimensão e tamanho. Anotações com escaping e salvamento assíncrono. Limpeza de imagens órfãs por exclusão de conta ou de feitiço da biblioteca permanece pendente.
- Mantidos um perfil de conjuração por personagem e as regras da versão acadêmica. Testes preparados para autorização, isolamento de anotações/imagens e respostas assíncronas. Validação integral no Laravel e conferência de fidelidade visual pendentes.


## V1.0.12 — Conjuração, concentração e loadouts

- Adaptação dos componentes originais de visão principal, catálogo, detalhes, confirmação de conjuração, teste de concentração, configurações e loadouts para o modelo acadêmico de um perfil por personagem.
- Teste de concentração com dano e modificador informados pelo jogador, cálculo da CD no servidor (metade do dano arredondada para baixo, mínimo 10 e máximo 30), rolagem digital opcional ou total manual e confirmação antes de alterar a concentração. Não há integração com combate ou ficha completa.
- Usos gratuitos e recuperação por descanso, conjuração sem espaço e feitiços sempre preparados, armazenados no vínculo personagem-feitiço.
- Nova entidade `spell_loadouts` com vínculo ao personagem e lista JSON de identificadores de feitiços; aplicar um conjunto altera somente os feitiços elegíveis já vinculados, preservando truques e sempre preparados.
- Configuração de conjuração em janela própria e filtros de círculo e escola no catálogo. Operações assíncronas preservam o contexto do Grimório.
- Prévia de dano derivada do texto, não substitui a leitura da regra e não aplica dano.
- Três novos testes de integração preparados; execução integral pendente de validação local.
- Casos de uso, diagramas UML, modelo relacional e metodologia serão consolidados após a implementação. Os 1.038 registros em 19 fontes e os 42 testes/205 asserções da V1.0.9 permanecem os marcos confirmados anteriormente.

### Validação local da V1.0.12 — 30/11/2026

- Migration e compilação Blade concluídas. Log local: 48 testes aprovados de 49, 262 asserções executadas, 39,36 s. A falha no teste de loadouts ocorreu na montagem de dados SQL, antes de verificar a regra de negócio: os registros enviados ao `attach` tinham conjuntos diferentes de colunas. A V1.0.12.1 uniformizou o campo `always_prepared` no teste sem remover asserções. O desenvolvedor aprovou a correção em conversa, mas não forneceu novo log com a contagem final; não registrar 49/49 como resultado medido até obter evidência.

## V1.0.13 — Listas e filtros automáticos

- A lista de conjuração passa a ser uma escolha persistida por personagem, independente do nome livre da classe. Seleção automática sugere a lista para classes conhecidas, e personagens personalizados escolhem uma lista, todas, ou apenas homebrews sem restrição. Um único perfil e uma lista selecionada por vez, sem modelagem de multiclasse. Magias já vinculadas são preservadas ao mudar a lista.
- `spells:sync-lists` consulta o índice JSON de associações do 5etools e classifica os feitiços existentes por chave externa, sem alterar descrições ou IDs. As listas comuns e variantes de classes D&D são agregadas entre as fontes PHB, XPHB, TCE, EFA e ERLW; subclasses Cavaleiro Arcano e Trapaceiro Arcano são identificadas separadamente. As listas específicas de outros universos não são mapeadas; podem ser consultadas selecionando todas. Registros não encontrados são informados, não classificados por suposição. Após futuras importações, executar novamente a sincronização. Homebrews podem ser associados a uma ou mais listas ou ficar disponíveis a todos.
- Filtros do catálogo e da biblioteca atualizam por Fetch, com debounce de 350 ms para busca, mantendo os campos de pesquisa sem recarregar a página. A consulta e a validação de associação permanecem no servidor. Os filtros de fonte e prioridade XPHB continuam aplicáveis.
- Duas colunas adicionais (sem tabela nova): `characters.spell_list` e `spells.class_lists` (JSON). Novos testes preparados para seleção independente da classe e sincronização sem duplicação. Validação local pendente.
- Retomar diagramas, requisitos, casos de uso, modelo relacional e metodologia depois da consolidação do software; manter números medidos e licenças separados de resultados esperados.
