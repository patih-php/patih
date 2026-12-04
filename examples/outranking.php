<?php

declare(strict_types=1);

// Outranking and compromise methods: VIKOR, PROMETHEE II (per-criterion preference functions), ELECTRE I.
// Run: php examples/outranking.php

require __DIR__ . '/../vendor/autoload.php';

use Patih\Domain\CriterionType;
use Patih\Method\Preference;
use Patih\Method\PrometheeII;
use Patih\Patih;

$matrix = Patih::matrix()
    ->criterion('C1', 'Harga (juta)', CriterionType::Cost, 30)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit, 40)
    ->criterion('C3', 'Layanan', CriterionType::Benefit, 30)
    ->alternative('A1', [120, 80, 70], 'Supplier A')
    ->alternative('A2', [100, 70, 90], 'Supplier B')
    ->alternative('A3', [150, 95, 85], 'Supplier C')
    ->alternative('A4', [130, 85, 75], 'Supplier D')
    ->build();

// VIKOR: the LOWEST Q is best; the compromise conditions are recorded in the trace
$vikor = Patih::method('vikor', ['v' => 0.5])->evaluate($matrix);
echo 'VIKOR best: ', $vikor->best(), "\n";

// PROMETHEE II with a V-shape preference on price (differences beyond 30 million count as full preference)
$promethee = (new PrometheeII(['C1' => Preference::VShape(30.0)]))->evaluate($matrix);
echo 'PROMETHEE net flows: ', json_encode($promethee->scores()), "\n";

// ELECTRE I: a partial order, no scores
$electre = Patih::method('electre')->evaluate($matrix);
var_dump($electre->scores(), $electre->isCompleteRanking());
echo 'Kernel: ', implode(', ', $electre->outranking()?->kernel ?? []), "\n";
echo 'A2 outranks A1? ', $electre->outranking()?->outranks('A2', 'A1') ? 'yes' : 'no', "\n";
