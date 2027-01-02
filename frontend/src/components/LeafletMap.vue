<script lang="ts">
// Derniere vue affichee : poser plusieurs reperes ne demande pas de retrouver la ville a chaque fois.
let lastView: { center: [number, number]; zoom: number } = { center: [46.6, 2.4], zoom: 5 }
</script>

<script setup lang="ts">
import * as L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { TILE_CREDIT, TILE_URL, type Coordinates } from '@/utils/map'

/** Repere a afficher. */
export interface Pin extends Coordinates {
  label: string
}

const props = defineProps<{ pins: Pin[]; label: string; picking?: boolean }>()
const emit = defineEmits<{ pick: [place: Coordinates] }>()

const { t } = useI18n()
const container = useTemplateRef('container')
let map: L.Map | undefined
let markers: L.LayerGroup | undefined

// Dessin fixe, dont la pointe designe le lieu : aucune image a telecharger.
const PIN =
  '<svg viewBox="0 0 24 24" class="size-8" aria-hidden="true"><path fill="#5b21b6" stroke="#fff" d="M12 24S3 15.5 3 9a9 9 0 0 1 18 0c0 6.5-9 15-9 15Z"/><circle cx="12" cy="9" r="3.5" fill="#fff"/></svg>'

// textContent, jamais innerHTML : un nom de lieu est saisi par un utilisateur.
const element = (tag: string, text: string): HTMLElement => Object.assign(document.createElement(tag), { textContent: text })

/** Signale un point, arrondi a la precision enregistree. */
function pick(point: L.LatLng): void {
  const { lat, lng } = point.wrap()
  emit('pick', { latitude: Number(lat.toFixed(6)), longitude: Number(lng.toFixed(6)) })
}

/** Dessine les reperes. */
function draw(): void {
  markers?.clearLayers()
  for (const pin of props.pins) {
    const marker = L.marker([pin.latitude, pin.longitude], {
      icon: L.divIcon({ html: PIN, className: '', iconSize: [32, 32], iconAnchor: [16, 32] }),
      title: pin.label,
      draggable: props.picking ?? false,
    })
    if (props.picking) {
      marker.on('dragend', () => pick(marker.getLatLng()))
    } else {
      marker.bindPopup(element('strong', pin.label), { offset: [0, -24] })
    }
    markers?.addLayer(marker)
    marker.getElement()?.setAttribute('aria-label', pin.label)
  }
}

onMounted(() => {
  map = L.map(container.value!)
  map.attributionControl.setPrefix(false)
  const [first] = props.pins
  if (first) {
    map.fitBounds(L.latLngBounds(props.pins.map((pin) => [pin.latitude, pin.longitude])).pad(0.2), { maxZoom: 15 })
  } else {
    map.setView(lastView.center, lastView.zoom)
  }
  const credit = element('span', TILE_CREDIT)
  L.tileLayer(TILE_URL, {
    maxZoom: 19,
    attribution: `© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> ${credit.innerHTML}`,
  }).addTo(map)
  map.zoomControl.setPosition('topright')
  map.getContainer().querySelector('.leaflet-control-zoom-in')?.setAttribute('aria-label', t('map.zoomIn'))
  map.getContainer().querySelector('.leaflet-control-zoom-out')?.setAttribute('aria-label', t('map.zoomOut'))
  markers = L.layerGroup().addTo(map)
  draw()
  if (props.picking) {
    map.on('click', ({ latlng }) => pick(latlng))
  }
  map.on('moveend', () => {
    const center = map!.getCenter()
    lastView = { center: [center.lat, center.lng], zoom: map!.getZoom() }
  })
})
watch(() => props.pins, draw)
onBeforeUnmount(() => map?.remove())
</script>

<template>
  <!-- isolate : les plans de Leaflet ne doivent pas passer au-dessus du reste de la page. -->
  <div ref="container" role="region" :aria-label="label" class="isolate h-80 w-full rounded-2xl sm:h-96" />
</template>
