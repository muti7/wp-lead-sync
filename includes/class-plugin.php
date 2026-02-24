<?php

namespace WPLS;

if (!defined('ABSPATH')) {
    exit;
}

class Plugin {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    private function includes() {
        require_once WPLS_PLUGIN_DIR . 'includes/class-cpt.php';
        require_once WPLS_PLUGIN_DIR . 'includes/class-form.php';
        require_once WPLS_PLUGIN_DIR . 'includes/class-api.php';
        require_once WPLS_PLUGIN_DIR . 'includes/class-admin.php';
    }

    private function init_hooks() {
        CPT::init();
        Form::init();
        Admin::init();
    }
}