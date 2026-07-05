<script setup lang="ts">
import type { ApexOptions } from 'apexcharts';
import { computed } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { useAppearance } from '@/composables/useAppearance';

const props = withDefaults(
    defineProps<{
        type: 'area' | 'line' | 'bar' | 'radialBar';
        series: ApexOptions['series'];
        options?: ApexOptions;
        height?: number | string;
    }>(),
    {
        options: () => ({}),
        height: 280,
    },
);

const { resolvedAppearance } = useAppearance();

const themedOptions = computed<ApexOptions>(() => {
    const dark = resolvedAppearance.value === 'dark';
    const mutedColor = dark ? '#94a3b8' : '#64748b';
    const gridColor = dark
        ? 'rgba(148, 163, 184, 0.15)'
        : 'rgba(100, 116, 139, 0.15)';

    const defaults: ApexOptions = {
        chart: {
            background: 'transparent',
            toolbar: { show: false },
            fontFamily: 'inherit',
        },
        theme: { mode: dark ? 'dark' : 'light' },
        grid: { borderColor: gridColor },
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 2.5 },
        xaxis: {
            labels: { style: { colors: mutedColor } },
            axisBorder: { show: false },
            axisTicks: { show: false },
        },
        yaxis: { labels: { style: { colors: mutedColor } } },
        legend: { labels: { colors: mutedColor } },
        tooltip: { theme: dark ? 'dark' : 'light' },
    };

    return {
        ...defaults,
        ...props.options,
        chart: { ...defaults.chart, ...props.options.chart, type: props.type },
        xaxis: { ...defaults.xaxis, ...props.options.xaxis },
    };
});
</script>

<template>
    <VueApexCharts
        :key="resolvedAppearance"
        :type="type"
        :height="height"
        :series="series"
        :options="themedOptions"
    />
</template>
