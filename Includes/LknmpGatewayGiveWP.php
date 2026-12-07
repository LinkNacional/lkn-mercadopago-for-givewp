<?php

namespace Lknmp\Gateway\Includes;

use Give\DonationForms\Models\DonationForm;
use Give\Donations\Models\Donation;
use Give\Donations\ValueObjects\DonationStatus;
use Lknmp\Gateway\Admin\LknmpGatewayGiveWPAdmin;
use Lknmp\Gateway\PublicView\LknmpGatewayGiveWPPublic;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       https://www.linknacional.com.br/wordpress/givewp/
 * @since      1.0.0
 *
 * @package    Lknmp_Gateway_Givewp
 * @subpackage Lknmp_Gateway_Givewp/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Lknmp_Gateway_Givewp
 * @subpackage Lknmp_Gateway_Givewp/includes
 * @author     Link Nacional <contato@linknacional>
 */
final class LknmpGatewayGiveWP
{
    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      LknmpGatewayGiveWPLoader    $loader    Maintains and registers all hooks for the plugin.
     */
    protected $loader;

    /**
     * The unique identifier of this plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string    $plugin_name    The string used to uniquely identify this plugin.
     */
    protected $plugin_name;

    /**
     * The current version of the plugin.
     *
     * @since    1.0.0
     * @access   protected
     * @var      string();ing    $version    The current version of the plugin.
     */
    protected $version;

    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     *
     * @since    1.0.0
     */
    public function __construct()
    {
        if (defined('LKNMP_GATEWAY_GIVEWP_VERSION')) {
            $this->version = LKNMP_GATEWAY_GIVEWP_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'lknmp-gateway-givewp';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->run();
    }

    /**
     * Load the required dependencies for this plugin.
     *
     * Include the following files that make up the plugin:
     *
     * - Lknmp_Gateway_Givewp_Loader. Orchestrates the hooks of the plugin.
     * - Lknmp_Gateway_Givewp_i18n. Defines internationalization functionality.
     * - Lknmp_Gateway_Givewp_Admin. Defines all hooks for the admin area.
     * - Lknmp_Gateway_Givewp_Public. Defines all hooks for the public side of the site.
     *
     * Create an instance of the loader which will be used to register the hooks
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function load_dependencies(): void
    {
        $this->loader = new LknmpGatewayGiveWPLoader();
    }

    /**
     * Define the locale for this plugin for internationalization.
     *
     * Uses the Lknmp_Gateway_Givewp_i18n class in order to set the domain and to register the hook
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function set_locale(): void
    {
        $plugin_i18n = new LknmpGatewayGiveWPi18n();

        $this->loader->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks(): void
    {
        $plugin_admin = new LknmpGatewayGiveWPAdmin($this->get_plugin_name(), $this->get_version());
        $this->loader->add_filter('plugin_action_links_' . LKNMP_GATEWAY_GIVEWP_BASENAME, 'Lknmp\Gateway\Includes\LknmpGatewayGiveWPHelper', 'plugin_row_meta', 10, 2);
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('givewp_register_payment_gateway', $this, 'new_gateway_register');
        $this->loader->add_action('rest_api_init', $this, 'register_rest_route');
        $this->loader->add_filter('give_get_settings_gateways', $plugin_admin, 'add_setting_into_new_section');
        $this->loader->add_filter('give_get_sections_gateways', $plugin_admin, 'new_setting_section');
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_public_hooks(): void
    {
        $plugin_public = new LknmpGatewayGiveWPPublic($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
        $this->loader->add_action('givewp_register_payment_gateway', $this, 'new_gateway_register');

        // Retorno do checkout numa pagina do site. Sem isso o doador
        // voltava para a rota REST e via o JSON de erro na tela.
        $this->loader->add_action('template_redirect', $this, 'handle_checkout_return');
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run(): void
    {
        $this->loader->run();
    }

    /**
     * The name of the plugin used to uniquely identify it within the context of
     * WordPress and to define internationalization functionality.
     *
     * @since     1.0.0
     * @return    string    The name of the plugin.
     */
    public function get_plugin_name()
    {
        return $this->plugin_name;
    }

    /**
     * The reference to the class that orchestrates the hooks with the plugin.
     *
     * @since     1.0.0
     * @return    LknmpGatewayGiveWPLoader    Orchestrates the hooks of the plugin.
     */
    public function get_loader()
    {
        return $this->loader;
    }

    /**
     * Retrieve the version number of the plugin.
     *
     * @since     1.0.0
     * @return    string    The version number of the plugin.
     */
    public function get_version()
    {
        return $this->version;
    }

    /**
     * Register gateway to new GiveWP v3
     *
     * @since 3.0.0
     *
     * @param  PaymentGatewayRegister $paymentGatewayRegister
     *
     * @return void
     */
    public function new_gateway_register($paymentGatewayRegister): void
    {
        $paymentGatewayRegister->registerGateway('Lknmp\Gateway\PublicView\LknmpGatewayGiveWPGateway');
    }

    public function register_rest_route(): void
    {
        register_rest_route('lknmp/v1', '/payments/preference', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_preference'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('lknmp/v1', '/payments/checkpayment', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_handle_custom_payment_route'),
            'permission_callback' => '__return_true',
        ));
    }

    /**
     * Cria a preferência de checkout no Mercado Pago usando o access token do
     * servidor. O navegador nunca recebe essa credencial.
     */
    public function create_preference($request)
    {
        $configs = LknmpGatewayGiveWPHelper::get_configs();
        $accessToken = trim((string) $configs['token']);

        if ('' === $accessToken) {
            return new WP_Error('missing_token', 'Mercado Pago token not configured', array('status' => 500));
        }

        // A rota é pública e cria objeto cobrável na conta. Sem limite, vira
        // proxy para criar preferências em massa.
        if (LknmpGatewayGiveWPHelper::rateLimitExceeded('ref', 20)) {
            return new WP_Error('rate_limited', 'Too many requests', array('status' => 429));
        }

        $amount = (float) $request->get_param('amount');
        $currency = strtoupper(sanitize_text_field((string) $request->get_param('currency')));

        if ($amount <= 0) {
            return new WP_Error('invalid_amount', 'Invalid amount', array('status' => 422));
        }

        // O multimoeda troca a moeda pelo filtro give_currency, que lê $_POST.
        // Esta rota recebe JSON, então $_POST fica vazio e o filtro nunca roda:
        // a moeda escolhida precisa vir do cliente. Só aceita moeda do Give.
        if ('' === $currency) {
            $currency = strtoupper((string) give_get_option('currency'));
        }

        $knownCurrencies = give_get_currencies();

        if (! isset($knownCurrencies[$currency])) {
            return new WP_Error('invalid_currency', 'Unsupported currency', array('status' => 422));
        }

        // O form pode habilitar só algumas moedas. O multimoeda da Link
        // Nacional e o nativo do GiveWP registram a mesma CurrencySwitcherSetting
        // no schema, então esta checagem cobre os dois.
        $formId = absint($request->get_param('form_id'));

        if ($formId > 0) {
            $form = DonationForm::find($formId);

            if ($form) {
                $formCurrencies = array();

                foreach ($form->schema()->getCurrencySwitcherSettings() as $setting) {
                    $formCurrencies[] = strtoupper((string) $setting->getId());
                }

                if (! empty($formCurrencies) && ! in_array($currency, $formCurrencies, true)) {
                    return new WP_Error(
                        'currency_not_in_form',
                        'Currency is not enabled for this form',
                        array('status' => 422)
                    );
                }
            }
        }

        $reference = wp_generate_password(32, false, false);
        set_transient(
            'lknmp_mp_ref_' . $reference,
            array('amount' => round($amount, 2), 'currency' => $currency),
            2 * HOUR_IN_SECONDS
        );
        // O doador volta para o formulario de origem, nao para a home: a
        // wallet cria a preferencia sem doacao vinculada, e sem isso o
        // retorno perdia o contexto do formulario.
        $formUrl = $formId > 0 ? get_permalink($formId) : '';

        $preference = LknmpGatewayGiveWPHelper::createPreference(
            $amount,
            $currency,
            $reference,
            is_string($formUrl) ? $formUrl : ''
        );

        if (is_wp_error($preference)) {
            return $preference;
        }

        return new WP_REST_Response(
            array(
                'preference_id' => $preference['preference_id'],
                'reference' => $reference,
                'currency' => $currency,
                'init_point' => $preference['init_point'],
                'sandbox_init_point' => $preference['sandbox_init_point'],
            ),
            200
        );
    }

    /**
     * Trata o retorno do checkout. O status nunca vem da URL: é consultado na
     * API do Mercado Pago e comparado ao external_reference guardado.
     */
    /**
     * Normaliza o payment_id que o Mercado Pago devolve na volta do checkout.
     *
     * Quando nada foi pago ele manda a string "null" (ou vazio). Isso nao e
     * pagamento: tratar como valido fazia o doador receber erro 422.
     *
     * @param mixed $value
     */
    private function normalize_payment_id($value): string
    {
        $paymentId = sanitize_text_field((string) $value);

        if (in_array(strtolower($paymentId), array('', 'null', 'undefined'), true)) {
            return '';
        }

        return $paymentId;
    }

    /**
     * Pagina do site para onde o doador volta.
     *
     * Nunca a rota REST: ela responde JSON, e era isso que aparecia na tela
     * quando o doador clicava em "voltar para o site".
     */
    private function donation_return_page(int $donationId): string
    {
        if ($donationId > 0) {
            $donation = Donation::find($donationId);

            if ($donation && ! empty($donation->formId)) {
                $permalink = get_permalink((int) $donation->formId);

                if (is_string($permalink) && '' !== $permalink) {
                    return $permalink;
                }
            }
        }

        return home_url('/');
    }

    /**
     * Trata o retorno do checkout numa pagina do site.
     *
     * O Mercado Pago devolve o doador pelo botao de voltar; sem esta rota o
     * navegador caia no endpoint REST e exibia o JSON de erro.
     */
    public function handle_checkout_return(): void
    {
        if (! isset($_GET['lknmp_return'])) {
            return;
        }

        $reference = isset($_GET['ref']) ? sanitize_text_field(wp_unslash($_GET['ref'])) : '';

        if ('' === $reference) {
            wp_safe_redirect(home_url('/'));
            exit;
        }

        $rawPaymentId = '';

        if (isset($_GET['payment_id'])) {
            $rawPaymentId = wp_unslash($_GET['payment_id']);
        } elseif (isset($_GET['collection_id'])) {
            $rawPaymentId = wp_unslash($_GET['collection_id']);
        }

        $paymentId = $this->normalize_payment_id($rawPaymentId);
        $donationId = (int) get_option('lknmp_gateway_' . $reference);

        // Sem doacao vinculada, a preferencia veio da wallet: ela nao cria
        // doacao antes do submit. O doador ja esta na pagina do formulario
        // (a back_url aponta para ela), entao a pagina renderiza normal.
        // Redirecionar para a home aqui perdia o contexto do formulario.
        if ($donationId <= 0) {
            return;
        }

        $returnPage = $this->donation_return_page($donationId);

        // Nada foi pago: nao ha o que verificar, so devolver ao formulario.
        if ('' === $paymentId) {
            wp_safe_redirect($returnPage);
            exit;
        }

        $result = $this->process_payment_return($reference, $paymentId);

        if (is_wp_error($result)) {
            wp_safe_redirect(add_query_arg('lknmp_error', $result->get_error_code(), $returnPage));
            exit;
        }

        wp_safe_redirect($result['redirect']);
        exit;
    }

    /**
     * Confere o pagamento no Mercado Pago e atualiza a doacao.
     *
     * @return array{redirect:string}|WP_Error
     */
    private function process_payment_return(string $reference, string $paymentId)
    {
        // Rota publica que chama a API do Mercado Pago com o access token da
        // conta: sem limite, uma referencia vazada consome a quota do gateway.
        if (LknmpGatewayGiveWPHelper::rateLimitExceeded('ret', 30)) {
            return new WP_Error('rate_limited', 'Too many requests', array('status' => 429));
        }

        $configs = LknmpGatewayGiveWPHelper::get_configs();
        $accessToken = trim((string) $configs['token']);

        if ('' === $accessToken) {
            return new WP_Error('missing_token', 'Mercado Pago token not configured', array('status' => 500));
        }

        $donationId = (int) get_option('lknmp_gateway_' . $reference);

        if ($donationId <= 0) {
            return new WP_Error('no_donation_id', 'No donation ID found', array('status' => 404));
        }

        $apiResponse = wp_remote_get(
            'https://api.mercadopago.com/v1/payments/' . rawurlencode($paymentId),
            array(
                'timeout' => 30,
                'headers' => array('Authorization' => 'Bearer ' . $accessToken),
            )
        );

        if (is_wp_error($apiResponse) || 200 !== (int) wp_remote_retrieve_response_code($apiResponse)) {
            return new WP_Error('api_unreachable', 'Could not verify payment with Mercado Pago', array('status' => 502));
        }

        $payment = json_decode((string) wp_remote_retrieve_body($apiResponse), true);

        if (! is_array($payment)
            || empty($payment['external_reference'])
            || ! hash_equals($reference, (string) $payment['external_reference'])
        ) {
            return new WP_Error('reference_mismatch', 'Payment does not belong to this donation', array('status' => 403));
        }

        $donation = Donation::find($donationId);

        if (! $donation) {
            return new WP_Error('donation_not_found', 'Donation not found', array('status' => 404));
        }

        $mpStatus = (string) ($payment['status'] ?? '');

        // A moeda cobrada precisa ser a mesma da referencia. O multimoeda pode
        // trocar a moeda do doador, e o valor so faz sentido junto dela.
        $expectedCurrency = strtoupper((string) give_get_payment_meta($donationId, 'lknmp_mp_currency'));

        if ('' === $expectedCurrency) {
            $expectedCurrency = strtoupper((string) $donation->amount->getCurrency());
        }

        $paidCurrency = strtoupper((string) ($payment['currency_id'] ?? ''));

        if ('' !== $paidCurrency && ! hash_equals($expectedCurrency, $paidCurrency)) {
            return new WP_Error(
                'currency_mismatch',
                'Paid currency does not match the donation currency',
                array('status' => 409)
            );
        }

        // O Give precisa saber qual pagamento do Mercado Pago pertence a esta
        // doacao: sem isso o painel fica sem o Transaction ID e nao ha como
        // conciliar nem reembolsar pelo admin.
        $donation->gatewayTransactionId = $paymentId;

        if ('approved' === $mpStatus) {
            // Sem comparar valores, da para pagar centavos e concluir uma
            // doacao de qualquer valor. Compara em centavos para evitar float.
            $paidCents = (int) round(((float) ($payment['transaction_amount'] ?? 0)) * 100);
            $dueCents = (int) round(((float) $donation->amount->formatToDecimal()) * 100);

            if ($paidCents !== $dueCents) {
                return new WP_Error(
                    'amount_mismatch',
                    'Paid amount does not match the donation amount',
                    array('status' => 409)
                );
            }

            $donation->status = DonationStatus::COMPLETE();
        } elseif ('rejected' === $mpStatus || 'cancelled' === $mpStatus) {
            $donation->status = DonationStatus::FAILED();
        } else {
            $donation->status = DonationStatus::PENDING();
        }

        $donation->save();

        $receiptId = give_get_payment_meta($donationId, '_give_payment_purchase_key');
        $redirect = home_url('/?givewp-route=donation-confirmation-receipt-view&receipt-id=' . sanitize_text_field($receiptId));

        return array('redirect' => $redirect);
    }

    /**
     * Rota REST mantida para as preferencias antigas, que ainda apontam para
     * ela. O fluxo novo devolve o doador pela pagina do site.
     */
    public function get_handle_custom_payment_route($request)
    {
        $reference = sanitize_text_field((string) $request->get_param('ref'));
        $paymentId = $this->normalize_payment_id($request->get_param('payment_id'));

        if ('' === $reference || '' === $paymentId) {
            return new WP_Error('missing_params', 'Missing parameter ref or payment_id', array('status' => 422));
        }

        $result = $this->process_payment_return($reference, $paymentId);

        if (is_wp_error($result)) {
            return $result;
        }

        wp_safe_redirect($result['redirect']);
        exit;
    }
}
