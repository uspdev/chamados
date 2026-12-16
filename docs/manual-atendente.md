A pessoa que atende chamados é cadastrada na fila como **atendente** ou **gerente**. Quando um **usuário** cria um novo chamado, os participantes da fila (gerentes e atendentes) recebem uma notificação por e-mail.

O atendente pode interagir com o chamado da mesma forma que o **autor** (comentários, anexos, observadores, patrimônios e chamados vinculados). Para conhecer essas ações básicas, consulte o [manual do usuário](ajuda/manual_usuario).

#### Perfil "Atendente" e tela "Meus Atendimentos"

Ao acessar o sistema, quem participa de alguma fila tem acesso ao perfil **Atendente**, que altera a listagem principal para **Meus Atendimentos**:

* **Filtros da listagem:** além da caixa de pesquisa e ordenação por colunas, é possível filtrar por **ano**, alternar a exibição de chamados **finalizados** e escolher entre todos os **atendentes** da fila ou apenas os seus atendimentos.
* **Chamados pendentes de anos anteriores:** quando existirem chamados abertos de anos anteriores, um botão/aviso de pendentes aparece no topo da tela para acesso rápido.
* **Indicadores na lista:** os chamados exibem badges indicando o status atual, presença de anexos, patrimônios vinculados (ou pendência de cadastro de patrimônio quando obrigatório na fila) e sinalização quando há mais de um atendente.

#### Painel exclusivo do atendente

Ao abrir um chamado no perfil de atendente (ou admin), é exibido o painel amarelo **Atendente** com ações restritas à equipe de atendimento:

* **Botão Atender:** exibido em filas sem triagem enquanto o chamado ainda está em estado inicial (`Triagem` / `Novo`). Ao clicar, o chamado é atribuído para você e passa para atendimento.
* **Botão Atribuir:** exibido para **gerentes** da fila (enquanto o chamado estiver aberto), permitindo designar ou reatribuir o atendimento para qualquer participante cadastrado na fila.
* **Status:** altera o estado do chamado entre `Em andamento` e os estados personalizados configurados na fila. Para **fechar (finalizar)** o chamado, utilize o botão correspondente no card **Comentários** ao enviar um novo comentário (o chamado fechado ainda pode ser reaberto por comentário dentro do prazo configurado).
* **Formulário exclusivo do atendente:** quando a fila possui campos configurados com visibilidade restrita ao perfil `atendente`, eles são exibidos dentro deste painel (editáveis enquanto o chamado estiver aberto e somente leitura após o fechamento).
* **Anotações técnicas:** campo de texto visível **somente para os participantes da fila** (não aparece para o solicitante nem para observadores externos). As alterações são salvas automaticamente cerca de 1,5 segundo após parar de digitar (com indicador `Pendente` / `Salvo`) e ficam bloqueadas quando o chamado está fechado.

#### Pessoas, detalhes do solicitante e interações

* **Detalhes do usuário:** clicar no ícone de pessoa ao lado de um nome exibe um cartão com foto (quando habilitada), número USP, setor e tipo de vínculo, badges de aluno quando aplicável (`grad` com curso, `posgrad` com programa, `posdoc` com departamento/vínculo), e-mail, ramal/telefone e link externo para o sistema Pessoas.
* **Gerenciamento de pessoas no chamado:** no card **Pessoas**, é possível adicionar participantes buscando por **nome** ou **número USP** (incluindo usuários locais) e, enquanto o chamado estiver aberto, remover autores, atendentes ou observadores.
* **Edição do formulário e comentários:** enquanto o chamado estiver aberto, o botão de edição no card principal permite atualizar o assunto/descrição (quando habilitados na fila) e os campos extras do formulário. Se a fila permitir edição de comentários pelo autor, o autor poderá editar seus próprios comentários dentro do timeout configurado.
* **Instruções da fila:** caso a fila possua instruções cadastradas, elas aparecem em destaque no topo do chamado; ao fechá-las, a preferência fica salva localmente no navegador para aquela fila até o dia seguinte (reabrindo automaticamente se o texto das instruções for alterado).
