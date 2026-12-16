<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class Fila extends Model
{
    use HasFactory;

    /**
     * Formato aceito para o slug: letras minúsculas, números e hífen,
     * começando e terminando com letra ou número.
     */
    public const SLUG_REGEX = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Slugs que não podem ser usados mesmo que não existam como rota
     */
    protected const SLUGS_RESERVADOS = ['api', 'admin', 'login', 'logout', 'callback', 'storage', 'vendor'];

    /**
     * Retorna os slugs reservados: lista fixa + primeiro segmento
     * de todas as rotas registradas na aplicação
     */
    public static function slugsReservados(): array
    {
        $reservados = self::SLUGS_RESERVADOS;
        foreach (Route::getRoutes() as $route) {
            $segmento = strtolower(explode('/', trim($route->uri(), '/'))[0]);
            if ($segmento !== '' && !str_starts_with($segmento, '{')) {
                $reservados[] = $segmento;
            }
        }
        return array_values(array_unique($reservados));
    }

    use \Glorand\Model\Settings\Traits\HasSettingsField;

    //define only if you select a different name from the default
    //public $settingsFieldName = 'settings';

    public $defaultSettings = [
        'instrucoes' => '',
        'visibilidade.customCodpes' => '',
    ];

    public $settingsRules = [
        'instrucoes' => 'nullable',
        'visibilidade.customCodpes' => 'nullable',
    ];

    // protected $persistSettings = true; //boolean

    /**
     * Inicializa os valores padrão de uma nova fila a partir de config/filas.php.
     *
     * @param array $attributes
     */
    public function __construct(array $attributes = [])
    {
        $template = config('filas.template', []);
        $config = config('filas.config', []);

        $this->attributes = array_merge([
            'estado' => config('filas.estado', 'Em elaboração'),
            'template' => is_string($template) ? $template : json_encode($template, JSON_UNESCAPED_UNICODE),
            'config' => is_string($config) ? $config : json_encode($config, JSON_UNESCAPED_UNICODE),
        ], $this->attributes);

        parent::__construct($attributes);
    }

    protected $fillable = [
        'nome',
        'descricao',
        'template',
        'setor_id',
        'estado',
    ];

    // uso no crud generico
    protected const fields = [
        [
            'name' => 'setor_id',
            'label' => 'Setor',
            'type' => 'select',
            'model' => 'Setor',
            'data' => [],
        ],
        [
            'name' => 'nome',
            'label' => 'Nome',
        ],
        [
            'name' => 'descricao',
            'label' => 'Descrição',
        ],
    ];

    // uso no crud generico
    public static function getFields()
    {
        $fields = SELF::fields;
        foreach ($fields as &$field) {
            if (substr($field['name'], -3) == '_id') {
                $class = '\\App\\Models\\' . $field['model'];
                $field['data'] = $class::allToSelect();
            }
        }
        return $fields;
    }

    // uso no crud generico
    // public function getDefaultColumn()
    // {
    //     return 'nome';
    // }

    /**
     * template
     * retorna os campos do template do formulario
     */
    public static function getTemplateFields()
    {
        return ['label', 'type', 'can', 'help', 'value', 'validate', 'maxlength'];
    }

    /**
     * lista de estados padrão. Usado no factory.
     * Ainda tem os estados personalizados da fila
     */
    public static function estados()
    {
        return ['Em elaboração', 'Em produção', 'Desativada'];
    }

    /**
     * config-status
     * obtem a lista de estados formatado para select
     */
    public function getStatusToSelect()
    {
        $status = $this->config->status;
        if ($status) {
            $out = ['Em Andamento' => 'Em andamento (sistema)'];
            foreach ($status as $item) {
                foreach ($item as $key => $value) {
                    if ($key == "label") {
                        $out[strtolower($value)] = $value;
                    }
                }
            }
            return $out;
        }
    }

    /**
     * Accessor getter para $config
     */
    public function getConfigAttribute($value)
    {
        $value = json_decode($value);

        $v = new \StdClass;
        foreach (config('filas.config.visibilidade') as $key => $val) {
            $v->$key = isset($value->visibilidade->$key) ? $value->visibilidade->$key : $val;
        }

        $out = new \StdClass;
        $out->triagem = $value->triagem ?? config('filas.config.triagem');
        $out->patrimonio = $value->patrimonio ?? config('filas.config.patrimonio');
        $out->assunto = $value->assunto ?? config('filas.config.assunto', 1);
        $out->descricao = $value->descricao ?? config('filas.config.descricao', 1);
        $out->posicao_campos = $value->posicao_campos ?? config('filas.config.posicao_campos', 'padrao');
        $out->campos_a_esquerda = $value->campos_a_esquerda ?? config('filas.config.campos_a_esquerda', []);
        $out->editar_comentarios = $value->editar_comentarios ?? config('filas.config.editar_comentarios');
        $out->editar_comentarios_timeout_horas = $value->editar_comentarios_timeout_horas
            ?? config('filas.config.editar_comentarios_timeout_horas');
        $out->visibilidade = $v;
        $out->status = $value->status ?? json_decode(json_encode(config('filas.config.status', [])));
        return $out;
    }

    /**
     * Accessor setter para $config
     */
    public function setConfigAttribute($value)
    {
        // quando este método é invocado pelo seeder, $value vem como string JSON
        // quando este método é invocado pelo MVC, $value vem como array

        if (is_string($value)) {
            $value_decoded = json_decode($value, true); // Decodifica como array associativo
            if (is_array($value_decoded) && (json_last_error() == JSON_ERROR_NONE)) {
                // se $value veio como string JSON, vamos utilizar $value_decoded, de modo a poder acessá-lo mais abaixo como array
                $value = $value_decoded;
            }
        }

        $v = new \StdClass;
        foreach (config('filas.config.visibilidade') as $key => $val) {
            $v->$key = $value['visibilidade'][$key] ?? 0;
        }

        $config = new \StdClass;
        $config->triagem = $value['triagem'];
        $config->patrimonio = $value['patrimonio'];
        $config->assunto = $value['assunto'] ?? 1;
        $config->descricao = $value['descricao'] ?? 1;
        $config->posicao_campos = $value['posicao_campos'] ?? 'padrao';
        $config->campos_a_esquerda = $value['campos_a_esquerda'] ?? [];
        $config->editar_comentarios = $value['editar_comentarios'] ?? 0;
        $config->editar_comentarios_timeout_horas = $value['editar_comentarios_timeout_horas']
            ?? config('filas.config.editar_comentarios_timeout_horas');
        $config->visibilidade = $v;

        $config->status = $value['status'];

        $this->attributes['config'] = json_encode($config);
    }

    /**
     * Accessor para $template
     */
    public function getTemplateAttribute($value)
    {
        return (empty($value)) ? '{}' : $value;
    }

    /**
     * Retorna a configuração normalizada de posicionamento dos campos do formulário da fila.
     *
     * @return array{todos_esquerda: bool, campos: array<int, string>}
     */
    public function obterConfigPosicaoCampos(): array
    {
        $posicaoCampos = $this->config->posicao_campos ?? 'padrao';

        if ($posicaoCampos === 'todos_esquerda') {
            return [
                'todos_esquerda' => true,
                'campos' => [],
            ];
        }

        if ($posicaoCampos === 'personalizado') {
            $rawCampos = $this->config->campos_a_esquerda ?? [];
            $campos = is_array($rawCampos)
                ? $rawCampos
                : explode(',', (string) $rawCampos);
        } else {
            $campos = config('chamados.chamadoCamposAEsquerda', []);
            if (!is_array($campos)) {
                $campos = explode(',', (string) $campos);
            }
        }

        $camposNormalizados = array_values(array_filter(
            array_map(static fn ($campo) => trim((string) $campo), $campos),
            static fn ($campo) => $campo !== ''
        ));

        return [
            'todos_esquerda' => false,
            'campos' => $camposNormalizados,
        ];
    }

    /**
     * Divide os campos exibíveis do template entre coluna da esquerda e coluna da direita.
     *
     * Campos restritos (ex.: can = 'atendente') são ignorados por serem renderizados no card do atendente.
     *
     * @param object|array|null $template
     * @return array{esquerda: array<string, object>, direita: array<string, object>}
     */
    public function dividirCamposTemplate($template): array
    {
        $esquerda = [];
        $direita = [];

        if (empty($template) || (!is_object($template) && !is_array($template))) {
            return [
                'esquerda' => $esquerda,
                'direita' => $direita,
            ];
        }

        $pos = $this->obterConfigPosicaoCampos();

        foreach ($template as $field => $val) {
            if (!empty($val->can) && $val->can !== 'admin') {
                continue;
            }

            $fieldKey = (string) $field;
            $fieldLabel = isset($val->label) ? (string) $val->label : '';

            $vaiParaEsquerda = $pos['todos_esquerda']
                || in_array($fieldKey, $pos['campos'], true)
                || ($fieldLabel !== '' && in_array($fieldLabel, $pos['campos'], true));

            if ($vaiParaEsquerda) {
                $esquerda[$fieldKey] = $val;
            } else {
                $direita[$fieldKey] = $val;
            }
        }

        return [
            'esquerda' => $esquerda,
            'direita' => $direita,
        ];
    }

    /**
     * Remove de config.campos_a_esquerda os nomes de campos que não existem mais no template atual.
     */
    public function sincronizarCamposAEsquerdaComTemplate(): void
    {
        $decoded = json_decode($this->template, true);
        if (!is_array($decoded)) {
            return;
        }

        $camposValidos = array_map('strval', array_keys($decoded));
        $config = json_decode(json_encode($this->config), true);
        $rawCampos = $config['campos_a_esquerda'] ?? [];
        $atuais = is_array($rawCampos)
            ? $rawCampos
            : array_values(array_filter(array_map('trim', explode(',', (string) $rawCampos)), static fn ($c) => $c !== ''));

        $filtrados = array_values(array_filter(
            $atuais,
            static fn ($campo) => in_array((string) $campo, $camposValidos, true)
        ));

        if ($filtrados !== $atuais) {
            $config['campos_a_esquerda'] = $filtrados;
            $this->config = $config;
        }
    }

    /**
     * Menu Filas, lista as filas que o usuário pode ver
     *
     * @return coleção de filas
     */
    public static function listarFilas()
    {
        # listando tudo se admin
        if (Gate::allows('perfiladmin')) {
            return SELF::get();
        }

        $filas = collect();
        $user = \Auth::user();

        # listando as filas de todos os setores que o usuário faz parte.
        foreach ($user->setores()->wherePivot('funcao', 'Gerente')->get() as $setor) {
            $filas = $filas->merge($setor->filas);

            # listando as filas do setores filhos do usuario - somente 1 nível por enquanto
            foreach ($setor->setores as $setor_filho) {
                $filas = $filas->merge($setor_filho->filas);
            }
        }

        # listando as filas que o user é gerente
        $filas = $filas->merge($user->filas()->wherePivot('funcao', 'Gerente')->get());

        return $filas->unique('id');
    }

    /**
     * Mostra lista de setores e respectivas filas
     * para selecionar e criar novo chamado
     *
     * @return \Illuminate\Http\Response
     */
    public static function listarFilasParaNovoChamado()
    {
        # primeiro vamos pegar todas as filas
        $setores = Setor::get();

        # e depois filtrar as que não pode
        foreach ($setores as &$setor) {
            # primeiro vamos pegar todas as filas
            $filas = $setor->filas;

            # agora vamos remover as filas onde não se pode abrir chamados
            # a ordem de liberação é relevante !!!!
            $filas = $filas->filter(function ($fila, $key) {

                # bloqueia as filas que não estão em produção
                if ($fila->estado != 'Em produção') {
                    return false;
                }

                # liberando fila para todos USP
                if ($fila->config->visibilidade->todos) {
                    return true;
                }

                # liberando pessoas (gerentes, servidores, etc) do proprio setor (interno)
                $interno = \Auth::user()->setores->contains($fila->setor);
                if ($interno == true && $fila->config->visibilidade->setores == 'interno') {
                    return true;
                }

                # liberando as filas que o usuário participa (gerente e atendente)
                if (\Auth::user()->filas->contains($fila)) {
                    return true;
                }

                # liberando todos os servidores da unidade
                # a pessoa só vai estar cadastrada como servidor depois de logar no sistema !!!
                $servidor = \Auth::user()->setores()->wherePivot('funcao', 'Servidor')->first();
                if ($fila->config->visibilidade->servidores && $servidor) {
                    return true;
                }

                # igualando Estagiariorh com Servidor para poder abrir chamados fora do setor.
                # pode ser melhorado futuramente, mas por enquanto vamos manter assim pois implica em correção em todas as filas pelos gerentes.
                $servidor = \Auth::user()->setores()->wherePivot('funcao', 'Estagiariorh')->first();
                if ($fila->config->visibilidade->servidores && $servidor) {
                    return true;
                }

                # liberando gerentes de todos os setores
                $gerente_setor = \Auth::user()->setores()->wherePivot('funcao', 'Gerente')->first();
                if ($fila->config->visibilidade->setor_gerentes && $gerente_setor) {
                    return true;
                }

                # liberando gerentes de todas as filas
                $gerente_fila = \Auth::user()->filas()->wherePivot('funcao', 'Gerente')->first();
                if ($fila->config->visibilidade->fila_gerentes && $gerente_fila) {
                    return true;
                }

                # liberando pessoas específicas listadas na fila
                $customCodpes = explode(PHP_EOL, $fila->settings()->get('visibilidade.customCodpes'));
                if (in_array(\Auth::user()->codpes, $customCodpes)) {
                    return true;
                }

                # se não houver nenhuma liberação então bloqueia a fila
                return false;
            });
            $setor->filas = $filas;
        }
        return $setores;
    }

    /**
     * Retorna a quantidade de codpes existente em customCodpes
     *
     * @return Int
     */
    public function contarCustomCodpes()
    {
        $customCodpes = $this->settings()->get('visibilidade.customCodpes');
        if (empty($customCodpes)) {
            return 0;
        } else {
            $customCodpes = explode(PHP_EOL, $customCodpes);
            return count($customCodpes);
        }
    }

    public function contarChamadosPorAno()
    {
        return Chamado::contarChamadosPorAno($this);
    }

    public function contarChamadosPorMes($ano)
    {
        return Chamado::contarChamadosPorMes($ano, $this);
    }

    /**
     * Relacionamento: fila pertence a setor
     */
    public function setor()
    {
        return $this->belongsTo('App\Models\Setor');
    }

    /**
     * Relacionamento n:n com user, atributo funcao: Gerente, Atendente
     */
    public function users()
    {
        return $this->belongsToMany('App\Models\User', 'user_fila')
            ->withPivot('funcao')->orderBy('user_fila.funcao')->orderBy('users.name')
            ->withTimestamps();
    }

    /**
     * Relacionamento: chamado pertence a fila
     */
    public function chamados()
    {
        return $this->hasMany(Chamado::class);
    }

    /**
     * pivot da tabela user_fila
     * acredito que não seja usado mas está aqui para referência
     */
    // public static function userFuncoes()
    // {
    //     return ['Gerente', 'Atendente'];
    // }

    // public static function getPessoaModel()
    // {
    //     return [
    //         [
    //             'name' => 'nome',
    //             'label' => 'Nome',
    //         ],
    //         [
    //             'name' => 'funcao',
    //             'label' => 'Função',
    //             'type' => 'select',
    //             'options' => ['Gerente', 'Atendente'],
    //             'data' => [],
    //         ],
    //     ];
    // }
}
