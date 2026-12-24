import assert from 'node:assert/strict';
import { test } from 'node:test';
import { clampField, elapsedSeconds, toPayload } from '../../resources/js/lib/state.js';

test('elapsed never goes negative when now lags behind resumed_at', () => {
    assert.equal(elapsedSeconds({ base_seconds: 0, resumed_at: 10_000 }, 9_500), 0);
    assert.equal(elapsedSeconds({ base_seconds: 60, resumed_at: 10_000 }, 12_000), 62);
    assert.equal(elapsedSeconds({ base_seconds: 90, resumed_at: null }, 99_999), 90);
});

test('typos are clamped to server limits instead of failing the sync', () => {
    assert.equal(clampField('weight_kg', 20000), 2000);
    assert.equal(clampField('reps', -3), 0);
    assert.equal(clampField('duration_seconds', 100000), 86400);
    assert.equal(clampField('reps', null), null);
});

test('payload carries only server fields and floors the timer', () => {
    const payload = toPayload({
        name: 'Push', status: 'finished', started_at: 'x', elapsed_seconds: 61.9, base_seconds: 1, resumed_at: 5, rest_end: 9,
        exercises: [{ key: 'k', exercise: {}, previous: [], exercise_id: 3, rest_seconds: 90, note: '', sets: [{ set_type: 'normal', weight_kg: 50, reps: 8, duration_seconds: null, is_completed: true }] }],
    });
    assert.equal(payload.elapsed_seconds, 61);
    assert.equal(payload.routine_id, null);
    assert.equal(payload.exercises[0].note, null);
    assert.deepEqual(Object.keys(payload.exercises[0]), ['exercise_id', 'rest_seconds', 'note', 'superset_group', 'progression', 'sets']);
    assert.equal(payload.exercises[0].sets[0].completed_at, null);
});

import { bmi, healthyRange, suggestTargetWeight } from '../../resources/js/lib/body.js';

test('BMI and healthy range follow weight / height²', () => {
    assert.equal(bmi(70, 175), 22.9);
    assert.deepEqual(healthyRange(175), [56.5, 76.5]);
});

test('target weight suggestion moves toward the healthy BMI range and respects the goal', () => {
    assert.equal(suggestTargetWeight({ heightCm: 175, weightKg: 95, goal: 'build_muscle' }), 76.5); // BMI 31 -> upper edge
    assert.equal(suggestTargetWeight({ heightCm: 175, weightKg: 50, goal: 'lose_fat' }), 61.5); // BMI 16.3 -> BMI 20
    assert.equal(suggestTargetWeight({ heightCm: 175, weightKg: 70, goal: 'lose_fat' }), 66.5); // -5 %
    assert.equal(suggestTargetWeight({ heightCm: 175, weightKg: 70, goal: 'build_muscle' }), 72); // +3 %
    assert.equal(suggestTargetWeight({ heightCm: 175, weightKg: 70, goal: 'stay_fit' }), 70);
    assert.equal(suggestTargetWeight({ heightCm: 175, weightKg: 58, goal: 'lose_fat' }), 56.5); // clamped to low edge
});

import { durationFromInput } from '../../resources/js/lib/state.js';

test('duration inputs: min + sec keep the other part; cardio takes decimal minutes', () => {
    assert.equal(durationFromInput(null, 'min', '15'), 900);
    assert.equal(durationFromInput(900, 'sec', '30'), 930);
    assert.equal(durationFromInput(930, 'min', '2'), 150);
    assert.equal(durationFromInput(90, 'sec', ''), 60);
    assert.equal(durationFromInput(30, 'sec', ''), null);
    assert.equal(durationFromInput(null, 'cardio', '15.5'), 930);
    assert.equal(durationFromInput(null, 'min', '9999'), 86400);
});

test('assisted bodyweight weight may go negative only when allowed', () => {
    assert.equal(clampField('weight_kg', -20), 0);
    assert.equal(clampField('weight_kg', -20, -500), -20);
    assert.equal(clampField('weight_kg', -900, -500), -500);
});

test('payload carries distance', () => {
    const payload = toPayload({ name: 'Run', status: 'active', started_at: 'x', exercises: [{ exercise_id: 1, sets: [{ duration_seconds: 1800, distance_m: 5000, is_completed: true }] }] });
    assert.equal(payload.exercises[0].sets[0].distance_m, 5000);
});
