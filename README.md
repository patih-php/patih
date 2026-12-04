# Patih

**A framework-agnostic decision support (SPK / MCDM) library for PHP, where every calculation step is recorded.**

English · [Bahasa Indonesia](README.id.md)

[![CI](https://github.com/patih-php/patih/actions/workflows/ci.yml/badge.svg)](https://github.com/patih-php/patih/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/patih/patih)](https://packagist.org/packages/patih/patih)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Decision-support research in Indonesia (SPK theses, student projects, internal tools) tends to rebuild SAW, WP, TOPSIS or AHP from scratch every time. Patih standardizes them behind one small API. Methods, normalizations, weightings and value conversions are interchangeable parts, and the **trace** of each calculation (raw matrix, normalization, weights, scores, ranking) can be exported as Markdown, HTML, LaTeX or JSON, so the worked-example tables of a thesis come straight from the code.

- Pure PHP 8.2+, zero runtime dependencies, no framework required
- 10 methods, 6 weighting strategies, cross-checked against the Python library [pymcdm](https://github.com/pymcdm/pymcdm), independent reference calculations and hand-worked examples
- Stable API: Semantic Versioning from 1.0 (see [Stability](#stability))
- Documentation in Indonesian and English: <https://patih-php.github.io/patih/>

## Installation

```bash
composer require patih/patih
```

## Quick start

Rate three candidates on two criteria and rank them with SAW. Text ratings are converted to numbers by a scale, and the weights (any positive numbers) are normalized automatically.

```php
use Patih\Patih;
use Patih\Domain\CriterionType;
use Patih\Scale\CategoricalScale;

$matrix = Patih::matrix()
    ->criterion('C1', 'Discipline', CriterionType::Benefit, 40,
        new CategoricalScale(['Fair' => 2, 'Good' => 3, 'Excellent' => 4]))
    ->criterion('C2', 'Salary (million)', CriterionType::Cost, 60)
    ->alternative('A1', ['Good', 4.5], 'Budi')
    ->alternative('A2', ['Fair', 6.0], 'Siti')
    ->alternative('A3', ['Excellent', 5.0], 'Andi')
    ->build();

$result = Patih::method('saw')->evaluate($matrix);

$result->best();             // 'A3'
$result->scores();           // ['A1' => 0.9, 'A2' => 0.65, 'A3' => 0.94]
$result->ranking()->ranks;   // ['A1' => 2, 'A2' => 3, 'A3' => 1]
```

## Supported methods

Pick a method by name with `Patih::method('name')`, or construct the class directly to set its options.

| Name | Method | Family | What it does |
|---|---|---|---|
| `saw` | Simple Additive Weighting | Scoring | Weighted sum of linearly normalized values. The classic baseline. |
| `wp` | Weighted Product | Scoring | Multiplies normalized values raised to their weights; costs use a negative exponent (or a ratio, via `CostHandling`). |
| `topsis` | TOPSIS | Distance to ideal | Ranks by closeness to the ideal solution and distance from the anti-ideal one. |
| `ahp` | Analytic Hierarchy Process | Pairwise comparison | Derives priorities from pairwise judgments of criteria and alternatives, with a consistency check (CR ≤ 0.1). |
| `moora` | MOORA | Scoring | Vector-normalized benefit sum minus cost sum. |
| `vikor` | VIKOR | Compromise | Balances group utility and individual regret; reports whether the compromise conditions hold. |
| `promethee` | PROMETHEE II | Outranking | Complete ranking from net flows of pairwise preferences, with per-criterion preference functions. |
| `electre` | ELECTRE I | Outranking | Concordance and discordance produce a partial order and a kernel instead of scores. |
| `fuzzy-ahp` | Fuzzy AHP | Fuzzy pairwise | AHP with triangular fuzzy judgments; Chang extent analysis (default) or Buckley. |
| `fuzzy-topsis` | Fuzzy TOPSIS | Fuzzy distance | TOPSIS on linguistic ratings ("High", "Very High") as triangular fuzzy numbers (Chen, 2000). |

Method variants follow the most-cited Indonesian reference (Kusumadewi et al., 2006) by default and are switched through enums or named arguments, for example `new WeightedProduct(CostHandling::NormalizedRatio)`.

### Weighting strategies

Any method accepts a strategy through `->weightedBy()`, which is how hybrids such as AHP-TOPSIS or Entropy-SAW are built.

| Class | Weights come from |
|---|---|
| `Direct` (default) | The values on the criteria (decimals, percentages or 1-5 ratings; normalized to sum 1). |
| `Roc`, `RankSum` | A criterion priority order (rank order centroid, rank sum). |
| `AhpPairwise` | A pairwise comparison matrix of the criteria. |
| `FuzzyAhpPairwise` | A fuzzy pairwise matrix (Chang or Buckley). |
| `Entropy` | The data itself: criteria with more dispersion weigh more. |
| `Critic` | The data: contrast intensity and correlation between criteria. |

## Usage examples

### Hybrid: AHP weights with TOPSIS ranking

```php
use Patih\Weighting\AhpPairwise;

$result = Patih::method('topsis')
    ->weightedBy(new AhpPairwise([
        [1,     3],     // C1 is 3x as important as C2
        [1 / 3, 1],
    ]))
    ->evaluate($matrix);
```

A pairwise matrix with CR > 0.1 throws `InconsistentPairwise` (the message includes CR, CI and RI). Call `->allowInconsistent()` on the weighting to proceed with a warning in the trace instead.

### Objective weights from the data

```php
use Patih\Weighting\Entropy;

$result = Patih::method('saw')->weightedBy(new Entropy())->evaluate($matrix);
```

### Full AHP with pairwise judgments of the alternatives

```php
use Patih\Method\Ahp;

$ahp = new Ahp(
    alternativePairwise: [
        'C1' => [[1, 3, 5], [1 / 3, 1, 2], [1 / 5, 1 / 2, 1]],
        'C2' => [[1, 1 / 2, 1 / 4], [2, 1, 1 / 2], [4, 2, 1]],
    ],
    criteriaPairwise: [[1, 3], [1 / 3, 1]],
);

$result = $ahp->evaluate($matrix);   // cell values are ignored; the judgments decide
```

### Reproduce a hand calculation

`roundEachStep(n)` rounds every intermediate result and feeds the rounded value forward, which is what a manual calculation does, so your tables match the printed ones.

```php
$result = Patih::method('topsis')->roundEachStep(4)->evaluate($matrix);
```

### Show the calculation steps

```php
use Patih\Trace\Export\MarkdownExporter;   // also HtmlTableExporter, LatexExporter, ArrayExporter

Patih::locale('en');                       // trace labels; default is Indonesian
echo (new MarkdownExporter())->export($result->trace());
// ### Initial Decision Matrix, ### Value Conversion Table, ### Weight Normalization,
// ### Normalized Matrix, ### Preference Scores, ### Ranking
```

HTML tables carry class hooks and no bundled CSS; LaTeX output uses `booktabs`.

### Reproduce a published table

Thesis tables rarely match software output: per-step rounding, another method variant, or an arithmetic slip.
`TraceComparator` compares the tables a paper prints with the calculation trace, names the first diverging step and
tells whether rounding or a variant explains the difference.

```php
use Patih\Trace\Compare\TraceComparator;

$printed = ['wp.s' => ['A1' => [0.820], 'A2' => [0.885], 'A3' => [0.870]]];   // step key => row => numbers

$diagnosis = (new TraceComparator())->diagnose(
    Patih::method('wp'),
    $matrix,
    $printed,
    ['normalized-ratio' => new WeightedProduct(CostHandling::NormalizedRatio)],   // variants to try
);

$diagnosis->cause;                          // DiscrepancyCause::Rounding | Variant | Unexplained | None
$diagnosis->roundingDecimals;               // e.g. 3
$diagnosis->comparison->firstDivergence();  // e.g. 'scores'
```

### Convert raw values with scales

```php
use Patih\Scale\RangeScale;

// [from, to) => score; null leaves a side unbounded
new RangeScale([[null, 20, 1], [20, 40, 2], [40, null, 3]]);
```

A value no scale can map throws `UnmappedValue` naming the alternative, the criterion and the value.

### Outranking and compromise methods

```php
use Patih\Method\Preference;
use Patih\Method\PrometheeII;

$vikor = Patih::method('vikor', ['v' => 0.5])->evaluate($matrix);      // lowest Q is best

$promethee = (new PrometheeII(['C1' => Preference::VShape(30.0)]))->evaluate($matrix);

$electre = Patih::method('electre')->evaluate($matrix);
$electre->scores();                         // null: ELECTRE I gives a partial order
$electre->outranking()->kernel;             // alternatives that are not outranked
$electre->outranking()->outranks('A2', 'A1');
```

### Fuzzy TOPSIS with linguistic ratings

```php
use Patih\Domain\CriterionType;
use Patih\Fuzzy\LinguisticScale;

$matrix = Patih::matrix()
    ->criterion('C1', 'Price', CriterionType::Cost)
    ->criterion('C2', 'Quality', CriterionType::Benefit)
    ->alternative('A1', ['High', 'Medium'])
    ->alternative('A2', ['Medium', 'Very High'])
    ->build();

$result = Patih::method('fuzzy-topsis', [
    'ratings'    => LinguisticScale::ratings('en'),
    'importance' => LinguisticScale::importance('en'),
    'weights'    => ['C1' => 'High', 'C2' => 'Very High'],
])->evaluate($matrix);
```

### Load data from CSV

```php
use Patih\Domain\Criterion;
use Patih\Input\CsvAdapter;

$criteria = [
    new Criterion('C1', 'Price', CriterionType::Cost, 50),
    new Criterion('C2', 'Quality', CriterionType::Benefit, 50, new CategoricalScale(['Poor' => 1, 'Good' => 2])),
];

$matrix = CsvAdapter::fromFile('candidates.csv', $criteria)->toMatrix();   // columns: alt,C1,C2
```

### Group decisions

```php
use Patih\Group\GroupAggregation;
use Patih\Group\Mean;

$pairwise = GroupAggregation::pairwise([$expert1, $expert2, $expert3]);   // geometric mean (AIJ)
$matrix   = GroupAggregation::ratings([$m1, $m2, $m3], Mean::Geometric);  // combine rating matrices
```

### Register your own method

```php
use Patih\Registry\MethodRegistry;

MethodRegistry::register('mine', fn (array $options) => new MyMethod());
Patih::method('mine');
```

More runnable scripts are in [`examples/`](examples).

## Ranking semantics

Standard competition ranking (1, 2, 2, 4) with ties flagged. `Result::scores()` is `null` for methods that do not produce scores (ELECTRE I), and `isCompleteRanking()` tells you whether every alternative is ranked.

## Stability

From 1.0.0 Patih follows [Semantic Versioning](https://semver.org/). Covered by the promise: every non-`@internal` class, interface, enum, constant and public or protected method listed in `tests/Fixtures/public-api.txt` (including the extension points `Method`, `AbstractMethod`, `Normalizer`, `WeightingMethod`, `Scale`, `Exporter`, `Adapter`), the registry names (`saw`, `wp`, …) and their options, and the trace step keys (`matrix.raw`, `scores`, …). Not covered: `@internal` classes, the text of trace labels in `src/Lang`, and added PHP-version support. Raising the minimum PHP version only happens in a major release. See [CHANGELOG.md](CHANGELOG.md).

## Development

Use the Nix dev shell (`nix develop`) or any PHP ≥ 8.2 with Composer.

```bash
composer test      # Pest
composer analyse   # PHPStan, level max
composer cs        # PHP-CS-Fixer (dry run)
composer docs      # regenerate the method pages by running every example
```

`tests/Fixtures/pymcdm.json` is generated by `tools/pymcdm_fixtures.py` (development only; the output is committed).

## Citation and license

MIT. See [LICENSE](LICENSE). To cite Patih, use [CITATION.cff](CITATION.cff).
