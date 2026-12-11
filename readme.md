# Basit Çerez Onay

KVKK ve GDPR için hafif bir WordPress çerez onay eklentisi: çerez banner'ı, dört kategorili tercih paneli, kategori bazlı script engelleme ve onay kayıtları. jQuery bağımlılığı yoktur; ön yüz tamamen vanilla JS ile çalışır.

**Sürüm:** 1.0.0 · **Gereksinimler:** WordPress 6.0+, PHP 7.4+ · **Lisans:** GPL-2.0-or-later
**Geliştirici:** Abdullah KIVRAK — [abdullahki.com](https://abdullahki.com) · WordPress.org: [abdullahkitr0](https://profiles.wordpress.org/abdullahkitr0/)

> Bu eklenti hukuki uyumluluk **garantisi vermez**. Yalnızca onay toplama, tercihleri uygulama ve kayıt tutma için teknik araç sunar. Çerez envanterinizi ve politika metinlerinizi kendi hukuk danışmanınızla doğrulamalısınız.

## Özellikler

- **Banner:** alt/üst bar veya ortada modal; metin, renk ve köşe yuvarlaklığı ayarlanabilir.
- **Tercih paneli:** Zorunlu (kapatılamaz), Fonksiyonel, Analitik, Pazarlama — her kategorinin başlığı ve açıklaması düzenlenebilir.
- **Butonlar:** "Tümünü Kabul Et", "Tümünü Reddet", "Tercihleri Yönet". Reddet butonu kabul butonuyla eşit belirginliktedir; hiçbir kutu önceden işaretli gelmez.
- **Sabit tercih butonu** ve `[cerez_tercih_butonu]` shortcode'u ile panel her yerden açılabilir.
- **Onay saklama:** `bco_consent` first-party çerezinde JSON olarak 365 gün; isteğe bağlı `localStorage` yedeği.
- **Politika sürümü:** sürüm artırıldığında tüm ziyaretçilerden otomatik yeniden onay istenir.
- **Script engelleme:** scriptler önce `type="text/plain"` + `data-cerez-kategori` ile basılır, ilgili kategoriye onay gelince gerçek script olarak çalıştırılır.
- **Google Consent Mode v2:** `ad_storage`, `ad_user_data`, `ad_personalization`, `analytics_storage` sinyalleri varsayılan `denied`, onaya göre güncellenir.
- **Erişilebilirlik:** klavye gezinmesi, focus trap, `role="dialog"`, `aria-modal`, ESC ile kapatma, görünür odak halkaları.
- **Önbellek uyumlu:** banner HTML'i herkese aynı basılır; görünürlük tarayıcıdaki onay çerezine göre belirlenir.
- **Onay kayıtları:** özel tablo (`wp_bco_consent_log`), tarih filtresi, CSV dışa aktarma, saklama süresi sonunda günlük cron temizliği.
- **Gizlilik:** ham IP saklanmaz; tuzlanmış SHA-256 hash tutulur.

## Kurulum

1. `basit-cerez-onay` klasörünü `wp-content/plugins/` altına kopyalayın veya zip dosyasını **Eklentiler > Yeni Ekle > Eklenti Yükle** ekranından yükleyin.
2. Eklentiyi etkinleştirin. Varsayılan ayarlar ve onay kayıtları tablosu otomatik oluşturulur.
3. **Ayarlar > Çerez Onay** ekranından metinleri, renkleri ve kategori bazlı scriptleri girin.
4. Çerez/gizlilik politikanızı bir sayfa olarak yayınlayıp **Genel** sekmesinden seçin.

## Kullanım

- Kategori scriptleri **Scriptler** sekmesine `<script>` etiketleriyle birlikte yapıştırılır (örn. *Analitik – head*).
- Sabit butonu kapatmak için **Sabit tercih butonu konumu** alanını *Gizli* yapın; paneli yalnızca shortcode ile açın:

```text
[cerez_tercih_butonu]
```

- Onay kayıtlarını **Kayıtlar** sekmesinden filtreleyip CSV olarak indirebilirsiniz.

## Dosya Yapısı

```text
basit-cerez-onay.php              Eklenti başlığı, sabitler, sınıf yükleyici
includes/
  class-plugin.php                Çekirdek: hook kaydı, textdomain, gizlilik metni
  class-settings.php              Ayarlar, varsayılanlar, Settings API, sanitizasyon
  class-admin.php                 Yönetim menüsü, sekmeler, CSV dışa aktarma
  class-frontend.php              Banner, tercih paneli, script engelleme, shortcode
  class-consent-log.php           Kayıt tablosu, hash'li IP, saklama cron'u
  class-rest.php                  Onay kaydı REST ucu (nonce + rate limit)
  class-consent-list-table.php    WP_List_Table ile kayıt listesi
  class-activator.php             Aktivasyon, multisite, şema sürümü
assets/js|css/                    frontend.js, admin.js ve stiller
languages/                        .pot şablonu + en_US .po/.mo
uninstall.php                     İsteğe bağlı veri silme
```

Mimari: tek örnek (singleton) `\BasitCerezOnay\Plugin` sınıfı, PSR-4 olmayan `class-*.php` dosya adlandırması, tüm ayarlar tek `bco_settings` option'ında.

## Çeviri

Kaynak stringler Türkçedir; İngilizce çeviri `languages/basit-cerez-onay-en_US.po` ve derlenmiş `.mo` dosyasında bulunur. Yeni bir dil eklemek için:

```bash
msginit -i languages/basit-cerez-onay.pot -l tr_TR -o languages/basit-cerez-onay-tr_TR.po
msgfmt languages/basit-cerez-onay-tr_TR.po -o languages/basit-cerez-onay-tr_TR.mo
```

## Sık Sorulanlar

**Sayfa önbelleği kullanıyorum, çalışır mı?** Evet. Banner herkese aynı basılır; görünürlük tarayıcıdaki onaya göre belirlenir. Önbellekteki sayfanın REST nonce'u süresi dolduğunda yeni kayıt sunucuya ulaşmayabilir; çerez ve tercih davranışı etkilenmez.

**Google Analytics kodunu nereye ekleyeceğim?** *Scriptler* sekmesinde ilgili kategori alanına (örn. *Analitik – head*) script etiketleriyle yapıştırın.

**IP adresim saklanıyor mu?** Hayır, ham IP tutulmaz; tuzlanmış SHA-256 hash saklanır ve saklama süresi sonunda silinir.

## Lisans

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)

---

## English summary

Basit Çerez Onay is a lightweight WordPress cookie consent plugin for KVKK (Turkey) and GDPR: consent banner (bar or modal), a four-category preference panel (essential, functional, analytics, marketing), category-based script blocking via `type="text/plain"`, Google Consent Mode v2 signals, a `[cerez_tercih_butonu]` shortcode, and consent logging with hashed IPs, CSV export and automatic retention cleanup. No jQuery on the front end. Turkish is the source language; an English (`en_US`) translation ships in `languages/`. It provides technical tooling only and does not guarantee legal compliance.
