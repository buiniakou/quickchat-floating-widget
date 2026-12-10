<?php
/**
 * Plugin Name: QuickChat Floating Widget
 * Plugin URI: https://github.com/buiniakou/quickchat-floating-widget
 * Description: A lightweight floating contact menu with selectable channels, a contact form and business hours.
 * Version: 1.3.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Yahor Buiniakou
 * Author URI: https://github.com/buiniakou
 * License: GPL-2.0-or-later
 * Text Domain: quickchat-floating-widget
 *
 * @package QuickChatFloatingWidget
 * @author  Yahor Buiniakou
 */

defined( 'ABSPATH' ) || exit;

define( 'QCW_VERSION', '1.3.0' );
define( 'QCW_FILE', __FILE__ );
define( 'QCW_AUTHOR', 'Yahor Buiniakou' );
define( 'QCW_AUTHOR_URI', 'https://github.com/buiniakou' );

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/stats.php';

register_activation_hook( __FILE__, 'qcw_stats_install' );

if ( wp_doing_ajax() ) {
	require_once __DIR__ . '/includes/contact.php';
} elseif ( is_admin() ) {
	require_once __DIR__ . '/admin/settings-page.php';
} else {
	require_once __DIR__ . '/includes/widget.php';
}
