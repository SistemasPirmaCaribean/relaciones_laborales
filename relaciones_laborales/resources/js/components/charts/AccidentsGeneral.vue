<template>
  <v-container>
    <v-card elevation="1" class="pa-1">
      <v-card-text>
        <v-row class="mb-4" align="center" justify="center">
          <!-- Tipo de agrupación -->

          <v-col cols="12" sm="6">
            <v-switch v-model="usarRangoFechas" color="primary" inset label="Usar rango de fechas"
              @change="generarGrafica" />
          </v-col>

          <v-divider vertical class="mx-4" />

          <v-col cols="12" sm="4">
            <v-select v-model="tipoAgrupacion" :items="opcionesAgrupacion" label="Agrupar por" variant="outlined"
              density="compact" @update:model-value="generarGrafica" />
          </v-col>




        </v-row>
        <v-row class="mb-4" align="center" justify="center">
          <!-- Filtros de fecha -->
          <v-col cols="12" sm="4" v-if="!usarRangoFechas">
            <v-number-input v-model.number="selectedYear" variant="outlined" label="Año" type="number" :min="2000"
              :max="2100" density="comfortable" @update:model-value="generarGrafica" />
          </v-col>

          <v-col cols="12" sm="4" v-if="usarRangoFechas">
            <v-text-field v-model="fechaInicio" label="Fecha inicio" type="date" variant="outlined" density="compact"
              @change="generarGrafica" clearable />
          </v-col>

          <v-col cols="12" sm="4" v-if="usarRangoFechas">
            <v-text-field v-model="fechaFin" label="Fecha fin" type="date" variant="outlined" density="compact"
              @change="generarGrafica" clearable />
          </v-col>
        </v-row>

        <!-- 🔹 Título -->
        <h4 class="mb-4 text-center" style="font-weight: 500; font-size: large;">
          Accidentes por {{ textoAgrupacion }} — {{ usarRangoFechas ? formatoRangoTitulo : selectedYear }}
        </h4>

        <!-- 📊 Gráfica -->
        <Bar :data="chartData" :options="chartOptions" style="max-height: 420px;" />
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script lang="ts" setup>
import { ref, onMounted, computed, watch } from 'vue'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale
} from 'chart.js'
import { Bar } from 'vue-chartjs'

const props = defineProps<{ dataComplete: Array<any> }>()

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

// 📊 Datos principales
const chartData = ref({ labels: [], datasets: [] })
const chartOptions = {
  responsive: true,
  scales: {
    y: {
      beginAtZero: true,
      title: { display: true, text: 'Número de Accidentes' }
    },
    x: {
      title: { display: true, text: 'Mes' }
    }
  },
  plugins: {
    legend: { position: 'bottom' }
  }
}

// 🔹 Filtros
const selectedYear = ref(new Date().getFullYear())
const usarRangoFechas = ref(false)
const fechaInicio = ref('')
const fechaFin = ref('')

// 🔹 Tipo de agrupación
const tipoAgrupacion = ref('causante_lesions')
const opcionesAgrupacion = [
  { title: 'Causante de lesión', value: 'causante_lesions' },
  { title: 'Parte del cuerpo', value: 'cuerpo_partes' },
  { title: 'Tipo de lesión', value: 'tipo_lesion' },
  { title: 'Motivo', value: 'motivo' }
]

// 🔹 Texto dinámico del título
const textoAgrupacion = computed(() => {
  const map = {
    causante_lesions: 'Causante de lesión',
    cuerpo_partes: 'Parte del cuerpo',
    tipo_lesion: 'Tipo de lesión',
    motivo: 'Motivo'
  }
  return map[tipoAgrupacion.value]
})

const formatoRangoTitulo = computed(() => {
  if (!fechaInicio.value && !fechaFin.value) return 'rango completo'
  if (fechaInicio.value && !fechaFin.value) return `desde ${fechaInicio.value}`
  if (!fechaInicio.value && fechaFin.value) return `hasta ${fechaFin.value}`
  return `${fechaInicio.value} a ${fechaFin.value}`
})

// 🎨 Generar color aleatorio
function getRandomColor() {
  const r = Math.floor(Math.random() * 255)
  const g = Math.floor(Math.random() * 255)
  const b = Math.floor(Math.random() * 255)
  return `rgba(${r}, ${g}, ${b}, 0.7)`
}

// 🔹 Función principal
function generarGrafica() {
  if (!props.dataComplete || props.dataComplete.length === 0) return

  // Filtrar por año o rango
  const dataFiltrada = props.dataComplete.filter(item => {
    const fecha = new Date(item.fecha_accidente)
    if (!usarRangoFechas.value) return fecha.getFullYear() === selectedYear.value

    const cumpleInicio = !fechaInicio.value || fecha >= new Date(fechaInicio.value)
    const cumpleFin = !fechaFin.value || fecha <= new Date(fechaFin.value)
    return cumpleInicio && cumpleFin
  })

  // Meses
  const mesesList = Array.from({ length: 12 }, (_, i) =>
    new Date(2025, i).toLocaleString('es-MX', { month: 'long' })
  )

  // Obtener agrupaciones dinámicamente
  const grupos = {}
  dataFiltrada.forEach(item => {
    const grupo = item[tipoAgrupacion.value]?.nombre || 'Sin especificar'
    if (!grupos[grupo]) grupos[grupo] = Array(12).fill(0)

    const mes = new Date(item.fecha_accidente).getMonth()
    grupos[grupo][mes]++
  })

  // Crear datasets
  const datasets = Object.entries(grupos).map(([nombre, valores]) => ({
    label: nombre,
    data: valores,
    backgroundColor: getRandomColor(),
    borderColor: 'rgba(0,0,0,0.2)',
    borderWidth: 1
  }))

  chartData.value = { labels: mesesList, datasets }
}

// 🧠 Reactividad
watch(
  [() => props.dataComplete, tipoAgrupacion, selectedYear, usarRangoFechas, fechaInicio, fechaFin],
  () => generarGrafica(),
  { deep: true, immediate: true }
)

onMounted(generarGrafica)
</script>
