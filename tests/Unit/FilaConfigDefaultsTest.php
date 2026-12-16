<?php

namespace Tests\Unit;

use App\Models\Fila;
use Tests\TestCase;

class FilaConfigDefaultsTest extends TestCase
{
    public function test_new_fila_loads_defaults_from_config_file(): void
    {
        $fila = new Fila();

        $this->assertSame('Em elaboração', $fila->estado);

        $template = json_decode($fila->template, true);
        $this->assertSame(['complexidade', 'prioridade', 'tipo'], array_keys($template));
        $this->assertSame('Complexidade', $template['complexidade']['label']);

        $this->assertSame('0', $fila->config->triagem);
        $this->assertSame('0', $fila->config->patrimonio);
        $this->assertSame('1', $fila->config->assunto);
        $this->assertSame('1', $fila->config->descricao);
        $this->assertSame('padrao', $fila->config->posicao_campos);
        $this->assertSame([], $fila->config->campos_a_esquerda);
        $this->assertSame('1', $fila->config->visibilidade->servidores);

        $this->assertCount(3, $fila->config->status);
        $this->assertSame('Aguardando Solicitante', $fila->config->status[0]->label);
        $this->assertSame('danger', $fila->config->status[0]->color);
    }

    public function test_new_fila_respects_runtime_config_overrides(): void
    {
        config([
            'filas.estado' => 'Ativa',
            'filas.template' => [
                'ramal' => [
                    'label' => 'Ramal',
                    'type' => 'text',
                ],
            ],
            'filas.config.status' => [
                [
                    'label' => 'Em Análise',
                    'color' => 'warning',
                ],
            ],
        ]);

        $fila = new Fila();

        $this->assertSame('Ativa', $fila->estado);
        $template = json_decode($fila->template, true);
        $this->assertSame(['ramal'], array_keys($template));
        $this->assertCount(1, $fila->config->status);
        $this->assertSame('Em Análise', $fila->config->status[0]->label);
        $this->assertSame('warning', $fila->config->status[0]->color);
    }

    public function test_get_config_attribute_converts_fallback_status_to_objects(): void
    {
        $fila = new Fila();
        $fila->setRawAttributes(['config' => json_encode(['triagem' => '1'])], true);

        $this->assertCount(3, $fila->config->status);
        $this->assertInstanceOf(\stdClass::class, $fila->config->status[0]);
        $this->assertSame('Aguardando Solicitante', $fila->config->status[0]->label);
        $this->assertSame('danger', $fila->config->status[0]->color);
    }
}
