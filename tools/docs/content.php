<?php

declare(strict_types=1);

/**
 * Bilingual documentation content. Every 'code' string is executed by tools/build-docs.php, and the
 * resulting trace is embedded in the page, so the examples cannot drift from the library.
 * Citations are given from the standard literature; verify them against the originals before publishing a paper.
 */

return [
    'methods' => [
        'saw' => [
            'name' => 'SAW',
            'title' => ['id' => 'SAW (Simple Additive Weighting)', 'en' => 'SAW (Simple Additive Weighting)'],
            'summary' => [
                'id' => 'Metode penjumlahan terbobot: setiap nilai dinormalisasi ke skala yang sebanding, dikalikan bobot, lalu dijumlahkan. Paling sering dipakai di skripsi SPK.',
                'en' => 'Weighted sum: every value is normalized to a comparable scale, multiplied by its weight and summed. The most common method in Indonesian SPK theses.',
            ],
            'formula' => "r_ij = x_ij / max_i(x_ij)      (benefit)\nr_ij = min_i(x_ij) / x_ij      (cost)\nV_i  = Σ_j w_j · r_ij",
            'ref' => 'Kusumadewi, S., Hartati, S., Harjoko, A. & Wardoyo, R. (2006). Fuzzy Multi-Attribute Decision Making (Fuzzy MADM). Graha Ilmu.',
            'notes' => [
                'id' => ['Normalisasi bawaan: `Linear` (x/max untuk benefit, min/x untuk cost). Ganti dengan `->using(new MinMax())` dan sebagainya.', 'Skor tertinggi adalah yang terbaik.'],
                'en' => ['Default normalization: `Linear` (x/max for benefit, min/x for cost). Swap it with `->using(new MinMax())` and so on.', 'The highest score is best.'],
            ],
            'code' => "Patih::method('saw')->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'wp' => [
            'name' => 'WP',
            'title' => ['id' => 'WP (Weighted Product)', 'en' => 'WP (Weighted Product)'],
            'summary' => [
                'id' => 'Perkalian terbobot: setiap nilai dipangkatkan bobotnya (negatif untuk cost), hasilnya dikalikan, lalu dinormalisasi menjadi preferensi relatif V.',
                'en' => 'Weighted product: each value is raised to its weight (negative for cost), the factors are multiplied, and the result is normalized into the relative preference V.',
            ],
            'formula' => "S_i = Π_j x_ij ^ (±w_j)      (− for cost)\nV_i = S_i / Σ_k S_k",
            'ref' => 'Kusumadewi, S., Hartati, S., Harjoko, A. & Wardoyo, R. (2006). Fuzzy Multi-Attribute Decision Making (Fuzzy MADM). Graha Ilmu.',
            'notes' => [
                'id' => ['Semua nilai harus lebih dari nol.', 'Varian cost: `CostHandling::NegativeExponent` (bawaan) atau `CostHandling::NormalizedRatio` (peringkat sama, nilai S berbeda).', 'Skor yang dikembalikan adalah V.'],
                'en' => ['All values must be greater than zero.', 'Cost variants: `CostHandling::NegativeExponent` (default) or `CostHandling::NormalizedRatio` (same ranking, different S values).', 'The returned score is V.'],
            ],
            'code' => "Patih::method('wp')->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'topsis' => [
            'name' => 'TOPSIS',
            'title' => ['id' => 'TOPSIS', 'en' => 'TOPSIS'],
            'summary' => [
                'id' => 'Memilih alternatif yang paling dekat dengan solusi ideal positif dan paling jauh dari solusi ideal negatif.',
                'en' => 'Picks the alternative closest to the positive ideal solution and farthest from the negative ideal solution.',
            ],
            'formula' => "r_ij = x_ij / √(Σ_i x_ij²)\ny_ij = w_j · r_ij\nA⁺ = max y (benefit), min y (cost);  A⁻ = the opposite\nD_i⁺ = √Σ_j (y_ij − A_j⁺)²,  D_i⁻ = √Σ_j (y_ij − A_j⁻)²\nV_i  = D_i⁻ / (D_i⁻ + D_i⁺)",
            'ref' => "Hwang, C.L. & Yoon, K. (1981). Multiple Attribute Decision Making: Methods and Applications. Springer.\nKusumadewi et al. (2006), Fuzzy MADM. Graha Ilmu.",
            'notes' => [
                'id' => ['Normalisasi vektor tidak membalik kriteria cost; solusi ideal yang ditukar.', 'Bila semua alternatif identik (D⁺ + D⁻ = 0), skor didefinisikan 0.'],
                'en' => ['Vector normalization does not invert cost criteria; the ideal solutions are swapped instead.', 'If every alternative is identical (D⁺ + D⁻ = 0) the score is defined as 0.'],
            ],
            'code' => "Patih::method('topsis')->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'ahp' => [
            'name' => 'AHP',
            'title' => ['id' => 'AHP (Analytic Hierarchy Process)', 'en' => 'AHP (Analytic Hierarchy Process)'],
            'summary' => [
                'id' => 'Bobot dan prioritas diturunkan dari matriks perbandingan berpasangan, dengan uji konsistensi (CR). Dapat dipakai sebagai metode lengkap (`Ahp`) atau hanya untuk bobot (`AhpPairwise`).',
                'en' => 'Weights and priorities are derived from pairwise comparison matrices, with a consistency check (CR). Use it as a full method (`Ahp`) or only for weights (`AhpPairwise`).',
            ],
            'formula' => "Column mean:   n_ij = a_ij / Σ_i a_ij,  w_i = mean_j n_ij,  λmax = Σ_j (Σ_i a_ij) · w_j\nEigenvector:   A·w = λmax·w  (power iteration)\nCI = (λmax − n) / (n − 1),  CR = CI / RI,  consistent when CR ≤ 0.1\nGlobal priority_a = Σ_c w_c · p_c(a)",
            'ref' => 'Saaty, T.L. (1980). The Analytic Hierarchy Process. McGraw-Hill.',
            'notes' => [
                'id' => ['Bawaan: normalisasi kolom + rata-rata baris (`AhpMethod::ColumnMean`), seperti di buku ajar Indonesia. `AhpMethod::Eigenvector` tersedia.', 'CR > 0,1 melempar `InconsistentPairwise` kecuali `->allowInconsistent()`; peringatan dicatat di trace.', '`Ahp` tidak memakai nilai sel `DecisionMatrix` (isi dengan 0): alternatif dinilai lewat perbandingan berpasangan per kriteria.', 'Hibrida: `Patih::method(\'topsis\')->weightedBy(new AhpPairwise($matriks))`.'],
                'en' => ['Default: column normalization + row mean (`AhpMethod::ColumnMean`), as in Indonesian textbooks. `AhpMethod::Eigenvector` is available.', 'CR > 0.1 throws `InconsistentPairwise` unless `->allowInconsistent()`; the warning is recorded in the trace.', '`Ahp` ignores the `DecisionMatrix` cell values (put 0 in them): alternatives are judged by pairwise comparison per criterion.', 'Hybrid: `Patih::method(\'topsis\')->weightedBy(new AhpPairwise($matrix))`.'],
            ],
            'matrix' => 'ahp',
            'code' => "new Ahp(\n    alternativePairwise: [\n        'C1' => [[1, 3, 5], [1/3, 1, 2], [1/5, 1/2, 1]],   // price: A1 preferred\n        'C2' => [[1, 1/2, 1/4], [2, 1, 1/2], [4, 2, 1]],   // quality: A3 preferred\n    ],\n    criteriaPairwise: [[1, 3], [1/3, 1]],                    // C1 is 3x as important as C2\n)",
            'run' => "(%s)->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'moora' => [
            'name' => 'MOORA',
            'title' => ['id' => 'MOORA', 'en' => 'MOORA'],
            'summary' => [
                'id' => 'Sistem rasio: nilai dinormalisasi vektor, dikalikan bobot, lalu kriteria cost dikurangkan dari kriteria benefit.',
                'en' => 'Ratio system: values are vector-normalized and weighted, then cost criteria are subtracted from benefit criteria.',
            ],
            'formula' => "r_ij = x_ij / √(Σ_i x_ij²)\ny_i  = Σ_{benefit} w_j·r_ij − Σ_{cost} w_j·r_ij",
            'ref' => 'Brauers, W.K.M. & Zavadskas, E.K. (2006). The MOORA method and its application to privatization in a transition economy. Control and Cybernetics, 35(2).',
            'notes' => [
                'id' => ['Skor tertinggi terbaik; skor boleh negatif.'],
                'en' => ['The highest score is best; scores can be negative.'],
            ],
            'code' => "Patih::method('moora')->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'vikor' => [
            'name' => 'VIKOR',
            'title' => ['id' => 'VIKOR', 'en' => 'VIKOR'],
            'summary' => [
                'id' => 'Peringkat kompromi berdasarkan utility (S) dan regret (R). Indeks Q **terkecil** adalah yang terbaik.',
                'en' => 'Compromise ranking from utility (S) and regret (R). The **lowest** Q index is best.',
            ],
            'formula' => "S_i = Σ_j w_j (f_j* − f_ij) / (f_j* − f_j⁻),   R_i = max_j [ w_j (f_j* − f_ij) / (f_j* − f_j⁻) ]\nQ_i = v (S_i − S*) / (S⁻ − S*) + (1 − v)(R_i − R*) / (R⁻ − R*)\nC1: Q(2nd) − Q(best) ≥ 1/(m − 1)      C2: the best by Q is also best by S or R",
            'ref' => "Opricovic, S. (1998). Multicriteria Optimization of Civil Engineering Systems. Faculty of Civil Engineering, Belgrade.\nOpricovic, S. & Tzeng, G.-H. (2004). Compromise solution by MCDM methods. European Journal of Operational Research, 156(2).",
            'notes' => [
                'id' => ['`new Vikor(v: 0.5)`; v harus di antara 0 dan 1.', 'Syarat penerimaan C1 dan C2 dihitung dan dicatat di trace (tidak melempar error).', 'Kriteria yang nilainya sama untuk semua alternatif menyumbang 0.'],
                'en' => ['`new Vikor(v: 0.5)`; v must lie between 0 and 1.', 'The acceptability conditions C1 and C2 are evaluated and recorded in the trace (they do not throw).', 'A criterion on which all alternatives are equal contributes 0.'],
            ],
            'code' => "Patih::method('vikor')->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'promethee' => [
            'name' => 'PROMETHEE II',
            'title' => ['id' => 'PROMETHEE II', 'en' => 'PROMETHEE II'],
            'summary' => [
                'id' => 'Peringkat lengkap dari perbandingan berpasangan semua alternatif memakai fungsi preferensi per kriteria; skor adalah net flow.',
                'en' => 'Complete ranking from pairwise comparison of all alternatives using a preference function per criterion; the score is the net flow.',
            ],
            'formula' => "π(a,b) = Σ_j w_j · P_j(d_j(a,b))\nφ⁺(a) = 1/(m−1) Σ_b π(a,b),   φ⁻(a) = 1/(m−1) Σ_b π(b,a)\nφ(a) = φ⁺(a) − φ⁻(a)",
            'ref' => 'Brans, J.P. & Vincke, P. (1985). A preference ranking organisation method (the PROMETHEE method). Management Science, 31(6).',
            'notes' => [
                'id' => ['Fungsi preferensi per kriteria: `Preference::Usual()` (bawaan), `UShape(q)`, `VShape(p)`, `Level(q, p)`, `Linear(q, p)`, `Gaussian(s)`; ambang memakai satuan nilai kriteria.', 'Contoh: `new PrometheeII([\'C1\' => Preference::VShape(30.0)])`.', 'Jumlah net flow semua alternatif selalu 0.'],
                'en' => ['Per-criterion preference functions: `Preference::Usual()` (default), `UShape(q)`, `VShape(p)`, `Level(q, p)`, `Linear(q, p)`, `Gaussian(s)`; thresholds are in the criterion\'s own units.', 'Example: `new PrometheeII([\'C1\' => Preference::VShape(30.0)])`.', 'Net flows over all alternatives always sum to 0.'],
            ],
            'code' => "new PrometheeII(['C1' => Preference::VShape(30.0)])",
            'run' => "(%s)->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'electre' => [
            'name' => 'ELECTRE I',
            'title' => ['id' => 'ELECTRE I', 'en' => 'ELECTRE I'],
            'summary' => [
                'id' => 'Metode outranking: alternatif k mengungguli l bila cukup konkordan dan tidak terlalu diskordan. Hasilnya urutan parsial dan kernel, **bukan skor**.',
                'en' => 'Outranking method: alternative k outranks l when the concordance is high enough and the discordance low enough. The result is a partial order and a kernel, **not scores**.',
            ],
            'formula' => "c_kl = Σ w_j  over criteria where k is at least as good as l\nd_kl = max weighted gap on discordant criteria / max weighted gap overall\nk outranks l  ⇔  c_kl ≥ c̄  and  d_kl ≤ d̄      (c̄, d̄ = mean of off-diagonal entries)",
            'ref' => 'Roy, B. (1968). Classement et choix en présence de points de vue multiples (la méthode ELECTRE). Revue Française d\'Informatique et de Recherche Opérationnelle, 2(8).',
            'notes' => [
                'id' => ['`Result::scores()` bernilai `null` dan `isCompleteRanking()` bernilai `false`; gunakan `$result->outranking()` untuk relasi dan kernel.', 'Peringkat = 1 + jumlah alternatif yang mengungguli alternatif tersebut.', 'Ambang bawaan = rata-rata elemen non-diagonal; ganti dengan `new ElectreI(0.6, 0.4)`. Nilai tepat pada ambang dianggap memenuhi (toleransi 1e-12).', 'Relasi siklik dapat membuat kernel kosong.'],
                'en' => ['`Result::scores()` is `null` and `isCompleteRanking()` is `false`; use `$result->outranking()` for the relation and kernel.', 'Rank = 1 + the number of alternatives that outrank the alternative.', 'Default thresholds = mean of the off-diagonal entries; override with `new ElectreI(0.6, 0.4)`. Values exactly on a threshold count as meeting it (1e-12 tolerance).', 'A cyclic relation can leave the kernel empty.'],
            ],
            'code' => "Patih::method('electre')->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'fuzzy-ahp' => [
            'name' => 'Fuzzy AHP',
            'title' => ['id' => 'Fuzzy AHP', 'en' => 'Fuzzy AHP'],
            'summary' => [
                'id' => 'AHP dengan penilaian fuzzy segitiga (l, m, u) untuk menangkap ketidakpastian penilaian. Bobot dihitung dengan extent analysis Chang (bawaan) atau rata-rata geometrik Buckley.',
                'en' => 'AHP with triangular fuzzy judgments (l, m, u) to capture the vagueness of the judgments. Weights come from Chang\'s extent analysis (default) or Buckley\'s fuzzy geometric mean.',
            ],
            'formula' => "Chang (1996):\n  S_i = (Σ_j M_ij) ⊗ (Σ_i Σ_j M_ij)^-1\n  V(S_2 ≥ S_1) = 1                              if m_2 ≥ m_1\n               = 0                              if l_1 ≥ u_2\n               = (l_1 − u_2) / ((m_2 − u_2) − (m_1 − l_1))   otherwise\n  d'(A_i) = min_k V(S_i ≥ S_k),   w_i = d'(A_i) / Σ d'\nBuckley (1985):\n  r_i = (Π_j M_ij)^(1/n),   w_i = r_i ⊗ (Σ r)^-1,   crisp = (l + m + u)/3,   normalize",
            'ref' => "Chang, D.-Y. (1996). Applications of the extent analysis method on fuzzy AHP. European Journal of Operational Research, 95(3).\nBuckley, J.J. (1985). Fuzzy hierarchical analysis. Fuzzy Sets and Systems, 17(3).",
            'notes' => [
                'id' => ['Penilaian boleh berupa angka Saaty 1–9 (atau kebalikannya), tripel `[l, m, u]`, `TriangularFuzzyNumber`, atau `null` untuk "kebalikan dari sel seberangnya", sehingga cukup mengisi segitiga atas. Angka Saaty diubah menjadi fuzzy: 1 → (1,1,1), x → (x−1, x, x+1) untuk 2–8, 9 → (9,9,9).', '`FuzzyAhpMethod::Chang` (bawaan) atau `FuzzyAhpMethod::Buckley`: `new FuzzyAhp($alternatif, $kriteria, FuzzyAhpMethod::Buckley)`.', 'Konsistensi diuji pada matriks nilai tengah (m) dengan uji CR biasa; CR > 0,1 melempar `InconsistentPairwise` kecuali `->allowInconsistent()`.', '**Metode Chang dapat memberi bobot 0** pada kriteria yang kalah, bahkan pada matriks yang konsisten sempurna (lihat contoh di bawah). Bila itu tidak diinginkan, pakai Buckley.', 'Seperti `Ahp`, nilai sel `DecisionMatrix` diabaikan. Untuk hanya bobot kriteria: `new FuzzyAhpPairwise($matriks)` di `->weightedBy()`.'],
                'en' => ['Judgments can be Saaty numbers 1–9 (or their reciprocals), `[l, m, u]` triples, `TriangularFuzzyNumber`, or `null` for "reciprocal of the opposite cell", so only one triangle has to be filled in. Saaty numbers become fuzzy numbers: 1 → (1,1,1), x → (x−1, x, x+1) for 2–8, 9 → (9,9,9).', '`FuzzyAhpMethod::Chang` (default) or `FuzzyAhpMethod::Buckley`: `new FuzzyAhp($alternatives, $criteria, FuzzyAhpMethod::Buckley)`.', 'Consistency is tested on the matrix of modal values (m) with the usual CR test; CR > 0.1 throws `InconsistentPairwise` unless `->allowInconsistent()`.', '**Chang\'s method can assign weight 0** to a dominated criterion, even for a perfectly consistent matrix (see the example below). Use Buckley if that is unacceptable.', 'Like `Ahp`, the `DecisionMatrix` cell values are ignored. For criteria weights only: `new FuzzyAhpPairwise($matrix)` in `->weightedBy()`.'],
            ],
            'matrix' => 'ahp',
            'code' => "new FuzzyAhp(\n    alternativePairwise: [\n        'C1' => [[1, 3, 5], [null, 1, 2], [null, null, 1]],     // price: A1 preferred\n        'C2' => [[1, 1/2, 1/4], [null, 1, 1/2], [null, null, 1]], // quality: A3 preferred\n    ],\n    criteriaPairwise: [[1, 3], [null, 1]],                      // C1 is 3x as important as C2\n)",
            'run' => "(%s)->roundEachStep(4)->evaluate(\$matrix)",
        ],
        'fuzzy-topsis' => [
            'name' => 'Fuzzy TOPSIS',
            'title' => ['id' => 'Fuzzy TOPSIS', 'en' => 'Fuzzy TOPSIS'],
            'summary' => [
                'id' => 'TOPSIS dengan penilaian linguistik ("Tinggi", "Sangat Tinggi") yang dipetakan ke bilangan fuzzy segitiga, mengikuti Chen (2000).',
                'en' => 'TOPSIS with linguistic ratings ("High", "Very High") mapped to triangular fuzzy numbers, following Chen (2000).',
            ],
            'formula' => "benefit: r_ij = (l, m, u) / c_j*,   c_j* = max_i u_ij\ncost:    r_ij = (a_j⁻/u, a_j⁻/m, a_j⁻/l),   a_j⁻ = min_i l_ij\nv_ij = r_ij ⊗ w_j,   FPIS = (1,1,1),   FNIS = (0,0,0)\nd(x, y) = √(⅓ [(x_l − y_l)² + (x_m − y_m)² + (x_u − y_u)²])\nd_i* = Σ_j d(v_ij, (1,1,1)),   d_i⁻ = Σ_j d(v_ij, (0,0,0)),   CC_i = d_i⁻ / (d_i* + d_i⁻)",
            'ref' => 'Chen, C.-T. (2000). Extensions of the TOPSIS for group decision-making under fuzzy environment. Fuzzy Sets and Systems, 114(1).',
            'notes' => [
                'id' => ['Sel berisi istilah linguistik (skala bawaan `LinguisticScale::ratings()`: Sangat Rendah … Sangat Tinggi → (1,1,3) … (7,9,9)) atau angka, yang menjadi bilangan fuzzy tegas. Skala sendiri: `new LinguisticScale([\'Buruk\' => new TriangularFuzzyNumber(1, 2, 3), ...])`.', 'Bobot kriteria: istilah/bilangan fuzzy lewat argumen `criteriaWeights` (skala bawaan `LinguisticScale::importance()` pada [0, 1]), atau bobot tegas dari alur biasa (bobot pada kriteria, `->weightedBy()` seperti `FuzzyAhpPairwise`).', 'Label istilah mengikuti bahasa: `Patih::locale()` (bawaan Indonesia) atau `LinguisticScale::ratings(\'en\')`.', 'Kriteria *cost* membutuhkan batas bawah positif (skala bawaan memenuhinya); jika tidak, dilempar `InvalidMatrix`. `Scale` pada kriteria diabaikan.', 'Satu pengambil keputusan; rata-ratakan penilaian beberapa ahli terlebih dahulu. Ideal positif/negatif adalah (1,1,1)/(0,0,0) seperti pada Chen; versi yang mengambil ideal dari data memberi hasil berbeda.'],
                'en' => ['Cells hold linguistic terms (default scale `LinguisticScale::ratings()`: Very Low … Very High → (1,1,3) … (7,9,9)) or numbers, which become crisp fuzzy numbers. Your own scale: `new LinguisticScale([\'Poor\' => new TriangularFuzzyNumber(1, 2, 3), ...])`.', 'Criteria weights: terms or fuzzy numbers through the `criteriaWeights` argument (default scale `LinguisticScale::importance()` on [0, 1]), or crisp weights from the usual pipeline (weights on the criteria, `->weightedBy()` such as `FuzzyAhpPairwise`).', 'Term labels follow the language: `Patih::locale()` (default Indonesian) or `LinguisticScale::ratings(\'en\')`.', '*Cost* criteria need positive lower bounds (the default scale has them); otherwise `InvalidMatrix` is thrown. A criterion\'s `Scale` is ignored.', 'One decision maker; average several experts\' ratings beforehand. The ideals are (1,1,1)/(0,0,0) as in Chen; variants that take the ideals from the data give different results.'],
            ],
            'matrix' => 'linguistic',
            'code' => [
                'id' => "new FuzzyTopsis(criteriaWeights: ['C1' => 'Tinggi', 'C2' => 'Sangat Tinggi', 'C3' => 'Sedang'])",
                'en' => "new FuzzyTopsis(\n    LinguisticScale::ratings('en'),\n    ['C1' => 'High', 'C2' => 'Very High', 'C3' => 'Medium'],\n    LinguisticScale::importance('en'),\n)",
            ],
            'run' => "(%s)->roundEachStep(4)->evaluate(\$matrix)",
        ],
    ],

    'weightings' => [
        'direct' => ['name' => 'Direct', 'formula' => 'w_j = w_j / Σ w', 'ref' => '',
            'text' => ['id' => 'Bobot yang diberikan pada kriteria (desimal, persen, atau skala 1–5) dinormalisasi otomatis sehingga berjumlah 1. Hanya bobot negatif atau semuanya nol yang ditolak.', 'en' => 'Weights given on the criteria (decimals, percentages or 1–5 importance) are auto-normalized to sum 1. Only negative or all-zero weights are rejected.']],
        'roc' => ['name' => 'Roc', 'formula' => 'w_i = (1/n) Σ_{k=i..n} 1/k', 'ref' => 'Barron, F.H. & Barrett, B.E. (1996). Decision quality using ranked attribute weights. Management Science, 42(11).',
            'text' => ['id' => 'Rank Order Centroid: bobot dari urutan kepentingan kriteria. `new Roc([\'C2\', \'C1\', \'C3\'])` (paling penting dulu).', 'en' => 'Rank Order Centroid: weights from the criteria\'s order of importance. `new Roc([\'C2\', \'C1\', \'C3\'])` (most important first).']],
        'ranksum' => ['name' => 'RankSum', 'formula' => 'w_i = 2(n + 1 − i) / (n(n + 1))', 'ref' => 'Stillwell, W.G., Seaver, D.A. & Edwards, W. (1981). A comparison of weight approximation techniques in multiattribute utility decision making. Organizational Behavior and Human Performance, 28(1).',
            'text' => ['id' => 'Rank Sum: seperti ROC, bobot dari urutan kepentingan. `new RankSum([...])`.', 'en' => 'Rank Sum: like ROC, weights from the order of importance. `new RankSum([...])`.']],
        'ahp' => ['name' => 'AhpPairwise', 'formula' => 'see the AHP page', 'ref' => 'Saaty, T.L. (1980). The Analytic Hierarchy Process. McGraw-Hill.',
            'text' => ['id' => 'Bobot dari matriks perbandingan berpasangan antar kriteria, lengkap dengan uji konsistensi. `new AhpPairwise($matriks, AhpMethod::ColumnMean)`.', 'en' => 'Weights from a pairwise comparison matrix of the criteria, with the consistency check. `new AhpPairwise($matrix, AhpMethod::ColumnMean)`.']],
        'fuzzyahp' => ['name' => 'FuzzyAhpPairwise', 'formula' => 'see the Fuzzy AHP page', 'ref' => 'Chang, D.-Y. (1996). Applications of the extent analysis method on fuzzy AHP. European Journal of Operational Research, 95(3).',
            'text' => ['id' => 'Bobot dari matriks perbandingan berpasangan fuzzy (Chang atau Buckley); bobot fuzzy didefuzzifikasi dan dinormalisasi menjadi bobot tegas, sehingga dapat dipasangkan dengan metode apa pun. `new FuzzyAhpPairwise($matriks, FuzzyAhpMethod::Buckley)`.', 'en' => 'Weights from a fuzzy pairwise comparison matrix (Chang or Buckley); the fuzzy weights are defuzzified and normalized into crisp weights, so they pair with any method. `new FuzzyAhpPairwise($matrix, FuzzyAhpMethod::Buckley)`.']],
        'entropy' => ['name' => 'Entropy', 'formula' => "p_ij = x_ij / Σ_i x_ij\ne_j = −(1/ln m) Σ_i p_ij ln p_ij\nd_j = 1 − e_j,   w_j = d_j / Σ d", 'ref' => 'Zeleny, M. (1982). Multiple Criteria Decision Making. McGraw-Hill (after Shannon, 1948).',
            'text' => ['id' => 'Bobot objektif dari data: kriteria yang nilainya lebih bervariasi mendapat bobot lebih besar. Butuh minimal 2 alternatif dan nilai tidak negatif; jenis kriteria tidak berpengaruh.', 'en' => 'Objective weights from the data: criteria whose values vary more get more weight. Needs at least 2 alternatives and non-negative values; the criterion type is irrelevant.']],
        'critic' => ['name' => 'Critic', 'formula' => "min-max normalize (benefit/cost)\nC_j = σ_j · Σ_k (1 − r_jk)     (sample σ, Pearson r)\nw_j = C_j / Σ C", 'ref' => 'Diakoulaki, D., Mavrotas, G. & Papayannakis, L. (1995). Determining objective weights in multiple criteria problems: the CRITIC method. Computers & Operations Research, 22(7).',
            'text' => ['id' => 'Bobot objektif dari variasi nilai dan korelasi antar kriteria. Butuh minimal 2 alternatif dan tiap kriteria minimal 2 nilai berbeda.', 'en' => 'Objective weights from the variation of the values and the correlation between criteria. Needs at least 2 alternatives and at least 2 distinct values per criterion.']],
    ],
];
