<?php

/**
 * Plugin Name: Lead Capture Form
 * Plugin URI: https://yourdomain.com/
 * Description: Simple lead capture form with n8n integration
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: lead-capture-form
 */

// Prevent direct access
defined('ABSPATH') || exit;

// Define constants
define('LCF_VERSION', '1.0.0');
define('LCF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LCF_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LCF_N8N_WEBHOOK_URL', 'http://n8n_app:5678/webhook/wordpress-lead');

// Main plugin class
class LeadCaptureForm
{

    private static $instance = null;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->init_hooks();
    }

    private function init_hooks()
    {
        // Register shortcode
        add_shortcode('lead_capture_form', array($this, 'render_form'));

        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));

        // Handle form submission via AJAX
        add_action('wp_ajax_lcf_submit_form', array($this, 'handle_form_submission'));
        add_action('wp_ajax_nopriv_lcf_submit_form', array($this, 'handle_form_submission'));
    }

    public function render_form()
    {
        ob_start();
?>
        <div class="lcf-form-container">
            <form id="leadCaptureForm" class="lcf-form" method="post" novalidate>
                <div class="lcf-form-group">
                    <label for="lcf_name"><?php _e('Имя', 'lead-capture-form'); ?> *</label>
                    <input type="text"
                        id="lcf_name"
                        name="name"
                        required
                        minlength="2"
                        maxlength="100"
                        placeholder="<?php _e('Введите ваше имя', 'lead-capture-form'); ?>">
                    <div class="lcf-error-message" id="name_error"></div>
                </div>

                <div class="lcf-form-group">
                    <label for="lcf_email"><?php _e('Email', 'lead-capture-form'); ?> *</label>
                    <input type="email"
                        id="lcf_email"
                        name="email"
                        required
                        placeholder="example@domain.com">
                    <div class="lcf-error-message" id="email_error"></div>
                </div>

                <div class="lcf-form-group">
                    <label for="lcf_phone"><?php _e('Телефон', 'lead-capture-form'); ?> *</label>
                    <input type="tel"
                        id="lcf_phone"
                        name="phone"
                        required
                        pattern="^[\d\s\-\+\(\)]+$"
                        placeholder="+7 (999) 123-45-67">
                    <div class="lcf-error-message" id="phone_error"></div>
                </div>

                <div class="lcf-form-group">
                    <label for="lcf_message"><?php _e('Комментарий', 'lead-capture-form'); ?></label>
                    <textarea id="lcf_message"
                        name="message"
                        rows="4"
                        maxlength="500"
                        placeholder="<?php _e('Введите ваш комментарий...', 'lead-capture-form'); ?>"></textarea>
                    <div class="lcf-char-count" id="char_count">0/500</div>
                </div>

                <div class="lcf-form-group">
                    <button type="submit" class="lcf-submit-btn">
                        <span class="lcf-btn-text"><?php _e('Отправить заявку', 'lead-capture-form'); ?></span>
                        <span class="lcf-spinner" style="display: none;"><?php _e('Отправка...', 'lead-capture-form'); ?></span>
                    </button>
                </div>

                <div class="lcf-response-message" id="form_response"></div>

                <?php wp_nonce_field('lcf_form_submission', 'lcf_nonce'); ?>
            </form>
        </div>
<?php
        return ob_get_clean();
    }

    public function enqueue_assets()
    {
        // Styles
        wp_enqueue_style(
            'lcf-style',
            LCF_PLUGIN_URL . 'assets/css/lead-form.css',
            array(),
            LCF_VERSION
        );

        // Scripts
        wp_enqueue_script(
            'lcf-script',
            LCF_PLUGIN_URL . 'assets/js/lead-form.js',
            array('jquery'),
            LCF_VERSION,
            true
        );

        // Localize script for AJAX
        wp_localize_script('lcf-script', 'lcf_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('lcf_ajax_nonce'),
            'messages' => array(
                'success' => __('Заявка успешно отправлена!', 'lead-capture-form'),
                'error' => __('Произошла ошибка. Попробуйте еще раз.', 'lead-capture-form'),
                'validation_error' => __('Пожалуйста, заполните все обязательные поля правильно.', 'lead-capture-form')
            )
        ));
    }

    public function handle_form_submission()
    {
        // Verify nonce
        if (!check_ajax_referer('lcf_ajax_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed', 'lead-capture-form')));
            return;
        }

        // Get and sanitize data
        $data = array(
            'name' => sanitize_text_field($_POST['name'] ?? ''),
            'email' => sanitize_email($_POST['email'] ?? ''),
            'phone' => sanitize_text_field($_POST['phone'] ?? ''),
            'message' => sanitize_textarea_field($_POST['message'] ?? '')
        );

        // Validate data
        $errors = $this->validate_form_data($data);

        if (!empty($errors)) {
            wp_send_json_error(array('errors' => $errors));
            return;
        }

        // Send to n8n webhook
        $webhook_result = $this->send_to_n8n($data);

        if ($webhook_result['success']) {
            wp_send_json_success(array('message' => __('Form submitted successfully!', 'lead-capture-form')));
        } else {
            wp_send_json_error(array('message' => __('Failed to send data to CRM', 'lead-capture-form')));
        }
    }

    private function validate_form_data($data)
    {
        $errors = array();

        // Validate name
        if (empty(trim($data['name'])) || strlen(trim($data['name'])) < 2) {
            $errors['name'] = __('Имя должно содержать минимум 2 символа', 'lead-capture-form');
        }

        // Validate email
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('Введите корректный email адрес', 'lead-capture-form');
        }

        // Validate phone
        if (empty($data['phone']) || !preg_match('/^[\d\s\-\+\(\)]+$/', $data['phone'])) {
            $errors['phone'] = __('Введите корректный номер телефона', 'lead-capture-form');
        }

        // Validate message (optional)
        if (!empty($data['message']) && strlen($data['message']) > 500) {
            $errors['message'] = __('Сообщение не должно превышать 500 символов', 'lead-capture-form');
        }

        return $errors;
    }

    private function send_to_n8n($data)
    {
        $webhook_url = defined('LCF_N8N_WEBHOOK_URL') ? LCF_N8N_WEBHOOK_URL : 'https://your-n8n-instance.com/webhook/wordpress-lead';

        // Add additional data
        $payload = array_merge($data, array(
            'source' => 'WordPress Website',
            'submitted_at' => current_time('mysql'),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'page_url' => $_SERVER['HTTP_REFERER'] ?? ''
        ));

        // Send to n8n
        $response = wp_remote_post($webhook_url, array(
            'body' => json_encode($payload),
            'headers' => array('Content-Type' => 'application/json'),
            'timeout' => 30
        ));

        if (is_wp_error($response)) {
            return array('success' => false, 'error' => $response->get_error_message());
        }

        $response_code = wp_remote_retrieve_response_code($response);

        if ($response_code >= 200 && $response_code < 300) {
            return array('success' => true);
        } else {
            return array('success' => false, 'error' => 'HTTP ' . $response_code);
        }
    }

    public static function activate()
    {
        // Activation code here
    }

    public static function deactivate()
    {
        // Deactivation code here
    }
}

// Initialize plugin
function lcf_init()
{
    return LeadCaptureForm::get_instance();
}
add_action('plugins_loaded', 'lcf_init');

// Activation/Deactivation hooks
register_activation_hook(__FILE__, array('LeadCaptureForm', 'activate'));
register_deactivation_hook(__FILE__, array('LeadCaptureForm', 'deactivate'));
