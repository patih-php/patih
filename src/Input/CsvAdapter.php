<?php

declare(strict_types=1);

namespace Patih\Input;

use Patih\Domain\Criterion;
use Patih\Domain\DecisionMatrix;
use Patih\Exception\InvalidMatrix;

/**
 * CSV with a header row: first column = alternative code, remaining columns = criterion codes
 * (in any order). Criterion type/weight/scale come from the $criteria you pass in.
 */
final readonly class CsvAdapter implements Adapter
{
    /** @param list<Criterion> $criteria */
    private function __construct(private string $csv, private array $criteria) {}

    /** @param list<Criterion> $criteria */
    public static function fromString(string $csv, array $criteria): self
    {
        return new self($csv, $criteria);
    }

    /** @param list<Criterion> $criteria */
    public static function fromFile(string $path, array $criteria): self
    {
        $csv = is_file($path) ? file_get_contents($path) : false;
        if ($csv === false) {
            throw new InvalidMatrix(sprintf('Cannot read CSV file "%s".', $path));
        }

        return new self($csv, $criteria);
    }

    public function toMatrix(): DecisionMatrix
    {
        $lines = preg_split('/\R/', trim($this->csv)) ?: [];
        $header = array_map(static fn(?string $c): string => trim((string) $c), str_getcsv((string) array_shift($lines), escape: ''));
        array_shift($header);

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = array_map(static fn(?string $c): string => trim((string) $c), str_getcsv($line, escape: ''));
            $code = (string) array_shift($cells);
            if (count($cells) !== count($header)) {
                throw new InvalidMatrix(sprintf('CSV row "%s" has %d values but the header has %d criteria.', $code, count($cells), count($header)));
            }
            $values = [];
            foreach ($header as $i => $criterionCode) {
                $cell = (string) $cells[$i];
                $values[$criterionCode] = is_numeric($cell) ? $cell + 0 : $cell;
            }
            $rows[$code] = $values;
        }

        return (new ArrayAdapter($this->criteria, $rows))->toMatrix();
    }
}
