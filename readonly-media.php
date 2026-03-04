<?php
/**
 * Plugin Name:  GETQUICK - Read-Only Media
 * Description:  Enforces decoupled architecture by hard-blocking local uploads. Forces reading from DAM via AMF.
 * Author:       GETQUICK
 * Version:      0.1.0
 */

declare(strict_types=1);

namespace GETQUICK\Architecture;

if (!defined('ABSPATH')) {
    exit;
}

final class ReadOnlyMedia {

    private const NOTICE_TRANSIENT_PREFIX = 'getquick_readonly_media_notice_';
    private const BLOCK_MESSAGE = 'Architecture Violation: Local uploads are strictly disabled. Please upload assets directly to the DAM (images.megaverso.pt).';

    public static function init(): void {
        // 1. Remove "Add New" from the sidebar menu
        \add_action('admin_menu', [self::class, 'clean_admin_ui'], 999);
        \add_action('admin_notices', [self::class, 'render_block_notice']);

        // 2. Intercept and block all file uploads at the core level
        \add_filter('wp_handle_upload_prefilter', [self::class, 'block_upload_pipeline']);
        \add_filter('wp_handle_sideload_prefilter', [self::class, 'block_upload_pipeline']);
    }

    /**
     * Removes the 'Add New' submenu under Media.
     */
    public static function clean_admin_ui(): void {
        \remove_submenu_page('upload.php', 'media-new.php');
    }

    /**
     * Throws a fatal API error if an upload bypasses the UI (e.g., Drag & Drop).
     */
    public static function block_upload_pipeline(array $file): array {
        $file['error'] = self::BLOCK_MESSAGE;
        self::queue_block_notice(self::BLOCK_MESSAGE);
        return $file;
    }

    /**
     * Queues a native WordPress admin notice for the current user.
     */
    private static function queue_block_notice(string $message): void {
        $userId = \get_current_user_id();
        if ($userId <= 0) {
            return;
        }

        \set_transient(self::NOTICE_TRANSIENT_PREFIX . (string) $userId, $message, 5 * \MINUTE_IN_SECONDS);
    }

    /**
     * Renders and clears queued native WordPress admin notices.
     */
    public static function render_block_notice(): void {
        $userId = \get_current_user_id();
        if ($userId <= 0) {
            return;
        }

        $transientKey = self::NOTICE_TRANSIENT_PREFIX . (string) $userId;
        $message = \get_transient($transientKey);

        if (!\is_string($message) || $message === '') {
            return;
        }

        \delete_transient($transientKey);

        echo '<div class="notice notice-error is-dismissible"><p>' . \esc_html($message) . '</p></div>';
    }
}

// Boot the enforcement
ReadOnlyMedia::init();
