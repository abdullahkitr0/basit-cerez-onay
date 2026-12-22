<?php
/**
 * Ön yüz: banner, tercih paneli, script engelleme ve Consent Mode.
 *
 * @package AbdullahkiBasitCerezOnay
 */

namespace AbdullahkiBasitCerezOnay;

defined( 'ABSPATH' ) || exit;

/**
 * Ön yüz bileşeni.
 */
class Frontend {

	/**
	 * Onay çerezinin adı.
	 *
	 * @var string
	 */
	const COOKIE_NAME = 'abdkco_consent';

	/**
	 * Ayarlar bileşeni.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Arayüzün bu istekte basılıp basılmadığı.
	 *
	 * @var bool
	 */
	private $markup_rendered = false;

	/**
	 * Kurucu.
	 *
	 * @param Settings $settings Ayarlar bileşeni.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_head', array( $this, 'print_head_placeholders' ), 20 );
		add_action( 'wp_body_open', array( $this, 'render_markup' ), 5 );
		add_action( 'wp_footer', array( $this, 'render_markup' ), 5 );
		add_action( 'wp_footer', array( $this, 'print_body_placeholders' ), 30 );
		add_shortcode( 'abdkco_cerez_tercih_butonu', array( $this, 'shortcode_button' ) );
	}

	/**
	 * Ön yüz çıktısının basılıp basılmayacağını belirler.
	 *
	 * @return bool
	 */
	private function should_output() {
		return ! is_admin() && ! is_feed() && ! is_embed() && ! wp_doing_ajax();
	}

	/**
	 * Stil ve betikleri yükler.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_output() ) {
			return;
		}

		wp_enqueue_style( 'abdkco-frontend', ABDKCO_URL . 'assets/css/frontend.css', array(), ABDKCO_VERSION );

		wp_enqueue_script( 'abdkco-frontend', ABDKCO_URL . 'assets/js/frontend.js', array(), ABDKCO_VERSION, true );

		$this->add_head_inline_script();

		wp_localize_script(
			'abdkco-frontend',
			'abdkcoData',
			array(
				'restUrl'        => esc_url_raw( rest_url( 'abdkco/v1/consent' ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'cookieName'     => self::COOKIE_NAME,
				'storageKey'     => 'abdkco_consent_backup',
				'policyVersion'  => (string) $this->settings->get( 'policy_version' ),
				'consentMode'    => (bool) $this->settings->get( 'consent_mode' ),
				'storageBackup'  => (bool) $this->settings->get( 'localstorage_backup' ),
				'logEnabled'     => true,
				'cookiePatterns' => array(
					'analytics' => array( '_ga', '_ga_*', '_gid', '_gat', '_gat_*', '_gcl_au', '_clck', '_clsk', '_hj*', '_pk_*', '_ym_*', '_ym_d', '_ym_uid', '_ym_isad' ),
					'marketing' => array( '_fbp', '_fbc', 'fr', 'IDE', 'test_cookie', 'MUID', '_uetsid', '_uetvid', '_gcl_*', '_scid', 'YSC', 'VISITOR_INFO1_LIVE', 'PREF' ),
				),
				'messages'       => array(
					'saved'     => __( 'Tercihleriniz kaydedildi.', 'abdullahki-basit-cerez-onay' ),
					'withdrawn' => __( 'Onayınız geri çekildi. İlgili çerezler temizlendi.', 'abdullahki-basit-cerez-onay' ),
				),
			)
		);
	}

	/**
	 * Head içine Consent Mode varsayılanlarını ve erken durum sınıfını ekler.
	 *
	 * Sayfa önbelleğiyle uyumludur: çıktı herkese aynıdır, durum tarayıcıda belirlenir.
	 *
	 * @return void
	 */
	private function add_head_inline_script() {
		wp_register_script( 'abdkco-head', false, array(), ABDKCO_VERSION, false );
		wp_enqueue_script( 'abdkco-head' );

		if ( $this->settings->get( 'consent_mode' ) ) {
			$consent_default = "window.dataLayer = window.dataLayer || [];\n"
				. "function gtag(){dataLayer.push(arguments);}\n"
				. "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'granted',security_storage:'granted',wait_for_update:500});";

			wp_add_inline_script( 'abdkco-head', $consent_default );
		}

		$version = wp_json_encode( (string) $this->settings->get( 'policy_version' ) );

		$early_class = '(function(){try{var m=document.cookie.match(/(?:^|;\s*)' . self::COOKIE_NAME . '=([^;]+)/);if(!m){return;}var d=JSON.parse(decodeURIComponent(m[1]));if(d&&d.cats&&String(d.v)===' . $version . '){document.documentElement.classList.add(\'abdkco-consent-ok\');}}catch(e){}})();';

		wp_add_inline_script( 'abdkco-head', $early_class );
	}

	/**
	 * Head içine engellenmiş scriptleri basar.
	 *
	 * @return void
	 */
	public function print_head_placeholders() {
		$this->print_placeholders( 'head' );
	}

	/**
	 * Body sonuna engellenmiş scriptleri basar.
	 *
	 * @return void
	 */
	public function print_body_placeholders() {
		$this->print_placeholders( 'body' );
	}

	/**
	 * Kategori bazlı scriptleri type="text/plain" olarak basar.
	 *
	 * @param string $position head veya body.
	 * @return void
	 */
	private function print_placeholders( $position ) {
		if ( ! $this->should_output() ) {
			return;
		}

		foreach ( array( 'functional', 'analytics', 'marketing' ) as $category ) {
			$raw = (string) $this->settings->get( 'script_' . $category . '_' . $position );

			if ( '' === trim( $raw ) ) {
				continue;
			}

			// Yalnızca unfiltered_html yetkisi olan bir kullanıcının kaydettiği, imzası doğrulanan içerik basılır.
			if ( ! Settings::script_is_trusted( 'script_' . $category . '_' . $position ) ) {
				continue;
			}

			echo "\n<!-- Abdullahki Basit Çerez Onay: " . esc_html( $category . ' (' . $position . ')' ) . " – onaya kadar engellendi -->\n";
			echo $this->prepare_blocked_scripts( $raw, $category ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Yönetici tarafından eklenen üçüncü taraf script kodudur (ör. analitik etiketi); yalnızca unfiltered_html yetkili kullanıcının kaydettiği ve imzası doğrulanan içerik basılır, kaçışlanırsa çalışmaz.
			echo "\n";
		}
	}

	/**
	 * Script bloklarını type="text/plain" ve kategori verisiyle işaretler.
	 *
	 * @param string $raw      Script bloğu.
	 * @param string $category Kategori anahtarı.
	 * @return string
	 */
	private function prepare_blocked_scripts( $raw, $category ) {
		$category = sanitize_key( $category );

		return preg_replace_callback(
			'/<script\b([^>]*)>/i',
			function ( $matches ) use ( $category ) {
				// Mevcut type özniteliğini kaldırıp engelleyici türü ekle.
				$attributes = preg_replace( '/\btype\s*=\s*(["\'])[^"\']*\1/i', '', $matches[1] );

				return '<script type="text/plain" data-cerez-kategori="' . $category . '"' . $attributes . '>';
			},
			$raw
		);
	}

	/**
	 * Banner, sabit buton ve tercih panelini basar.
	 *
	 * @return void
	 */
	public function render_markup() {
		if ( $this->markup_rendered || ! $this->should_output() ) {
			return;
		}

		$this->markup_rendered = true;

		$type     = 'modal' === $this->settings->get( 'banner_type' ) ? 'modal' : 'bar';
		$position = (string) $this->settings->get( 'bar_position' );
		if ( ! in_array( $position, array( 'bottom', 'top', 'left', 'right' ), true ) ) {
			$position = 'bottom';
		}

		$reopen_position = (string) $this->settings->get( 'reopen_position' );
		if ( ! in_array( $reopen_position, array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' ), true ) ) {
			$reopen_position = '';
		}

		$style = sprintf(
			'--abdkco-bg:%1$s;--abdkco-text:%2$s;--abdkco-primary:%3$s;--abdkco-secondary:%4$s;--abdkco-radius:%5$dpx;',
			esc_attr( $this->settings->get( 'color_bg' ) ),
			esc_attr( $this->settings->get( 'color_text' ) ),
			esc_attr( $this->settings->get( 'color_primary' ) ),
			esc_attr( $this->settings->get( 'color_secondary' ) ),
			(int) $this->settings->get( 'radius' )
		);
		?>
		<div id="abdkco-root" class="abdkco-root" style="<?php echo esc_attr( $style ); ?>">
			<p class="abdkco-sr-only" role="status" aria-live="polite"></p>

			<div id="abdkco-banner" class="abdkco-banner abdkco-banner--<?php echo esc_attr( $type ); ?> abdkco-pos-<?php echo esc_attr( $position ); ?>" role="region" aria-label="<?php esc_attr_e( 'Çerez onayı', 'abdullahki-basit-cerez-onay' ); ?>">
				<div class="abdkco-banner__inner">
					<div class="abdkco-banner__text">
						<p class="abdkco-banner__title"><?php echo esc_html( $this->settings->get( 'banner_title' ) ); ?></p>
						<p class="abdkco-banner__desc"><?php echo wp_kses_post( $this->settings->get( 'banner_description' ) ); ?><?php echo $this->policy_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Kendi ürettiğimiz kaçışlı bağlantı. ?></p>
					</div>
					<div class="abdkco-banner__actions">
						<button type="button" class="abdkco-btn abdkco-btn--primary" data-abdkco-action="accept"><?php echo esc_html( $this->settings->get( 'btn_accept' ) ); ?></button>
						<button type="button" class="abdkco-btn abdkco-btn--secondary" data-abdkco-action="reject"><?php echo esc_html( $this->settings->get( 'btn_reject' ) ); ?></button>
						<button type="button" class="abdkco-btn abdkco-btn--link" data-abdkco-action="open-panel"><?php echo esc_html( $this->settings->get( 'btn_manage' ) ); ?></button>
					</div>
				</div>
			</div>

			<?php if ( '' !== $reopen_position ) : ?>
				<button type="button" class="abdkco-reopen abdkco-reopen--<?php echo esc_attr( $reopen_position ); ?>" data-abdkco-action="open-panel"><?php echo esc_html( $this->settings->get( 'reopen_text' ) ); ?></button>
			<?php endif; ?>

			<div id="abdkco-panel" class="abdkco-panel" role="dialog" aria-modal="true" aria-labelledby="abdkco-panel-title" hidden>
				<div class="abdkco-panel__overlay" data-abdkco-action="close-panel"></div>
				<div class="abdkco-panel__dialog">
					<h2 id="abdkco-panel-title" class="abdkco-panel__title" tabindex="-1"><?php echo esc_html( $this->settings->get( 'panel_title' ) ); ?></h2>
					<p class="abdkco-panel__desc"><?php echo esc_html( $this->settings->get( 'panel_description' ) ); ?></p>
					<ul class="abdkco-cats">
						<?php
						$this->render_category( 'necessary' );
						$this->render_category( 'functional' );
						$this->render_category( 'analytics' );
						$this->render_category( 'marketing' );
						?>
					</ul>
					<div class="abdkco-panel__actions">
						<button type="button" class="abdkco-btn abdkco-btn--link" data-abdkco-action="withdraw"><?php echo esc_html( $this->settings->get( 'btn_withdraw' ) ); ?></button>
						<button type="button" class="abdkco-btn abdkco-btn--secondary" data-abdkco-action="close-panel"><?php echo esc_html( $this->settings->get( 'btn_close' ) ); ?></button>
						<button type="button" class="abdkco-btn abdkco-btn--primary" data-abdkco-action="save"><?php echo esc_html( $this->settings->get( 'btn_save' ) ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Tek bir kategori satırı çizer.
	 *
	 * @param string $key Kategori anahtarı.
	 * @return void
	 */
	private function render_category( $key ) {
		$required = 'necessary' === $key;
		?>
		<li class="abdkco-cat">
			<span class="abdkco-cat__switch">
				<input type="checkbox" id="abdkco-cat-<?php echo esc_attr( $key ); ?>" data-abdkco-cat="<?php echo esc_attr( $key ); ?>" <?php checked( true, $required ); ?> <?php disabled( true, $required ); ?> />
				<span class="abdkco-cat__track" aria-hidden="true"></span>
			</span>
			<span class="abdkco-cat__text">
				<label class="abdkco-cat__name" for="abdkco-cat-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $this->settings->get( 'cat_' . $key . '_title' ) ); ?></label>
				<span class="abdkco-cat__desc"><?php echo esc_html( $this->settings->get( 'cat_' . $key . '_desc' ) ); ?></span>
			</span>
		</li>
		<?php
	}

	/**
	 * Politika sayfası bağlantısını üretir.
	 *
	 * @return string Kaçışlanmış HTML veya boş dize.
	 */
	private function policy_link() {
		$page_id = (int) $this->settings->get( 'policy_page_id' );

		if ( $page_id < 1 ) {
			return '';
		}

		$url = get_permalink( $page_id );

		if ( ! $url ) {
			return '';
		}

		return sprintf(
			' <a class="abdkco-policy-link" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( $url ),
			esc_html( $this->settings->get( 'policy_link_text' ) )
		);
	}

	/**
	 * [abdkco_cerez_tercih_butonu] shortcode çıktısı.
	 *
	 * @param array $atts Kısa kod öznitelikleri.
	 * @return string
	 */
	public function shortcode_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'metin' => '',
			),
			$atts,
			'abdkco_cerez_tercih_butonu'
		);

		$label = '' !== $atts['metin'] ? sanitize_text_field( $atts['metin'] ) : $this->settings->get( 'reopen_text' );

		// Buton banner dışında (içerik içinde) basıldığı için renk değişkenlerini kendisi taşır.
		$style = sprintf(
			'--abdkco-bg:%1$s;--abdkco-text:%2$s;--abdkco-primary:%3$s;--abdkco-secondary:%4$s;--abdkco-radius:%5$dpx;',
			esc_attr( $this->settings->get( 'color_bg' ) ),
			esc_attr( $this->settings->get( 'color_text' ) ),
			esc_attr( $this->settings->get( 'color_primary' ) ),
			esc_attr( $this->settings->get( 'color_secondary' ) ),
			(int) $this->settings->get( 'radius' )
		);

		return sprintf(
			'<button type="button" class="abdkco-root abdkco-btn abdkco-btn--secondary abdkco-shortcode-btn" style="%1$s" data-abdkco-action="open-panel">%2$s</button>',
			esc_attr( $style ),
			esc_html( $label )
		);
	}
}
