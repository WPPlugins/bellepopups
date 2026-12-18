<?php
/**
 * Plugin Name: BellePopups
 * Description: Guided, responsive, and accessible popups, banners, and notices without a complex builder.
 * Version: 0.3.51
 * Author: BelleWeb
 * Text Domain: bellepopups
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package BellePopups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BELLEPOPUPS_VERSION', '0.3.51' );
define( 'BELLEPOPUPS_BRAND_NAME', 'BellePopups' );
define( 'BELLEPOPUPS_FILE', __FILE__ );
define( 'BELLEPOPUPS_PATH', plugin_dir_path( __FILE__ ) );
define( 'BELLEPOPUPS_URL', plugin_dir_url( __FILE__ ) );

require_once BELLEPOPUPS_PATH . 'autoload.php';

\BellePopups\Plugin::instance()->init();
