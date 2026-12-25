# OpenBuilder: ücretsiz, açık kaynaklı Elementor Pro alternatifi

[English](../README.md) · **Türkçe** · [Deutsch](README.de.md) · [Español](README.es.md) · [Français](README.fr.md)

**OpenBuilder, GPL lisanslı ücretsiz bir WordPress eklentisidir ve ücretsiz
Elementor eklentisine ücretli bir sayfa oluşturucunun profesyonel özelliklerini
ekler.** Bu özellikler arasında tema oluşturucu, formlar, açılır pencereler,
döngü şablonları, dinamik etiketler, WooCommerce bileşenleri, hareket efektleri,
özel kod, özel yazı tipleri ve simgeler bulunur. Elementor Pro ile aynı bileşen
adlarını, ayarları ve şablonları okur; bu nedenle geçiş yaptığınızda mevcut
Elementor Pro sitenizin tasarımı korunur: hiçbir şey dönüştürülmez, lisans
anahtarı ya da yıllık yenileme gerekmez.

> OpenBuilder bağımsız bir projedir. Elementor Ltd. ile bağlantısı yoktur,
> şirket tarafından onaylanmamış ve desteklenmemiştir. "Elementor" ve
> "Elementor Pro" adları sahiplerinin ticari markalarıdır ve burada yalnızca
> uyumluluğu açıklamak amacıyla kullanılmıştır.

---

## Neden geçiş yapmalı?

| | **OpenBuilder** | Elementor Pro |
|---|---|---|
| Fiyat | **İstediğiniz sayıda site için ücretsiz** | Ücretli yıllık lisans; tek site için yılda $60'tan başlar¹ |
| Lisans | GPL-3.0-or-later, tüm kodlar herkese açık | GPL, abonelik olarak satılır |
| Lisans anahtarı veya hesap | **Yok** | Güncellemeler ve şablon kitaplığı için gerekir |
| Site sayısı | **Sınırsız** | Plana göre belirlenir (1, 3 veya 25 site; ajans planlarında daha fazla)¹ |
| Ödemeyi durdurduğunuzda | Kaybedilecek bir şey yok | Güncellemeler ve destek sona erer |
| Ücretsiz Elementor eklentisindeki Pro bileşenleri | WooCommerce bileşenleri dahil 113 bileşen | Dahil |
| Mevcut Pro sayfalarınız, şablonlarınız, açılır pencereleriniz ve formlarınız | **Olduğu gibi korunur, hiçbir şey dönüştürülmez** | — |
| Düzenleyici ve yönetim alanındaki yükseltme istemleri | **Kaldırılır** | — |
| Otomatik testler | 744 entegrasyon testi | Herkese açık değil |

¹ elementor.com/pricing; 15 Aralık 2026 tarihinde kontrol edildi. Fiyatlar ve planlar değişebilir.

**Kısacası:** Elementor Pro için yalnızca tema oluşturucu, formlar, açılır
pencereler ve Pro bileşenleri nedeniyle ödeme yapıyorsanız OpenBuilder aynı
özellikleri ücretsiz sunar ve daha önce oluşturduğunuz sayfaları korur.

## OpenBuilder'ın ücretsiz Elementor eklentisine ekledikleri

- **Tema Oluşturucu.** Üstbilgi, altbilgi, tekil yazı, tekil sayfa, arşiv,
  arama sonuçları, 404, bölüm, ürün, ürün arşivi ve döngü öğesi şablonları;
  görüntüleme koşulları ve tema konumlarıyla birlikte. Koşulları Tema
  Oluşturucu ekranından veya düzenleyicinin içinden düzenleyebilirsiniz.
- **Form oluşturucu.** Her alan türünü içeren bir form bileşeni, çok adımlı
  formlar ve süzgeçleri, toplu işlemleri ve CSV dışa aktarımı olan bir gönderim
  ekranı.
  - Gönderim sonrası işlemler: e-posta, ikinci bir e-posta, yönlendirme,
    webhook, Slack, Discord, etkinlik günlüğü, açılır pencere, Collect
    Submissions ve CF7DB.
  - E-posta pazarlama: Mailchimp, ActiveCampaign, GetResponse, ConvertKit,
    MailerLite, Drip ve MailPoet.
- **Açılır pencere oluşturucu.** Tetikleyiciler, zamanlama kuralları ve
  görüntüleme koşulları.
- **Döngü oluşturucu.** Döngü şablonları, Döngü Izgarası, Döngü Karuseli,
  sınıflandırma süzgeci ve arama.
- **113 Pro bileşeni**, alışılmış adlarıyla ve aynı denetim anahtarlarıyla.
  Bunlara Posts, Portfolio, Slides, Nav Menu, Price Table, Countdown, Flip
  Box, Animated Headline, Gallery, Media Carousel, Table of Contents ve
  WooCommerce bileşenleri dahildir.
- **Dinamik etiketler.** Alışılmış 59 etiket adı, ACF ve SCF etiketleri, 12 ek
  `ob-*` etiketi ve çıktı seçenekleri: yedek değer, kısaltma, bul ve değiştir
  ile biçim.
- **Efektler.** Hareket efektleri, yapışkan öğeler, kaydırma hizalaması, sayfa
  geçişleri ve öğe görüntüleme koşulları; 13 ek koşulla birlikte.
- **Site araçları.** Özel CSS, özel öznitelikler, özel kod, özel yazı tipleri,
  özel simge setleri ve Adobe Fonts. Ayrıca yalnızca içerik düzenleme
  özelliğine sahip bir rol yöneticisi, modül anahtarları, geçiş taraması ve
  WP-CLI komutları.
- **Dahil simgeler.** Simge seçicide Lucide, Tabler ve Phosphor simge setleri.
  Bir sayfa yalnızca kullandığı simgelerin satır içi SVG'sini yükler.
- **Kitler.** Tema şablonlarını görüntüleme koşullarıyla birlikte dışa aktarın,
  içe aktarın ve önceki hâline döndürün.
- **Özel Kod yalnızca GitHub sürümünde bulunur.** WordPress.org paketinde yoktur;
  dizin, betik eklemeye izin veren yeni eklentileri kabul etmiyor.
  Ücretsiz [OpenBuilder Code](https://github.com/VOX-Medya/openbuilder/releases) ek eklentisi onu orada da geri getirir.
- **Ücretli eklenti için yazılmış özel kod çalışmaya devam edebilir.** Yeni
  kurulumlarda kapalı gelen "Premium Add-on Hooks" (`pro-hooks`) modülünü açın;
  form, tema koşulu ve açılır pencere kancaları özgün adlarıyla tetiklenir.
  [Geliştirici kılavuzuna](developers.md) bakın.

## Elementor Pro'dan dört adımda geçiş

1. **OpenBuilder'ı siteye olduğu gibi, Elementor Pro etkinken kurun.** Önce
   hiçbir şeyi kapatmanız gerekmez. İkisi de etkinken OpenBuilder uyumluluk
   katmanını kapalı tutar: sayfalarınızı Elementor Pro eskisi gibi görüntüler,
   OpenBuilder yalnızca kendi ekranlarını gösterir.
2. **Geçiş denetimini**, **OpenBuilder › Migration check** bölümünde çalıştırın.
   Sayfalarınızın kullandığı Pro bileşenlerini ve özelliklerini, bunlardan
   hangilerini OpenBuilder'ın görüntülediğiyle birlikte listeler. Hiçbir şeyi
   değiştirmez.
3. **Elementor Pro'yu devre dışı bırakın.** OpenBuilder aynı verilerden devam
   eder: şablonlarınız, açılır pencereleriniz, formlarınız, koşullarınız ve
   dinamik etiketleriniz olduğu gibi çalışır. Siteyi kontrol ettikten sonra
   Elementor Pro'yu silebilirsiniz.
4. **Form entegrasyonlarınızı koruyun.** E-posta pazarlama işlemleri API
   anahtarlarını **Elementor › Settings › Integrations** bölümünden okur; daha
   önce oraya kaydettiğiniz anahtarlar çalışmaya devam eder.

Hiçbir şey dönüştürülmediği için istediğiniz zaman geri dönebilirsiniz.

## Gereksinimler

- WordPress 6.8 veya üzeri ve PHP 7.4 veya üzeri.
- Ücretsiz Elementor eklentisi, 3.30 veya üzeri (4.4.3 sürümüne kadar test edildi).

## Kurulum

1. Ücretsiz Elementor eklentisini kurup etkinleştirin.
2. `openbuilder` klasörünü `wp-content/plugins/` dizinine kopyalayın ve
   OpenBuilder'ı etkinleştirin.
3. Yönetim menüsünde **OpenBuilder**'ı açın.

## Durum ve testler

- **Sürüm:** 1.2.3, kararlı (24 Aralık 2026; ilk yayın 1.0.0, 15 Aralık 2026).
- **Kontrol edildiği ortam:** WordPress 7.2, PHP 8.3 ve Elementor 4.4.3.
- **Otomatik testler:** 744 entegrasyon testi.
- **Eşdeğerlik denetimi:** Aynı veritabanındaki Elementor Pro ve OpenBuilder ile
  aynı sayfaları oluşturur ve HTML'lerini karşılaştırır.
- **Canlı siteler:** Geliştirici, Aralık 2026'da OpenBuilder'ı 100 canlı
  sitede kullanıyor.

## Sık sorulan sorular

**OpenBuilder gerçekten ücretsiz mi?**
Evet. Ücretli bir paketi, lisans anahtarı, hesabı veya site sayısı sınırı
olmayan GPL lisanslı bir yazılımdır. Size para kazandırıyorsa
[projeyi destekleyebilirsiniz](https://buymeacoffee.com/mehmetaksoy).

**Elementor Pro'ya ihtiyacım var mı?**
Hayır. OpenBuilder için WordPress.org'daki ücretsiz Elementor eklentisi yeterlidir.

**Geçiş yaptığımda Elementor Pro sayfalarım bozulur mu?**
Bozulmaması için tasarlanmıştır. OpenBuilder aynı bileşen adlarını, ayar
anahtarlarını, şablon türlerini, görüntüleme koşullarını, açılır pencere
ayarlarını, form alanlarını ve dinamik etiket adlarını okur; böylece önceden
kaydedilmiş içeriği görüntüler. Önce geçiş denetimini çalıştırın: herhangi bir
değişiklik yapmadan önce sitenizin neleri kullandığını ve OpenBuilder'ın
bunlardan hangilerini desteklediğini gösterir.

**OpenBuilder'ı Elementor Pro'nun etkin olduğu bir siteye kurabilir miyim?**
Evet, geçişin öngörülen yolu budur. OpenBuilder'ı Elementor Pro etkinken kurup
etkinleştirin; panosu, Elementor Pro'nun yanında çalıştığını söyler. Elementor
Pro etkin olduğu sürece OpenBuilder sayfalarınızda hiçbir şeyi değiştirmez.
Elementor Pro'yu devre dışı bıraktığınızda OpenBuilder aynı şablonları, açılır
pencereleri, formları ve koşulları aynı veritabanından görüntüler. Bunu beş
dilli canlı bir sitenin kopyasında denedik: iki eklenti de etkinken 40 sayfa,
yalnızca Elementor Pro etkinken çıkanla aynı çıktı; Elementor Pro devre dışı
bırakılınca sayfaların görünen metni değişmedi (1.0.0 sürümünde denetlendi); Elementor Pro yeniden
açılınca ilk sayfalar geri geldi. Bundan sonra Elementor Pro'yu silebilirsiniz.
Eklentinin kaldırma rutini yoktur (4.4.3 sürümünde denetlendi); silmek yalnızca
dosyalarını kaldırır, içeriğiniz veritabanında kalır.

**Elementor Pro'ya geri dönebilir miyim?**
Evet. Hiçbir şey dönüştürülmediğinden Elementor Pro'yu istediğiniz zaman yeniden
etkinleştirebilirsiniz.

**WooCommerce ile çalışıyor mu?**
Evet. Ürün ve ürün arşivi şablonları ile ürün, sepet, ödeme ve mini sepet
bileşenleri dahildir.

**OpenBuilder'ı Elementor mı geliştirdi?**
Hayır. Bu, bağımsız ve açık kaynaklı bir projedir; Elementor Ltd. ile bağlantısı
yoktur.

**Hangi dilleri destekliyor?**
İngilizce ve Türkçe çeviriler tamamlanmıştır. Almanca, İspanyolca ve Fransızca
makine desteğiyle çevrilmiştir. OpenBuilder'ın Elementor ile ortak kullandığı
etiketler her dilde Elementor'un kendi dil paketlerinden gelir.

## Diller

- **İngilizce** (kaynak) ve **Türkçe:** tamamlandı, 4.174 metin.
- **Almanca, İspanyolca ve Fransızca:** OpenBuilder'a özgü metinler (3.806
  metin) makine desteğiyle çevrilmiştir ve henüz ana dili bu dillerden biri
  olan biri tarafından gözden geçirilmemiştir. Elementor ile ortak etiketler
  Elementor'un dil paketlerinden gelir.
- **Diğer tüm diller:** OpenBuilder'ın Elementor ile ortak kullandığı etiketler
  Elementor'un dil paketlerinden alınır. OpenBuilder'a özgü metinler şimdilik
  bu dillerde İngilizce kalır.
- **Dil ekleme:** `languages/openbuilder.pot` dosyasını çevirin.
  [Çeviriler](developers.md#translations) bölümüne bakın.

## Belgeler

- [Geliştirici kılavuzu](developers.md) ([Türkçe](developers.tr.md)):
  kancalar, ücretli eklenti kancalarıyla uyumluluk, modül anahtarları, WP-CLI,
  e-posta pazarlama servisleri ve çeviriler.
- [OpenBuilder ile Elementor Pro karşılaştırması](openbuilder-vs-elementor-pro.md) (İngilizce)
- [Şablon kitaplığı](template-library.md)
- [OpenBuilder'ın kaldırdığı yükseltme istemleri](promotions.md)
- [Değişiklik günlüğü](../CHANGELOG.md)
- [Üçüncü taraf materyalleri](../THIRD-PARTY.md)

## Bilinen eksikler

- **REST uçları:** Ücretli eklentinin form gönderimleri için kullandığı kendi
  REST yolları yansıtılmamıştır. OpenBuilder'ın yolları
  `openbuilder/v1/submissions` altındadır.
- **E-posta pazarlama servisleri:** İşlemler, taklit edilmiş servis yanıtlarıyla
  test edilmiştir. Henüz canlı hesaplarda çalıştırılmamıştır.
- **Eski sürümler:** WordPress 6.8, Elementor 4.1 ile 4.4.3 arasındaki
  sürümlerle test edilmiştir. PHP 7.4 yalnızca statik taramayla kontrol
  edilmiştir, çalıştırılmamıştır.
- **En düşük Elementor sürümü:** 3.30; ön yüz, yönetim alanı ve düzenleyici bu
  sürümde tüm bileşenlerle sorunsuz çalışacak şekilde kontrol edilmiştir. Daha
  eski bir Elementor sürümünde OpenBuilder bir bildirim gösterir ve devre dışı
  kalır.

## Geliştirme

    # Elementor ve OpenBuilder'ın etkin olduğu bir test sitesine karşı entegrasyon testleri
    OB_WP_LOAD=/path/to/wp-load.php phpunit

    # Kodlama standartları (WordPress Coding Standards gerekir)
    composer install && composer lint

    # Çeviri şablonu ve dil dosyaları
    wp i18n make-pot . languages/openbuilder.pot --exclude=vendor,tests,node_modules,tools
    wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages

    # Küçültülmüş betikleri ve stilleri yeniden oluşturma (esbuild; npm install komutunu bir kez çalıştırın)
    npm run build

    # Yönetim simge çizimini (tools/admin-icons.txt) ve simge setlerini sabitlenmiş
    # lucide-static, @tabler/icons ve @phosphor-icons/core paketlerinden yeniden oluşturma
    node tools/build-admin-icons.mjs
    npm run build:icon-sets

- **Küçültülmüş dosyalar:** Betikler ve stiller, okunabilir kaynaklarının
  yanında küçültülmüş olarak (`*.min.js`, `*.min.css`) dağıtılır.
  `SCRIPT_DEBUG` etkin olduğunda kaynak dosyalar yüklenir.
- **Eşdeğerlik denetimi:** `tests/parity/` dizinine bakın.
- **Dağıtım ZIP dosyası:** `.distignore`, ZIP dosyasına alınmayanları (geliştirme
  bağımlılıkları, testler ve derleme araçları) listeler.

## Projeyi destekleyin

OpenBuilder, [Mehmet Aksoy](https://mehmetaksoy.dev/) tarafından geliştirilip
bakımı yapılmaktadır. Sizin için ücretli bir lisansın yerini aldıysa,
[bağışınız](https://buymeacoffee.com/mehmetaksoy) projenin devam etmesini sağlar. Depoya
yıldız vermeniz de başkalarının projeyi bulmasına yardımcı olur.

## Lisans

GPL-3.0-or-later. `LICENSE` dosyasına bakın.
