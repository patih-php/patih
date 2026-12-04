# Fuzzy TOPSIS

TOPSIS dengan penilaian linguistik ("Tinggi", "Sangat Tinggi") yang dipetakan ke bilangan fuzzy segitiga, mengikuti Chen (2000).

## Rumus

```text
benefit: r_ij = (l, m, u) / c_j*,   c_j* = max_i u_ij
cost:    r_ij = (a_j⁻/u, a_j⁻/m, a_j⁻/l),   a_j⁻ = min_i l_ij
v_ij = r_ij ⊗ w_j,   FPIS = (1,1,1),   FNIS = (0,0,0)
d(x, y) = √(⅓ [(x_l − y_l)² + (x_m − y_m)² + (x_u − y_u)²])
d_i* = Σ_j d(v_ij, (1,1,1)),   d_i⁻ = Σ_j d(v_ij, (0,0,0)),   CC_i = d_i⁻ / (d_i* + d_i⁻)
```

## Rujukan

Chen, C.-T. (2000). Extensions of the TOPSIS for group decision-making under fuzzy environment. Fuzzy Sets and Systems, 114(1).

## Bawaan dan varian

- Sel berisi istilah linguistik (skala bawaan `LinguisticScale::ratings()`: Sangat Rendah … Sangat Tinggi → (1,1,3) … (7,9,9)) atau angka, yang menjadi bilangan fuzzy tegas. Skala sendiri: `new LinguisticScale(['Buruk' => new TriangularFuzzyNumber(1, 2, 3), ...])`.
- Bobot kriteria: istilah/bilangan fuzzy lewat argumen `criteriaWeights` (skala bawaan `LinguisticScale::importance()` pada [0, 1]), atau bobot tegas dari alur biasa (bobot pada kriteria, `->weightedBy()` seperti `FuzzyAhpPairwise`).
- Label istilah mengikuti bahasa: `Patih::locale()` (bawaan Indonesia) atau `LinguisticScale::ratings('en')`.
- Kriteria *cost* membutuhkan batas bawah positif (skala bawaan memenuhinya); jika tidak, dilempar `InvalidMatrix`. `Scale` pada kriteria diabaikan.
- Satu pengambil keputusan; rata-ratakan penilaian beberapa ahli terlebih dahulu. Ideal positif/negatif adalah (1,1,1)/(0,0,0) seperti pada Chen; versi yang mengambil ideal dari data memberi hasil berbeda.

## Contoh

Empat supplier dinilai secara linguistik pada tiga kriteria; harga adalah *cost*.

```php
$matrix = Patih::matrix()
    ->criterion('C1', 'Harga', CriterionType::Cost)       // cost: lower is better
    ->criterion('C2', 'Kualitas', CriterionType::Benefit)
    ->criterion('C3', 'Layanan', CriterionType::Benefit)
    ->alternative('A1', ['Tinggi', 'Tinggi', 'Sedang'], 'Supplier A')
    ->alternative('A2', ['Sedang', 'Sedang', 'Tinggi'], 'Supplier B')
    ->alternative('A3', ['Sangat Tinggi', 'Sangat Tinggi', 'Tinggi'], 'Supplier C')
    ->alternative('A4', ['Tinggi', 'Sedang', 'Sangat Tinggi'], 'Supplier D')
    ->build();

$result = (new FuzzyTopsis(criteriaWeights: ['C1' => 'Tinggi', 'C2' => 'Sangat Tinggi', 'C3' => 'Sedang']))->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier C | 0.5132 |
| 2 | Supplier B | 0.5015 |
| 3 | Supplier A | 0.4716 |
| 4 | Supplier D | 0.4631 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Keputusan Awal

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | Tinggi | Tinggi | Sedang |
| A2 | Sedang | Sedang | Tinggi |
| A3 | Sangat Tinggi | Sangat Tinggi | Tinggi |
| A4 | Tinggi | Sedang | Sangat Tinggi |

#### Skala Linguistik Penilaian

| | l | m | u |
|---|---|---|---|
| Sangat Rendah | 1.0000 | 1.0000 | 3.0000 |
| Rendah | 1.0000 | 3.0000 | 5.0000 |
| Sedang | 3.0000 | 5.0000 | 7.0000 |
| Tinggi | 5.0000 | 7.0000 | 9.0000 |
| Sangat Tinggi | 7.0000 | 9.0000 | 9.0000 |

#### Matriks Keputusan Fuzzy

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | (5, 7, 9) | (5, 7, 9) | (3, 5, 7) |
| A2 | (3, 5, 7) | (3, 5, 7) | (5, 7, 9) |
| A3 | (7, 9, 9) | (7, 9, 9) | (5, 7, 9) |
| A4 | (5, 7, 9) | (3, 5, 7) | (7, 9, 9) |

#### Skala Linguistik Kepentingan

| | l | m | u |
|---|---|---|---|
| Sangat Rendah | 0.0000 | 0.0000 | 0.2500 |
| Rendah | 0.0000 | 0.2500 | 0.5000 |
| Sedang | 0.2500 | 0.5000 | 0.7500 |
| Tinggi | 0.5000 | 0.7500 | 1.0000 |
| Sangat Tinggi | 0.7500 | 1.0000 | 1.0000 |

#### Bobot Kriteria Fuzzy

| | l | m | u |
|---|---|---|---|
| C1 | 0.5000 | 0.7500 | 1.0000 |
| C2 | 0.7500 | 1.0000 | 1.0000 |
| C3 | 0.2500 | 0.5000 | 0.7500 |

#### Matriks Fuzzy Ternormalisasi

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | (0.3333, 0.4286, 0.6) | (0.5556, 0.7778, 1) | (0.3333, 0.5556, 0.7778) |
| A2 | (0.4286, 0.6, 1) | (0.3333, 0.5556, 0.7778) | (0.5556, 0.7778, 1) |
| A3 | (0.3333, 0.3333, 0.4286) | (0.7778, 1, 1) | (0.5556, 0.7778, 1) |
| A4 | (0.3333, 0.4286, 0.6) | (0.3333, 0.5556, 0.7778) | (0.7778, 1, 1) |

#### Matriks Fuzzy Ternormalisasi Terbobot

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | (0.1667, 0.3215, 0.6) | (0.4167, 0.7778, 1) | (0.0833, 0.2778, 0.5834) |
| A2 | (0.2143, 0.45, 1) | (0.25, 0.5556, 0.7778) | (0.1389, 0.3889, 0.75) |
| A3 | (0.1667, 0.25, 0.4286) | (0.5834, 1, 1) | (0.1389, 0.3889, 0.75) |
| A4 | (0.1667, 0.3215, 0.6) | (0.25, 0.5556, 0.7778) | (0.1945, 0.5, 0.75) |

#### Jarak terhadap Solusi Ideal Fuzzy (d* dan d-)

| | D+ | D- |
|---|---|---|
| A1 | 1.7378 | 1.5508 |
| A2 | 1.6996 | 1.7098 |
| A3 | 1.5935 | 1.6798 |
| A4 | 1.7475 | 1.5074 |

#### Nilai Preferensi

| | Nilai |
|---|---|
| A1 | 0.4716 |
| A2 | 0.5015 |
| A3 | 0.5132 |
| A4 | 0.4631 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.4716 | 3 |
| A2 | 0.5015 | 2 |
| A3 | 0.5132 | 1 |
| A4 | 0.4631 | 4 |

</details>
