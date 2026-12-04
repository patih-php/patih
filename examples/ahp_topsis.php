<?php

declare(strict_types=1);

// Hybrid AHP-TOPSIS: AHP derives the criteria weights, TOPSIS ranks the alternatives.
// Run: php examples/ahp_topsis.php

require __DIR__ . '/../vendor/autoload.php';

use Patih\Domain\CriterionType;
use Patih\Patih;
use Patih\Trace\Export\MarkdownExporter;
use Patih\Weighting\AhpPairwise;

$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->criterion('C3', 'Layanan', CriterionType::Benefit)
    ->alternative('A1', [120, 80, 70])
    ->alternative('A2', [100, 70, 90])
    ->alternative('A3', [150, 95, 85])
    ->build();

$weights = new AhpPairwise([
    [1, 3, 5],
    [1 / 3, 1, 3],
    [1 / 5, 1 / 3, 1],
]);

$result = Patih::method('topsis')->weightedBy($weights)->evaluate($matrix);

Patih::locale('en');
echo (new MarkdownExporter())->export($result->trace()), "\n";
print_r($result->scores());
