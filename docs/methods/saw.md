# SAW (Simple Additive Weighting)

Metode penjumlahan terbobot: setiap nilai dinormalisasi ke skala yang sebanding, dikalikan bobot, lalu dijumlahkan. Paling sering dipakai di skripsi SPK.

## Rumus

```text
r_ij = x_ij / max_i(x_ij)      (benefit)
r_ij = min_i(x_ij) / x_ij      (cost)
V_i  = Σ_j w_j · r_ij
```

## Rujukan

Kusumadewi, S., Hartati, S., Harjoko, A. & Wardoyo, R. (2006). Fuzzy Multi-Attribute Decision Making (Fuzzy MADM). Graha Ilmu.

## Bawaan dan varian

- Normalisasi bawaan: `Linear` (x/max untuk benefit, min/x untuk cost). Ganti dengan `->using(new MinMax())` dan sebagainya.
- Skor tertinggi adalah yang terbaik.

## Contoh

Memakai `$matrix` dari [Memulai](/guide/getting-started).

```php
$result = Patih::method('saw')->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif | Nilai |
|---|---|---|
| 1 | Supplier B | 0.8947 |
| 2 | Supplier C | 0.8833 |
| 3 | Supplier D | 0.8386 |
| 4 | Supplier A | 0.8202 |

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
| A1 | 0.8333 | 0.8421 | 0.7778 |
| A2 | 1.0000 | 0.7368 | 1.0000 |
| A3 | 0.6667 | 1.0000 | 0.9444 |
| A4 | 0.7692 | 0.8947 | 0.8333 |

#### Nilai Preferensi

| | Nilai |
|---|---|
| A1 | 0.8202 |
| A2 | 0.8947 |
| A3 | 0.8833 |
| A4 | 0.8386 |

#### Perankingan

| | Nilai | Peringkat |
|---|---|---|
| A1 | 0.8202 | 4 |
| A2 | 0.8947 | 1 |
| A3 | 0.8833 | 2 |
| A4 | 0.8386 | 3 |

</details>
