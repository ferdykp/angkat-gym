/** Pure helpers for the workout session state (no DOM, no IndexedDB), so they can be unit-tested with `node --test`. */

/** Server-side limits from SyncWorkoutRequest; typos are clamped instead of making the whole sync fail. */
export const LIMITS = { weight_kg: 2000, reps: 1000, duration_seconds: 86400 };

export const clampField = (field, value) => (value === null || value === undefined ? null : Math.min(LIMITS[field] ?? Infinity, Math.max(0, value)));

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
        sets: e.sets.map(({ set_type, weight_kg, reps, duration_seconds, is_completed, completed_at }) => ({
            set_type, weight_kg, reps, duration_seconds, is_completed, completed_at: completed_at ?? null,
        })),
    })),
});
