# Getting started

```bash
composer require patih/patih   # PHP >= 8.2, zero dependencies
```

## The decision matrix

The example used throughout the docs: choosing a supplier. Price is a *cost*, quality and service are *benefits*. Weights may be decimals, percentages or 1–5 importance.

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

## Calculating

```php
$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);

$result->best();            // 'A3'
$result->scores();          // ['A1' => ..., ...]
$result->ranking()->ranks; // ['A1' => 4, ...]; ties: 1, 2, 2, 4
```

| Rank | Alternative | Score |
|---|---|---|
| 1 | Supplier B | 0.8947 |
| 2 | Supplier C | 0.8833 |
| 3 | Supplier D | 0.8386 |
| 4 | Supplier A | 0.8202 |

## Methods

| Key | Method |
|---|---|
| `saw` | [SAW (Simple Additive Weighting)](/en/methods/saw) |
| `wp` | [WP (Weighted Product)](/en/methods/wp) |
| `topsis` | [TOPSIS](/en/methods/topsis) |
| `ahp` | [AHP (Analytic Hierarchy Process)](/en/methods/ahp) |
| `moora` | [MOORA](/en/methods/moora) |
| `vikor` | [VIKOR](/en/methods/vikor) |
| `promethee` | [PROMETHEE II](/en/methods/promethee) |
| `electre` | [ELECTRE I](/en/methods/electre) |
| `fuzzy-ahp` | [Fuzzy AHP](/en/methods/fuzzy-ahp) |
| `fuzzy-topsis` | [Fuzzy TOPSIS](/en/methods/fuzzy-topsis) |

Use `Patih::method('topsis')` or `new Topsis()` directly. Custom methods: `MethodRegistry::register('name', fn (array $options) => new MyMethod())`.

## Reading from CSV

```php
use Patih\Input\CsvAdapter;

$matrix = CsvAdapter::fromFile('data.csv', $criteria)->toMatrix();   // header: alternatif,C1,C2,...
```
