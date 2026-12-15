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
| `openbuilder/modules` | Modül listesi |
| `openbuilder/kit/include_templates` | Kit isteğinde belirtilmeyen tema şablonlarının eklenip eklenmeyeceği; argümanlar: mantıksal değer (varsayılan true), bağlam (`export` veya `import`), kit işlemi. Açık özelleştirme seçimleriyle dışlanan şablonlar eklenmez. |
| `openbuilder/forms/atomic/validation_error` | Yerleşik kontrollerden sonra atomik formu doğrular; argümanlar: hata (varsayılan null), gönderilen kimliklere göre temizlenmiş değerler, öğe kimliklerine göre kayıtlı alan öğeleri. Boş olmayan bir metin döndürmek gönderimi durdurur. |
| `openbuilder/admin/is_screen` | Geçerli yönetim ekranının OpenBuilder'a ait olup olmadığı; mantıksal girdi, çağrıdaki varsayılan false |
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
(`pro-hooks`).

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

## Güncellemeler

OpenBuilder WordPress.org'da değil, kendi sunucusundan güncellenir:

- Eklenti başlığındaki `Update URI` değeri `https://mehmetaksoy.dev/updates/openbuilder/`.
  - Bu yüzden WordPress güncellemeyi `update_plugins_mehmetaksoy.dev` filtresiyle `OpenBuilder\Support\Updater`'a sorar.
  - Aynı adlı bir WordPress.org eklentisini hiçbir zaman önermez.
- Denetleyici `https://mehmetaksoy.dev/updates/openbuilder/info.json` dosyasını okur. Cevabı bir saat, başarısız isteği 15 dakika saklar.
  - Güncellemeler ekranındaki "Yeniden denetle" sunucuya yeniden sorar.
  - WordPress'in günde iki kez yaptığı denetim sırasında sunucuya ulaşılamazsa güncelleme bir sonraki denetimde görünür.
- Yeni sürüm Eklentiler ve Güncellemeler ekranlarında, WP-CLI'da ve otomatik güncellemelerde görünür. "Ayrıntıları görüntüle" penceresi JSON dosyasındaki `sections` alanını gösterir.
- WordPress bir paketi kurmadan önce denetleyici paketi kendisi indirir ve SHA-256 değerini `sha256` ile karşılaştırır.
  - Güncelleme klasöründen gelen ya da OpenBuilder'ı güncelleyen ama `info.json`'da yazmayan bir paketi reddeder. Önce sunucuya bir kez daha sorar, çünkü önbellekteki cevap eski olabilir.
  - `download_url` HTTPS kullanmalı ve `info.json`'ı sunan sunucuda olmalı.
- `wp-config.php` içindeki `OPENBUILDER_UPDATE_INFO_URL` ya da `openbuilder/update/info_url` filtresi adresi değiştirir.
  - Boş değer güncellemeleri kapatır.
  - Yalnızca `https://` adresleri kullanılır.

`info.json` biçimi ve yeni sürümü yayınlama adımları için İngilizce [developers.md](developers.md#updates) belgesine bakın.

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
  döndürerek bunu kapatabilirsiniz. Bu, sitenin kendi Elementor Pro dil dosyasının
  (`elementor-pro-<dil>.mo` veya `.l10n.php`, Pro etkin değilken kullanılır)
  ödünç alınmasını da durdurur; `openbuilder/i18n/pack_directory` dosyanın
  okunduğu klasörü değiştirir.
- `wp-i18n` bağımlılığı olan betikler çevirilerini kendiliğinden alır.
