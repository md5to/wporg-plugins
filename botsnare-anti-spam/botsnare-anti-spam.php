<?php
/**
 * Plugin Name:       BotSnare Anti-Spam
 * Plugin URI:        https://md5to.com/plugins/
 * Description:       Captcha-free anti-spam for comments, Contact Form 7, WPForms, WooCommerce and WordPress registration: honeypot, time trap, JavaScript token and rate limits.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            MD5TO
 * Author URI:        https://md5to.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       botsnare-anti-spam
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION = '1.0.0';
const FILE    = __FILE__;

/**
 * Plugin directory with trailing slash.
 *
 * @return string
 */
function dir_path() {
	return plugin_dir_path( FILE );
}

/**
 * Plugin URL with trailing slash.
 *
 * @return string
 */
function url() {
	return plugin_dir_url( FILE );
}

require_once __DIR__ . '/includes/class-options.php';
require_once __DIR__ . '/includes/class-visitor.php';
require_once __DIR__ . '/includes/class-journal.php';
require_once __DIR__ . '/includes/class-shield.php';
require_once __DIR__ . '/includes/class-integrations.php';
require_once __DIR__ . '/includes/class-admin.php';

register_activation_hook( __FILE__, array( Journal::class, 'install' ) );
register_deactivation_hook( __FILE__, array( Journal::class, 'unschedule' ) );

add_action(
	'plugins_loaded',
	static function () {
		Journal::maybe_upgrade();
		Shield::boot();
		Integrations::boot();
		if ( is_admin() ) {
			Admin::boot();
		}
	}
);
