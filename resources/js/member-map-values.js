export function markerStyle(count, maximum) {
    const ratio = Number.isFinite(count) && Number.isFinite(maximum) && maximum > 0
        ? Math.max(0, Math.min(1, count / maximum)) : 0;
    return {
        radius: ratio > 0 ? Math.sqrt(8 ** 2 + ratio * (44 ** 2 - 8 ** 2)) : 0,
        opacity: ratio > 0 ? 0.18 + Math.pow(ratio, 0.65) * 0.44 : 0,
        color: `hsl(348 76% ${64 - ratio * 13}%)`,
    };
}
