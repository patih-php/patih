# Pembobotan

Bobot bisa diberikan langsung pada kriteria atau diturunkan oleh sebuah *strategi pembobotan*. Strategi apa pun dapat dipasangkan dengan metode apa pun lewat `->weightedBy()`; tidak ada kelas hibrida khusus.

```php
// AHP → TOPSIS, Entropy → SAW, CRITIC → VIKOR ...
Patih::method('topsis')->weightedBy(new AhpPairwise($pairwise))->evaluate($matrix);
Patih::method('topsis')->weightedBy(new Entropy())->evaluate($matrix);
```

Bobot dinormalisasi otomatis (langkah *Normalisasi Bobot* di trace), sehingga desimal, persen, dan skala 1–5 sama-sama diterima.

## `Direct`

Bobot yang diberikan pada kriteria (desimal, persen, atau skala 1–5) dinormalisasi otomatis sehingga berjumlah 1. Hanya bobot negatif atau semuanya nol yang ditolak.

```text
w_j = w_j / Σ w
```

## `Roc`

Rank Order Centroid: bobot dari urutan kepentingan kriteria. `new Roc(['C2', 'C1', 'C3'])` (paling penting dulu).

```text
w_i = (1/n) Σ_{k=i..n} 1/k
```

Rujukan: Barron, F.H. & Barrett, B.E. (1996). Decision quality using ranked attribute weights. Management Science, 42(11).

## `RankSum`

Rank Sum: seperti ROC, bobot dari urutan kepentingan. `new RankSum([...])`.

```text
w_i = 2(n + 1 − i) / (n(n + 1))
```

Rujukan: Stillwell, W.G., Seaver, D.A. & Edwards, W. (1981). A comparison of weight approximation techniques in multiattribute utility decision making. Organizational Behavior and Human Performance, 28(1).

## `AhpPairwise`

Bobot dari matriks perbandingan berpasangan antar kriteria, lengkap dengan uji konsistensi. `new AhpPairwise($matriks, AhpMethod::ColumnMean)`.

Rujukan: Saaty, T.L. (1980). The Analytic Hierarchy Process. McGraw-Hill.

## `FuzzyAhpPairwise`

Bobot dari matriks perbandingan berpasangan fuzzy (Chang atau Buckley); bobot fuzzy didefuzzifikasi dan dinormalisasi menjadi bobot tegas, sehingga dapat dipasangkan dengan metode apa pun. `new FuzzyAhpPairwise($matriks, FuzzyAhpMethod::Buckley)`.

Rujukan: Chang, D.-Y. (1996). Applications of the extent analysis method on fuzzy AHP. European Journal of Operational Research, 95(3).

## `Entropy`

Bobot objektif dari data: kriteria yang nilainya lebih bervariasi mendapat bobot lebih besar. Butuh minimal 2 alternatif dan nilai tidak negatif; jenis kriteria tidak berpengaruh.

```text
p_ij = x_ij / Σ_i x_ij
e_j = −(1/ln m) Σ_i p_ij ln p_ij
d_j = 1 − e_j,   w_j = d_j / Σ d
```

Rujukan: Zeleny, M. (1982). Multiple Criteria Decision Making. McGraw-Hill (after Shannon, 1948).

## `Critic`

Bobot objektif dari variasi nilai dan korelasi antar kriteria. Butuh minimal 2 alternatif dan tiap kriteria minimal 2 nilai berbeda.

```text
min-max normalize (benefit/cost)
C_j = σ_j · Σ_k (1 − r_jk)     (sample σ, Pearson r)
w_j = C_j / Σ C
```

Rujukan: Diakoulaki, D., Mavrotas, G. & Papayannakis, L. (1995). Determining objective weights in multiple criteria problems: the CRITIC method. Computers & Operations Research, 22(7).

## Contoh: Entropy → TOPSIS

```php
$result = Patih::method('topsis')->weightedBy(new Entropy())->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier B | 0.7072 |
| 2 | Supplier A | 0.5286 |
| 3 | Supplier D | 0.4220 |
| 4 | Supplier C | 0.3246 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Keputusan Awal

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 120 | 80 | 70 |
| A2 | 100 | 70 | 90 |
| A3 | 150 | 95 | 85 |
| A4 | 130 | 85 | 75 |

#### Matriks Proporsi (p)

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 0.2400 | 0.2424 | 0.2188 |
| A2 | 0.2000 | 0.2121 | 0.2813 |
| A3 | 0.3000 | 0.2879 | 0.2656 |
| A4 | 0.2600 | 0.2576 | 0.2344 |

#### Bobot Entropy

| | Entropi (e) | Divergensi (d) | Bobot |
|---|---|---|---|
| C1 | 0.9924 | 0.0076 | 0.4935 |
| C2 | 0.9957 | 0.0043 | 0.2792 |
| C3 | 0.9965 | 0.0035 | 0.2273 |

#### Normalisasi Bobot

| | Bobot Awal | Bobot Ternormalisasi |
|---|---|---|
| C1 | 0.4935 | 0.4935 |
| C2 | 0.2792 | 0.2792 |
| C3 | 0.2273 | 0.2273 |

#### Matriks Ternormalisasi

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 0.4751 | 0.4820 | 0.4354 |
| A2 | 0.3959 | 0.4217 | 0.5598 |
| A3 | 0.5939 | 0.5724 | 0.5287 |
| A4 | 0.5147 | 0.5121 | 0.4665 |

#### Matriks Ternormalisasi Terbobot

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 0.2345 | 0.1346 | 0.0990 |
| A2 | 0.1954 | 0.1177 | 0.1272 |
| A3 | 0.2931 | 0.1598 | 0.1202 |
| A4 | 0.2540 | 0.1430 | 0.1060 |

#### Solusi Ideal Positif dan Negatif

| | C1 | C2 | C3 |
|---|---|---|---|
| A+ | 0.1954 | 0.1598 | 0.1272 |
| A- | 0.2931 | 0.1177 | 0.0990 |

#### Jarak terhadap Solusi Ideal

| | D+ | D- |
|---|---|---|
| A1 | 0.0544 | 0.0610 |
| A2 | 0.0421 | 0.1017 |
| A3 | 0.0980 | 0.0471 |
| A4 | 0.0645 | 0.0471 |

#### Nilai Preferensi

| | Nilai |
|---|---|
| A1 | 0.5286 |
| A2 | 0.7072 |
| A3 | 0.3246 |
| A4 | 0.4220 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.5286 | 2 |
| A2 | 0.7072 | 1 |
| A3 | 0.3246 | 4 |
| A4 | 0.4220 | 3 |

</details>
