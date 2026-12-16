<?php

return [
    // Deprecado, remover no próximo release
    'admins' => env('ADMINS'),

    'usar_replicado' => env('USAR_REPLICADO', true),

    //exibir o link para formulário de login local na página inicial do sistema
    /* 'usuario_local' => env('USUARIO_LOCAL', true), */

    'usar_foto' => env('USAR_FOTO', false),
    'upload_max_filesize' => (int) env('UPLOAD_MAX_FILESIZE', '16') * 1024,
    
    // EDITAR_COMENTARIOS_TIMEOUT_HORAS é utilizado em config/filas.php 
    // (filas.config.editar_comentarios_timeout_horas)

    // deprecado em 2/23. Remover no próximo release
    'forcar_https' => env('FORCAR_HTTPS', false),

    'sistemaPatrimonio' => env('SISTEMA_PATRIMONIO', null),
    'sistemaPessoas' => env('SISTEMA_PESSOAS', null),

    // campos de chamado a serem exibidos na coluna da esquerda quando da criação de um novo chamado
    'chamadoCamposAEsquerda' => explode(',', env('CHAMADO_CAMPOS_A_ESQUERDA', '')),
];
