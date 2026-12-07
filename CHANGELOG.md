# 1.5.4 - 07/12/2026
* Correção: o helper do gateway resolve `WP_Error`, então uma preferência recusada devolve o erro real em vez de um fatal.
* Correção: a mensagem de erro do checkout mostra o motivo enviado pelo Mercado Pago em vez do aviso genérico de token inválido.
* Correção: o valor da doação é lido com os separadores da própria moeda, então moeda estrangeira não é mais multiplicada por 1000.
* Correção: o botão de voltar para o site leva o doador ao formulário de doação, não à rota REST que responde JSON.
* Correção: pagamento não concluído volta para o site em vez de falhar com 404.
* Novo: plugin renomeado para MercadoPago Checkout for GiveWP.

# 1.5.3 - 01/12/2026
* Correção: o autoloader resolve o caminho do vendor com `__DIR__`, então o gateway carrega independente do diretório de trabalho.
* Correção: links do readme apontam para páginas da Link Nacional em vez do WordPress.org.
* Novo: seção de suporte e outros plugins no readme.
* Novo: corpo da release do GitHub gerado a partir do README.txt e CHANGELOG.md.

# 1.5.2 - 27/11/2026
* Confirmacao de pagamento validada na API do Mercado Pago, sem token no navegador.
* Conferencia de valor e moeda do pagamento com a doacao.
* Suporte a moeda escolhida nos plugins de multimoeda.
* Limite de requisicoes na criacao de preferencia.
* Traducao pt_BR corrigida: arquivos com o text domain correto e strings de origem em ingles.

# 1.5.1 - 05/03/2026
* Novos ícones e banners.

# 1.5.0 - 22/04/2025
* Atualização no script de geração do botão do MercadoPago.

# 1.4.1 - 02/04/2025
* Erro na obtenção do cache através do script .

# 1.4.0 - 25/03/2025
* Páginas de feedback para o ambiente de sandbox do MercadoPago.

# 1.3.2 - 21/03/2025
* Correção no custom input.

# 1.3.1 - 12/03/2025
* Correção na conversão do valor para float.

# 1.3.0 - 08/01/2025
* Adição de configuração para habilitar debug.

# 1.2.4 - 26/11/2024
* Correção em url de redirecionamento.
* Melhoria no fluxo de pagamento.

# 1.2.3 - 27/09/2024
* Correção de problema no script do SDK do Mercado Pago.

# 1.2.2 - 25/09/2024
* Atualização de documentação;
* Correção de slug de tradução no formato incorreto;
* Mudança na nomenclatura das configurações para evitar colisões.

# 1.2.1 - 10/09/2024
* Refatoração de plugin com slug e nome do plugin sugeridos pela equipe do WordPress.

# 1.2.0 - 15/08/2024
* Renderização do plugin corrigida
* Correção de alteração de método de pagamento
* Normativas WordPress aplicadas
* Notícia de inabilidade do plugin no formulário clássico e multistep

# 1.0.1 - 05/08/2024
* Mensagem adicionada ao inserir o token do Mercado Pago;
* Namespace do plugin atualizado;
* Refatoração com as novas diretrizes do WordPress;
* Atualização do README.

# 1.0.0 - 31/05/2024
* Lançamento do plugin.