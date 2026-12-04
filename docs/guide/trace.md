# Trace dan ekspor

Setiap metode mencatat tiap langkah (matriks awal, konversi, bobot, normalisasi, ..., perankingan). `$result->trace()` dapat diekspor ke beberapa format; semuanya tanpa dependensi.

```php
use Patih\Trace\Export\{MarkdownExporter, HtmlTableExporter, LatexExporter, ArrayExporter};

(new MarkdownExporter())->export($result->trace());       // GFM tables
(new HtmlTableExporter('en', 2))->export($result->trace()); // locale, display decimals
(new LatexExporter())->export($result->trace());          // booktabs
(new ArrayExporter())->export($result->trace());          // JSON (full precision)
```

## Bahasa

Label trace berbahasa Indonesia secara bawaan. `Patih::locale('en')` mengubah bawaan seluruh proses; atau berikan locale ke exporter: `new MarkdownExporter('en')`. Presisi tampilan eksporter (argumen kedua) terpisah dari pembulatan perhitungan.

## Pembulatan tiap langkah

Hitungan manual di skripsi biasanya membulatkan tiap tabel. `->roundEachStep(4)` membulatkan setiap hasil antara dan **meneruskan nilai bulat** ke langkah berikutnya, sehingga hasilnya sama dengan tabel Bab IV. Tanpa ini, perhitungan memakai presisi penuh.

## Contoh keluaran LaTeX

```latex
% Pembulatan: round(4, HALF_UP)
\begin{table}[ht]
\centering
\caption{Perankingan}
\begin{tabular}{lrr}
\toprule
 & Nilai & Peringkat \\
\midrule
A1 & 0.8202 & 4 \\
A2 & 0.8947 & 1 \\
A3 & 0.8833 & 2 \\
A4 & 0.8386 & 3 \\
\bottomrule
\end{tabular}
\end{table}
```

## HTML

HTML semantik dengan kelas `patih-*`, tanpa CSS bawaan (cocok dengan Bootstrap atau Tailwind).

```html
<div class="patih-trace">
<p class="patih-rounding">Pembulatan: round(4, HALF_UP)</p>
<section class="patih-step patih-step-ranking">
<h3>Perankingan</h3>
<table class="patih-table">
<thead><tr><th></th><th>Nilai</th><th>Peringkat</th></tr></thead>
<tbody>
<tr><th scope="row">A1</th><td>0.8202</td><td>4</td></tr>
<tr><th scope="row">A2</th><td>0.8947</td><td>1</td></tr>
<tr><th scope="row">A3</th><td>0.8833</td><td>2</td></tr>
<tr><th scope="row">A4</th><td>0.8386</td><td>3</td></tr>
</tbody></table>
</section>
</div>
```
