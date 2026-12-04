<?php

declare(strict_types=1);

/**
 * Dev-only: regenerates the generated pages of docs/ (methods, weighting, guide) in Indonesian (root) and English (/en).
 * Every example is executed against the library and its real trace is embedded.
 *
 *     php tools/build-docs.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Patih\Domain\CriterionType;
use Patih\Domain\DecisionMatrix;
use Patih\Domain\Result;
use Patih\Group\GroupAggregation;
use Patih\Patih;
use Patih\Scale\CategoricalScale;
use Patih\Scale\RangeScale;
use Patih\Method\CostHandling;
use Patih\Method\WeightedProduct;
use Patih\Trace\Compare\TraceComparator;
use Patih\Trace\Export\HtmlTableExporter;
use Patih\Trace\Export\LatexExporter;
use Patih\Trace\Export\MarkdownExporter;
use Patih\Trace\Trace;

const LOCALES = ['id', 'en'];
const PRELUDE = 'use Patih\Patih; use Patih\Method\{Ahp, CostHandling, ElectreI, FuzzyAhp, FuzzyTopsis, Moora, Preference, PrometheeII, Saw, Topsis, Vikor, WeightedProduct};'
    . ' use Patih\Weighting\{AhpMethod, AhpPairwise, Critic, Direct, Entropy, FuzzyAhpMethod, FuzzyAhpPairwise, RankSum, Roc}; use Patih\Fuzzy\{LinguisticScale, TriangularFuzzyNumber}; use Patih\Normalization\{Linear, MinMax, Sum, Vector, Max}; ';

/** @var array{methods: array<string, array<string, mixed>>, weightings: array<string, array<string, mixed>>} $content */
$content = require __DIR__ . '/docs/content.php';

function suppliers(): DecisionMatrix
{
    return Patih::matrix()
        ->criterion('C1', 'Harga (juta)', CriterionType::Cost, 30)
        ->criterion('C2', 'Kualitas', CriterionType::Benefit, 40)
        ->criterion('C3', 'Layanan', CriterionType::Benefit, 30)
        ->alternative('A1', [120, 80, 70], 'Supplier A')
        ->alternative('A2', [100, 70, 90], 'Supplier B')
        ->alternative('A3', [150, 95, 85], 'Supplier C')
        ->alternative('A4', [130, 85, 75], 'Supplier D')
        ->build();
}

function ahpAlternatives(): DecisionMatrix
{
    return Patih::matrix()
        ->criterion('C1', 'Harga', CriterionType::Cost)
        ->criterion('C2', 'Kualitas', CriterionType::Benefit)
        ->alternative('A1', [0, 0])
        ->alternative('A2', [0, 0])
        ->alternative('A3', [0, 0])
        ->build();
}

/** Linguistic ratings of the supplier example; terms follow the locale of the page. */
function linguisticSuppliers(string $locale): DecisionMatrix
{
    $terms = $locale === 'id'
        ? [['Tinggi', 'Tinggi', 'Sedang'], ['Sedang', 'Sedang', 'Tinggi'], ['Sangat Tinggi', 'Sangat Tinggi', 'Tinggi'], ['Tinggi', 'Sedang', 'Sangat Tinggi']]
        : [['High', 'High', 'Medium'], ['Medium', 'Medium', 'High'], ['Very High', 'Very High', 'High'], ['High', 'Medium', 'Very High']];

    return Patih::matrix()
        ->criterion('C1', 'Harga', CriterionType::Cost)
        ->criterion('C2', 'Kualitas', CriterionType::Benefit)
        ->criterion('C3', 'Layanan', CriterionType::Benefit)
        ->alternative('A1', $terms[0], 'Supplier A')
        ->alternative('A2', $terms[1], 'Supplier B')
        ->alternative('A3', $terms[2], 'Supplier C')
        ->alternative('A4', $terms[3], 'Supplier D')
        ->build();
}

function linguisticMatrixCode(string $locale): string
{
    $t = $locale === 'id'
        ? [["'Tinggi', 'Tinggi', 'Sedang'"], ["'Sedang', 'Sedang', 'Tinggi'"], ["'Sangat Tinggi', 'Sangat Tinggi', 'Tinggi'"], ["'Tinggi', 'Sedang', 'Sangat Tinggi'"]]
        : [["'High', 'High', 'Medium'"], ["'Medium', 'Medium', 'High'"], ["'Very High', 'Very High', 'High'"], ["'High', 'Medium', 'Very High'"]];

    return "\$matrix = Patih::matrix()\n    ->criterion('C1', 'Harga', CriterionType::Cost)       // cost: lower is better\n    ->criterion('C2', 'Kualitas', CriterionType::Benefit)\n    ->criterion('C3', 'Layanan', CriterionType::Benefit)\n"
        . "    ->alternative('A1', [{$t[0][0]}], 'Supplier A')\n    ->alternative('A2', [{$t[1][0]}], 'Supplier B')\n    ->alternative('A3', [{$t[2][0]}], 'Supplier C')\n    ->alternative('A4', [{$t[3][0]}], 'Supplier D')\n    ->build();";
}

/** Executes a documentation snippet (trusted, from tools/docs/content.php) and returns its Result. */
function execute(string $code, DecisionMatrix $matrix): Result
{
    $result = eval(PRELUDE . 'return ' . $code . ';');
    if (!$result instanceof Result) {
        throw new RuntimeException("Snippet did not return a Result: $code");
    }

    return $result;
}

/** @param array{id: string, en: string} $text */
function t(array $text, string $locale): string
{
    return $text[$locale];
}

function write(string $path, string $contents): void
{
    $file = __DIR__ . '/../docs/' . $path;
    if (!is_dir(dirname($file))) {
        mkdir(dirname($file), 0o777, true);
    }
    file_put_contents($file, rtrim($contents) . "\n");
    echo "  $path\n";
}

function trace(Result $result, string $locale): string
{
    return str_replace("\n### ", "\n#### ", "\n" . (new MarkdownExporter($locale, 4))->export($result->trace()));
}

function steps(string $locale): string
{
    return $locale === 'id' ? 'Langkah perhitungan' : 'Calculation steps';
}

function outcome(Result $result, DecisionMatrix $matrix, string $locale): string
{
    $id = $locale === 'id';
    $names = [];
    foreach ($matrix->alternatives as $a) {
        $names[$a->code] = $a->label();
    }
    $scores = $result->scores();
    if ($scores === null) {
        $out = '| ' . ($id ? 'Peringkat' : 'Rank') . ' | ' . ($id ? 'Alternatif' : 'Alternative') . " |\n|---|---|\n";
        foreach ($result->ranking()->ordered() as $code) {
            $out .= '| ' . $result->ranking()->rankOf($code) . ' | ' . $names[$code] . " |\n";
        }
        $out .= "\n**Kernel**: " . implode(', ', $result->outranking()?->kernel ?? []) . "\n";

        return $out;
    }
    $out = '| ' . ($id ? 'Peringkat' : 'Rank') . ' | ' . ($id ? 'Alternatif' : 'Alternative') . ' | ' . ($id ? 'Nilai' : 'Score') . " |\n|---|---|---|\n";
    foreach ($result->ranking()->ordered() as $code) {
        $out .= '| ' . $result->ranking()->rankOf($code) . ' | ' . $names[$code] . ' | ' . number_format($scores[$code], 4, '.', '') . " |\n";
    }

    return $out;
}

const SUPPLIER_CODE = <<<'PHP'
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
PHP;

const AHP_MATRIX_CODE = <<<'PHP'
$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->alternative('A1', [0, 0])   // AHP judges alternatives pairwise: cell values are ignored
    ->alternative('A2', [0, 0])
    ->alternative('A3', [0, 0])
    ->build();
PHP;

/** Chang vs Buckley on a perfectly consistent matrix: Chang gives the least important criterion weight 0. */
function chang_section(string $locale): string
{
    $id = $locale === 'id';
    $placeholder = Patih::matrix()
        ->criterion('C1', 'a', CriterionType::Benefit)
        ->criterion('C2', 'b', CriterionType::Benefit)
        ->criterion('C3', 'c', CriterionType::Benefit)
        ->alternative('A1', [1, 1, 1])
        ->alternative('A2', [1, 1, 1])
        ->build();
    $weights = static function (string $variant) use ($placeholder): array {
        $result = execute("Patih::method('saw')->weightedBy(new FuzzyAhpPairwise([[1, 2, 4], [null, 1, 2], [null, null, 1]], FuzzyAhpMethod::$variant))->roundEachStep(4)->evaluate(\$matrix)", $placeholder);
        $rows = [];
        foreach (array_filter($result->trace()->steps, static fn ($s) => $s->key === 'weights.normalized') as $step) {
            $rows = $step->rows;
        }

        return array_map(static fn (array $r): float => (float) $r[1], $rows);
    };
    $chang = $weights('Chang');
    $buckley = $weights('Buckley');
    $consistent = array_values(array_filter(
        execute("Patih::method('saw')->weightedBy(new FuzzyAhpPairwise([[1, 2, 4], [null, 1, 2], [null, null, 1]]))->roundEachStep(4)->evaluate(\$matrix)", $placeholder)->trace()->steps,
        static fn ($s) => $s->key === 'fahp.consistency',
    ))[0]->meta['meta.cr'];

    $out = '### ' . ($id ? 'Bobot 0 pada metode Chang' : 'Zero weights in Chang\'s method') . "\n\n";
    $out .= $id
        ? 'Matriks kriteria berikut konsisten sempurna (CR = ' . $consistent . '), tetapi Chang memberi kriteria ketiga bobot 0 sehingga kriteria itu praktis hilang dari perhitungan; Buckley tetap memberi bobot positif.'
        : 'The following criteria matrix is perfectly consistent (CR = ' . $consistent . '), yet Chang gives the third criterion weight 0, so it drops out of the calculation entirely; Buckley keeps a positive weight.';
    $out .= "\n\n```php\n\$pairwise = [[1, 2, 4], [null, 1, 2], [null, null, 1]];\n\nnew FuzzyAhpPairwise(\$pairwise);                              // Chang (default)\nnew FuzzyAhpPairwise(\$pairwise, FuzzyAhpMethod::Buckley);\n```\n\n";
    $out .= '| ' . ($id ? 'Kriteria' : 'Criterion') . " | Chang | Buckley |\n|---|---|---|\n";
    foreach ($chang as $code => $w) {
        $out .= "| $code | " . number_format($w, 4, '.', '') . ' | ' . number_format($buckley[$code], 4, '.', '') . " |\n";
    }

    return $out;
}

echo "Generating docs\n";

// ------------------------------------------------------------------ method pages
foreach ($content['methods'] as $key => $m) {
    foreach (LOCALES as $locale) {
        $id = $locale === 'id';
        $kind = $m['matrix'] ?? 'suppliers';
        $matrix = match ($kind) {
            'ahp' => ahpAlternatives(),
            'linguistic' => linguisticSuppliers($locale),
            default => suppliers(),
        };
        $code = is_array($m['code']) ? $m['code'][$locale] : $m['code'];
        $runCode = isset($m['run']) ? sprintf($m['run'], $code) : $code;
        $result = execute($runCode, $matrix);

        $page = '# ' . t($m['title'], $locale) . "\n\n" . t($m['summary'], $locale) . "\n\n";
        $page .= '## ' . ($id ? 'Rumus' : 'Formula') . "\n\n```text\n" . $m['formula'] . "\n```\n\n";
        $page .= '## ' . ($id ? 'Rujukan' : 'Reference') . "\n\n" . implode("\n\n", explode("\n", $m['ref'])) . "\n\n";
        $page .= '## ' . ($id ? 'Bawaan dan varian' : 'Defaults and variants') . "\n\n";
        foreach ($m['notes'][$locale] as $note) {
            $page .= "- $note\n";
        }
        $page .= "\n## " . ($id ? 'Contoh' : 'Example') . "\n\n";
        $page .= match ($kind) {
            'ahp' => $id ? 'Tiga alternatif dibandingkan berpasangan pada dua kriteria.' : 'Three alternatives compared pairwise on two criteria.',
            'linguistic' => $id ? 'Empat supplier dinilai secara linguistik pada tiga kriteria; harga adalah *cost*.' : 'Four suppliers rated linguistically on three criteria; price is a *cost*.',
            default => $id ? 'Memakai `$matrix` dari [Memulai](/guide/getting-started).' : 'Uses the `$matrix` from [Getting started](/en/guide/getting-started).',
        };
        $setup = match ($kind) {
            'ahp' => AHP_MATRIX_CODE . "\n\n",
            'linguistic' => linguisticMatrixCode($locale) . "\n\n",
            default => '',
        };
        $page .= "\n\n```php\n" . $setup . '$result = ' . $runCode . ";\n```\n\n";
        $page .= outcome($result, $matrix, $locale) . "\n";
        $page .= '<details><summary>' . steps($locale) . "</summary>\n" . trace($result, $locale) . "\n</details>\n";
        if ($key === 'electre') {
            $page .= "\n```php\n\$result->scores();                       // null\n\$result->isCompleteRanking();           // false\n\$result->outranking()->kernel;          // ['A1', ...]\n\$result->outranking()->outranks('A1', 'A2');\n```\n";
        }
        if ($key === 'fuzzy-ahp') {
            $page .= "\n" . chang_section($locale);
        }
        write(($id ? '' : 'en/') . "methods/$key.md", str_replace('(/guide/', $id ? '(/guide/' : '(/en/guide/', $page));
    }
}

// ------------------------------------------------------------------ weighting page
$hybrid = execute("Patih::method('topsis')->weightedBy(new Entropy())->roundEachStep(4)->evaluate(\$matrix)", suppliers());
foreach (LOCALES as $locale) {
    $id = $locale === 'id';
    $page = '# ' . ($id ? 'Pembobotan' : 'Weighting') . "\n\n";
    $page .= $id
        ? "Bobot bisa diberikan langsung pada kriteria atau diturunkan oleh sebuah *strategi pembobotan*. Strategi apa pun dapat dipasangkan dengan metode apa pun lewat `->weightedBy()`; tidak ada kelas hibrida khusus.\n\n"
        : "Weights can be given directly on the criteria or derived by a *weighting strategy*. Any strategy can be paired with any method through `->weightedBy()`; there are no dedicated hybrid classes.\n\n";
    $page .= "```php\n// AHP → TOPSIS, Entropy → SAW, CRITIC → VIKOR ...\nPatih::method('topsis')->weightedBy(new AhpPairwise(\$pairwise))->evaluate(\$matrix);\nPatih::method('topsis')->weightedBy(new Entropy())->evaluate(\$matrix);\n```\n\n";
    $page .= $id ? "Bobot dinormalisasi otomatis (langkah *Normalisasi Bobot* di trace), sehingga desimal, persen, dan skala 1–5 sama-sama diterima.\n\n" : "Weights are auto-normalized (the *Weight Normalization* step in the trace), so decimals, percentages and 1–5 scales are all accepted.\n\n";
    foreach ($content['weightings'] as $w) {
        $page .= '## `' . $w['name'] . "`\n\n" . t($w['text'], $locale) . "\n\n";
        if (!str_starts_with($w['formula'], 'see the')) {
            $page .= "```text\n" . $w['formula'] . "\n```\n\n";
        }
        if ($w['ref'] !== '') {
            $page .= ($id ? 'Rujukan: ' : 'Reference: ') . $w['ref'] . "\n\n";
        }
    }
    $page .= '## ' . ($id ? 'Contoh: Entropy → TOPSIS' : 'Example: Entropy → TOPSIS') . "\n\n";
    $page .= "```php\n\$result = Patih::method('topsis')->weightedBy(new Entropy())->roundEachStep(4)->evaluate(\$matrix);\n```\n\n";
    $page .= outcome($hybrid, suppliers(), $locale) . "\n<details><summary>" . steps($locale) . "</summary>\n" . trace($hybrid, $locale) . "\n</details>\n";
    write(($id ? '' : 'en/') . 'guide/weighting.md', $page);
}

// ------------------------------------------------------------------ scales page
$scaled = Patih::matrix()
    ->criterion('C1', 'Gaji', CriterionType::Cost, 30, new RangeScale([[null, 1_000_000, 1], [1_000_000, 3_000_000, 2], [3_000_000, null, 3]]))
    ->criterion('C2', 'Sikap', CriterionType::Benefit, 70, new CategoricalScale(['Kurang' => 1, 'Baik' => 3, 'Sangat Baik' => 5]))
    ->alternative('A1', [900_000, 'Baik'], 'Budi')
    ->alternative('A2', [3_500_000, 'Sangat Baik'], 'Siti')
    ->build();
$scaledResult = Patih::method('saw')->roundEachStep(4)->evaluate($scaled);
foreach (LOCALES as $locale) {
    $id = $locale === 'id';
    $page = '# ' . ($id ? 'Konversi nilai (Scale)' : 'Value conversion (Scale)') . "\n\n";
    $page .= $id
        ? "Hampir semua kasus SPK mengubah data mentah (gaji, \"Sangat Baik\") menjadi skor numerik sebelum dihitung. Pasang `Scale` pada kriteria; tabel konversinya tercatat di trace.\n\n"
        : "Almost every SPK case converts raw data (a salary, \"Sangat Baik\") into a numeric score before calculating. Attach a `Scale` to a criterion; the conversion table is recorded in the trace.\n\n";
    $page .= "```php\nuse Patih\\Scale\\{RangeScale, CategoricalScale};\n\n\$matrix = Patih::matrix()\n    ->criterion('C1', 'Gaji', CriterionType::Cost, 30,\n        new RangeScale([[null, 1_000_000, 1], [1_000_000, 3_000_000, 2], [3_000_000, null, 3]]))   // [from, to) → score\n    ->criterion('C2', 'Sikap', CriterionType::Benefit, 70,\n        new CategoricalScale(['Kurang' => 1, 'Baik' => 3, 'Sangat Baik' => 5]))                       // case-insensitive\n    ->alternative('A1', [900_000, 'Baik'], 'Budi')\n    ->alternative('A2', [3_500_000, 'Sangat Baik'], 'Siti')\n    ->build();\n\n\$result = Patih::method('saw')->roundEachStep(4)->evaluate(\$matrix);\n```\n\n";
    $page .= $id
        ? "- `RangeScale`: tiap rentang `[dari, sampai)`; `null` berarti tanpa batas.\n- `CategoricalScale`: label tanpa memperhatikan huruf besar/kecil dan spasi di tepi.\n- Nilai yang tidak terpetakan melempar `UnmappedValue` dengan nama alternatif, kriteria, dan nilainya.\n- Kriteria tanpa `Scale` harus berisi angka.\n\n"
        : "- `RangeScale`: each range is `[from, to)`; `null` means unbounded.\n- `CategoricalScale`: labels match case-insensitively, ignoring surrounding whitespace.\n- A value that cannot be mapped throws `UnmappedValue` naming the alternative, criterion and value.\n- A criterion without a `Scale` must contain numbers.\n\n";
    $page .= outcome($scaledResult, $scaled, $locale) . "\n<details><summary>" . steps($locale) . "</summary>\n" . trace($scaledResult, $locale) . "\n</details>\n";
    write(($id ? '' : 'en/') . 'guide/scales.md', $page);
}

// ------------------------------------------------------------------ group page
$aggregated = GroupAggregation::pairwise([[[1, 2], [1 / 2, 1]], [[1, 8], [1 / 8, 1]]]);
foreach (LOCALES as $locale) {
    $id = $locale === 'id';
    $page = '# ' . ($id ? 'Keputusan kelompok' : 'Group decisions') . "\n\n";
    $page .= $id
        ? "Bila ada beberapa pengambil keputusan, gabungkan penilaian mereka *sebelum* pembobotan dan evaluasi. Rujukan AIJ: Forman, E. & Peniwati, K. (1998). Aggregating individual judgments and priorities with the Analytic Hierarchy Process. European Journal of Operational Research, 108(1).\n\n"
        : "With several decision makers, combine their judgments *before* weighting and evaluation. AIJ reference: Forman, E. & Peniwati, K. (1998). Aggregating individual judgments and priorities with the Analytic Hierarchy Process. European Journal of Operational Research, 108(1).\n\n";
    $page .= '## ' . ($id ? 'Matriks perbandingan berpasangan' : 'Pairwise matrices') . "\n\n";
    $page .= $id ? "Rata-rata geometrik per elemen (AIJ) mempertahankan sifat resiprokal.\n\n" : "The element-wise geometric mean (AIJ) preserves reciprocity.\n\n";
    $page .= "```php\nuse Patih\\Group\\GroupAggregation;\n\n\$combined = GroupAggregation::pairwise([\n    [[1, 2], [1/2, 1]],   // expert 1\n    [[1, 8], [1/8, 1]],   // expert 2\n]);\n// [[1, " . round($aggregated[0][1], 4) . '], [' . round($aggregated[1][0], 4) . ", 1]]\n\nPatih::method('saw')->weightedBy(new AhpPairwise(\$combined))->evaluate(\$matrix);\n```\n\n";
    $page .= '## ' . ($id ? 'Matriks keputusan' : 'Decision matrices') . "\n\n";
    $page .= $id
        ? "`GroupAggregation::ratings()` merata-ratakan matriks keputusan beberapa ahli (kriteria dan alternatif harus sama). `Scale` pada kriteria diterapkan lebih dulu, sehingga penilaian linguistik pun bisa dirata-ratakan; matriks hasil tidak lagi memakai `Scale`.\n\n"
        : "`GroupAggregation::ratings()` averages the decision matrices of several experts (same criteria and alternatives). Criterion scales are applied first, so linguistic ratings can be averaged too; the resulting matrix carries no scale.\n\n";
    $page .= "```php\nuse Patih\\Group\\Mean;\n\n\$group = GroupAggregation::ratings([\$expert1, \$expert2]);                 // arithmetic mean (default)\n\$group = GroupAggregation::ratings([\$expert1, \$expert2], Mean::Geometric); // needs positive ratings\n\nPatih::method('topsis')->evaluate(\$group);\n```\n";
    write(($id ? '' : 'en/') . 'guide/group.md', $page);
}

// ------------------------------------------------------------------ trace page
$traceResult = Patih::method('saw')->roundEachStep(4)->evaluate(suppliers());
$lastStep = $traceResult->trace()->steps[array_key_last($traceResult->trace()->steps)];
$tiny = new Trace([$lastStep], $traceResult->trace()->rounding);
foreach (LOCALES as $locale) {
    $id = $locale === 'id';
    $page = '# ' . ($id ? 'Trace dan ekspor' : 'Trace and export') . "\n\n";
    $page .= $id
        ? "Setiap metode mencatat tiap langkah (matriks awal, konversi, bobot, normalisasi, ..., perankingan). `\$result->trace()` dapat diekspor ke beberapa format; semuanya tanpa dependensi.\n\n"
        : "Every method records each step (initial matrix, conversion, weights, normalization, ..., ranking). `\$result->trace()` can be exported to several formats, all dependency-free.\n\n";
    $page .= "```php\nuse Patih\\Trace\\Export\\{MarkdownExporter, HtmlTableExporter, LatexExporter, ArrayExporter};\n\n(new MarkdownExporter())->export(\$result->trace());       // GFM tables\n(new HtmlTableExporter('en', 2))->export(\$result->trace()); // locale, display decimals\n(new LatexExporter())->export(\$result->trace());          // booktabs\n(new ArrayExporter())->export(\$result->trace());          // JSON (full precision)\n```\n\n";
    $page .= '## ' . ($id ? 'Bahasa' : 'Language') . "\n\n";
    $page .= $id
        ? "Label trace berbahasa Indonesia secara bawaan. `Patih::locale('en')` mengubah bawaan seluruh proses; atau berikan locale ke exporter: `new MarkdownExporter('en')`. Presisi tampilan eksporter (argumen kedua) terpisah dari pembulatan perhitungan.\n\n"
        : "Trace labels are Indonesian by default. `Patih::locale('en')` changes the process-wide default, or pass a locale to an exporter: `new MarkdownExporter('en')`. The exporter's display precision (second argument) is separate from the calculation rounding.\n\n";
    $page .= '## ' . ($id ? 'Pembulatan tiap langkah' : 'Per-step rounding') . "\n\n";
    $page .= $id
        ? "Hitungan manual di skripsi biasanya membulatkan tiap tabel. `->roundEachStep(4)` membulatkan setiap hasil antara dan **meneruskan nilai bulat** ke langkah berikutnya, sehingga hasilnya sama dengan tabel Bab IV. Tanpa ini, perhitungan memakai presisi penuh.\n\n"
        : "Hand calculations in a thesis usually round every table. `->roundEachStep(4)` rounds every intermediate result and **feeds the rounded value forward**, so the output matches the printed tables. Without it, calculations run at full precision.\n\n";
    $page .= '## ' . ($id ? 'Contoh keluaran LaTeX' : 'LaTeX output example') . "\n\n```latex\n" . trim((new LatexExporter($locale, 4))->export($tiny)) . "\n```\n\n";
    $page .= '## HTML' . "\n\n" . ($id ? 'HTML semantik dengan kelas `patih-*`, tanpa CSS bawaan (cocok dengan Bootstrap atau Tailwind).' : 'Semantic HTML with `patih-*` class hooks and no bundled CSS (works with Bootstrap or Tailwind).') . "\n\n```html\n" . trim((new HtmlTableExporter($locale, 4))->export($tiny)) . "\n```\n";
    write(($id ? '' : 'en/') . 'guide/trace.md', $page);
}

// ------------------------------------------------------------------ reproduce page
$printedTrace = (new WeightedProduct(CostHandling::NormalizedRatio))->roundEachStep(3)->evaluate(suppliers())->trace();
$printed = [];
foreach ($printedTrace->steps as $step) {
    if ($step->key === 'wp.s') {
        $printed['wp.s'] = array_map(static fn(array $cells): array => array_map('floatval', array_values($cells)), $step->rows);
    }
}
$diagnosis = (new TraceComparator())->diagnose(
    Patih::method('wp'),
    suppliers(),
    $printed,
    ['normalized-ratio' => new WeightedProduct(CostHandling::NormalizedRatio)],
);
$printedRows = implode(', ', array_map(static fn(string $code, array $cells): string => "'$code' => [" . number_format($cells[0], 3, '.', '') . ']', array_keys($printed['wp.s']), $printed['wp.s']));
foreach (LOCALES as $locale) {
    $id = $locale === 'id';
    $page = '# ' . ($id ? 'Mereproduksi tabel yang dipublikasikan' : 'Reproducing published tables') . "\n\n";
    $page .= $id
        ? "Tabel Bab IV sering tidak sama dengan hasil perangkat lunak: pembulatan tiap langkah, varian metode yang berbeda (mis. perlakuan kriteria *cost* pada WP), atau salah hitung. `TraceComparator` membandingkan tabel yang dicetak dengan trace dan menyebut **langkah pertama yang menyimpang** serta penyebab yang paling mungkin.\n\n"
        : "Chapter IV tables often differ from software output: per-step rounding, a different method variant (for example cost handling in WP), or an arithmetic slip. `TraceComparator` compares the printed tables with a trace and names the **first diverging step** and the most likely cause.\n\n";
    $page .= "```php\nuse Patih\\Trace\\Compare\\TraceComparator;\n\n// step key => row label => numbers in column order (only the tables the paper prints)\n\$printed = ['wp.s' => [$printedRows]];\n\n\$diagnosis = (new TraceComparator())->diagnose(\n    Patih::method('wp'),\n    \$matrix,\n    \$printed,\n    ['normalized-ratio' => new WeightedProduct(CostHandling::NormalizedRatio)],   // variants to try\n);\n\n\$diagnosis->cause;                          // DiscrepancyCause::" . ucfirst($diagnosis->cause->value) . "\n\$diagnosis->variant;                        // " . var_export($diagnosis->variant, true) . "\n\$diagnosis->roundingDecimals;                // " . var_export($diagnosis->roundingDecimals, true) . "\n\$diagnosis->comparison->firstDivergence(); // " . var_export($diagnosis->comparison->firstDivergence(), true) . "\n```\n\n";
    $page .= '## ' . ($id ? 'Cara kerja' : 'How it works') . "\n\n";
    $page .= $id
        ? "1. Bandingkan trace presisi penuh dengan tabel cetak (toleransi `new TraceComparator(1e-9)`, atau `TraceComparator::forPrintedDecimals(2)` untuk setengah satuan digit terakhir yang dicetak).\n2. Bila berbeda, coba `roundEachStep(1..n)` (nilai bulat diteruskan ke langkah berikutnya).\n3. Bila masih berbeda, coba tiap varian yang Anda berikan, dengan dan tanpa pembulatan.\n4. Bila tidak ada yang cocok, hasilnya `DiscrepancyCause::Unexplained` dan `comparison->firstDivergence()` menunjuk langkah pertama yang berbeda (urutan perhitungan, bukan urutan tabel Anda), dengan sel terburuknya di `deviations[i]->worstCell`.\n"
        : "1. Compare the full-precision trace with the printed tables (tolerance `new TraceComparator(1e-9)`, or `TraceComparator::forPrintedDecimals(2)` for half a unit in the last printed place).\n2. If they differ, try `roundEachStep(1..n)` (rounded values feed forward).\n3. If they still differ, try each variant you supply, with and without rounding.\n4. If nothing matches the result is `DiscrepancyCause::Unexplained`, and `comparison->firstDivergence()` points at the first differing step (calculation order, not the order of your tables), with the worst cell in `deviations[i]->worstCell`.\n";
    $page .= "\n## " . ($id ? 'Catatan' : 'Notes') . "\n\n";
    $page .= $id
        ? "- Hanya sel numerik pada tabel referensi yang dibandingkan; langkah yang tidak ada di referensi diabaikan.\n- Kunci langkah yang tidak dihasilkan metode (mis. `topsis.ideal` pada SAW) dilaporkan di `unmatchedKeys`; itu pertanda metode atau varian berbeda.\n- Penyebab adalah petunjuk, bukan bukti: penulis asli mungkin memakai alat lain yang kebetulan menghasilkan angka yang sama.\n"
        : "- Only numeric cells of the reference tables are compared; steps absent from the reference are ignored.\n- Step keys the method does not produce (for example `topsis.ideal` for SAW) are reported in `unmatchedKeys`; that signals a different method or variant.\n- The cause is a hint, not proof: the original author may have used another tool that happens to give the same numbers.\n";
    write(($id ? '' : 'en/') . 'guide/reproduce.md', $page);
}

// ------------------------------------------------------------------ getting started + home
$start = execute("Patih::method('saw')->roundEachStep(4)->evaluate(\$matrix)", suppliers());
foreach (LOCALES as $locale) {
    $id = $locale === 'id';
    $prefix = $id ? '' : '/en';
    $page = '# ' . ($id ? 'Memulai' : 'Getting started') . "\n\n```bash\ncomposer require patih/patih   # PHP >= 8.2, " . ($id ? 'tanpa dependensi' : 'zero dependencies') . "\n```\n\n";
    $page .= '## ' . ($id ? 'Matriks keputusan' : 'The decision matrix') . "\n\n";
    $page .= ($id ? "Contoh yang dipakai di seluruh dokumentasi: memilih supplier. Harga adalah *cost*, kualitas dan layanan adalah *benefit*. Bobot boleh desimal, persen, atau skala 1–5.\n\n" : "The example used throughout the docs: choosing a supplier. Price is a *cost*, quality and service are *benefits*. Weights may be decimals, percentages or 1–5 importance.\n\n");
    $page .= "```php\n" . SUPPLIER_CODE . "\n```\n\n";
    $page .= '## ' . ($id ? 'Menghitung' : 'Calculating') . "\n\n```php\n\$result = Patih::method('saw')->roundEachStep(4)->evaluate(\$matrix);\n\n\$result->best();            // 'A3'\n\$result->scores();          // ['A1' => ..., ...]\n\$result->ranking()->ranks; // ['A1' => 4, ...]; ties: 1, 2, 2, 4\n```\n\n";
    $page .= outcome($start, suppliers(), $locale) . "\n";
    $page .= '## ' . ($id ? 'Metode' : 'Methods') . "\n\n";
    $page .= "| Key | " . ($id ? 'Metode' : 'Method') . " |\n|---|---|\n";
    foreach ($content['methods'] as $key => $m) {
        $page .= "| `$key` | [" . t($m['title'], $locale) . "]($prefix/methods/$key) |\n";
    }
    $page .= "\n" . ($id ? 'Gunakan `Patih::method(\'topsis\')` atau langsung `new Topsis()`. Metode kustom: `MethodRegistry::register(\'nama\', fn (array $options) => new MyMethod())`.' : 'Use `Patih::method(\'topsis\')` or `new Topsis()` directly. Custom methods: `MethodRegistry::register(\'name\', fn (array $options) => new MyMethod())`.') . "\n\n";
    $page .= '## ' . ($id ? 'Membaca dari CSV' : 'Reading from CSV') . "\n\n```php\nuse Patih\\Input\\CsvAdapter;\n\n\$matrix = CsvAdapter::fromFile('data.csv', \$criteria)->toMatrix();   // header: alternatif,C1,C2,...\n```\n";
    write(($id ? '' : 'en/') . 'guide/getting-started.md', $page);

    $home = "---\nlayout: home\nhero:\n  name: Patih\n  text: " . ($id ? 'Pustaka SPK untuk PHP' : 'Decision support for PHP') . "\n  tagline: " . ($id ? 'Metode SPK/MCDM yang standar, langkah perhitungan tercatat otomatis.' : 'Standardized SPK/MCDM methods with every calculation step recorded.') . "\n  actions:\n    - theme: brand\n      text: " . ($id ? 'Memulai' : 'Get started') . "\n      link: $prefix/guide/getting-started\n    - theme: alt\n      text: GitHub\n      link: https://github.com/patih-php/patih\nfeatures:\n";
    $features = [
        ['id' => ['10 metode', 'SAW, WP, TOPSIS, AHP, MOORA, VIKOR, PROMETHEE II, ELECTRE I, Fuzzy AHP, Fuzzy TOPSIS, dengan varian yang mengikuti rujukan Indonesia.'], 'en' => ['10 methods', 'SAW, WP, TOPSIS, AHP, MOORA, VIKOR, PROMETHEE II, ELECTRE I, Fuzzy AHP, Fuzzy TOPSIS, with variants that follow the Indonesian references.']],
        ['id' => ['Langkah perhitungan', 'Setiap tabel antara tercatat dan dapat diekspor ke Markdown, HTML, LaTeX, atau JSON, dalam bahasa Indonesia atau Inggris.'], 'en' => ['Calculation steps', 'Every intermediate table is recorded and exportable to Markdown, HTML, LaTeX or JSON, in Indonesian or English.']],
        ['id' => ['Komposisi', 'Pasangkan pembobotan (AHP, Entropy, CRITIC, ROC...) dengan metode apa pun, dan konversi nilai mentah lewat Scale.'], 'en' => ['Composable', 'Pair any weighting (AHP, Entropy, CRITIC, ROC...) with any method, and convert raw values with Scale.']],
        ['id' => ['Teruji', 'Dicocokkan dengan pymcdm dan contoh hitungan manual; PHPStan level max.'], 'en' => ['Tested', 'Cross-checked against pymcdm and hand-computed examples; PHPStan max level.']],
    ];
    foreach ($features as $f) {
        $home .= '  - title: ' . $f[$locale][0] . "\n    details: " . $f[$locale][1] . "\n";
    }
    $home .= "---\n";
    write(($id ? '' : 'en/') . 'index.md', $home);
}

echo "Done\n";
