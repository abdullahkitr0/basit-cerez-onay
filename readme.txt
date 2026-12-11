=== Basit Çerez Onay ===
Contributors: abdullahkitr0
Tags: cookies, cookie consent, gdpr, kvkk, consent
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Author URI: https://abdullahki.com


KVKK ve GDPR için çerez onay banner'ı, çerez tercih paneli, kategori bazlı script engelleme ve onay kayıtları sunar.

== Description ==

Basit Çerez Onay, teknik bilgisi olmayan site sahiplerinin birkaç dakikada çerez onay akışı kurmasını sağlayan hafif bir eklentidir.

**Öne çıkan özellikler:**

* Alt/üst bar veya ortada modal çerez onay banner'ı.
* Dört kategorili tercih paneli: Zorunlu (kapatılamaz), Fonksiyonel, Analitik, Pazarlama.
* "Tümünü Kabul Et", "Tümünü Reddet" ve "Tercihleri Yönet" butonları. Reddet butonu kabul butonu kadar belirgindir; hiçbir kutu önceden işaretli gelmez.
* Sabit "Çerez Tercihlerini Değiştir" butonu ve `[cerez_tercih_butonu]` shortcode'u.
* Onay first-party bir çerezde (bco_consent) JSON olarak 12 ay saklanır; isteğe bağlı localStorage yedeği.
* Politika sürümü artırıldığında ziyaretçilerden otomatik olarak yeniden onay istenir.
* Kategori bazlı script engelleme: scriptler önce `type="text/plain"` olarak basılır, onay gelince gerçek script'e dönüştürülür.
* Google Consent Mode v2 desteği (ad_storage, analytics_storage, ad_user_data, ad_personalization).
* Erişilebilirlik: klavye gezinmesi, focus trap, `role="dialog"`, `aria-modal`, ESC ile kapatma, görünür odak halkaları.
* Cache eklentileriyle uyumlu: banner HTML'i herkese aynı basılır, görünürlük tarayıcıdaki onay çerezine göre anında belirlenir; onayı olan ziyaretçi banner'ı hiç görmez.
* Onay kayıtları: özel veritabanı tablosu, tarih filtresi, CSV dışa aktarma ve otomatik temizlik.
* Ham IP adresi saklanmaz; yalnızca tuzlanmış SHA-256 hash tutulur.

**Yasal sınır:** Bu eklenti KVKK/GDPR uyumluluğu **garantisi vermez**. Yalnızca çerez onayı toplamak, tercihleri uygulamak ve kayıt tutmak için teknik araç sunar. Sitenizin çerez envanterini, politikalarını ve kayıtlarını kendi hukuk danışmanınızla doğrulamanız gerekir.

== Installation ==

1. Eklenti klasörünü `wp-content/plugins/basit-cerez-onay` altına yükleyin veya zip dosyasını Eklentiler > Yeni Ekle ekranından yükleyin.
2. Eklentiyi etkinleştirin. Etkinleştirmede varsayılan ayarlar ve onay kayıtları tablosu otomatik oluşturulur.
3. **Ayarlar > Çerez Onay** sayfasından metinleri, renkleri ve kategori bazlı scriptleri girin.
4. Çerez/gizlilik politikanızı bir sayfa olarak yayınlayıp Genel sekmesinden seçin.
5. İsterseniz `[cerez_tercih_butonu]` shortcode'unu footer veya bir sayfaya ekleyerek panelin her yerden açılmasını sağlayın.

== Frequently Asked Questions ==

= Eklenti KVKK/GDPR uyumluluğu garanti eder mi? =

Hayır. Eklenti yalnızca teknik araç sunar (onay toplama, tercih yönetimi, script engelleme, kayıt). Hukuki uyumluluk; çerez envanterinize, politika metinlerinize ve süreçlerinize bağlıdır.

= Onay kayıtlarında IP adresim saklanıyor mu? =

Ham IP adresi saklanmaz. IP adresi, sitenin tuzuyla SHA-256 hash'lenerek saklanır. Kayıtlar Ayarlar > Çerez Onay > Kayıtlar sekmesindeki saklama süresi sonunda günlük cron göreviyle silinir.

= Sayfa önbelleği kullanıyorum, çalışır mı? =

Evet. Banner HTML'i tüm ziyaretçiler için aynı basılır; görünürlük ve script çalıştırma tarayıcıdaki onay çerezine göre yapılır. Not: Önbelleğe alınmış bir sayfadaki REST nonce süresi dolduğunda yeni onay kaydı sunucuya ulaşamayabilir; kullanıcı deneyimi ve çerez saklama bundan etkilenmez.

= Google Analytics / Ads kodunu nereye ekleyeceğim? =

Ayarlar > Çerez Onay > Scriptler sekmesindeki ilgili kategori alanına (örn. Analitik – head) script etiketleriyle birlikte yapıştırın. Consent Mode v2 açıksa gtag sinyalleri varsayılan olarak "denied" gönderilir ve onaya göre güncellenir.

= Reddet butonu kabul butonundan daha az belirgin mi? =

Hayır. İki buton aynı boyut ve yazı ağırlığındadır; reddet butonu ikincil renkle ama eşit belirginlikte gösterilir. Hiçbir kutu önceden işaretli gelmez.

== Screenshots ==

1. Çerez onay banner'ı (alt bar).
2. Dört kategorili tercih paneli.
3. Yönetim paneli – sekmeli ayar sayfası.
4. Onay kayıtları listesi.

== Changelog ==

= 1.0.0 =
* İlk sürüm: banner, tercih paneli, script engelleme, Consent Mode v2, onay kayıtları, CSV dışa aktarma ve otomatik temizlik.
