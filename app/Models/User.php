<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Gate;
use Uspdev\Replicado\Pessoa;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    use \Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;
    use \Spatie\Permission\Traits\HasRoles;

    protected $guard_name = 'senhaunica';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password',
        'codpes', 'telefone', 'last_login_at',
        'config',
        'config->notifications->email',
        'config->notifications->email->filas',
        'config->notifications->email->observador',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * O config está com o formato json no BD
     * https://laravel.com/docs/8.x/eloquent-mutators#array-and-json-casting
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'config' => 'array',
    ];

    public const rules = [
        'codpes' => 'required',
        'name' => 'required',
        'email' => 'email:rfc',
        'telefone' => '',
    ];

    public const identificadorRules = [
        'required',
        'regex:/^((codpes|id)-)?\d+$/',
    ];

    protected const fields = [
        [
            'name' => 'codpes',
            'label' => 'Número USP',
        ],
        [
            'name' => 'name',
            'label' => 'Nome',
        ],
        [
            'name' => 'email',
            'label' => 'Email',
        ],
        [
            'name' => 'telefone',
            'label' => 'Telefone',
        ],
        [
            'name' => 'last_login_at',
            'label' => 'Ultimo login',
            'format' => 'timestamp',
        ],
        [
            'name' => 'is_admin',
            'label' => 'Admin',
            'format' => 'boolean',
        ],
    ];

    public static function getFields()
    {
        $fields = SELF::fields;
        return $fields;
        // foreach ($fields as &$field) {
        //     if (substr($field['name'], -3) == '_id') {
        //         $class = '\\App\\Models\\' . $field['model'];
        //         $field['data'] = $class::allToSelect();
        //     }
        // }
        // return $fields;
    }

    public static function criarPorCodpes($codpes)
    {
        $codpes = (int) $codpes;
        $user = new User;
        $user->codpes = $codpes;
        if (config('chamados.usar_replicado')) {
            //caso utilize o replicado, porém a pessoa não apareça, insere um usuário fake e atualiza o mesmo com dados da senha única no login
            $user->email = (Pessoa::email($codpes)) ?: $codpes . '@usuarios.usp.br';
            $pessoa = Pessoa::dump($codpes);
            if ($pessoa) {
                $user->name = ($pessoa['nompesttd']);
            } else {
                $user->name = $codpes;
            }
            $user->telefone = (Pessoa::obterRamalUsp($codpes)) ?: '';
        } else {
            $user->email = $codpes . '@usuarios.usp.br';
            $user->name = $codpes;
        }
        $user->save();
        return $user;
    }

    public static function obterPorCodpes($codpes)
    {
        return User::where('codpes', $codpes)->first();
    }

    /**
     * Retorna o código e nome do curso de graduação ativo do usuário no Replicado.
     *
     * @return string|null
     */
    public function obterCursoGraduacaoAtivo(): ?string
    {
        if (!is_numeric($this->codpes)) {
            return null;
        }

        $curso = \Uspdev\Replicado\Graduacao::obterCursoAtivo((int) $this->codpes);

        if (empty($curso) || !isset($curso['codcur'], $curso['nomcur'])) {
            return null;
        }

        return $curso['codcur'] . ' - ' . $curso['nomcur'];
    }

    /**
     * Retorna o nome do programa de pós-graduação ativo do usuário no Replicado.
     *
     * @return string|null
     */
    public function obterProgramaPosGraduacaoAtivo(): ?string
    {
        if (!is_numeric($this->codpes)) {
            return null;
        }

        $vinculo = \Uspdev\Replicado\Posgraduacao::obterVinculoAtivo((int) $this->codpes);

        if (empty($vinculo) || empty($vinculo['nomcur'])) {
            return null;
        }

        return $vinculo['nomcur'];
    }

    /**
     * Retorna o setor (ou descrição do vínculo) de pós-doutorado ativo (ALUNOPD) do usuário no Replicado.
     *
     * @return string|null
     */
    public function obterPosDocAtivo(): ?string
    {
        if (!is_numeric($this->codpes)) {
            return null;
        }

        foreach (Pessoa::listarVinculosAtivos((int) $this->codpes, false) as $vinculo) {
            if (trim($vinculo['tipvin'] ?? '') === 'ALUNOPD') {
                return trim($vinculo['nomset'] ?? '') ?: trim($vinculo['tipvinext'] ?? 'Pós-Doutorado');
            }
        }

        return null;
    }

    /**
     * @return array{setor_sigla: string, tipo_vinculo: string}
     */
    public function obterDetalhesVinculo(): array
    {
        $setorVinculo = $this->setores()->wherePivot('funcao', '!=', 'Gerente')->first();
        $codpes = is_numeric($this->codpes) ? (int) $this->codpes : null;

        $vinculos = $codpes
            ? array_values(array_filter(
                Pessoa::vinculos($codpes),
                static function ($vinculo) {
                    return trim(explode('-', $vinculo)[0]) !== 'Servidor Designado';
                }
            ))
            : [];
        $ultimoVinculo = !empty($vinculos) ? end($vinculos) : null;

        return [
            'setor_sigla' => $setorVinculo->sigla ?? 'sem setor',
            'tipo_vinculo' => $ultimoVinculo
                ? trim(explode('-', $ultimoVinculo)[0])
                : ($setorVinculo->pivot->funcao ?? ''),
        ];
    }

    /**
     * Resolve um identificador vindo da busca de pessoas.
     *
     * Identificadores codpes-* apontam para uma pessoa do Replicado e
     * identificadores id-* apontam para um usuário já existente na base local.
     * Números sem prefixo são aceitos para compatibilidade com chamadas antigas.
     *
     * @param string|int|null $identificador
     * @return User|null
     */
    public static function obterOuCriarPorIdentificador($identificador)
    {
        $identificador = (string) $identificador;

        if (ctype_digit($identificador)) {
            return self::obterOuCriarPorCodpes((int) $identificador);
        }

        if (!preg_match('/^(codpes|id)-(\d+)$/', $identificador, $matches)) {
            return null;
        }

        $valor = (int) $matches[2];

        return $matches[1] === 'codpes'
            ? self::obterOuCriarPorCodpes($valor)
            : self::find($valor);
    }

    /**
     * Obtém se já existir ou cria um novo objeto de usuário
     *
     * @param Int $codpes Número USP a ser procurado ou criado
     * @return Obj $user Objeto do usuário criado
     */
    public static function obterOuCriarPorCodpes($codpes)
    {
        $user = User::obterPorCodpes($codpes);
        if (empty($user)) {
            $user = User::criarPorCodpes($codpes);
        }
        return $user;
    }

    /**
     * Troca o perfil do usuário
     *
     * @param String $perfil [usuario, atendente ou admin]
     * @return Array [success=>[true||false], msg=>mensagem de sucesso]
     */
    public function trocarPerfil($perfil)
    {
        $ret = [
            'success' => false,
            'msg' => '',
        ];
        switch ($perfil) {
            case 'usuario':
                session(['perfil' => 'usuario']);
                $ret['success'] = true;
                $ret['msg'] = 'Perfil mudado para Usuário com sucesso.';
                break;

            case 'atendente':
                if (Gate::allows('atendente')) {
                    session(['perfil' => 'atendente']);
                    $ret['success'] = true;
                    $ret['msg'] = 'Perfil mudado para Atendente com sucesso.';
                }
                break;

            case 'admin':
                if (Gate::allows('admin')) {
                    session(['perfil' => 'admin']);
                    $ret['success'] = true;
                    $ret['msg'] = 'Perfil mudado para Admin com sucesso.';
                }
                break;
        }
        return $ret;
    }

    /**
     * Relacionamento n:n com fila, atributo funcao:
     *  - Gerente, Atendente
     */
    public function filas()
    {
        return $this->belongsToMany('App\Models\Fila', 'user_fila')
            ->withPivot('funcao')
            ->withTimestamps();
    }

    /**
     * Relacionamento n:n com chamado, atributo papel:
     */
    public function chamados()
    {
        return $this->belongsToMany('App\Models\Chamado', 'user_chamado')
            ->withPivot('papel')
            ->withTimestamps();
    }

    /**
     * Relacionamento n:n com setor, atributo funcao:
     *  - Gerente, Usuario
     */
    public function setores()
    {
        return $this->belongsToMany('App\Models\Setor', 'user_setor')
            ->withPivot('funcao')
            ->withTimestamps();
    }
}
