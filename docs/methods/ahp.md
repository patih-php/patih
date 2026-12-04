# AHP (Analytic Hierarchy Process)

Bobot dan prioritas diturunkan dari matriks perbandingan berpasangan, dengan uji konsistensi (CR). Dapat dipakai sebagai metode lengkap (`Ahp`) atau hanya untuk bobot (`AhpPairwise`).

## Rumus

```text
Column mean:   n_ij = a_ij / Σ_i a_ij,  w_i = mean_j n_ij,  λmax = Σ_j (Σ_i a_ij) · w_j
Eigenvector:   A·w = λmax·w  (power iteration)
CI = (λmax − n) / (n − 1),  CR = CI / RI,  consistent when CR ≤ 0.1
Global priority_a = Σ_c w_c · p_c(a)
```

## Rujukan

Saaty, T.L. (1980). The Analytic Hierarchy Process. McGraw-Hill.

## Bawaan dan varian

- Bawaan: normalisasi kolom + rata-rata baris (`AhpMethod::ColumnMean`), seperti di buku ajar Indonesia. `AhpMethod::Eigenvector` tersedia.
- CR > 0,1 melempar `InconsistentPairwise` kecuali `->allowInconsistent()`; peringatan dicatat di trace.
- `Ahp` tidak memakai nilai sel `DecisionMatrix` (isi dengan 0): alternatif dinilai lewat perbandingan berpasangan per kriteria.
- Hibrida: `Patih::method('topsis')->weightedBy(new AhpPairwise($matriks))`.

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

$result = (new Ahp(
    alternativePairwise: [
        'C1' => [[1, 3, 5], [1/3, 1, 2], [1/5, 1/2, 1]],   // price: A1 preferred
        'C2' => [[1, 1/2, 1/4], [2, 1, 1/2], [4, 2, 1]],   // quality: A3 preferred
    ],
    criteriaPairwise: [[1, 3], [1/3, 1]],                    // C1 is 3x as important as C2
))->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | A1 | 0.5217 |
| 2 | A2 | 0.2439 |
| 3 | A3 | 0.2345 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Perbandingan Berpasangan — criteria

| | C1 | C2 |
|---|---|---|
| C1 | 1.0000 | 3.0000 |
| C2 | 0.3333 | 1.0000 |

#### Matriks Ternormalisasi dan Vektor Prioritas — criteria

| | C1 | C2 | Prioritas |
|---|---|---|---|
| C1 | 0.7500 | 0.7500 | 0.7500 |
| C2 | 0.2500 | 0.2500 | 0.2500 |

#### Uji Konsistensi — criteria

- **λ maks**: 2.0000
- **CI**: 0.0000
- **RI**: 0.0000
- **CR**: 0.0000
- **Konsisten**: Ya

#### Matriks Perbandingan Berpasangan — C1

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | 1.0000 | 3.0000 | 5.0000 |
| A2 | 0.3333 | 1.0000 | 2.0000 |
| A3 | 0.2000 | 0.5000 | 1.0000 |

#### Matriks Ternormalisasi dan Vektor Prioritas — C1

| | A1 | A2 | A3 | Prioritas |
|---|---|---|---|---|
| A1 | 0.6522 | 0.6667 | 0.6250 | 0.6480 |
| A2 | 0.2174 | 0.2222 | 0.2500 | 0.2299 |
| A3 | 0.1304 | 0.1111 | 0.1250 | 0.1222 |

#### Uji Konsistensi — C1

- **λ maks**: 3.0058
- **CI**: 0.0029
- **RI**: 0.5800
- **CR**: 0.0050
- **Konsisten**: Ya

#### Matriks Perbandingan Berpasangan — C2

| | A1 | A2 | A3 |
|---|---|---|---|
| A1 | 1.0000 | 0.5000 | 0.2500 |
| A2 | 2.0000 | 1.0000 | 0.5000 |
| A3 | 4.0000 | 2.0000 | 1.0000 |

#### Matriks Ternormalisasi dan Vektor Prioritas — C2

| | A1 | A2 | A3 | Prioritas |
|---|---|---|---|---|
| A1 | 0.1429 | 0.1429 | 0.1429 | 0.1429 |
| A2 | 0.2857 | 0.2857 | 0.2857 | 0.2857 |
| A3 | 0.5714 | 0.5714 | 0.5714 | 0.5714 |

#### Uji Konsistensi — C2

- **λ maks**: 3.0002
- **CI**: 0.0001
- **RI**: 0.5800
- **CR**: 0.0002
- **Konsisten**: Ya

#### Sintesis Prioritas Global

| | C1 | C2 | Nilai |
|---|---|---|---|
| A1 | 0.6480 | 0.1429 | 0.5217 |
| A2 | 0.2299 | 0.2857 | 0.2439 |
| A3 | 0.1222 | 0.5714 | 0.2345 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.5217 | 1 |
| A2 | 0.2439 | 2 |
| A3 | 0.2345 | 3 |

</details>
