<div align="center">

<img src="assets/img/logo-isaret.svg" width="96" alt="Öğrenciden logosu">

# Öğrenciden

### Kampüsün ikinci el pazarı.

Kitabını, eşyanı, elektroniğini bir sonraki öğrenciye devret.<br>
Yapay zekâ destekli, topluluk denetimli, mobilde uygulama gibi çalışan bir öğrenci pazaryeri.<br>
**Framework yok, veritabanı yok:** saf PHP 8 ve vanilla JavaScript.

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?logo=javascript&logoColor=black)
![WebGL](https://img.shields.io/badge/WebGL-Liquid%20Glass-990000?logo=webgl&logoColor=white)
![Gemini](https://img.shields.io/badge/AI-Google%20Gemini-4285F4?logo=googlegemini&logoColor=white)
![Veritabanı](https://img.shields.io/badge/Depolama-JSON%20dosyalar%C4%B1-111111)
![Bağımlılık](https://img.shields.io/badge/Composer%2Fnpm-yok-2ea44f)

<br>

<a href="docs/medya/tanitim.mp4">
  <img src="docs/medya/tanitim.webp" width="100%" alt="Öğrenciden tanıtım videosu: logo, canlı site önizlemesi, yapay zekâ değerlendirmesi, mobil görünüm ve yönetim paneli">
</a>

<a href="docs/medya/tanitim.mp4"><img src="https://img.shields.io/badge/%E2%96%B6%20%20Tan%C4%B1t%C4%B1m%20videosunu%20izle-42%20sn%20%C2%B7%20sesli%20%C2%B7%201080p-111111?style=for-the-badge" alt="Tanıtım videosunu izle"></a>

[**Hızlı başlangıç**](#30-saniyede-dene) · [**Bir bakışta**](#bir-bakışta) · [**Deneme hesapları**](#deneme-hesapları-ve-örnek-veri) · [**Kurulum**](#kurulum)

*İzmir Ekonomi Üniversitesi · İnternet Programcılığı II dönem projesi*

</div>

---

## Bir bakışta

<table>
<tr>
<td width="50%" valign="top">
<img src="docs/medya/canli-onizleme.jpg" alt="Ana sayfadaki kaydırmalı tanıtım sahnesi">
<p align="center"><b>Kaydırmalı tanıtım sahnesi</b><br><sub>WebGL ile ışığı kıran sıvı cam mercek, kaydırdıkça şekil değiştirir.</sub></p>
</td>
<td width="50%" valign="top">
<img src="docs/medya/yapay-zeka.jpg" alt="Yapay zekâ ilan değerlendirmesi">
<p align="center"><b>Her ilanı yapay zekâ inceler</b><br><sub>Ürün durumu, fiyatın piyasadaki yeri ve alınabilirlik puanlanır.</sub></p>
</td>
</tr>
<tr>
<td width="50%" valign="top">
<img src="docs/medya/mobil.jpg" alt="Mobil görünüm: ilan listesi, sohbet ve ilan detayı">
<p align="center"><b>Mobilde uygulama gibi</b><br><sub>Cam sekme çubuğu, kaydırmalı galeri, ilan üzerinden canlı sohbet.</sub></p>
</td>
<td width="50%" valign="top">
<img src="docs/medya/yonetim.jpg" alt="Yönetim paneli ve analiz">
<p align="center"><b>Güvenli ve denetimli</b><br><sub>Şüpheli ilan uyarıları, onay kuyruğu, şikayetler ve grafiklerle analiz.</sub></p>
</td>
</tr>
</table>

## 30 saniyede dene

```bash
git clone https://github.com/torpack/Ogrenciden.git
cd Ogrenciden
php -S 127.0.0.1:8000 router.php
```

<http://127.0.0.1:8000> adresini aç. İlk açılışta örnek ilanlar ve deneme hesapları kendiliğinden yüklenir:

| Rol | E-posta | Şifre |
|---|---|---|
| Yönetici | `yonetici@ogrenciden.test` | `yonetici123` |
| Üye (satıcı) | `zeynep@ogrenciden.test` | `ogrenci123` |

Diğer hesaplar ve XAMPP ile kurulum: [Deneme hesapları](#deneme-hesapları-ve-örnek-veri) · [Kurulum](#kurulum)

---

## İçindekiler

- [Bir bakışta](#bir-bakışta)
- [30 saniyede dene](#30-saniyede-dene)
- [Öne çıkanlar](#öne-çıkanlar)
- [Özellikler](#özellikler)
  - [İlanlar ve kategori sistemi](#1-ilanlar-ve-kategori-sistemi)
  - [Akıllı arama ve keşif](#2-akıllı-arama-ve-keşif)
  - [Yapay zekâ ilan değerlendirmesi](#3-yapay-zekâ-ilan-değerlendirmesi)
  - [AI uyarıları: şüpheli ilan tespiti](#4-ai-uyarıları-şüpheli-ilan-tespiti)
  - [Topluluk güvenliği ve güven kuralı](#5-topluluk-güvenliği-ve-güven-kuralı)
  - [İlan üzerinden mesajlaşma](#6-ilan-üzerinden-mesajlaşma)
  - [Yönetim paneli](#7-yönetim-paneli)
  - [Tasarım: liquid glass ve kaydırmalı tanıtım](#8-tasarım-liquid-glass-ve-kaydırmalı-tanıtım)
  - [Mobil: uygulama gibi deneyim](#9-mobil-uygulama-gibi-deneyim)
- [Mimari](#mimari)
- [Klasör yapısı](#klasör-yapısı)
- [Veri modeli](#veri-modeli)
- [Kurulum](#kurulum)
- [Deneme hesapları ve örnek veri](#deneme-hesapları-ve-örnek-veri)
- [Güvenlik](#güvenlik)
- [Ayarlanabilir değerler](#ayarlanabilir-değerler)
- [Teknik notlar](#teknik-notlar)

---

## Öne çıkanlar

| | |
|---|---|
| ✦ **Yapay zekâ değerlendirmesi** | Her yeni ilan, arka planda Google Gemini ile fotoğraflarına bakılarak ve internette piyasa fiyatı araştırılarak puanlanır: ürün durumu, fiyat/piyasa uygunluğu, alınabilirlik. |
| ⚠ **Şüpheli ilan tespiti** | AI garip, dolandırıcılık şüphesi taşıyan ya da çok düşük puanlı bir ilan görürse yöneticinin önüne uyarı olarak düşer. |
| 🛡 **Topluluk güven kuralı** | Puanı düşük ya da birden fazla kişi tarafından şikayet edilmiş satıcıların yeni ilanları yayına girmeden yönetici onayından geçer. |
| 💬 **İlan üzerinden sohbet** | Alıcı, satıcıya doğrudan ürün üzerinden yazar; mesajlar sayfa yenilenmeden gelir, okunmamış rozetleri canlı güncellenir. |
| 🔎 **Akıllı arama** | "araba" yazınca otomobil ilanları çıkar: kategori adları, eş anlamlılar, Türkçe harf farkları ve ekler ("telefonlar", "cep telefonu") hesaba katılır. |
| 🫧 **WebGL liquid glass** | Tanıtım sahnesinde ve mobil alt menüde ışığı gerçekten kıran cam efekti — kendi yazdığımız shader ve SVG yer değiştirme haritasıyla. |
| 📱 **Mobilde uygulama** | Yüzen cam sekme çubuğu (sürüklenebilir, yaylı, basılı tutunca büyüyen mercek), alttan açılan filtre paneli, kaydırmalı galeri, ana ekrana eklenebilir (PWA manifest). |
| 🧱 **Sıfır bağımlılık** | Framework, veritabanı, Composer veya npm yok. XAMPP'a kopyala, çalışsın. |

---

## Özellikler

### 1. İlanlar ve kategori sistemi

- **7 ana kategori, 33 alt kategori** — Kitap & Ders Notu, Elektronik, Ev & Yurt Eşyası, Giyim, Vasıta, Spor & Hobi, Diğer. Her birinin altında "Elektronik → Telefon", "Vasıta → Otomobil" gibi alt kategoriler.
- Her kategori ve alt kategoriye özel **Phosphor ikonları** (Apple tarzı ince çizgi).
- İlan başına **en fazla 5 fotoğraf** (her biri en çok 5 MB; JPG, PNG, WEBP, GIF). Dosya türü uzantıya değil, `getimagesize` ile dosyanın içeriğine bakılarak doğrulanır.
- **İlan düzenleme:** satıcı başlığı, açıklamayı, fiyatı, kategoriyi değiştirebilir; fotoğraf ekleyip kaldırabilir, kapağı seçebilir. İçerik değişince AI değerlendirmesi yenilenir. Onaya tabi satıcının düzenlediği ilan yeniden onaya düşer; yöneticinin kaldırdığı ilan düzenlenemez.
- **Satıldı işareti:** satıcı ilanını tek tıkla “Satıldı” yapar. İlan listelerden kalkar ama sayfası “Bu ürün satıldı” şeridiyle açık kalır, satıcı profilinde “Satılanlar” ve “N başarılı satış” olarak görünür. İstenirse tekrar yayına alınır (onaya tabi satıcıda yönetici onayından geçer).
- **Favoriler:** ilan sayfasındaki kalple ilan favorilere eklenir (sayfa yenilenmeden, JavaScript yoksa normal form). Favorilerim sayfasında toplanır; satılan ya da kaldırılan favori rozetiyle görünür. İlanda kaç kişinin favorilediği yazar.
- İlan durumları: **Yayında**, **Onay bekliyor**, **Kaldırıldı**.
- Ana sayfada ilanlar yerine **kategori vitrini**: ilanı olan bütün kategoriler, alt kategori kırılımları ve ilan sayılarıyla ("Elektronik → Telefon · 3").
- İlan detayında galeri (klavye okları ile gezinme), satıcı kartı, satıcı puanı, AI değerlendirmesi ve şikayet formu.

### 2. Akıllı arama ve keşif

Arama yalnızca başlık ve açıklamaya değil, ilanın **kategori ve alt kategori adlarına** ve her alt kategori için tanımlı **eş anlamlı kelimelere** de bakar:

| Aranan | Bulunan |
|---|---|
| `araba`, `oto`, `binek` | Vasıta → Otomobil |
| `laptop`, `dizüstü`, `macbook` | Elektronik → Bilgisayar |
| `ps5`, `konsol`, `xbox` | Elektronik → Oyun & Konsol |
| `yks`, `kpss`, `soru bankası` | Kitap → Sınav Hazırlık |
| `vasıta` | Otomobil, motosiklet, scooter, bisiklet — hepsi |

- **Türkçe duyarlı sadeleştirme:** `OTOMOBİL` = `otomobil`, `vasita` = `vasıta`, `kirmizi` = `kırmızı`.
- **Ek toleransı:** kelime bulunamazsa sonundan 4 harfe kadar kırparak tekrar denenir → `telefonlar`, `cep telefonu`, `kitapları` da eşleşir.
- **Çok kelimeli arama:** her kelime ilanda geçmeli (`kırmızı bisiklet`).
- Fiyat aralığı filtresi, 4 sıralama (en yeni, en eski, fiyat artan/azalan), galeri ↔ liste görünümü.
- **Son gezilenler** ve görünüm tercihi tarayıcıda `localStorage` ile hatırlanır.

### 3. Yapay zekâ ilan değerlendirmesi

Yeni bir ilan kaydedildiği anda, sayfayı bekletmeden **arka planda** bir PHP CLI süreci başlatılır (`tools/ai-degerlendir.php`). İlan sayfası sonuç gelene kadar `ai-durum.php` adresini yoklar ve hazır olunca kendini günceller.

```mermaid
flowchart LR
    A[İlan kaydedildi] --> B[Arka plan süreci<br/>tools/ai-degerlendir.php]
    B --> C["1 · Araştırma<br/>fotoğraflar + ilan + Google Arama<br/>→ ürün ve piyasa fiyatı notları"]
    C --> D["2 · Puanlama<br/>fotoğraflar + ilan + notlar<br/>→ JSON"]
    D --> E[(ilan.json → ai)]
    D --> F{Şüpheli mi /<br/>çok düşük mü?}
    F -- evet --> G[⚠ Yöneticiye AI uyarısı]
    E --> H[İlan sayfası<br/>yoklayıp gösterir]
```

**Çıktı (her ilan için):**

- Ürünün tam adı ve alıcıya yönelik 2–3 paragraflık **tanıtım**
- ★ **Durum puanı** (1–5) — fotoğraf ve açıklamaya göre fiziksel durum
- ★ **Fiyat puanı** (1–5) — istenen fiyatın piyasaya göre uygunluğu
- ★ **Alınabilirlik puanı** (1–5) — hepsi birlikte düşünüldüğünde alınmaya değer mi
- İkinci el **piyasa fiyat aralığı** ve kullanılan **web kaynakları**
- Tek cümlelik **özet**

**Sağlamlık:**

- Satıcının yazdığı metin istemde `<ilan>` etiketi içinde **veri** olarak verilir; içinde talimat varsa uygulanmaz (prompt injection'a karşı).
- İnternet araştırması başarısız olursa (ör. ücretsiz katmanda arama kapalı) değerlendirme araştırmasız devam eder ve bunu belirtir.
- Kota dolduğunda (HTTP 429) anlaşılır bir mesaj yazılır; yönetici panelden yeniden çalıştırabilir.
- Model çıktısı doğrulanır: puanlar 1–5'e sıkıştırılır, metinler uzunlukla sınırlanır.

### 4. AI uyarıları: şüpheli ilan tespiti

AI, puanların yanında **"bu ilan şüpheli mi, neden?"** sorusunu da yanıtlar. Şu durumlarda ilan yöneticiye uyarı olarak düşer:

- **AI şüpheli bulursa** — fotoğraflar başlıkla uyuşmuyor; fiyat gerçekçi olmayacak kadar düşük (dolandırıcılık şüphesi); anlamsız ya da deneme içerik; yasak ürün; IBAN, kapora veya WhatsApp ile site dışına yönlendirme. *(Sadece ucuz ya da eski olmak tek başına şüpheli sayılmaz.)*
- **Puanlar çok düşükse** — üç puanın ortalaması 1,5'in altında (1-1-1 ve 1-1-2 düşer, 1-2-2 düşmez).

**Yeniden değerlendirme.** Yönetici var olan herhangi bir ilan için AI incelemesini ilan sayfasındaki yönetici şeridinden (**AI incelemesi yap / yenile**) ya da paneldeki İlanlar tablosundan başlatabilir. Başlık, açıklama, fiyat, kategori ya da fotoğraflar değişince (satıcının düzenlemesi veya yöneticinin Veri Tarayıcısı'ndaki düzenlemesi) değerlendirme kendiliğinden yenilenir; sadece fotoğraf sırası değişirse yenilenmez. Değerlendirme sürerken ilan yeniden düzenlenirse ikinci bir süreç açılmaz, çalışan süreç güncel içeriği baştan değerlendirir; böylece eski içeriğe ait bir sonuç yenisinin üzerine yazılmaz.

Yönetici bunu üç yerde görür: üst menüde **"Yönetim" yanında kırmızı sayı**, genel bakışta **uyarı şeridi** ve **AI Uyarıları** bölümünde nedenleri, puanları ve piyasa fiyatıyla birlikte bir kart. Karar **Sorun yok** ya da **Yayından kaldır**. İlan yeniden değerlendirilip temiz çıkarsa uyarı kendiliğinden kalkar; yine şüpheli çıkarsa tekrar açılır.

> Gerçek test: anlamsız karakterlerle açılmış bir deneme ilanını Gemini *"başlık ve açıklamada anlamsız rastgele karakterler var, ürün bilgisi yok"* diyerek işaretledi ve uyarı panelde göründü.

### 5. Topluluk güvenliği ve güven kuralı

- **Satıcı değerlendirmeleri:** kullanıcılar satıcılara 1–5 yıldız ve yorum bırakır; satıcı profilinde ortalama ve yıldız dağılımı görünür. Herkes bir satıcıya bir kez değerlendirme verir (sonra düzenleyebilir).
- **İlan şikayetleri:** hazır nedenler + açıklama; aynı kişi aynı ilanı bir kez şikayet edebilir. Yönetici şikayeti **haklı** (ilan kaldırılır) ya da **geçersiz** bulur.
- **Güven kuralı:** bir satıcının
  - puan ortalaması **2,5'in altındaysa** (en az 2 değerlendirmeyle), **ya da**
  - ilanları **en az 2 farklı kişi** tarafından şikayet edildiyse (geçersiz sayılanlar hariç), **ya da**
  - yönetici onu elle işaretlediyse

  yeni ilanları **yayına girmeden önce yönetici onayından geçer**. Satıcı bunu ilan verirken görür.

### 6. İlan üzerinden mesajlaşma

- İlan sayfasında **"Satıcıya mesaj gönder"** — konuşma o ilana bağlı açılır; aynı ilan için ikinci kez yazınca mevcut sohbete devam edilir.
- Apple Mesajlar düzeni: solda sohbet listesi (karşı taraf, alıcı/satıcı rolü, ilan adı, son mesaj, okunmamış sayısı), sağda sohbet; üstte ilanın fotoğrafı ve fiyatı.
- **Canlı:** açık sohbet 4 saniyede bir yeni mesajları çeker (sekme görünürken), üst menüdeki okunmamış rozeti güncellenir. Mesajlar ID ile tekilleştirilir, aynı mesaj iki kez görünmez.
- Enter gönderir, Shift+Enter alt satır; **JavaScript kapalıyken de** form normal şekilde çalışır.
- Satıcı ilanı silse bile sohbet kalır ("İlan kaldırıldı" yazar); engellenmiş kullanıcıya mesaj gönderilemez.
- Sınırlar: mesaj başına 1000 karakter, dakikada 20 mesaj. Her sohbet kendi dosyasında, `flock` ile kilitlenerek yazılır — aynı anda gelen iki mesaj kaybolmaz.

### 7. Yönetim paneli

| Bölüm | Ne yapar |
|---|---|
| **Genel Bakış** | İlan/yayın/onay/şikayet sayıları, son ilanlar ve üyeler, AI durumu, kategorilere göre dağılım grafiği, AI uyarı şeridi |
| **AI Uyarıları** | Yapay zekânın şüpheli bulduğu ya da çok düşük puanladığı ilanlar; Sorun yok / Yayından kaldır |
| **Onay Bekleyenler** | Güven kuralına takılan satıcıların ilanları; satıcının nedenleri ve AI özetiyle |
| **İlanlar** | Arama, durum değiştirme, AI'ı yeniden çalıştırma, kalıcı silme |
| **Şikayetler** | Açık / tüm şikayetler; haklı veya geçersiz kararı |
| **Kullanıcılar** | Yönetici yapma, engelleme, onaya tabi tutma, silme (yönetici kendi hesabını kilitleyemez) |
| **Analiz** | Chart.js grafikleri: günlük yeni ilan / üye / mesaj (7, 30, 90 gün), kategori ve fiyat dağılımı, ilan durumları (satılanlar dahil), AI puan ortalamaları, şikayet nedenleri, en çok ilan verenler, en çok favorilenenler; her grafiğin tablo görünümü |
| **Veri Tarayıcısı** | phpMyAdmin benzeri: bütün JSON verisini (kullanıcılar, ilanlar, sohbetler, şikayetler, değerlendirmeler) tablo ya da renkli JSON olarak görme, arama, sıralama, kayıt ekleme / düzenleme / silme, JSON indirme |

Veri tarayıcısında her kayıt kaydedilmeden önce alan alan doğrulanır (tipler, izinli değerler, var olan kullanıcı id'leri, ilan fotoğraflarının gerçekten var olması); bozuk kayıt siteye yazılmaz. Şifre özetleri hiç gösterilmez, "sifre" alanıyla yenisi verilebilir. Kullanıcı ya da ilan silmek sitenin kendi temizliğini kullanır (bağlı ilanlar, fotoğraflar, sohbetler).

Bütün işlemler CSRF korumalı POST istekleridir. İlk yönetici komut satırından oluşturulur (bkz. [Kurulum](#kurulum)).

### 8. Tasarım: liquid glass ve kaydırmalı tanıtım

- **Normalizm + glassmorphism:** taş rengi zemin (`#f3f2ee`), mürekkep siyahı metin, gradyansız sade bir dil.
- **Kaydırmalı tanıtım sahnesi:** sayfa kaydıkça tek bir cam mercek dört adım boyunca biçim değiştirir — başlığı saran hap → ilan veren telefon → AI değerlendirme kartı → güven dairesi. Arkada gerçek ilan kartları ve kategori kelimeleri paralaks ile akar.
- **WebGL cam shader'ı** (`assets/js/cam.js`): yuvarlatılmış dikdörtgen SDF'i, kenarda dairesel kırılma bandı, renk sapması, küçültülmüş bulanık doku ile buzlu merkez ve parlama. WebGL yoksa CSS yedeğine düşer.
- Tanıtımdaki telefon **sitedeki gerçek ilanlardan rastgele birini** gösterir ve 10 saniyede bir yaylı, jöle gibi bir "blup" animasyonuyla değişir; köşedeki etiket ve süre ilanın gerçek yaşından hesaplanır ("Yeni ilan · 3 saat önce", "Elektronik · Telefon · 1 hafta önce").
- **SVG logo**, Phosphor ikonları, Inter yazı tipi.

### 9. Mobil: uygulama gibi deneyim

760 pikselden dar ekranlarda site bir uygulamaya dönüşür:

- **Yüzen liquid glass sekme çubuğu** (Keşfet, İlanlar, Mesajlar, Hesabım + ayrı "İlan ver" dairesi):
  - basınca seçim hapı kalkar ve ikonların üstünde **büyüten bir cam merceğe** dönüşür,
  - **basılı tutunca** daha da büyür (destekleyen cihazlarda kısa titreşim),
  - parmakla **sürüklenir**, hıza göre damla gibi uzar, kenardan taşınca çubuk lastik gibi esner,
  - bırakınca en yakın sekmeye **yay fiziğiyle** salınarak oturur; dokunulan yerden ışık dalgası yayılır,
  - Chromium'da kenarlar, çalışma anında üretilen **SVG yer değiştirme haritasıyla** arkadaki içeriği gerçekten büker.
- Yatay kaydırılan **kategori çipleri**, iki sütunlu ilan ızgarası, alttan kayan **filtre paneli**.
- İlan detayında tam genişlikte **kaydırmalı galeri** ve altta sabit **fiyat + "Mesaj gönder"** çubuğu.
- **Ana ekrana ekle** (manifest, 180/192/512 px ikonlar, kısayollar), çentik ve alt çizgi için `safe-area` boşlukları, iOS'ta form alanlarında yakınlaşma engeli.
- `prefers-reduced-motion` açıkken animasyonlar sadeleşir.

---

## Mimari

| Katman | Teknoloji |
|---|---|
| Sunucu | PHP 8.2 (`declare(strict_types=1)`), oturum tabanlı kimlik doğrulama |
| Depolama | JSON dosyaları — kilitli okuma/yazma (`LOCK_EX`, `flock`) |
| Ön yüz | HTML + tek CSS dosyası + vanilla JavaScript (framework yok) |
| Grafik | WebGL 1 fragment shader, Canvas 2D, SVG filtreleri |
| Veri grafikleri | Chart.js 4 (CDN üzerinden, sadece yönetim panelinin Analiz sayfasında) |
| Yapay zekâ | Google Gemini REST API (cURL), Google Arama ile grounding |
| İkonlar | Phosphor Icons (light + fill) |
| Sunum | Apache (XAMPP, `.htaccess`) ya da PHP yerleşik sunucusu (`router.php`) |

```mermaid
flowchart TB
    subgraph Tarayıcı
        UI[Sayfalar<br/>index · ilan · mesajlar · admin]
        JS[app.js · sekme.js · mesaj.js<br/>tanitim.js · cam.js · donen-ilan.js]
    end
    subgraph PHP
        P[Sayfa betikleri] --> INC[includes/<br/>functions · ai · topluluk · sohbet]
        API[mesaj-api.php · ai-durum.php · gorsel.php]
        CLI[tools/ai-degerlendir.php<br/>arka plan süreci]
    end
    subgraph VERI ["data/ — dışarıya kapalı"]
        U[(users.json)]
        I[(ilanlar/ID/ilan.json + img/)]
        S[(sohbetler/ID.json)]
        T[(sikayetler.json<br/>degerlendirmeler.json)]
    end
    UI --> P
    JS -- fetch / yoklama --> API
    P -- popen --> CLI
    CLI -- REST --> G[[Google Gemini]]
    INC --> U & I & S & T
    API --> I & S
    CLI --> I
```

**Bazı tasarım kararları:**

- **Veritabanı yerine JSON:** kurulumsuz çalışır, ders kapsamındaki dosya işlemlerini gösterir. Her ilan kendi klasöründe tutulur (`ilan.json` + `img/`), böylece bir ilanı silmek tek bir klasörü silmek demektir. Yazmalar kilitlenir; AI sonucu kaydedilirken ilan yeniden okunur ki arada yapılan değişiklikler ezilmesin.
- **Görseller doğrudan sunulmaz:** `data/` dışarıya kapalıdır, fotoğraflar `gorsel.php` üzerinden ID ve dosya adı doğrulanarak, uzun önbellek başlıklarıyla sunulur.
- **Arka plan işi için kuyruk yok:** AI değerlendirmesi `popen`/`exec` ile ayrı bir PHP CLI süreci olarak başlatılır; Windows ve Linux için ayrı komutlar vardır.
- **Kademeli geliştirme:** mesaj gönderme, sekmeler, filtreler JavaScript'siz de çalışır; JS deneyimi zenginleştirir.

---

## Klasör yapısı

```
Ogrenciden/
├── index.php            Ana sayfa: tanıtım sahnesi + kategori vitrini / ilan listesi, arama, filtre
├── ilan.php             İlan detayı: galeri, satıcı, AI değerlendirmesi, şikayet, mesaj butonu
├── ilan-olustur.php     İlan verme formu (alt kategori, 5 fotoğraf, güven kuralı uyarısı)
├── ilan-duzenle.php     İlan düzenleme: metin, fiyat, kategori, fotoğraf ekle/kaldır/kapak seç
├── ilan-satis.php       Sahibin ilanını “Satıldı” yapması / tekrar yayına alması (POST)
├── favori.php           Favoriye ekle / çıkar (POST; fetch için JSON döner)
├── favoriler.php        Favorilerim sayfası
├── mesajlar.php         Sohbet listesi + sohbet ekranı
├── mesaj-api.php        Yeni mesajları ve okunmamış sayısını JSON döner (yoklama)
├── satici.php           Satıcı profili, puan dağılımı, değerlendirmeler
├── hesabim.php          Kullanıcının kendi ilanları
├── admin.php            Yönetim paneli (8 bölüm)
├── giris.php · kayit.php · cikis.php
├── gorsel.php           data/ içindeki fotoğrafları güvenli şekilde sunar
├── ai-durum.php         İlan sayfasının AI sonucunu yokladığı uç
├── router.php           PHP yerleşik sunucusu için yönlendirici (gizli klasörleri kapatır)
├── manifest.json        PWA: ana ekrana ekleme
├── docs/medya/          README için tanıtım videosu, hareketli önizleme ve görseller
│
├── includes/
│   ├── init.php         Oturum, sabitler, kategoriler, alt kategoriler, ikonlar
│   ├── functions.php    JSON depolama, kullanıcılar, ilanlar, görseller, CSRF, akıllı arama
│   ├── ai.php           Gemini istemcisi, araştırma + puanlama, AI uyarıları
│   ├── topluluk.php     Şikayetler, satıcı değerlendirmeleri, güven kuralı
│   ├── sohbet.php       Sohbet depolama, kilitli yazma, okunmamış sayıları, hız sınırı
│   ├── header.php · footer.php (mobil sekme çubuğu dahil)
│   ├── veri.php         Veri tarayıcısının katmanı: koleksiyonlar, alan doğrulama, kaydet / sil
│   ├── admin-analiz.php · admin-veri.php   Panelin Analiz ve Veri Tarayıcısı bölümleri
│   └── ilan-kart.php · ilan-form.php · ai-bolum.php · auth-panel.php
│
├── tools/               Sadece komut satırından çalışır (web'den 404)
│   ├── admin-olustur.php
│   ├── ai-degerlendir.php
│   └── ornek-veri.php   Deneme hesapları + örnek ilanlar (yükle / --sil)
│
├── assets/
│   ├── css/style.css
│   ├── js/
│   │   ├── app.js         Görünüm tercihi, son gezilenler, galeri, filtre paneli, AI yoklama
│   │   ├── cam.js         WebGL liquid glass shader'ı
│   │   ├── tanitim.js     Kaydırmalı tanıtım sahnesi
│   │   ├── donen-ilan.js  Tanıtımdaki telefonun dönen ilanları
│   │   ├── sekme.js       Mobil sekme çubuğu: yay fiziği, sürükleme, SVG kırılma
│   │   └── mesaj.js       Sohbet: gönderme, canlı yoklama, rozetler
│   └── img/              SVG logo ve uygulama ikonları
│
├── ornek-veri/gorseller/ Örnek ilanların fotoğrafları (Wikimedia Commons, lisanslar KAYNAKLAR.md'de)
│
└── data/                 Çalışma verisi (git'e girmez, dışarıya kapalı)
```

---

## Veri modeli

<details>
<summary><b>İlan</b> — <code>data/ilanlar/&lt;id&gt;/ilan.json</code></summary>

```jsonc
{
  "id": "bd5dc57be119",            // 12 haneli onaltılık, rastgele
  "sahip_id": "…",
  "baslik": "Iphone 11",
  "aciklama": "…",
  "kategori": "elektronik",
  "alt_kategori": "telefon",
  "fiyat": 5000,
  "gorseller": ["11fb51b20811e372.jpg"],   // img/ klasöründe
  "durum": "aktif",                // aktif | onay_bekliyor | kaldirildi
  "olusturma": "2026-12-12T20:10:00+03:00",
  "ai": {
    "durum": "hazir",              // bekliyor | calisiyor | hazir | hata
    "urun_adi": "…", "tanitim": "…",
    "durum_puani": 3, "fiyat_puani": 4, "alinabilirlik_puani": 3,
    "piyasa_fiyat_araligi": "…", "ozet": "…",
    "supheli": false, "supheli_nedeni": "",
    "kaynaklar": [{ "baslik": "…", "url": "…" }],
    "model": "gemini-3.5-flash-lite", "tarih": "…"
  },
  "inceleme": {                    // sadece AI uyarısı varsa
    "durum": "acik",               // acik | temiz | kaldirildi
    "nedenler": ["AI şüpheli buldu: …"],
    "tarih": "…", "karar_veren": "…", "karar_tarihi": "…"
  }
}
```
</details>

<details>
<summary><b>Sohbet</b> — <code>data/sohbetler/&lt;id&gt;.json</code></summary>

```jsonc
{
  "id": "9ecaefffeba3",            // sha256(ilan_id|alici_id) → bir ilan + bir alıcı = tek sohbet
  "ilan_id": "…", "ilan_baslik": "…",   // ilan silinse de başlık kalır
  "satici_id": "…", "alici_id": "…",
  "olusturma": "…", "guncelleme": "…",
  "okunan": { "<kullanici_id>": 4 },     // kimin kaç mesajı okuduğu
  "mesajlar": [{ "id": "…", "gonderen_id": "…", "metin": "…", "tarih": "…" }]
}
```
</details>

<details>
<summary><b>Diğer dosyalar</b></summary>

| Dosya | İçerik |
|---|---|
| `data/users.json` | Kullanıcılar: ad, e-posta, `password_hash` ile şifre özeti, rol (`uye`/`admin`), engel ve onay bayrakları |
| `data/sikayetler.json` | İlan şikayetleri: neden, açıklama, durum (`acik`/`kabul`/`red`) |
| `data/degerlendirmeler.json` | Satıcı puanları ve yorumları |
| `data/ai.log` | Arka plan AI süreçlerinin çıktısı |
</details>

---

## Kurulum

### Gereksinimler

- **PHP 8.2+** — `curl` ve `mbstring` eklentileriyle (XAMPP'ta ikisi de hazır gelir)
- (İsteğe bağlı) Ücretsiz bir **Google Gemini API anahtarı** — AI değerlendirmesi için

### 1. Projeyi çalıştır

**PHP yerleşik sunucusuyla** (en hızlısı):

```bash
php -S 127.0.0.1:8000 router.php
```

→ <http://127.0.0.1:8000>

**XAMPP ile:** klasörü `htdocs/` altına kopyala, Apache'yi başlat → `http://localhost/Ogrenciden`. `data/`, `includes/` ve `tools/` klasörlerindeki `.htaccess` dosyaları bu klasörleri dışarıya kapatır.

> `data/` klasörü ilk açılışta otomatik oluşturulur; PHP'nin bu klasöre yazma izni olmalı. Henüz `data/users.json` yoksa site ilk açılışta **deneme hesaplarını ve örnek ilanları kendiliğinden yükler** (bkz. [Deneme hesapları](#deneme-hesapları-ve-örnek-veri)).

### 2. Yapay zekâyı aç (isteğe bağlı)

AI değerlendirmesi için ücretsiz bir Google Gemini API anahtarı gerekir. Anahtar olmadan da site tam çalışır; sadece AI özellikleri kapalı kalır.

1. <https://aistudio.google.com/apikey> adresinden bir API anahtarı al.
2. Proje klasöründe (`index.php` ile aynı yerde) **`config.local.php`** adında yeni bir dosya oluştur ve içine şunu yaz:

```php
<?php
return [
    'gemini_api_key' => 'BURAYA_API_ANAHTARINI_YAZ',
];
```

3. Sayfayı yenile. Yönetici panelinde **AI değerlendirmesi → Durum: Açık** görünüyorsa hazırdır.

`config.local.php` `.gitignore`'dadır, depoya hiç girmez. Tarayıcıdan açılmaya çalışılırsa yerleşik sunucuda `router.php` engeller, XAMPP'ta ise PHP dosyayı çalıştırır ve ekrana hiçbir şey yazmaz; anahtar görünmez. **Anahtarı kimseyle paylaşma, koda veya README'ye yazma.**

İstersen aynı dosyaya şu ayarları da ekleyebilirsin; yazmazsan varsayılanlar kullanılır:

| Ayar | Varsayılan | Açıklama |
|---|---|---|
| `gemini_api_key` | boş | Boşsa AI kapalıdır; site yine çalışır |
| `gemini_model` | `gemini-3.5-flash-lite` | Görsel destekli herhangi bir Gemini modeli |
| `gemini_arama` | `true` | `false` ise internet araştırması hiç denenmez, sadece ilan bilgisi ve fotoğraflara bakılır |

Dosya oluşturmak istemezsen anahtar `GEMINI_API_KEY` ortam değişkeniyle de verilebilir.

### 3. Kendi yöneticini oluştur (isteğe bağlı)

Deneme için aşağıdaki demo yönetici hesabı yeterlidir. Kendi hesabını yönetici yapmak istersen:

```bash
php tools/admin-olustur.php ornek@ogrenci.edu.tr "Ad Soyad"
```

Şifre verilmezse güçlü bir şifre üretilip ekrana yazılır. E-posta zaten kayıtlıysa sadece rolü yönetici yapılır.

### 4. Bir ilanı elle değerlendirmek

```bash
php tools/ai-degerlendir.php <ilan_id>
```

### Telefondan / başka cihazdan açmak

Sunucuyu tüm ağ arayüzlerinde başlat ve aynı Wi-Fi'daki cihazdan bilgisayarın yerel IP'si ile gir:

```bash
php -S 0.0.0.0:8000 router.php
# telefonda: http://<bilgisayarın-IP-adresi>:8000
```

Windows'ta güvenlik duvarı engellerse (yönetici PowerShell):

```powershell
New-NetFirewallRule -DisplayName "Ogrenciden 8000 (yerel ag)" -Direction Inbound -Protocol TCP -LocalPort 8000 -RemoteAddress LocalSubnet -Action Allow
```

> "Ana ekrana ekle" ile tarayıcısız açılma HTTPS gerektirir; yerel ağ adresinde site normal tarayıcıda çalışır.

---

## Deneme hesapları ve örnek veri

Proje, sunum ve deneme için **sentetik** bir veri setiyle gelir: 7 hesap, 29 fotoğraflı ilan (farklı kategorilerde; biri *Satıldı*, biri *Onay bekliyor*), 3 sohbet, satıcı değerlendirmeleri, favoriler ve yönetim panelinde görünen açık bir şikayet. Bu hesaplar yalnızca bu projeye aittir, gerçek kişilere ait değildir.

| Rol | E-posta | Şifre | Ne görmek için |
|---|---|---|---|
| **Yönetici** | `yonetici@ogrenciden.test` | `yonetici123` | Yönetim paneli: onay bekleyen ilan, şikayet, Analiz, Veri Tarayıcısı |
| Üye | `zeynep@ogrenciden.test` | `ogrenci123` | Okunmamış mesaj, satılmış ilan, 2 değerlendirme |
| Üye | `elif@ogrenciden.test` | `ogrenci123` | Favoriler (4 ilan), anlaşılmış bir sohbet |
| Üye | `mert@ogrenciden.test` | `ogrenci123` | Alıcı tarafında sohbet, ilanlar |
| Üye | `can@ogrenciden.test` | `ogrenci123` | Onay bekleyen ilan (scooter) |
| Üye | `deniz@ogrenciden.test` | `ogrenci123` | Satıcı profili, ilanlar |
| Üye | `ayse@ogrenciden.test` | `ogrenci123` | Satın alma sohbeti, şikayet edilen ilan |

Şifreler `password_hash` ile özetlenip `data/users.json`'a yazılır; düz hali sadece bu tabloda ve `tools/ornek-veri.php`'de durur.

**Yükleme ve silme.** `data/users.json` yoksa (projeyi yeni indirdiysen) site ilk açılışta bu veriyi kendisi yükler. Var olan bir kuruluma elle eklemek veya kaldırmak için:

```bash
php tools/ornek-veri.php        # örnek veriyi ekler (zaten varsa dokunmaz)
php tools/ornek-veri.php --sil  # sadece örnek kayıtları siler, diğer kayıtlara dokunmaz
```

XAMPP'ta `php` komutu tanınmıyorsa: `C:\xampp\php\php.exe tools\ornek-veri.php`.

Örnek kayıtların id'leri sabit bir anahtardan türetildiği için betik tekrar tekrar çalıştırılabilir ve silme yalnızca bu kayıtları bulur. İlan fotoğrafları `ornek-veri/gorseller/` klasöründen kopyalanır; hepsi Wikimedia Commons'tan serbest lisanslı (CC BY / CC BY-SA) fotoğraflardır, yazar ve lisans bilgileri [`ornek-veri/gorseller/KAYNAKLAR.md`](ornek-veri/gorseller/KAYNAKLAR.md) dosyasındadır. Örnek ilanlarda AI değerlendirmesi yoktur; AI açıksa yeni verilen ilanlar değerlendirilir.

---

## Güvenlik

| Tehdit | Önlem |
|---|---|
| XSS | Bütün çıktılar `e()` (`htmlspecialchars`) ile kaçırılır; mesajlar JS tarafında `textContent` ile eklenir |
| CSRF | Her form ve her yönetici işlemi oturuma bağlı token ile doğrulanır |
| Şifreler | `password_hash` / `password_verify`; girişte `session_regenerate_id` |
| Yetki | Sayfa başında `giris_gerekli()` / `admin_gerekli()`; sohbetleri sadece iki taraf görür; engellenen ya da silinen kullanıcının oturumu kapanır |
| Dosya yükleme | Uzantı + `getimagesize` ile içerik doğrulaması, boyut ve adet sınırı, sunucuda rastgele dosya adı |
| Yol geçişi | ID'ler (`[0-9a-f]{12}`) ve görsel adları katı biçimde doğrulanır; `data/` web'den erişilemez |
| Hassas dosyalar | `data/`, `includes/`, `tools/` hem `.htaccess` hem `router.php` ile kapalı; `config.local.php` `router.php` ile kapalı, XAMPP'ta çalıştırılırsa boş sayfa verir; `tools/` betikleri web'den çağrılırsa 404 döner |
| Prompt injection | İlan metni AI istemine etiketli veri olarak verilir, talimat olarak uygulanmaz |
| Spam | Mesajda dakika başına sınır ve uzunluk sınırı; şikayet ve değerlendirmede kişi başına bir kayıt |
| Yarış durumları | JSON yazmaları `LOCK_EX`, sohbetler `flock` ile oku-değiştir-yaz |
| Bozuk / okunamayan veri dosyası | `json_oku` boş liste döndürmez, işlemi durdurup hangi dosyanın okunamadığını gösterir; hiçbir şey yazılmaz, böylece mevcut veri boş listeyle ezilmez. Dosya hiç yoksa (yeni kurulum) boş başlar |

---

## Ayarlanabilir değerler

| Sabit | Dosya | Varsayılan | Anlamı |
|---|---|---|---|
| `GORSEL_MAX_ADET` | `includes/functions.php` | 5 | İlan başına fotoğraf |
| `GORSEL_MAX_BOYUT` | `includes/functions.php` | 5 MB | Fotoğraf başına boyut |
| `PUAN_ESIGI` | `includes/topluluk.php` | 2,5 | Bu ortalamanın altındaki satıcı onaya düşer |
| `PUAN_MIN_SAYI` | `includes/topluluk.php` | 2 | Ortalamanın dikkate alınması için en az değerlendirme |
| `SIKAYET_ESIGI` | `includes/topluluk.php` | 2 | Bu kadar farklı kişiden şikayet = onaya düşer |
| `AI_DUSUK_ORTALAMA` | `includes/ai.php` | 1,5 | AI puan ortalaması bunun altındaysa uyarı |
| `ARAMA_ESANLAMLILAR` | `includes/functions.php` | — | Aramadaki eş anlamlı kelimeler |
| `MESAJ_MAX_UZUNLUK` | `includes/sohbet.php` | 1000 | Mesaj karakter sınırı |
| `MESAJ_DAKIKA_SINIRI` | `includes/sohbet.php` | 20 | Dakikada gönderilebilecek mesaj |
| `SURE` | `assets/js/donen-ilan.js` | 10 sn | Tanıtımdaki ilanın değişme aralığı |

Kategoriler, alt kategoriler ve ikonlar `includes/init.php` içinde tek yerde tanımlıdır; yeni bir alt kategori eklemek bir satırdır.

---

## Teknik notlar

- **Yay fiziği:** mobil sekme merceği ve tanıtımdaki ilan geçişi, sönümlü harmonik osilatörle (`a = −k·(x−hedef) − c·v`) kare başına 4 alt adımda hesaplanır; "jöle" etkisi yatay ve dikey ölçeğin hıza göre ters yönde salınmasından gelir.
- **Cam kırılması:** sekme çubuğu için yuvarlatılmış dikdörtgenin işaretli uzaklık alanından bir yer değiştirme haritası Canvas'ta üretilir (kırmızı = x, yeşil = y), `feDisplacementMap` ile `backdrop-filter: url(#…)` olarak uygulanır. Bu yalnızca Chromium'da desteklendiği için diğer tarayıcılar bulanık cama düşer.
- **Uzun basmada bağlantı menüsü:** mobil tarayıcılar bağlantıya basılı tutunca kendi menüsünü açıp sürüklemeyi kestiği için sekmeler JS çalışınca `href` yerine `data-href` taşır; klavye ve ekran okuyucu için `role="link"` ve Enter/Boşluk desteği korunur.
- **UTF-8 sağlamlığı:** mesajlarda geçersiz UTF-8 baştan reddedilir, JSON yanıtları `JSON_INVALID_UTF8_SUBSTITUTE` ile asla boş dönmez.
- **Erişilebilirlik:** anlamlı `aria` etiketleri, görünür odak halkaları, `prefers-reduced-motion` desteği, JS'siz çalışan temel akışlar.

---

<div align="center">

**Öğrenciden** · İzmir Ekonomi Üniversitesi · İnternet Programcılığı II

</div>
