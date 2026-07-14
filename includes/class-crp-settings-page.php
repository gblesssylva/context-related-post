<?php

if (!defined('ABSPATH')) {
	exit;
}

class CRP_Settings_Page {
	private const MENU_SLUG = 'context-related-post';
	private const PAGE_GENERAL = 'context-related-post-general';
	private const PAGE_DISPLAY = 'context-related-post-display';
	private const PAGE_RELEVANCE = 'context-related-post-relevance';
	private const PAGE_VIDEO = 'context-related-post-video';
	private const PAGE_INTEGRATION = 'context-related-post-integration';
	private const PAGE_NOTIFICATIONS = 'context-related-post-notifications';

	public static function register_menu(): void {
		add_menu_page(
			'Contextual Related Posts',
			'Contextual Related Posts',
			'manage_options',
			self::MENU_SLUG,
			[self::class, 'render_overview'],
			'dashicons-admin-links',
			58
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Overview',
			'Overview',
			'manage_options',
			self::MENU_SLUG,
			[self::class, 'render_overview']
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Settings: General',
			'Settings: General',
			'manage_options',
			self::PAGE_GENERAL,
			[self::class, 'render_general']
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Settings: Display',
			'Settings: Display',
			'manage_options',
			self::PAGE_DISPLAY,
			[self::class, 'render_display']
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Settings: Relevance',
			'Settings: Relevance',
			'manage_options',
			self::PAGE_RELEVANCE,
			[self::class, 'render_relevance']
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Settings: Video',
			'Settings: Video',
			'manage_options',
			self::PAGE_VIDEO,
			[self::class, 'render_video']
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Settings: Integrations',
			'Settings: Integrations',
			'manage_options',
			self::PAGE_INTEGRATION,
			[self::class, 'render_integration']
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Settings: Notifications',
			'Settings: Notifications',
			'manage_options',
			self::PAGE_NOTIFICATIONS,
			[self::class, 'render_notifications']
		);
	}

	public static function register_fields(): void {
		self::register_general_fields();
		self::register_display_fields();
		self::register_relevance_fields();
		self::register_video_fields();
		self::register_integration_fields();
		self::register_notifications_fields();
	}

	public static function enqueue_assets(string $_hook_suffix): void {
		$page = $_GET['page'] ?? '';
		if (!is_string($page) || ($page !== self::MENU_SLUG && !str_starts_with($page, self::MENU_SLUG . '-'))) {
			return;
		}

		wp_enqueue_style('crp-admin', CRP_URL . 'assets/css/admin.css', [], CRP_VERSION);
	}

	private static function register_general_fields(): void {
		add_settings_section(
			'crp_section_features',
			'Feature Toggles',
			'__return_false',
			self::PAGE_GENERAL
		);

		add_settings_field(
			'crp_feature_enable_inline',
			'Enable Inline Related Posts',
			[self::class, 'field_checkbox'],
			self::PAGE_GENERAL,
			'crp_section_features',
			[
				'key' => 'feature_enable_inline',
				'label' => 'Enable inline modules within post content.',
			]
		);

		add_settings_field(
			'crp_feature_enable_end',
			'Enable End-of-Post Related Posts',
			[self::class, 'field_checkbox'],
			self::PAGE_GENERAL,
			'crp_section_features',
			[
				'key' => 'feature_enable_end',
				'label' => 'Enable the related module appended after full post content.',
			]
		);

		add_settings_section(
			'crp_section_post_types',
			'Post Types',
			'__return_false',
			self::PAGE_GENERAL
		);

		add_settings_field(
			'crp_enabled_post_types',
			'Enabled Post Types',
			[self::class, 'field_post_types'],
			self::PAGE_GENERAL,
			'crp_section_post_types',
			[
				'key' => 'enabled_post_types',
				'description' => 'Select which post types show related modules.',
			]
		);
	}

	private static function register_display_fields(): void {
		add_settings_section(
			'crp_section_display_inline',
			'Inline Display',
			'__return_false',
			self::PAGE_DISPLAY
		);

		add_settings_field(
			'crp_display_inline_variant',
			'Inline Display Variant',
			[self::class, 'field_select'],
			self::PAGE_DISPLAY,
			'crp_section_display_inline',
			[
				'key' => 'display_inline_variant',
				'options' => [
					'a' => 'Inline A (2-up minimal headlines)',
					'b' => 'Inline B (RELATED label + 3-up headlines)',
				],
			]
		);

		add_settings_field(
			'crp_display_inline_insertion_paragraph',
			'Inline Insertion Interval',
			[self::class, 'field_number'],
			self::PAGE_DISPLAY,
			'crp_section_display_inline',
			[
				'key' => 'display_inline_insertion_paragraph',
				'min' => 1,
				'max' => 50,
				'step' => 1,
				'description' => 'Insert an inline related block after every X paragraphs in the main content flow.',
			]
		);

		add_settings_field(
			'crp_display_inline_a_count',
			'Inline A Item Count',
			[self::class, 'field_number'],
			self::PAGE_DISPLAY,
			'crp_section_display_inline',
			[
				'key' => 'display_inline_a_count',
				'min' => 1,
				'max' => 10,
				'step' => 1,
			]
		);

		add_settings_field(
			'crp_display_inline_b_count',
			'Inline B Item Count',
			[self::class, 'field_number'],
			self::PAGE_DISPLAY,
			'crp_section_display_inline',
			[
				'key' => 'display_inline_b_count',
				'min' => 1,
				'max' => 10,
				'step' => 1,
			]
		);

		add_settings_section(
			'crp_section_display_end',
			'End-of-Post Display',
			'__return_false',
			self::PAGE_DISPLAY
		);

		add_settings_field(
			'crp_display_end_heading',
			'End-of-Post Heading Text',
			[self::class, 'field_text'],
			self::PAGE_DISPLAY,
			'crp_section_display_end',
			[
				'key' => 'display_end_heading',
				'description' => 'Displayed above the end-of-post related list.',
			]
		);

		add_settings_field(
			'crp_display_end_hook_targets',
			'End-of-Post Hook Locations',
			[self::class, 'field_multiselect'],
			self::PAGE_DISPLAY,
			'crp_section_display_end',
			[
				'key' => 'display_end_hook_targets',
				'options' => self::get_end_hook_options(),
				'option_descriptions' => self::get_end_hook_descriptions(),
				'description' => 'Choose one or more locations where the End-of-Post module should render. Use Ctrl/Cmd to select multiple options. The default is the WordPress the_content filter.',
				'size' => 8,
			]
		);

		add_settings_field(
			'crp_display_end_count',
			'End-of-Post Item Count',
			[self::class, 'field_number'],
			self::PAGE_DISPLAY,
			'crp_section_display_end',
			[
				'key' => 'display_end_count',
				'min' => 1,
				'max' => 10,
				'step' => 1,
			]
		);

		add_settings_field(
			'crp_display_end_layout',
			'End-of-Post Layout',
			[self::class, 'field_select'],
			self::PAGE_DISPLAY,
			'crp_section_display_end',
			[
				'key' => 'display_end_layout',
				'options' => [
					'default' => 'Default (minimal)',
					'left' => 'Thumbnail Left',
					'grid' => 'Grid Cards',
				],
			]
		);

		add_settings_field(
			'crp_display_end_grid_columns',
			'Grid Columns Per Row',
			[self::class, 'field_select'],
			self::PAGE_DISPLAY,
			'crp_section_display_end',
			[
				'key' => 'display_end_grid_columns',
				'options' => [
					'2' => '2 columns',
					'3' => '3 columns',
					'4' => '4 columns',
					'5' => '5 columns',
					'6' => '6 columns',
				],
			]
		);

		add_settings_field(
			'crp_excerpt_word_count',
			'Excerpt Word Count',
			[self::class, 'field_number'],
			self::PAGE_DISPLAY,
			'crp_section_display_end',
			[
				'key' => 'excerpt_word_count',
				'min' => 5,
				'max' => 80,
				'step' => 1,
				'description' => 'Controls the word count used for generated excerpts and the global excerpt length on the frontend.',
			]
		);

		add_settings_section(
			'crp_section_visibility',
			'Component Visibility',
			'__return_false',
			self::PAGE_DISPLAY
		);

		add_settings_field(
			'crp_visibility_show_thumbnail',
			'Show Thumbnails',
			[self::class, 'field_checkbox'],
			self::PAGE_DISPLAY,
			'crp_section_visibility',
			[
				'key' => 'visibility_show_thumbnail',
				'label' => 'Display thumbnails where applicable.',
			]
		);

		add_settings_field(
			'crp_visibility_show_meta',
			'Show Post Metadata',
			[self::class, 'field_checkbox'],
			self::PAGE_DISPLAY,
			'crp_section_visibility',
			[
				'key' => 'visibility_show_meta',
				'label' => 'Display post metadata (time/author) where applicable.',
			]
		);

		add_settings_field(
			'crp_visibility_show_excerpt',
			'Show Excerpts',
			[self::class, 'field_checkbox'],
			self::PAGE_DISPLAY,
			'crp_section_visibility',
			[
				'key' => 'visibility_show_excerpt',
				'label' => 'Display excerpts where applicable.',
			]
		);
	}

	private static function register_relevance_fields(): void {
		add_settings_section(
			'crp_section_relevance',
			'Relevance + Exclusions',
			'__return_false',
			self::PAGE_RELEVANCE
		);

		add_settings_field(
			'crp_relevance_sources',
			'Relevance Sources',
			[self::class, 'field_multicheck'],
			self::PAGE_RELEVANCE,
			'crp_section_relevance',
			[
				'key' => 'relevance_sources',
				'options' => [
					'categories' => 'Categories',
					'tags' => 'Tags',
				],
				'description' => 'Select which taxonomies are used to determine related posts. When both are enabled, categories are used first, then tags, then fallback to recent posts.',
			]
		);

		add_settings_field(
			'crp_exclude_category_ids',
			'Exclude Categories (IDs)',
			[self::class, 'field_text'],
			self::PAGE_RELEVANCE,
			'crp_section_relevance',
			[
				'key' => 'exclude_category_ids',
				'description' => 'Comma-separated category IDs to exclude.',
				'transform' => 'csv_ints',
			]
		);

		add_settings_field(
			'crp_exclude_tag_ids',
			'Exclude Tags (IDs)',
			[self::class, 'field_text'],
			self::PAGE_RELEVANCE,
			'crp_section_relevance',
			[
				'key' => 'exclude_tag_ids',
				'description' => 'Comma-separated tag IDs to exclude.',
				'transform' => 'csv_ints',
			]
		);
	}

	private static function register_video_fields(): void {
		add_settings_section(
			'crp_section_video',
			'Video Indicator Rules',
			'__return_false',
			self::PAGE_VIDEO
		);

		add_settings_field(
			'crp_video_detection_mode',
			'Video Detection Mode',
			[self::class, 'field_select'],
			self::PAGE_VIDEO,
			'crp_section_video',
			[
				'key' => 'video_detection_mode',
				'options' => [
					'post_format' => 'Post format: video',
					'meta_key' => 'Post meta flag',
					'category' => 'Category membership',
				],
			]
		);

		add_settings_field(
			'crp_video_meta_key',
			'Video Meta Key',
			[self::class, 'field_text'],
			self::PAGE_VIDEO,
			'crp_section_video',
			[
				'key' => 'video_meta_key',
				'description' => 'Used when Video Detection Mode is set to Post meta flag.',
			]
		);

		add_settings_field(
			'crp_video_category_id',
			'Video Category ID',
			[self::class, 'field_number'],
			self::PAGE_VIDEO,
			'crp_section_video',
			[
				'key' => 'video_category_id',
				'min' => 0,
				'max' => 999999,
				'step' => 1,
				'description' => 'Used when Video Detection Mode is set to Category membership.',
			]
		);

	}

	private static function register_integration_fields(): void {
		add_settings_section(
			'crp_section_integration',
			'Integration Credentials',
			'__return_false',
			self::PAGE_INTEGRATION
		);

		add_settings_field(
			'crp_integration_api_key',
			'API Key',
			[self::class, 'field_password'],
			self::PAGE_INTEGRATION,
			'crp_section_integration',
			[
				'key' => 'integration_api_key',
				'description' => 'Leave blank to keep the existing value.',
			]
		);

		add_settings_field(
			'crp_integration_api_secret',
			'API Secret',
			[self::class, 'field_password'],
			self::PAGE_INTEGRATION,
			'crp_section_integration',
			[
				'key' => 'integration_api_secret',
				'description' => 'Leave blank to keep the existing value.',
			]
		);
	}

	private static function register_notifications_fields(): void {
		add_settings_section(
			'crp_section_notifications',
			'Notification Settings',
			'__return_false',
			self::PAGE_NOTIFICATIONS
		);

		add_settings_field(
			'crp_notifications_enabled',
			'Enable Notifications',
			[self::class, 'field_checkbox'],
			self::PAGE_NOTIFICATIONS,
			'crp_section_notifications',
			[
				'key' => 'notifications_enabled',
				'label' => 'Enable notifications related to plugin behavior.',
			]
		);

		add_settings_field(
			'crp_notifications_email',
			'Notification Email',
			[self::class, 'field_email'],
			self::PAGE_NOTIFICATIONS,
			'crp_section_notifications',
			[
				'key' => 'notifications_email',
				'description' => 'Email address used for notifications when enabled.',
			]
		);
	}

	public static function render_overview(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'context-related-post'));
		}

		echo '<div class="wrap">';
		self::render_header('Overview');

		echo '<div class="crp-admin-card">';
		echo '<h2>' . esc_html__('Quick Start', 'context-related-post') . '</h2>';
		echo '<p>' . esc_html__('Use settings sub-pages to configure related post modules. Shortcodes can be used for manual placement.', 'context-related-post') . '</p>';
		echo '<p><strong>' . esc_html__('Shortcodes', 'context-related-post') . '</strong></p>';
		echo '<p><code>[crp_inline]</code><br/><code>[crp_end]</code></p>';
		echo '</div>';

		echo '</div>';
	}

	public static function render_general(): void {
		self::render_settings_page(self::PAGE_GENERAL, 'Settings: General', true);
	}

	public static function render_display(): void {
		self::render_settings_page(self::PAGE_DISPLAY, 'Settings: Display', false);
	}

	public static function render_relevance(): void {
		self::render_settings_page(self::PAGE_RELEVANCE, 'Settings: Relevance', false);
	}

	public static function render_video(): void {
		self::render_settings_page(self::PAGE_VIDEO, 'Settings: Video', false);
	}

	public static function render_integration(): void {
		self::render_settings_page(self::PAGE_INTEGRATION, 'Settings: Integrations', false);
	}

	public static function render_notifications(): void {
		self::render_settings_page(self::PAGE_NOTIFICATIONS, 'Settings: Notifications', false);
	}

	private static function render_header(string $subtitle): void {
		echo '<div class="crp-admin-header">';
		echo '<img class="crp-admin-logo" src="' . esc_url(CRP_URL . 'assets/images/crp-logo.svg') . '" alt="' . esc_attr__('Contextual Related Posts', 'context-related-post') . '" />';
		echo '<div>';
		echo '<p class="crp-admin-title">' . esc_html__('Contextual Related Posts', 'context-related-post') . '</p>';
		echo '<p class="crp-admin-subtitle">' . esc_html($subtitle) . '</p>';
		echo '</div>';
		echo '</div>';
	}

	private static function render_settings_page(string $page_slug, string $subtitle, bool $show_reset): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to access this page.', 'context-related-post'));
		}

		echo '<div class="wrap">';
		self::render_header($subtitle);

		$crp_reset = isset($_GET['crp_reset']) ? absint($_GET['crp_reset']) : 0;
		if ($crp_reset === 1) {
			add_settings_error('crp_settings_group', 'crp_reset', __('Settings reset to defaults.', 'context-related-post'), 'updated');
		}

		settings_errors('crp_settings_group');

		echo '<form method="post" action="options.php">';
		settings_fields('crp_settings_group');
		echo '<input type="hidden" name="crp_settings_page" value="' . esc_attr($page_slug) . '" />';
		do_settings_sections($page_slug);
		submit_button(__('Save Changes', 'context-related-post'));
		echo '</form>';

		if ($show_reset) {
			echo '<hr />';
			echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
			echo '<input type="hidden" name="action" value="crp_reset_settings" />';
			wp_nonce_field('crp_reset_settings', 'crp_reset_settings_nonce');
			submit_button(__('Reset to Defaults', 'context-related-post'), 'delete');
			echo '</form>';
		}

		echo '</div>';
	}

	public static function handle_reset(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('You do not have permission to perform this action.', 'context-related-post'));
		}

		$nonce = $_POST['crp_reset_settings_nonce'] ?? '';
		if (!is_string($nonce) || !wp_verify_nonce($nonce, 'crp_reset_settings')) {
			wp_die(esc_html__('Invalid request.', 'context-related-post'));
		}

		CRP_Settings::reset();

		$redirect = add_query_arg(
			[
				'page' => self::PAGE_GENERAL,
				'crp_reset' => 1,
			],
			admin_url('admin.php')
		);

		wp_safe_redirect($redirect);
		exit;
	}

	public static function field_checkbox(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$label = (string) ($args['label'] ?? '');
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$checked = !empty($settings[$key]);

		echo '<label for="' . esc_attr($id) . '">';
		echo '<input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . ']" value="1"' . checked(true, $checked, false) . ' />';
		if ($label !== '') {
			echo ' ' . esc_html($label);
		}
		echo '</label>';
	}

	public static function field_text(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$description = (string) ($args['description'] ?? '');
		$transform = (string) ($args['transform'] ?? '');
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$value = $settings[$key] ?? '';
		if ($transform === 'csv_ints' && is_array($value)) {
			$value = implode(',', array_map('absint', $value));
		}

		$desc_id = $id . '_desc';
		$describedby = $description !== '' ? ' aria-describedby="' . esc_attr($desc_id) . '"' : '';
		echo '<input class="regular-text" type="text" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '"' . $describedby . ' />';
		if ($description !== '') {
			echo '<p class="description" id="' . esc_attr($desc_id) . '">' . esc_html($description) . '</p>';
		}
	}

	public static function field_email(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$description = (string) ($args['description'] ?? '');
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$value = (string) ($settings[$key] ?? '');

		$desc_id = $id . '_desc';
		$describedby = $description !== '' ? ' aria-describedby="' . esc_attr($desc_id) . '"' : '';
		echo '<input class="regular-text" type="email" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . ']" value="' . esc_attr($value) . '"' . $describedby . ' />';
		if ($description !== '') {
			echo '<p class="description" id="' . esc_attr($desc_id) . '">' . esc_html($description) . '</p>';
		}
	}

	public static function field_password(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$description = (string) ($args['description'] ?? '');
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$has_value = !empty($settings[$key]);

		$desc_id = $id . '_desc';
		$describedby = ($has_value || $description !== '') ? ' aria-describedby="' . esc_attr($desc_id) . '"' : '';
		echo '<input class="regular-text" type="password" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . ']" value="" autocomplete="new-password"' . $describedby . ' />';
		if ($has_value) {
			echo '<p class="description" id="' . esc_attr($desc_id) . '">' . esc_html__('Value is saved. Leave blank to keep.', 'context-related-post') . '</p>';
		} elseif ($description !== '') {
			echo '<p class="description" id="' . esc_attr($desc_id) . '">' . esc_html($description) . '</p>';
		}
	}

	public static function field_number(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$min = isset($args['min']) ? (int) $args['min'] : null;
		$max = isset($args['max']) ? (int) $args['max'] : null;
		$step = isset($args['step']) ? (int) $args['step'] : 1;
		$description = (string) ($args['description'] ?? '');
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$value = (int) ($settings[$key] ?? 0);

		$attrs = '';
		if ($min !== null) {
			$attrs .= ' min="' . esc_attr((string) $min) . '"';
		}
		if ($max !== null) {
			$attrs .= ' max="' . esc_attr((string) $max) . '"';
		}
		$attrs .= ' step="' . esc_attr((string) $step) . '"';

		$desc_id = $id . '_desc';
		$describedby = $description !== '' ? ' aria-describedby="' . esc_attr($desc_id) . '"' : '';
		echo '<input class="small-text" type="number" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . ']" value="' . esc_attr((string) $value) . '"' . $attrs . $describedby . ' />';
		if ($description !== '') {
			echo '<p class="description" id="' . esc_attr($desc_id) . '">' . esc_html($description) . '</p>';
		}
	}

	public static function field_select(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$options = is_array($args['options'] ?? null) ? $args['options'] : [];
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$value = (string) ($settings[$key] ?? '');

		echo '<select id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . ']">';
		foreach ($options as $opt_value => $opt_label) {
			echo '<option value="' . esc_attr((string) $opt_value) . '"' . selected((string) $opt_value, $value, false) . '>' . esc_html((string) $opt_label) . '</option>';
		}
		echo '</select>';
	}

	public static function field_multicheck(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$options = is_array($args['options'] ?? null) ? $args['options'] : [];
		$description = (string) ($args['description'] ?? '');
		$settings = CRP_Settings::get();
		$values = $settings[$key] ?? [];
		if (!is_array($values)) {
			$values = [];
		}

		foreach ($options as $opt_value => $opt_label) {
			$id = 'crp_' . $key . '_' . sanitize_key((string) $opt_value);
			$checked = in_array((string) $opt_value, array_map('strval', $values), true);
			echo '<label for="' . esc_attr($id) . '" style="display:block; max-width: 420px;">';
			echo '<input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . '][]" value="' . esc_attr((string) $opt_value) . '"' . checked(true, $checked, false) . ' />';
			echo ' ' . esc_html((string) $opt_label);
			echo '</label>';
		}

		if ($description !== '') {
			echo '<p class="description">' . esc_html($description) . '</p>';
		}
	}

	public static function field_multiselect(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$options = is_array($args['options'] ?? null) ? $args['options'] : [];
		$option_descriptions = is_array($args['option_descriptions'] ?? null) ? $args['option_descriptions'] : [];
		$description = (string) ($args['description'] ?? '');
		$size = max(4, absint($args['size'] ?? count($options)));
		$id = 'crp_' . $key;
		$settings = CRP_Settings::get();
		$values = $settings[$key] ?? [];
		if (!is_array($values)) {
			$values = [];
		}
		$values = array_map('strval', $values);

		$desc_id = $id . '_desc';
		$describedby = $description !== '' ? ' aria-describedby="' . esc_attr($desc_id) . '"' : '';

		echo '<select id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . '][]" multiple size="' . esc_attr((string) $size) . '"' . $describedby . ' style="min-width: 360px; max-width: 100%;">';
		foreach ($options as $opt_value => $opt_label) {
			$selected = in_array((string) $opt_value, $values, true);
			echo '<option value="' . esc_attr((string) $opt_value) . '"' . selected(true, $selected, false) . '>' . esc_html((string) $opt_label) . '</option>';
		}
		echo '</select>';

		if ($description !== '') {
			echo '<p class="description" id="' . esc_attr($desc_id) . '">' . esc_html($description) . '</p>';
		}

		if ($option_descriptions !== []) {
			echo '<ul class="description" style="margin-top:8px; max-width: 820px; list-style: disc; padding-left: 18px;">';
			foreach ($option_descriptions as $opt_value => $opt_description) {
				if (!isset($options[$opt_value])) {
					continue;
				}
				echo '<li><strong>' . esc_html((string) $options[$opt_value]) . ':</strong> ' . esc_html((string) $opt_description) . '</li>';
			}
			echo '</ul>';
		}
	}

	private static function get_end_hook_options(): array {
		$options = [];
		foreach (CRP_Content_Injection::get_end_hook_definitions() as $hook => $definition) {
			$options[$hook] = (string) ($definition['label'] ?? $hook);
		}
		return $options;
	}

	private static function get_end_hook_descriptions(): array {
		$descriptions = [];
		foreach (CRP_Content_Injection::get_end_hook_definitions() as $hook => $definition) {
			$parts = [];
			if (!empty($definition['context'])) {
				$parts[] = (string) $definition['context'];
			}
			if (isset($definition['priority'])) {
				$parts[] = 'Plugin priority ' . absint($definition['priority']);
			}
			if (array_key_exists('args', $definition)) {
				$parts[] = 'Args: ' . absint($definition['args']);
			}
			$descriptions[$hook] = implode(' | ', $parts);
		}
		return $descriptions;
	}

	public static function field_post_types(array $args): void {
		$key = (string) ($args['key'] ?? '');
		$description = (string) ($args['description'] ?? '');
		$settings = CRP_Settings::get();
		$values = $settings[$key] ?? [];
		if (!is_array($values)) {
			$values = [];
		}

		$post_types = get_post_types(['public' => true], 'objects');
		foreach ($post_types as $post_type => $obj) {
			$id = 'crp_' . $key . '_' . sanitize_key((string) $post_type);
			$checked = in_array((string) $post_type, array_map('strval', $values), true);
			echo '<label for="' . esc_attr($id) . '" style="display:block; max-width: 420px;">';
			echo '<input type="checkbox" id="' . esc_attr($id) . '" name="' . esc_attr(CRP_OPTION_KEY) . '[' . esc_attr($key) . '][]" value="' . esc_attr((string) $post_type) . '"' . checked(true, $checked, false) . ' />';
			echo ' ' . esc_html($obj->labels->singular_name);
			echo '</label>';
		}

		if ($description !== '') {
			echo '<p class="description">' . esc_html($description) . '</p>';
		}
	}
}
