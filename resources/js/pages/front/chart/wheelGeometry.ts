/**
 * Shared geometry for the chart artwork wheel.
 *
 * Used by both ChartWheel (real artwork) and TopChartSkeleton (placeholder) so
 * the skeleton tiles land exactly where the loaded artwork tiles will render.
 */

export const CHART_WHEEL = {
    totalSlots: 20,
    radius: 560,
    containerSize: 1200,
    itemSize: 88,
} as const;

export interface WheelSlot {
    angle: number;
    left: number;
    top: number;
}

export function getWheelSlots(): WheelSlot[] {
    const center = CHART_WHEEL.containerSize / 2;

    return Array.from({ length: CHART_WHEEL.totalSlots }, (_, i) => {
        const angle = i * (360 / CHART_WHEEL.totalSlots);
        const rad = (angle * Math.PI) / 180;
        const left =
            center +
            CHART_WHEEL.radius * Math.sin(rad) -
            CHART_WHEEL.itemSize / 2;
        const top =
            center -
            CHART_WHEEL.radius * Math.cos(rad) -
            CHART_WHEEL.itemSize / 2;

        return { angle, left, top };
    });
}
