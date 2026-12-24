/** Pure helpers for the workout session state (no DOM, no IndexedDB), so they can be unit-tested with `node --test`. */

/** Server-side limits from SyncWorkoutRequest; typos are clamped instead of making the whole sync fail. */
export const LIMITS = { weight_kg: 2000, reps: 1000, duration_seconds: 86400, distance_m: 1000000 };

/** Deepest assistance (negative weight) a bodyweight set may log. */
export const ASSIST_KG = 500;

/** `min` is 0 except for assisted bodyweight weight (-ASSIST_KG). */
export const clampField = (field, value, min = 0) => (value === null || value === undefined ? null : Math.min(LIMITS[field] ?? Infinity, Math.max(min, value)));

/**
 * New duration in seconds after one duration input changed.
 * part: 'min' / 'sec' (whole minutes + seconds inputs, the other part is kept) or 'cardio' (decimal minutes).
 */
export const durationFromInput = (current, part, raw) => {
    const v = raw === '' ? 0 : Math.max(0, Number(raw) || 0);
    const cur = current ?? 0;
    const total = part === 'cardio' ? Math.round(v * 60) : part === 'min' ? Math.round(v) * 60 + (cur % 60) : Math.floor(cur / 60) * 60 + Math.round(v);
    return clampField('duration_seconds', total || null);
};

/** Seconds on the session timer. `now` can lag behind resumed_at right after a restart, so never negative. */
export const elapsedSeconds = (s, now) => Math.max(0, (s.base_seconds ?? 0) + (s.resumed_at ? (now - s.resumed_at) / 1000 : 0));

/** Client state -> PUT /workouts/{uuid}/sync payload. */
export const toPayload = (s) => ({
    name: s.name,
    routine_id: s.routine_id ?? null,
    status: s.status,
    started_at: s.started_at,
    finished_at: s.finished_at ?? null,
    elapsed_seconds: Math.floor(s.elapsed_seconds ?? 0),
    exercises: s.exercises.map((e) => ({
        exercise_id: e.exercise_id,
        rest_seconds: e.rest_seconds,
        note: e.note || null,
        superset_group: e.superset_group ?? null,
        progression: e.progression ?? null,
        sets: e.sets.map(({ set_type, weight_kg, reps, duration_seconds, distance_m, is_completed, completed_at }) => ({
            set_type, weight_kg, reps, duration_seconds, distance_m: distance_m ?? null, is_completed, completed_at: completed_at ?? null,
        })),
    })),
});
