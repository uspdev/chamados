@section('styles')
  @parent
  <style>
    #card-principal-conteudo {
      font-size: 1.1em !important;
    }

  </style>
@endsection

<div id="card-principal-conteudo">

  @if ($chamado->status == 'Fechado')
    <div class="card mb-1">
      @if ($chamado->isFinalizado())
        <div class="card-body text-white bg-danger py-2">
          Este chamado está finalizado. Caso seja necessário abra um novo chamado.
        </div>
      @else
        <div class="card-body text-dark bg-warning py-2">
          Este chamado está fechado. Caso seja necessário ele poderá ser reaberto até
          {{ $chamado->reabrirEm()->format('d/m/Y') }} adicionando um novo comentário.
        </div>
      @endif
    </div>
  @else
    @cannot('update',$chamado)
    <div class="card mb-1">
      <div class="card-body text-dark bg-warning py-2">
        Seu acesso a este chamado é somente leitura pois você não consta na lista de pessoas.
      </div>
    </div>
    @endcannot
  @endif

  <span class="text-muted">Criado por:</span>
  @if ($autor)
    @php
      $autor_setor = $autor->setores()->wherePivot('funcao', '!=', 'Gerente')->first()->sigla ?? null;
      $autor_grad = $autor->obterCursoGraduacaoAtivo();
      $autor_pos = $autor->obterProgramaPosGraduacaoAtivo();
      $autor_posdoc = $autor->obterPosDocAtivo();
    @endphp
    {{ $autor->name }}
    @if ($autor_setor)
      ({{ $autor_setor }})
    @elseif (!$autor_grad && !$autor_pos && !$autor_posdoc)
      (sem setor)
    @endif
    @if ($autor_grad)
      <span class="badge badge-info">grad</span>
    @endif
    @if ($autor_pos)
      <span class="badge badge-info">posgrad</span>
    @endif
    @if ($autor_posdoc)
      <span class="badge badge-info">posdoc</span>
    @endif
    @include('chamados.show.user-detail', ['user' => $autor, 'alunogr' => $autor_grad, 'alunopos' => $autor_pos, 'posdoc' => $autor_posdoc])<br>
  @else
    <span class="text-danger">** Sem autor **</span>
  @endif

  <span class="text-muted">Criado em:</span> {{ $chamado->created_at->format('d/m/Y H:i') }}<br>

  @if (!is_null($chamado->fechado_em))
    <span class="text-muted">Fechado em</span>:
    {{ $chamado->fechado_em->format('d/m/Y H:i') }}<br>
  @endif

  @if (!empty($templateEsquerda))
    @include('chamados.show.dados-formulario', ['templateCampos' => $templateEsquerda])
  @endif

  @if ($chamado->fila->config->assunto ?? 1)
    <span class="text-muted">Assunto:</span> {{ $chamado->assunto }}<br>
  @endif
  @if ($chamado->fila->config->descricao ?? 1)
    <span class="text-muted">Descrição:</span> {!! $chamado->descricao ?? '' !!}<br>
  @endif
  <br>
</div>
