@php
  $filaInstrucoes = $fila ?? ($chamado->fila ?? null);
  $instrucoesTexto = $filaInstrucoes ? $filaInstrucoes->settings()->get('instrucoes') : null;
@endphp

@if ($instrucoesTexto)
  @php
    $instrucoesHash = md5((string) $instrucoesTexto);
    $instrucoesStorageKey = 'chamados.instrucoes.u' . (auth()->id() ?? 'guest') . '.f' . $filaInstrucoes->id;
  @endphp

  <div class="alert alert-primary collapse {{ empty($hide) ? 'show' : '' }}" role="alert" id="instrucoes"
    data-storage-key="{{ $instrucoesStorageKey }}" data-content-hash="{{ $instrucoesHash }}">
    {!! nl2br(linkify($instrucoesTexto)) !!}
    <button type="button" class="close" data-toggle="collapse" data-target="#instrucoes">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>

  <script>
    (function() {
      var el = document.getElementById('instrucoes');
      if (!el) return;

      var key = el.getAttribute('data-storage-key');
      var hash = el.getAttribute('data-content-hash');

      try {
        var raw = window.localStorage.getItem(key);
        if (!raw) return;

        var data = JSON.parse(raw);
        if (!data || typeof data.hiddenUntil !== 'number' || Date.now() >= data.hiddenUntil || data.hash !== hash) {
          window.localStorage.removeItem(key);
          return;
        }

        el.classList.remove('show');
      } catch (e) {
        // Ignora indisponibilidade de localStorage ou JSON inválido.
      }
    })();
  </script>

  @once
    @section('javascripts_bottom')
      @parent
      <script>
        $(function() {
          $('#instrucoes')
            .on('hide.bs.collapse', function() {
              var $el = $(this);
              var key = $el.attr('data-storage-key');
              var hash = $el.attr('data-content-hash');
              var now = new Date();
              var nextMidnight = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1).getTime();

              try {
                window.localStorage.setItem(key, JSON.stringify({
                  hash: hash,
                  hiddenUntil: nextMidnight
                }));
              } catch (e) {
                // Ignora erro ao gravar no localStorage (ex.: modo privado).
              }
            })
            .on('show.bs.collapse', function() {
              var key = $(this).attr('data-storage-key');

              try {
                window.localStorage.removeItem(key);
              } catch (e) {
                // Ignora erro ao remover do localStorage.
              }
            });
        });
      </script>
    @endsection
  @endonce
@endif
