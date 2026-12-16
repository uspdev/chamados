<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Uspdev\Replicado\Estrutura;

class Setor extends Model
{
    use HasFactory;

    # setores não segue convenção do laravel para nomes de tabela
    protected $table = 'setores';

    protected $fillable = [
        'sigla',
        'nome',
        'setor_id',
        'cod_set_replicado',
        'cod_set_pai_replicado',
    ];

    public const rules = [
        'sigla' => ['required', 'max:15'],
        'nome' => ['required', 'max:255'],
        'setor_id' => 'integer',
        'cod_set_replicado' => 'nullable',
        'cod_set_pai_replicado' => 'nullable',
    ];

    # funcoes é pivot do relacionamento com users
    public const funcoes = ['Gerente', 'Colaborador'];

    protected const fields = [
        [
            'name' => 'sigla',
            'label' => 'Sigla',
        ],
        [
            'name' => 'nome',
            'label' => 'Nome',
        ],
        [
            'name' => 'setor_id',
            'label' => 'Pai',
            'type' => 'select',
            'model' => 'Setor',
            'data' => [],
        ],
    ];

    /**
     * utilizado nas views common
     */
    public static function getFields()
    {
        $fields = SELF::fields;
        //return $fields;
        foreach ($fields as &$field) {
            if (substr($field['name'], -3) == '_id') {
                $class = '\\App\\Models\\' . $field['model'];
                $field['data'] = $class::allToSelect();
            }
        }
        return $fields;
    }

    /**
     * retorna todos os setores autorizados para o usuário
     * utilizado nas views common, para o select
     */
    public static function allToSelect()
    {
        $setores = SELF::get();
        $ret = [];
        foreach ($setores as $setor) {
            if (Gate::allows('setores.view', $setor)) {
                $ret[$setor->id] = $setor->sigla . ' - ' . $setor->nome;
            }
        }
        return $ret;
    }

    /**
     * Retorna o nome da coluna padrão exibida ao referenciar Setor em listagens genéricas (views common).
     *
     * @return string
     */
    public static function getDefaultColumn()
    {
        return 'sigla';
    }

    /**
     * Vincula um usuário a um setor com uma função específica.
     *
     * Vinculo Servidor é único e atualizado a cada login
     * Demais vinculos (p.ex. Gerente) pode ser com mais de um setor
     *
     * @param  \App\Models\Setor $setor O setor ao qual o usuário será vinculado.
     * @param  \App\Models\User  $user  O usuário a ser vinculado.
     * @param  string $funcao A função que o usuário exercerá no setor (ex: "Servidor", "Gerente").
     *
     * @return void
     */
    public static function vincularPessoa($setor, $user, $funcao)
    {
        $setoresServidor = $user->setores()
            ->wherePivot('funcao', $funcao)
            ->get();

        // usuário pode ter somente 1 vinculo de Servidor
        if ($funcao == 'Servidor' && ($setoresServidor->count() > 1 || $setoresServidor->doesntContain($setor))) {
            $user->setores()->wherePivot('funcao', 'Servidor')->detach();
            $setor->users()->attach($user->id, ['funcao' => 'Servidor']);
            config('app.debug') && Log::info("Atualizado setor de $user->codpes para $setor->sigla na função $funcao");
        }

        // para demais vinculos
        if ($funcao != 'Servidor') {
            $u = $setor->users()->where('user_id', $user->id)->wherePivot('funcao', $funcao)->withPivot('funcao')->first();

            // vamos cadastrar ou atualizar o setor somente se mudou de setor
            if (empty($u) || $u->pivot->funcao != $funcao) {
                $setor->users()->wherePivot('funcao', $funcao)->detach($user);
                $user->setores()->attach($setor, ['funcao' => $funcao]);
                config('app.debug') && Log::info("Atualizado setor de $user->codpes para $setor->sigla na função $funcao");
            }
        }
    }

    /**
     * Setores fictícios, na mesma estrutura de Estrutura::listarSetores(),
     * usados no lugar do replicado quando REPLICADO_FAKE está ativo.
     *
     * @param int|string|null $cod_unidade Código da unidade usado como sufixo na sigla (nomabvset) dos setores fictícios.
     * @return array<int, array{codset: int, nomabvset: string, nomset: string, codsetspe: int|null}>
     */
    protected static function setoresFicticios($cod_unidade)
    {
        return [
            [
                'codset' => 1,
                'nomabvset' => 'UNIDADE-' . $cod_unidade,
                'nomset' => 'Unidade',
                'codsetspe' => null,
            ],
            [
                'codset' => 2,
                'nomabvset' => 'SSM-' . $cod_unidade,
                'nomset' => 'Setor de Suporte e Manutenção',
                'codsetspe' => 1,
            ],
        ];
    }

    /**
     * Sincroniza os setores com o replicado e retorna uma mensagem com as estatísticas
     *
     * Adiciona, remove e renomeia os setores.
     * Adiciona os chefes como gerentes dos setores.
     * Não remove os antigos pois se for substituição vai remover o chefe de fato.
     * Chamado no artisan setores:sync
     *
     * @param bool $dryRun Quando true, simula todas as etapas sem persistir alterações em setores, users ou user_setor.
     */
    public static function sincronizarComReplicado(bool $dryRun = false)
    {
        $estatisticas = [
            'setores_criados' => [],
            'setores_atualizados' => [],
            'chefes_adicionados' => [],
            'chefes_ausentes_no_replicado' => [],
            'setores_removidos' => [],
        ];

        // Com REPLICADO_FAKE ativo não consulta o replicado: usa setores fictícios
        $fake = config('replicado.fake');
        $cod_unidade = config('replicado.codundclg');
        $setores_repl = $fake ? self::setoresFicticios($cod_unidade) : Estrutura::listarSetores();

        if (empty($setores_repl)) {
            $mensagem = ($dryRun ? '[DRY-RUN] ' : '') . 'Sincronização abortada: nenhum setor retornado pelo Replicado.';
            if (!$dryRun) {
                Log::warning($mensagem);
            }
            return $mensagem;
        }

        // Primeiro loop: cria ou atualiza setores
        $setores_por_codset = [];
        foreach ($setores_repl as $setor_repl) {
            $setor = self::firstOrNew(['cod_set_replicado' => $setor_repl['codset']]);
            $is_novo = !$setor->exists;

            // Atualiza atributos
            $setor->sigla = str_replace('-' . $cod_unidade, '', $setor_repl['nomabvset']);
            $setor->nome = $setor_repl['nomset'];
            $setor->cod_set_replicado = $setor_repl['codset'];
            $setor->cod_set_pai_replicado = $setor_repl['codsetspe'];

            if ($is_novo) {
                if (!$dryRun) {
                    $setor->save();
                }
                $estatisticas['setores_criados'][] = $setor->nome;
            } elseif ($setor->isDirty()) {
                if (!$dryRun) {
                    $setor->save();
                }
                $estatisticas['setores_atualizados'][] = $setor->nome;
            }

            $setores_por_codset[$setor_repl['codset']] = $setor;
        }

        // Segundo loop: associa setor pai e chefes
        foreach ($setores_repl as $setor_repl) {
            $setor = $setores_por_codset[$setor_repl['codset']]
                ?? self::where('cod_set_replicado', $setor_repl['codset'])->first();

            $setor_pai = $setores_por_codset[$setor->cod_set_pai_replicado]
                ?? self::where('cod_set_replicado', $setor->cod_set_pai_replicado)->first();
            if ($setor_pai && !$dryRun) {
                $setor->setor_id = $setor_pai->id;
                $setor->save();
            }

            $tem_setor_pai = (bool) $setor_pai || !empty($setor->setor_id);
            if (!$fake && $tem_setor_pai) {
                $chefes = Estrutura::getChefiaSetor($setor_repl['codset']);
                foreach ($chefes as $chefe) {
                    if ($dryRun) {
                        $u = User::obterPorCodpes($chefe['codpes']);
                        $attached = ($u && $setor->exists)
                            ? $setor->users()
                                ->wherePivot('user_id', $u->id)
                                ->wherePivot('funcao', 'Gerente')
                                ->exists()
                            : false;

                        if (!$attached) {
                            $nomeChefe = $u->name ?? ($chefe['nompes'] ?? (string) $chefe['codpes']);
                            $estatisticas['chefes_adicionados'][] = "{$nomeChefe} ({$setor->nome})";
                        }
                    } else {
                        $u = User::obterOuCriarPorCodpes($chefe['codpes']);

                        $attached = $setor->users()
                            ->wherePivot('user_id', $u->id)
                            ->wherePivot('funcao', 'Gerente')
                            ->exists();

                        if (!$attached) {
                            $setor->users()->attach($u->id, ['funcao' => 'Gerente']);
                            $estatisticas['chefes_adicionados'][] = "{$u->name} ({$setor->nome})";
                        }
                    }
                }

                if ($setor->exists) {
                    $codpesChefes = array_map('intval', array_column($chefes, 'codpes'));
                    $gerentesAtuais = $setor->users()->wherePivot('funcao', 'Gerente')->get();
                    foreach ($gerentesAtuais as $gerente) {
                        if (!in_array((int) $gerente->codpes, $codpesChefes, true)) {
                            $estatisticas['chefes_ausentes_no_replicado'][] = "{$gerente->name} ({$gerente->codpes}) - {$setor->nome}";
                        }
                    }
                }
            }
        }

        // Terceiro loop: remove setores que não existem mais no replicado
        $codigos_replicado = array_column($setores_repl, 'codset');
        $setores_remover = self::whereNotIn('cod_set_replicado', $codigos_replicado)->get();

        foreach ($setores_remover as $setor) {
            $nome_antigo = $setor->nome;
            if (stripos($setor->nome, '(removido)') === false) {
                if (!$dryRun) {
                    $setor->nome .= ' (removido)';
                    $setor->save();
                }
                $estatisticas['setores_removidos'][] = $nome_antigo;
            }
        }

        // Monta a mensagem de log
        $mensagem_log = $dryRun
            ? "[DRY-RUN] Simulação de sincronização de setores (nenhuma alteração foi salva)\n"
            : "Sincronização de setores concluída\n";

        $mensagem_log .= "\nSetores criados (" . count($estatisticas['setores_criados']) . "):";
        foreach ($estatisticas['setores_criados'] as $nome) {
            $mensagem_log .= "\n - $nome";
        }

        $mensagem_log .= "\n\nSetores atualizados (" . count($estatisticas['setores_atualizados']) . "):";
        foreach ($estatisticas['setores_atualizados'] as $nome) {
            $mensagem_log .= "\n - $nome";
        }

        $mensagem_log .= "\n\nChefes adicionados (" . count($estatisticas['chefes_adicionados']) . "):";
        foreach ($estatisticas['chefes_adicionados'] as $chefe) {
            $mensagem_log .= "\n - $chefe";
        }

        $mensagem_log .= "\n\nGerentes ausentes na chefia do Replicado (" . count($estatisticas['chefes_ausentes_no_replicado']) . "):";
        foreach ($estatisticas['chefes_ausentes_no_replicado'] as $chefe) {
            $mensagem_log .= "\n - $chefe";
        }

        $mensagem_log .= "\n\nSetores marcados como removidos (" . count($estatisticas['setores_removidos']) . "):";
        foreach ($estatisticas['setores_removidos'] as $nome) {
            $mensagem_log .= "\n - $nome";
        }

        // Loga e retorna mensagem
        if (!$dryRun) {
            Log::info($mensagem_log);
        }
        return $mensagem_log;
    }


    /**
     * Auto relacionamento
     */
    public function setor()
    {
        return $this->belongsTo('App\Models\Setor');
    }

    /**
     * Auto relacionamento reverso
     */
    public function setores()
    {
        return $this->hasMany('App\Models\Setor')->orderBy('sigla');
    }

    /**
     * Setor possui filas
     */
    public function filas()
    {
        return $this->hasMany('App\Models\Fila');
    }

    /**
     * Setor possui pessoas
     */
    public function users()
    {
        return $this->belongsToMany('App\Models\User', 'user_setor')
            ->withPivot('funcao')->withTimestamps();
    }
}
