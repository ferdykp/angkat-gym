import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.window = { Angkat: { user: 1, i18n: {} } };
const { default: onboarding, STEPS } = await import('../../resources/js/components/onboarding.js');

test('onboarding has 11 steps ending in summary', () => {
    assert.equal(STEPS.length, 11);
    assert.equal(STEPS.at(-1), 'summary');
});

test('picked days set the weekly frequency, capped at 6', () => {
    const o = onboarding();
    o.a.training_days = [];
    for (const d of [1, 2, 3, 4, 5, 6, 0]) o.toggleDay(d);
    assert.deepEqual(o.a.training_days, [1, 2, 3, 4, 5, 6]);
    assert.equal(o.a.days_per_week, 6);
    o.toggleDay(3);
    assert.equal(o.a.days_per_week, 5);
});

test('steppers clamp to valid ranges', () => {
    const o = onboarding();
    o.a.weight_kg = 35;
    o.bump('weight_kg', -1);
    assert.equal(o.a.weight_kg, 35);
    o.setWeight('weight_kg', '80.3');
    assert.equal(o.a.weight_kg, 80.5);
    o.setHeight('300');
    assert.equal(o.a.height_cm, 220);
});
