/* Barbell math in display units (kg or lbs). Pure, so tests/js/plates.test.js can cover it. */

export const PLATES = { kg: [25, 20, 15, 10, 5, 2.5, 1.25], lbs: [45, 35, 25, 10, 5, 2.5] };
export const BARS = { kg: [20, 15, 10, 0], lbs: [45, 35, 25, 0] };
const STEP = { kg: 2.5, lbs: 5 };

/**
 * Plates for ONE side of the bar. Greedy is exact here: every plate is a multiple of the smallest one.
 * `rest` is the part of the total that cannot be loaded with these plates.
 */
export function platesFor(total, bar, unit = 'kg') {
    let side = (Number(total) - bar) / 2;
    const plates = [];
    if (!(side > 0)) return { plates, rest: 0 };
    for (const p of PLATES[unit] ?? PLATES.kg) {
        while (side >= p - 1e-9) {
            plates.push(p);
            side -= p;
        }
    }
    return { plates, rest: Math.round(side * 2 * 100) / 100 };
}

/** Warm-up ramp toward a working weight: 40% × 10, 60% × 5, 80% × 3, rounded to the smallest jump, never below the bar. */
export function warmupSets(work, unit = 'kg', bar = 0) {
    const step = STEP[unit] ?? STEP.kg;
    const sets = [];
    for (const [pct, reps] of [[0.4, 10], [0.6, 5], [0.8, 3]]) {
        const weight = Math.max(bar, Math.round((work * pct) / step) * step);
        if (weight <= 0 || weight >= work || sets.some((s) => s.weight === weight)) continue;
        sets.push({ weight, reps });
    }
    return sets;
}
