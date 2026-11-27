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
