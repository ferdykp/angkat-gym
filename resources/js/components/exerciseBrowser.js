import { api } from '../lib/api';

/**
 * List + search + filters over /api/exercises.
 * mode 'browse' = Exercises tab, 'pick' = <x-exercise-picker> modal (multi or single select).
 */
export default ({ mode = 'browse' } = {}) => ({
    mode,
    q: '',
    searchOpen: false,
    filterOpen: false,
    filter: { muscle: '', equipment: '', mechanic: '', source: '' },
    items: [],
    recent: [],
    count: 0,
    loading: false,
    error: false,
    // picker state
    open: false,
    multiple: true,
    context: null,
    selected: [],
    limit: 60, // rendered rows; grows while scrolling (897 rows at once is slow on phones)
    _timer: null,
    _abort: null,

    init() {
        if (this.mode === 'browse') this.load();
        this.$watch('q', () => this.debounced());
        this.$watch('filter', () => this.load(), { deep: true });
    },

    debounced() {
        clearTimeout(this._timer);
        this._timer = setTimeout(() => this.load(), 250);
    },

    async load() {
        this._abort?.abort();
        this._abort = new AbortController();
        this.loading = true;
        this.error = false;
        this.limit = 60;
        const params = new URLSearchParams(Object.entries({ q: this.q, ...this.filter }).filter(([, v]) => v));
        try {
            const data = await api(`/api/exercises?${params}`, { signal: this._abort.signal });
            this.items = data.items;
            this.recent = data.recent ?? [];
            this.count = data.count;
        } catch (e) {
            if (e.name === 'AbortError') return;
            const offline = await this.offlineSearch();
            if (offline) Object.assign(this, offline);
            else this.error = true;
        } finally {
            this.loading = false;
        }
    },

    /** Offline: filter the catalog the service worker cached from /api/exercises?all=1. */
    async offlineSearch() {
        const cached = await caches?.match('/api/exercises?all=1');
        if (!cached) return null;
        const words = this.q.toLowerCase().split(/\s+/).filter(Boolean);
        const f = this.filter;
        const items = (await cached.json()).items.filter((i) =>
            words.every((w) => i.name.toLowerCase().includes(w)) &&
            (!f.muscle || i.slugs?.includes(f.muscle)) &&
            (!f.equipment || i.equipment === f.equipment) &&
            (!f.mechanic || i.mechanic === f.mechanic) &&
            (!f.source || (f.source === 'custom') === i.is_custom));
        return { items, count: items.length, recent: [] };
    },

    /** Sentinel below the list: render more rows when it scrolls into view. */
    observeMore(el) {
        new IntersectionObserver((entries) => entries[0].isIntersecting && (this.limit += 80), { rootMargin: '600px' }).observe(el);
    },

    get groups() {
        // Recently used exercises first, as their own group, when nothing is searched or filtered.
        const groups = this.recent.length && !this.q && !this.activeFilters ? [{ letter: '★ ' + (window.Angkat.i18n.recent ?? ''), items: this.recent }] : [];
        for (const item of this.items.slice(0, this.limit)) {
            const letter = /[a-z]/i.test(item.name[0]) ? item.name[0].toUpperCase() : '#';
            if (groups.at(-1)?.letter !== letter) groups.push({ letter, items: [] });
            groups.at(-1).items.push(item);
        }
        return groups;
    },

    get activeFilters() {
        return Object.values(this.filter).filter(Boolean).length;
    },

    resetFilters() {
        this.filter = { muscle: '', equipment: '', mechanic: '', source: '' };
    },

    toggleSearch() {
        this.searchOpen = !this.searchOpen;
        if (this.searchOpen) this.$nextTick(() => this.$refs.search?.focus());
        else this.q = '';
    },

    // ---- picker ----
    show({ multiple = true, context = null } = {}) {
        this.multiple = multiple;
        this.context = context;
        this.selected = [];
        this.open = true;
        if (!this.items.length) this.load();
    },

    isSelected(item) {
        return this.selected.some((s) => s.id === item.id);
    },

    pick(item) {
        if (!this.multiple) {
            this.selected = [item];
            return this.confirm();
        }
        this.selected = this.isSelected(item) ? this.selected.filter((s) => s.id !== item.id) : [...this.selected, item];
    },

    confirm() {
        window.dispatchEvent(new CustomEvent('exercises-picked', { detail: { context: this.context, exercises: this.selected } }));
        this.open = false;
    },
});
