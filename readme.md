# Sobre o projeto

Sistema que gerencia o fluxo de chamados técnicos ou solicitações de atendimento. Foi idealizado para chamados de informática e de zeladoria (manutenção predial) mas pode ser estendido a quaisquer outros serviços.

## Características

-   Filas de atendimento
    -   múltiplas filas de atendimentos
    -   organizado por setores
    -   cadastro de gerentes e atendentes
    -   com ou sem triagem
    -   controle de visibilidade por categoria de pessoas
    -   formulário de chamado personalizado (para usuários e atendentes)
    -   configuração de visibilidade de `Assunto` e `Descrição` e posicionamento dos campos do formulário
    -   link amigável por slug (`/<slug>`) além de `/chamados/create/<id>`
    -   estados adicionais do chamado
    -   edição de comentários pelo autor com timeout configurável
-   Chamado
    -   anexar arquivos
    -   vincular chamados
    -   cadastrar observadores
    -   referenciar patrimônios USP
    -   Painel do atendente
        -   campo para anotações exclusivo
        -   campos de formulário exclusivo (por fila)
-   Usuário
    -   Autenticação por senha única e suporte a usuários locais
    -   Configuração do recebimento de notificações
-   Envio de emails
-   Gerenciamento de setores

## Funcionamento

O gerenciamento das filas é feito pelo próprio usuário: os chefes de cada setor possuem o privilégio de criar filas em seus setores e setores abaixo de sua hierarquia. Cada fila criada fica disponível em `/chamados/create/<id>` (e opcionalmente por slug amigável em `/<slug>`) para que possa ser referenciada diretamente em portais ou outros sistemas.

Os setores e sua hierarquia são importados do replicado sendo a Unidade o pai inicial. Sempre que houver alteração na estrutura de setores, é necessário sincronizar com o comando abaixo que também sincronizará as informações de chefias (use `--dry-run` para simular sem alterar o banco de dados):

    php artisan setores:sync
    php artisan setores:sync --dry-run

## Prints

#### Telas de chamado e de fila

<p float="left">
<img src="https://github.com/uspdev/chamados/raw/master/docs/tela_chamado.png" width=49%>
<img src="https://github.com/uspdev/chamados/raw/master/docs/tela_fila.png" width=49%>
</p>

## Changelog

Veja o [histórico de atualizações](docs/changelog.md).


## Atualização

### O sistema utiliza Laravel 13 (série 3.x)

Caso você já tenha instalado o sistema e aplique uma nova atualização, sempre deve rodar:

    git pull
    composer install --no-dev
    php artisan migrate
    php artisan optimize:clear

Caso tenha alguma atualização, não deixe de conferir o readme.md quanto a outras providências que podem ser necessárias.

Também deve observar no [changelog](docs/changelog.md) se tem alguma outra coisa a ser ajustada, por exemplo o arquivo .env


## Requisitos

Esse sistema foi projetado para rodar em servidores linux (Ubuntu e Debian).

-   PHP 8.3+
-   Apache ou Nginx
-   Banco de dados local (MariaDB mas pode ser qualquer um suportado pelo Laravel)
-   Git
-   Composer
-   Credenciais para senha única
-   Acesso ao replicado (visão Pessoa - VUps, Estrutura - VUes e Financeiro - VUfi)

Imagens docker: https://github.com/uspdev/chamados/pkgs/container/chamados

## Desenvolvimento com docker compose

O `.env.example` já vem configurado para o ambiente do `docker-compose.yml`
(MariaDB, Selenium, senhaunica-faker e mailpit).

    cp .env.example .env
    echo "127.0.0.1 auth.local" | sudo tee -a /etc/hosts   # para o senhaunica-faker
    docker compose up -d --build
    docker compose exec chamados composer install
    docker compose exec chamados php artisan key:generate
    docker compose exec chamados php artisan migrate
    docker compose exec chamados php artisan setores:sync

Com `REPLICADO_FAKE=1` (padrão do `.env.example`), o `setores:sync` não consulta o replicado e cria setores fictícios
(Unidade e Setor de Suporte e Manutenção), sem importar chefias.

Serviços disponíveis:

-   Aplicação: http://127.0.0.1:8000
-   phpMyAdmin: http://127.0.0.1:8081
-   Mailpit (caixa de entrada dos emails enviados pelo sistema): http://127.0.0.1:8025


## Testes

### Testes unitários (PHPUnit)

A suíte unitária utiliza SQLite (`./test.db`) com `APP_URL=http://localhost` configurado em `phpunit.xml`:

    ./vendor/bin/phpunit

### Testes de navegador (Laravel Dusk)

Os testes de navegador rodam no container do Selenium, que acessa a aplicação
pela rede interna do docker. Por isso, durante os testes, `APP_URL` precisa ser
`http://chamados` (nome do serviço no `docker-compose.yml`), e não `http://127.0.0.1:8000`
(o padrão do `.env.example`). No GitHub Actions essa troca é feita automaticamente;
localmente, altere o `.env` antes de rodar os testes e volte depois:

    APP_URL=http://chamados

Para rodar:

    docker compose exec chamados php artisan dusk:chrome-driver --detect
    docker compose exec chamados php artisan dusk

Com `DUSK_HEADLESS_DISABLED=true` é possível ver a execução em http://127.0.0.1:7900.

Os mesmos passos rodam automaticamente no GitHub Actions (`.github/workflows/dusk.yml`)
a cada push e pull request.


