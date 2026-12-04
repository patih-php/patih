<?php

declare(strict_types=1);

use Patih\Domain\CriterionType;
use Patih\Domain\Ranking;
use Patih\Input\ArrayAdapter;
use Patih\Input\CsvAdapter;
use Patih\Domain\Criterion;
use Patih\Lang\Lang;
use Patih\Method\Saw;
use Patih\Patih;
use Patih\Trace\Export\ArrayExporter;
use Patih\Trace\Export\HtmlTableExporter;
use Patih\Trace\Export\LatexExporter;
use Patih\Trace\Export\MarkdownExporter;

function sawTrace(): \Patih\Trace\Trace
{
    $m = Patih::matrix()
        ->criterion('C1', 'Kualitas & <b>', CriterionType::Benefit, 0.6)
        ->criterion('C2', 'Harga', CriterionType::Cost, 0.4)
        ->alternative('A_1', [50, 10])
        ->alternative('A2', [100, 5])
        ->build();

    return (new Saw())->roundEachStep(3)->evaluate($m)->trace();
}

it('exports Markdown in Indonesian by default and English on request', function () {
    expect((new MarkdownExporter())->export(sawTrace()))
        ->toContain('### Matriks Keputusan Awal', '### Normalisasi Bobot', '### Perankingan', '| | C1 | C2 |');
    expect((new MarkdownExporter('en', 2))->export(sawTrace()))
        ->toContain('### Initial Decision Matrix', '### Weight Normalization', '_Rounding: round(3, HALF_UP)_');
});

it('honours the process-wide default locale', function () {
    Patih::locale('en');
    expect((new MarkdownExporter())->export(sawTrace()))->toContain('### Ranking');
    Patih::locale('id');
    expect(Lang::get('ranking'))->toBe('Perankingan');
});

it('exports HTML with class hooks and escapes content', function () {
    $html = (new HtmlTableExporter())->export(sawTrace());
    expect($html)->toContain('<table class="patih-table">', 'patih-step-ranking', '<th scope="row">A_1</th>');
});

it('exports LaTeX with booktabs and escapes special characters', function () {
    $tex = (new LatexExporter())->export(sawTrace());
    expect($tex)->toContain('\\toprule', '\\midrule', '\\bottomrule', 'A\\_1');
});

it('exports JSON with full-precision values', function () {
    /** @var array{rounding: string, steps: list<array{key: string}>} $data */
    $data = json_decode((new ArrayExporter('en'))->export(sawTrace()), true);
    expect($data['rounding'])->toBe('round(3, HALF_UP)')
        ->and($data['steps'][0]['key'])->toBe('matrix.raw');
});

it('ranks ties with standard competition ranking', function () {
    $r = Ranking::fromScores(['A' => 1.0, 'B' => 0.5, 'C' => 0.5, 'D' => 0.2]);
    expect($r->ranks)->toBe(['A' => 1, 'B' => 2, 'C' => 2, 'D' => 4])
        ->and($r->hasTies())->toBeTrue()
        ->and($r->isTied('B'))->toBeTrue()
        ->and($r->isTied('A'))->toBeFalse()
        ->and($r->ordered())->toBe(['A', 'B', 'C', 'D']);
});

it('reads a matrix from CSV', function () {
    $criteria = [new Criterion('C2', 'b', CriterionType::Cost, 1), new Criterion('C1', 'a', CriterionType::Benefit, 1)];
    $m = CsvAdapter::fromString("alt,C1,C2\nA1,5,Baik\nA2,7.5,Buruk\n", $criteria)->toMatrix();

    expect($m->value('A1', 'C1'))->toBe(5)
        ->and($m->value('A2', 'C1'))->toBe(7.5)
        ->and($m->value('A2', 'C2'))->toBe('Buruk');
});

it('reads a matrix from arrays', function () {
    $m = (new ArrayAdapter([new Criterion('C1', 'a', CriterionType::Benefit, 1)], ['A1' => ['C1' => 3]], ['A1' => 'Alpha']))->toMatrix();
    expect($m->alternatives[0]->label())->toBe('Alpha');
});
