/** Pure body-composition helpers (no imports, unit-testable with `node --test`). */

export const HEALTHY_BMI = [18.5, 24.9];

export const bmi = (weightKg, heightCm) => {
    const m = heightCm / 100;
    return m > 0 ? Math.round((weightKg / (m * m)) * 10) / 10 : 0;
};

const weightAtBmi = (value, heightCm) => value * (heightCm / 100) ** 2;
const half = (kg) => Math.round(kg * 2) / 2;

/** Healthy weight range (kg) for a height, from BMI 18.5–24.9. */
export const healthyRange = (heightCm) => HEALTHY_BMI.map((b) => half(weightAtBmi(b, heightCm)));

/**
 * Suggested target weight (kg, 0.5 steps): outside the healthy BMI range, move to its nearest edge
 * (underweight aims a bit inside, at BMI 20). Inside it, follow the goal: lose fat −5 %, build
 * muscle +3 %, otherwise maintain — always clamped to the healthy range.
 */
export function suggestTargetWeight({ heightCm, weightKg, goal }) {
    const [low, high] = healthyRange(heightCm);
    const current = bmi(weightKg, heightCm);
    if (current < HEALTHY_BMI[0]) return half(weightAtBmi(20, heightCm));
    if (current > HEALTHY_BMI[1]) return high;
    const wanted = goal === 'lose_fat' ? weightKg * 0.95 : goal === 'build_muscle' ? weightKg * 1.03 : weightKg;
    return half(Math.min(high, Math.max(low, wanted)));
}
