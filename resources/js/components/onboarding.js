import { api, e1rm, toast } from '../lib/api.js';
import { bmi, healthyRange, suggestTargetWeight } from '../lib/body.js';

export const STEPS = ['goal', 'experience', 'about', 'body', 'target', 'focus', 'equipment', 'schedule', 'strength', 'limits', 'summary'];
const LBS = 2.20462;
const MAX_DAYS = 6;
const clamp = (v, min, max) => Math.min(max, Math.max(min, v));

const defaults = () => ({
    gender: null,
    goal: null,
    experience: null,
    birth_year: new Date().getFullYear() - 25,
    height_cm: 170,
    weight_kg: 70,
    target_weight_kg: null,
    target_auto: true, // follow the BMI suggestion until the user picks their own target
    focus_areas: [],
    equipment_level: null,
    days_per_week: 3,
    training_days: [1, 3, 5],
    session_minutes: null,
    beginner: false,
    lifts: { bench: { weight: null, reps: 5 }, squat: { weight: null, reps: 5 }, deadlift: { weight: null, reps: 5 } },
    limitations: [],
    motivations: [],
    weight_unit: 'kg',
    length_unit: 'cm',
});

/** 11-step onboarding (docs/DESIGN.md). Answers live in localStorage until the single final POST. */
export default () => ({
    steps: STEPS,
    i: 0,
    a: defaults(),
    phase: 'form', // form | loading
    percent: 0,
    _key: `angkat:onboarding:v2:${window.Angkat.user}`,

    init() {
        try {
            const saved = JSON.parse(localStorage.getItem(this._key));
            if (saved?.a) {
                this.a = { ...defaults(), ...saved.a };
                this.i = Math.min(saved.i ?? 0, STEPS.length - 1);
            }
        } catch {}
        this.$watch('a', () => this.store(), { deep: true });
        this.$watch('i', () => {
            this.store();
            scrollTo({ top: 0 });
        });
        this.$watch('step', (step) => step === 'target' && this.a.target_auto && this.useSuggestion());
        if (this.step === 'target' && this.a.target_auto) this.useSuggestion();
    },

    store() {
        localStorage.setItem(this._key, JSON.stringify({ i: this.i, a: this.a }));
    },

    get step() {
        return STEPS[this.i];
    },
    get progress() {
        return ((this.i + 1) / STEPS.length) * 100;
    },
    get valid() {
        const a = this.a;
        return {
            gender: !!a.gender,
            goal: !!a.goal,
            experience: !!a.experience,
            about: !!a.gender,
            equipment: !!a.equipment_level,
            schedule: a.training_days.length > 0 && !!a.session_minutes,
        }[this.step] ?? true;
    },

    next() {
        if (!this.valid) return;
        if (this.i < STEPS.length - 1) this.i++;
        else this.submit();
    },
    back() {
        if (this.i > 0) this.i--;
    },
    goTo(step) {
        this.i = STEPS.indexOf(step);
    },

    toggle(list, value) {
        const arr = this.a[list];
        const idx = arr.indexOf(value);
        idx >= 0 ? arr.splice(idx, 1) : arr.push(value);
    },
    /** The number of picked days is the weekly frequency (max 6: one rest day). */
    toggleDay(day) {
        const days = this.a.training_days;
        if (!days.includes(day) && days.length >= MAX_DAYS) return;
        this.toggle('training_days', day);
        days.sort();
        this.a.days_per_week = Math.max(1, days.length);
    },
    get maxDaysReached() {
        return this.a.training_days.length >= MAX_DAYS;
    },

    // ----- units -----
    get heightDisplay() {
        if (this.a.length_unit === 'cm') return `${Math.round(this.a.height_cm)}`;
        const inches = Math.round(this.a.height_cm / 2.54);
        return `${Math.floor(inches / 12)}′${inches % 12}″`;
    },
    weightIn(kg) {
        return this.a.weight_unit === 'kg' ? Math.round(kg * 10) / 10 : Math.round(kg * LBS);
    },
    setWeight(field, display) {
        const kg = this.a.weight_unit === 'kg' ? Number(display) : Math.round((display / LBS) * 10) / 10;
        if (!Number.isFinite(kg) || kg <= 0) return;
        this.a[field] = clamp(Math.round(kg * 2) / 2, 35, 250);
    },
    /** Stepper buttons: one display step (0.5 kg / 1 lbs, 1 cm / 1 in, 1 year). */
    bump(field, dir) {
        const a = this.a;
        if (field === 'birth_year') a.birth_year = clamp(a.birth_year + dir, 1940, new Date().getFullYear() - 12);
        if (field === 'height_cm') a.height_cm = clamp(Math.round(a.height_cm + dir * (a.length_unit === 'cm' ? 1 : 2.54)), 120, 220);
        if (field === 'weight_kg') this.setWeight('weight_kg', this.weightIn(a.weight_kg) + dir * (a.weight_unit === 'kg' ? 0.5 : 1));
        if (field === 'target') this.setTarget(clamp(Math.round(((a.target_weight_kg ?? a.weight_kg) + dir * (a.weight_unit === 'kg' ? 0.5 : 1 / LBS)) * 2) / 2, 35, 250));
    },
    setHeight(cm) {
        const v = Number(cm);
        if (Number.isFinite(v) && v > 0) this.a.height_cm = clamp(Math.round(v), 120, 220);
    },
    setBirthYear(y) {
        const v = Number(y);
        if (Number.isInteger(v)) this.a.birth_year = clamp(v, 1940, new Date().getFullYear() - 12);
    },

    // ----- derived -----
    get bmi() {
        return bmi(this.a.weight_kg, this.a.height_cm);
    },
    get suggestedTarget() {
        return suggestTargetWeight({ heightCm: this.a.height_cm, weightKg: this.a.weight_kg, goal: this.a.goal });
    },
    get healthyRange() {
        return healthyRange(this.a.height_cm);
    },
    get targetBmi() {
        return bmi(this.a.target_weight_kg ?? this.a.weight_kg, this.a.height_cm);
    },
    useSuggestion() {
        this.a.target_weight_kg = this.suggestedTarget;
        this.a.target_auto = true;
    },
    /** Ruler input; within half a step of the suggestion still counts as "following" it. */
    setTarget(kg) {
        this.a.target_weight_kg = kg;
        this.a.target_auto = Math.abs(kg - this.suggestedTarget) < 0.5;
    },
    setTargetDisplay(display) {
        const kg = this.a.weight_unit === 'kg' ? Number(display) : Number(display) / LBS;
        if (Number.isFinite(kg) && kg > 0) this.setTarget(clamp(Math.round(kg * 2) / 2, 35, 250));
    },
    get bmiInfo() {
        const b = this.bmi;
        const i18n = window.Angkat.i18n;
        if (b < 18.5) return { label: i18n.bmiUnder, color: 'var(--color-primary-ink)', pos: Math.max(2, ((b - 14) / 4.5) * 25) };
        if (b < 25) return { label: i18n.bmiNormal, color: 'var(--color-done-ink)', pos: 25 + ((b - 18.5) / 6.5) * 25 };
        if (b < 30) return { label: i18n.bmiOver, color: 'var(--color-warn)', pos: 50 + ((b - 25) / 5) * 25 };
        return { label: i18n.bmiObese, color: 'var(--color-danger)', pos: Math.min(98, 75 + ((b - 30) / 10) * 25) };
    },
    oneRm(lift) {
        const l = this.a.lifts[lift];
        const kg = this.a.weight_unit === 'kg' ? l.weight : l.weight / LBS;
        return e1rm(Number(kg) || 0, Number(l.reps) || 0);
    },
    oneRmDisplay(lift) {
        const v = this.oneRm(lift);
        return v ? `${this.weightIn(v)} ${this.a.weight_unit}` : '—';
    },

    // ----- body map -----
    paintMap(el) {
        const full = this.a.focus_areas.includes('full');
        el.querySelectorAll('[data-group]').forEach((p) => {
            p.style.fill = full || this.a.focus_areas.includes(p.dataset.group) ? 'var(--color-primary)' : '';
        });
    },
    clickMap(e) {
        const group = e.target.closest('[data-group]')?.dataset.group;
        if (group) this.toggleFocus(group);
    },
    /** "full" (whole body) excludes single areas and vice versa. */
    toggleFocus(value) {
        if (value === 'full') {
            this.a.focus_areas = this.a.focus_areas.includes('full') ? [] : ['full'];
            return;
        }
        this.a.focus_areas = this.a.focus_areas.filter((f) => f !== 'full');
        this.toggle('focus_areas', value);
    },

    // ----- submit -----
    async submit() {
        this.phase = 'loading';
        this.percent = 0;
        const tick = setInterval(() => (this.percent = Math.min(95, this.percent + Math.max(1, (95 - this.percent) / 12))), 80);
        const lifts = {};
        for (const lift of ['bench', 'squat', 'deadlift']) {
            const l = this.a.lifts[lift];
            lifts[lift] = { weight: l.weight ? (this.a.weight_unit === 'kg' ? Number(l.weight) : Math.round((l.weight / LBS) * 10) / 10) : null, reps: l.reps || null };
        }
        try {
            const [res] = await Promise.all([api('/onboarding', { method: 'POST', body: { ...this.a, lifts } }), new Promise((r) => setTimeout(r, 2600))]);
            clearInterval(tick);
            this.percent = 100;
            localStorage.removeItem(this._key);
            setTimeout(() => (location.href = res.redirect), 350);
        } catch (e) {
            clearInterval(tick);
            this.phase = 'form';
            if (e.status === 409) return (location.href = '/training');
            const first = e.data?.errors ? Object.values(e.data.errors)[0][0] : e.message;
            toast(first);
        }
    },
});
