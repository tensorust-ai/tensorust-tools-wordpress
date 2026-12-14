<?php
/**
 * Plugin Name:       Tensorust Tools
 * Plugin URI:        https://github.com/tensorust-ai/tensorust-tools-wordpress
 * Description:       Blocks and shortcodes for live LLM API price tables, an LLM cost calculator, a US restricted-party name check, a drone flight-restriction (TFR) map and embeddable Tensorust tools.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Tensorust LLC
 * Author URI:        https://tensorust.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tensorust-tools
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TENSORUST_TOOLS_VERSION', '1.0.0' );
define( 'TENSORUST_TOOLS_FILE', __FILE__ );
define( 'TENSORUST_TOOLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'TENSORUST_TOOLS_URL', plugin_dir_url( __FILE__ ) );

require_once TENSORUST_TOOLS_DIR . 'includes/class-tensorust-tools-settings.php';
require_once TENSORUST_TOOLS_DIR . 'includes/class-tensorust-tools-api.php';
require_once TENSORUST_TOOLS_DIR . 'includes/class-tensorust-tools-render.php';
require_once TENSORUST_TOOLS_DIR . 'includes/class-tensorust-tools-rest.php';
require_once TENSORUST_TOOLS_DIR . 'includes/class-tensorust-tools-plugin.php';

Tensorust_Tools_Plugin::init();
