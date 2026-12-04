# ELECTRE I

Metode outranking: alternatif k mengungguli l bila cukup konkordan dan tidak terlalu diskordan. Hasilnya urutan parsial dan kernel, **bukan skor**.

## Rumus

```text
c_kl = Σ w_j  over criteria where k is at least as good as l
d_kl = max weighted gap on discordant criteria / max weighted gap overall
k outranks l  ⇔  c_kl ≥ c̄  and  d_kl ≤ d̄      (c̄, d̄ = mean of off-diagonal entries)
```

## Rujukan

Roy, B. (1968). Classement et choix en présence de points de vue multiples (la méthode ELECTRE). Revue Française d'Informatique et de Recherche Opérationnelle, 2(8).

## Bawaan dan varian

- `Result::scores()` bernilai `null` dan `isCompleteRanking()` bernilai `false`; gunakan `$result->outranking()` untuk relasi dan kernel.
- Peringkat = 1 + jumlah alternatif yang mengungguli alternatif tersebut.
- Ambang bawaan = rata-rata elemen non-diagonal; ganti dengan `new ElectreI(0.6, 0.4)`. Nilai tepat pada ambang dianggap memenuhi (toleransi 1e-12).
- Relasi siklik dapat membuat kernel kosong.

## Contoh

Memakai `$matrix` dari [Memulai](/guide/getting-started).

```php
$result = Patih::method('electre')->roundEachStep(4)->evaluate($matrix);
```

| Peringkat | Alternatif |
|---|---|
| 1 | Supplier B |
| 1 | Supplier C |
| 1 | Supplier D |
| 4 | Supplier A |

**Kernel**: A2, A3, A4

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

#### Matriks Konkordansi (C)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0.4000 | 0.3000 | 0.3000 |
| A2 | 0.6000 | - | 0.6000 | 0.6000 |
| A3 | 0.7000 | 0.4000 | - | 0.7000 |
| A4 | 0.7000 | 0.4000 | 0.3000 | - |

#### Matriks Diskordansi (D)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 1.0000 | 1.0000 | 1.0000 |
| A2 | 0.6461 | - | 1.0000 | 1.0000 |
| A3 | 0.9862 | 0.9851 | - | 0.9835 |
| A4 | 0.9917 | 0.9861 | 1.0000 | - |

#### Ambang Konkordansi dan Diskordansi

- **Ambang konkordansi (c̄)**: 0.5000
- **Ambang diskordansi (d̄)**: 0.9649

#### Matriks Dominan Konkordan (F)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0 | 0 | 0 |
| A2 | 1 | - | 1 | 1 |
| A3 | 1 | 0 | - | 1 |
| A4 | 1 | 0 | 0 | - |

#### Matriks Dominan Diskordan (G)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0 | 0 | 0 |
| A2 | 1 | - | 0 | 0 |
| A3 | 0 | 0 | - | 0 |
| A4 | 0 | 0 | 0 | - |

#### Matriks Dominan Agregat (E)

| | A1 | A2 | A3 | A4 |
|---|---|---|---|---|
| A1 | - | 0 | 0 | 0 |
| A2 | 1 | - | 0 | 0 |
| A3 | 0 | 0 | - | 0 |
| A4 | 0 | 0 | 0 | - |

#### Kernel (Alternatif Tak Terdominasi)

- **Kernel**: A2, A3, A4

#### Perankingan

| | Peringkat |
|---|---|
| A1 | 4 |
| A2 | 1 |
| A3 | 1 |
| A4 | 1 |

</details>

```php
$result->scores();                       // null
$result->isCompleteRanking();           // false
$result->outranking()->kernel;          // ['A1', ...]
$result->outranking()->outranks('A1', 'A2');
```
