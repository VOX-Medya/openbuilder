# Geliştirici kılavuzu

[English](developers.md)

## Kancalar

OpenBuilder'ın kendi kancaları `openbuilder/` ile başlar. Eylemlerin ve
süzgeçlerin tam listesi, argümanlarıyla birlikte [İngilizce
kılavuzdadır](developers.md#hooks). En sık kullanılanlar:

| Kanca | Ne işe yarar |
| --- | --- |
| `openbuilder/forms/new_record` | Bir form gönderildiğinde çalışır (kayıt, gönderim işleyicisi) |
| `openbuilder/forms/validation` | Form doğrulamasına kendi kuralınızı ekler |
| `openbuilder/forms/actions/register` | Kendi gönderim sonrası eyleminizi kaydeder |
| `openbuilder/theme/register_conditions` | Tema Oluşturucu'ya kendi koşulunuzu ekler |
| `openbuilder/search/max_results` | Arama bileşeninin getireceği en fazla sonuç (varsayılan 100, sınırsız için 0) |
| `openbuilder/tags/site_option_allowlist` | Site Seçeneği (Plus) etiketinin gösterebileceği seçenek adları |
| `openbuilder/i18n/fallback_domains` | Eksik çevirilerin ödünç alındığı metin alanları |
| `openbuilder/off_canvas/id` | Yan panelin ve onu açan bağlantıların kimliği |
| `openbuilder/modules` | Modül listesi |
| `openbuilder/kit/include_templates` | Kit isteğinde belirtilmeyen tema şablonlarının eklenip eklenmeyeceği; argümanlar: mantıksal değer (varsayılan true), bağlam (`export` veya `import`), kit işlemi. Açık özelleştirme seçimleriyle dışlanan şablonlar eklenmez. |
| `openbuilder/forms/atomic/validation_error` | Yerleşik kontrollerden sonra atomik formu doğrular; argümanlar: hata (varsayılan null), gönderilen kimliklere göre temizlenmiş değerler, öğe kimliklerine göre kayıtlı alan öğeleri. Boş olmayan bir metin döndürmek gönderimi durdurur. |
| `openbuilder/admin/is_screen` | Geçerli yönetim ekranının OpenBuilder'a ait olup olmadığı; mantıksal girdi, çağrıdaki varsayılan false |
| `openbuilder/donate_url` | Eklentiler ekranındaki ve OpenBuilder ekranlarının alt bilgisindeki "Projeye destek olun" bağlantılarının adresi (varsayılan `OPENBUILDER_DONATE_URL`, https://buymeacoffee.com/mehmetaksoy). Yalnızca `https://` adresleri kullanılır; boş değer bağlantıları gizler. |
| `openbuilder/author_url` | Eklentiler ekranında ve panodaki kartta yazar adının bağlandığı adres (varsayılan `OPENBUILDER_AUTHOR_URL`, https://mehmetaksoy.dev/open-source/#openbuilder). Yalnızca `https://` adresleri kullanılır; boş değer adı düz metin yapar. |
| `openbuilder/admin/page_header` | Başlık, açıklama ve eylemler; argümanlar: başlık dizisi, gezinme ekranı kimliği. Ekleme/düzenleme ekranlarında eylemler daha sonra listeye dönüş bağlantısıyla değiştirilir. |

`openbuilder/widgets/families` ile sağlanan bileşen aileleri bir `requires`
eşlemesi tanımlayabilir. Anahtar, bileşen sınıf adının başlangıcıdır; değer bir
Elementor sınıf adı veya gereksinim listesidir. `control:` öneki, sınıf yerine
kayıtlı bir denetimi kontrol eder; örneğin `control:nested-elements-repeater`.
Eşleşen bütün gereksinimler bulunmalıdır. Kaydedici, bileşen sınıfını yüklemeden
önce bunları denetler; biri eksikse bileşeni atlar. Bkz.
`src/Widgets/Registry.php` ve `src/Widgets/Loop/family.php`.

## Ücretli eklenti kancalarıyla uyumluluk

Ücretli eklentiyle kurulmuş sitelerde çoğu zaman ona bağlanan özel kodlar
bulunur. Ücretli eklenti etkin değilken OpenBuilder, kendi kancalarının
karşılığı olan ücretli eklenti kancasını aynı argümanlarla tetikler:

- Eylemler: `elementor_pro/forms/new_record`, `validation`, `process`,
  `mail_sent`, `webhooks/response`, `actions/register`, `actions/after_run`,
  `fields/register` ve `elementor/theme/register_conditions`.
- Süzgeçler: `elementor_pro/forms/wp_mail_fields`, `wp_mail_headers`,
  `wp_mail_message`, `webhooks/request_args`, `slack/webhook_args`,
  `discord/webhook_args`, `submit_actions`, `record/actions_before`,
  `render/item`, `upload_path`, `upload_url` ve `filetypes/blacklist`.
- Bu tür kodların genişlettiği ücretli eklenti temel sınıfları (tema koşulu,
  form alanı ve alan kaydedicisi) OpenBuilder'ın kendi sınıflarıyla
  karşılanır.
- Sitedeki betikler, açılır pencere kodları için küçük bir
  `elementorProFrontend` nesnesi bulur.

`elementor_pro/init` bilerek tetiklenmez, çünkü oraya bağlanan kod ücretli
eklentinin bütün nesnesini bekler. Bu katmanın kendi modül anahtarı vardır
(`pro-hooks`). Yeni kurulumlarda kapalıdır; OpenBuilder'ın 1.2.0'dan önce
çalıştığı sitelerde açık kalır. Kapalıyken ücretli eklentinin hiçbir PHP kancası
tetiklenmez, hiçbir sınıf adı karşılanmaz.

## Form yüklemeleri

Formla gönderilen dosyalar `uploads/elementor/forms/protected` klasöründe rastgele
(128 bit) bir adla saklanır. Klasörde Apache ve LiteSpeed için erişim yasağı vardır.
E-postalar, gönderimler ve webhook'lar dosyayı indirten bir
`admin-ajax.php?action=openbuilder_form_file&file=…` adresi taşır. Adres e-postadan
açıldığı için oturum istemez; adresi bilen dosyayı açabilir. Örneğin oturum istemek
için `openbuilder/forms/upload_download_allowed` süzgecinden `false` döndürün. nginx
`.htaccess` okumaz: aynı yasak için klasörü sunucu ayarında kapatın. 1.2.4'ten önce
yüklenen dosyalar yerinde kalır.

`openbuilder/forms/upload_path` ile seçilen klasöre yasak konmaz; site onu
`openbuilder/forms/upload_url` ile birlikte kendisi sunabilir.

## Modül anahtarları

Modüller: `theme-builder`, `dynamic-tags`, `widgets`, `custom-css`,
`custom-attributes`, `template-library`, `forms`, `popups`, `custom-assets`,
`custom-code`, `effects`, `pro-hooks`.

**OpenBuilder > Modüller** ekranından ya da WP-CLI ile açıp kapatılır. Kapalı
bir modülle kaydedilen içerik veritabanında kalır ve modül açıldığında geri
gelir.

## WP-CLI

Komutlar, ücretli eklenti etkin değilken kullanılabilir.

    wp openbuilder modules list
    wp openbuilder modules enable <id>
    wp openbuilder modules disable <id>
    wp openbuilder theme-builder list
    wp openbuilder theme-builder clear-conditions
    wp openbuilder cache clear
    wp openbuilder migrate status

## REST ile form kayıtları

Form kayıtları ekranını açabilen kullanıcılar (`manage_options`) için:

    GET    /wp-json/openbuilder/v1/submissions          status, search, form, after, before, page, per_page
    GET    /wp-json/openbuilder/v1/submissions/forms    kaydı olan formlar
    GET    /wp-json/openbuilder/v1/submissions/<id>     tek kayıt, değerleri ve eylem günlüğüyle
    POST   /wp-json/openbuilder/v1/submissions/<id>     status (new, trash) ya da is_read
    DELETE /wp-json/openbuilder/v1/submissions/<id>     çöpe taşır; force=true kalıcı olarak siler

`form`, `/forms` ucunun döndürdüğü "yazı kimliği:öğe kimliği" değeridir; `after` ve `before`
`2026-12-31` biçiminde tarihlerdir. Listede ziyaretçinin adresi ve tarayıcısı yer almaz; tek kayıtta
yer alır.

## Şablon koşulları

Kural seçici (`assets/js/conditions-picker.js`) Tema Oluşturucu ekranında, özel kod ekranında ve
editörde ortaktır. Koşullar `/wp-json/openbuilder/v1/templates/<id>/conditions` üzerinden okunur ve
kaydedilir; editörde pencere şablonun ayarlarından açılır (`elementor.channels.editor` üzerinde
`openbuilder:conditions:open` olayı).

Seçici, kayıtlı bir öğenin adını `GET /wp-json/openbuilder/v1/conditions/label`
üzerinden alır. Zorunlu argümanlar `condition` (metin, koşul adı) ve `id`
(tamsayı, hedef nesnenin kimliği) değerleridir. `publish_posts` yetkisi gerekir;
yazı, terim veya yazar için `{ id, label }` döner. Yazı başlıkları ayrıca ilgili
yazı için `read_post` yetkisi gerektirir. Bulunamayan veya okunamayan nesneler
boş etiket döndürür; bir nesneyi hedeflemeyen koşullar 400 hatası döndürür.

## E-posta pazarlama servisleri

Mailchimp, ActiveCampaign, GetResponse, ConvertKit, MailerLite (Classic ve yeni
platform), Drip ve MailPoet form eylemleri her gönderimi ilgili servise iletir.
API anahtarları **Elementor > Ayarlar > Entegrasyonlar** bölümüne girilir ve
ücretli eklentinin kullandığı seçeneklerde saklanır
(`elementor_pro_mailchimp_api_key` vb.); bu yüzden daha önce kaydedilen
anahtarlar çalışmaya devam eder. Anahtar, bileşenin içinde form başına da
verilebilir. MailPoet için MailPoet eklentisi gerekir, anahtar gerekmez.

Listeler, gruplar ve alanlar, editörde eylemin bölümü açıldığında yüklenir.
Başarısız bir isteğin hata iletisinde abonenin adresi hiçbir zaman yer almaz.

## Varlıkları derleme

WordPress'in adresle yüklediği betikler ve stiller, kaynağın yanında küçültülmüş
bir kopyayla gelir: `assets/js/admin.js` için `assets/js/admin.min.js`, CSS için
de aynısı. `OpenBuilder\Support\Assets::src()`, `SCRIPT_DEBUG` açık değilse ve
dosya varsa `.min` dosyasını sunar; hata ayıklarken okunabilir kaynağı görürsünüz.
Tutamaçlar ve sürüm dizeleri değişmez. Çeviri dosyaları çalışmaya devam eder:
WordPress, betiğin `.json` dosyasını ararken `admin.min.js` adını `admin.js`
olarak eşler.

- Kaynak dosyayı düzenleyin, `.min` dosyasını asla elle değiştirmeyin.
- Bir kez `npm install` (esbuild'i kurar), ardından `npm run build` çalıştırın.
- Değişen `.min` dosyalarını kaynakla birlikte işleyin.
- Derleme, var olan `*.min.*` dosyalarına, `assets/lib`, `assets/icon-sets` ve
  `assets/css/widgets/templates` klasörlerine dokunmaz. Şablonları Elementor
  diskten okur, adresle yüklenmezler. Yeni bir betik ya da stil kaydederken yolunu
  `Assets::src()` içinden geçirin.
- `package.json` ve `package-lock.json` yayın paketlerinde yer almaz
  (`.distignore`).

## Çeviriler

- Metin alanı: `openbuilder`. Dosyalar `languages/` klasöründedir.
- `openbuilder.pot` şablondur. Bir dil için `openbuilder-<yerel>.po`, ondan
  üretilen `.mo` ve `.l10n.php` dosyaları ve her betik için bir `.json` dosyası
  gerekir.
- Bunlar `wp i18n make-mo languages`, `wp i18n make-php languages` ve
  `wp i18n make-json languages` komutlarıyla üretilir.
- OpenBuilder'ın kendi çevirisi olmayan yerlerde aynı İngilizce metin
  Elementor'un dil paketinde aranır. Metin alanı listesini
  `openbuilder/i18n/fallback_domains` süzgeciyle değiştirebilir, boş bir dizi
  döndürerek bunu kapatabilirsiniz.
- `wp-i18n` bağımlılığı olan betikler çevirilerini kendiliğinden alır.
