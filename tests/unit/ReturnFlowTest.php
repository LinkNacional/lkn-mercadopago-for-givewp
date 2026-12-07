<?php
/**
 * Retorno do checkout do Mercado Pago.
 *
 * O botao "voltar para o site" do Mercado Pago devolvia o doador para a rota
 * REST (`/wp-json/lknmp/v1/payments/checkpayment`), que responde JSON. O
 * doador via `{"code":"no_donation_id",...}` em vez de voltar ao formulario.
 *
 * Duas regras precisam valer:
 *   - `back_urls` aponta para uma pagina do site, nunca para a rota REST;
 *   - pagamento nao concluido (`payment_id=null`) volta ao site, nao e erro 422.
 *
 * @package LKNMP_Mercadopago_For_Givewp
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ReturnFlowTest extends TestCase
{
    private static function pluginDir(): string
    {
        $dir = realpath(__DIR__ . '/../..');

        if (false === $dir) {
            self::fail('Raiz do plugin não resolvida.');
        }

        return $dir;
    }

    private static function read(string $relative): string
    {
        $path = self::pluginDir() . '/' . $relative;

        if (! file_exists($path)) {
            self::fail("Arquivo ausente: {$relative}");
        }

        return (string) file_get_contents($path);
    }

    /**
     * O navegador do doador nao pode cair numa rota REST.
     */
    public function test_back_urls_nao_aponta_para_a_rota_rest(): void
    {
        $helper = self::read('Includes/LknmpGatewayGiveWPHelper.php');

        $this->assertStringNotContainsString(
            "rest_url('lknmp/v1/payments/checkpayment')",
            $helper,
            'back_urls na rota REST entrega JSON ao doador'
        );
    }

    /**
     * Precisa existir uma URL de retorno do site, montada para o navegador.
     */
    public function test_existe_url_de_retorno_do_site(): void
    {
        $helper = self::read('Includes/LknmpGatewayGiveWPHelper.php');

        $this->assertStringContainsString(
            'function return_url',
            $helper,
            'falta a URL de retorno para o navegador'
        );

        $this->assertStringContainsString(
            'lknmp_return',
            $helper,
            'a URL de retorno precisa de um marcador proprio'
        );
    }

    /**
     * O retorno e tratado numa pagina do site, nao na rota REST.
     */
    public function test_retorno_e_tratado_no_front_end(): void
    {
        $core = self::read('Includes/LknmpGatewayGiveWP.php');

        $this->assertStringContainsString(
            'template_redirect',
            $core,
            'o retorno precisa ser tratado numa pagina do site'
        );

        $this->assertStringContainsString(
            'lknmp_return',
            $core,
            'o handler precisa reconhecer o marcador de retorno'
        );
    }

    /**
     * `payment_id=null` e o que o Mercado Pago manda quando nada foi pago.
     * Tratar isso como parametro valido gera erro em vez de voltar ao site.
     */
    public function test_payment_id_null_nao_e_tratado_como_pagamento(): void
    {
        $core = self::read('Includes/LknmpGatewayGiveWP.php');

        $this->assertStringContainsString(
            "'null'",
            $core,
            'o valor literal "null" precisa ser reconhecido como ausencia de pagamento'
        );
    }
}
