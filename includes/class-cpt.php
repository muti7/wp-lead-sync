<?php

namespace WPLS;

if (!defined('ABSPATH')) {
    exit;
}

class CPT
{

    public static function init()
    {
        add_action('init', [__CLASS__, 'register_cpt']);
    }

    public static function register_cpt()
    {

        $labels = [
            'name' => __('Leads', 'wp-lead-sync'),
            'singular_name' => __('Lead', 'wp-lead-sync'),
            'menu_name' => __('Leads', 'wp-lead-sync'),
            'add_new' => __('Add New', 'wp-lead-sync'),
            'add_new_item' => __('Add New Lead', 'wp-lead-sync'),
            'edit_item' => __('Edit Lead', 'wp-lead-sync'),
            'new_item' => __('New Lead', 'wp-lead-sync'),
            'view_item' => __('View Lead', 'wp-lead-sync'),
            'search_items' => __('Search Leads', 'wp-lead-sync'),
            'not_found' => __('No leads found', 'wp-lead-sync'),
        ];

        $args = [
            'labels' => $labels,
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-email',
            'supports' => ['title'],
            'has_archive' => false,
            'rewrite' => false,
            'show_in_rest' => false,
            'capabilities' => [
                'create_posts' => 'do_not_allow',
            ],
            'map_meta_cap' => true,
        ];

        register_post_type('lead_submission', $args);
    }
}