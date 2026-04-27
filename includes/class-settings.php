<?php
/**
 * Settings page — role control + AODN product showcase.
 *
 * @package AodnSvg
 */

namespace AodnSvg;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Registers the settings page under Settings menu.
 * Includes AODN product promotion cards.
 */
class Settings {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    /**
     * Add settings page under Settings menu.
     */
    public function add_settings_page(): void {
        add_options_page(
            __('SVG Upload Settings', 'aodn-free-svg-upload'),
            __('SVG Upload', 'aodn-free-svg-upload'),
            'manage_options',
            'aodn-svg-settings',
            [$this, 'render_page']
        );
    }

    /**
     * Register settings.
     */
    public function register_settings(): void {
        register_setting('aodn_svg_settings', 'aodn_svg_allowed_roles', [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_roles'],
            'default'           => ['administrator'],
        ]);
    }

    /**
     * Sanitize roles input.
     *
     * @param mixed $input Input value.
     * @return string[] Sanitized roles.
     */
    public function sanitize_roles($input): array {
        if (! is_array($input)) {
            return ['administrator'];
        }
        return array_map('sanitize_text_field', $input);
    }

    /**
     * Render the settings page.
     */
    public function render_page(): void {
        $allowed_roles = get_option('aodn_svg_allowed_roles', ['administrator']);
        $all_roles = wp_roles()->role_names;
        ?>
        <style>
            .aodn-svg-wrap {
                max-width: 900px;
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            }
            .aodn-svg-header {
                background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
                border-radius: 12px;
                padding: 24px 32px;
                margin: 20px 0 24px;
                color: #fff;
                display: flex;
                align-items: center;
                gap: 16px;
            }
            .aodn-svg-header h1 {
                margin: 0; padding: 0; font-size: 22px; font-weight: 700; color: #fff;
            }
            .aodn-svg-header .version {
                font-size: 12px; opacity: 0.6;
            }
            .aodn-svg-header .dashicons {
                font-size: 28px; width: 28px; height: 28px; opacity: 0.9;
            }
            .aodn-svg-card {
                background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
                box-shadow: 0 1px 3px rgba(0,0,0,0.04); margin-bottom: 20px; overflow: hidden;
            }
            .aodn-svg-card-header {
                background: #f8fafc; border-bottom: 1px solid #e2e8f0;
                padding: 14px 20px; font-weight: 600; font-size: 14px; color: #1e293b;
            }
            .aodn-svg-card-body { padding: 20px; }
            .aodn-svg-card-body p { color: #64748b; font-size: 13px; margin: 0 0 16px; line-height: 1.6; }
            .aodn-svg-role-grid {
                display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 8px;
            }
            .aodn-svg-role-item {
                display: flex; align-items: center; gap: 8px; padding: 8px 12px;
                background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;
                font-size: 13px; color: #334155;
            }
            .aodn-svg-role-item input[type="checkbox"] { margin: 0; }
            .aodn-svg-save { margin-top: 20px; }
            .aodn-svg-save .button-primary {
                height: 38px; padding: 0 24px; font-size: 14px; font-weight: 600;
                border-radius: 8px; background: #1e293b; border-color: #1e293b;
            }
            .aodn-svg-save .button-primary:hover { background: #334155; border-color: #334155; }

            /* Product promo section */
            .aodn-promo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
            @media (max-width: 782px) { .aodn-promo-grid { grid-template-columns: 1fr; } }
            .aodn-promo-card {
                border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px;
                background: #fff; transition: box-shadow 0.2s;
            }
            .aodn-promo-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
            .aodn-promo-card h4 {
                margin: 0 0 8px; font-size: 15px; font-weight: 700; color: #1e293b;
            }
            .aodn-promo-card p {
                margin: 0 0 12px; font-size: 13px; color: #64748b; line-height: 1.5;
            }
            .aodn-promo-card .aodn-badge {
                display: inline-block; font-size: 11px; font-weight: 600;
                padding: 3px 10px; border-radius: 9999px;
            }
            .aodn-badge-free { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
            .aodn-badge-pro { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
            .aodn-promo-link {
                display: inline-block; margin-top: 8px; font-size: 13px;
                font-weight: 600; color: #2563eb; text-decoration: none;
            }
            .aodn-promo-link:hover { text-decoration: underline; }

            .aodn-svg-status {
                display: flex; align-items: center; gap: 8px; padding: 12px 16px;
                background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px;
                margin-bottom: 16px; font-size: 13px; color: #166534;
            }
            .aodn-svg-status .dot {
                width: 8px; height: 8px; border-radius: 50%; background: #22c55e;
                box-shadow: 0 0 6px rgba(34,197,94,0.4);
            }
        </style>

        <div class="aodn-svg-wrap">
            <!-- Header -->
            <div class="aodn-svg-header">
                <span class="dashicons dashicons-format-image"></span>
                <div>
                    <h1><?php esc_html_e('AODN Free SVG Upload', 'aodn-free-svg-upload'); ?></h1>
                    <span class="version">v<?php echo esc_html(AODN_SVG_VERSION); ?> · <?php esc_html_e('by AI Or Die Now', 'aodn-free-svg-upload'); ?></span>
                </div>
            </div>

            <!-- Status -->
            <div class="aodn-svg-status">
                <span class="dot"></span>
                <?php esc_html_e('SVG uploads are enabled and sanitized automatically.', 'aodn-free-svg-upload'); ?>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields('aodn_svg_settings'); ?>

                <!-- Role Settings -->
                <div class="aodn-svg-card">
                    <div class="aodn-svg-card-header">
                        <?php esc_html_e('Upload Permissions', 'aodn-free-svg-upload'); ?>
                    </div>
                    <div class="aodn-svg-card-body">
                        <p><?php esc_html_e('Select which user roles are allowed to upload SVG files. For security, only enable roles you trust.', 'aodn-free-svg-upload'); ?></p>

                        <div class="aodn-svg-role-grid">
                            <?php foreach ($all_roles as $slug => $name) : ?>
                                <label class="aodn-svg-role-item">
                                    <input
                                        type="checkbox"
                                        name="aodn_svg_allowed_roles[]"
                                        value="<?php echo esc_attr($slug); ?>"
                                        <?php checked(in_array($slug, $allowed_roles, true)); ?>
                                        <?php disabled($slug === 'administrator'); ?>
                                    >
                                    <?php echo esc_html($name); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <?php if (in_array('administrator', $allowed_roles, true)) : ?>
                            <input type="hidden" name="aodn_svg_allowed_roles[]" value="administrator">
                        <?php endif; ?>

                        <div class="aodn-svg-save">
                            <?php submit_button(__('Save Settings', 'aodn-free-svg-upload'), 'primary', 'submit', false); ?>
                        </div>
                    </div>
                </div>
            </form>

            <!-- Security Info -->
            <div class="aodn-svg-card">
                <div class="aodn-svg-card-header">
                    <?php esc_html_e('Security', 'aodn-free-svg-upload'); ?>
                </div>
                <div class="aodn-svg-card-body">
                    <p><?php esc_html_e('Every SVG file is automatically sanitized on upload. The following protections are active:', 'aodn-free-svg-upload'); ?></p>
                    <ul style="margin:0; padding-left:20px; color:#475569; font-size:13px; line-height:2;">
                        <li>✅ <?php esc_html_e('Script tags and JavaScript removed', 'aodn-free-svg-upload'); ?></li>
                        <li>✅ <?php esc_html_e('Event handler attributes stripped (onclick, onload, etc.)', 'aodn-free-svg-upload'); ?></li>
                        <li>✅ <?php esc_html_e('XXE (XML External Entity) attacks blocked', 'aodn-free-svg-upload'); ?></li>
                        <li>✅ <?php esc_html_e('javascript: and data: URIs removed from links', 'aodn-free-svg-upload'); ?></li>
                        <li>✅ <?php esc_html_e('Dangerous elements blocked (object, embed, iframe, form)', 'aodn-free-svg-upload'); ?></li>
                        <li>✅ <?php esc_html_e('Whitelist-based element and attribute filtering', 'aodn-free-svg-upload'); ?></li>
                    </ul>
                </div>
            </div>

            <!-- AODN Product Promo -->
            <div class="aodn-svg-card">
                <div class="aodn-svg-card-header">
                    🏴‍☠️ <?php esc_html_e('More from AI Or Die Now', 'aodn-free-svg-upload'); ?>
                </div>
                <div class="aodn-svg-card-body">
                    <p><?php esc_html_e('Premium WordPress plugins that just work. No subscriptions, no BS.', 'aodn-free-svg-upload'); ?></p>

                    <div class="aodn-promo-grid">
                        <div class="aodn-promo-card">
                            <h4>📁 <?php esc_html_e('AODN WordPress Media Folders', 'aodn-free-svg-upload'); ?></h4>
                            <p><?php esc_html_e('Real folder organization for your Media Library. Drag, drop, filter, sort — unlimited folders for media, posts, and pages.', 'aodn-free-svg-upload'); ?></p>
                            <span class="aodn-badge aodn-badge-pro"><?php esc_html_e('Premium', 'aodn-free-svg-upload'); ?></span>
                            <br>
                            <a href="https://aiordienow.com/plugins/aodn-wordpress-media-folders" target="_blank" rel="noopener" class="aodn-promo-link">
                                <?php esc_html_e('Learn More →', 'aodn-free-svg-upload'); ?>
                            </a>
                        </div>

                        <div class="aodn-promo-card">
                            <h4>🎛️ <?php esc_html_e('AODN WordPress Admin Menu Editor', 'aodn-free-svg-upload'); ?></h4>
                            <p><?php esc_html_e('Drag-and-drop admin menu customization. Hide, rename, and reorganize menu items per user role. Perfect for client sites.', 'aodn-free-svg-upload'); ?></p>
                            <span class="aodn-badge aodn-badge-pro"><?php esc_html_e('Coming Soon', 'aodn-free-svg-upload'); ?></span>
                            <br>
                            <a href="https://aiordienow.com/plugins" target="_blank" rel="noopener" class="aodn-promo-link">
                                <?php esc_html_e('View All Plugins →', 'aodn-free-svg-upload'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <p style="text-align:center; color:#94a3b8; font-size:12px; margin-top:24px;">
                <?php
                printf(
                    /* translators: %s: AI Or Die Now website link */
                    esc_html__('Made with ❤️ by %s — Premium WordPress plugins, no subscriptions.', 'aodn-free-svg-upload'),
                    '<a href="https://aiordienow.com" target="_blank" rel="noopener" style="color:#64748b;">AI Or Die Now</a>'
                );
                ?>
            </p>
        </div>
        <?php
    }
}
