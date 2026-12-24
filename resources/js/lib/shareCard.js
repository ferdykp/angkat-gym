/*
 * Share image (1080×1350, Instagram portrait) in the "Iron & Ember" look: night background,
 * plate rings in the corner, scoreboard numbers. Shared as a file where the browser can, else downloaded.
 */
const W = 1080;
const H = 1350;
const PAD = 88;
const DISPLAY = '"Big Shoulders Display", Archivo, sans-serif';
const SANS = 'Archivo, sans-serif';

/** Splits text into lines that fit `max` px with the current font. */
function wrap(g, text, max) {
    const lines = [];
    let line = '';
    for (const word of String(text).split(/\s+/)) {
        const next = line ? `${line} ${word}` : word;
        if (g.measureText(next).width > max && line) {
            lines.push(line);
            line = word;
        } else line = next;
    }
    if (line) lines.push(line);
    return lines;
}

/**
 * @param {{kicker: string, title: string, stats: Array<[string, string]>, lines?: string[], footer?: string, filename?: string}} card
 */
export async function shareCard({ kicker, title, stats, lines = [], footer = '', filename = 'angkat.png' }) {
    await Promise.all([document.fonts.load(`900 100px ${DISPLAY}`), document.fonts.load(`600 30px ${SANS}`)]).catch(() => {});
    const c = document.createElement('canvas');
    c.width = W;
    c.height = H;
    const g = c.getContext('2d');

    g.fillStyle = '#0E0E0F';
    g.fillRect(0, 0, W, H);
    // Plate motif (rings of the logo), faint in the top-right corner.
    g.strokeStyle = 'rgba(255, 90, 31, 0.16)';
    for (const [r, w] of [[330, 70], [210, 34], [80, 22]]) {
        g.lineWidth = w;
        g.beginPath();
        g.arc(W - 40, 40, r, 0, Math.PI * 2);
        g.stroke();
    }

    let y = PAD + 30;
    g.fillStyle = '#FF5A1F';
    g.font = `600 30px ${SANS}`;
    g.letterSpacing = '4px';
    g.fillText(kicker.toUpperCase(), PAD, y);
    g.letterSpacing = '0px';

    g.fillStyle = '#F5F2EC';
    g.font = `900 132px ${DISPLAY}`;
    for (const line of wrap(g, title.toUpperCase(), W - PAD * 2).slice(0, 3)) {
        y += 128;
        g.fillText(line, PAD, y);
    }

    // Stats: two columns, big numbers with small labels.
    y += 70;
    const colW = (W - PAD * 2) / 2;
    stats.slice(0, 6).forEach(([label, value], i) => {
        const x = PAD + (i % 2) * colW;
        const top = y + Math.floor(i / 2) * 190;
        g.fillStyle = 'rgba(245, 242, 236, 0.5)';
        g.font = `600 26px ${SANS}`;
        g.letterSpacing = '3px';
        g.fillText(label.toUpperCase(), x, top + 30);
        g.letterSpacing = '0px';
        g.fillStyle = '#F5F2EC';
        g.font = `800 112px ${DISPLAY}`;
        g.fillText(value, x, top + 140, colW - 24);
    });
    y += Math.ceil(Math.min(stats.length, 6) / 2) * 190 + 20;

    // Highlights (records in gold).
    g.font = `600 34px ${SANS}`;
    for (const line of lines.slice(0, 4)) {
        if (y > H - 200) break;
        g.fillStyle = '#F2B705';
        g.fillRect(PAD, y - 24, 8, 30);
        g.fillStyle = '#F5F2EC';
        g.fillText(line, PAD + 30, y, W - PAD * 2 - 30);
        y += 58;
    }

    // Footer: wordmark + date.
    g.fillStyle = '#FF5A1F';
    g.font = `900 64px ${DISPLAY}`;
    g.fillText('ANGKAT', PAD, H - PAD);
    g.fillStyle = 'rgba(245, 242, 236, 0.5)';
    g.font = `500 28px ${SANS}`;
    g.textAlign = 'right';
    g.fillText(footer, W - PAD, H - PAD);

    const blob = await new Promise((resolve) => c.toBlob(resolve, 'image/png'));
    const file = new File([blob], filename, { type: 'image/png' });
    if (navigator.canShare?.({ files: [file] })) {
        try {
            return await navigator.share({ files: [file], title });
        } catch (e) {
            if (e.name === 'AbortError') return; // user closed the share sheet
        }
    }
    const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: filename });
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}
