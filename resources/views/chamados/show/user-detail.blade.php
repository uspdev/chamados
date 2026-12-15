{{-- Mostra o icone do usuário e o respectivo card ao clicar --}}
<?php
$user_detail_id = 'user-detail-' . Str::random(5);
$usar_foto = config('chamados.usar_foto');
$detalhes_vinculo = $user->obterDetalhesVinculo();
$codpes = is_numeric($user->codpes) ? (int) $user->codpes : null;

$alunogr = $alunogr ?? $user->obterCursoGraduacaoAtivo();
$alunopos = $alunopos ?? $user->obterProgramaPosGraduacaoAtivo();
$posdoc = $posdoc ?? $user->obterPosDocAtivo();

if ($usar_foto && $codpes) {
  $foto_base64 = \Uspdev\Wsfoto::obter($codpes);
  $foto_src = 'data:image/png;base64,' . $foto_base64;
}
?>

<a class="btn btn-sm btn-light text-primary py-0" data-toggle="collapse" href="#{{ $user_detail_id }}" role="button"
  aria-expanded="false" aria-controls="collapseExample">
  <i class="fas fa-user"></i>
</a>

<div class="collapse" id="{{ $user_detail_id }}">
  <div class="card card-body">
    <span class="text-dark">
      @if ($usar_foto && $codpes)
        <div class="mb-2">
          <img src="{{ $foto_src }}" alt="Foto de {{ $user->name }}" class="img-thumbnail" style="max-width: 120px;">
        </div>
      @endif
      <div>
        {{ $user->codpes }} - {{ $user->name }}
      </div>
      @if (!(($alunogr || $alunopos || $posdoc) && $detalhes_vinculo['setor_sigla'] === 'sem setor'))
        <div>
          Setor: {{ $detalhes_vinculo['setor_sigla'] }} - {{ $detalhes_vinculo['tipo_vinculo'] }}
        </div>
      @endif
      @if ($alunogr)
        <div>
          <span class="badge badge-info">grad</span> {{ $alunogr }}
        </div>
      @endif
      @if ($alunopos)
        <div>
          <span class="badge badge-info">posgrad</span> {{ $alunopos }}
        </div>
      @endif
      @if ($posdoc)
        <div>
          <span class="badge badge-info">posdoc</span> {{ $posdoc }}
        </div>
      @endif
      <div>
        <i class="fas fa-envelope-square mr-2"></i> <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
      </div>
      <div>
        <i class="fas fa-phone mr-2"></i> {{ $user->telefone ?? 'não disponível' }}
      </div>
      @if (config('chamados.sistemaPessoas') && $codpes)
        <div>
          <a href="{{ config('chamados.sistemaPessoas') }}/pessoas/{{ $user->codpes }}" target="_PESSOAS">
            Ver mais em Pessoas <i class="fas fa-share"></i>
          </a>
        </div>
      @endif
    </span>
  </div>
</div>