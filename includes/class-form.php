<?php

namespace WPLS;

if (!defined('ABSPATH')) {
    exit;
}

class Form
{

    public static function init()
    {
        add_shortcode('lead_form', [__CLASS__, 'render_form']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('init', [__CLASS__, 'handle_submission']);
    }

    public static function enqueue_assets()
    {
        // Only load if shortcode is present
        global $post;
        if (!is_a($post, 'WP_Post') || !has_shortcode($post->post_content, 'lead_form')) {
            return;
        }

        wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', [], '5.3.3');
        wp_enqueue_script('bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', [], '5.3.3', true);
        wp_enqueue_script('wpls-form-validation', WPLS_PLUGIN_URL . 'assets/js/form-validation.js', ['bootstrap-js'], WPLS_VERSION, true);
    }

    public static function render_form()
    {
        ob_start();

        if (isset($_GET['wpls_success'])) {
            echo '<div class="alert alert-success mt-3">Thank you! Your lead has been submitted.</div>';
        } elseif (isset($_GET['wpls_error'])) {
            $msg = ($_GET['wpls_error'] === 'invalid_email')
                ? 'Please enter a valid email address.'
                : 'Something went wrong. Please try again.';
            echo '<div class="alert alert-danger mt-3">' . esc_html($msg) . '</div>';
        }
        ?>
        <div class="container mt-4">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <form method="post" class="wpls-lead-form needs-validation" novalidate>
                        <?php wp_nonce_field('wpls_submit_lead', 'wpls_nonce'); ?>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="wpls_name" class="form-label">Name</label>
                                <input type="text" class="form-control" name="wpls_name" id="wpls_name" required minlength="2"
                                    placeholder="Your name">
                                <div class="invalid-feedback">Please enter your name (at least 2 characters).</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="wpls_email" class="form-label">Email</label>
                                <input type="email" class="form-control" name="wpls_email" id="wpls_email" required
                                    placeholder="your@email.com">
                                <div class="invalid-feedback">Please enter a valid email address.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="wpls_message" class="form-label">Message</label>
                            <textarea class="form-control" name="wpls_message" id="wpls_message" required rows="4"
                                minlength="10" placeholder="Your message here..."></textarea>
                            <div class="invalid-feedback">Please enter a message (at least 10 characters).</div>
                        </div>

                        <button type="submit" name="wpls_submit" class="btn btn-primary">Submit</button>
                    </form>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function handle_submission()
    {
        if (!isset($_POST['wpls_submit'])) {
            return;
        }

        // Verify nonce
        if (!wp_verify_nonce($_POST['wpls_nonce'] ?? '', 'wpls_submit_lead')) {
            wp_redirect(add_query_arg('wpls_error', 'general'));
            exit;
        }

        // Validate fields
        $name = sanitize_text_field($_POST['wpls_name'] ?? '');
        $email = sanitize_email($_POST['wpls_email'] ?? '');
        $message = sanitize_textarea_field($_POST['wpls_message'] ?? '');

        if (strlen($name) < 2 || !is_email($email) || strlen($message) < 10) {
            $error = !is_email($email) ? 'invalid_email' : 'general';
            wp_redirect(add_query_arg('wpls_error', $error));
            exit;
        }

        // Save lead
        $post_id = wp_insert_post([
            'post_type' => 'lead_submission',
            'post_title' => $name,
            'post_status' => 'publish',
        ]);

        if (!$post_id) {
            wp_redirect(add_query_arg('wpls_error', 'general'));
            exit;
        }

        // Save meta
        update_post_meta($post_id, 'wpls_email', $email);
        update_post_meta($post_id, 'wpls_message', $message);
        update_post_meta($post_id, 'wpls_sync_status', 'pending');

        // Try API sync
        API::sync_lead($post_id, $name, $email, $message);

        wp_redirect(add_query_arg('wpls_success', 1));
        exit;
    }
}