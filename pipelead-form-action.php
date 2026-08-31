<?php
/**
 * Plugin Name: Pipelead Form Action
 * Description: Adiciona uma ação de submissão ao formulário do Elementor que envia o lead para o Pipelead, com rastreamento de origem (first-touch) via cookie first-party.
 * Version: 0.1.0
 * Author: Pipelead
 * Text Domain: pipelead-form-action
 *
 * Requires Plugins: elementor, elementor-pro | pro-elements
 * Elementor tested up to: 3.21.0
 * Elementor Pro tested up to: 3.21.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

define( 'PIPELEAD_FA_VERSION', '0.1.0' );

/**
 * Adiciona a nova ação de formulário após a submissão do formulário.
 *
 * @param ElementorPro\Modules\Forms\Registrars\Form_Actions_Registrar $form_actions_registrar
 * @return void
 */
function register_pipelead_form_action( $form_actions_registrar ) {

    include_once( __DIR__ . '/includes/webhook.php' );

    $form_actions_registrar->register( new \Pipelead_Webhook_Action() );

}
add_action( 'elementor_pro/forms/actions/register', 'register_pipelead_form_action' );

/**
 * Enfileira o script de rastreamento de origem em todas as páginas.
 *
 * O script grava um cookie first-party (90 dias) com o first-touch (primeira
 * URL de entrada + primeiro referrer externo) e o last non-direct touch
 * (último acesso com referrer externo ou parâmetro de campanha na URL).
 * Por rodar no navegador, funciona mesmo com cache de página — ao contrário
 * da antiga captura via $_SESSION, removida na v0.1.0.
 *
 * Debug no console do navegador: Pipelead.debug()
 */
function pipelead_enqueue_tracking_script() {
    wp_enqueue_script(
        'pipelead-tracking',
        plugins_url( 'assets/js/pipelead-tracking.js', __FILE__ ),
        array(),
        PIPELEAD_FA_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'pipelead_enqueue_tracking_script' );
