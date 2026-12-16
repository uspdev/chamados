<?php

use Illuminate\Foundation\Inspiring;
use App\Models\Setor;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

Artisan::command('setores:sync {--dry-run : Simula a sincronização sem alterar o banco de dados}', function () {
    $mensagem = Setor::sincronizarComReplicado((bool) $this->option('dry-run'));

    $this->info($mensagem);
})->describe('Sincroniza setores e chefias com o Replicado');
