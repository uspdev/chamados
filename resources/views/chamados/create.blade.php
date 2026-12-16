@extends('master')

@section('title', 'Novo Chamado')

@section('content_header')
@stop

@section('javascripts_bottom')
  @parent
@stop

@section('content')
  @parent

  @php
    $posCampos = $fila->obterConfigPosicaoCampos();
    $todosAEsquerda = $posCampos['todos_esquerda'];
    $camposAEsquerda = $posCampos['campos'];

    $deveIrParaEsquerda = function ($input) use ($todosAEsquerda, $camposAEsquerda) {
        if ($todosAEsquerda) {
            return true;
        }
        if (!is_array($input) || empty($camposAEsquerda)) {
            return false;
        }
        $labelText = trim(strip_tags(strval($input[0] ?? '')));
        if (in_array(strval($input[0] ?? ''), $camposAEsquerda, true) || ($labelText !== '' && in_array($labelText, $camposAEsquerda, true))) {
            return true;
        }
        $inputHtml = strval($input[1] ?? '');
        foreach ($camposAEsquerda as $campo) {
            if ($campo !== '' && str_contains($inputHtml, "name=\"extras[{$campo}]\"")) {
                return true;
            }
        }
        return false;
    };
  @endphp

  <div class="card bg-light mb-3">
    <div class="card-header">
      <span class="text-muted">Novo chamado para</span> ({{ $fila->setor->sigla }}) {{ $fila->nome }}
      @include('chamados.partials.instrucoes-da-fila-badge')
      <div class="small ml-3">{{ $fila->descricao }}</div>
    </div>
    <div class="card-body">

      @include('chamados.partials.instrucoes-da-fila')

      <form method="POST" role="form" action="{{ route('chamados.store', $fila->id) }}">
        @csrf
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label for="autor" class="control-label">Por</label>
              <input class="form-control" type="text" name="autor" value="{{ \Auth::user()->name }}" disabled>
              <br>
              @foreach ($form as $input)
                @if (is_array($input) && $deveIrParaEsquerda($input))
                  @foreach ($input as $element)
                    {{ $element }}
                  @endforeach
                  <br>
                @endif
              @endforeach

              @if ($fila->config->assunto ?? 1)
                <label for="assunto" class="control-label"><i class="fas fa-star-of-life fa-sm text-danger"></i> Assunto</label>
                <input class="form-control" type="text" name="assunto" value="{{ old('assunto') }}" required>
                <br>
              @endif

              @if ($fila->config->descricao ?? 1)
                <x-textarea class="" label='<i class="fas fa-star-of-life fa-sm text-danger"></i> Descrição' name="descricao" />
              @endif
            </div>
          </div>

          {{-- renderiza o formulario personalizado da fila --}}
          @if (!$todosAEsquerda)
            <div class="col-md-6">
              <div class="form-group">
                @foreach ($form as $input)
                  @if (is_array($input) && !$deveIrParaEsquerda($input))
                    @foreach ($input as $element)
                      {{ $element }}
                    @endforeach
                    <br>
                  @endif
                @endforeach
              </div>
            </div>
          @endif

        </div>
        <div class="form-group card-header">
          <button type="button" class="btn btn-secondary" onclick="window.history.back();"><i
              class="fas fa-times-circle"></i> Cancelar</button>
          <button type="submit" class="btn btn-primary">Enviar <i class="fas fa-check-circle"></i></button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('javascripts_bottom')
    @parent
    @push('scripts')
      <script src="js/functions.js"></script>
    @endpush
    <script type="text/javascript">
      /* @autor uspdev/alecosta 10/02/2022
       * Ao carregar a página ordena todos os campos caixa de seleção adicionados na fila
      */
      $(document).ready(function() {
        aplicarMascaraData();
        // Pega todos os campos extras que são caixa de seleção
        $('select[name^="extras"]').each(function () {
          var nameField = $(this).prop('name');
          // Considerando que todo campo adicionado na fila tenha o nome padrão extras[alguma-coisa]
          var start = 7;
          var end = nameField.length - 1;
          // Ordena as opções do campo caixa de seleção
          $(ordenarOpcoes(nameField.substring(start, end)));
        });
      });
  </script>
@endsection
