# Link Nacional Payment Gateway for MercadoPago and GiveWP
Contribuidores: linknacional
Link: https://www.linknacional.com.br/wordpress/givewp/
Tags: givewp, pagamento, mercadopago, cartão, doações
Testado até: ${TESTED_UP}
Versão estável: ${STABLE_TAG}
Licença: GPLv3 ou posterior
URI da Licença: http://www.gnu.org/licenses/gpl-3.0.html
Traduções: Português(Brasil) / Inglês

Aceite doações via Mercado Pago dentro dos formulários de doação do GiveWP, com cartão de crédito e débito.

## Descrição

O Link Nacional MercadoPago for GiveWP integra o Mercado Pago ao plugin de doações GiveWP. O checkout é renderizado pelo SDK JS do Mercado Pago, então os dados do cartão não passam pelo seu servidor, e o valor e a moeda da doação são conferidos na API antes de marcar a doação como concluída.

O [MercadoPago](https://www.mercadopago.com.br) é uma das principais soluções de pagamento online da América Latina, braço financeiro do Mercado Livre.

**Recursos Principais**

- Cartão de crédito e débito do Mercado Pago direto nos formulários do GiveWP
- Checkout pelo SDK JS, sem dados de cartão no servidor
- Conferência de valor e moeda na API do Mercado Pago
- Suporte à moeda escolhida em plugins de multimoeda
- Opção de debug para inspecionar as requisições do gateway
- Interface traduzida para pt_BR

**Dependências**

Este plugin depende do GiveWP. Certifique-se de que o GiveWP está instalado e configurado antes de instalar o Link Nacional MercadoPago for GiveWP. É necessário ter uma conta ativa no Mercado Pago.

**Instruções de uso**

1. Procure na barra lateral do WordPress por 'Link Nacional MercadoPago for GiveWP'.
2. Nas configurações do GiveWP, acesse 'Payment Gateways' e ative 'Mercado Pago'.
3. Informe o TOKEN e a PUBLIC KEY da sua conta do Mercado Pago e ajuste título e descrição exibidos no checkout.
4. Salve as configurações.

Pronto! Seus doadores poderão escolher pagar com Mercado Pago.

## Instalação

1. Baixe o plugin.
2. No painel administrativo do WordPress, vá para Plugins > Adicionar Novo.
3. Clique em "Enviar Plugin" e selecione o arquivo ZIP do plugin que você baixou.
4. Clique em "Instalar Agora" e, em seguida, em "Ativar Plugin".
5. Certifique-se de que o plugin GiveWP também está ativado.
6. Ative o gateway em GiveWP > Settings > Payment Gateways.

## CHANGELOG:

${VERSION_SUMMARY}
