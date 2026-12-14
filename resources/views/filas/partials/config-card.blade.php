@section('styles')
  @parent
  <style>
    #card-fila-config {
      border: 1px solid coral;
      border-top: 3px solid coral;
    }

  </style>
@endsection

<div class="card mb-3" id="card-fila-config">
  <div class="card-header">
    <i class="fas fa-cogs"></i> Configurações
  </div>
  <div class="card-body">

    {{ html()->form('PUT', 'filas/' . $fila->id)->open() }}
    <input type="hidden" name="card" value="config">

    <div class="ml-2 mt-2">
      <span class="font-weight-bold">Triagem</span>
      @include('ajuda.filas.config-triagem')

      <div class="ml-2">
        <span class="text-muted mr-2">habilitar triagem:</span>

        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[triagem]" value="1"
              {{ $fila->config->triagem ? 'checked' : '' }}>
            Sim
          </label>
        </div>
        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[triagem]" value="0"
              {{ $fila->config->triagem ? '' : 'checked' }}>
            Não
          </label>
        </div>
      </div>
    </div>

    <div class="ml-2 mt-3">
      <span class="font-weight-bold">Patrimônio</span>
      @include('ajuda.filas.config-patrimonio')

      <div class="ml-2">
        <span class="text-muted mr-2">Obrigatório:</span>

        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[patrimonio]" value="1"
              {{ $fila->config->patrimonio ? 'checked' : '' }}>
            Sim
          </label>
        </div>
        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[patrimonio]" value="0"
              {{ $fila->config->patrimonio ? '' : 'checked' }}>
            Não
          </label>
        </div>
      </div>
    </div>

    <div class="ml-2 mt-3">
      <span class="font-weight-bold">Assunto</span>

      <div class="ml-2">
        <span class="text-muted mr-2">Exibir no formulário:</span>

        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[assunto]" value="1"
              {{ ($fila->config->assunto ?? 1) ? 'checked' : '' }}>
            Sim
          </label>
        </div>
        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[assunto]" value="0"
              {{ ($fila->config->assunto ?? 1) ? '' : 'checked' }}>
            Não
          </label>
        </div>
      </div>
    </div>

    <div class="ml-2 mt-3">
      <span class="font-weight-bold">Descrição</span>

      <div class="ml-2">
        <span class="text-muted mr-2">Exibir no formulário:</span>

        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[descricao]" value="1"
              {{ ($fila->config->descricao ?? 1) ? 'checked' : '' }}>
            Sim
          </label>
        </div>
        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[descricao]" value="0"
              {{ ($fila->config->descricao ?? 1) ? '' : 'checked' }}>
            Não
          </label>
        </div>
      </div>
    </div>

    @php
      $posicaoCampos = $fila->config->posicao_campos ?? 'padrao';
      $camposEsquerdaSelecionados = is_array($fila->config->campos_a_esquerda ?? null)
          ? $fila->config->campos_a_esquerda
          : array_filter(array_map('trim', explode(',', (string) ($fila->config->campos_a_esquerda ?? ''))));
      $templateFields = json_decode($fila->template ?? '[]', true) ?: [];
    @endphp

    <div class="ml-2 mt-3">
      <span class="font-weight-bold">Posição dos campos do formulário</span>

      <div class="ml-2">
        <div class="form-check">
          <input class="form-check-input" type="radio" name="config[posicao_campos]" id="posicao_padrao"
                value="padrao" {{ $posicaoCampos === 'padrao' ? 'checked' : '' }}
                onchange="document.getElementById('box-campos-esquerda').style.display='none'">
          <label class="form-check-label" for="posicao_padrao">
            Padrão do sistema
          </label>
        </div>

        <div class="form-check">
          <input class="form-check-input" type="radio" name="config[posicao_campos]" id="posicao_todos_esquerda"
                value="todos_esquerda" {{ $posicaoCampos === 'todos_esquerda' ? 'checked' : '' }}
                onchange="document.getElementById('box-campos-esquerda').style.display='none'">
          <label class="form-check-label" for="posicao_todos_esquerda">
            Todos na coluna da esquerda (ideal quando Assunto e Descrição estiverem ocultos)
          </label>
        </div>

        @if (!empty($templateFields))
          <div class="form-check">
            <input class="form-check-input" type="radio" name="config[posicao_campos]" id="posicao_personalizado"
                  value="personalizado" {{ $posicaoCampos === 'personalizado' ? 'checked' : '' }}
                  onchange="document.getElementById('box-campos-esquerda').style.display='block'">
            <label class="form-check-label" for="posicao_personalizado">
              Escolher quais campos ficam à esquerda
            </label>
          </div>

          <div id="box-campos-esquerda" class="border rounded p-2 mt-2 ml-3 bg-white"
              style="display: {{ $posicaoCampos === 'personalizado' ? 'block' : 'none' }};">
            <small class="text-muted d-block mb-1">Marque os campos que devem aparecer na coluna da esquerda:</small>
            @foreach ($templateFields as $key => $field)
              @php
                $fieldName = is_string($key) && !is_numeric($key) ? $key : ($field['name'] ?? $key);
                $fieldLabel = $field['label'] ?? $fieldName;
              @endphp
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="config[campos_a_esquerda][]"
                      id="campo_esq_{{ $loop->index }}" value="{{ $fieldName }}"
                      {{ in_array($fieldName, $camposEsquerdaSelecionados) ? 'checked' : '' }}>
                <label class="form-check-label" for="campo_esq_{{ $loop->index }}">
                  {{ $fieldLabel }} <span class="text-muted small">({{ $fieldName }})</span>
                </label>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>

    <div class="ml-2 mt-3">
      <span class="font-weight-bold">Comentários</span>

      <div class="ml-2">
        <span class="text-muted mr-2">permitir edição pelo autor:</span>

        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[editar_comentarios]" value="1"
              {{ $fila->config->editar_comentarios ? 'checked' : '' }}>
            Sim
          </label>
        </div>
        <div class="form-check form-check-inline">
          <label class="form-check-label">
            <input class="form-check-input" type="radio" name="config[editar_comentarios]" value="0"
              {{ $fila->config->editar_comentarios ? '' : 'checked' }}>
            Não
          </label>
        </div>

        <div class="form-group mt-2">
          <label for="editar_comentarios_timeout_horas" class="text-muted">timeout para edição em horas:</label>
          <input class="form-control form-control-sm col-md-2" type="number" min="0"
            id="editar_comentarios_timeout_horas" name="config[editar_comentarios_timeout_horas]"
            value="{{ $fila->config->editar_comentarios_timeout_horas }}">
          <small class="form-text text-muted">Use 0 para permitir edição sem limite de tempo.</small>
        </div>
      </div>
    </div>

    <x-textarea class="mt-3" label="<b>Instruções</b>" name="settings[instrucoes]"
      value="{!! $fila->settings()->get('instrucoes') !!}" helpView="ajuda.filas.config-instrucoes" />

    <div class="mt-3">
      <input class="btn-sm btn-primary" id="config_submit" type="submit" name="ok" value="Salvar Configurações">
    </div>
    {{ html()->form()->close() }}
  </div>
</div>
