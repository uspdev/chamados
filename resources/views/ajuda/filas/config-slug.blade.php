<a data-toggle="collapse" href="#ajuda_slug">
    <i class="fas fa-question-circle text-primary"></i>
</a>
<div class="collapse" id="ajuda_slug">
    <div class="card-body card-ajuda">
        <b>Ajuda para endereço curto (slug)</b><br>
        O <i>slug</i> é um nome curto e fácil de lembrar que vira um endereço direto para
        abrir chamados nesta fila. Por exemplo, com o slug <code>telefonia</code> o endereço será
        <code>{{ url('/') }}/telefonia</code>.<br>
        <br>
        <b>Como funciona:</b>
        <ul class="mb-1">
            <li>Quem acessar o endereço vai direto para o formulário de novo chamado desta fila,
                sem precisar procurá-la na lista.</li>
            <li>Se a pessoa não estiver logada, ela faz o login e depois volta automaticamente
                para o formulário.</li>
            <li>As regras de visibilidade da fila continuam valendo: quem não pode abrir chamado
                nesta fila não conseguirá usar o endereço.</li>
            <li>Útil para divulgar em e-mails, cartazes, QR codes, sites etc.</li>
        </ul>
        <b>Regras:</b> use apenas letras minúsculas, números e hífen (ex.: <code>suporte-ti</code>),
        sem espaços nem acentos. Cada slug só pode ser usado por uma fila, e alguns nomes são
        reservados pelo sistema. Deixe em branco para desativar.
    </div>
</div>
