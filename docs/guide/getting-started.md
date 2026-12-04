# Memulai

```bash
composer require patih/patih   # PHP >= 8.2, tanpa dependensi
```

## Matriks keputusan

Contoh yang dipakai di seluruh dokumentasi: memilih supplier. Harga adalah *cost*, kualitas dan layanan adalah *benefit*. Bobot boleh desimal, persen, atau skala 1–5.

```php
use Patih\Patih;
use Patih\Domain\CriterionType;

$matrix = Patih::matrix()
    ->criterion('C1', 'Harga (juta)', CriterionType::Cost, 30)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit, 40)
    ->criterion('C3', 'Layanan', CriterionType::Benefit, 30)
    ->alternative('A1', [120, 80, 70], 'Supplier A')
    ->alternative('A2', [100, 70, 90], 'Supplier B')
    ->alternative('A3', [150, 95, 85], 'Supplier C')
    ->alternative('A4', [130, 85, 75], 'Supplier D')
    ->build();
```

## Menghitung

```php
$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);

$result->best();            // 'A3'
$result->scores();          // ['A1' => ..., ...]
$result->ranking()->ranks; // ['A1' => 4, ...]; ties: 1, 2, 2, 4
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier B | 0.8947 |
| 2 | Supplier C | 0.8833 |
| 3 | Supplier D | 0.8386 |
| 4 | Supplier A | 0.8202 |

## Metode

| Key | Metode |
|---|---|
| `saw` | [SAW (Simple Additive Weighting)](/methods/saw) |
| `wp` | [WP (Weighted Product)](/methods/wp) |
| `topsis` | [TOPSIS](/methods/topsis) |
| `ahp` | [AHP (Analytic Hierarchy Process)](/methods/ahp) |
| `moora` | [MOORA](/methods/moora) |
| `vikor` | [VIKOR](/methods/vikor) |
| `promethee` | [PROMETHEE II](/methods/promethee) |
| `electre` | [ELECTRE I](/methods/electre) |
| `fuzzy-ahp` | [Fuzzy AHP](/methods/fuzzy-ahp) |
| `fuzzy-topsis` | [Fuzzy TOPSIS](/methods/fuzzy-topsis) |

Gunakan `Patih::method('topsis')` atau langsung `new Topsis()`. Metode kustom: `MethodRegistry::register('nama', fn (array $options) => new MyMethod())`.

## Membaca dari CSV

```php
use Patih\Input\CsvAdapter;

$matrix = CsvAdapter::fromFile('data.csv', $criteria)->toMatrix();   // header: alternatif,C1,C2,...
```
