<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

/**
 * Ação de webhook do formulário Elementor.
 *
 * @since 1.0.0
 */
class Pipelead_Webhook_Action extends \ElementorPro\Modules\Forms\Classes\Action_Base {

    /**
     * Obtém o nome da ação.
     *
     * @return string
     */
    public function get_name() {
        return 'pipelead_webhook';
    }

    /**
     * Obtém o rótulo da ação.
     *
     * @return string
     */
    public function get_label() {
        return esc_html__( 'Pipelead (Beta)', 'pipelead-form-action' );
    }

    /**
     * Registra os controles da ação.
     *
     * @param \Elementor\Widget_Base $widget
     */
    public function register_settings_section( $widget ) {

        $widget->start_controls_section(
            'section_pipelead_webhook',
            [
                'label' => esc_html__( 'Pipelead Webhook', 'pipelead-form-action' ),
                'condition' => [
                    'submit_actions' => $this->get_name(),
                ],
            ]
        );

        $widget->add_control(
            'pipelead_webhook_url',
            [
                'label' => esc_html__( 'Webhook URL', 'pipelead-form-action' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'input_type' => 'url',
                'placeholder' => esc_html__( 'https://app.pipelead.to/webhook/lead/abcdefgh123', 'pipelead-form-action' ),
            ]
        );

        $widget->end_controls_section();
    }

    /**
     * Executa a ação.
     *
     * @param \ElementorPro\Modules\Forms\Classes\Form_Record  $record
     * @param \ElementorPro\Modules\Forms\Classes\Ajax_Handler $ajax_handler
     */
    public function run( $record, $ajax_handler ) {

        $settings = $record->get( 'form_settings' );

        // Certifique-se de que há uma URL de webhook.
        if ( empty( $settings['pipelead_webhook_url'] ) ) {
            return;
        }

        // Obtenha os dados enviados pelo formulário.
        $raw_fields = $record->get( 'fields' );

        // Normaliza os dados do formulário.
        $fields = [];
        foreach ( $raw_fields as $id => $field ) {
            $fields[ $id ] = $field['value'];
        }

        // Página onde o formulário foi preenchido (a requisição é AJAX,
        // então o referer HTTP aponta para a própria página do form).
        $page_uri = wp_get_referer();

        // Origem rastreada pelo pipelead-tracking.js (cookie first-party).
        // Preferimos o last non-direct touch — sobrevive à navegação interna,
        // que era onde o gclid/utm se perdia. Sem cookie, caímos no
        // comportamento antigo (página do submit).
        $tracking = $this->get_tracking_cookie();
        $best     = $tracking['lt'] ?? $tracking['ft'] ?? null;

        $fields['current_uri']  = isset( $best['u'] ) ? $best['u'] : $page_uri;
        $fields['referrer_uri'] = isset( $best['r'] ) ? $best['r'] : '';
        $fields['page_uri']     = $page_uri;

        if ( isset( $tracking['ft'] ) ) {
            $fields['first_touch_url']      = $tracking['ft']['u'];
            $fields['first_touch_referrer'] = $tracking['ft']['r'];
            $fields['first_touch_at']       = $tracking['ft']['t'];
        }

        // Envia a solicitação para o webhook.
        wp_remote_post(
            $settings['pipelead_webhook_url'],
            [
                'method' => 'POST',
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'body' => wp_json_encode( $fields ),
            ]
        );

    }

    /**
     * Lê e valida o cookie de rastreamento gravado pelo pipelead-tracking.js.
     *
     * Formato: {"ft": {"u": url, "r": referrer, "t": epoch}, "lt": {...}}
     * ft = first-touch (nunca sobrescrito), lt = last non-direct touch.
     *
     * @return array{ft?: array{u: string, r: string, t: int}, lt?: array{u: string, r: string, t: int}}|null
     */
    private function get_tracking_cookie() {

        if ( empty( $_COOKIE['pipelead_trk'] ) ) {
            return null;
        }

        $decoded = json_decode( rawurldecode( wp_unslash( $_COOKIE['pipelead_trk'] ) ), true );

        if ( ! is_array( $decoded ) ) {
            return null;
        }

        $clean = [];

        foreach ( [ 'ft', 'lt' ] as $key ) {
            if ( ! isset( $decoded[ $key ] ) || ! is_array( $decoded[ $key ] ) ) {
                continue;
            }

            $url = isset( $decoded[ $key ]['u'] ) ? esc_url_raw( substr( (string) $decoded[ $key ]['u'], 0, 2000 ) ) : '';

            if ( '' === $url ) {
                continue;
            }

            $clean[ $key ] = [
                'u' => $url,
                'r' => isset( $decoded[ $key ]['r'] ) ? esc_url_raw( substr( (string) $decoded[ $key ]['r'], 0, 2000 ) ) : '',
                't' => isset( $decoded[ $key ]['t'] ) ? (int) $decoded[ $key ]['t'] : 0,
            ];
        }

        return $clean ? $clean : null;
    }

    /**
     * Limpa as configurações do formulário ao exportar.
     *
     * @param array $element
     * @return array
     */
    public function on_export( $element ) {

        unset(
            $element['pipelead_webhook_url']
        );

        return $element;

    }

}
