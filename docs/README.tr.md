# OpenBuilder

[English](../README.md) · **Türkçe** · [Deutsch](README.de.md) · [Español](README.es.md) · [Français](README.fr.md)

Ücretsiz Elementor eklentisi için ücretsiz, GPL lisanslı bir eklenti: tema
oluşturucu, formlar, açılır pencereler, döngü şablonları, dinamik etiketler,
WooCommerce bileşenleri, özel kod, özel yazı tipleri ve simgeler.

Ücretli eklentiyle kurulmuş bir site, o eklenti kapatıldıktan sonra da
çalışmaya devam eder: OpenBuilder aynı bileşen adlarını, ayar anahtarlarını,
şablon türlerini, koşul dizinini, açılır pencere ayarlarını, form alanlarını ve
dinamik etiket adlarını okur. Hiçbir şey dönüştürülmez.

OpenBuilder bağımsız bir projedir ve Elementor Ltd. ile bir bağı yoktur.

## Durum

Sürüm 0.1.0, geliştirme aşamasında, henüz yayımlanmadı. WordPress 7.2, PHP 8.3
ve Elementor 4.4.3 üzerinde, 292 entegrasyon testiyle denendi.

## Neler var

- **Tema Oluşturucu:** üst kısım, alt kısım, tekil, arşiv, arama sonuçları,
  404, bölüm, ürün, ürün arşivi ve döngü öğesi şablonları; görüntüleme
  koşulları ve tema konumlarıyla birlikte. Koşullar Tema Oluşturucu ekranından
  ya da editörün içinden düzenlenir.
- **Kit aktarımı:** ücretli eklenti olmadan Elementor kitleriyle tema
  şablonlarını ve görüntüleme koşullarını dışa aktarma, içe aktarma ve geri alma.
- **Yönetim ekranları:** ortak, ince bir başlıkla tam genişlikte düzen.
- **Bileşenler:** ücretli eklentinin 113 klasik bileşen adı, WooCommerce
  bileşenleri dahil, aynı ayar anahtarlarıyla.
- **Formlar:** form bileşeni, alan türleri ve çok adımlı formlar. Gönderim
  sonrası eylemler: e-posta, e-posta 2, yönlendirme, webhook, Slack, Discord,
  etkinlik günlüğü, CF7DB, açılır pencere, kayıt toplama ve e-posta pazarlama
  servisleri Mailchimp, ActiveCampaign, GetResponse, ConvertKit, MailerLite,
  Drip ve MailPoet. Süzgeçleri, toplu işlemleri ve CSV dışa aktarımı olan bir form kayıtları
  ekranı.
- **Açılır pencereler:** tetikleyiciler, zamanlama kuralları ve görüntüleme
  koşulları.
- **Döngü:** döngü şablonları, Döngü Izgarası, Döngü Karuseli, taksonomi
  süzgeci ve arama.
- **Dinamik etiketler:** ücretli eklentinin 59 etiket adı, ACF ve SCF
  etiketleri, 12 ek `ob-*` etiketi ve çıktı seçenekleri (yedek değer, kısaltma,
  bul ve değiştir, biçim).
- **Efektler:** öğe görüntüleme koşulları (13 ek koşulla), hareket efektleri,
  yapışkan öğeler, kaydırma tutturma ve sayfa geçişleri.
- **Site araçları:** özel CSS, özel öznitelikler, özel kod, özel yazı tipleri
  ve simge setleri, rol yöneticisi (yalnızca içerik düzenleme), modül
  anahtarları, geçiş taraması ve WP-CLI komutları.
- **Mevcut özel kodlar çalışmaya devam eder:** ücretli eklentinin form, tema
  koşulu ve açılır pencere kancaları özgün adlarıyla tetiklenir. Ayrıntılar
  [geliştirici kılavuzunda](developers.tr.md).

## Gereksinimler

- WordPress 6.8 veya üstü, PHP 7.4 veya üstü
- Ücretsiz Elementor eklentisi, 3.30 veya üstü (4.4.3'e kadar denendi)

## Kurulum

1. Ücretsiz Elementor eklentisini kurup etkinleştirin.
2. `openbuilder` klasörünü `wp-content/plugins/` içine kopyalayın ve
   OpenBuilder'ı etkinleştirin.
3. Yönetim menüsünden **OpenBuilder**'ı açın.

## Ücretli eklentiden geçiş

1. OpenBuilder'ı ücretli eklentinin yanında etkinleştirin. Bu durumda
   OpenBuilder kenara çekilir ve yalnızca kendi ekranlarını gösterir.
2. **OpenBuilder > Geçiş denetimi** ekranını açıp taramayı çalıştırın.
   Sayfalarınızın kullandığı ücretli bileşenleri ve özellikleri, bunlardan
   hangilerini OpenBuilder'ın çizdiğini listeler. Hiçbir şey değiştirilmez.
3. Ücretli eklentiyi devre dışı bırakın. Şablonlarınız, açılır pencereleriniz,
   formlarınız ve koşullarınız olduğu gibi kullanılır.
4. E-posta pazarlama form eylemleri API anahtarlarını **Elementor > Ayarlar >
   Entegrasyonlar** bölümünden okur. Oraya daha önce kaydedilen anahtarlar
   çalışmaya devam eder.

Hiçbir şey dönüştürülmediği için istediğiniz zaman geri dönebilirsiniz.

## Diller

- İngilizce (kaynak) ve Türkçe (tam, 3.991 metin).
- Almanca, İspanyolca ve Fransızca: OpenBuilder'a özgü metinler (3.623) makine
  destekli çevrildi; henüz ana dili bu dil olan biri tarafından gözden
  geçirilmedi. Elementor ile ortak etiketler Elementor'un dil paketinden gelir.
- Diğer bütün dillerde ortak etiketler Elementor'un dil paketinden alınır.
  OpenBuilder'a özgü metinler o dillerde şimdilik İngilizce kalır.
- Yeni bir dil eklemek için `languages/openbuilder.pot` dosyasını çevirin.
  Ayrıntılar: [Çeviriler](developers.tr.md#çeviriler).

## Belgeler

- [Geliştirici kılavuzu](developers.tr.md) ([English](developers.md)):
  kancalar, ücretli eklenti kancalarıyla uyumluluk, modül anahtarları, WP-CLI,
  e-posta pazarlama servisleri ve çeviriler
- [Şablon kitaplığı](template-library.md) (İngilizce)
- [Kaldırılan yükseltme tanıtımları](promotions.md) (İngilizce)
- [Değişiklik günlüğü](../CHANGELOG.md) (İngilizce)
- [Üçüncü taraf içerikler](../THIRD-PARTY.md) (İngilizce)

## Bilinen eksikler

- Bir şablonun koşul penceresi editörde şablonun ayarlarından açılır. Yayımla
  menüsünde yer almaz ve ilk yayımlamadan sonra kendiliğinden sunulmaz.
- Notlar ve genel bileşen düzenleme akışı yok.
- Ücretli eklentinin form kayıtları için kendi REST yolları sunulmuyor.
  OpenBuilder'ın uçları `openbuilder/v1/submissions` altındadır.
- E-posta pazarlama eylemleri, servis yanıtlarının taklit edildiği testlerle
  denendi. Gerçek hesaplarla henüz çalıştırılmadı.
- Betikler ve stiller küçültülmüş olarak gelir (`*.min.js`, `*.min.css`).
  `SCRIPT_DEBUG` açıkken okunabilir kaynak dosyalar yüklenir. Küçültülmüş
  dosyaları `npm run build` yeniden üretir.
- WordPress 6.8, Elementor 4.1 ile 4.4.3 arasıyla denendi. PHP 7.4 yalnızca
  durağan taramayla denetlendi, çalıştırılmadı. En düşük
  Elementor sürümü 3.30: ön yüz, yönetim ve editör bu sürümde tüm bileşenlerle
  temiz çalıştı (2026-12-14). Daha eskisinde OpenBuilder uyarı gösterip kapalı kalır.
- MX Icons kütüphanesi, lisansı netleşene kadar kapalı ve yayın ZIP'ine konmuyor.
  Yönetim ekranları Lucide simgelerini kullanıyor. Bkz. `THIRD-PARTY.md`.
- Simge setleri: Lucide (varsayılan açık), Tabler ve Phosphor (varsayılan kapalı)
  simge seçicide yerleşik; her birinin Modüller ekranında kendi anahtarı var. Bir
  sayfa yalnızca kullandığı simgelerin satır içi SVG'sini alır. Lisanslar: `THIRD-PARTY.md`.

## Geliştirme

    # Elementor ve OpenBuilder'ın etkin olduğu bir test sitesine karşı entegrasyon testleri
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Kod standartları (WordPress Coding Standards gerekir)
    composer install && composer lint

    # Çeviri şablonu ve dil dosyaları
    wp i18n make-pot . languages/openbuilder.pot --exclude=vendor,tests,node_modules,assets/mx-icons,tools
    wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages

## Lisans

GPL-3.0-or-later. Bkz. `LICENSE`.
