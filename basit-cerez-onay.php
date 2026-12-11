<?php
/**
 * Plugin Name:       Basit Çerez Onay
 * Plugin URI:        https://github.com/abdullahkitr0/basit-cerez-onay
 * Description:       KVKK ve GDPR için çerez onay banner'ı, tercih paneli, kategori bazlı script engelleme ve onay kayıtları sunar. Hukuki uyumluluk garantisi vermez, yalnızca teknik araç sağlar.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Abdullah KIVRAK
 * Author URI:        https://abdullahki.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       basit-cerez-onay
 * Domain Path:       /languages
 *
 * @package BasitCerezOnay
 */

defined( 'ABSPATH' ) || exit;

define( 'BASIT_CEREZ_ONAY_VERSION', '1.0.0' );
define( 'BASIT_CEREZ_ONAY_FILE', __FILE__ );
define( 'BASIT_CEREZ_ONAY_PATH', plugin_dir_path( __FILE__ ) );
define( 'BASIT_CEREZ_ONAY_URL', plugin_dir_url( __FILE__ ) );
define( 'BASIT_CEREZ_ONAY_BASENAME', plugin_basename( __FILE__ ) );

// Sınıf dosyalarını yükle.
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-settings.php';
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-consent-log.php';
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-rest.php';
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-frontend.php';
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-admin.php';
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-activator.php';
require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-plugin.php';

// Etkinleştirme / devre dışı bırakma kancaları.
register_activation_hook( __FILE__, array( '\BasitCerezOnay\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\BasitCerezOnay\Activator', 'deactivate' ) );

// Eklentiyi WordPress hazır olduğunda başlat.
add_action( 'plugins_loaded', array( '\BasitCerezOnay\Plugin', 'instance' ) );
