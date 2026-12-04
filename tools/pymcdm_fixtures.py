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

print(json.dumps(out, indent=2))
