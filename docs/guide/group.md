# Keputusan kelompok

Bila ada beberapa pengambil keputusan, gabungkan penilaian mereka *sebelum* pembobotan dan evaluasi. Rujukan AIJ: Forman, E. & Peniwati, K. (1998). Aggregating individual judgments and priorities with the Analytic Hierarchy Process. European Journal of Operational Research, 108(1).

## Matriks perbandingan berpasangan

Rata-rata geometrik per elemen (AIJ) mempertahankan sifat resiprokal.

```php
use Patih\Group\GroupAggregation;

$combined = GroupAggregation::pairwise([
    [[1, 2], [1/2, 1]],   // expert 1
    [[1, 8], [1/8, 1]],   // expert 2
]);
// [[1, 4], [0.25, 1]]

Patih::method('saw')->weightedBy(new AhpPairwise($combined))->evaluate($matrix);
```

## Matriks keputusan

`GroupAggregation::ratings()` merata-ratakan matriks keputusan beberapa ahli (kriteria dan alternatif harus sama). `Scale` pada kriteria diterapkan lebih dulu, sehingga penilaian linguistik pun bisa dirata-ratakan; matriks hasil tidak lagi memakai `Scale`.

```php
use Patih\Group\Mean;

$group = GroupAggregation::ratings([$expert1, $expert2]);                 // arithmetic mean (default)
$group = GroupAggregation::ratings([$expert1, $expert2], Mean::Geometric); // needs positive ratings

Patih::method('topsis')->evaluate($group);
```
