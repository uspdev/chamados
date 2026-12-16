<?php

namespace Tests\Unit;

use App\Models\Chamado;
use App\Models\Fila;
use App\Models\User;
use App\Utils\JSONForms;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChamadoCamposVisibilidadeTest extends TestCase
{
    use RefreshDatabase;
    private function criarChamadoComConfig(array $configOverrides): Chamado
    {
        $config = array_merge(config('filas.config', []), $configOverrides);

        $fila = new Fila();
        $fila->id = 1;
        $fila->setRawAttributes(['config' => json_encode($config)], true);

        $chamado = new Chamado([
            'assunto' => 'Assunto de teste',
            'descricao' => 'Descrição de teste',
            'status' => 'Em andamento',
        ]);
        $chamado->id = 1;
        $chamado->created_at = Carbon::now();
        $chamado->setRelation('fila', $fila);

        return $chamado;
    }

    public function test_show_principal_e_edicao_ocultam_assunto_e_descricao_quando_desabilitados(): void
    {
        $chamado = $this->criarChamadoComConfig([
            'assunto' => '0',
            'descricao' => '0',
        ]);

        $principalHtml = view('chamados.show.principal', [
            'chamado' => $chamado,
            'autor' => null,
        ])->render();

        $this->assertStringNotContainsString('Assunto:', $principalHtml);
        $this->assertStringNotContainsString('Descrição:', $principalHtml);

        $editarHtml = view('chamados.show.editar-formulario-btn', [
            'chamado' => $chamado,
            'form' => [],
        ])->render();

        $this->assertStringNotContainsString('name="assunto"', $editarHtml);
        $this->assertStringNotContainsString('name="descricao"', $editarHtml);
        $this->assertStringNotContainsString('<hr />', $editarHtml);
    }

    public function test_show_principal_e_edicao_exibem_assunto_e_descricao_quando_habilitados(): void
    {
        $chamado = $this->criarChamadoComConfig([
            'assunto' => '1',
            'descricao' => '1',
        ]);

        $principalHtml = view('chamados.show.principal', [
            'chamado' => $chamado,
            'autor' => null,
        ])->render();

        $this->assertStringContainsString('Assunto:', $principalHtml);
        $this->assertStringContainsString('Assunto de teste', $principalHtml);
        $this->assertStringContainsString('Descrição:', $principalHtml);
        $this->assertStringContainsString('Descrição de teste', $principalHtml);

        $editarHtml = view('chamados.show.editar-formulario-btn', [
            'chamado' => $chamado,
            'form' => [],
        ])->render();

        $this->assertStringContainsString('name="assunto"', $editarHtml);
        $this->assertStringContainsString('name="descricao"', $editarHtml);
        $this->assertStringContainsString('<hr />', $editarHtml);
    }

    public function test_dividir_campos_template_respeita_posicao_configurada(): void
    {
        $template = json_decode(json_encode([
            'prioridade' => [
                'label' => 'Prioridade',
                'type' => 'select',
                'value' => ['alta' => 'Alta'],
            ],
            'sala' => [
                'label' => 'Sala',
                'type' => 'text',
            ],
            'nota_interna' => [
                'label' => 'Nota Interna',
                'type' => 'textarea',
                'can' => 'atendente',
            ],
        ]));

        // padrao sem chamadoCamposAEsquerda
        config(['chamados.chamadoCamposAEsquerda' => []]);
        $chamadoPadrao = $this->criarChamadoComConfig(['posicao_campos' => 'padrao']);
        $divPadrao = $chamadoPadrao->fila->dividirCamposTemplate($template);
        $this->assertSame([], array_keys($divPadrao['esquerda']));
        $this->assertSame(['prioridade', 'sala'], array_keys($divPadrao['direita']));

        // padrao com chamadoCamposAEsquerda
        config(['chamados.chamadoCamposAEsquerda' => ['Sala']]);
        $divPadraoComGlobal = $chamadoPadrao->fila->dividirCamposTemplate($template);
        $this->assertSame(['sala'], array_keys($divPadraoComGlobal['esquerda']));
        $this->assertSame(['prioridade'], array_keys($divPadraoComGlobal['direita']));

        // todos_esquerda
        $chamadoTodosEsquerda = $this->criarChamadoComConfig(['posicao_campos' => 'todos_esquerda']);
        $divTodos = $chamadoTodosEsquerda->fila->dividirCamposTemplate($template);
        $this->assertSame(['prioridade', 'sala'], array_keys($divTodos['esquerda']));
        $this->assertSame([], array_keys($divTodos['direita']));

        // personalizado
        $chamadoPersonalizado = $this->criarChamadoComConfig([
            'posicao_campos' => 'personalizado',
            'campos_a_esquerda' => ['prioridade'],
        ]);
        $divPersonalizado = $chamadoPersonalizado->fila->dividirCamposTemplate($template);
        $this->assertSame(['prioridade'], array_keys($divPersonalizado['esquerda']));
        $this->assertSame(['sala'], array_keys($divPersonalizado['direita']));
    }

    public function test_show_principal_e_dados_formulario_renderizam_campos_divididos(): void
    {
        $template = json_decode(json_encode([
            'prioridade' => [
                'label' => 'Prioridade',
                'type' => 'select',
                'value' => ['alta' => 'Alta'],
            ],
            'sala' => [
                'label' => 'Sala',
                'type' => 'text',
            ],
        ]));
        $extras = json_decode(json_encode([
            'prioridade' => 'alta',
            'sala' => 'B-203',
        ]));

        $chamado = $this->criarChamadoComConfig([
            'posicao_campos' => 'personalizado',
            'campos_a_esquerda' => ['prioridade'],
        ]);
        $div = $chamado->fila->dividirCamposTemplate($template);

        $principalHtml = view('chamados.show.principal', [
            'chamado' => $chamado,
            'autor' => null,
            'extras' => $extras,
            'templateEsquerda' => $div['esquerda'],
        ])->render();

        $this->assertStringContainsString('Prioridade:', $principalHtml);
        $this->assertStringContainsString('Alta', $principalHtml);
        $this->assertStringNotContainsString('Sala:', $principalHtml);

        $direitaHtml = view('chamados.show.dados-formulario', [
            'template' => $template,
            'templateCampos' => $div['direita'],
            'extras' => $extras,
        ])->render();

        $this->assertStringContainsString('Sala:', $direitaHtml);
        $this->assertStringContainsString('B-203', $direitaHtml);
        $this->assertStringNotContainsString('Prioridade:', $direitaHtml);
    }

    public function test_sincronizar_campos_a_esquerda_com_template_remove_campos_obsoletos(): void
    {
        $fila = new Fila();
        $fila->config = array_merge(config('filas.config', []), [
            'posicao_campos' => 'personalizado',
            'campos_a_esquerda' => ['prioridade', 'campo_removido', 'sala'],
        ]);
        $fila->template = json_encode([
            'sala' => ['label' => 'Sala', 'type' => 'text'],
            'novo_campo' => ['label' => 'Novo Campo', 'type' => 'text'],
        ]);

        $fila->sincronizarCamposAEsquerdaComTemplate();

        $this->assertSame(['sala'], $fila->config->campos_a_esquerda);
    }

    public function test_salvar_template_limpa_campos_a_esquerda_obsoletos(): void
    {
        $admin = User::factory()->create(['is_admin' => 1]);
        $fila = Fila::factory()->create([
            'template' => json_encode([
                'sala' => ['label' => 'Sala', 'type' => 'text'],
                'antigo' => ['label' => 'Antigo', 'type' => 'text'],
            ]),
        ]);
        $fila->config = array_merge(config('filas.config', []), [
            'posicao_campos' => 'personalizado',
            'campos_a_esquerda' => ['sala', 'antigo'],
        ]);
        $fila->save();

        $this->withSession(['perfil' => 'admin'])
            ->actingAs($admin)
            ->post("/filas/{$fila->id}/template_json", [
                'template' => json_encode([
                    'sala' => ['label' => 'Sala', 'type' => 'text'],
                    'novo' => ['label' => 'Novo', 'type' => 'text'],
                ]),
            ])
            ->assertRedirect();

        $fila->refresh();
        $this->assertSame(['sala'], $fila->config->campos_a_esquerda);

        $this->withSession(['perfil' => 'admin'])
            ->actingAs($admin)
            ->post("/filas/{$fila->id}/template", [
                'template' => [
                    'novo' => ['label' => 'Novo', 'type' => 'text'],
                ],
                'new' => ['label' => '', 'type' => ''],
            ])
            ->assertRedirect();

        $fila->refresh();
        $this->assertSame([], $fila->config->campos_a_esquerda);
    }

    public function test_create_nao_move_campo_para_esquerda_por_falso_positivo(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $fila = Fila::factory()->create([
            'template' => json_encode([
                'sala' => ['label' => 'Sala', 'type' => 'text'],
                'ramal' => ['label' => 'Ramal', 'type' => 'text'],
            ]),
        ]);
        $fila->config = array_merge(config('filas.config', []), [
            'posicao_campos' => 'personalizado',
            'campos_a_esquerda' => ['text', '1', 'sala'],
        ]);
        $fila->save();

        $chamado = new Chamado();
        $chamado->fila = $fila;
        $form = JSONForms::generateForm($fila);

        $this->withViewErrors([]);
        $html = view('chamados.create', compact('fila', 'chamado', 'form'))->render();

        $posAssunto = strpos($html, 'name="assunto"');
        $posSala = strpos($html, 'name="extras[sala]"');
        $posRamal = strpos($html, 'name="extras[ramal]"');

        $this->assertNotFalse($posAssunto);
        $this->assertNotFalse($posSala);
        $this->assertNotFalse($posRamal);
        $this->assertLessThan($posAssunto, $posSala);
        $this->assertGreaterThan($posAssunto, $posRamal);
    }
}
