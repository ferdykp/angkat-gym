import { api, fromDisplay, toast, toDisplay } from '../lib/api';

const blank = (exercise) => ({
    key: `n${exercise.id}-${Math.random().toString(36).slice(2, 7)}`,
    exercise,
    exercise_id: exercise.id,
    target_sets: 3,
    target_reps: exercise.tracking_type === 'duration' ? null : 10,
    target_seconds: exercise.tracking_type === 'duration' ? 30 : null,
    target_weight_kg: null,
    rest_seconds: window.Angkat.restDefault ?? 90,
    superset_group: null,
});

/** Routine editor: rename, add via picker, reorder (x-sort), per-item targets, supersets. */
export default ({ id = null, name, items = [] }) => ({
    id,
    name,
    items,
    editingName: false,
    saving: false,
    menu: null,
    dirty: false,

    init() {
        this.$watch('items', () => (this.dirty = true), { deep: true });
        this.$watch('name', () => (this.dirty = true));
        addEventListener('exercises-picked', (e) => {
            if (e.detail.context !== 'routine') return;
            this.items.push(...e.detail.exercises.map(blank));
        });
        addEventListener('beforeunload', (e) => this.dirty && !this.saving && e.preventDefault());
    },

    /** Live header summary: exercises, sets and a rough duration (~40 s per set plus rest). */
    get summary() {
        const sets = this.items.reduce((n, i) => n + (Number(i.target_sets) || 0), 0);
        const seconds = this.items.reduce((n, i) => n + (Number(i.target_sets) || 0) * (40 + (Number(i.rest_seconds) || 0)), 0);
        return { exercises: this.items.length, sets, minutes: Math.max(5, Math.round(seconds / 300) * 5) };
    },

    weight(item) {
        return toDisplay(item.target_weight_kg);
    },
    setWeight(item, value) {
        item.target_weight_kg = fromDisplay(value);
    },

    reorder(key, position) {
        const from = this.items.findIndex((i) => i.key === key);
        const [moved] = this.items.splice(from, 1);
        this.items.splice(position, 0, moved);
    },

    remove(index) {
        this.items.splice(index, 1);
        this.menu = null;
    },

    supersetWithNext(index) {
        const next = this.items[index + 1];
        if (!next) return;
        const group = this.items[index].superset_group ?? next.superset_group ?? Math.max(0, ...this.items.map((i) => i.superset_group ?? 0)) + 1;
        this.items[index].superset_group = group;
        next.superset_group = group;
        this.menu = null;
    },

    unlinkSuperset(index) {
        const group = this.items[index].superset_group;
        this.items[index].superset_group = null;
        const rest = this.items.filter((i) => i.superset_group === group);
        if (rest.length === 1) rest[0].superset_group = null;
        this.menu = null;
    },

    async save() {
        if (!this.items.length) return toast(window.Angkat.i18n.addExerciseFirst);
        this.saving = true;
        try {
            const body = {
                name: this.name.trim() || 'Workout',
                items: this.items.map(({ exercise, key, ...rest }) => rest),
            };
            const res = await api(this.id ? `/routines/${this.id}` : '/routines', { method: this.id ? 'PUT' : 'POST', body });
            this.dirty = false;
            location.href = res.redirect;
        } catch (e) {
            toast(e.data?.message || e.message);
            this.saving = false;
        }
    },
});
