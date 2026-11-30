<?php

namespace Lknmp\Gateway\Includes;
use Give\Log\LogFactory;
use DateTime;

/**
 * Fired during plugin deactivation
 *
 * @link       https://www.linknacional.com.br/wordpress/givewp/
 * @since      1.0.0
 *
 * @package    Lknmp_Gateway_Givewp
 * @subpackage Lknmp_Gateway_Givewp/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    Lknmp_Gateway_Givewp
 * @subpackage Lknmp_Gateway_Givewp/includes
 * @author     Link Nacional <contato@linknacional>
 */
abstract class LknmpGatewayGiveWPHelper {
    /**
     * @since 1.0.0
     *
     * @package    Lkn_Give_Getnet
     * @subpackage Lkn_Give_Getnet/includes
     */

    // Exit, if accessed directly.

    /**
     *
     * Makes a .log file for each donation
     *
     * @param  bool $advanced
     * @param  array|string $message
     * @param  array $configs
     *
     * @return void
     */
    public static function regLog($logType, $category, $description, $data, $forceLog = false): void {
        if (give_get_option('mercado_pago_debug') == 'enabled' || $forceLog) {
            $logFactory = new LogFactory();
            $log = $logFactory->make(
                $logType,
                $description,
                $category,
                'Give Mercado Pago',
                $data
            );
            $log->save();
        }
    }

    /**
     * Show plugin dependency notice
     *
     * @since
     */
    final public static function dependency_notice(): void {
        // Admin notice.
        $message = sprintf(
            '<div class="notice notice-error"><p><strong>%1$s</strong> %2$s <a href="%3$s" target="_blank">%4$s</a> %5$s %6$s+ %7$s.</p></div>',
            esc_html__('Activation error:', 'lknmp-gateway-givewp'),
            esc_html__('You need to have', 'lknmp-gateway-givewp'),
            esc_url('https://givewp.com'),
            esc_html__('Give', 'lknmp-gateway-givewp'),
            esc_html__('installed and active, version', 'lknmp-gateway-givewp'),
            esc_html(LKNMP_GATEWAY_MIN_GIVE_VERSION),
            esc_html__('for the Mercado Pago for GiveWP plugin to activate', 'lknmp-gateway-givewp')
        );

        echo wp_kses_post($message);
    }

    /**
     * Plugin row meta links.
     *
     * @since 1.0.0
     *
     * @param array $plugin_meta An array of the plugin's metadata.
     *
     * @return array
     */
    final public static function plugin_row_meta($plugin_meta) {
        $new_meta_links['setting'] = sprintf(
            '<a href="%1$s">%2$s</a>',
            admin_url('edit.php?post_type=give_forms&page=give-settings&tab=gateways&section=mercado_pago'),
            esc_html__('Settings', 'lknmp-gateway-givewp')
        );

        return array_merge($plugin_meta, $new_meta_links);
    }

    final public static function get_configs() {
        $configs = array();

        $configs['basePath'] = LKNMP_GATEWAY_GIVEWP_DIR . 'Includes/logs';
        $configs['base'] = $configs['basePath'] . '/' . gmdate('d.m.Y-H.i.s') . '.log';

        $configs['token'] = give_get_option('mercado_pago_token');
        $configs['key'] = give_get_option('mercado_pago_key');
        $configs['tittle'] = give_get_option('mercado_pago_tittle');
        $configs['description'] = give_get_option('mercado_pago_description');
        $configs['advDebug'] = give_get_option('mercado_pago_advanced_debug');

        return $configs;
    }

    /**
     * Limite de requisições por IP das rotas públicas do gateway.
     * Compartilhado entre a criação de preferência e o retorno do checkout:
     * duas cópias divergem no primeiro ajuste.
     *
     * @return bool true quando o limite já foi atingido
     */
    public static function rateLimitExceeded(string $scope, int $limit, int $window = MINUTE_IN_SECONDS): bool {
        // REMOTE_ADDR vem do servidor, mas o Plugin Check exige sanitização
        // explícita. Sem IP, a chave cai em 'unknown'.
        $rawIp = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR'])) : '';
        $rateKey = 'lknmp_mp_rl_' . $scope . '_' . md5('' !== $rawIp ? $rawIp : 'unknown');
        $hits = (int) get_transient($rateKey);

        if ($hits >= $limit) {
            return true;
        }

        set_transient($rateKey, $hits + 1, $window);

        return false;
    }

    /**
     * Cria a preferência de checkout no Mercado Pago. Único lugar que fala com
     * a API: o botão da wallet e o submit do formulário usam este método.
     *
     * @return array|WP_Error
     */
    public static function createPreference(float $amount, string $currency, string $reference) {
        $configs = self::get_configs();
        $accessToken = trim((string) $configs['token']);

        if ('' === $accessToken) {
            return new WP_Error('missing_token', 'Mercado Pago token not configured', array('status' => 500));
        }

        $returnUrl = rest_url('lknmp/v1/payments/checkpayment');

        $response = wp_remote_post(
            'https://api.mercadopago.com/checkout/preferences',
            array(
                'timeout' => 30,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $accessToken,
                ),
                'body' => wp_json_encode(array(
                    'items' => array(
                        array(
                            'id' => $reference,
                            'title' => (string) $configs['tittle'],
                            'description' => (string) $configs['description'],
                            'quantity' => 1,
                            'unit_price' => round($amount, 2),
                            'currency_id' => $currency,
                        ),
                    ),
                    'external_reference' => $reference,
                    'back_urls' => array(
                        'success' => add_query_arg('ref', $reference, $returnUrl),
                        'pending' => add_query_arg('ref', $reference, $returnUrl),
                        'failure' => add_query_arg('ref', $reference, $returnUrl),
                    ),
                    'auto_return' => 'approved',
                )),
            )
        );

        if (is_wp_error($response)) {
            return new WP_Error('api_unreachable', 'Could not reach Mercado Pago', array('status' => 502));
        }

        $statusCode = (int) wp_remote_retrieve_response_code($response);
        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if ($statusCode < 200 || $statusCode >= 300 || ! is_array($body) || empty($body['id'])) {
            // Repassa o motivo real (ex.: currency_id invalid) em vez de um
            // 502 mudo que não diz o que corrigir.
            $reason = '';

            if (is_array($body)) {
                if (! empty($body['message'])) {
                    $reason = (string) $body['message'];
                }

                if (! empty($body['cause'][0]['description'])) {
                    $reason .= ' ' . (string) $body['cause'][0]['description'];
                }
            }

            return new WP_Error(
                'preference_failed',
                'Mercado Pago refused the preference' . ('' !== trim($reason) ? ': ' . trim($reason) : ''),
                array('status' => 502)
            );
        }

        return array(
            'preference_id' => (string) $body['id'],
            'reference' => $reference,
            'init_point' => (string) ($body['init_point'] ?? ''),
            'sandbox_init_point' => (string) ($body['sandbox_init_point'] ?? ''),
        );
    }

    /**
     * Com token de teste a conta só aceita sandbox_init_point: usar init_point
     * leva a um checkout que recusa o pagamento.
     */
    public static function checkoutUrl(string $initPoint, string $sandboxInitPoint, string $token): string {
        if ('' !== $sandboxInitPoint && false !== strpos($token, 'TEST-')) {
            return $sandboxInitPoint;
        }

        return $initPoint;
    }
}