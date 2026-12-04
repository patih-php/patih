<?php

declare(strict_types=1);

require_once __DIR__ . '/../../tools/public-api.php';

it('keeps the public API identical to the frozen 1.0 snapshot', function () {
    $expected = rtrim((string) file_get_contents(__DIR__ . '/../Fixtures/public-api.txt'));

    expect(implode("\n", patihPublicApi(__DIR__ . '/../../src')))->toBe(
        $expected,
        'Public API changed. If this is deliberate (and semver-appropriate), run `composer api:update`.',
    );
});
