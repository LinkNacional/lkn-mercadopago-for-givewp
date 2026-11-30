<?php
/**
 * O botão "Donate now" do Give precisa levar ao checkout do Mercado Pago,
 * inclusive no sandbox. Antes ele devolvia PaymentPending, que o Give traduz
 * em redirect para a página de sucesso: o doador nunca passava pelo checkout.
 *
 * O botão da wallet continua existindo como atalho (caminho 2): os dois
 * caminhos precisam funcionar.
 *
 * @package LKNMP_Mercadopago_For_Givewp
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CheckoutRedirectTest extends TestCase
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

    private static function gateway(): string
    {
        return self::read('Public/LknmpGatewayGiveWPGateway.php');
    }

    private static function main(): string
    {
        return self::read('Includes/LknmpGatewayGiveWP.php');
    }

    private static function helper(): string
    {
        return self::read('Includes/LknmpGatewayGiveWPHelper.php');
    }

    private function methodBody(string $source, string $method): string
    {
        $needle = 'function ' . $method;
        $start = strpos($source, $needle);

        $this->assertNotFalse($start, "Método {$method} não encontrado.");

        $end = strpos($source, "\n    }", (int) $start);

        $this->assertNotFalse($end, "Fim do método {$method} não encontrado.");

        return substr($source, (int) $start, (int) $end - (int) $start);
    }

    /**
     * O submit precisa devolver RedirectOffsite: é o único comando do Give que
     * manda o navegador para outro site. PaymentPending cai na página de
     * sucesso e o doador nunca paga.
     */
    public function testSubmitRedirectsToOffsiteCheckout(): void
    {
        $createPayment = $this->methodBody(self::gateway(), 'createPayment');

        $this->assertStringContainsString(
            'RedirectOffsite',
            $createPayment,
            'createPayment precisa devolver RedirectOffsite para o checkout do Mercado Pago.'
        );

        $this->assertStringNotContainsString(
            'return new PaymentPending()',
            $createPayment,
            'PaymentPending leva o doador para a página de sucesso, sem passar pelo checkout.'
        );
    }

    /**
     * A preferência do submit tem que nascer da doação gravada no servidor.
     * Valor vindo do cliente permite pagar centavos por uma doação de qualquer
     * valor.
     */
    public function testSubmitBuildsPreferenceFromTheDonation(): void
    {
        $createPayment = $this->methodBody(self::gateway(), 'createPayment');

        $this->assertStringNotContainsString(
            "gatewayData['gatewayId']",
            $createPayment,
            'O submit não pode confiar na referência vinda do cliente.'
        );

        $this->assertMatchesRegularExpression(
            '/\$donation->amount->formatToDecimal\(\)/',
            $createPayment,
            'O valor cobrado precisa sair da doação, não do navegador.'
        );

        $this->assertMatchesRegularExpression(
            '/\$donation->amount->getCurrency\(\)/',
            $createPayment,
            'A moeda cobrada precisa sair da doação.'
        );
    }

    /**
     * O retorno do checkout procura a doação pela referência. Sem gravar o
     * vínculo antes de redirecionar, o pagamento aprovado não fecha a doação.
     */
    public function testSubmitPersistsReferenceBeforeRedirecting(): void
    {
        $createPayment = $this->methodBody(self::gateway(), 'createPayment');

        $this->assertMatchesRegularExpression(
            "/add_option\(\s*'lknmp_gateway_' \. \\\$reference/",
            $createPayment,
            'A referência precisa ser gravada antes do redirect.'
        );

        $this->assertMatchesRegularExpression(
            "/give_update_payment_meta\([^;]*'lknmp_mp_reference'/s",
            $createPayment,
            'A referência precisa ficar no meta da doação.'
        );
    }

    /**
     * Com token de teste o Mercado Pago só aceita sandbox_init_point. Usar
     * init_point com token TEST- leva a um checkout que recusa o pagamento.
     */
    public function testSandboxTokenUsesSandboxCheckoutUrl(): void
    {
        $source = self::helper() . self::gateway();

        $this->assertMatchesRegularExpression(
            "/strpos\(\s*\\\$[a-zA-Z]*[tT]oken\s*,\s*'TEST-'\s*\)/",
            $source,
            "O token de teste (prefixo TEST-) precisa ser detectado."
        );

        $this->assertStringContainsString(
            'sandbox_init_point',
            $source,
            'O sandbox do Mercado Pago usa sandbox_init_point, não init_point.'
        );

        $this->assertStringContainsString(
            'init_point',
            $source,
            'O checkout de produção usa init_point.'
        );
    }

    /**
     * Os dois caminhos (wallet e submit) precisam criar a preferência pelo
     * mesmo código. Duplicar a chamada à API significa corrigir duas vezes.
     */
    public function testPreferenceCreationExistsOnce(): void
    {
        $sources = self::main() . self::gateway() . self::helper();

        $this->assertSame(
            1,
            substr_count($sources, 'checkout/preferences'),
            'A criação de preferência precisa ficar num único lugar, usada pelos dois caminhos.'
        );
    }

    /**
     * O limite de requisições vale para as duas rotas públicas. Duas
     * implementações copiadas divergem no primeiro ajuste.
     */
    public function testRateLimitIsSharedAndCountedOnce(): void
    {
        $sources = self::main() . self::gateway() . self::helper();

        $this->assertMatchesRegularExpression(
            '/public static function \w*[Rr]ate\w*\(/',
            self::helper(),
            'O rate limit precisa ser um método do helper, usado pelas duas rotas.'
        );

        $this->assertSame(
            1,
            substr_count($sources, '$hits + 1'),
            'O contador do rate limit precisa ser incrementado num único lugar.'
        );
    }

    /**
     * Caminho 2: o botão da wallet continua. Ele é o atalho que o doador vê.
     */
    public function testWalletButtonStillWorks(): void
    {
        $js = self::read('Public/js/lkn-mercadopago-checkout.js');

        $this->assertStringContainsString(
            'create("wallet"',
            $js,
            'O botão da wallet precisa continuar sendo renderizado.'
        );

        $this->assertStringContainsString(
            'givewp.gateways.register',
            $js,
            'O gateway continua registrado no Give.'
        );
    }

    /**
     * Recorta um método de objeto em JS. Métodos async não têm a palavra
     * "function", então o extrator do PHP não serve aqui.
     */
    private function jsMethodBody(string $source, string $needle): string
    {
        $start = strpos($source, $needle);

        $this->assertNotFalse($start, "Método {$needle} não encontrado.");

        $end = strpos($source, "\n    },", (int) $start);

        $this->assertNotFalse($end, "Fim do método {$needle} não encontrado.");

        return substr($source, (int) $start, (int) $end - (int) $start);
    }

    /**
     * O submit não pode depender da wallet ter gerado referência: se a
     * preferência da wallet falhou, o servidor cria a dele e redireciona.
     */
    public function testSubmitDoesNotRequireWalletReference(): void
    {
        $js = self::read('Public/js/lkn-mercadopago-checkout.js');
        $before = $this->jsMethodBody($js, 'beforeCreatePayment(values)');

        $this->assertStringNotContainsString(
            'if (!paymentReference)',
            $before,
            'O submit não pode ser bloqueado quando a wallet ainda não gerou referência.'
        );
    }

    /**
     * O Give só sabe qual pagamento do Mercado Pago pertence à doação se o ID
     * for gravado. Sem isso, conciliação e reembolso pelo admin não funcionam:
     * o painel mostra "Transaction ID" vazio e não há como puxar o pagamento.
     */
    public function testReturnStoresGatewayTransactionId(): void
    {
        $handler = $this->methodBody(self::main(), 'get_handle_custom_payment_route');

        $this->assertMatchesRegularExpression(
            '/gatewayTransactionId\s*=\s*\$paymentId/',
            $handler,
            'O retorno precisa gravar o ID do pagamento na doação.'
        );

        // Precisa ser gravado antes do save(), senão não persiste.
        $posSet = strpos($handler, 'gatewayTransactionId');
        $posSave = strpos($handler, '$donation->save()');

        $this->assertNotFalse($posSet);
        $this->assertNotFalse($posSave);
        $this->assertLessThan(
            $posSave,
            $posSet,
            'O transaction ID precisa ser definido antes do $donation->save().'
        );
    }

    /**
     * O ID vem da URL, então não pode ser gravado cru.
     */
    public function testReturnSanitizesPaymentIdBeforeStoring(): void
    {
        $main = self::main();

        $this->assertMatchesRegularExpression(
            "/\\\$paymentId = sanitize_text_field\(/",
            $main,
            'O payment_id vindo da URL precisa ser sanitizado.'
        );
    }
}
