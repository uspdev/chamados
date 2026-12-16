<?php

namespace Tests\Unit;

use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetorSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_with_fake_replicado_does_not_persist_sectors(): void
    {
        config([
            'replicado.fake' => true,
            'replicado.codundclg' => 18,
        ]);

        $this->artisan('setores:sync', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY-RUN]')
            ->expectsOutputToContain('Setores criados (2):')
            ->assertSuccessful();

        $this->assertDatabaseCount('setores', 0);
    }

    public function test_normal_sync_with_fake_replicado_persists_sectors(): void
    {
        config([
            'replicado.fake' => true,
            'replicado.codundclg' => 18,
        ]);

        $this->artisan('setores:sync')
            ->expectsOutputToContain('Sincronização de setores concluída')
            ->expectsOutputToContain('Setores criados (2):')
            ->assertSuccessful();

        $this->assertDatabaseCount('setores', 2);

        $unidade = Setor::where('cod_set_replicado', 1)->first();
        $suporte = Setor::where('cod_set_replicado', 2)->first();

        $this->assertNotNull($unidade);
        $this->assertNotNull($suporte);
        $this->assertSame($unidade->id, $suporte->setor_id);
    }

    public function test_dry_run_reports_changes_and_missing_managers_without_mutating_database(): void
    {
        config([
            'replicado.fake' => false,
            'replicado.codundclg' => 18,
            'chamados.usar_replicado' => false,
        ]);

        $raiz = Setor::factory()->create([
            'sigla' => 'UND',
            'nome' => 'Unidade',
            'cod_set_replicado' => 10,
            'cod_set_pai_replicado' => null,
            'setor_id' => null,
        ]);

        $filho = Setor::factory()->create([
            'sigla' => 'FILHO',
            'nome' => 'Antigo Nome',
            'cod_set_replicado' => 20,
            'cod_set_pai_replicado' => 10,
            'setor_id' => $raiz->id,
        ]);

        $extinto = Setor::factory()->create([
            'sigla' => 'EXT',
            'nome' => 'Setor Extinto',
            'cod_set_replicado' => 99,
            'cod_set_pai_replicado' => 10,
            'setor_id' => $raiz->id,
        ]);

        $exChefe = User::factory()->create([
            'codpes' => 111111,
            'name' => 'Ex Chefe',
        ]);
        $filho->users()->attach($exChefe->id, ['funcao' => 'Gerente']);

        $estrutura = \Mockery::mock('alias:Uspdev\\Replicado\\Estrutura');
        $estrutura->shouldReceive('listarSetores')->once()->andReturn([
            [
                'codset' => 10,
                'nomabvset' => 'UND-18',
                'nomset' => 'Unidade',
                'codsetspe' => null,
            ],
            [
                'codset' => 20,
                'nomabvset' => 'FILHO-18',
                'nomset' => 'Novo Nome',
                'codsetspe' => 10,
            ],
            [
                'codset' => 30,
                'nomabvset' => 'NOVO-18',
                'nomset' => 'Setor Novo',
                'codsetspe' => 10,
            ],
        ]);
        $estrutura->shouldReceive('getChefiaSetor')->once()->with(20)->andReturn([
            ['codpes' => 222222, 'nompes' => 'Novo Chefe'],
        ]);
        $estrutura->shouldReceive('getChefiaSetor')->once()->with(30)->andReturn([
            ['codpes' => 333333, 'nompes' => 'Chefe Setor Novo'],
        ]);

        $this->artisan('setores:sync', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY-RUN]')
            ->expectsOutputToContain('Setores criados (1):')
            ->expectsOutputToContain('Setores atualizados (1):')
            ->expectsOutputToContain('Chefes adicionados (2):')
            ->expectsOutputToContain('Novo Chefe (Novo Nome)')
            ->expectsOutputToContain('Chefe Setor Novo (Setor Novo)')
            ->expectsOutputToContain('Gerentes ausentes na chefia do Replicado (1):')
            ->expectsOutputToContain("{$exChefe->name} (111111)")
            ->expectsOutputToContain('Setores marcados como removidos (1):')
            ->expectsOutputToContain('Setor Extinto')
            ->assertSuccessful();

        $this->assertDatabaseCount('setores', 3);
        $this->assertSame('Antigo Nome', $filho->fresh()->nome);
        $this->assertSame('Setor Extinto', $extinto->fresh()->nome);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('user_setor', 1);
        $this->assertDatabaseHas('user_setor', [
            'setor_id' => $filho->id,
            'user_id' => $exChefe->id,
            'funcao' => 'Gerente',
        ]);
    }

    public function test_sync_aborts_when_replicado_returns_empty(): void
    {
        config([
            'replicado.fake' => false,
            'replicado.codundclg' => 18,
        ]);

        $setor = Setor::factory()->create([
            'sigla' => 'STI',
            'nome' => 'Seção de Informática',
            'cod_set_replicado' => 50,
        ]);

        $estrutura = \Mockery::mock('alias:Uspdev\\Replicado\\Estrutura');
        $estrutura->shouldReceive('listarSetores')->twice()->andReturn([]);

        $this->artisan('setores:sync', ['--dry-run' => true])
            ->expectsOutputToContain('[DRY-RUN] Sincronização abortada: nenhum setor retornado pelo Replicado.')
            ->assertSuccessful();

        $this->artisan('setores:sync')
            ->expectsOutputToContain('Sincronização abortada: nenhum setor retornado pelo Replicado.')
            ->assertSuccessful();

        $this->assertSame('Seção de Informática', $setor->fresh()->nome);
    }
}
