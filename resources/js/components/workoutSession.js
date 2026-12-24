import { api, e1rm, E1RM_MAX_REPS, fmtClock, fmtNum, fromDisplay, fromDistance, toast, toDisplay, toDistance } from '../lib/api';
import { db, deleteSession, getSession, saveSession } from '../lib/db';
import { enqueue } from '../lib/sync';
import { ASSIST_KG, clampField, durationFromInput, elapsedSeconds, toPayload } from '../lib/state';
import { persist } from '../lib/workout';

const t = (key) => window.Angkat.i18n[key] ?? key;
const newKey = (id) => `e${id}-${Math.random().toString(36).slice(2, 8)}`;
const blankSet = (from = {}) => ({
    set_type: 'normal',
    weight_kg: from.weight_kg ?? null,
    reps: from.reps ?? null,
    duration_seconds: from.duration_seconds ?? null,
    distance_m: from.distance_m ?? null,
    is_completed: false,
    completed_at: null,
});

/**
 * The live workout. All state lives here and in IndexedDB; every change is saved locally
 * and queued for the idempotent sync endpoint.
 */
export default ({ showGuide = false } = {}) => ({
    s: null, // session state
    missing: false,
    openKey: null,
    now: Date.now(),
    pauseMenu: false,
    menu: null, // exercise index with open ⋯ menu
    sheet: null, // 'note' | 'rest' | 'setType' | 'timer' | 'finish' | 'summary'
    setTarget: null, // {ei, si}
    ti: null, // exercise index targeted by note/rest/replace
    summary: null,
    guideStep: showGuide ? 0 : -1,
    finishing: false,
    _save: null,
    _wake: null,
    _audio: null,
    _beeped: false,
    _timerBeeped: false,

    async init() {
        const id = new URLSearchParams(location.search).get('id');
        let state = id && (await getSession(id));
        if (!state && id) {
            try {
                state = await api(`/api/workouts/${id}`);
                state.exercises = state.exercises.map((e) => ({ ...e, key: e.key ?? newKey(e.exercise_id) }));
                if (state.status === 'finished') return (location.href = `/workouts/${id}`);
            } catch {
                state = null;
            }
        }
        if (!state) return (this.missing = true);

        state.base_seconds ??= state.elapsed_seconds ?? 0;
        if (state.status !== 'active' || !state.resumed_at) {
            state.status = 'active';
            state.resumed_at = Date.now();
        }
        this.now = Date.now();
        this.s = state;
        this.openKey = this.firstIncomplete()?.key ?? this.s.exercises[0]?.key ?? null;
        this.save();

        setInterval(() => (this.now = Date.now()), 500);
        this.$watch('now', () => {
            this.tickRest();
            this.tickSetTimer();
        });
        this.wakeLock();
        document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && this.wakeLock());
        addEventListener('exercises-picked', (e) => this.onPicked(e.detail));
        // Unlock audio on first interaction (autoplay policy).
        addEventListener('pointerdown', () => this.audio(), { once: true });
    },

    // ---------- derived ----------
    get elapsed() {
        if (!this.s) return 0;
        return elapsedSeconds(this.s, this.now);
    },
    get clock() {
        return fmtClock(this.elapsed);
    },
    get unit() {
        return window.Angkat.unit;
    },
    get totals() {
        let volume = 0, sets = 0, done = 0;
        for (const e of this.s?.exercises ?? []) {
            for (const set of e.sets) {
                sets++;
                if (!set.is_completed) continue;
                done++;
                if (set.set_type !== 'warmup') volume += Math.max(0, set.weight_kg || 0) * (set.reps || 0); // assisted (negative) adds nothing
            }
        }
        return { volume: Math.round(volume), sets, done };
    },
    get progress() {
        return this.totals.sets ? this.totals.done / this.totals.sets : 0;
    },
    get openIndex() {
        return this.s.exercises.findIndex((e) => e.key === this.openKey);
    },
    doneCount(e) {
        return e.sets.filter((s) => s.is_completed).length;
    },
    isDone(e) {
        return e.sets.length > 0 && e.sets.every((s) => s.is_completed);
    },
    nextSetIndex(e) {
        return e.sets.findIndex((s) => !s.is_completed);
    },
    firstIncomplete(from = 0) {
        const list = this.s.exercises;
        for (let i = 0; i < list.length; i++) {
            const e = list[(from + i) % list.length];
            if (!this.isDone(e)) return e;
        }
        return null;
    },
    setLabel(set, i, e) {
        if (set.set_type === 'warmup') return 'W';
        if (set.set_type === 'drop') return 'D';
        if (set.set_type === 'failure') return 'F';
        return e.sets.slice(0, i + 1).filter((s) => s.set_type !== 'warmup').length;
    },
    get distUnit() {
        return window.Angkat.distUnit;
    },
    type(e) {
        return e.exercise?.tracking_type ?? 'weight_reps';
    },
    isTimed(e) {
        return ['duration', 'distance_duration'].includes(this.type(e));
    },
    /** One set as text: "60 kg × 8", "1:30" or "5 km · 30:00". */
    setText(e, set) {
        const time = set.duration_seconds ? fmtClock(set.duration_seconds) : '';
        if (this.type(e) === 'duration') return time;
        if (this.type(e) === 'distance_duration') return [set.distance_m ? `${fmtNum(toDistance(set.distance_m))} ${this.distUnit}` : '', time].filter(Boolean).join(' · ');
        return [set.weight_kg ? `${fmtNum(toDisplay(set.weight_kg))} ${this.unit}` : '', set.reps ? `× ${set.reps}` : ''].filter(Boolean).join(' ');
    },
    previousLabel(e, i) {
        const p = e.previous?.[i];
        if (!p) return '—';
        if (this.isTimed(e)) return this.setText(e, p) || '—';
        return p.weight_kg ? `${fmtNum(toDisplay(p.weight_kg))}×${p.reps ?? '—'}` : `${p.reps ?? '—'}`;
    },
    // Duration inputs: whole minutes + seconds for holds; decimal minutes next to a distance (cardio).
    minutes(seconds) {
        return seconds === null || seconds === undefined ? '' : Math.floor(seconds / 60);
    },
    seconds(seconds) {
        return seconds === null || seconds === undefined ? '' : seconds % 60;
    },
    cardioMinutes(seconds) {
        return seconds ? Math.round((seconds / 60) * 10) / 10 : '';
    },

    // ---------- persistence ----------
    save() {
        if (!this.s) return;
        this.s.elapsed_seconds = Math.floor(this.elapsed);
        const snapshot = JSON.parse(JSON.stringify(this.s));
        saveSession(snapshot);
        clearTimeout(this._save);
        this._save = setTimeout(() => persist(snapshot), 800);
    },

    // ---------- sets ----------
    fmt(v) {
        return fmtNum(v);
    },
    fmtClock(seconds) {
        return fmtClock(seconds);
    },
    toDistance(m) {
        return toDistance(m);
    },
    weight(set) {
        return toDisplay(set.weight_kg);
    },
    setField(e, si, field, raw) {
        const parsed = field === 'weight_kg' ? fromDisplay(raw) : field === 'distance_m' ? fromDistance(raw) : raw === '' ? null : parseInt(raw, 10) || 0;
        // Bodyweight exercises take a negative weight as assistance (assisted pull-up/dip machine).
        this.setValue(e, si, field, clampField(field, parsed, field === 'weight_kg' && this.type(e) === 'bodyweight_reps' ? -ASSIST_KG : 0));
    },
    setDuration(e, si, part, raw) {
        this.setValue(e, si, 'duration_seconds', durationFromInput(e.sets[si].duration_seconds, part, raw));
    },
    setValue(e, si, field, value) {
        const old = e.sets[si][field];
        e.sets[si][field] = value;
        // Carry the new value forward to later untouched sets that still had the old value.
        for (let j = si + 1; j < e.sets.length; j++) {
            if (!e.sets[j].is_completed && e.sets[j][field] === old) e.sets[j][field] = value;
        }
        this.save();
    },
    usePrevious(e, si) {
        const p = e.previous?.[si];
        if (!p || e.sets[si].is_completed) return;
        Object.assign(e.sets[si], { weight_kg: p.weight_kg, reps: p.reps, duration_seconds: p.duration_seconds, distance_m: p.distance_m ?? null });
        this.save();
    },
    toggleSet(e, si) {
        const set = e.sets[si];
        set.is_completed = !set.is_completed;
        set.completed_at = set.is_completed ? new Date().toISOString() : null;
        if (set.is_completed) {
            // Empty inputs fall back to the placeholder (previous) values so one tap logs a set.
            const p = e.previous?.[si];
            if (p) {
                set.weight_kg ??= p.weight_kg;
                set.reps ??= p.reps;
                set.duration_seconds ??= p.duration_seconds;
                set.distance_m ??= p.distance_m ?? null;
            }
            this.buzz(30);
            this.checkRecord(e, set);
            this.afterComplete(e);
        }
        this.save();
    },
    /** Celebrate a set that beats a stored record: weight, e1RM, time or distance (only when there is history to beat). */
    checkRecord(e, set) {
        if (set.set_type === 'warmup') return;
        const lifted = set.weight_kg > 0 && set.reps > 0;
        const candidates = {
            weight: lifted ? set.weight_kg : 0,
            e1rm: lifted && set.reps <= E1RM_MAX_REPS ? e1rm(set.weight_kg, set.reps) : 0,
            duration: set.duration_seconds || 0,
            distance: set.distance_m || 0,
        };
        const best = (e.best ??= {});
        const had = Object.values(best).some((v) => v > 0);
        const beaten = Object.keys(candidates).filter((k) => candidates[k] > (best[k] || 0));
        if (!beaten.length) return;
        beaten.forEach((k) => (best[k] = candidates[k]));
        if (!had) return;
        set.pr = true;
        this.buzz([60, 40, 60, 40, 120]);
        toast(`${t('newRecord')}: ${e.exercise?.name ?? ''} · ${this.setText(e, set)}`, 'trophy');
    },
    afterComplete(e) {
        const idx = this.s.exercises.indexOf(e);
        // Superset: hop to the next exercise in the group before resting.
        if (e.superset_group) {
            const group = this.s.exercises.filter((x) => x.superset_group === e.superset_group);
            const pos = group.indexOf(e);
            const next = [...group.slice(pos + 1), ...group.slice(0, pos)].find((x) => this.doneCount(x) < this.doneCount(e) && !this.isDone(x));
            if (next) return (this.openKey = next.key);
            const first = group.find((x) => !this.isDone(x));
            if (first) this.openKey = first.key;
        } else if (this.isDone(e)) {
            const next = this.firstIncomplete(idx + 1);
            if (next) this.openKey = next.key;
        }
        if (this.firstIncomplete()) this.startRest(e.rest_seconds);
        else toast(t('allDone'), 'check');
    },
    logNext() {
        const e = this.s.exercises[this.openIndex] && !this.isDone(this.s.exercises[this.openIndex]) ? this.s.exercises[this.openIndex] : this.firstIncomplete();
        if (!e) return toast(t('allDone'), 'check');
        this.openKey = e.key;
        this.toggleSet(e, this.nextSetIndex(e));
    },
    completeAll() {
        const e = this.s.exercises[this.openIndex];
        if (!e) return;
        const stamp = new Date().toISOString();
        e.sets.forEach((set, i) => {
            if (set.is_completed) return;
            const p = e.previous?.[i];
            Object.assign(set, {
                is_completed: true,
                completed_at: stamp,
                weight_kg: set.weight_kg ?? p?.weight_kg ?? null,
                reps: set.reps ?? p?.reps ?? null,
                duration_seconds: set.duration_seconds ?? p?.duration_seconds ?? null,
                distance_m: set.distance_m ?? p?.distance_m ?? null,
            });
            this.checkRecord(e, set);
        });
        this.buzz(30);
        this.afterComplete(e);
        this.save();
    },
    addSet(e) {
        e.sets.push(blankSet(e.sets.at(-1)));
        this.save();
    },
    openSetType(ei, si) {
        this.setTarget = { ei, si };
        this.sheet = 'setType';
    },
    applySetType(type) {
        const { ei, si } = this.setTarget;
        // Indexes shift on delete, so a running set timer on this exercise is dropped.
        if (type === 'delete' && this.s.set_timer?.key === this.s.exercises[ei].key) this.s.set_timer = null;
        if (type === 'delete') this.s.exercises[ei].sets.splice(si, 1);
        else this.s.exercises[ei].sets[si].set_type = type;
        this.sheet = null;
        this.save();
    },

    // ---------- exercises ----------
    async onPicked({ context, exercises }) {
        if (context === 'session-add') {
            for (const ex of exercises) {
                const entry = { key: newKey(ex.id), exercise: ex, exercise_id: ex.id, rest_seconds: window.Angkat.restDefault, note: null, superset_group: null, previous: [], sets: [blankSet(), blankSet(), blankSet()] };
                this.s.exercises.push(entry);
                this.loadPrevious(entry);
            }
            this.openKey = this.s.exercises.at(-1)?.key;
        } else if (context === 'session-replace' && this.ti !== null && exercises[0]) {
            const entry = this.s.exercises[this.ti];
            Object.assign(entry, { exercise: exercises[0], exercise_id: exercises[0].id, previous: [] });
            entry.sets.forEach((set) => Object.assign(set, { weight_kg: null, reps: null, duration_seconds: null, distance_m: null, is_completed: false, completed_at: null }));
            this.loadPrevious(entry);
            this.ti = null;
        }
        this.save();
    },
    /** Best effort: prefill from the last session of this exercise when online. */
    async loadPrevious(entry) {
        try {
            const history = await api(`/api/exercises/${entry.exercise_id}/history`);
            const last = history.sessions?.[0]?.sets ?? [];
            entry.previous = last;
            entry.sets.forEach((set, i) => {
                const p = last[i] ?? last.at(-1);
                if (p && !set.is_completed && set.weight_kg === null && set.reps === null && !set.duration_seconds && !set.distance_m) {
                    Object.assign(set, { weight_kg: p.weight_kg, reps: p.reps, duration_seconds: p.duration_seconds, distance_m: p.distance_m ?? null });
                }
            });
            this.save();
        } catch {}
    },
    removeExercise(i) {
        if (!confirm(t('removeExercise'))) return;
        if (this.s.set_timer?.key === this.s.exercises[i].key) this.s.set_timer = null;
        this.s.exercises.splice(i, 1);
        this.menu = null;
        this.save();
    },
    moveExercise(i, dir) {
        const j = i + dir;
        if (j < 0 || j >= this.s.exercises.length) return;
        const list = this.s.exercises;
        [list[i], list[j]] = [list[j], list[i]];
        this.menu = null;
        this.save();
    },
    toggleOpen(e) {
        this.openKey = this.openKey === e.key ? null : e.key;
    },

    // ---------- set timer (timed exercises) ----------
    // Counts up from the tap; beeps once at the target (the set's planned time), logs the time on Stop.
    startSetTimer(e) {
        const si = this.nextSetIndex(e);
        if (si < 0) return;
        const set = e.sets[si];
        this.s.rest_end = null;
        this.s.set_timer = { key: e.key, si, started_at: Date.now(), target: set.duration_seconds ?? e.previous?.[si]?.duration_seconds ?? null };
        this._timerBeeped = false;
        this.audio();
        this.save();
    },
    get setTimerSeconds() {
        return this.s?.set_timer ? Math.max(0, Math.floor((this.now - this.s.set_timer.started_at) / 1000)) : 0;
    },
    setTimerFor(e) {
        return this.s?.set_timer?.key === e.key ? this.s.set_timer : null;
    },
    stopSetTimer() {
        const timer = this.s.set_timer;
        if (!timer) return;
        const seconds = Math.max(1, Math.floor((Date.now() - timer.started_at) / 1000));
        this.s.set_timer = null;
        const e = this.s.exercises.find((x) => x.key === timer.key);
        const set = e?.sets[timer.si];
        if (!set) return this.save();
        set.duration_seconds = clampField('duration_seconds', seconds);
        if (set.is_completed) this.save();
        else this.toggleSet(e, timer.si);
    },
    cancelSetTimer() {
        this.s.set_timer = null;
        this.save();
    },
    tickSetTimer() {
        const target = this.s?.set_timer?.target;
        if (!target || this._timerBeeped || this.setTimerSeconds < target) return;
        this._timerBeeped = true;
        this.buzz([200, 100, 200]);
        this.beep();
    },

    // ---------- rest timer ----------
    startRest(seconds) {
        if (!seconds) return;
        // Ask once (inside this tap) so the end of rest can be announced while the app is in the background.
        if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission().catch(() => {});
        this.s.rest_end = Date.now() + seconds * 1000;
        this.s.rest_total = seconds;
        this._beeped = false;
    },
    get restRemaining() {
        return this.s?.rest_end ? Math.max(0, Math.ceil((this.s.rest_end - this.now) / 1000)) : 0;
    },
    get restActive() {
        return !!this.s?.rest_end;
    },
    adjustRest(delta) {
        this.s.rest_end = Math.max(Date.now() + 1000, this.s.rest_end + delta * 1000);
        this.s.rest_total = Math.max(this.s.rest_total + delta, 1);
    },
    skipRest() {
        this.s.rest_end = null;
        this.save();
    },
    tickRest() {
        if (!this.s?.rest_end || this.restRemaining > 0) return;
        if (!this._beeped) {
            this._beeped = true;
            this.buzz([200, 100, 200, 100, 400]);
            this.beep();
            if (document.hidden) this.notifyRestOver();
        }
        this.s.rest_end = null;
        this.save();
    },

    /** What comes after the rest: the open (or first unfinished) exercise and its next set. */
    get nextUp() {
        const open = this.s?.exercises[this.openIndex];
        const e = open && !this.isDone(open) ? open : this.firstIncomplete();
        if (!e) return '';
        const i = this.nextSetIndex(e);
        const set = e.sets[i] ?? {};
        const p = e.previous?.[i] ?? {};
        const target = this.setText(e, {
            weight_kg: set.weight_kg ?? p.weight_kg,
            reps: set.reps ?? p.reps,
            duration_seconds: set.duration_seconds ?? p.duration_seconds,
            distance_m: set.distance_m ?? p.distance_m,
        });
        return [e.exercise?.name, `${t('set')} ${i + 1}`, target].filter(Boolean).join(' · ');
    },
    async notifyRestOver() {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;
        const options = { body: this.nextUp, tag: 'rest', renotify: true, vibrate: [200, 100, 200], icon: '/icons/icon-192.png' };
        try {
            const reg = await navigator.serviceWorker?.getRegistration();
            reg ? await reg.showNotification(t('restOver'), options) : new Notification(t('restOver'), options);
        } catch {}
    },

    // ---------- device ----------
    async wakeLock() {
        try {
            this._wake = await navigator.wakeLock?.request('screen');
        } catch {}
    },
    buzz(pattern) {
        if (window.Angkat.vibrate) navigator.vibrate?.(pattern);
    },
    audio() {
        try {
            this._audio ??= new (window.AudioContext || window.webkitAudioContext)();
            this._audio.resume?.();
        } catch {}
        return this._audio;
    },
    beep() {
        const ctx = window.Angkat.sound && this.audio();
        if (!ctx) return;
        [0, 0.25, 0.5].forEach((at, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.frequency.value = i === 2 ? 1320 : 880;
            gain.gain.setValueAtTime(0.0001, ctx.currentTime + at);
            gain.gain.exponentialRampToValueAtTime(0.4, ctx.currentTime + at + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + at + 0.18);
            osc.connect(gain).connect(ctx.destination);
            osc.start(ctx.currentTime + at);
            osc.stop(ctx.currentTime + at + 0.2);
        });
    },

    // ---------- header actions ----------
    rename() {
        const name = prompt(t('renameWorkout'), this.s.name);
        if (name?.trim()) {
            this.s.name = name.trim().slice(0, 80);
            this.save();
        }
    },
    editTimer() {
        const minutes = prompt(t('editTimer'), Math.floor(this.elapsed / 60));
        if (minutes === null || Number.isNaN(Number(minutes))) return;
        this.s.base_seconds = Math.max(0, Number(minutes) * 60);
        this.s.resumed_at = Date.now();
        this.save();
    },

    // ---------- pause menu ----------
    async leaveForNow() {
        this.s.base_seconds = this.elapsed;
        this.s.resumed_at = null;
        this.s.status = 'paused';
        this.s.rest_end = null;
        this.s.set_timer = null;
        this.s.elapsed_seconds = Math.floor(this.s.base_seconds);
        await saveSession(JSON.parse(JSON.stringify(this.s)));
        await persist(JSON.parse(JSON.stringify(this.s)));
        location.href = '/training';
    },
    restart() {
        if (!confirm(t('restartConfirm'))) return;
        this.s.exercises.forEach((e) => e.sets.forEach((set) => Object.assign(set, { is_completed: false, completed_at: null })));
        Object.assign(this.s, { base_seconds: 0, resumed_at: Date.now(), rest_end: null, set_timer: null });
        this.openKey = this.s.exercises[0]?.key ?? null;
        this.pauseMenu = false;
        this.save();
    },
    async quit() {
        if (!confirm(t('quitConfirm'))) return;
        clearTimeout(this._save);
        const uuid = this.s.uuid;
        await deleteSession(uuid);
        try {
            // Delete right away so Training no longer offers "Resume"; queue it only when that fails.
            await api(`/workouts/${uuid}`, { method: 'DELETE' });
            await db.outbox.delete(uuid);
        } catch {
            await enqueue(uuid, 'delete');
        }
        location.href = '/training';
    },

    // ---------- finish ----------
    requestFinish() {
        if (!this.totals.done) return toast(t('noSetsDone'), 'alert');
        this.sheet = 'finish';
    },
    async finish() {
        this.finishing = true;
        clearTimeout(this._save);
        this.s.elapsed_seconds = Math.floor(this.elapsed);
        this.s.base_seconds = this.s.elapsed_seconds;
        this.s.resumed_at = null;
        this.s.rest_end = null;
        this.s.set_timer = null;
        this.s.status = 'finished';
        this.s.finished_at = new Date().toISOString();
        const snapshot = JSON.parse(JSON.stringify(this.s));
        this.summary = { ...this.totals, duration: fmtClock(snapshot.elapsed_seconds), exercises: snapshot.exercises.filter((e) => this.doneCount(e)).length };
        // Keep the finished state on the device until the server confirms it; sync.js removes it then.
        await saveSession(snapshot);
        try {
            // Send directly (idempotent) so we can open the server summary with PRs right away.
            const res = await api(`/workouts/${snapshot.uuid}/sync`, { method: 'PUT', body: toPayload(snapshot) });
            await db.outbox.delete(snapshot.uuid);
            await deleteSession(snapshot.uuid);
            location.href = res.summary_url + '?done=1';
            return;
        } catch (e) {
            await enqueue(snapshot.uuid, 'sync', toPayload(snapshot));
        }
        // Offline: show local summary; PRs are computed when the outbox syncs.
        this.sheet = 'summary';
        this.finishing = false;
    },

    // ---------- guide ----------
    nextGuide() {
        this.guideStep++;
        if (this.guideStep > 2) this.endGuide();
    },
    endGuide() {
        this.guideStep = -1;
        api('/profile/guide-seen', { method: 'POST' }).catch(() => {});
    },

});
