# MOORA

Sistem rasio: nilai dinormalisasi vektor, dikalikan bobot, lalu kriteria cost dikurangkan dari kriteria benefit.

## Rumus

```text
r_ij = x_ij / √(Σ_i x_ij²)
y_i  = Σ_{benefit} w_j·r_ij − Σ_{cost} w_j·r_ij
```

## Rujukan

Brauers, W.K.M. & Zavadskas, E.K. (2006). The MOORA method and its application to privatization in a transition economy. Control and Cybernetics, 35(2).

## Bawaan dan varian

- Skor tertinggi terbaik; skor boleh negatif.

## Contoh

Memakai `$matrix` dari [Memulai](/guide/getting-started).

```php
$result = Patih::method('moora')->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier B | 0.2178 |
| 2 | Supplier C | 0.2094 |
| 3 | Supplier D | 0.1904 |
| 4 | Supplier A | 0.1809 |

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

#### Nilai Preferensi

| | Nilai |
|---|---|
| A1 | 0.1809 |
| A2 | 0.2178 |
| A3 | 0.2094 |
| A4 | 0.1904 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.1809 | 4 |
| A2 | 0.2178 | 1 |
| A3 | 0.2094 | 2 |
| A4 | 0.1904 | 3 |

</details>
