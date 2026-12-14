<?php

/**
 * Plugin Name:  A-B Test Redirect
 * Description:  Redirect users for A-B testing purposes.
 * Version:      4.0.7
 * Plugin URI:   https://example.com/a-b-test-redirect
 * Author:       user3135691
 * Author URI:   https://example.com/
 * Text Domain:  a-b-test-redirect
 * Domain Path:  /languages/
 * Requires PHP: 8.0
 * License URI:  https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * License:      GPL v2 or later
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */


if (! defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

final class ABTR_Plugin
{
	private const COOKIE = 'abtr_variant';
	private const VARIANT_A = 'a'; // Regular site.
	private const VARIANT_B = 'b'; // Redirect to subdomain.

	public static function init(): void
	{
		add_action('template_redirect', [self::class, 'maybe_redirect'], 1);
	}

	/**
	 * Target base URL. Override via the 'abtr_target_url' filter,
	 * default is "b.<current host>".
	 */
	private static function target_url(): string
	{
		$host    = wp_parse_url(home_url(), PHP_URL_HOST);
		$scheme  = is_ssl() ? 'https' : 'http';
		$default = $scheme . '://b.' . preg_replace('/^www\./', '', (string) $host);

		return untrailingslashit((string) apply_filters('abtr_target_url', $default));
	}

	/** 50/50 decision, cryptographically unbiased. */
	private static function roll(): string
	{
		return random_int(0, 1) === 0 ? self::VARIANT_A : self::VARIANT_B;
	}

	private static function should_skip(): bool
	{
		if (is_admin() || is_user_logged_in() || is_feed() || is_robots() || is_trackback() || is_preview()) {
			return true;
		}
		if (wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
			return true;
		}
		if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] !== 'GET') {
			return true;
		}
		return (bool) apply_filters('abtr_skip', false);
	}

	public static function maybe_redirect(): void
	{
		if (self::should_skip()) {
			return;
		}

		$target      = self::target_url();
		$target_host = wp_parse_url($target, PHP_URL_HOST);
		$current     = isset($_SERVER['HTTP_HOST']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST']))) : '';

		// Never redirect when already on the target host (avoids loops).
		if ($target_host && strtolower($target_host) === $current) {
			return;
		}

		$variant = isset($_COOKIE[self::COOKIE]) ? sanitize_key(wp_unslash($_COOKIE[self::COOKIE])) : '';

		if ($variant !== self::VARIANT_A && $variant !== self::VARIANT_B) {
			$variant = self::roll();
			setcookie(self::COOKIE, $variant, [
				'expires'  => time() + 30 * DAY_IN_SECONDS,
				'path'     => COOKIEPATH ?: '/',
				'domain'   => COOKIE_DOMAIN ?: '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			]);
		}

		if ($variant === self::VARIANT_B) {
			$request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
			nocache_headers();
			wp_redirect($target . esc_url_raw($request_uri), 302, 'A-B Test Redirect');
			exit;
		}
	}
}

ABTR_Plugin::init();
