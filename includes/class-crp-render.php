<?php

if (!defined('ABSPATH')) {
	exit;
}

class CRP_Render {
	private const STYLE_HANDLE = 'crp-frontend';

	public static function init(): void {
		add_action('wp_enqueue_scripts', [self::class, 'register_assets']);
		add_shortcode('crp_inline', [self::class, 'shortcode_inline']);
		add_shortcode('crp_end', [self::class, 'shortcode_end']);
	}

	public static function register_assets(): void {
		wp_register_style(
			self::STYLE_HANDLE,
			CRP_URL . 'assets/css/context-related-post.css',
			[],
			CRP_VERSION
		);
	}

	public static function shortcode_inline(array $atts = []): string {
		$settings = CRP_Settings::get();
		$atts = shortcode_atts(
			[
				'post_id' => get_the_ID(),
				'variant' => $settings['display_inline_variant'],
				'count' => 0,
			],
			$atts,
			'crp_inline'
		);

		$post_id = absint($atts['post_id']);
		$variant = sanitize_text_field((string) $atts['variant']);
		$count = absint($atts['count']);

		return self::render_inline_module($post_id, $variant, $count);
	}

	public static function get_inline_item_count(string $variant = '', ?array $settings = null): int {
		$settings = is_array($settings) ? $settings : CRP_Settings::get();
		$variant = in_array($variant, ['a', 'b'], true) ? $variant : (string) ($settings['display_inline_variant'] ?? 'a');
		if (!in_array($variant, ['a', 'b'], true)) {
			$variant = 'a';
		}

		$count = $variant === 'b' ? absint($settings['display_inline_b_count'] ?? 3) : absint($settings['display_inline_a_count'] ?? 2);
		return max(1, min(10, $count));
	}

	public static function get_inline_pool_items(int $post_id, string $variant = '', int $count = 0, ?array $settings = null): array {
		$settings = is_array($settings) ? $settings : CRP_Settings::get();
		if ($count <= 0) {
			$count = self::get_inline_item_count($variant, $settings);
		}
		$count = max(1, min(100, $count));

		$related_ids = CRP_Related_Query::get_related_post_ids($post_id, $count);
		return self::map_related_items($related_ids, $settings);
	}

	public static function render_inline_items(string $variant, array $items): string {
		if ($items === []) {
			return '';
		}

		self::ensure_assets_enqueued();
		return $variant === 'b' ? self::render_inline_b($items) : self::render_inline_a($items);
	}

	public static function shortcode_end(array $atts = []): string {
		$settings = CRP_Settings::get();
		$atts = shortcode_atts(
			[
				'post_id' => get_the_ID(),
				'count' => 0,
				'heading' => $settings['display_end_heading'],
			],
			$atts,
			'crp_end'
		);

		$post_id = absint($atts['post_id']);
		$count = absint($atts['count']);
		$heading = sanitize_text_field((string) $atts['heading']);

		return self::render_end_module($post_id, $count, $heading);
	}

	public static function render_inline_module(int $post_id, string $variant = '', int $count = 0): string {
		$settings = CRP_Settings::get();
		if (empty($settings['feature_enable_inline'])) {
			return '';
		}

		$post = get_post($post_id);
		if (!$post) {
			return '';
		}

		$variant = in_array($variant, ['a', 'b'], true) ? $variant : (string) $settings['display_inline_variant'];
		if (!in_array($variant, ['a', 'b'], true)) {
			$variant = 'a';
		}

		if ($count <= 0) {
			$count = self::get_inline_item_count($variant, $settings);
		}
		$count = max(1, min(10, $count));

		$items = self::get_inline_pool_items($post_id, $variant, $count, $settings);

		if ($items === []) {
			return '';
		}

		return self::render_inline_items($variant, $items);
	}

	public static function render_end_module(int $post_id, int $count = 0, string $heading = ''): string {
		$settings = CRP_Settings::get();
		if (empty($settings['feature_enable_end'])) {
			return '';
		}

		$post = get_post($post_id);
		if (!$post) {
			return '';
		}

		if ($count <= 0) {
			$count = absint($settings['display_end_count']);
		}
		$count = max(1, min(10, $count));

		$heading = $heading !== '' ? $heading : (string) $settings['display_end_heading'];
		$related_ids = CRP_Related_Query::get_related_post_ids($post_id, $count);
		$items = self::map_related_items($related_ids, $settings);

		if ($items === []) {
			return '';
		}

		self::ensure_assets_enqueued();

		return self::render_end($items, $heading, $settings);
	}

	private static function ensure_assets_enqueued(): void {
		if (!wp_style_is(self::STYLE_HANDLE, 'registered')) {
			self::register_assets();
		}
		wp_enqueue_style(self::STYLE_HANDLE);
	}

	private static function map_related_items(array $post_ids, array $settings): array {
		$post_ids = array_values(array_unique(array_filter(array_map('absint', $post_ids), static fn($v) => $v > 0)));
		if ($post_ids === []) {
			return [];
		}

		$posts = get_posts(
			[
				'post__in' => $post_ids,
				'orderby' => 'post__in',
				'posts_per_page' => count($post_ids),
				'post_status' => 'publish',
				'post_type' => 'any',
				'no_found_rows' => true,
				'ignore_sticky_posts' => true,
			]
		);

		if (!is_array($posts) || $posts === []) {
			return [];
		}

		$items = [];

		foreach ($posts as $post) {
			if (!is_object($post) || empty($post->ID)) {
				continue;
			}

			$post_id = absint($post->ID);
			$title = get_the_title($post);
			$permalink = get_permalink($post);
			if ($title === '' || !$permalink) {
				continue;
			}

			$relative_time = self::get_relative_time($post);

			$items[] = [
				'id' => $post_id,
				'title' => (string) $title,
				'permalink' => (string) $permalink,
				'is_video' => self::is_video_post($post_id, $settings),
				'relative_time' => $relative_time,
				'meta' => self::get_meta_text($post, $relative_time),
				'excerpt' => self::get_post_excerpt($post, $settings),
				'thumbnail_html' => self::get_thumbnail_html($post_id, $title),
			];
		}

		return $items;
	}

	private static function is_video_post(int $post_id, array $settings): bool {
		$mode = (string) ($settings['video_detection_mode'] ?? 'post_format');

		if ($mode === 'meta_key') {
			$meta_key = (string) ($settings['video_meta_key'] ?? '');
			if ($meta_key === '') {
				return false;
			}

			$value = get_post_meta($post_id, $meta_key, true);
			if (is_string($value)) {
				$value = strtolower(trim($value));
			}

			return in_array($value, [1, '1', true, 'true', 'yes', 'on'], true);
		}

		if ($mode === 'category') {
			$category_id = absint($settings['video_category_id'] ?? 0);
			return $category_id > 0 && has_term($category_id, 'category', $post_id);
		}

		return has_post_format('video', $post_id);
	}

	private static function get_relative_time(object $post): string {
		$timestamp = absint(get_the_time('U', $post));
		if ($timestamp <= 0) {
			return '';
		}

		return sprintf(
			/* translators: %s: relative time string */
			__('%s ago', 'context-related-post'),
			human_time_diff($timestamp, current_time('timestamp'))
		);
	}

	private static function get_meta_text(object $post, string $relative_time): string {
		$author_id = isset($post->post_author) ? absint($post->post_author) : 0;
		$author = $author_id > 0 ? (string) get_the_author_meta('display_name', $author_id) : '';

		if ($relative_time !== '' && $author !== '') {
			return $relative_time . ' · ' . $author;
		}
		if ($relative_time !== '') {
			return $relative_time;
		}
		return $author;
	}

	private static function get_post_excerpt(object $post, array $settings): string {
		$excerpt = '';
		if (isset($post->post_excerpt) && is_string($post->post_excerpt) && trim($post->post_excerpt) !== '') {
			$excerpt = $post->post_excerpt;
		} elseif (isset($post->post_content) && is_string($post->post_content)) {
			$excerpt = $post->post_content;
		}

		return self::truncate_excerpt_text((string) $excerpt, $settings);
	}

	private static function truncate_excerpt_text(string $excerpt, array $settings): string {
		$excerpt = trim(wp_strip_all_tags(strip_shortcodes($excerpt)));
		if ($excerpt === '') {
			return '';
		}

		$wc = absint($settings['excerpt_word_count'] ?? 24);
		$wc = max(5, min(80, $wc));

		return trim(wp_trim_words($excerpt, $wc, '...'));
	}

	private static function get_thumbnail_html(int $post_id, string $title): string {
		if (!has_post_thumbnail($post_id)) {
			return '';
		}

		$html = get_the_post_thumbnail(
			$post_id,
			'medium_large',
			[
				'class' => 'crp-end__image',
				'loading' => 'lazy',
				'alt' => $title,
			]
		);

		return $html ? wp_kses_post($html) : '';
	}

	private static function render_inline_a(array $items): string {
		$html = '<section class="crp-inline crp-inline--a" aria-label="' . esc_attr__('Related posts', 'context-related-post') . '">';
		$html .= '<div class="crp-inline__rule" aria-hidden="true"></div>';
		$html .= '<div class="crp-inline__grid crp-inline__grid--2">';

		foreach ($items as $item) {
			$html .= '<article class="crp-inline__item">';
			$html .= '<h3 class="crp-inline__title">';
			$html .= '<a class="crp-inline__link" href="' . esc_url($item['permalink']) . '">' . esc_html($item['title']) . '</a>';
			$html .= '</h3>';
			$html .= '</article>';
		}

		$html .= '</div>';
		$html .= '</section>';

		return $html;
	}

	private static function render_inline_b(array $items): string {
		$html = '<section class="crp-inline crp-inline--b" aria-label="' . esc_attr__('Related posts', 'context-related-post') . '">';
		$html .= '<div class="crp-inline__rule" aria-hidden="true"></div>';
		$html .= '<div class="crp-inline__layout">';
		$html .= '<div class="crp-inline__label">' . esc_html__('RELATED', 'context-related-post') . '</div>';
		$html .= '<div class="crp-inline__grid crp-inline__grid--3">';

		foreach ($items as $item) {
			$html .= '<article class="crp-inline__item">';
			$html .= '<h3 class="crp-inline__title">';
			$html .= '<a class="crp-inline__link" href="' . esc_url($item['permalink']) . '">';
			if (!empty($item['is_video'])) {
				$html .= '<span class="crp-inline__play" aria-hidden="true">&#9654;</span>';
			}
			$html .= esc_html($item['title']) . '</a>';
			$html .= '</h3>';
			$html .= '</article>';
		}

		$html .= '</div>';
		$html .= '</div>';
		$html .= '</section>';

		return $html;
	}

	private static function render_end(array $items, string $heading, array $settings): string {
		$heading = $heading !== '' ? $heading : __('More From This Site', 'context-related-post');

		$layout = (string) ($settings['display_end_layout'] ?? 'default');
		if (!in_array($layout, ['default', 'left', 'grid'], true)) {
			$layout = 'default';
		}

		$show_excerpt = !empty($settings['visibility_show_excerpt']);
		$show_meta = !empty($settings['visibility_show_meta']);
		$show_thumbnail = !empty($settings['visibility_show_thumbnail']);

		$grid_columns = absint($settings['display_end_grid_columns'] ?? 3);
		if (!in_array($grid_columns, [2, 3, 4, 5, 6], true)) {
			$grid_columns = 3;
		}

		$style = '';
		if ($layout === 'grid') {
			$style = sprintf(
				' style="--crp-grid-cols-desktop:%1$d;--crp-grid-cols-laptop:%2$d;--crp-grid-cols-tablet:%3$d;--crp-grid-cols-mobile:%4$d;"',
				$grid_columns,
				min($grid_columns, 4),
				min($grid_columns, 3),
				min($grid_columns, 2)
			);
		}

		$html = '<section class="crp-end crp-end--layout-' . esc_attr($layout) . '" aria-label="' . esc_attr($heading) . '"' . $style . '>';
		$html .= '<div class="crp-end__rule" aria-hidden="true"></div>';
		$html .= '<h2 class="crp-end__heading">' . esc_html($heading) . '</h2>';
		$html .= '<div class="crp-end__list">';

		foreach ($items as $item) {
			$has_thumb = $show_thumbnail && $item['thumbnail_html'] !== '';
			$has_meta = $show_meta && ($layout === 'default' ? $item['relative_time'] !== '' : $item['meta'] !== '');
			$has_excerpt = $show_excerpt && $item['excerpt'] !== '';

			$row_classes = 'crp-end__item';
			if (!$has_thumb) {
				$row_classes .= ' crp-end__item--no-image';
			}
			if (!$has_meta) {
				$row_classes .= ' crp-end__item--no-meta';
			}

			$html .= '<article class="' . esc_attr($row_classes) . '">';

			if ($layout === 'default') {
				if ($has_meta) {
					$html .= '<div class="crp-end__time">' . esc_html($item['relative_time']) . '</div>';
				}
				$html .= '<div class="crp-end__content">';
				$html .= '<h3 class="crp-end__title"><a class="crp-end__link" href="' . esc_url($item['permalink']) . '">' . esc_html($item['title']) . '</a></h3>';
				if ($has_excerpt) {
					$html .= '<p class="crp-end__excerpt">' . esc_html($item['excerpt']) . '</p>';
				}
				$html .= '</div>';
				if ($has_thumb) {
					$html .= '<div class="crp-end__media">' . $item['thumbnail_html'] . '</div>';
				}
				$html .= '</article>';
				continue;
			}

			if ($layout === 'left') {
				if ($has_thumb) {
					$html .= '<div class="crp-end__media">' . $item['thumbnail_html'] . '</div>';
				}
				$html .= '<div class="crp-end__content">';
				$html .= '<h3 class="crp-end__title"><a class="crp-end__link" href="' . esc_url($item['permalink']) . '">' . esc_html($item['title']) . '</a></h3>';
				if ($has_meta) {
					$html .= '<div class="crp-end__meta">' . esc_html($item['meta']) . '</div>';
				}
				if ($has_excerpt) {
					$html .= '<p class="crp-end__excerpt">' . esc_html($item['excerpt']) . '</p>';
				}
				$html .= '</div>';
				$html .= '</article>';
				continue;
			}

			if ($has_thumb) {
				$html .= '<div class="crp-end__media">' . $item['thumbnail_html'] . '</div>';
			}
			$html .= '<div class="crp-end__content">';
			$html .= '<h3 class="crp-end__title"><a class="crp-end__link" href="' . esc_url($item['permalink']) . '">' . esc_html($item['title']) . '</a></h3>';
			if ($has_meta) {
				$html .= '<div class="crp-end__meta">' . esc_html($item['meta']) . '</div>';
			}
			if ($has_excerpt) {
				$html .= '<p class="crp-end__excerpt">' . esc_html($item['excerpt']) . '</p>';
			}
			$html .= '</div>';
			$html .= '</article>';
		}

		$html .= '</div>';
		$html .= '</section>';

		return $html;
	}
}
