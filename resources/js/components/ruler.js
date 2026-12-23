/** Horizontal ruler picker. 10px per step; value reported through onChange. */
export default ({ min, max, step = 1, value, onChange }) => ({
    min,
    max,
    step,
    px: 10,
    half: 0, // half the visible track width; ticks start there so the first value can sit under the needle
    current: value,
    _t: null,
    get width() {
        return ((this.max - this.min) / this.step) * this.px;
    },
    get labels() {
        const out = [];
        for (let v = this.min; v <= this.max + 1e-9; v += this.step * 10) out.push(Math.round(v * 10) / 10);
        return out;
    },
    init() {
        // Steps start hidden (x-show), so measure and position whenever the track becomes visible.
        new ResizeObserver(() => {
            const w = this.$refs.track.clientWidth;
            if (!w) return;
            this.half = w / 2;
            this.$nextTick(() => (this.$refs.track.scrollLeft = this.offsetFor(this.current)));
        }).observe(this.$refs.track);
    },
    /** Follow value changes made outside the ruler (e.g. "use suggestion"); called from x-effect. */
    sync(v) {
        if (v === null || v === undefined || Math.abs(v - this.current) < this.step / 2) return;
        this.current = v;
        if (this.half) this.$refs.track.scrollTo({ left: this.offsetFor(v), behavior: 'smooth' });
    },
    offsetFor(v) {
        return ((Math.min(this.max, Math.max(this.min, v)) - this.min) / this.step) * this.px;
    },
    onScroll() {
        if (!this.half) return;
        const steps = Math.round(this.$refs.track.scrollLeft / this.px);
        const v = Math.round(Math.min(this.max, Math.max(this.min, this.min + steps * this.step)) * 10) / 10;
        this.current = v;
        onChange(v);
        clearTimeout(this._t);
        this._t = setTimeout(() => this.$refs.track.scrollTo({ left: steps * this.px, behavior: 'smooth' }), 120);
    },
    nudge(dir) {
        this.$refs.track.scrollBy({ left: dir * this.px, behavior: 'smooth' });
    },
});
