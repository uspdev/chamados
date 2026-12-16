<?php

namespace Tests\Unit;

use App\Models\Fila;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class FilaAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['chamados.usar_replicado' => false]);
    }

    # auxiliares
    private function deslogado($method, $url)
    {
        $response = $this->$method($url);
        $response->assertStatus(302);
        $this->assertStringContainsString('/login</title>', $response->content());
    }

    private function noadmin403($method, $url, $data = [])
    {
        $user = User::factory()->create();
        $client = $this->actingAs($user);
        $response = $method === 'get' ? $client->get($url) : $client->$method($url, $data);
        $response->assertStatus(403);
    }

    private function adminSuccess($method, $url, $data = [], $code = 200)
    {
        $user = User::factory()->create(['is_admin' => 1]);
        $client = $this->withSession(['perfil' => 'admin'])->actingAs($user);
        $response = $method === 'get' ? $client->get($url) : $client->$method($url, $data);
        $response->assertStatus($code);
        # o restante das checagens é feita em cada teste
        return $response;
    }

    #
    # index
    #
    public function testIndexDeslogado()
    {
        $this->deslogado('get', '/filas');
    }

    public function testIndexNoAdmin()
    {
        $this->noadmin403('get', '/filas');
    }

    public function testIndexAdmin()
    {
        $response = $this->adminSuccess('get', '/filas');
        $this->assertStringContainsString('Filas</span>', $response->content());
    }

    #
    # store
    #
    public function testStoreDeslogado()
    {
        $this->deslogado('post', '/filas');
    }

    public function testStoreNoAdmin()
    {
        $setor = Setor::factory()->create();
        $data = [
            'setor_id' => $setor->id,
            'nome' => 'teste',
            'descricao' => 'teste'
        ];
        $this->noadmin403('post', '/filas', $data);
    }

    public function testStoreAdmin()
    {
        $setor = Setor::factory()->create();
        $data = [
            'setor_id' => $setor->id,
            'nome' => 'teste',
            'descricao' => 'teste'
        ];
        $response = $this->adminSuccess('post', '/filas', $data, 302);
        $fila = Fila::where($data)->first();
        $fila->delete();
        $this->assertEquals(Fila::where($data)->first(), null);
    }

    #
    # create desativado
    #

    #
    # show
    #
    public function testShowDeslogado()
    {
        $fila = Fila::factory()->create();
        $this->deslogado('get', "/filas/{$fila->id}");
    }

    public function testShowNoAdmin()
    {
        $fila = Fila::factory()->create();
        $this->noadmin403('get', "/filas/{$fila->id}");
    }

    public function testShowAdmin()
    {
        $fila = Fila::factory()->create();
        $response = $this->adminSuccess('get', "/filas/{$fila->id}");
        $this->assertStringContainsString('Setor:', $response->content());
    }

    #
    # update
    #
    public function testUpdateDeslogado()
    {
        $fila = Fila::factory()->create();
        $this->deslogado('put', "/filas/{$fila->id}");
    }

    public function testUpdateNoAdmin()
    {
        $fila = Fila::factory()->create();
        $this->noadmin403('put', "/filas/{$fila->id}");
    }

    public function testUpdateAdmin()
    {
        $fila = Fila::factory()->create();
        $data = [
            '_method' => 'PUT',
            'nome' => 'teste2'
        ];
        $response = $this->adminSuccess('post', "/filas/{$fila->id}", $data, 302);
        $fila->refresh();
        $this->assertEquals($fila->nome, 'teste2');
    }

    #
    # destroy desativado
    #

    #
    # edit desativado
    #

    #
    # storePessoa
    #
    public function testStorePessoaDeslogado()
    {
        $fila = Fila::factory()->create();
        $this->deslogado('post', "/filas/{$fila->id}/pessoas");
    }

    # user_fila não tem funcao padrão
    public function testStorePessoaNoAdmin()
    {
        $fila = Fila::factory()->create();
        $data = [
            'codpes' => '3141592',
            'funcao' => 'Gerente'
        ];
        $this->noadmin403('post', "/filas/{$fila->id}/pessoas", $data);
    }

    public function testStorePessoaAdmin()
    {
        $fila = Fila::factory()->create();
        $target = User::factory()->create();
        $codpes = $target->codpes;
        $data = [
            'codpes' => $codpes,
            'funcao' => 'Gerente'
        ];
        $response = $this->adminSuccess('post', "/filas/{$fila->id}/pessoas", $data, 302);
        $fila->refresh();
        $user = $fila->users->where('codpes', $codpes)->first();
        $this->assertEquals($user->pivot->funcao, 'Gerente');
    }

    #
    # destroyPessoa
    #
    public function testDestroyPessoaDeslogado()
    {
        $fila = Fila::factory()->create();
        $target = User::factory()->create();
        $this->deslogado('delete', "/filas/{$fila->id}/pessoas/{$target->id}");
    }

    public function testDestroyPessoaNoAdmin()
    {
        $fila = Fila::factory()->create();
        $target = User::factory()->create();
        $fila->users()->attach($target->id, ['funcao' => 'Gerente']);
        $this->noadmin403('delete', "/filas/{$fila->id}/pessoas/{$target->id}");
    }

    public function testDestroyPessoaAdmin()
    {
        $fila = Fila::factory()->create();
        $target = User::factory()->create();
        $fila->users()->attach($target->id, ['funcao' => 'Gerente']);
        $data = [
            '_method' => 'delete'
        ];
        $response = $this->adminSuccess('post', "/filas/{$fila->id}/pessoas/{$target->id}", $data, 302);
        $fila->refresh();
        $this->assertEquals($fila->users->where('id', $target->id)->first(), null);
    }

    #
    # createTemplate
    #
    public function testCreateTemplateDeslogado()
    {
        $fila = Fila::factory()->create();
        $this->deslogado('get', "/filas/{$fila->id}/template");
    }

    public function testCreateTemplateNoAdmin()
    {
        $fila = Fila::factory()->create();
        $this->noadmin403('get', "/filas/{$fila->id}/template");
    }

    public function testCreateTemplateAdmin()
    {
        $fila = Fila::factory()->create();
        $response = $this->adminSuccess('get', "/filas/{$fila->id}/template");
        $this->assertStringContainsString('id="template-form"', $response->content());
    }

    #
    # storeTemplate
    #
    public function testStoreTemplateDeslogado()
    {
        $fila = Fila::factory()->create();
        $this->deslogado('post', "/filas/{$fila->id}/template");
    }

    public function testStoreTemplateNoAdmin()
    {
        $fila = Fila::factory()->create();
        $this->noadmin403('post', "/filas/{$fila->id}/template");
    }

    public function testStoreTemplateAdmin()
    {
        $fila = Fila::factory()->create();
        $new = [
            'label' => 'teste',
            'type' => 'text'
        ];
        $data = [
            'campo' => 'teste',
            'new' => $new
        ];
        $response = $this->adminSuccess('post', "/filas/{$fila->id}/template", $data, 302);
        $fila->refresh();
        $this->assertStringContainsString('"label":"teste"', $fila->template);
    }

    #
    # storeTemplateJson
    #

    public function testStoreTemplateJsonDeslogado()
    {
        $fila = Fila::factory()->create();
        $this->deslogado('post', "/filas/{$fila->id}/template_json");
    }

    public function testStoreTemplateJsonNoAdmin()
    {
        $fila = Fila::factory()->create();
        $this->noadmin403('post', "/filas/{$fila->id}/template_json");
    }

    public function testStoreTemplateJsonAdmin()
    {
        $fila = Fila::factory()->create();
        $data = [
            'template' => '{"teste2":{"label":"teste2","type":"text"}}'
        ];
        $response = $this->adminSuccess('post', "/filas/{$fila->id}/template_json", $data, 302);
        $fila->refresh();
        $this->assertStringContainsString('"label":"teste2"', $fila->template);
    }
}
