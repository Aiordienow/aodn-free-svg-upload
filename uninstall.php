<?php
/**
 * Clean uninstall — removes all plugin options.
 *
 * @package AodnSvg
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('aodn_svg_allowed_roles');
delete_transient('aodn_update_aodn-free-svg-upload');
delete_transient('aodn_info_aodn-free-svg-upload');
