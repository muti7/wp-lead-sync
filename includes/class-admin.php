<?php

namespace WPLS;

if (!defined('ABSPATH')) {
    exit;
}

class Admin {

    public static function init() {
        add_action('admin_menu', [__CLASS__, 'add_menu']);
        add_action('admin_init', [__CLASS__, 'register_settings']);
        add_action('admin_head', [__CLASS__, 'disable_editing']);
        add_filter('post_row_actions', [__CLASS__, 'modify_row_actions'], 10, 2);
    }

    public static function add_menu() {
        add_menu_page(
            __('Lead Sync Status', 'wp-lead-sync'),
            __('Lead Sync', 'wp-lead-sync'),
            'manage_options',
            'wpls-status',
            [__CLASS__, 'render_status_page'],
            'dashicons-email',
            80
        );

        add_submenu_page(
            'wpls-status',
            __('Settings', 'wp-lead-sync'),
            __('Settings', 'wp-lead-sync'),
            'manage_options',
            'wpls-settings',
            [__CLASS__, 'render_settings_page']
        );

        add_submenu_page(
            null,
            __('View Lead', 'wp-lead-sync'),
            __('View Lead', 'wp-lead-sync'),
            'manage_options',
            'wpls-view-lead',
            [__CLASS__, 'render_view_lead_page']
        );
    }

    public static function register_settings() {
        register_setting('wpls_options_group', 'wpls_api_endpoint', [
            'type' => 'string',
            'default' => 'https://jsonplaceholder.typicode.com/posts',
            'sanitize_callback' => 'esc_url_raw'
        ]);

        register_setting('wpls_options_group', 'wpls_enable_sync', [
            'type' => 'boolean',
            'default' => 1,
            'sanitize_callback' => 'absint'
        ]);
    }

    public static function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Lead Sync Settings', 'wp-lead-sync'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('wpls_options_group');
                $endpoint = get_option('wpls_api_endpoint', 'https://jsonplaceholder.typicode.com/posts');
                $enabled  = get_option('wpls_enable_sync', 1);
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="wpls_api_endpoint">API Endpoint URL</label></th>
                        <td>
                            <input type="text" id="wpls_api_endpoint" name="wpls_api_endpoint" 
                                   value="<?php echo esc_attr($endpoint); ?>" class="regular-text" />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="wpls_enable_sync">Enable Sync</label></th>
                        <td>
                            <input type="checkbox" id="wpls_enable_sync" name="wpls_enable_sync" value="1" <?php checked($enabled, 1); ?> />
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public static function render_status_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'wp-lead-sync'));
        }

        $leads = get_posts([
            'post_type' => 'lead_submission',
            'posts_per_page' => 50,
            'post_status' => 'any',
            'orderby' => 'date',
            'order' => 'DESC',
        ]);
        ?>
        <div class="wrap">
            <h1><?php _e('Lead Sync Status', 'wp-lead-sync'); ?></h1>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php _e('Date', 'wp-lead-sync'); ?></th>
                        <th><?php _e('Name', 'wp-lead-sync'); ?></th>
                        <th><?php _e('Message', 'wp-lead-sync'); ?></th>
                        <th><?php _e('Sync Status', 'wp-lead-sync'); ?></th>
                        <th><?php _e('Actions', 'wp-lead-sync'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($leads)) : ?>
                    <tr><td colspan="5"><?php _e('No leads found', 'wp-lead-sync'); ?></td></tr>
                <?php else : ?>
                    <?php foreach ($leads as $lead) : 
                        $message = get_post_meta($lead->ID, 'wpls_message', true);
                        $status  = get_post_meta($lead->ID, 'wpls_sync_status', true) ?: 'pending';
                    ?>
                        <tr>
                            <td><?php echo esc_html(get_the_date('', $lead)); ?></td>
                            <td><?php echo esc_html($lead->post_title); ?></td>
                            <td><?php echo esc_html(mb_strimwidth($message, 0, 120, '...')); ?></td>
                            <td><?php echo esc_html(ucfirst($status)); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=wpls-view-lead&lead_id=' . $lead->ID)); ?>">
                                    <?php _e('View', 'wp-lead-sync'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public static function render_view_lead_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'wp-lead-sync'));
        }

        $lead_id = isset($_GET['lead_id']) ? absint($_GET['lead_id']) : 0;
        $lead = get_post($lead_id);

        if (!$lead || $lead->post_type !== 'lead_submission') {
            echo '<div class="notice notice-error"><p>' . __('Invalid lead', 'wp-lead-sync') . '</p></div>';
            return;
        }

        $email = get_post_meta($lead_id, 'wpls_email', true);
        $message = get_post_meta($lead_id, 'wpls_message', true);
        $status = get_post_meta($lead_id, 'wpls_sync_status', true) ?: 'pending';
        ?>
        <div class="wrap">
            <h1><?php echo esc_html($lead->post_title); ?></h1>
            <table class="form-table">
                <tr><th><?php _e('Email', 'wp-lead-sync'); ?></th><td><?php echo esc_html($email); ?></td></tr>
                <tr><th><?php _e('Message', 'wp-lead-sync'); ?></th><td><?php echo esc_html($message); ?></td></tr>
                <tr><th><?php _e('Sync Status', 'wp-lead-sync'); ?></th><td><?php echo esc_html(ucfirst($status)); ?></td></tr>
            </table>
            <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=wpls-status')); ?>"><?php _e('Back', 'wp-lead-sync'); ?></a></p>
        </div>
        <?php
    }

    public static function disable_editing() {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'lead_submission') {
            return;
        }
        ?>
        <style>
            #titlewrap #title { background:#f7f7f7; pointer-events:none; }
            .edit-php .row-actions .edit, .edit-php .row-actions .inline { display:none; }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', function(){
            var title = document.getElementById('title');
            if (title) title.readOnly = true;
        });
        </script>
        <?php
    }

    public static function modify_row_actions($actions, $post) {
        if ($post->post_type !== 'lead_submission') {
            return $actions;
        }

        unset($actions['edit']);
        unset($actions['inline hide-if-no-js']);
        unset($actions['view']);

        $actions['wpls_view'] = '<a href="' . esc_url(admin_url('admin.php?page=wpls-view-lead&lead_id=' . $post->ID)) . '">' . __('View', 'wp-lead-sync') . '</a>';

        return $actions;
    }
}