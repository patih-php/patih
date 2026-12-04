<?php

declare(strict_types=1);

// Pemilihan karyawan terbaik dengan SAW, lengkap dengan langkah perhitungan.
// Run: php examples/saw.php

require __DIR__ . '/../vendor/autoload.php';

use Patih\Domain\CriterionType;
use Patih\Patih;
use Patih\Scale\CategoricalScale;
use Patih\Scale\RangeScale;
use Patih\Trace\Export\MarkdownExporter;

$matrix = Patih::matrix()
    ->criterion('C1', 'Masa Kerja (tahun)', CriterionType::Benefit, 30, new RangeScale([[null, 2, 1], [2, 5, 2], [5, 10, 3], [10, null, 4]]))
    ->criterion('C2', 'Kedisiplinan', CriterionType::Benefit, 40, new CategoricalScale(['Kurang' => 1, 'Cukup' => 2, 'Baik' => 3, 'Sangat Baik' => 4]))
    ->criterion('C3', 'Gaji (juta)', CriterionType::Cost, 30)
    ->alternative('A1', [3, 'Baik', 4.5], 'Budi')
    ->alternative('A2', [8, 'Cukup', 6.0], 'Siti')
    ->alternative('A3', [12, 'Sangat Baik', 8.0], 'Andi')
    ->build();

$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);

echo (new MarkdownExporter())->export($result->trace()), "\n";
echo 'Terbaik: ', $result->best(), "\n";
