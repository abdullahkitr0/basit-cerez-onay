<?php
/**
 * Yönetim paneli: sekmeli ayar sayfası, kayıt listesi ve CSV dışa aktarma.
 *
 * @package BasitCerezOnay
 */

namespace BasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Yönetim paneli bileşeni.
 */
class Admin {

	/**
	 * Ayarlar bileşeni.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Onay kaydı bileşeni.
	 *
	 * @var Consent_Log
	 */
	private $consent_log;

	/**
	 * Kurucu.
	 *
	 * @param Settings    $settings    Ayarlar bileşeni.
	 * @param Consent_Log $consent_log Kayıt bileşeni.
	 */
	public function __construct( Settings $settings, Consent_Log $consent_log ) {
		$this->settings    = $settings;
		$this->consent_log = $consent_log;
	}

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( 'BasitCerezOnay\Settings', 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_bco_export_csv', array( $this, 'export_csv' ) );
		add_filter( 'plugin_action_links_' . BASIT_CEREZ_ONAY_BASENAME, array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Ayarlar menüsüne sayfa ekler.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'Çerez Onay Ayarları', 'basit-cerez-onay' ),
			__( 'Çerez Onay', 'basit-cerez-onay' ),
			'manage_options',
			'bco-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Eklenti satırına "Ayarlar" bağlantısı ekler.
	 *
	 * @param array $links Mevcut bağlantılar.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=bco-settings' ) ),
			esc_html__( 'Ayarlar', 'basit-cerez-onay' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Varlıkları yalnızca eklenti sayfasında yükler.
	 *
	 * @param string $hook_suffix Geçerli sayfa.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_bco-settings' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'bco-admin', BASIT_CEREZ_ONAY_URL . 'assets/css/admin.css', array( 'wp-color-picker' ), BASIT_CEREZ_ONAY_VERSION );
		wp_enqueue_script( 'bco-admin', BASIT_CEREZ_ONAY_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), BASIT_CEREZ_ONAY_VERSION, true );
	}

	/**
	 * Sekme tanımları.
	 *
	 * @return array
	 */
	private function tabs() {
		return array(
			'general'    => __( 'Genel', 'basit-cerez-onay' ),
			'texts'      => __( 'Metinler', 'basit-cerez-onay' ),
			'appearance' => __( 'Görünüm', 'basit-cerez-onay' ),
			'scripts'    => __( 'Scriptler', 'basit-cerez-onay' ),
			'logs'       => __( 'Kayıtlar', 'basit-cerez-onay' ),
		);
	}

	/**
	 * Geçerli sekmeyi belirler.
	 *
	 * @return string
	 */
	private function current_tab() {
		$tabs = $this->tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Salt okunur sekme seçimi.

		return array_key_exists( $tab, $tabs ) ? $tab : 'general';
	}

	/**
	 * Ayar sayfasını çizer.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tab  = $this->current_tab();
		$tabs = $this->tabs();
		?>
		<div class="wrap bco-admin">
			<h1><?php echo esc_html__( 'Çerez Onay Ayarları', 'basit-cerez-onay' ); ?></h1>

			<?php settings_errors( Settings::OPTION ); ?>

			<div class="notice notice-warning inline bco-admin__disclaimer">
				<p>
					<strong><?php echo esc_html__( 'Yasal uyarı:', 'basit-cerez-onay' ); ?></strong>
					<?php echo esc_html__( 'Bu eklenti KVKK/GDPR uyumluluğu garantisi vermez; yalnızca çerez onayı toplamak için teknik araç sunar. Sitenizin çerez envanterini, politikalarını ve kayıtlarını kendi hukuk danışmanınızla doğrulamanız gerekir.', 'basit-cerez-onay' ); ?>
				</p>
			</div>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
					<a class="nav-tab <?php echo $tab === $tab_key ? 'nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( admin_url( 'options-general.php?page=bco-settings&tab=' . $tab_key ) ); ?>">
						<?php echo esc_html( $tab_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( 'logs' === $tab ) {
				$this->render_logs_tab();
			} else {
				$this->render_settings_tab( $tab );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Ayar formu sekmelerini çizer.
	 *
	 * @param string $tab Sekme anahtarı.
	 * @return void
	 */
	private function render_settings_tab( $tab ) {
		if ( 'scripts' === $tab ) {
			?>
			<div class="bco-admin__card bco-admin__help">
				<p><?php echo esc_html__( 'Scriptleri olduğu gibi (script etiketleriyle birlikte) yapıştırın. Eklenti bunları önce type="text/plain" olarak basar; ziyaretçi ilgili kategoriye onay verdiğinde gerçek script olarak çalıştırır. Onay verilmeden hiçbir script yüklenmez.', 'basit-cerez-onay' ); ?></p>
				<p><?php echo esc_html__( 'Google Consent Mode v2 açıksa gtag sinyalleri varsayılan olarak "denied" gönderilir ve onaya göre güncellenir. Google Analytics/Ads kodunu yine bu alana eklemelisiniz.', 'basit-cerez-onay' ); ?></p>
			</div>
			<?php
		}

		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="bco-admin__card">
			<?php
			settings_fields( Settings::OPTION );
			do_settings_sections( 'bco-' . $tab );
			submit_button( __( 'Ayarları Kaydet', 'basit-cerez-onay' ) );
			?>
		</form>
		<?php
	}

	/**
	 * Kayıtlar sekmesini çizer.
	 *
	 * @return void
	 */
	private function render_logs_tab() {
		$from = isset( $_GET['bco_from'] ) ? sanitize_text_field( wp_unslash( $_GET['bco_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$to   = isset( $_GET['bco_to'] ) ? sanitize_text_field( wp_unslash( $_GET['bco_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Saklama süresi ayarı.
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="bco-admin__card">
			<?php
			settings_fields( Settings::OPTION );
			do_settings_sections( 'bco-logs' );
			submit_button( __( 'Ayarları Kaydet', 'basit-cerez-onay' ) );
			?>
		</form>

		<div class="bco-admin__card">
			<div class="bco-log-actions">
				<form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">
					<input type="hidden" name="page" value="bco-settings" />
					<input type="hidden" name="tab" value="logs" />
					<label for="bco-from" class="screen-reader-text"><?php esc_html_e( 'Başlangıç tarihi', 'basit-cerez-onay' ); ?></label>
					<input type="date" id="bco-from" name="bco_from" value="<?php echo esc_attr( $from ); ?>" />
					<label for="bco-to" class="screen-reader-text"><?php esc_html_e( 'Bitiş tarihi', 'basit-cerez-onay' ); ?></label>
					<input type="date" id="bco-to" name="bco_to" value="<?php echo esc_attr( $to ); ?>" />
					<?php submit_button( __( 'Filtrele', 'basit-cerez-onay' ), 'secondary', 'submit', false ); ?>
					<?php if ( '' !== $from || '' !== $to ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'options-general.php?page=bco-settings&tab=logs' ) ); ?>"><?php esc_html_e( 'Filtreyi temizle', 'basit-cerez-onay' ); ?></a>
					<?php endif; ?>
				</form>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bco_export_csv" />
					<input type="hidden" name="bco_from" value="<?php echo esc_attr( $from ); ?>" />
					<input type="hidden" name="bco_to" value="<?php echo esc_attr( $to ); ?>" />
					<?php wp_nonce_field( 'bco_export_csv' ); ?>
					<?php submit_button( __( 'CSV olarak indir', 'basit-cerez-onay' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<?php
			require_once BASIT_CEREZ_ONAY_PATH . 'includes/class-consent-list-table.php';

			$table = new Consent_List_Table( $this->consent_log );
			$table->prepare_items();
			$table->display();
			?>
		</div>
		<?php
	}

	/**
	 * Onay kayıtlarını CSV olarak indirir.
	 *
	 * @return void
	 */
	public function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Bu işlem için yetkiniz yok.', 'basit-cerez-onay' ), 403 );
		}

		check_admin_referer( 'bco_export_csv' );

		$from = isset( $_POST['bco_from'] ) ? sanitize_text_field( wp_unslash( $_POST['bco_from'] ) ) : '';
		$to   = isset( $_POST['bco_to'] ) ? sanitize_text_field( wp_unslash( $_POST['bco_to'] ) ) : '';

		$rows = $this->consent_log->get_rows(
			array(
				'from'     => $from,
				'to'       => $to,
				'per_page' => 5000,
				'page'     => 1,
			)
		);

		$filename = 'bco-consent-log-' . gmdate( 'Ymd-His' ) . '.csv';

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );

		// Excel'in Türkçe karakterleri doğru okuması için UTF-8 BOM.
		echo "\xEF\xBB\xBF";
		fputcsv( $output, array( 'ID', 'Tarih (UTC)', 'Onay Kimliği', 'Kategoriler', 'Politika Sürümü', 'Eylem', 'IP Hash', 'User Agent' ) );

		foreach ( $rows as $row ) {
			fputcsv(
				$output,
				array(
					$row->id,
					$row->created_at,
					$row->consent_id,
					$row->categories,
					$row->policy_version,
					$row->action,
					$row->ip_hash,
					$row->user_agent,
				)
			);
		}

		exit;
	}
}
