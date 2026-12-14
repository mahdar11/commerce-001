# Sumber foto contoh

Foto untuk `DemoStoreSeeder` (hanya data contoh lokal, bukan foto produk toko). Semuanya foto stok bebas pakai:
[Unsplash License](https://unsplash.com/license) atau [Pexels License](https://www.pexels.com/license/). Keduanya boleh dipakai gratis
tanpa izin dan tanpa atribusi. Sumbernya tetap dicatat di sini.

Setiap foto sudah dipotong ke 960×1200 (4:5) dan disimpan ulang sebagai JPEG tanpa metadata EXIF. Nama file = kode produk.

| File | Produk | Sumber | Lisensi |
| --- | --- | --- | --- |
| GMS-0001.jpg | Gamis | https://unsplash.com/photos/woman-in-black-abaya-dress-56fPjVSHM3o | Unsplash |
| GMS-0002.jpg | Gamis | https://unsplash.com/photos/woman-in-black-hijab-and-black-abaya-IWqXDFBcM7Y | Unsplash |
| BLS-0001.jpg | Blus | https://unsplash.com/photos/woman-in-white-top-and-linen-pants-by-plant-QpvMdWqFe1s | Unsplash |
| KMJ-0001.jpg | Kemeja | https://unsplash.com/photos/red-and-white-plaid-button-up-shirt-GlgDs6_WhTg | Unsplash |
| KMJ-0002.jpg | Kemeja | https://unsplash.com/photos/man-in-white-shirt-looking-away-_B2I8f6W6_A | Unsplash |
| KAS-0001.jpg | Kaos | https://www.pexels.com/photo/a-black-shirt-hanging-on-the-wall-8532638/ | Pexels |
| MKN-0001.jpg | Mukena | https://www.pexels.com/photo/woman-in-white-hijab-praying-7249764/ | Pexels |
| MKN-0002.jpg | Mukena | https://www.pexels.com/photo/woman-in-white-hijab-sitting-on-floor-8748711/ | Pexels |
| JKT-0001.jpg | Jaket | https://unsplash.com/photos/denim-jacket-hanging-on-a-wall-with-tags-i4dlk9dYWKc | Unsplash |
| TAS-0001.jpg | Tas | https://unsplash.com/photos/photography-of-crossbody-bags-k5fUTay0ghw | Unsplash |
| SPT-0001.jpg | Sepatu | https://www.pexels.com/photo/a-white-low-cut-sneakers-4296075/ | Pexels |
| SDL-0001.jpg | Sandal | https://unsplash.com/photos/a-pair-of-flip-flops-on-the-sand-glfcz6er-nA | Unsplash |

Untuk mengganti foto: timpa file dengan kode yang sama, foto potret 4:5, dan perbarui tabel ini.

## Banner beranda

`database/seeders/demo-banners/{slug kategori}.jpg` (1600×640) disusun dari foto-foto di atas, tanpa foto tambahan.
Sumbernya HTML di `demo-banners/sumber/`. Untuk mengubah teks atau foto, sunting HTML-nya, lalu render ulang di 1600×640, mis.:

```bash
"/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --headless=new --hide-scrollbars \
  --allow-file-access-from-files --force-device-scale-factor=1 --window-size=1600,640 \
  --screenshot=wanita.png "file://$PWD/database/seeders/demo-banners/sumber/wanita.html"
```

Simpan hasilnya sebagai JPEG dengan nama yang sama.
