<?php

declare(strict_types=1);

/**
 * Prints the public API surface (classes, constants, public/protected methods with signatures), skipping @internal
 * classes. tests/Api/PublicApiTest.php compares it with tests/Fixtures/public-api.txt; regenerate that file with
 * `composer api:update` only for a deliberate, semver-appropriate API change.
 */

require __DIR__ . '/../vendor/autoload.php';

/** @return list<string> */
function patihPublicApi(string $srcDir): array
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($srcDir, FilesystemIterator::SKIP_DOTS));
    $classes = [];
    foreach ($files as $file) {
        $path = (string) $file;
        if (!str_ends_with($path, '.php') || str_contains($path, '/Lang/id.php') || str_contains($path, '/Lang/en.php')) {
            continue;
        }
        $rel = substr($path, strlen(rtrim($srcDir, '/')) + 1, -4);
        $classes[] = 'Patih\\' . str_replace('/', '\\', $rel);
    }
    sort($classes);

    $lines = [];
    foreach ($classes as $class) {
        $ref = new ReflectionClass($class);
        if (str_contains((string) $ref->getDocComment(), '@internal')) {
            continue;
        }
        $kind = $ref->isInterface() ? 'interface' : ($ref->isEnum() ? 'enum' : ($ref->isAbstract() ? 'abstract class' : ($ref->isFinal() ? 'final class' : 'class')));
        $head = "$kind $class";
        if ($ref->getParentClass() !== false) {
            $head .= ' extends ' . $ref->getParentClass()->getName();
        }
        $interfaces = array_diff($ref->getInterfaceNames(), $ref->getParentClass() ? $ref->getParentClass()->getInterfaceNames() : [], ['UnitEnum', 'BackedEnum']);
        sort($interfaces);
        if ($interfaces !== []) {
            $head .= ' implements ' . implode(', ', $interfaces);
        }
        $lines[] = $head;
        foreach ($ref->getReflectionConstants() as $c) {
            if ($c->isPublic()) {
                $lines[] = '  const ' . $c->getName();
            }
        }
        $methods = array_filter($ref->getMethods(), static fn (ReflectionMethod $m): bool => ($m->isPublic() || $m->isProtected()) && $m->getDeclaringClass()->getName() === $class);
        usort($methods, static fn (ReflectionMethod $a, ReflectionMethod $b): int => $a->getName() <=> $b->getName());
        foreach ($methods as $m) {
            $params = array_map(static function (ReflectionParameter $p): string {
                $s = ($p->getType() !== null ? $p->getType() . ' ' : '') . ($p->isVariadic() ? '...' : '') . '$' . $p->getName();

                return $p->isDefaultValueAvailable() ? $s . ' = ' . var_export($p->getDefaultValue(), true) : $s;
            }, $m->getParameters());
            $lines[] = sprintf('  %s%s%s function %s(%s): %s', $m->isProtected() ? 'protected' : 'public', $m->isStatic() ? ' static' : '', $m->isAbstract() ? ' abstract' : '', $m->getName(), implode(', ', $params), $m->getReturnType() ?? 'mixed');
        }
    }

    return $lines;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    echo implode("\n", patihPublicApi(__DIR__ . '/../src')), "\n";
}
