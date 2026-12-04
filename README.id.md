# Patih

**Pustaka Sistem Pendukung Keputusan (SPK / MCDM) untuk PHP yang tidak terikat framework, dengan pencatatan setiap langkah perhitungan.**

[English](README.md) · Bahasa Indonesia

[![CI](https://github.com/patih-php/patih/actions/workflows/ci.yml/badge.svg)](https://github.com/patih-php/patih/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/patih/patih)](https://packagist.org/packages/patih/patih)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Penelitian SPK (skripsi, tugas akhir, aplikasi internal) biasanya menulis ulang SAW, WP, TOPSIS, atau AHP dari nol. Patih menyeragamkannya dalam satu API yang kecil. Metode, normalisasi, pembobotan, dan konversi nilai adalah komponen yang dapat dipertukarkan, dan **jejak perhitungan** (matriks awal, normalisasi, bobot, skor, peringkat) dapat diekspor ke Markdown, HTML, LaTeX, atau JSON, sehingga tabel contoh perhitungan di Bab IV bisa dihasilkan langsung dari kode.

- PHP 8.2+ murni, tanpa dependensi, tanpa framework
- 10 metode dan 6 strategi pembobotan, diuji terhadap pustaka Python [pymcdm](https://github.com/pymcdm/pymcdm), perhitungan referensi independen, dan contoh hitungan manual
- API stabil: Semantic Versioning sejak 1.0 (lihat [Stabilitas](#stabilitas))
- Dokumentasi dwibahasa: <https://patih-php.github.io/patih/>

## Instalasi

```bash
composer require patih/patih
```

## Mulai cepat

Menilai tiga kandidat pada dua kriteria lalu mengurutkannya dengan SAW. Nilai teks diubah menjadi angka oleh skala, dan bobot (angka positif apa pun) dinormalisasi otomatis.

```php
use Patih\Patih;
use Patih\Domain\CriterionType;
use Patih\Scale\CategoricalScale;

$matrix = Patih::matrix()
    ->criterion('C1', 'Kedisiplinan', CriterionType::Benefit, 40,
        new CategoricalScale(['Cukup' => 2, 'Baik' => 3, 'Sangat Baik' => 4]))
    ->criterion('C2', 'Gaji (juta)', CriterionType::Cost, 60)
    ->alternative('A1', ['Baik', 4.5], 'Budi')
    ->alternative('A2', ['Cukup', 6.0], 'Siti')
    ->alternative('A3', ['Sangat Baik', 5.0], 'Andi')
    ->build();

$result = Patih::method('saw')->evaluate($matrix);

$result->best();             // 'A3'
$result->scores();           // ['A1' => 0.9, 'A2' => 0.65, 'A3' => 0.94]
$result->ranking()->ranks;   // ['A1' => 2, 'A2' => 3, 'A3' => 1]
```

## Metode yang didukung

Pilih metode dengan nama lewat `Patih::method('nama')`, atau buat kelasnya langsung untuk mengatur opsinya.

| Nama | Metode | Kelompok | Cara kerja |
|---|---|---|---|
| `saw` | Simple Additive Weighting | Penjumlahan berbobot | Jumlah berbobot nilai yang dinormalisasi linear. Metode dasar yang paling umum. |
| `wp` | Weighted Product | Perkalian berbobot | Mengalikan nilai ternormalisasi yang dipangkatkan bobot; kriteria *cost* memakai pangkat negatif (atau rasio, lewat `CostHandling`). |
| `topsis` | TOPSIS | Jarak ke solusi ideal | Mengurutkan berdasarkan kedekatan ke solusi ideal dan jarak dari solusi anti-ideal. |
| `ahp` | Analytic Hierarchy Process | Perbandingan berpasangan | Menurunkan prioritas dari penilaian berpasangan kriteria dan alternatif, dengan uji konsistensi (CR ≤ 0,1). |
| `moora` | MOORA | Penjumlahan berbobot | Jumlah *benefit* dikurangi jumlah *cost* pada nilai yang dinormalisasi vektor. |
| `vikor` | VIKOR | Kompromi | Menyeimbangkan utilitas kelompok dan penyesalan individu; melaporkan apakah syarat kompromi terpenuhi. |
| `promethee` | PROMETHEE II | Outranking | Peringkat lengkap dari *net flow* preferensi berpasangan, dengan fungsi preferensi per kriteria. |
| `electre` | ELECTRE I | Outranking | Konkordansi dan diskordansi menghasilkan urutan parsial dan kernel, bukan skor. |
| `fuzzy-ahp` | Fuzzy AHP | Berpasangan fuzzy | AHP dengan penilaian fuzzy segitiga; analisis extent Chang (bawaan) atau Buckley. |
| `fuzzy-topsis` | Fuzzy TOPSIS | Jarak fuzzy | TOPSIS pada penilaian linguistik ("Tinggi", "Sangat Tinggi") berupa bilangan fuzzy segitiga (Chen, 2000). |

Varian metode mengikuti rujukan Indonesia yang paling banyak dikutip (Kusumadewi dkk., 2006) secara bawaan dan diganti lewat enum atau argumen bernama, misalnya `new WeightedProduct(CostHandling::NormalizedRatio)`.

### Strategi pembobotan

Setiap metode menerima strategi lewat `->weightedBy()`; dengan cara inilah hibrida seperti AHP-TOPSIS atau Entropy-SAW dibuat.

| Kelas | Sumber bobot |
|---|---|
| `Direct` (bawaan) | Nilai pada kriteria (desimal, persen, atau skala 1-5; dinormalisasi hingga berjumlah 1). |
| `Roc`, `RankSum` | Urutan prioritas kriteria (*rank order centroid*, *rank sum*). |
| `AhpPairwise` | Matriks perbandingan berpasangan antar kriteria. |
| `FuzzyAhpPairwise` | Matriks berpasangan fuzzy (Chang atau Buckley). |
| `Entropy` | Data itu sendiri: kriteria yang lebih beragam bobotnya lebih besar. |
| `Critic` | Data: intensitas kontras dan korelasi antar kriteria. |

## Contoh penggunaan

### Hibrida: bobot AHP dengan peringkat TOPSIS

```php
use Patih\Weighting\AhpPairwise;

$result = Patih::method('topsis')
    ->weightedBy(new AhpPairwise([
        [1,     3],     // C1 tiga kali lebih penting dari C2
        [1 / 3, 1],
    ]))
    ->evaluate($matrix);
```

Matriks berpasangan dengan CR > 0,1 melempar `InconsistentPairwise` (pesan memuat CR, CI, dan RI). Panggil `->allowInconsistent()` pada pembobotan untuk tetap melanjutkan dengan peringatan di jejak.

### Bobot objektif dari data

```php
use Patih\Weighting\Entropy;

$result = Patih::method('saw')->weightedBy(new Entropy())->evaluate($matrix);
```

### AHP penuh dengan penilaian berpasangan alternatif

```php
use Patih\Method\Ahp;

$ahp = new Ahp(
    alternativePairwise: [
        'C1' => [[1, 3, 5], [1 / 3, 1, 2], [1 / 5, 1 / 2, 1]],
        'C2' => [[1, 1 / 2, 1 / 4], [2, 1, 1 / 2], [4, 2, 1]],
    ],
    criteriaPairwise: [[1, 3], [1 / 3, 1]],
);

$result = $ahp->evaluate($matrix);   // nilai sel diabaikan; penilaian berpasangan yang menentukan
```

### Mereproduksi hitungan manual

`roundEachStep(n)` membulatkan setiap hasil antara dan meneruskan nilai terbulat ke langkah berikutnya, seperti hitungan manual, sehingga tabel Anda sama dengan tabel di naskah.

```php
$result = Patih::method('topsis')->roundEachStep(4)->evaluate($matrix);
```

### Menampilkan langkah perhitungan

```php
use Patih\Trace\Export\MarkdownExporter;   // juga HtmlTableExporter, LatexExporter, ArrayExporter

echo (new MarkdownExporter())->export($result->trace());   // label berbahasa Indonesia (bawaan)
// ### Matriks Keputusan Awal, ### Tabel Konversi Nilai, ### Normalisasi Bobot,
// ### Matriks Ternormalisasi, ### Nilai Preferensi, ### Perankingan

Patih::locale('en');   // ganti label jejak ke bahasa Inggris
```

Tabel HTML membawa *class hook* tanpa CSS bawaan; keluaran LaTeX memakai `booktabs`.

### Mereproduksi tabel yang dipublikasikan

Tabel di skripsi jarang sama dengan keluaran perangkat lunak: pembulatan tiap langkah, varian metode lain, atau salah
hitung. `TraceComparator` membandingkan tabel yang dicetak dengan trace, menyebut langkah pertama yang menyimpang, dan
menunjukkan apakah pembulatan atau varian metode yang menjelaskan perbedaannya.

```php
use Patih\Trace\Compare\TraceComparator;

$printed = ['wp.s' => ['A1' => [0.820], 'A2' => [0.885], 'A3' => [0.870]]];   // kunci langkah => baris => angka

$diagnosis = (new TraceComparator())->diagnose(
    Patih::method('wp'),
    $matrix,
    $printed,
    ['normalized-ratio' => new WeightedProduct(CostHandling::NormalizedRatio)],   // varian yang dicoba
);

$diagnosis->cause;                          // DiscrepancyCause::Rounding | Variant | Unexplained | None
$diagnosis->roundingDecimals;               // misalnya 3
$diagnosis->comparison->firstDivergence();  // misalnya 'scores'
```

### Konversi nilai dengan skala

```php
use Patih\Scale\RangeScale;

// [dari, sampai) => skor; null berarti tanpa batas pada sisi itu
new RangeScale([[null, 20, 1], [20, 40, 2], [40, null, 3]]);
```

Nilai yang tidak dapat dipetakan skala melempar `UnmappedValue` yang menyebut alternatif, kriteria, dan nilainya.

### Metode outranking dan kompromi

```php
use Patih\Method\Preference;
use Patih\Method\PrometheeII;

$vikor = Patih::method('vikor', ['v' => 0.5])->evaluate($matrix);      // Q terendah terbaik

$promethee = (new PrometheeII(['C1' => Preference::VShape(30.0)]))->evaluate($matrix);

$electre = Patih::method('electre')->evaluate($matrix);
$electre->scores();                         // null: ELECTRE I menghasilkan urutan parsial
$electre->outranking()->kernel;             // alternatif yang tidak dikalahkan
$electre->outranking()->outranks('A2', 'A1');
```

### Fuzzy TOPSIS dengan penilaian linguistik

```php
use Patih\Domain\CriterionType;
use Patih\Fuzzy\LinguisticScale;

$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->alternative('A1', ['Tinggi', 'Sedang'])
    ->alternative('A2', ['Sedang', 'Sangat Tinggi'])
    ->build();

$result = Patih::method('fuzzy-topsis', [
    'weights' => ['C1' => 'Tinggi', 'C2' => 'Sangat Tinggi'],   // skala Indonesia bawaan
])->evaluate($matrix);
```

Untuk istilah berbahasa Inggris, berikan `'ratings' => LinguisticScale::ratings('en')` dan `'importance' => LinguisticScale::importance('en')`.

### Memuat data dari CSV

```php
use Patih\Domain\Criterion;
use Patih\Input\CsvAdapter;

$criteria = [
    new Criterion('C1', 'Harga', CriterionType::Cost, 50),
    new Criterion('C2', 'Kualitas', CriterionType::Benefit, 50, new CategoricalScale(['Buruk' => 1, 'Baik' => 2])),
];

$matrix = CsvAdapter::fromFile('kandidat.csv', $criteria)->toMatrix();   // kolom: alt,C1,C2
```

### Keputusan kelompok

```php
use Patih\Group\GroupAggregation;
use Patih\Group\Mean;

$pairwise = GroupAggregation::pairwise([$pakar1, $pakar2, $pakar3]);       // rata-rata geometrik (AIJ)
$matrix   = GroupAggregation::ratings([$m1, $m2, $m3], Mean::Geometric);   // gabungkan matriks penilaian
```

### Mendaftarkan metode sendiri

```php
use Patih\Registry\MethodRegistry;

MethodRegistry::register('metodeku', fn (array $options) => new MetodeKu());
Patih::method('metodeku');
```

Skrip lain yang dapat dijalankan ada di [`examples/`](examples).

## Semantik peringkat

Peringkat kompetisi standar (1, 2, 2, 4) dengan penanda seri. `Result::scores()` bernilai `null` untuk metode yang tidak menghasilkan skor (ELECTRE I), dan `isCompleteRanking()` menunjukkan apakah semua alternatif berperingkat.

## Stabilitas

Sejak 1.0.0 Patih memakai [Semantic Versioning](https://semver.org/). Yang dijamin: setiap kelas, antarmuka, enum, konstanta, serta metode publik atau *protected* non-`@internal` yang tercantum di `tests/Fixtures/public-api.txt` (termasuk titik perluasan `Method`, `AbstractMethod`, `Normalizer`, `WeightingMethod`, `Scale`, `Exporter`, `Adapter`), nama registri (`saw`, `wp`, …) beserta opsinya, dan kunci langkah jejak (`matrix.raw`, `scores`, …). Tidak dijamin: kelas `@internal`, teks label jejak di `src/Lang`, dan penambahan dukungan versi PHP. Menaikkan versi PHP minimum hanya dilakukan pada rilis mayor. Lihat [CHANGELOG.md](CHANGELOG.md).

## Pengembangan

Gunakan *dev shell* Nix (`nix develop`) atau PHP ≥ 8.2 dengan Composer.

```bash
composer test      # Pest
composer analyse   # PHPStan, level max
composer cs        # PHP-CS-Fixer (dry run)
composer docs      # buat ulang halaman metode dengan menjalankan setiap contoh
```

`tests/Fixtures/pymcdm.json` dihasilkan oleh `tools/pymcdm_fixtures.py` (hanya untuk pengembangan; hasilnya di-commit).

## Sitasi dan lisensi

MIT. Lihat [LICENSE](LICENSE). Untuk mengutip Patih, gunakan [CITATION.cff](CITATION.cff).
