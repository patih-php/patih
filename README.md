# Patih

**Pustaka Sistem Pendukung Keputusan (SPK / MCDM) untuk PHP** · **Decision support (MCDM) library for PHP**

[Bahasa Indonesia](#bahasa-indonesia) · [English](#english)

Status: **1.0** (stable API). Methods: SAW, WP, TOPSIS, AHP, MOORA, VIKOR, PROMETHEE II, ELECTRE I, Fuzzy AHP (Chang / Buckley), Fuzzy TOPSIS (Chen). See [CHANGELOG.md](CHANGELOG.md). Docs: `docs/` (VitePress, Indonesian + English; `composer docs` regenerates the method pages by running every example).

---

## Bahasa Indonesia

Skripsi SPK biasanya menulis ulang SAW/WP/TOPSIS/AHP dari nol. Patih menyeragamkannya: metode, normalisasi, pembobotan, dan konversi nilai dapat dirangkai, dan **setiap langkah perhitungan tercatat** sehingga tabel Bab IV bisa dihasilkan otomatis.

```bash
composer require patih/patih   # PHP >= 8.2, tanpa dependensi
```

```php
use Patih\Patih;
use Patih\Domain\CriterionType;
use Patih\Scale\CategoricalScale;
use Patih\Trace\Export\MarkdownExporter;

$matrix = Patih::matrix()
    ->criterion('C1', 'Kedisiplinan', CriterionType::Benefit, 40, new CategoricalScale(['Cukup' => 2, 'Baik' => 3]))
    ->criterion('C2', 'Gaji (juta)', CriterionType::Cost, 60)
    ->alternative('A1', ['Baik', 4.5], 'Budi')
    ->alternative('A2', ['Cukup', 6.0], 'Siti')
    ->build();

$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);

$result->best();                    // 'A1'
$result->scores();                  // ['A1' => ..., 'A2' => ...]
$result->ranking()->ranks;          // peringkat (1, 2, 2, 4 bila seri)
echo (new MarkdownExporter())->export($result->trace());   // juga HtmlTableExporter, LatexExporter, ArrayExporter
```

Poin penting:

- **Metode**: `saw`, `wp`, `topsis`, `ahp`, `moora`, `vikor`, `promethee`, `electre`, `fuzzy-ahp`, `fuzzy-topsis`. Varian mengikuti rujukan Indonesia (Kusumadewi dkk., 2006) dan dapat diganti lewat enum, misalnya `new WeightedProduct(CostHandling::NormalizedRatio)`.
- **Pembobotan**: `Direct` (bawaan; desimal, persen, atau skala 1–5, otomatis dinormalisasi), `Roc`, `RankSum`, `AhpPairwise`, `Entropy`, `Critic`. Hibrida cukup `->weightedBy(new AhpPairwise($matriks))`.
- **Konversi nilai**: `RangeScale` dan `CategoricalScale` pada kriteria; nilai yang tidak terpetakan melempar `UnmappedValue` yang menyebut alternatif dan kriterianya.
- **`roundEachStep(n)`**: pembulatan tiap langkah diteruskan ke langkah berikutnya, agar hasil sama dengan hitungan manual.
- **AHP**: bawaan *normalisasi kolom + rata-rata baris*; `AhpMethod::Eigenvector` tersedia. CR > 0,1 melempar `InconsistentPairwise` kecuali `->allowInconsistent()`.
- **Bahasa jejak**: `Patih::locale('en')` atau `new MarkdownExporter('en')`; bawaan Indonesia.
- **Keputusan kelompok**: `GroupAggregation::pairwise()` (AIJ) dan `::ratings()` (rata-rata aritmetik/geometrik).
- **ELECTRE I** menghasilkan urutan parsial: `scores()` bernilai `null`, gunakan `$result->outranking()` untuk relasi dan kernel.
- **Input**: `ArrayAdapter`, `CsvAdapter`.

Contoh lengkap: [`examples/`](examples). Pengembangan: `composer test`, `composer analyse`, `composer cs`.

---

## English

Indonesian SPK research tends to rebuild SAW/WP/TOPSIS/AHP from scratch each time. Patih standardizes them: methods, normalizations, weightings and value conversions are composable, and **every calculation step is recorded** so the worked-example tables of a thesis can be generated.

```bash
composer require patih/patih   # PHP >= 8.2, zero dependencies
```

```php
$result = Patih::method('topsis')
    ->weightedBy(new AhpPairwise([[1, 3], [1 / 3, 1]]))   // AHP weights + TOPSIS ranking
    ->roundEachStep(4)                                    // optional: reproduce hand calculations
    ->evaluate($matrix);

Patih::locale('en');                                      // trace labels (default: Indonesian)
echo (new MarkdownExporter())->export($result->trace());
```

- **Methods:** `saw`, `wp`, `topsis`, `ahp`, `moora`, `vikor`, `promethee`, `electre`, `fuzzy-ahp`, `fuzzy-topsis`; variants follow Kusumadewi et al. (2006) by default and are selectable via enums.
- **Weighting:** `Direct`, `Roc`, `RankSum`, `AhpPairwise`, `Entropy`, `Critic` (any positive weights are auto-normalized to sum 1).
- **Scales:** convert raw values (ranges, categories) before calculation; conversions appear in the trace.
- **AHP:** column-mean (default) or eigenvector priorities; CR > 0.1 throws unless `allowInconsistent()`.
- **Ranking:** standard competition ranking (1, 2, 2, 4) with ties flagged. ELECTRE I returns a partial order (`scores()` is `null`; see `$result->outranking()` for the relation and kernel).
- **Group decisions:** `GroupAggregation::pairwise()` (AIJ geometric mean) and `::ratings()` (arithmetic or geometric mean).
- **Exports:** Markdown, HTML (class hooks, no bundled CSS), LaTeX (`booktabs`), JSON.
- **Extending:** `MethodRegistry::register('name', fn (array $options) => new MyMethod())`.

## Development

Dev shell with Nix (`nix develop`) or any PHP ≥ 8.2 + Composer. `composer test` (Pest), `composer analyse` (PHPStan max), `composer cs`.
`tests/Fixtures/pymcdm.json` is generated by `tools/pymcdm_fixtures.py` (dev only, output committed).

## License

MIT. See [LICENSE](LICENSE) and [CITATION.cff](CITATION.cff).

## Stability

From 1.0.0 Patih follows [Semantic Versioning](https://semver.org/). Covered by the promise: every non-`@internal` class, interface, enum, constant and public or protected method listed in `tests/Fixtures/public-api.txt` (including the extension points `Method`, `AbstractMethod`, `Normalizer`, `WeightingMethod`, `Scale`, `Exporter`, `Adapter`), the registry names (`saw`, `wp`, …) and their options, and the trace step keys (`matrix.raw`, `scores`, …). Not covered: `@internal` classes, the numeric text of trace labels in `src/Lang`, and added PHP-version support. Raising the minimum PHP version only happens in a major release.

