<?php

if (!defined('ABSPATH')) {
	exit;
}

class CRP_REST_Settings {
	private const NAMESPACE = 'crp/v1';

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/settings',
			[
				[
					'methods' => WP_REST_Server::READABLE,
					'callback' => [self::class, 'get_settings'],
					'permission_callback' => [self::class, 'can_manage'],
				],
				[
					'methods' => WP_REST_Server::EDITABLE,
					'callback' => [self::class, 'update_settings'],
					'permission_callback' => [self::class, 'can_manage'],
				],
			]
		);
	}

	public static function can_manage(): bool {
		return current_user_can('manage_options');
	}

	public static function get_settings(WP_REST_Request $request): WP_REST_Response {
		$settings = CRP_Settings::get();
		$settings['integration_api_key'] = $settings['integration_api_key'] !== '' ? '***' : '';
		$settings['integration_api_secret'] = $settings['integration_api_secret'] !== '' ? '***' : '';

		return new WP_REST_Response(
			[
				'settings' => $settings,
			],
			200
		);
	}

	public static function update_settings(WP_REST_Request $request): WP_REST_Response {
		$params = $request->get_json_params();
		$params = is_array($params) ? $params : [];

		$new_settings = $params['settings'] ?? $params;
		if (!is_array($new_settings)) {
			return new WP_REST_Response(
				[
					'error' => 'Invalid settings payload.',
				],
				400
			);
		}

		$updated = CRP_Settings::update($new_settings);
		if (!$updated) {
			return new WP_REST_Response(
				[
					'error' => 'Settings update failed.',
				],
				403
			);
		}

		$settings = CRP_Settings::get();
		$settings['integration_api_key'] = $settings['integration_api_key'] !== '' ? '***' : '';
		$settings['integration_api_secret'] = $settings['integration_api_secret'] !== '' ? '***' : '';

		return new WP_REST_Response(
			[
				'settings' => $settings,
			],
			200
		);
	}
}

