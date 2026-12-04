# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/) and the project adheres to [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-04

### Added
- `Patih\Trace\Compare\TraceComparator`: compares published step tables with a calculation trace, names the first
  diverging step, and explains a mismatch as step rounding or another method variant (`DiscrepancyCause`,
  `Diagnosis`, `TraceComparison`, `StepDeviation`). Additive; no existing API changed.
- Guide page "Reproducing published tables" (Indonesian and English).

## [1.0.0] - 2026-12-04

First stable release. The public API is frozen under Semantic Versioning (see "Stability" in the README).

### Added
- Public API snapshot (`tests/Fixtures/public-api.txt`) verified by `tests/Api/PublicApiTest.php`; regenerate with `composer api:update`.
- `@internal` markers on `PairwiseSolver` and `FuzzyPairwiseSolver`.

## [0.3.0]
- Triangular fuzzy numbers, Saaty and linguistic scales, Fuzzy AHP (Chang, Buckley), Fuzzy TOPSIS (Chen 2000).

## [0.2.0]
- MOORA, VIKOR, PROMETHEE II, ELECTRE I; Entropy and CRITIC weighting; group aggregation; bilingual VitePress docs.

## [0.1.0]
- Domain model, builder, scales, traceable calculation steps with Markdown/HTML/LaTeX/array exporters; SAW, WP, TOPSIS, AHP.
