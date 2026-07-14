<?php

if (!defined('ABSPATH')) {
	exit;
}

class CRP_Plugin {
	public function init(): void {
		add_action('admin_menu', [$this, 'register_admin_menu']);
		add_action('admin_init', [$this, 'register_settings']);
		add_action('admin_post_crp_reset_settings', [$this, 'handle_reset_settings']);
		add_action('admin_enqueue_scripts', [CRP_Settings_Page::class, 'enqueue_assets']);
		add_action('rest_api_init', [$this, 'register_rest_routes']);
		add_filter('excerpt_length', [CRP_Settings::class, 'filter_excerpt_length'], 99);
		add_filter('get_the_excerpt', [CRP_Settings::class, 'filter_excerpt_text'], 99, 2);
		CRP_Related_Query::init();
		CRP_Render::init();
		CRP_Content_Injection::init();
	}

	public function register_admin_menu(): void {
		CRP_Settings_Page::register_menu();
	}

	public function register_settings(): void {
		CRP_Settings::register();
		CRP_Settings_Page::register_fields();
	}

	public function handle_reset_settings(): void {
		CRP_Settings_Page::handle_reset();
	}

	public function register_rest_routes(): void {
		CRP_REST_Settings::register_routes();
	}
}
