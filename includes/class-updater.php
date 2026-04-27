<?php
/**
 * AODN Free Plugin Updater
 *
 * Lightweight auto-updater for free AODN plugins.
 * Connects to updates.aiordienow.com to check for newer versions.
 * No license key required — free plugins update without authentication.
 *
 * Usage:
 *   require_once __DIR__ . '/includes/class-updater.php';
 *   new AODN_Free_Updater( __FILE__, 'aodn-free-svg-upload', AODN_SVG_VERSION );
 *
 * @package AodnSvg
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'AODN_Free_Updater' ) ) {
	return;
}

class AODN_Free_Updater {

	/** @var string Absolute path to the plugin's main file. */
	private $plugin_file;

	/** @var string Plugin basename (e.g. "aodn-free-svg-upload/aodn-free-svg-upload.php"). */
	private $plugin_basename;

	/** @var string Plugin slug. */
	private $slug;

	/** @var string Current installed version. */
	private $version;

	/** @var string The update server URL. */
	private $api_url = 'https://updates.aiordienow.com';

	/**
	 * @param string $plugin_file  __FILE__ from the plugin's main file.
	 * @param string $slug         Plugin slug — must match update server registration.
	 * @param string $version      Current plugin version.
	 */
	public function __construct( string $plugin_file, string $slug, string $version ) {
		$this->plugin_file     = $plugin_file;
		$this->plugin_basename = plugin_basename( $plugin_file );
		$this->slug            = $slug;
		$this->version         = $version;

		add_filter( 'pre_set_site_transient_update_plugins', [ $this, 'check_for_update' ] );
		add_filter( 'plugins_api', [ $this, 'plugin_info' ], 10, 3 );
		add_action( 'upgrader_process_complete', [ $this, 'after_update' ], 10, 2 );
	}

	/**
	 * Check the remote server for a newer version.
	 *
	 * @param object $transient The update_plugins transient.
	 * @return object Modified transient.
	 */
	public function check_for_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$remote = $this->remote_check();
		if ( ! $remote ) {
			return $transient;
		}

		if ( ! empty( $remote->new_version ) && version_compare( $this->version, $remote->new_version, '<' ) ) {
			$transient->response[ $this->plugin_basename ] = (object) [
				'slug'        => $this->slug,
				'plugin'      => $this->plugin_basename,
				'new_version' => $remote->new_version,
				'url'         => $remote->url ?? '',
				'package'     => $remote->package ?? '',
				'tested'      => $remote->tested ?? '',
				'requires'    => $remote->requires ?? '',
			];
		}

		return $transient;
	}

	/**
	 * Serve plugin info for the "View Details" modal in wp-admin.
	 *
	 * @param mixed  $result Default result.
	 * @param string $action API action.
	 * @param object $args   Request arguments.
	 * @return mixed Plugin info object or default result.
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( $action !== 'plugin_information' || ( $args->slug ?? '' ) !== $this->slug ) {
			return $result;
		}

		$remote = $this->remote_info();
		if ( ! $remote ) {
			return $result;
		}

		$remote->slug     = $this->slug;
		$remote->plugin   = $this->plugin_basename;
		$remote->sections = (array) ( $remote->sections ?? [] );

		return $remote;
	}

	/**
	 * Clear cached data after an update completes.
	 *
	 * @param object $upgrader WP_Upgrader instance.
	 * @param array  $options  Update options.
	 */
	public function after_update( $upgrader, $options ): void {
		if (
			isset( $options['action'], $options['type'] ) &&
			$options['action'] === 'update' &&
			$options['type'] === 'plugin'
		) {
			$plugins = $options['plugins'] ?? [];
			if ( in_array( $this->plugin_basename, $plugins, true ) ) {
				delete_transient( 'aodn_update_' . $this->slug );
				delete_transient( 'aodn_info_' . $this->slug );
			}
		}
	}

	/**
	 * Fetch full plugin info for the "View Details" modal. Cached for 12 hours.
	 *
	 * @return object|false Remote data or false on failure.
	 */
	private function remote_info() {
		$cache_key = 'aodn_info_' . $this->slug;
		$cached    = get_transient( $cache_key );

		if ( $cached !== false ) {
			return $cached;
		}

		$url = add_query_arg( [
			'slug' => $this->slug,
		], $this->api_url . '/api/v1/info' );

		$response = wp_remote_get( $url, [ 'timeout' => 15 ] );

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ) );
		if ( ! $data ) {
			return false;
		}

		set_transient( $cache_key, $data, 12 * HOUR_IN_SECONDS );

		return $data;
	}

	/**
	 * Query the update server. Results cached for 12 hours.
	 *
	 * @return object|false Remote data or false on failure.
	 */
	private function remote_check() {
		$cache_key = 'aodn_update_' . $this->slug;
		$cached    = get_transient( $cache_key );

		if ( $cached !== false ) {
			return $cached;
		}

		$url = add_query_arg( [
			'slug'    => $this->slug,
			'version' => $this->version,
		], $this->api_url . '/api/v1/check' );

		$response = wp_remote_get( $url, [ 'timeout' => 15 ] );

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ) );
		if ( ! $data ) {
			return false;
		}

		set_transient( $cache_key, $data, 12 * HOUR_IN_SECONDS );

		return $data;
	}
}
