# Changelog

### 16/12/2026 Versão 3.1.0

* Posição dos campos do formulário configurável por fila (`padrao`, `todos_esquerda` e `personalizado` com `campos_a_esquerda`), aplicada na abertura e na visualização do chamado, com limpeza automática de chaves obsoletas ao salvar o template
* Opção por fila para exibir ou ocultar `Assunto` e `Descrição` (`Exibir no chamado`) respeitada na abertura, visualização e edição do chamado
* Persistência local no navegador (`localStorage`) do recolhimento das instruções da fila, independente por fila e usuário, com expiração à meia-noite do dia seguinte e reabertura automática quando o texto for alterado
* Exibição de badges de vínculo (`grad`, `posgrad`, `posdoc`) com curso de graduação, programa de pós-graduação ou vínculo de pós-doutorado nos detalhes do usuário e no autor do chamado, omitindo `(sem setor)` para alunos sem lotação
* Busca por nome ou número USP ao adicionar pessoas
* Adicionada a flag `--dry-run` em `php artisan setores:sync`, proteção contra retorno vazio do Replicado e relatório de gerentes ausentes na chefia do Replicado
* Correções no `JSONForms`: pré-seleção de valores em campos `select` e aplicação de `maxlength` em campos `text`
* Centralizados os valores padrão de novas filas (`estado`, `config` e `template`) em `config/filas.php`, removida a duplicação de `editar_comentarios_timeout_horas` em `config/chamados.php` e ajustada a validação de setor em `FilaController::store()`
* Compatibilidade da contagem anual/mensal de chamados com SQLite, configuração de `APP_URL` no `phpunit.xml`, factories seguras para banco vazio e ampliação da suíte de testes unitários (`./vendor/bin/phpunit` com 82 testes)
* Adicionado `AGENTS.md` e atualizados docblocks em models

### 09/12/2026 Versão 3.0.3

* Melhorias na formatação e normalização de slugs de filas

### 09/12/2026 Versão 3.0.2

* Permite abrir chamado diretamente pelo slug da fila (#419)

### 09/12/2026 Versão 3.0.1

* Suporte a `REPLICADO_FAKE=1` na sincronização de setores (`setores:sync`)
* Ajustes nos testes de navegador com Laravel Dusk e simplificação do `readme.md`

### 09/12/2026 Versão 3.0.0

* Atualização da aplicação para Laravel 13 (#413)

### 30/11/2026 Versão 2.1.3

* Adicionada Action para envio de e-mails e removida rota `api` não utilizada (#412)

### 27/11/2026 Versão 2.1.2

* Ajuste na variável de ambiente `FILESYSTEM_DRIVER` (#411)

### 26/11/2026 Versão 2.1.1

* Remoção da variável `USUARIO_LOCAL` (#408, #410)
* Habilitadas mensagens flash do `laravel-usp-theme` e ajustes para Docker
* Correção da função `aplicarMascaraData` ausente nas telas de chamados (#406, #407)

### 10/09/2026 Versão 2.1.0

* Permite que o autor edite seus próprios comentários dentro de um timeout configurável por fila (`EDITAR_COMENTARIOS_TIMEOUT_HORAS`) (#402, #403)
* Links em comentários passam a considerar `https` quando o protocolo não é informado e escapam aspas simples no texto
* Resolução unificada de identificadores de pessoas (`codpes-*` e `id-*`) (#405)
* Checagem de buffer ativo antes de deletar output buffer (#404) e restauração de `dokku-deploy/release.sh`
* Ajustes em `.env.example` e workflows do GitHub

### 26/06/2026 Versões 2.0.10 a 2.0.12

* Opção para desativar o link de login local na tela inicial via configuração (#398, #399)
* Permite que estagiários abram chamados fora do setor, igual aos servidores (#366, #397)
* Permite adicionar pessoas informando o papel quando usuário é Admin (#395, #396)
* Configuração de Docker Compose, Laravel Dusk e workflows do GitHub Actions

### 24/04/2026 Versões 2.0.6 a 2.0.9

* Limitação opcional de caracteres (`maxlength`) em campos extras do tipo texto (#387)
* Inclusão de campos extras no corpo dos e-mails (#392, #393)
* Campo extra do tipo data com máscara (#389, #391)
* Permite adicionar usuário local no chamado (#388, #390)

### 07/04/2026 Versões 2.0.4 e 2.0.5

* Foto opcional nos detalhes do usuário via `uspdev/wsfoto` e exibição de vínculo por extenso (#379, #380)
* Suporte a cadastro e uso de usuários locais (#357, #360)
* Sinalização de múltiplos atendentes no chamado e inclusão dos atendentes no download em planilha

### 21/10/2025 Versões 2.0.1 a 2.0.3

* Suporte e tutorial de deploy com Dokku e worker de filas no `Procfile` (#374)
* Ajustes na criação e edição de filas (#378) e melhorias no `Dockerfile`

### 26/08/2025 Versão 2.0

* Atualização para laravel 12
* Migrado da biblioteca laravelcollective/html (abandonada) para spatie/laravel-html

### 31/7/2025 Versão 1.6.6

* Algumas correções de bugs
* Criado o comando `artisan setores:sync` para sincronizar os setores com o replicado

### 2/2/2024 Versão 1.6.5

* Trocando o gerenciamento de usuários local para o do senhaunica-socialite

### 2/2/2024 Versão 1.6.4

* Link para sistema patrimônio e sistema pessoas
  * Permite colocar link para esses 2 sistemas USPdev a fim de facilitar a consulta de informações.
* Relatório de chamados por mês nos detalhes da fila.
* Integrado com uspdev/laravel-tools
* Correção de bugs

### 14/2/2023 Versão 1.5 

* Atualizado as bibliotecas do USPdev e do composer
    * TODO: o `senhaunica-socialite` ainda não está usando `permissions` nesse projeto
    * reorganizado o `.env.exemple`
* Instalado `uspdev/laravel-tools`
    * variável `FORCAR_HTTPS` agora é `LARAVEL_TOOLS_FORCAR_HTTPS`
* Instalado `uspdev/laravel-replicado`
* Corrigindo documentação sobre replicado #349
* Mostrando chamados pendentes de anos anteriores #348

### 5/2022 - Versão 1.4.6

* Adicionado a variável SISTEMA_PATRIMONIO no env.
