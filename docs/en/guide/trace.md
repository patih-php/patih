# Trace and export

Every method records each step (initial matrix, conversion, weights, normalization, ..., ranking). `$result->trace()` can be exported to several formats, all dependency-free.

```php
use Patih\Trace\Export\{MarkdownExporter, HtmlTableExporter, LatexExporter, ArrayExporter};

(new MarkdownExporter())->export($result->trace());       // GFM tables
(new HtmlTableExporter('en', 2))->export($result->trace()); // locale, display decimals
(new LatexExporter())->export($result->trace());          // booktabs
(new ArrayExporter())->export($result->trace());          // JSON (full precision)
```

## Language

Trace labels are Indonesian by default. `Patih::locale('en')` changes the process-wide default, or pass a locale to an exporter: `new MarkdownExporter('en')`. The exporter's display precision (second argument) is separate from the calculation rounding.

## Per-step rounding

Hand calculations in a thesis usually round every table. `->roundEachStep(4)` rounds every intermediate result and **feeds the rounded value forward**, so the output matches the printed tables. Without it, calculations run at full precision.

## LaTeX output example

```latex
% Rounding: round(4, HALF_UP)
\begin{table}[ht]
\centering
\caption{Ranking}
\begin{tabular}{lrr}
\toprule
 & Score & Rank \\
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

Semantic HTML with `patih-*` class hooks and no bundled CSS (works with Bootstrap or Tailwind).

```html
<div class="patih-trace">
<p class="patih-rounding">Rounding: round(4, HALF_UP)</p>
<section class="patih-step patih-step-ranking">
<h3>Ranking</h3>
<table class="patih-table">
<thead><tr><th></th><th>Score</th><th>Rank</th></tr></thead>
<tbody>
<tr><th scope="row">A1</th><td>0.8202</td><td>4</td></tr>
<tr><th scope="row">A2</th><td>0.8947</td><td>1</td></tr>
<tr><th scope="row">A3</th><td>0.8833</td><td>2</td></tr>
<tr><th scope="row">A4</th><td>0.8386</td><td>3</td></tr>
</tbody></table>
</section>
</div>
```
