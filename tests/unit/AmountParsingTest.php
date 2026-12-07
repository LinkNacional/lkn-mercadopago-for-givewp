<?php
/**
 * Leitura do valor exibido no formulario.
 *
 * O multimoeda troca a moeda do formulario e reescreve o campo de valor com o
 * formato da moeda escolhida: USD usa ponto decimal (`4.385`), BRL usa virgula
 * (`4,39`). O gateway lia esse numero assumindo sempre o separador do BRL, o
 * que transformava `4.385` em `4385` — e o checkout cobrava R$ 25.000,00 por
 * uma doacao de R$ 25,00.
 *
 * Testes estaticos: o parser vive no JS e o formato vem do PHP.
 *
 * @package LKNMP_Mercadopago_For_Givewp
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AmountParsingTest extends TestCase
{
    private static function pluginDir(): string
    {
        $dir = realpath(__DIR__ . '/../..');

        if (false === $dir) {
            self::fail('Raiz do plugin não resolvida.');
        }

        return $dir;
    }

    private static function js(): string
    {
        $src = file_get_contents(self::pluginDir() . '/Public/js/lkn-mercadopago-checkout.js');

        if (false === $src) {
            self::fail('Checkout JS não encontrado.');
        }

        return $src;
    }

    private static function gateway(): string
    {
        $src = file_get_contents(self::pluginDir() . '/Public/LknmpGatewayGiveWPGateway.php');

        if (false === $src) {
            self::fail('Classe do gateway não encontrada.');
        }

        return $src;
    }

    /**
     * O JavaScript precisa receber o separador de cada moeda, nao so o do BRL.
     * Sem isso ele nao tem como saber que `4.385` em USD e quatro virgula
     * trezentos e oitenta e cinco.
     */
    public function test_php_entrega_a_formatacao_de_cada_moeda_ao_js(): void
    {
        $src = self::gateway();

        $this->assertStringContainsString(
            'give_get_currency_formatting_settings',
            $src,
            'o gateway precisa ler o formato por moeda'
        );

        $this->assertStringContainsString(
            'currencyFormatting',
            $src,
            'o formato por moeda precisa chegar ao JS'
        );
    }

    /**
     * A regra do separador nao pode ser deduzida do BRL quando a doacao esta
     * em outra moeda. Era exatamente isso que gerava o valor x1000.
     */
    public function test_js_nao_deduz_o_separador_do_brl(): void
    {
        $js = self::js();

        $this->assertStringNotContainsString(
            'replaceValue',
            $js,
            'o parser antigo removia o ponto decimal do USD como se fosse milhar'
        );
    }

    public function test_js_parseia_o_valor_com_o_formato_da_moeda(): void
    {
        $js = self::js();

        $this->assertStringContainsString(
            'lknParseAmount',
            $js,
            'o parser do valor precisa de uma funcao propria'
        );

        $this->assertStringContainsString(
            'currencyFormatting',
            $js,
            'o parser precisa consultar o formato da moeda exibida'
        );
    }

    /**
     * O valor enviado ao gateway precisa ser o numero lido, nao o texto cru
     * do campo.
     */
    public function test_valor_enviado_vem_do_parser(): void
    {
        $js = self::js();

        $this->assertMatchesRegularExpression(
            '/lknParseAmount\s*\(/',
            $js,
            'a montagem da preferencia precisa usar o parser'
        );
    }
}
