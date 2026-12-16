<?php

$config = [
    'triagem' => '0', # 0: sem triagem, 1: triagem pelo gerente da fila
    'patrimonio' => '0',
    'assunto' => '1',
    'descricao' => '1',
    'posicao_campos' => 'padrao',
    'campos_a_esquerda' => [],
    'editar_comentarios' => 0,
    'editar_comentarios_timeout_horas' => (int) env('EDITAR_COMENTARIOS_TIMEOUT_HORAS', 12),
    'visibilidade' => [
        'alunos' => 0,
        'servidores' => '1',
        'todos' => 0,
        'setor_gerentes' => 0, # gerentes de setores
        'fila_gerentes' => 0, # gerentes de filas
        'setores' => 'todos', # todos ou interno
    ],
    'status' => [
        [
            'label' => 'Aguardando Solicitante',
            'color' => 'danger',
        ],
        [
            'label' => 'Aguardando Peças',
            'color' => 'info',
        ],
        [
            'label' => 'Em Espera',
            'color' => 'primary',
        ],
    ],
];

$template = [
    'complexidade' => [
        'label' => 'Complexidade',
        'type' => 'select',
        'value' => [
            'baixa' => 'Baixa',
            'media' => 'Média',
            'alta' => 'Alta',
        ],
    ],
    'prioridade' => [
        'label' => 'Prioridade',
        'type' => 'select',
        'value' => [
            'baixa' => 'Baixa',
            'media' => 'Média',
            'alta' => 'Alta',
        ],
    ],
    'tipo' => [
        'label' => 'Tipo de problema',
        'type' => 'select',
        'value' => [
            'telefonia' => 'Problemas com telefone',
            'impressora' => 'Problemas com impressora',
            'software' => 'Instalação de software',
            'virus' => 'Computador com vírus',
            'site' => 'Não consigo atualizar o site do meu setor',
            'outro' => 'Não sei classificar meu problema',
        ],
    ],
];

return [
    'estado' => 'Em elaboração',
    'config' => $config,
    'template' => $template,
];
