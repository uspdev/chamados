<?php

namespace Tests\Unit;

use App\Models\Chamado;
use App\Models\Fila;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrucoesFilaViewTest extends TestCase
{
    use RefreshDatabase;

    private function criarFilaComInstrucoes(?string $instrucoes): Fila
    {
        $fila = Fila::factory()->create();
        if ($instrucoes !== null) {
            $fila->settings()->set('instrucoes', $instrucoes);
        }

        return $fila;
    }

    public function test_nao_renderiza_quando_instrucoes_esta_vazio(): void
    {
        $fila = $this->criarFilaComInstrucoes(null);
        $chamado = new Chamado();
        $chamado->setRelation('fila', $fila);

        $html = view('chamados.partials.instrucoes-da-fila', ['chamado' => $chamado])->render();

        $this->assertSame('', trim($html));
    }

    public function test_renderiza_chaves_independentes_por_fila_e_usuario_e_hash_do_conteudo(): void
    {
        $fila1 = $this->criarFilaComInstrucoes('Instruções da fila 1');
        $fila2 = $this->criarFilaComInstrucoes('Instruções da fila 2');

        $chamado1 = new Chamado();
        $chamado1->setRelation('fila', $fila1);

        $chamado2 = new Chamado();
        $chamado2->setRelation('fila', $fila2);

        $htmlGuest = view('chamados.partials.instrucoes-da-fila', ['chamado' => $chamado1])->render();

        $this->assertStringContainsString('collapse show', $htmlGuest);
        $this->assertStringContainsString('data-storage-key="chamados.instrucoes.uguest.f' . $fila1->id . '"', $htmlGuest);
        $this->assertStringContainsString('data-content-hash="' . md5('Instruções da fila 1') . '"', $htmlGuest);

        $user = User::factory()->create();
        $this->actingAs($user);

        $htmlUserFila1 = view('chamados.partials.instrucoes-da-fila', ['chamado' => $chamado1])->render();
        $htmlUserFila2 = view('chamados.partials.instrucoes-da-fila', ['chamado' => $chamado2])->render();

        $this->assertStringContainsString('data-storage-key="chamados.instrucoes.u' . $user->id . '.f' . $fila1->id . '"', $htmlUserFila1);
        $this->assertStringContainsString('data-storage-key="chamados.instrucoes.u' . $user->id . '.f' . $fila2->id . '"', $htmlUserFila2);
        $this->assertStringContainsString('data-content-hash="' . md5('Instruções da fila 2') . '"', $htmlUserFila2);

        $fila1->settings()->set('instrucoes', 'Instruções atualizadas da fila 1');
        $htmlAtualizada = view('chamados.partials.instrucoes-da-fila', ['chamado' => $chamado1])->render();
        $this->assertStringContainsString('data-content-hash="' . md5('Instruções atualizadas da fila 1') . '"', $htmlAtualizada);
    }

    public function test_respeita_hide_para_chamados_fechados(): void
    {
        $fila = $this->criarFilaComInstrucoes('Instruções importantes');
        $chamado = new Chamado();
        $chamado->setRelation('fila', $fila);

        $html = view('chamados.partials.instrucoes-da-fila', [
            'chamado' => $chamado,
            'hide' => true,
        ])->render();

        $this->assertStringContainsString('class="alert alert-primary collapse "', $html);
        $this->assertStringNotContainsString('collapse show', $html);
    }
}
