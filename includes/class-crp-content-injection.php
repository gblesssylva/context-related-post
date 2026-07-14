<?php

if (!defined('ABSPATH')) {
	exit;
}

class CRP_Content_Injection {
	private const END_HOOK_DEFINITIONS = [
		'the_content' => [
			'type' => 'filter',
			'label' => 'WordPress: the_content filter',
			'context' => 'Appends directly to the filtered post content output on singular views.',
			'priority' => 20,
			'args' => 1,
		],
		'render_block' => [
			'type' => 'filter',
			'label' => 'WordPress: render_block filter',
			'context' => 'Appends after the core/post-content block in block-theme or block-template rendering.',
			'priority' => 20,
			'args' => 2,
		],
		'csco_entry_content_after' => [
			'type' => 'action',
			'label' => 'Newsreader: csco_entry_content_after',
			'context' => 'Runs immediately after .entry-content inside template-parts/content-singular.php.',
			'priority' => 25,
			'args' => 0,
		],
		'csco_post_content_after' => [
			'type' => 'action',
			'label' => 'Newsreader: csco_post_content_after',
			'context' => 'Runs from csco_singular_post_type_after() for post content after-hooks in inc/partials.php.',
			'priority' => 10,
			'args' => 0,
		],
		'csco_post_after' => [
			'type' => 'action',
			'label' => 'Newsreader: csco_post_after',
			'context' => 'Runs after template-parts/content-singular.php in single.php.',
			'priority' => 10,
			'args' => 0,
		],
		'csco_main_after' => [
			'type' => 'action',
			'label' => 'Newsreader: csco_main_after',
			'context' => 'Runs after the single-post loop area in single.php.',
			'priority' => 35,
			'args' => 0,
		],
	];

	private static array $rendered_end_hooks = [];
	private static array $end_markup_cache = [];

	public static function init(): void {
		add_filter('the_content', [self::class, 'filter_content'], 20);
		add_filter('render_block', [self::class, 'filter_render_block'], 20, 2);

		foreach (self::get_theme_action_hook_definitions() as $hook => $definition) {
			add_action(
				$hook,
				[self::class, 'render_end_from_action_hook'],
				absint($definition['priority'] ?? 10),
				absint($definition['args'] ?? 0)
			);
		}
	}

	public static function get_end_hook_definitions(): array {
		return self::END_HOOK_DEFINITIONS;
	}

	public static function get_theme_action_hook_definitions(): array {
		return array_filter(
			self::END_HOOK_DEFINITIONS,
			static fn($definition) => (($definition['type'] ?? '') === 'action')
		);
	}

	public static function reset_runtime_state(): void {
		self::$rendered_end_hooks = [];
		self::$end_markup_cache = [];
	}

	public static function filter_content(string $content): string {
		if (!self::should_inject()) {
			return $content;
		}

		$post_id = get_the_ID();
		if ($post_id <= 0) {
			return $content;
		}

		$settings = CRP_Settings::get();
		return self::inject_modules($content, $post_id, $settings);
	}

	public static function inject_modules(string $content, int $post_id, array $settings): string {
		$content = self::inject_inline_modules($content, $post_id, $settings);

		if (self::is_end_hook_selected('the_content', $settings)) {
			$end_markup = self::get_end_markup($post_id, $settings);
			if ($end_markup !== '' && self::mark_end_rendered('the_content', $post_id)) {
				$content .= $end_markup;
			}
		}

		return $content;
	}

	public static function filter_render_block(string $block_content, array $block): string {
		if (!self::should_inject_for_non_content_hook()) {
			return $block_content;
		}

		$settings = CRP_Settings::get();
		if (!self::is_end_hook_selected('render_block', $settings)) {
			return $block_content;
		}

		$block_name = (string) ($block['blockName'] ?? '');
		if ($block_name !== 'core/post-content') {
			return $block_content;
		}

		$post_id = get_the_ID();
		if ($post_id <= 0) {
			return $block_content;
		}

		$end_markup = self::get_end_markup($post_id, $settings);
		if ($end_markup === '' || !self::mark_end_rendered('render_block', $post_id)) {
			return $block_content;
		}

		return $block_content . $end_markup;
	}

	public static function render_end_from_action_hook(): void {
		$hook = current_filter();
		if (!is_string($hook) || $hook === '') {
			return;
		}

		if (!self::should_inject_for_non_content_hook()) {
			return;
		}

		$settings = CRP_Settings::get();
		if (!self::is_end_hook_selected($hook, $settings)) {
			return;
		}

		$post_id = get_the_ID();
		if ($post_id <= 0) {
			return;
		}

		$end_markup = self::get_end_markup($post_id, $settings);
		if ($end_markup === '' || !self::mark_end_rendered($hook, $post_id)) {
			return;
		}

		echo $end_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function should_inject(): bool {
		if (is_admin() || is_feed()) {
			return false;
		}

		if (!is_singular()) {
			return false;
		}

		if (!in_the_loop() || !is_main_query()) {
			return false;
		}

		return self::is_supported_post_type();
	}

	private static function should_inject_for_non_content_hook(): bool {
		if (is_admin() || is_feed()) {
			return false;
		}

		if (!is_singular()) {
			return false;
		}

		return self::is_supported_post_type();
	}

	private static function is_supported_post_type(): bool {
		$post_id = get_the_ID();
		if ($post_id <= 0) {
			return false;
		}

		$post_type = get_post_type($post_id);
		$settings = CRP_Settings::get();
		$enabled_post_types = is_array($settings['enabled_post_types'] ?? null) ? $settings['enabled_post_types'] : ['post'];

		return in_array((string) $post_type, array_map('strval', $enabled_post_types), true);
	}

	private static function inject_inline_modules(string $content, int $post_id, array $settings): string {
		if (empty($settings['feature_enable_inline'])) {
			return $content;
		}

		$inline_interval = max(1, absint($settings['display_inline_insertion_paragraph'] ?? 3));
		$inline_variant = (string) ($settings['display_inline_variant'] ?? 'a');
		$inline_markups = self::build_inline_markups($content, $post_id, $settings, $inline_variant, $inline_interval);

		if ($inline_markups === []) {
			return $content;
		}

		return self::insert_inline_markup($content, $inline_markups, $inline_interval);
	}

	private static function get_end_markup(int $post_id, array $settings): string {
		if (empty($settings['feature_enable_end'])) {
			return '';
		}

		$cache_key = $post_id . '|' . md5(wp_json_encode([
			'count' => absint($settings['display_end_count'] ?? 0),
			'heading' => (string) ($settings['display_end_heading'] ?? ''),
			'layout' => (string) ($settings['display_end_layout'] ?? ''),
			'grid_cols' => absint($settings['display_end_grid_columns'] ?? 0),
			'show_excerpt' => !empty($settings['visibility_show_excerpt']),
			'show_meta' => !empty($settings['visibility_show_meta']),
			'show_thumbnail' => !empty($settings['visibility_show_thumbnail']),
			'excerpt_word_count' => absint($settings['excerpt_word_count'] ?? 0),
		]));

		if (array_key_exists($cache_key, self::$end_markup_cache)) {
			return self::$end_markup_cache[$cache_key];
		}

		self::$end_markup_cache[$cache_key] = CRP_Render::render_end_module(
			$post_id,
			absint($settings['display_end_count'] ?? 0),
			(string) ($settings['display_end_heading'] ?? '')
		);

		return self::$end_markup_cache[$cache_key];
	}

	private static function is_end_hook_selected(string $hook, array $settings): bool {
		$targets = $settings['display_end_hook_targets'] ?? ['the_content'];
		if (!is_array($targets)) {
			$targets = [$targets];
		}

		return in_array($hook, array_map('strval', $targets), true);
	}

	private static function mark_end_rendered(string $hook, int $post_id): bool {
		$key = $hook . '|' . $post_id;
		if (isset(self::$rendered_end_hooks[$key])) {
			return false;
		}

		self::$rendered_end_hooks[$key] = true;
		return true;
	}

	public static function insert_inline_markup(string $content, string|array $inline_markup, int $paragraph_index): string {
		$inline_markups = is_array($inline_markup) ? array_values(array_filter(array_map('strval', $inline_markup), static fn($v) => $v !== '')) : [$inline_markup];
		if ($inline_markups === []) {
			return $content;
		}

		$paragraph_index = max(1, $paragraph_index);
		$target_paragraphs = self::calculate_insertion_points(self::count_paragraphs($content), $paragraph_index, count($inline_markups));
		if ($target_paragraphs === []) {
			return $content . implode('', $inline_markups);
		}

		$block_result = self::insert_after_paragraph_blocks($content, $inline_markups, $target_paragraphs);
		if ($block_result['inserted']) {
			return $block_result['content'];
		}

		$paragraph_result = self::insert_after_paragraphs($content, $inline_markups, $target_paragraphs);
		if ($paragraph_result['inserted']) {
			return $paragraph_result['content'];
		}

		return $content . implode('', $inline_markups);
	}

	private static function insert_after_paragraphs(string $content, array $inline_markups, array $target_paragraphs): array {
		if (!str_contains($content, '</p>')) {
			return [
				'inserted' => false,
				'content' => $content,
			];
		}

		$segments = preg_split('/(<\/p>)/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
		if (!is_array($segments) || $segments === []) {
			return [
				'inserted' => false,
				'content' => $content,
			];
		}

		$rebuilt = '';
		$paragraphs_seen = 0;
		$insertions = array_combine($target_paragraphs, $inline_markups);
		$insertions = is_array($insertions) ? $insertions : [];
		$inserted_count = 0;

		for ($i = 0, $count = count($segments); $i < $count; $i++) {
			$rebuilt .= $segments[$i];

			if (isset($segments[$i + 1]) && strtolower($segments[$i + 1]) === '</p>') {
				$rebuilt .= $segments[$i + 1];
				$paragraphs_seen++;

				if (isset($insertions[$paragraphs_seen])) {
					$rebuilt .= $insertions[$paragraphs_seen];
					$inserted_count++;
				}
				$i++;
			}
		}

		if ($inserted_count < count($inline_markups)) {
			$rebuilt .= implode('', array_slice($inline_markups, $inserted_count));
		}

		return [
			'inserted' => true,
			'content' => $rebuilt,
		];
	}

	private static function insert_after_paragraph_blocks(string $content, array $inline_markups, array $target_paragraphs): array {
		if (!str_contains($content, '<!-- /wp:paragraph -->')) {
			return [
				'inserted' => false,
				'content' => $content,
			];
		}

		$parts = explode('<!-- /wp:paragraph -->', $content);
		$paragraph_blocks = count($parts) - 1;

		if ($paragraph_blocks <= 0) {
			return [
				'inserted' => false,
				'content' => $content,
			];
		}

		$rebuilt = '';
		$insertions = array_combine($target_paragraphs, $inline_markups);
		$insertions = is_array($insertions) ? $insertions : [];
		$inserted_count = 0;

		for ($i = 0; $i < $paragraph_blocks; $i++) {
			$rebuilt .= $parts[$i] . '<!-- /wp:paragraph -->';
			if (isset($insertions[$i + 1])) {
				$rebuilt .= $insertions[$i + 1];
				$inserted_count++;
			}
		}

		$rebuilt .= $parts[$paragraph_blocks];
		if ($inserted_count < count($inline_markups)) {
			$rebuilt .= implode('', array_slice($inline_markups, $inserted_count));
		}

		return [
			'inserted' => true,
			'content' => $rebuilt,
		];
	}

	private static function count_paragraphs(string $content): int {
		if (str_contains($content, '<!-- /wp:paragraph -->')) {
			return max(0, count(explode('<!-- /wp:paragraph -->', $content)) - 1);
		}

		if (!str_contains($content, '</p>')) {
			return 0;
		}

		preg_match_all('/<\/p>/i', $content, $matches);
		return count($matches[0]);
	}

	private static function calculate_insertion_points(int $paragraph_count, int $interval, int $max_blocks): array {
		$paragraph_count = max(0, $paragraph_count);
		$interval = max(1, $interval);
		$max_blocks = max(1, $max_blocks);

		if ($paragraph_count === 0) {
			return [];
		}

		$points = [];
		for ($paragraph = $interval; $paragraph <= $paragraph_count && count($points) < $max_blocks; $paragraph += $interval) {
			$points[] = $paragraph;
		}

		if ($points === []) {
			$points[] = $paragraph_count;
		}

		return $points;
	}

	private static function build_inline_markups(string $content, int $post_id, array $settings, string $variant, int $interval): array {
		$paragraph_count = self::count_paragraphs($content);
		if ($paragraph_count <= 0) {
			return [];
		}

		$item_count = CRP_Render::get_inline_item_count($variant, $settings);
		$insertion_points = self::calculate_insertion_points($paragraph_count, $interval, PHP_INT_MAX);
		$block_count = count($insertion_points);
		if ($block_count <= 0) {
			return [];
		}

		$pool_items = CRP_Render::get_inline_pool_items($post_id, $variant, $item_count * $block_count, $settings);
		if ($pool_items === []) {
			return [];
		}

		$item_blocks = self::build_item_blocks($pool_items, $item_count, $block_count);
		if ($item_blocks === []) {
			return [];
		}

		$markups = [];
		foreach ($item_blocks as $items) {
			$markup = CRP_Render::render_inline_items($variant, $items);
			if ($markup !== '') {
				$markups[] = $markup;
			}
		}

		return $markups;
	}

	private static function build_item_blocks(array $pool_items, int $item_count, int $block_count): array {
		$pool_items = array_values($pool_items);
		$pool_count = count($pool_items);
		if ($pool_count === 0 || $item_count <= 0 || $block_count <= 0) {
			return [];
		}

		$blocks = [];
		$cursor = 0;
		$previous_last_id = 0;

		for ($block_index = 0; $block_index < $block_count; $block_index++) {
			$block = [];
			$used_ids = [];
			$attempts = 0;
			$max_attempts = max($pool_count * 4, 8);

			while (count($block) < $item_count && $attempts < $max_attempts) {
				$candidate = $pool_items[$cursor % $pool_count];
				$cursor++;
				$attempts++;
				$candidate_id = absint($candidate['id'] ?? 0);
				if ($candidate_id <= 0) {
					continue;
				}

				if ($block === [] && $previous_last_id > 0 && $candidate_id === $previous_last_id && $pool_count > 1) {
					continue;
				}

				if (isset($used_ids[$candidate_id])) {
					if ($pool_count > count($used_ids)) {
						continue;
					}
					break;
				}

				$block[] = $candidate;
				$used_ids[$candidate_id] = true;
			}

			if ($block === []) {
				break;
			}

			$last_item = end($block);
			$previous_last_id = is_array($last_item) ? absint($last_item['id'] ?? 0) : 0;
			$blocks[] = $block;
		}

		return $blocks;
	}
}
