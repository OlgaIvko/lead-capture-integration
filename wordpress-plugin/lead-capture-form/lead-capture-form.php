<?php
/**
 * Plugin Name: Lead Capture Form
 * Description: Simple lead capture form with n8n integration
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: lead-capture-form
 */

// Prevent direct access
defined('ABSPATH') || exit;

class SimpleLeadCaptureForm {
    
    public static function init() {
        add_shortcode('lead_capture_form', [self::class, 'render_form']);
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_assets']);
        add_action('wp_ajax_lcf_submit', [self::class, 'handle_submission']);
        add_action('wp_ajax_nopriv_lcf_submit', [self::class, 'handle_submission']);
    }
    
    public static function enqueue_assets() {
        if (has_shortcode(get_post()->post_content, 'lead_capture_form')) {
            wp_enqueue_style(
                'lcf-style',
                plugin_dir_url(__FILE__) . 'assets/css/style.css',
                [],
                '1.0.0'
            );
            
            wp_enqueue_script(
                'lcf-script',
                plugin_dir_url(__FILE__) . 'assets/js/script.js',
                ['jquery'],
                '1.0.0',
                true
            );
            
            wp_localize_script('lcf-script', 'lcf_ajax', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('lcf_nonce')
            ]);
        }
    }
    
    public static function render_form() {
        return '
        <div class="lcf-container">
            <form id="lcfForm" class="lcf-form">
                <div class="lcf-field">
                    <label for="lcf_name">Имя *</label>
                    <input type="text" id="lcf_name" name="name" required minlength="2" placeholder="Введите ваше имя">
                    <div class="lcf-error" id="name_error"></div>
                </div>
                
                <div class="lcf-field">
                    <label for="lcf_email">Email *</label>
                    <input type="email" id="lcf_email" name="email" required placeholder="example@domain.com">
                    <div class="lcf-error" id="email_error"></div>
                </div>
                
                <div class="lcf-field">
                    <label for="lcf_phone">Телефон *</label>
                    <input type="tel" id="lcf_phone" name="phone" required pattern="^[\d\s\-\+\(\)]+$" placeholder="+7 (999) 123-45-67">
                    <div class="lcf-error" id="phone_error"></div>
                </div>
                
                <div class="lcf-field">
                    <label for="lcf_message">Комментарий</label>
                    <textarea id="lcf_message" name="message" rows="4" maxlength="500" placeholder="Введите ваш комментарий..."></textarea>
                    <div class="lcf-char-count">0/500</div>
                </div>
                
                <button type="submit" class="lcf-submit">
                    <span class="lcf-btn-text">Отправить заявку</span>
                    <span class="lcf-spinner" style="display:none;">⏳</span>
                </button>
                
                <div class="lcf-response" id="lcf_response"></div>
            </form>
        </div>
        ';
    }
    
    public static function handle_submission() {
        // Проверка nonce
        if (!wp_verify_nonce($_POST['nonce'], 'lcf_nonce')) {
            wp_send_json_error(['message' => 'Security check failed']);
            return;
        }
        
        // Получение и очистка данных
        $name = sanitize_text_field($_POST['name'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        $phone = sanitize_text_field($_POST['phone'] ?? '');
        $message = sanitize_textarea_field($_POST['message'] ?? '');
        
        // Валидация
        $errors = [];
        
        if (strlen(trim($name)) < 2) {
            $errors['name'] = 'Имя должно содержать минимум 2 символа';
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Введите корректный email';
        }
        
        if (!preg_match('/^[\d\s\-\+\(\)]+$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 10) {
            $errors['phone'] = 'Введите корректный номер телефона';
        }
        
        if (!empty($errors)) {
            wp_send_json_error(['errors' => $errors]);
            return;
        }
        
        // Подготовка данных для отправки
        $data = [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'message' => $message,
            'source' => 'WordPress',
            'submitted_at' => current_time('mysql'),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ];
        
        // Отправка в n8n webhook
        $webhook_url = 'http://n8n_app:5678/webhook/wordpress-lead';
        
        $response = wp_remote_post($webhook_url, [
            'body' => json_encode($data),
            'headers' => ['Content-Type' => 'application/json'],
            'timeout' => 30
        ]);
        
        if (is_wp_error($response)) {
            wp_send_json_error(['message' => 'Ошибка отправки данных']);
        } else {
            wp_send_json_success(['message' => 'Заявка успешно отправлена!']);
        }
    }
}

SimpleLeadCaptureForm::init();
