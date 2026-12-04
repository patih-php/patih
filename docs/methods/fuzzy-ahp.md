# Fuzzy AHP

AHP dengan penilaian fuzzy segitiga (l, m, u) untuk menangkap ketidakpastian penilaian. Bobot dihitung dengan extent analysis Chang (bawaan) atau rata-rata geometrik Buckley.

## Rumus

```text
Chang (1996):
  S_i = (Σ_j M_ij) ⊗ (Σ_i Σ_j M_ij)^-1
  V(S_2 ≥ S_1) = 1                              if m_2 ≥ m_1
               = 0                              if l_1 ≥ u_2
               = (l_1 − u_2) / ((m_2 − u_2) − (m_1 − l_1))   otherwise
  d'(A_i) = min_k V(S_i ≥ S_k),   w_i = d'(A_i) / Σ d'
Buckley (1985):
  r_i = (Π_j M_ij)^(1/n),   w_i = r_i ⊗ (Σ r)^-1,   crisp = (l + m + u)/3,   normalize
```

## Rujukan

Chang, D.-Y. (1996). Applications of the extent analysis method on fuzzy AHP. European Journal of Operational Research, 95(3).

Buckley, J.J. (1985). Fuzzy hierarchical analysis. Fuzzy Sets and Systems, 17(3).

## Bawaan dan varian

- Penilaian boleh berupa angka Saaty 1–9 (atau kebalikannya), tripel `[l, m, u]`, `TriangularFuzzyNumber`, atau `null` untuk "kebalikan dari sel seberangnya", sehingga cukup mengisi segitiga atas. Angka Saaty diubah menjadi fuzzy: 1 → (1,1,1), x → (x−1, x, x+1) untuk 2–8, 9 → (9,9,9).
- `FuzzyAhpMethod::Chang` (bawaan) atau `FuzzyAhpMethod::Buckley`: `new FuzzyAhp($alternatif, $kriteria, FuzzyAhpMethod::Buckley)`.
- Konsistensi diuji pada matriks nilai tengah (m) dengan uji CR biasa; CR > 0,1 melempar `InconsistentPairwise` kecuali `->allowInconsistent()`.
- **Metode Chang dapat memberi bobot 0** pada kriteria yang kalah, bahkan pada matriks yang konsisten sempurna (lihat contoh di bawah). Bila itu tidak diinginkan, pakai Buckley.
- Seperti `Ahp`, nilai sel `DecisionMatrix` diabaikan. Untuk hanya bobot kriteria: `new FuzzyAhpPairwise($matriks)` di `->weightedBy()`.

## Contoh

Tiga alternatif dibandingkan berpasangan pada dua kriteria.

```php
$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->alternative('A1', [0, 0])   // AHP judges alternatives pairwise: cell values are ignored
    ->alternative('A2', [0, 0])
    ->alternative('A3', [0, 0])
    ->build();

$result = (new FuzzyAhp(
    alternativePairwise: [
        'C1' => [[1, 3, 5], [null, 1, 2], [null, null, 1]],     // price: A1 preferred
        'C2' => [[1, 1/2, 1/4], [null, 1, 1/2], [null, null, 1]], // quality: A3 preferred
    ],
    criteriaPairwise: [[1, 3], [null, 1]],                      // C1 is 3x as important as C2
))->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | A1 | 0.9465 |
| 2 | A2 | 0.0535 |
| 3 | A3 | 0.0000 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Perbandingan Berpasangan Fuzzy — criteria

| | C1 | C2 |
|---|---|---|
| C1 | (1, 1, 1) | (2, 3, 4) |
| C2 | (0.25, 0.333333, 0.5) | (1, 1, 1) |

#### Uji Konsistensi (matriks nilai tengah m) — criteria

- **λ maks**: 2.0000
- **CI**: 0.0000
- **RI**: 0.0000
- **CR**: 0.0000
- **Konsisten**: Ya

#### Nilai Sintesis Fuzzy (S) — criteria

| | l | m | u |
|---|---|---|---|
| C1 | 0.4615 | 0.7500 | 1.1765 |
| C2 | 0.1923 | 0.2500 | 0.3529 |

#### Derajat Kemungkinan V(Si ≥ Sk) — criteria

| | C1 | C2 |
|---|---|---|
| C1 | - | 1.0000 |
| C2 | 0.0000 | - |

#### Bobot Fuzzy dan Prioritas — criteria

| | d' | Prioritas |
|---|---|---|
| C1 | 1.0000 | 1.0000 |
| C2 | 0.0000 | 0.0000 |

#### Matriks Perbandingan Berpasangan Fuzzy — C1

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | (1, 1, 1) | (2, 3, 4) | (4, 5, 6) |
| A2 | (0.25, 0.333333, 0.5) | (1, 1, 1) | (1, 2, 3) |
| A3 | (0.166667, 0.2, 0.25) | (0.333333, 0.5, 1) | (1, 1, 1) |

#### Uji Konsistensi (matriks nilai tengah m) — C1

- **λ maks**: 3.0058
- **CI**: 0.0029
- **RI**: 0.5800
- **CR**: 0.0050
- **Konsisten**: Ya

#### Nilai Sintesis Fuzzy (S) — C1

| | l | m | u |
|---|---|---|---|
| A1 | 0.3944 | 0.6413 | 1.0233 |
| A2 | 0.1268 | 0.2375 | 0.4186 |
| A3 | 0.0845 | 0.1211 | 0.2093 |

#### Derajat Kemungkinan V(Si ≥ Sk) — C1

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | - | 1.0000 | 1.0000 |
| A2 | 0.0565 | - | 1.0000 |
| A3 | 0.0000 | 0.4148 | - |

#### Bobot Fuzzy dan Prioritas — C1

| | d' | Prioritas |
|---|---|---|
| A1 | 1.0000 | 0.9465 |
| A2 | 0.0565 | 0.0535 |
| A3 | 0.0000 | 0.0000 |

#### Matriks Perbandingan Berpasangan Fuzzy — C2

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | (1, 1, 1) | (0.333333, 0.5, 1) | (0.2, 0.25, 0.333333) |
| A2 | (1, 2, 3) | (1, 1, 1) | (0.333333, 0.5, 1) |
| A3 | (3, 4, 5) | (1, 2, 3) | (1, 1, 1) |

#### Uji Konsistensi (matriks nilai tengah m) — C2

- **λ maks**: 3.0002
- **CI**: 0.0001
- **RI**: 0.5800
- **CR**: 0.0002
- **Konsisten**: Ya

#### Nilai Sintesis Fuzzy (S) — C2

| | l | m | u |
|---|---|---|---|
| A1 | 0.0939 | 0.1429 | 0.2632 |
| A2 | 0.1429 | 0.2857 | 0.5639 |
| A3 | 0.3061 | 0.5714 | 1.0150 |

#### Derajat Kemungkinan V(Si ≥ Sk) — C2

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | - | 0.4572 | 0.0000 |
| A2 | 1.0000 | - | 0.4743 |
| A3 | 1.0000 | 1.0000 | - |

#### Bobot Fuzzy dan Prioritas — C2

| | d' | Prioritas |
|---|---|---|
| A1 | 0.0000 | 0.0000 |
| A2 | 0.4743 | 0.3217 |
| A3 | 1.0000 | 0.6783 |

#### Sintesis Prioritas Global

| | C1 | C2 | Nilai |
|---|---|---|---|
| A1 | 0.9465 | 0.0000 | 0.9465 |
| A2 | 0.0535 | 0.3217 | 0.0535 |
| A3 | 0.0000 | 0.6783 | 0.0000 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.9465 | 1 |
| A2 | 0.0535 | 2 |
| A3 | 0.0000 | 3 |

</details>

### Bobot 0 pada metode Chang

Matriks kriteria berikut konsisten sempurna (CR = 0.0002), tetapi Chang memberi kriteria ketiga bobot 0 sehingga kriteria itu praktis hilang dari perhitungan; Buckley tetap memberi bobot positif.

```php
$pairwise = [[1, 2, 4], [null, 1, 2], [null, null, 1]];

new FuzzyAhpPairwise($pairwise);                              // Chang (default)
new FuzzyAhpPairwise($pairwise, FuzzyAhpMethod::Buckley);
```

| Kriteria | Chang | Buckley |
|---|---|---|
| C1 | 0.6783 | 0.5516 |
| C2 | 0.3217 | 0.2985 |
| C3 | 0.0000 | 0.1499 |
