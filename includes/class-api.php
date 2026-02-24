<?php

namespace WPLS;

if (!defined('ABSPATH')) {
    exit;
}

class API
{

    const ENDPOINT = 'https://jsonplaceholder.typicode.com/posts';

    public static function sync_lead($post_id, $name, $email, $message)
    {

        $enabled = get_option('wpls_enable_sync', 1);
        if (!$enabled) {
            update_post_meta($post_id, 'wpls_sync_status', 'skipped');
            update_post_meta($post_id, 'wpls_api_response', 'Sync disabled in settings.');
            return false;
        }

        $endpoint = get_option('wpls_api_endpoint');

        if (empty($endpoint)) {
            $endpoint = self::ENDPOINT;
        }

        $body = [
            'name' => $name,
            'email' => $email,
            'message' => $message,
        ];

        $response = wp_remote_post($endpoint, [
            'method' => 'POST',
            'headers' => ['Content-Type' => 'application/json'],
            'body' => wp_json_encode($body),
            'timeout' => 15,
        ]);

        if (is_wp_error($response)) {
            update_post_meta($post_id, 'wpls_sync_status', 'failed');
            update_post_meta($post_id, 'wpls_api_response', $response->get_error_message());
            return false;
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($status_code >= 200 && $status_code < 300) {
            update_post_meta($post_id, 'wpls_sync_status', 'success');
        } else {
            update_post_meta($post_id, 'wpls_sync_status', 'failed');
        }

        update_post_meta($post_id, 'wpls_api_response', $response_body);

        return true;
    }
}