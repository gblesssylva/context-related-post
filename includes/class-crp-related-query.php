<?php

if (!defined('ABSPATH')) {
	exit;
}

class CRP_Related_Query {
	private const TRANSIENT_PREFIX = 'crp_rel_';
	private const CACHE_BUST_OPTION = 'crp_cache_bust';
	private const META_TRANSIENT_KEYS = '_crp_transient_keys';

	public static function init(): void {
		add_action('save_post', [self::class, 'on_save_post'], 10, 2);
		add_action('deleted_post', [self::class, 'invalidate_post_cache']);
		add_action('set_object_terms', [self::class, 'on_set_object_terms'], 10, 6);
		add_action('updated_option', [self::class, 'on_updated_option'], 10, 3);
	}

	public static function get_related_post_ids(int $post_id, int $count): array {
		$post_id = absint($post_id);
		$count = max(1, min(100, absint($count)));
		if ($post_id <= 0) {
			return [];
		}

		$settings = CRP_Settings::get();
		$cache_bust = absint(get_option(self::CACHE_BUST_OPTION, 0));
		$cache_key = self::build_transient_key($post_id, $count, $settings, $cache_bust);

		$cached = get_transient($cache_key);
		if (is_array($cached)) {
			$ids = array_values(array_filter(array_map('absint', $cached), static fn($v) => $v > 0));
			if ($ids !== []) {
				return array_slice(array_values(array_unique($ids)), 0, $count);
			}
		}

		$post_types = is_array($settings['enabled_post_types'] ?? null) ? array_values($settings['enabled_post_types']) : ['post'];
		$exclude_category_ids = is_array($settings['exclude_category_ids'] ?? null) ? array_values($settings['exclude_category_ids']) : [];
		$exclude_tag_ids = is_array($settings['exclude_tag_ids'] ?? null) ? array_values($settings['exclude_tag_ids']) : [];
		$relevance_sources = is_array($settings['relevance_sources'] ?? null) ? array_values($settings['relevance_sources']) : ['categories'];

		$ids = [];

		if (in_array('categories', $relevance_sources, true)) {
			$cat_ids = wp_get_post_categories($post_id);
			$cat_ids = array_values(array_diff(array_map('absint', $cat_ids), array_map('absint', $exclude_category_ids)));
			$cat_ids = array_values(array_filter($cat_ids, static fn($v) => $v > 0));

			if ($cat_ids !== []) {
				$args = self::build_query_args(
					[
						'mode' => 'category',
						'post_id' => $post_id,
						'post_types' => $post_types,
						'posts_per_page' => $count,
						'include_terms' => $cat_ids,
						'exclude_category_ids' => $exclude_category_ids,
						'exclude_tag_ids' => $exclude_tag_ids,
						'exclude_post_ids' => [$post_id],
					]
				);
				$q = new WP_Query($args);
				$ids = array_values(array_unique(array_merge($ids, array_map('absint', $q->posts))));
			}
		}

		if (count($ids) < $count && in_array('tags', $relevance_sources, true)) {
			$remaining = $count - count($ids);
			$tag_ids = wp_get_post_terms($post_id, 'post_tag', ['fields' => 'ids']);
			$tag_ids = is_array($tag_ids) ? $tag_ids : [];
			$tag_ids = array_values(array_diff(array_map('absint', $tag_ids), array_map('absint', $exclude_tag_ids)));
			$tag_ids = array_values(array_filter($tag_ids, static fn($v) => $v > 0));

			if ($tag_ids !== []) {
				$args = self::build_query_args(
					[
						'mode' => 'tag',
						'post_id' => $post_id,
						'post_types' => $post_types,
						'posts_per_page' => $remaining,
						'include_terms' => $tag_ids,
						'exclude_category_ids' => $exclude_category_ids,
						'exclude_tag_ids' => $exclude_tag_ids,
						'exclude_post_ids' => array_values(array_unique(array_merge([$post_id], $ids))),
					]
				);
				$q = new WP_Query($args);
				$ids = array_values(array_unique(array_merge($ids, array_map('absint', $q->posts))));
			}
		}

		if (count($ids) < $count) {
			$remaining = $count - count($ids);
			$args = self::build_query_args(
				[
					'mode' => 'fallback',
					'post_id' => $post_id,
					'post_types' => $post_types,
					'posts_per_page' => $remaining,
					'include_terms' => [],
					'exclude_category_ids' => $exclude_category_ids,
					'exclude_tag_ids' => $exclude_tag_ids,
					'exclude_post_ids' => array_values(array_unique(array_merge([$post_id], $ids))),
				]
			);
			$q = new WP_Query($args);
			$ids = array_values(array_unique(array_merge($ids, array_map('absint', $q->posts))));
		}

		$ids = array_slice(array_values(array_filter(array_map('absint', $ids), static fn($v) => $v > 0)), 0, $count);

		$expiration = defined('HOUR_IN_SECONDS') ? (12 * HOUR_IN_SECONDS) : (12 * 3600);
		set_transient($cache_key, $ids, $expiration);
		self::track_transient_key_for_post($post_id, $cache_key);

		return $ids;
	}

	public static function build_transient_key(int $post_id, int $count, array $settings, int $cache_bust): string {
		$data = [
			'post_id' => absint($post_id),
			'count' => absint($count),
			'cache_bust' => absint($cache_bust),
			'enabled_post_types' => array_values((array) ($settings['enabled_post_types'] ?? [])),
			'relevance_sources' => array_values((array) ($settings['relevance_sources'] ?? [])),
			'exclude_category_ids' => array_values((array) ($settings['exclude_category_ids'] ?? [])),
			'exclude_tag_ids' => array_values((array) ($settings['exclude_tag_ids'] ?? [])),
		];

		$hash = substr(md5(wp_json_encode($data)), 0, 12);
		return self::TRANSIENT_PREFIX . absint($post_id) . '_' . $hash;
	}

	public static function build_query_args(array $params): array {
		$mode = (string) ($params['mode'] ?? 'fallback');
		$post_id = absint($params['post_id'] ?? 0);
		$post_types = is_array($params['post_types'] ?? null) ? array_values($params['post_types']) : ['post'];
		$posts_per_page = max(1, absint($params['posts_per_page'] ?? 3));
		$include_terms = is_array($params['include_terms'] ?? null) ? array_values($params['include_terms']) : [];
		$exclude_category_ids = is_array($params['exclude_category_ids'] ?? null) ? array_values($params['exclude_category_ids']) : [];
		$exclude_tag_ids = is_array($params['exclude_tag_ids'] ?? null) ? array_values($params['exclude_tag_ids']) : [];
		$exclude_post_ids = is_array($params['exclude_post_ids'] ?? null) ? array_values($params['exclude_post_ids']) : [];

		$args = [
			'post_type' => $post_types,
			'post_status' => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows' => true,
			'orderby' => 'date',
			'order' => 'DESC',
			'posts_per_page' => $posts_per_page,
			'post__not_in' => array_values(array_unique(array_filter(array_map('absint', $exclude_post_ids), static fn($v) => $v > 0))),
			'fields' => 'ids',
		];

		if ($mode === 'category') {
			$args['category__in'] = array_values(array_unique(array_filter(array_map('absint', $include_terms), static fn($v) => $v > 0)));
			$args['category__not_in'] = array_values(array_unique(array_filter(array_map('absint', $exclude_category_ids), static fn($v) => $v > 0)));
			return $args;
		}

		if ($mode === 'tag') {
			$args['tag__in'] = array_values(array_unique(array_filter(array_map('absint', $include_terms), static fn($v) => $v > 0)));
			$args['tag__not_in'] = array_values(array_unique(array_filter(array_map('absint', $exclude_tag_ids), static fn($v) => $v > 0)));
			return $args;
		}

		$tax_query = [];
		$exclude_category_ids = array_values(array_unique(array_filter(array_map('absint', $exclude_category_ids), static fn($v) => $v > 0)));
		$exclude_tag_ids = array_values(array_unique(array_filter(array_map('absint', $exclude_tag_ids), static fn($v) => $v > 0)));

		if ($exclude_category_ids !== []) {
			$tax_query[] = [
				'taxonomy' => 'category',
				'field' => 'term_id',
				'terms' => $exclude_category_ids,
				'operator' => 'NOT IN',
			];
		}
		if ($exclude_tag_ids !== []) {
			$tax_query[] = [
				'taxonomy' => 'post_tag',
				'field' => 'term_id',
				'terms' => $exclude_tag_ids,
				'operator' => 'NOT IN',
			];
		}
		if ($tax_query !== []) {
			$args['tax_query'] = $tax_query;
		}

		if ($post_id > 0) {
			$args['post__not_in'] = array_values(array_unique(array_merge($args['post__not_in'], [$post_id])));
		}

		return $args;
	}

	public static function invalidate_post_cache(int $post_id): void {
		$post_id = absint($post_id);
		if ($post_id <= 0) {
			return;
		}

		$keys = get_post_meta($post_id, self::META_TRANSIENT_KEYS, true);
		if (is_array($keys)) {
			foreach ($keys as $key) {
				if (is_string($key) && str_starts_with($key, self::TRANSIENT_PREFIX)) {
					delete_transient($key);
				}
			}
		}

		delete_post_meta($post_id, self::META_TRANSIENT_KEYS);
	}

	private static function track_transient_key_for_post(int $post_id, string $cache_key): void {
		$post_id = absint($post_id);
		if ($post_id <= 0 || $cache_key === '') {
			return;
		}

		$keys = get_post_meta($post_id, self::META_TRANSIENT_KEYS, true);
		$keys = is_array($keys) ? $keys : [];
		$keys[] = $cache_key;
		$keys = array_values(array_unique(array_filter(array_map('strval', $keys))));
		update_post_meta($post_id, self::META_TRANSIENT_KEYS, $keys);
	}

	public static function on_save_post(int $post_id, WP_Post $post): void {
		if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
			return;
		}
		self::invalidate_post_cache($post_id);
	}

	public static function on_set_object_terms($object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids): void {
		$object_id = absint($object_id);
		if ($object_id <= 0) {
			return;
		}
		self::invalidate_post_cache($object_id);
	}

	public static function on_updated_option(string $option, mixed $old_value, mixed $value): void {
		if ($option !== CRP_OPTION_KEY) {
			return;
		}

		$bust = time();
		$existing = absint(get_option(self::CACHE_BUST_OPTION, 0));
		if ($existing !== $bust) {
			update_option(self::CACHE_BUST_OPTION, $bust, false);
		}
	}
}
