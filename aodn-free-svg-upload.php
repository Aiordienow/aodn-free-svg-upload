<?php
/**
 * Plugin Name:       AODN Free SVG Upload
 * Plugin URI:        https://aiordienow.com/plugins/aodn-free-svg-upload
 * Description:       Safely upload SVG files to WordPress. Automatic sanitization removes malicious code, proper media library previews, and role-based upload control. Free forever from AI Or Die Now.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            AI Or Die Now
 * Author URI:        https://aiordienow.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aodn-free-svg-upload
 * Domain Path:       /languages
 * Tested up to:      6.9
 */

if (! defined('ABSPATH')) {
    exit;
}

define('AODN_SVG_VERSION', '1.0.0');
define('AODN_SVG_PATH', plugin_dir_path(__FILE__));
define('AODN_SVG_URL', plugin_dir_url(__FILE__));
define('AODN_SVG_BASENAME', plugin_basename(__FILE__));

// Load components
require_once AODN_SVG_PATH . 'includes/class-sanitizer.php';
require_once AODN_SVG_PATH . 'includes/class-settings.php';
require_once AODN_SVG_PATH . 'includes/class-updater.php';

new AODN_Free_Updater( __FILE__, 'aodn-free-svg-upload', AODN_SVG_VERSION );

// =========================================================================
// 1. Allow SVG MIME type for permitted roles
// =========================================================================

add_filter('upload_mimes', static function (array $mimes): array {
    $allowed_roles = get_option('aodn_svg_allowed_roles', ['administrator']);

    $user = wp_get_current_user();
    $user_roles = (array) $user->roles;

    foreach ($user_roles as $role) {
        if (in_array($role, $allowed_roles, true)) {
            $mimes['svg'] = 'image/svg+xml';
            break;
        }
    }

    return $mimes;
});

// =========================================================================
// 2. Sanitize SVG on upload
// =========================================================================

add_filter('wp_handle_upload_prefilter', static function (array $file): array {
    if ($file['type'] !== 'image/svg+xml') {
        return $file;
    }

    $contents = file_get_contents($file['tmp_name']);
    if ($contents === false) {
        $file['error'] = __('Could not read the SVG file.', 'aodn-free-svg-upload');
        return $file;
    }

    $sanitizer = new \AodnSvg\Sanitizer();
    $clean = $sanitizer->sanitize($contents);

    if ($clean === false) {
        $file['error'] = __('This SVG file contains potentially unsafe content and was blocked.', 'aodn-free-svg-upload');
        return $file;
    }

    // Write sanitized content back
    file_put_contents($file['tmp_name'], $clean);

    return $file;
});

// =========================================================================
// 3. Fix MIME type check (WordPress filetype verification)
// =========================================================================

add_filter('wp_check_filetype_and_ext', static function (array $data, string $file, string $filename, ?array $mimes): array {
    $ext = pathinfo($filename, PATHINFO_EXTENSION);

    if (strtolower($ext) === 'svg') {
        $data['ext']  = $ext;
        $data['type'] = 'image/svg+xml';
    }

    return $data;
}, 10, 4);

// =========================================================================
// 4. Media Library SVG Preview
// =========================================================================

add_filter('wp_prepare_attachment_for_js', static function (array $response): array {
    if ($response['mime'] !== 'image/svg+xml') {
        return $response;
    }

    $url = $response['url'];

    // Set image dimensions for proper display
    $response['image'] = [
        'src'    => $url,
        'width'  => 300,
        'height' => 300,
    ];

    // Set sizes for thumbnails
    $response['sizes'] = [
        'full' => [
            'url'    => $url,
            'width'  => 300,
            'height' => 300,
        ],
        'thumbnail' => [
            'url'    => $url,
            'width'  => 150,
            'height' => 150,
        ],
        'medium' => [
            'url'    => $url,
            'width'  => 300,
            'height' => 300,
        ],
    ];

    // Provide icon
    $response['icon'] = $url;

    return $response;
});

// =========================================================================
// 5. Fix SVG display in media library grid + list
// =========================================================================

add_action('admin_head', static function (): void {
    echo '<style>
        /* SVG preview in media library grid */
        .attachment-preview .thumbnail img[src$=".svg"] {
            width: 100% !important;
            height: auto !important;
            padding: 8px;
            box-sizing: border-box;
        }
        /* SVG preview in attachment details */
        .attachment-info .thumbnail img[src$=".svg"],
        .media-sidebar .attachment-details img[src$=".svg"] {
            width: 100% !important;
            height: auto !important;
        }
        /* SVG in post editor media insert */
        .wp-media-wrapper img[src$=".svg"] {
            max-width: 100%;
            height: auto;
        }
    </style>';
});

// =========================================================================
// 6. Get actual SVG dimensions for metadata
// =========================================================================

add_filter('wp_generate_attachment_metadata', static function (array $metadata, int $attachment_id): array {
    $mime = get_post_mime_type($attachment_id);
    if ($mime !== 'image/svg+xml') {
        return $metadata;
    }

    $file = get_attached_file($attachment_id);
    if (! $file || ! file_exists($file)) {
        return $metadata;
    }

    libxml_use_internal_errors(true);
    $svg = simplexml_load_file($file);
    libxml_clear_errors();
    if ($svg === false) {
        return $metadata;
    }

    $attrs = $svg->attributes();
    $width  = 0;
    $height = 0;

    if (isset($attrs->width, $attrs->height)) {
        $width  = (int) floatval((string) $attrs->width);
        $height = (int) floatval((string) $attrs->height);
    } elseif (isset($attrs->viewBox)) {
        $viewbox = explode(' ', (string) $attrs->viewBox);
        if (count($viewbox) === 4) {
            $width  = (int) floatval($viewbox[2]);
            $height = (int) floatval($viewbox[3]);
        }
    }

    if ($width > 0 && $height > 0) {
        $metadata['width']  = $width;
        $metadata['height'] = $height;
    }

    $metadata['file'] = _wp_relative_upload_path($file);

    return $metadata;
}, 10, 2);

// =========================================================================
// 7. Plugin activation defaults
// =========================================================================

register_activation_hook(__FILE__, static function (): void {
    if (! get_option('aodn_svg_allowed_roles')) {
        add_option('aodn_svg_allowed_roles', ['administrator']);
    }
});

// =========================================================================
// 8. Plugin links
// =========================================================================

add_filter('plugin_action_links_' . AODN_SVG_BASENAME, static function (array $links): array {
    $settings = sprintf(
        '<a href="%s">%s</a>',
        esc_url(admin_url('options-general.php?page=aodn-svg-settings')),
        esc_html__('Settings', 'aodn-free-svg-upload')
    );
    array_unshift($links, $settings);
    return $links;
});

// Init settings page
add_action('plugins_loaded', static function (): void {
    new \AodnSvg\Settings();
});
