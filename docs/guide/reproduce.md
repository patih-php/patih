# Mereproduksi tabel yang dipublikasikan

Tabel Bab IV sering tidak sama dengan hasil perangkat lunak: pembulatan tiap langkah, varian metode yang berbeda (mis. perlakuan kriteria *cost* pada WP), atau salah hitung. `TraceComparator` membandingkan tabel yang dicetak dengan trace dan menyebut **langkah pertama yang menyimpang** serta penyebab yang paling mungkin.

```php
use Patih\Trace\Compare\TraceComparator;

// step key => row label => numbers in column order (only the tables the paper prints)
$printed = ['wp.s' => ['A1' => [0.820], 'A2' => [0.885], 'A3' => [0.870], 'A4' => [0.837]]];

$diagnosis = (new TraceComparator())->diagnose(
    Patih::method('wp'),
    $matrix,
    $printed,
    ['normalized-ratio' => new WeightedProduct(CostHandling::NormalizedRatio)],   // variants to try
);

$diagnosis->cause;                          // DiscrepancyCause::Variant
$diagnosis->variant;                        // 'normalized-ratio'
$diagnosis->roundingDecimals;                // 3
$diagnosis->comparison->firstDivergence(); // NULL
```

## Cara kerja

1. Bandingkan trace presisi penuh dengan tabel cetak (toleransi `new TraceComparator(1e-9)`, atau `TraceComparator::forPrintedDecimals(2)` untuk setengah satuan digit terakhir yang dicetak).
2. Bila berbeda, coba `roundEachStep(1..n)` (nilai bulat diteruskan ke langkah berikutnya).
3. Bila masih berbeda, coba tiap varian yang Anda berikan, dengan dan tanpa pembulatan.
4. Bila tidak ada yang cocok, hasilnya `DiscrepancyCause::Unexplained` dan `comparison->firstDivergence()` menunjuk langkah pertama yang berbeda (urutan perhitungan, bukan urutan tabel Anda), dengan sel terburuknya di `deviations[i]->worstCell`.

## Catatan

- Hanya sel numerik pada tabel referensi yang dibandingkan; langkah yang tidak ada di referensi diabaikan.
- Kunci langkah yang tidak dihasilkan metode (mis. `topsis.ideal` pada SAW) dilaporkan di `unmatchedKeys`; itu pertanda metode atau varian berbeda.
- Penyebab adalah petunjuk, bukan bukti: penulis asli mungkin memakai alat lain yang kebetulan menghasilkan angka yang sama.
