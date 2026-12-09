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
    -   estados adicionais do chamado
-   Chamado
    -   anexar arquivos
    -   vincular chamados
    -   cadastrar observadores
    -   referenciar patrimônios USP
    -   Painel do atendente
        -   campo para anotações exclusivo
        -   campos de formulário exclusivo (por fila)
-    Usuário
     -   Autenticação por senha única
     -   Configuração do recebimento de notificações
-   Envio de emails
-   Gerencimento de setores

## Funcionamento

O gerenciamento das filas é feito pelo próprio usuário: os chefes de cada setor possuem o privilégio de criar filas em seus setores e setores abaixo de sua hierarquia. Cada fial criada fica disponível em `/chamados/create/<id>` para que possa ser referenciada diretamente em portais ou outros sistemas.

Os setores e sua hierarquia são importados do replicado sendo a Unidade o pai inicial. Sempre que houver alteração na estrutura de setores, é necessário sincronizar com o comando abaixo que também sincronizará as informações de chefias:

    php artisan setores:sync

## Prints

#### Telas de chamado e de fila

<p float="left">
<img src="https://github.com/uspdev/chamados/raw/master/docs/tela_chamado.png" width=49%>
<img src="https://github.com/uspdev/chamados/raw/master/docs/tela_fila.png" width=49%>
</p>

## Changelog

Veja o [histórico de atualizações](docs/changelog.md).


## Atualização

### O sistema recebeu seu release 2.0 ao ser atualizado para laravel 12

Caso você já tenha instalado o sistema e aplique uma nova atualização, sempre deve rodar:

    git pull
    composer install --no-dev
    php artisan migrate

Caso tenha alguma atualização, não deixe de conferir o readme.md quanto a outras providências que podem ser necessárias.

Também deve observar no [changelog](docs/changelog.md) se tem alguma outra coisa a ser ajustada, por exemplo o arquivo .env


## Requisitos

Esse sistema foi projetado para rodar em servidores linux (Ubuntu e Debian).

-   PHP 8.1
-   Apache ou Nginx
-   Banco de dados local (MariaDB mas pode ser qualquer um suportado pelo Laravel)
-   Git
-   Composer
-   Credenciais para senha única
-   Acesso ao replicado (visão Pessoa - VUps, Estrutura - VUes e Financeiro - VUfi)

Bibliotecas necessárias do php:

    apt install php-sybase php-mysql php-xml php-intl php-mbstring php-gd php-curl php-zip

## Instalação

    cd /var/www/html
    git clone git@github.com:uspdev/chamados
    cd chamados
    composer install
    cp .env.example .env
    php artisan key:generate

Criar user e banco de dados (em mysql):

    sudo mysql
    create database chamados;
    create user 'chamados'@'%' identified by '<<password here>>';
    grant all privileges on chamados.* to 'chamados'@'%';
    flush privileges;

Rodar a importação/atualização de setores e chefes de setores

    php artisan setores:sync

Imagens docker: https://github.com/uspdev/chamados/pkgs/container/chamados


