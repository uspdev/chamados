# AGENTS.md

Guia rápido para agentes de IA trabalhando no repositório **uspdev/chamados**.

## Visão Geral e Stack

Sistema de gerenciamento de chamados e atendimentos técnicos da USP (`uspdev/chamados`).

- **Backend:** PHP ^8.3, Laravel ^13.0
- **Frontend:** Blade templates, Bootstrap 4 (`uspdev/laravel-usp-theme`)
- **Autenticação e permissões:** `uspdev/senhaunica-socialite`, `spatie/laravel-permission` (guard `senhaunica`)
- **Integração USP:** `uspdev/laravel-replicado`, `uspdev/wsfoto`, `uspdev/laravel-usp-validators`, `uspdev/laravel-tools`
- **Banco de dados:** MariaDB/MySQL em desenvolvimento/produção (`docker-compose.yml`); SQLite (`./test.db`) configurado em `phpunit.xml`

## Estrutura Principal

- `app/Models/` — Modelos principais: `Chamado`, `Fila`, `Setor`, `User`, `Comentario`, `Arquivo`, `Patrimonio`
- `app/Http/Controllers/` — Controladores (`ChamadoController`, `FilaController`, `SetorController`, `UserController`, `ComentarioController`, `ArquivoController`, `PatrimonioController`, `AdminController`, `IndexController`)
- `resources/views/` — Views Blade (ex.: `chamados/show/principal.blade.php`, `chamados/show/user-detail.blade.php`)
- `routes/web.php` e `routes/console.php` — Rotas web e comandos Artisan (`setores:sync`)
- `config/chamados.php` — Configurações específicas da aplicação (`usar_foto`, `sistemaPessoas`, etc.)
- `tests/Unit/` — Testes unitários PHPUnit
- `tests/Browser/` — Testes E2E com Laravel Dusk

## Comandos Úteis

```bash
# Sincronização de setores/chefias com o Replicado (ou setores fictícios se REPLICADO_FAKE=1)
php artisan setores:sync
php artisan setores:sync --dry-run

# Testes unitários (usa SQLite em ./test.db com APP_URL=http://localhost forçado pelo phpunit.xml)
./vendor/bin/phpunit

# Testes de navegador (Docker Compose, com APP_URL=http://chamados no .env)
docker compose exec chamados php artisan dusk
```

## Convenções do Projeto e Replicado

- **Idioma:** Código de domínio, nomes de métodos de negócio, comentários, PHPDoc e textos de interface estão em **português**.
- **Replicado em ambiente local:** Com `REPLICADO_FAKE=1` (padrão do `.env.example`), `setores:sync` cria setores fictícios sem consultar o Sybase.
- **Vínculos de usuário (`App\Models\User`):**
  - `obterDetalhesVinculo()` retorna `['setor_sigla' => ..., 'tipo_vinculo' => ...]` a partir dos setores locais e `Pessoa::vinculos($codpes)`.
  - `obterCursoGraduacaoAtivo()` usa `\Uspdev\Replicado\Graduacao::obterCursoAtivo($codpes)`.
  - `obterProgramaPosGraduacaoAtivo()` usa `\Uspdev\Replicado\Posgraduacao::obterVinculoAtivo($codpes)`.
  - `obterPosDocAtivo()` verifica `Pessoa::listarVinculosAtivos($codpes, false)` filtrando `tipvin === 'ALUNOPD'`.
- **UI (Blade / Bootstrap 4):**
  - Badges de vínculo de aluno usam `badge badge-info` (`grad`, `posgrad`, `posdoc`).
  - Em `resources/views/chamados/show/user-detail.blade.php` e `principal.blade.php`, evita-se exibir `Setor: sem setor` quando o usuário possui vínculo ativo de graduação, pós-graduação ou pós-doutorado.
- **Boas práticas:** Preserve comentários e docstrings existentes não relacionados à sua alteração; valide views alteradas com `php artisan view:cache && php artisan view:clear` e arquivos PHP com `php -l`.
