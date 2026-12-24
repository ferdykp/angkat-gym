/*
 * Live kcal estimate for the running session; same rules as App\Services\EnergyCalculator::workoutKcal
 * (the server value, fixed at finish, is the one that is stored).
 */
export const MET = { light: 3.5, moderate: 5.0, vigorous: 6.0, cardio: 7.0 };

/** @param {Array<{set_type: string, is_completed: boolean, distance_m?: number|null, duration_seconds?: number|null}>} sets */
export function workoutKcal(sets, seconds, kg) {
    if (!(seconds > 0) || !(kg > 0)) return 0;
    const done = sets.filter((s) => s.is_completed);
    const cardio = Math.min(seconds, done.filter((s) => s.distance_m > 0).reduce((sum, s) => sum + (s.duration_seconds || 0), 0));
    const strength = seconds - cardio;
    const working = done.filter((s) => s.set_type !== 'warmup' && !(s.distance_m > 0)).length;
    const density = strength > 0 ? working / (strength / 60) : 0;
    const met = density >= 0.3 ? MET.vigorous : density >= 0.15 ? MET.moderate : MET.light;
    return Math.round((kg * (met * strength + MET.cardio * cardio)) / 3600);
}
