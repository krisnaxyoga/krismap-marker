# Jejer Map Marker

Plugin WordPress untuk menampilkan peta interaktif dengan marker yang dapat diklik. Mendukung OpenStreetMap dan custom image map.

## Fitur Utama

- Multiple maps dengan pengaturan terpisah
- Dua tipe peta: OpenStreetMap dan Custom Image
- Marker dengan popup berisi gambar, deskripsi, dan link
- Tombol fullscreen untuk tampilan lebih besar
- Auto-fit untuk menampilkan semua marker
- Responsive design
- Integrasi dengan Elementor, WPBakery, dan custom themes
- Kategori untuk Maps dan Markers
- Filter markers berdasarkan map

---

## Instalasi

1. Upload folder `jejer-map-marker` ke `/wp-content/plugins/`
2. Aktifkan plugin melalui menu 'Plugins' di WordPress
3. Menu "Map Marker" akan muncul di sidebar admin

---

## Cara Penggunaan

### 1. Membuat Map

1. Pergi ke **Map Marker > Maps > Add New Map**
2. Beri judul map
3. Pilih **Map Type**:
   - **OpenStreetMap**: Peta online dari OpenStreetMap
   - **Custom Image**: Upload gambar peta sendiri
4. Atur pengaturan sesuai kebutuhan
5. Klik **Publish**

#### Pengaturan OpenStreetMap:
- **Center Latitude/Longitude**: Titik tengah peta
- **Default Zoom Level**: Level zoom (1-18)
- **Map Height**: Tinggi peta dalam pixel

#### Pengaturan Custom Image:
- **Map Image**: Upload gambar peta
- **Image Geo Bounds**: Koordinat geografis untuk sudut gambar (North, South, East, West)

#### Pengaturan Umum:
- **Auto Fit All Markers**: Otomatis zoom untuk menampilkan semua marker

### 2. Membuat Marker

1. Pergi ke **Map Marker > Markers > Add New Marker**
2. Beri judul marker
3. Pilih map dari dropdown **"Assign to Map"** di sidebar kanan
4. Klik pada peta untuk menentukan posisi marker
5. Isi konten popup:
   - **Popup Image**: Gambar yang ditampilkan di popup
   - **Description**: Deskripsi lokasi
   - **Link URL**: URL yang dituju saat tombol diklik
   - **Link Text**: Teks tombol (default: "Learn More")
6. Klik **Publish**

### 3. Menampilkan Map

Ada beberapa cara untuk menampilkan map:

---

## Shortcode

Cara paling sederhana untuk menampilkan map.

### Penggunaan Dasar

```
[jejer_map id="123"]
```

Ganti `123` dengan ID map Anda. ID dapat dilihat di:
- Kolom URL saat edit map (contoh: `post=123`)
- Kolom "Shortcode" di daftar Maps

### Contoh di Post/Page

1. Edit post atau page
2. Tambahkan blok "Shortcode" atau "Custom HTML"
3. Masukkan shortcode: `[jejer_map id="123"]`
4. Publish/Update

---

## Elementor

### Menggunakan Widget Jejer Map

1. Edit halaman dengan Elementor
2. Cari widget **"Jejer Map"** di panel kiri
3. Drag widget ke halaman
4. Pilih map dari dropdown
5. Sesuaikan pengaturan jika diperlukan

### Menggunakan Shortcode Widget

1. Edit halaman dengan Elementor
2. Cari widget **"Shortcode"**
3. Drag ke halaman
4. Masukkan: `[jejer_map id="123"]`

### Kode Elementor Widget (untuk Developer)

Widget Elementor tersedia di:
```
/includes/integrations/class-elementor-widget.php
```

---

## WPBakery Page Builder

### Menggunakan Element Jejer Map

1. Edit halaman dengan WPBakery
2. Klik **"Add Element"**
3. Cari **"Jejer Map"** di tab "Content"
4. Klik untuk menambahkan
5. Pilih map dari dropdown
6. Klik **"Save Changes"**

### Menggunakan Raw HTML

1. Edit halaman dengan WPBakery
2. Tambahkan element **"Raw HTML"**
3. Masukkan: `[jejer_map id="123"]`

### Kode WPBakery Element (untuk Developer)

Element WPBakery tersedia di:
```
/includes/integrations/class-wpbakery-element.php
```

---

## Custom Theme (PHP Functions)

Untuk developer yang ingin menampilkan map di theme custom.

### Fungsi Tersedia

#### 1. Menampilkan Map (Echo)

```php
<?php
// Menampilkan map dengan ID 123
jmm_display_map(123);
?>
```

#### 2. Mendapatkan HTML Map (Return)

```php
<?php
// Mendapatkan HTML map
$map_html = jmm_get_map(123);
echo $map_html;
?>
```

#### 3. Menggunakan do_shortcode

```php
<?php
echo do_shortcode('[jejer_map id="123"]');
?>
```

### Contoh Implementasi di Theme

#### Di Template File (single.php, page.php, dll)

```php
<?php get_header(); ?>

<main>
    <article>
        <?php the_content(); ?>

        <!-- Tampilkan Map -->
        <div class="location-map">
            <h2>Lokasi Kami</h2>
            <?php jmm_display_map(123); ?>
        </div>
    </article>
</main>

<?php get_footer(); ?>
```

#### Di Sidebar (sidebar.php)

```php
<aside class="sidebar">
    <div class="widget map-widget">
        <h3>Peta Lokasi</h3>
        <?php jmm_display_map(123); ?>
    </div>
</aside>
```

#### Dengan Conditional Logic

```php
<?php
// Tampilkan map hanya di halaman tertentu
if (is_page('contact') || is_page('location')) {
    jmm_display_map(123);
}

// Tampilkan map hanya untuk post dengan kategori tertentu
if (has_category('store-location')) {
    jmm_display_map(123);
}
?>
```

#### Di Custom Loop

```php
<?php
// Menampilkan map berbeda untuk setiap lokasi
$locations = array(
    'jakarta' => 101,
    'surabaya' => 102,
    'bandung' => 103,
);

foreach ($locations as $city => $map_id) {
    echo '<div class="city-map">';
    echo '<h3>' . ucfirst($city) . '</h3>';
    jmm_display_map($map_id);
    echo '</div>';
}
?>
```

### Kode Theme Functions (untuk Developer)

File fungsi tersedia di:
```
/includes/integrations/class-theme-functions.php
```

---

## Referensi API

### Shortcode Attributes

| Attribute | Type | Default | Description |
|-----------|------|---------|-------------|
| id | integer | required | ID dari map yang akan ditampilkan |

### PHP Functions

| Function | Parameters | Return | Description |
|----------|------------|--------|-------------|
| `jmm_display_map($map_id)` | int $map_id | void | Langsung menampilkan (echo) map |
| `jmm_get_map($map_id)` | int $map_id | string | Mengembalikan HTML map |

### JavaScript Events

Map menggunakan Leaflet.js. Anda dapat mengakses instance map melalui DOM:

```javascript
// Contoh: Mendapatkan map instance setelah inisialisasi
document.addEventListener('DOMContentLoaded', function() {
    // Map containers memiliki class .jmm-map
    var mapContainers = document.querySelectorAll('.jmm-map');

    mapContainers.forEach(function(container) {
        // Data tersimpan di data attributes
        console.log(container.dataset.mapType);
        console.log(container.dataset.markers);
    });
});
```

---

## CSS Customization

### Class yang Tersedia

```css
/* Wrapper map */
.jmm-map-wrapper { }

/* Container map */
.jmm-map { }

/* Tombol fullscreen */
.jmm-fullscreen-btn { }

/* Modal fullscreen */
.jmm-modal { }
.jmm-modal-content { }
.jmm-modal-map { }
.jmm-modal-close { }

/* Popup marker */
.jmm-popup { }
.jmm-popup-image { }
.jmm-popup-content { }
.jmm-popup-title { }
.jmm-popup-description { }
.jmm-popup-link { }
```

### Contoh Custom CSS

```css
/* Mengubah tinggi map */
.jmm-map {
    height: 500px !important;
}

/* Mengubah warna tombol popup */
.jmm-popup-link {
    background: linear-gradient(135deg, #ff6b6b 0%, #ee5a5a 100%) !important;
}

/* Mengubah style tombol fullscreen */
.jmm-fullscreen-btn {
    background: #333 !important;
}
.jmm-fullscreen-btn svg {
    color: #fff !important;
}

/* Custom popup width */
.jmm-popup {
    min-width: 350px;
    max-width: 450px;
}
```

---

## Troubleshooting

### Map tidak muncul

1. Pastikan ID map benar
2. Pastikan map sudah di-publish
3. Periksa console browser untuk error JavaScript
4. Pastikan tidak ada konflik CSS dengan theme

### Marker tidak muncul di posisi yang benar

1. Untuk Custom Image Map, pastikan Geo Bounds sudah benar
2. Pastikan koordinat latitude/longitude valid

### Fullscreen tidak berfungsi

1. Periksa apakah ada CSS yang mengoverride z-index modal
2. Pastikan tidak ada konflik dengan plugin lain

### AJAX error saat memilih map di admin

1. Periksa apakah nonce valid
2. Pastikan user memiliki permission yang cukup
3. Periksa console untuk error message

---

## Changelog

### Version 1.0.0
- Initial release
- OpenStreetMap support
- Custom Image Map support
- Marker dengan popup
- Shortcode support
- Elementor widget
- WPBakery element
- Theme functions
- Fullscreen modal
- Auto-fit markers
- Categories untuk Maps dan Markers
- Filter markers by map
- Responsive design

---

## Credits

- [Leaflet.js](https://leafletjs.com/) - Library peta JavaScript
- [OpenStreetMap](https://www.openstreetmap.org/) - Data peta

---

## License

GPL v2 or later
