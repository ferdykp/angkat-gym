import assert from 'node:assert/strict';
import { test } from 'node:test';
import { platesFor, warmupSets } from '../../resources/js/lib/plates.js';

test('plates per side for common kg and lbs loads', () => {
    assert.deepEqual(platesFor(100, 20, 'kg'), { plates: [25, 15], rest: 0 });
    assert.deepEqual(platesFor(62.5, 20, 'kg'), { plates: [20, 1.25], rest: 0 });
    assert.deepEqual(platesFor(225, 45, 'lbs'), { plates: [45, 45], rest: 0 });
});

test('bar only, below the bar, and loads that cannot be made', () => {
    assert.deepEqual(platesFor(20, 20, 'kg'), { plates: [], rest: 0 });
    assert.deepEqual(platesFor(15, 20, 'kg'), { plates: [], rest: 0 });
    assert.deepEqual(platesFor(21, 20, 'kg'), { plates: [], rest: 1 });
});

test('warm-up ramp rounds, respects the bar and skips duplicates', () => {
    assert.deepEqual(warmupSets(100, 'kg', 20), [{ weight: 40, reps: 10 }, { weight: 60, reps: 5 }, { weight: 80, reps: 3 }]);
    assert.deepEqual(warmupSets(30, 'kg', 20), [{ weight: 20, reps: 10 }, { weight: 25, reps: 3 }]);
    assert.deepEqual(warmupSets(20, 'kg', 20), []);
    assert.deepEqual(warmupSets(225, 'lbs', 45), [{ weight: 90, reps: 10 }, { weight: 135, reps: 5 }, { weight: 180, reps: 3 }]);
});
