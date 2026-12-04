<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Patih\Domain\CriterionType;
use Patih\Fuzzy\LinguisticScale;
use Patih\Patih;
use Patih\Trace\Export\MarkdownExporter;
use Patih\Weighting\FuzzyAhpMethod;
use Patih\Weighting\FuzzyAhpPairwise;

Patih::locale('en');

$matrix = Patih::matrix()
    ->criterion('C1', 'Price', CriterionType::Cost)
    ->criterion('C2', 'Quality', CriterionType::Benefit)
    ->criterion('C3', 'Service', CriterionType::Benefit)
    ->alternative('A1', ['High', 'High', 'Medium'], 'Supplier A')
    ->alternative('A2', ['Medium', 'Medium', 'High'], 'Supplier B')
    ->alternative('A3', ['Very High', 'Very High', 'High'], 'Supplier C')
    ->build();

// Criteria weights from a fuzzy pairwise matrix (Buckley), then Fuzzy TOPSIS (Chen).
$result = Patih::method('fuzzy-topsis', ['ratings' => LinguisticScale::ratings('en')])
    ->weightedBy(new FuzzyAhpPairwise([[1, 3, 5], [null, 1, 2], [null, null, 1]], FuzzyAhpMethod::Buckley))
    ->roundEachStep(4)
    ->evaluate($matrix);

echo (new MarkdownExporter('en'))->export($result->trace()), "\n";
echo 'Best: ', $result->best(), "\n";
