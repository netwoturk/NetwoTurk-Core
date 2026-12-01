# ntcreatorrewards sahiplik ve sürüm kaydı

Bu belge, `ntcreatorrewards` kod adlı **Influencer Ajans – Yayıncı Ödül Sistemi** PrestaShop modülünün kaynak ve sürüm kaydını tutar.

## Hak sahibi ve ürün kimliği

- Hak sahibi / geliştirici marka: **NetwoTürk**
- Kullanıldığı proje: **Influencer Ajans** (`influencerajans.com`)
- Teknik ürün kodu: `ntcreatorrewards`
- Platform: PrestaShop 8.2 ve uyumlu 8.x sürümleri
- Modül yazarı alanı: `NetwoTürk`
- Dağıtım durumu: Özel mülkiyetli yazılım; açık kaynak lisansı verilmemiştir.

Kaynak kodun bu Git deposundaki tarihli commit geçmişi; modülün geliştirme, hata düzeltme ve sürüm evrim kaydıdır. Bu kayıt, marka veya telif hakkı tescilinin yerine geçmez ancak kaynakların belirli tarihlerde bu depoda bulunduğuna ilişkin teknik kanıt sağlar.

## 1.5.21 üretim kaydı

- Sürüm: `1.5.21`
- Kayıt tarihi: `2026-12-01` (Europe/Istanbul)
- Canlı kullanım alanı: `https://influencerajans.com/`
- Nihai paket adı: `ntcreatorrewards-1.5.21-final.zip`
- Nihai paket SHA-256: `54B0D13B41FF2657C7E5FF6A9A27E72D7E93D86DDA61D0495820617BCB684A63`

SHA-256 değeri, arşivlenmiş dağıtım paketinin daha sonra değiştirilmeden aynı dosya olduğunu doğrulamak için kullanılabilir.

## Kapsam

Bu sürümün kaynakları aşağıdaki ana bileşenleri içerir:

- TikTok yayıncı hesabı doğrulama ve rapor eşleştirme
- Aylık XLSX performans raporu aktarımı
- Dönemsel puan, aktiflik bonusu ve devir kuralları
- Zorunlu teşvik hediyeleri ile tek seferlik kullanım kuralları
- Puanla alınabilen keşfet ve canlı yayın jeton destekleri
- Yayıncı/menajer ayrımı ve ajans üyeliği durumu
- Yönetici talep ekranı ve yönetici bildirim entegrasyonu
- Türkçe yayıncı paneli, mobil uyumlu görünüm ve hediye kataloğu
- NetwoTürk lisans istemcisi

## Doğrulama

Kaynak sürüm numarası `ntcreatorrewards.php` içindeki `NtCreatorRewards::VERSION` sabitinden doğrulanır. Dağıtım paketinin bütünlüğü şu komutla karşılaştırılabilir:

```powershell
Get-FileHash .\ntcreatorrewards-1.5.21-final.zip -Algorithm SHA256
```

Beklenen değer:

```text
54B0D13B41FF2657C7E5FF6A9A27E72D7E93D86DDA61D0495820617BCB684A63
```

## Hak bildirimi

Copyright © 2026 NetwoTürk. Tüm hakları saklıdır.

Bu depoda yer alan üçüncü taraf yazı tipleri ve diğer üçüncü taraf bileşenler kendi lisanslarına tabidir. Bunların lisans metinleri ilgili kaynak klasörlerinde korunur.
