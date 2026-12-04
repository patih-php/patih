# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/) and the project adheres to [Semantic Versioning](https://semver.org/).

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
