#!/usr/bin/env python3
"""Dev-only: regenerate tests/Fixtures/pymcdm.json (committed, so contributors do not need Python).

    pip install pymcdm numpy
    python tools/pymcdm_fixtures.py > tests/Fixtures/pymcdm.json

Normalizers and benefit-only TOPSIS come from pymcdm itself. Mixed benefit/cost TOPSIS and Weighted
Product use a plain numpy reference of the classic Kusumadewi et al. (2006) formulas, because pymcdm's
WPM/TOPSIS treat cost criteria differently (normalise-then-invert) from the textbook variants Patih defaults to.
"""
import json
import warnings

import numpy as np
from pymcdm import normalizations as nz
from pymcdm.methods import TOPSIS

warnings.simplefilter("ignore")

matrix = np.array(
    [[250.0, 16.0, 12.0, 5.0], [200.0, 16.0, 8.0, 3.0], [300.0, 32.0, 16.0, 4.0],
     [275.0, 32.0, 8.0, 4.0], [225.0, 16.0, 16.0, 2.0]]
)
weights = np.array([0.25, 0.25, 0.25, 0.25]) * 0 + np.array([0.4, 0.3, 0.2, 0.1])
types = np.array([-1, 1, 1, 1])  # 1 = benefit, -1 = cost


def per_column(fn, costs):
    return np.column_stack([fn(matrix[:, j], cost=bool(costs[j])) for j in range(matrix.shape[1])])


benefit_only = np.zeros(matrix.shape[1], dtype=bool)
cost_mask = types == -1

out = {
    "matrix": matrix.tolist(),
    "weights": weights.tolist(),
    "types": types.tolist(),
    "normalizations": {
        "linear": per_column(nz.linear_normalization, cost_mask).tolist(),
        "minmax": per_column(nz.minmax_normalization, cost_mask).tolist(),
        "max": per_column(nz.max_normalization, cost_mask).tolist(),
        "sum": per_column(nz.sum_normalization, cost_mask).tolist(),
        # Patih's Vector does not invert cost columns (TOPSIS swaps ideals instead)
        "vector": per_column(nz.vector_normalization, benefit_only).tolist(),
    },
}
out["saw_scores"] = (per_column(nz.linear_normalization, cost_mask) @ weights).tolist()
out["topsis_benefit_only"] = TOPSIS(normalization_function=nz.vector_normalization)(
    matrix, weights, np.ones(matrix.shape[1])
).tolist()

# reference TOPSIS (cost handled by swapping ideals) and WP (negative exponent for cost)
r = matrix / np.sqrt((matrix ** 2).sum(axis=0))
y = r * weights
ideal_pos = np.where(cost_mask, y.min(axis=0), y.max(axis=0))
ideal_neg = np.where(cost_mask, y.max(axis=0), y.min(axis=0))
d_pos = np.sqrt(((y - ideal_pos) ** 2).sum(axis=1))
d_neg = np.sqrt(((y - ideal_neg) ** 2).sum(axis=1))
out["topsis_mixed"] = (d_neg / (d_pos + d_neg)).tolist()

exponents = np.where(cost_mask, -weights, weights)
s = np.prod(matrix ** exponents, axis=1)
out["wp_s"] = s.tolist()
out["wp_v"] = (s / s.sum()).tolist()

# ---------------------------------------------------------------- 0.2: second, non-degenerate matrix
from pymcdm.methods import MOORA, PROMETHEE_II, VIKOR
from pymcdm.weights import critic_weights, entropy_weights

rng = np.random.default_rng(42)
m2 = np.round(rng.uniform(10, 100, size=(6, 4)), 2)
w2 = np.array([0.35, 0.25, 0.25, 0.15])
t2 = np.array([1, -1, 1, -1])
cost2 = t2 == -1
n2 = m2.shape[0]
set2 = {"matrix": m2.tolist(), "weights": w2.tolist(), "types": t2.tolist()}

# MOORA ratio system (pymcdm == textbook, asserted)
r2 = m2 / np.sqrt((m2 ** 2).sum(axis=0))
moora = ((r2 * w2) * np.where(cost2, -1, 1)).sum(axis=1)
assert np.allclose(moora, MOORA()(m2, w2, t2))
set2["moora"] = moora.tolist()

# VIKOR v=0.5 and v=0.25
f_best = np.where(cost2, m2.min(axis=0), m2.max(axis=0))
f_worst = np.where(cost2, m2.max(axis=0), m2.min(axis=0))
reg = (f_best - m2) / (f_best - f_worst)
s_ = (w2 * reg).sum(axis=1)
r_ = (w2 * reg).max(axis=1)


def vikor_q(v):
    return v * (s_ - s_.min()) / (s_.max() - s_.min()) + (1 - v) * (r_ - r_.min()) / (r_.max() - r_.min())


assert np.allclose(vikor_q(0.5), VIKOR(v=0.5)(m2, w2, t2))
assert np.allclose(vikor_q(0.25), VIKOR(v=0.25)(m2, w2, t2))
set2["vikor"] = {"s": s_.tolist(), "r": r_.tolist(), "q_0_5": vikor_q(0.5).tolist(), "q_0_25": vikor_q(0.25).tolist()}


# PROMETHEE II with every preference function (pymcdm == textbook, asserted)
def pref(name, d, p=None, q=None):
    if name == "usual":
        return (d > 0) * 1.0
    if name == "ushape":
        return (d > q) * 1.0
    if name == "vshape":
        return np.clip(d / p, 0, 1)
    if name == "level":
        return np.where(d <= q, 0.0, np.where(d <= p, 0.5, 1.0))
    if name == "linear":
        return np.clip((d - q) / (p - q), 0, 1)
    if name == "gaussian":
        return np.where(d <= 0, 0.0, 1 - np.exp(-(d ** 2) / (2 * q ** 2)))


def promethee(name, p=None, q=None):
    pi = np.zeros((n2, n2))
    for a in range(n2):
        for b in range(n2):
            d = np.where(cost2, m2[b] - m2[a], m2[a] - m2[b])
            pi[a, b] = sum(w2[j] * pref(name, d[j], None if p is None else p[j], None if q is None else q[j]) for j in range(4))
    return (pi.sum(axis=1) - pi.sum(axis=0)) / (n2 - 1)


P = np.array([40.0, 40.0, 40.0, 40.0])
Q = np.array([5.0, 5.0, 5.0, 5.0])
S = np.array([20.0, 20.0, 20.0, 20.0])
prom = {
    "usual": (promethee("usual"), PROMETHEE_II("usual")(m2, w2, t2)),
    "ushape": (promethee("ushape", q=Q), PROMETHEE_II("ushape", q=Q)(m2, w2, t2)),
    "vshape": (promethee("vshape", p=P), PROMETHEE_II("vshape", p=P)(m2, w2, t2)),
    "level": (promethee("level", p=P, q=Q), PROMETHEE_II("level", p=P, q=Q)(m2, w2, t2)),
    "linear": (promethee("linear", p=P, q=Q), PROMETHEE_II("vshape_2", p=P, q=Q)(m2, w2, t2)),
    # pymcdm has no Gaussian preference function: numpy reference only
    "gaussian": (promethee("gaussian", q=S),) * 2,
}
for name, (mine, theirs) in prom.items():
    assert np.allclose(mine, theirs), name
set2["promethee"] = {name: mine.tolist() for name, (mine, _) in prom.items()}
set2["promethee_params"] = {"p": P.tolist(), "q": Q.tolist(), "gaussian_s": S.tolist()}

# Entropy (pymcdm == textbook, asserted)
pr = m2 / m2.sum(axis=0)
ent = -(pr * np.log(pr)).sum(axis=0) / np.log(n2)
div = 1 - ent
assert np.allclose(div / div.sum(), entropy_weights(m2))
set2["entropy"] = (div / div.sum()).tolist()


# CRITIC: typed reference (min-max honours cost); pymcdm ignores types, so it is compared on all-benefit data
def critic(matrix, cost):
    nm = np.column_stack([nz.minmax_normalization(matrix[:, j], cost=bool(cost[j])) for j in range(matrix.shape[1])])
    c = (nm.std(axis=0, ddof=1) * (1 - np.corrcoef(nm.T)).sum(axis=0))
    return c / c.sum()


assert np.allclose(critic(m2, np.zeros(4, dtype=bool)), critic_weights(m2))
set2["critic_benefit_only"] = critic(m2, np.zeros(4, dtype=bool)).tolist()
set2["critic_mixed"] = critic(m2, cost2).tolist()

# ELECTRE I (numpy reference; pymcdm has no ELECTRE). Vector normalisation, weighted matrix,
# concordance = sum of weights, discordance = max weighted gap in discordant criteria / max weighted gap overall,
# thresholds = mean of off-diagonal entries.
v2 = r2 * w2
c_idx = np.zeros((n2, n2))
d_idx = np.zeros((n2, n2))
for k in range(n2):
    for l in range(n2):
        if k == l:
            continue
        concordant = np.where(cost2, v2[k] <= v2[l], v2[k] >= v2[l])
        c_idx[k, l] = w2[concordant].sum()
        gaps = np.abs(v2[k] - v2[l])
        disc = ~concordant
        d_idx[k, l] = gaps[disc].max() / gaps.max() if disc.any() else 0.0
off = ~np.eye(n2, dtype=bool)
c_bar, d_bar = c_idx[off].mean(), d_idx[off].mean()
# 1e-12 tolerance: thresholds are float means, and values sitting exactly on them must not flip with summation order
EPS = 1e-12
f_mat = (c_idx >= c_bar - EPS) & off
g_mat = (d_idx <= d_bar + EPS) & off
e_mat = f_mat & g_mat
kernel = [i for i in range(n2) if not e_mat[:, i].any()]
set2["electre"] = {
    "concordance": c_idx.tolist(), "discordance": d_idx.tolist(),
    "c_threshold": float(c_bar), "d_threshold": float(d_bar),
    "outranks": e_mat.astype(int).tolist(), "kernel": kernel,
}
out["set2"] = set2

# ---------------------------------------------------------------- 0.3: fuzzy AHP and fuzzy TOPSIS
SAATY = {1: (1, 1, 1), 2: (1, 2, 3), 3: (2, 3, 4), 4: (3, 4, 5), 5: (4, 5, 6), 6: (5, 6, 7), 7: (6, 7, 8), 8: (7, 8, 9), 9: (9, 9, 9)}


def fuzzify(x):
    if x >= 1:
        return np.array(SAATY[int(round(x))], dtype=float)
    return 1.0 / np.array(SAATY[int(round(1 / x))], dtype=float)[::-1]


def fuzzy_matrix(upper):
    n = len(upper)
    crisp = np.ones((n, n))
    for i in range(n):
        for j in range(i + 1, n):
            crisp[i, j] = upper[i][j]
            crisp[j, i] = 1.0 / upper[i][j]
    return crisp, np.array([[fuzzify(crisp[i, j]) for j in range(n)] for i in range(n)])


def chang(tfn):
    n = tfn.shape[0]
    rs = tfn.sum(axis=1)
    tot = rs.sum(axis=0)
    syn = rs * np.array([1 / tot[2], 1 / tot[1], 1 / tot[0]])

    def v(s2, s1):  # V(S2 >= S1)
        if s2[1] >= s1[1]:
            return 1.0
        if s1[0] >= s2[2]:
            return 0.0
        return (s1[0] - s2[2]) / ((s2[1] - s2[2]) - (s1[1] - s1[0]))

    d = np.array([min(v(syn[i], syn[k]) for k in range(n) if k != i) for i in range(n)]) if n > 1 else np.ones(1)
    return syn, d, d / d.sum()


def buckley(tfn):
    n = tfn.shape[0]
    r = np.prod(tfn, axis=1) ** (1.0 / n)
    tot = r.sum(axis=0)
    w = r * np.array([1 / tot[2], 1 / tot[1], 1 / tot[0]])
    crisp = w.mean(axis=1)
    return r, w, crisp / crisp.sum()


def consistency(crisp):
    n = crisp.shape[0]
    cs = crisp.sum(axis=0)
    w = (crisp / cs).mean(axis=1)
    lam = float((cs * w).sum())
    ci = (lam - n) / (n - 1)
    ri = {3: 0.58, 4: 0.90, 5: 1.12}.get(n, 0.0)
    return lam, ci, (ci / ri if ri else 0.0)


from pyDecision.algorithm import fuzzy_ahp_method

upper = [[1, 3, 5, 7], [None, 1, 3, 5], [None, None, 1, 3], [None, None, None, 1]]
crisp, tfn = fuzzy_matrix(upper)
syn, d_prime, chang_w = chang(tfn)
r_geo, fuzzy_w, buckley_w = buckley(tfn)
# Buckley vs the independent pyDecision implementation
_, _, py_w, _ = fuzzy_ahp_method([[tuple(c) for c in row] for row in tfn])
assert np.allclose(buckley_w, py_w), (buckley_w, py_w)
lam, ci, cr = consistency(crisp)

# perfectly consistent (CR = 0), yet Chang's method gives the third criterion weight 0
zero_upper = [[1, 2, 4], [None, 1, 2], [None, None, 1]]
_, zero_tfn = fuzzy_matrix(zero_upper)
_, zero_d, zero_w = chang(zero_tfn)

two_upper = [[1, 2], [None, 1]]
_, two_tfn = fuzzy_matrix(two_upper)

out["set3"] = {
    "ahp_upper": upper,
    "ahp_chang": chang_w.tolist(), "ahp_chang_d": d_prime.tolist(), "ahp_chang_synthetic": syn.tolist(),
    "ahp_buckley": buckley_w.tolist(), "ahp_buckley_geometric": r_geo.tolist(), "ahp_buckley_fuzzy": fuzzy_w.tolist(),
    "ahp_modal_consistency": {"lambda_max": lam, "ci": ci, "cr": cr},
    "ahp_zero_upper": zero_upper, "ahp_zero_chang": zero_w.tolist(), "ahp_zero_d": zero_d.tolist(),
    "ahp_two_upper": two_upper, "ahp_two_chang": chang(two_tfn)[2].tolist(), "ahp_two_buckley": buckley(two_tfn)[2].tolist(),
}

RATINGS = {"Very Low": (1, 1, 3), "Low": (1, 3, 5), "Medium": (3, 5, 7), "High": (5, 7, 9), "Very High": (7, 9, 9)}
IMPORTANCE = {"Very Low": (0, 0, .25), "Low": (0, .25, .5), "Medium": (.25, .5, .75), "High": (.5, .75, 1), "Very High": (.75, 1, 1)}
labels = list(RATINGS)
terms = [[labels[k] for k in row] for row in np.random.default_rng(7).integers(0, 5, size=(5, 4))]
weight_terms = ["Very High", "High", "Medium", "Low"]
ftypes = ["cost", "benefit", "benefit", "benefit"]


def chen(rating_tfn, weight_tfn, types):
    m, k = rating_tfn.shape[:2]
    v = np.zeros_like(rating_tfn)
    for j in range(k):
        col = rating_tfn[:, j]
        if types[j] == "benefit":
            r = col / col[:, 2].max()
        else:
            a_min = col[:, 0].min()
            r = np.stack([a_min / col[:, 2], a_min / col[:, 1], a_min / col[:, 0]], axis=1)
        v[:, j] = r * weight_tfn[j]
    d_star = np.sqrt(((v - 1.0) ** 2).sum(axis=2) / 3).sum(axis=1)
    d_minus = np.sqrt(((v - 0.0) ** 2).sum(axis=2) / 3).sum(axis=1)
    return d_star, d_minus, d_minus / (d_star + d_minus)


rating_tfn = np.array([[RATINGS[t] for t in row] for row in terms], dtype=float)
weight_tfn = np.array([IMPORTANCE[t] for t in weight_terms], dtype=float)
d_star, d_minus, cc = chen(rating_tfn, weight_tfn, ftypes)
# crisp-weight variant: weights are (w, w, w) with w = normalised centroid of the importance terms
cw = weight_tfn.mean(axis=1)
cw = cw / cw.sum()
crisp_w = np.stack([cw, cw, cw], axis=1)
_, _, cc_crisp = chen(rating_tfn, crisp_w, ftypes)

out["set3"]["topsis"] = {
    "terms": terms, "weight_terms": weight_terms, "types": ftypes,
    "cc": cc.tolist(), "d_star": d_star.tolist(), "d_minus": d_minus.tolist(), "cc_crisp_weights": cc_crisp.tolist(),
    "ratings_table": {k: list(v) for k, v in RATINGS.items()},
    "importance_table": {k: list(v) for k, v in IMPORTANCE.items()},
}

print(json.dumps(out, indent=2))
