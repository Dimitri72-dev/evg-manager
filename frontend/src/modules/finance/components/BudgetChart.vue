<script setup lang="ts">
import { BarController, BarElement, CategoryScale, Chart, Legend, LinearScale, Tooltip } from 'chart.js'
import { computed, onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { formatCents } from '@/utils/money'
import type { Budget } from '../api'

const props = defineProps<{ budget: Budget; currency: string }>()

const { t } = useI18n()
const canvas = useTemplateRef('canvas')
const lines = computed(() => props.budget.categories.filter((line) => line.planned_cents || line.spent_cents))
let chart: Chart<'bar', number[], string> | undefined

/** Donnees affichees. Couleurs controlees pour les daltoniens et le contraste sur fond blanc. */
function chartData() {
  const bar = { maxBarThickness: 14, borderRadius: 4, borderColor: '#fff', borderWidth: 1 }
  return {
    labels: lines.value.map(({ category }) => t(`expense.category.${category}`)),
    datasets: [
      { ...bar, label: t('budget.chart.planned'), data: lines.value.map((line) => line.planned_cents / 100), backgroundColor: '#d97706' },
      { ...bar, label: t('budget.chart.spent'), data: lines.value.map((line) => line.spent_cents / 100), backgroundColor: '#6d28d9' },
    ],
  }
}

onMounted(() => {
  if (!canvas.value) {
    return
  }
  Chart.register(BarController, BarElement, CategoryScale, Legend, LinearScale, Tooltip)
  const font = { family: getComputedStyle(canvas.value).fontFamily, size: 13 }
  const euros = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: props.currency, maximumFractionDigits: 0 })
  chart = new Chart(canvas.value, {
    type: 'bar',
    data: chartData(),
    options: {
      indexAxis: 'y',
      maintainAspectRatio: false,
      animation: false,
      // Toute la ligne reagit, et non la seule barre : plus facile au doigt.
      interaction: { mode: 'index', axis: 'y', intersect: false },
      scales: {
        x: {
          beginAtZero: true,
          border: { display: false },
          grid: { color: '#e2e8f0' },
          ticks: { color: '#475569', font, maxTicksLimit: 4, maxRotation: 0, callback: (value) => euros.format(Number(value)) },
        },
        y: { grid: { display: false }, border: { color: '#cbd5e1' }, ticks: { color: '#0f172a', font, autoSkip: false } },
      },
      plugins: {
        legend: { align: 'start', labels: { color: '#0f172a', font, boxWidth: 12, boxHeight: 12 } },
        tooltip: {
          callbacks: {
            label: ({ dataset, parsed }) =>
              `${dataset.label} : ${formatCents(Math.round((parsed.x ?? 0) * 100), props.currency)}`,
          },
        },
      },
    },
  })
})
watch(
  () => props.budget,
  () => {
    if (chart) {
      chart.data = chartData()
      chart.update()
    }
  },
  { flush: 'post' },
)
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
  <section class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('budget.chart.title') }}</h2>
    <div class="relative min-w-0" :style="{ height: `${lines.length * 48 + 80}px` }">
      <!-- Les memes montants sont ecrits dans la liste des categories, juste en dessous. -->
      <canvas ref="canvas" role="img" :aria-label="t('budget.chart.description')" />
    </div>
  </section>
</template>
