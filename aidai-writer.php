<?php
/**
 * Plugin Name: Aidai Writer
 * Plugin URI: https://profiles.wordpress.org/aidanwp/
 * Description: AI-assisted writing tool for WordPress - generate article drafts, titles, and summaries directly in the editor
 * Version: 1.0.2
 * Author: Aidan-WP
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: aidai-writer
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('AIDAI_VERSION', '1.0.2');
define('AIDAI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AIDAI_PLUGIN_URL', plugin_dir_url(__FILE__));

// ====================
// 1. Enqueue styles and scripts
// ====================
add_action('admin_enqueue_scripts', 'aidai_enqueue_assets');
function aidai_enqueue_assets($hook) {
    if (strpos($hook, 'post.php') === false && strpos($hook, 'post-new.php') === false) {
        return;
    }

    wp_enqueue_style(
        'aidai-admin-css',
        AIDAI_PLUGIN_URL . 'assets/style.css',
        array(),
        AIDAI_VERSION
    );

    wp_enqueue_script(
        'aidai-admin-js',
        AIDAI_PLUGIN_URL . 'assets/script.js',
        array('jquery'),
        AIDAI_VERSION,
        true
    );

    wp_localize_script('aidai-admin-js', 'aidai_ajax', array(
        'url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('aidai_generate_nonce'),
    ));
}

// ====================
// 2. Activation
// ====================
register_activation_hook(__FILE__, 'aidai_activate');
function aidai_activate() {
    $defaults = array(
        'api_key' => '',
    );
    if (!get_option('aidai_settings')) {
        update_option('aidai_settings', $defaults);
    }
}

// ====================
// 3. Deactivation
// ====================
register_deactivation_hook(__FILE__, 'aidai_deactivate');
function aidai_deactivate() {
    // Keep data on deactivation
}

// ====================
// 4. Uninstall
// ====================
register_uninstall_hook(__FILE__, 'aidai_uninstall');
function aidai_uninstall() {
    delete_option('aidai_settings');
}

// ====================
// 4b. Settings registration (with sanitization)
// ====================
add_action('admin_init', 'aidai_register_settings');
function aidai_register_settings() {
    register_setting('aidai_settings_group', 'aidai_settings', array(
        'type'              => 'array',
        'sanitize_callback' => 'aidai_sanitize_settings',
        'default'           => array('api_key' => ''),
    ));
}

function aidai_sanitize_settings($input) {
    $clean = array();
    $clean['api_key'] = isset($input['api_key']) ? sanitize_text_field(wp_unslash($input['api_key'])) : '';
    return $clean;
}

// ====================
// 5. Admin menu
// ====================
add_action('admin_menu', 'aidai_add_menu');
function aidai_add_menu() {
    add_menu_page(
        'Aidai Writer',
        'Aidai Writer',
        'edit_posts',
        'aidai-writer',
        'aidai_settings_page',
        'dashicons-admin-site',
        55
    );
}

// ====================
// 6. Settings page
// ====================
function aidai_settings_page() {
    $settings = get_option('aidai_settings');
    ?>
    <div class="wrap">
        <h1>Aidai Writer - Settings</h1>

        <form method="post" action="options.php">
            <?php settings_fields('aidai_settings_group'); ?>
            <?php do_settings_sections('aidai-writer'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">API Key (Optional)</th>
                    <td>
                        <input type="text"
                               name="aidai_settings[api_key]"
                               value="<?php echo esc_attr($settings['api_key']); ?>"
                               class="regular-text"
                               placeholder="Leave blank to use demo mode" />
                        <p class="description">Enter an OpenAI API key to enable real AI generation. Without it, demo mode is used.</p>
                    </td>
                </tr>

            </table>

            <?php submit_button('Save Settings'); ?>
        </form>

        <hr />

        <h2>About Aidai Writer</h2>
        <table class="widefat">
            <tr>
                <td><strong>Version</strong></td>
                <td><?php echo esc_html(AIDAI_VERSION); ?></td>
            </tr>
            <tr>
                <td><strong>Author</strong></td>
                <td>Aidan-WP</td>
            </tr>
            <tr>
                <td><strong>License</strong></td>
                <td>GPL v2 or later</td>
            </tr>
        </table>
    </div>
    <?php
}

// ====================
// 7. Add meta box to post editor
// ====================
add_action('add_meta_boxes', 'aidai_add_meta_box');
function aidai_add_meta_box() {
    add_meta_box(
        'aidai_writer',
        '&#x1F320; Aidai Writer',
        'aidai_render_meta_box',
        array('post', 'page'),
        'side',
        'high'
    );
}

// ====================
// 8. Render meta box
// ====================
function aidai_render_meta_box($post) {
    $settings = get_option('aidai_settings');

    wp_nonce_field('aidai_generate_nonce', 'aidai_nonce');
    ?>

    <div class="aidai-container">
        <p style="font-size:12px; margin:0 0 8px 0; color:#666;">
            Enter keywords and let AI generate content for you
        </p>

        <div class="aidai-tabs">
            <div class="aidai-tab active" data-type="title">Title</div>
            <div class="aidai-tab" data-type="content">Content</div>
            <div class="aidai-tab" data-type="summary">Summary</div>
        </div>

        <input type="hidden" id="aidai_gen_type" value="title" />

        <input type="text"
               id="aidai_keyword"
               placeholder="Enter keywords, e.g. how to learn programming" />

        <button type="button"
                class="aidai-btn"
                id="aidai_generate_btn">
            &#x1F680; Generate Content
        </button>

        <div class="aidai-result" id="aidai_result"></div>

        <button type="button"
                class="aidai-btn aidai-insert-btn"
                id="aidai_insert_btn"
                style="display:none;">
            &#x1F4DD; Insert into Post
        </button>
    </div>
    <?php
}

// ====================
// 9. AJAX handler
// ====================
add_action('wp_ajax_aidai_generate_content', 'aidai_handle_ajax');
function aidai_handle_ajax() {
    if (!isset($_POST['nonce'])) {
        wp_send_json_error('Nonce not set');
    }

    $nonce = sanitize_text_field(wp_unslash($_POST['nonce']));
    if (!wp_verify_nonce($nonce, 'aidai_generate_nonce')) {
        wp_send_json_error('Security check failed');
    }

    $keyword = sanitize_text_field(wp_unslash($_POST['keyword']));
    $type    = sanitize_text_field(wp_unslash($_POST['type']));
    $settings = get_option('aidai_settings');

    $content = aidai_generate($keyword, $type, $settings);

    wp_send_json_success(array('content' => $content));
}

// ====================
// 10. Core generation logic
// ====================
function aidai_generate($keyword, $type, $settings) {
    if (!empty($settings['api_key'])) {
        return aidai_call_api($keyword, $type, $settings['api_key']);
    }
    return aidai_demo_generate($keyword, $type);
}

// ====================
// 11. OpenAI API call
// ====================
function aidai_call_api($keyword, $type, $api_key) {
    $prompts = array(
        'title'   => "Generate 3 catchy article titles for the following topic, separated by newlines: $keyword",
        'content' => "Write a complete article of about 800 words around the topic \"$keyword\", including introduction, body, and conclusion.",
        'summary' => "Summarize the key points of the following topic in one sentence: $keyword",
    );

    $prompt = isset($prompts[$type]) ? $prompts[$type] : $prompts['content'];

    $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
        ),
        'body' => wp_json_encode(array(
            'model'         => 'gpt-3.5-turbo',
            'messages'      => array(
                array('role' => 'user', 'content' => $prompt),
            ),
            'max_tokens'    => 1000,
            'temperature'   => 0.7,
        )),
        'timeout' => 30,
    ));

    if (is_wp_error($response)) {
        return 'API request failed: ' . $response->get_error_message();
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if (isset($body['choices'][0]['message']['content'])) {
        return trim($body['choices'][0]['message']['content']);
    }

    return 'AI generation failed. Please check your API key.';
}

// ====================
// 12. Demo mode
// ====================
function aidai_demo_generate($keyword, $type) {
    $date = gmdate('Y-m-d');

    switch ($type) {
        case 'title':
            return "Complete Guide to \"$keyword\" - [$date]";

        case 'content':
            return "An In-depth Introduction to \"$keyword\"

Paragraph 1: $keyword is a trending topic today, and more and more people are paying attention to it. Whether you are a beginner or an experienced professional, this article will help you gain a better understanding.

Paragraph 2: First, we need to understand the basic concepts of $keyword. Simply put, it involves the following key points:
- Core principles
- Practical applications
- Frequently asked questions

Paragraph 3: Next, let's explore advanced techniques for $keyword. Mastering these methods can help you achieve more with less effort.

Paragraph 4: In summary, although $keyword may seem complex, anyone can learn it by following the right approach step by step. The most important thing is consistent practice and hands-on experience.

(Note: This is demo-generated content. Enter an API key in settings to get real AI-generated content.)";

        case 'summary':
            return "This article covers the core knowledge and practical tips about \"$keyword\" to help readers get started quickly and deepen their understanding.";

        default:
            return "Unknown type";
    }
}
