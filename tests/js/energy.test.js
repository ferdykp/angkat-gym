import assert from 'node:assert/strict';
import { test } from 'node:test';
import { workoutKcal } from '../../resources/js/lib/energy.js';

const sets = (n, extra = {}) => Array.from({ length: n }, () => ({ set_type: 'normal', is_completed: true, ...extra }));

// Same cases as tests/Feature/EnergyTest.php, so the live estimate matches the stored value.
test('MET follows work density, cardio counts its own time', () => {
    assert.equal(workoutKcal(sets(20), 3600, 80), 480);
    assert.equal(workoutKcal(sets(10), 3600, 80), 400);
    assert.equal(workoutKcal([...sets(1), ...sets(2, { set_type: 'warmup' })], 3600, 80), 280);
    assert.equal(workoutKcal([...sets(1, { distance_m: 5000, duration_seconds: 1200 }), ...sets(4)], 1800, 80), 267);
});

test('unchecked sets, no time or no weight give nothing extra', () => {
    assert.equal(workoutKcal(sets(20, { is_completed: false }), 3600, 80), 280); // light: nothing done yet
    assert.equal(workoutKcal(sets(5), 0, 80), 0);
    assert.equal(workoutKcal(sets(5), 600, 0), 0);
});
