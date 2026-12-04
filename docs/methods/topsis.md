# TOPSIS

Memilih alternatif yang paling dekat dengan solusi ideal positif dan paling jauh dari solusi ideal negatif.

## Rumus

```text
r_ij = x_ij / √(Σ_i x_ij²)
y_ij = w_j · r_ij
A⁺ = max y (benefit), min y (cost);  A⁻ = the opposite
D_i⁺ = √Σ_j (y_ij − A_j⁺)²,  D_i⁻ = √Σ_j (y_ij − A_j⁻)²
V_i  = D_i⁻ / (D_i⁻ + D_i⁺)
```

## Rujukan

Hwang, C.L. & Yoon, K. (1981). Multiple Attribute Decision Making: Methods and Applications. Springer.

Kusumadewi et al. (2006), Fuzzy MADM. Graha Ilmu.

## Bawaan dan varian

- Normalisasi vektor tidak membalik kriteria cost; solusi ideal yang ditukar.
- Bila semua alternatif identik (D⁺ + D⁻ = 0), skor didefinisikan 0.

## Contoh

Memakai `$matrix` dari [Memulai](/guide/getting-started).

```php
$result = Patih::method('topsis')->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier B | 0.5376 |
| 2 | Supplier C | 0.5253 |
| 3 | Supplier D | 0.4628 |
| 4 | Supplier A | 0.4301 |

<details><summary>Langkah perhitungan</summary>

_Pembulatan: round(4, HALF_UP)_

#### Matriks Keputusan Awal

| | C1 | C2 | C3 |
|---|---|---|---|
| A1 | 120 | 80 | 70 |
| A2 | 100 | 70 | 90 |
| A3 | 150 | 95 | 85 |
| A4 | 130 | 85 | 75 |

#### Normalisasi Bobot

| | Bobot Awal | Bobot Ternormalisasi |
|---|---|---|
| C1 | 30.0000 | 0.3000 |
| C2 | 40.0000 | 0.4000 |
| C3 | 30.0000 | 0.3000 |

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
| A1 | 0.1425 | 0.1928 | 0.1306 |
| A2 | 0.1188 | 0.1687 | 0.1679 |
| A3 | 0.1782 | 0.2290 | 0.1586 |
| A4 | 0.1544 | 0.2048 | 0.1400 |

#### Solusi Ideal Positif dan Negatif

| | C1 | C2 | C3 |
|---|---|---|---|
| A+ | 0.1188 | 0.2290 | 0.1679 |
| A- | 0.1782 | 0.1687 | 0.1306 |

#### Jarak terhadap Solusi Ideal

| | D+ | D- |
|---|---|---|
| A1 | 0.0571 | 0.0431 |
| A2 | 0.0603 | 0.0701 |
| A3 | 0.0601 | 0.0665 |
| A4 | 0.0513 | 0.0442 |

#### Nilai Preferensi

| | Nilai |
|---|---|
| A1 | 0.4301 |
| A2 | 0.5376 |
| A3 | 0.5253 |
| A4 | 0.4628 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.4301 | 4 |
| A2 | 0.5376 | 1 |
| A3 | 0.5253 | 2 |
| A4 | 0.4628 | 3 |

</details>
