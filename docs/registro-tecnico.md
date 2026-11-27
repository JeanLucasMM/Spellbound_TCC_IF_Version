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
