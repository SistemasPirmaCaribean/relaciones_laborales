<template>
  <v-container>
    <v-card elevation="1" class="pa-1">
      <v-card-text>
        <v-row>
          <v-col cols="12">

            <v-row class="mb-4" align="center" justify="center">
              <v-col cols="12" md="4" class="text-center">
                <v-switch v-model="usarRangoFechas" color="primary" inset label="Usar rango de fechas"
                  @change="generarGrafica" />
              </v-col>

              <v-divider vertical class="mx-4" />

              <v-col cols="12" sm="3">
                <v-select v-model="filtroCierre" :items="[
                  { title: 'Todos', value: 'todos' },
                  { title: 'Con cierre', value: 'conCierre' },
                  { title: 'Sin cierre', value: 'sinCierre' }
                ]" label="Filtrar por cierre" variant="outlined" density="compact"
                  @update:model-value="generarGrafica" />
              </v-col>
            </v-row>

            <!-- 🔹 Filtros -->
            <v-row class="mb-4" align="center" justify="center" dense>

              <!-- 🔹 Filtro por año -->
              <v-col cols="12" sm="3" v-if="!usarRangoFechas">
                <v-number-input v-model.number="selectedYear" label="Año" type="number" variant="outlined"
                  density="compact" :min="2000" :max="2100" @update:model-value="generarGrafica" />
              </v-col>

              <!-- 🔹 Filtro por rango de fechas -->
              <v-col cols="12" sm="3" v-if="usarRangoFechas">
                <v-text-field v-model="fechaInicio" label="Fecha inicio" type="date" variant="outlined"
                  density="compact" @change="generarGrafica" clearable />
              </v-col>

              <v-col cols="12" sm="3" v-if="usarRangoFechas">
                <v-text-field v-model="fechaFin" label="Fecha fin" type="date" variant="outlined" density="compact"
                  @change="generarGrafica" clearable />
              </v-col>
            </v-row>

            <!-- 🔹 Título -->
            <h4 class="mb-4 text-center" style="font-weight: 500; font-size: large;">
              ACCIDENTES POR PROCESO — {{ usarRangoFechas ? formatoRangoTitulo : selectedYear }}
            </h4>

            <!-- 🔹 Gráfica -->
            <Bar :data="chartData" :options="chartOptions" style="max-height: 400px;" />
          </v-col>
        </v-row>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script lang="ts" setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale } from 'chart.js'
import { Bar } from 'vue-chartjs'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

const props = defineProps<{
  dataComplete: Array<any>
}>()

// 📊 Datos del gráfico
const chartData = ref<{ labels: string[]; datasets: any[] }>({
  labels: [],
  datasets: []
})

const chartOptions = {
  responsive: true,
  plugins: {
    legend: { position: 'bottom' },
    tooltip: {
      callbacks: {
        label: (context: any) => `${context.dataset.label}: ${context.raw} accidentes`
      }
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      ticks: { stepSize: 1 },
      title: { display: true, text: 'Número de Accidentes' }
    },
    x: {
      title: { display: true, text: 'Proceso' }
    }
  }
}

// 🔹 Variables de filtro
const selectedYear = ref<number>(new Date().getFullYear())
const usarRangoFechas = ref<boolean>(false)
const fechaInicio = ref<string>('')
const fechaFin = ref<string>('')
const filtroCierre = ref<string>('todos')

// 🔹 Texto dinámico del título cuando se usa rango
const formatoRangoTitulo = computed(() => {
  if (!fechaInicio.value && !fechaFin.value) return 'Rango completo'
  if (fechaInicio.value && !fechaFin.value) return `Desde ${fechaInicio.value}`
  if (!fechaInicio.value && fechaFin.value) return `Hasta ${fechaFin.value}`
  return `${fechaInicio.value} a ${fechaFin.value}`
})

// 🔹 Función para generar color aleatorio
function getRandomColor() {
  const r = Math.floor(Math.random() * 255)
  const g = Math.floor(Math.random() * 255)
  const b = Math.floor(Math.random() * 255)
  return `rgba(${r}, ${g}, ${b}, 0.7)`
}

// 🔹 Generar la gráfica con filtros
function generarGrafica() {
  if (!props.dataComplete || props.dataComplete.length === 0) {
    console.warn('⚠️ No hay datos para graficar aún')
    return
  }

  // 🔸 Filtrado de datos
  const dataFiltrada = props.dataComplete.filter(item => {
    const fecha = new Date(item.fecha_accidente)
    let cumple = true

    if (!usarRangoFechas.value) {
      cumple = fecha.getFullYear() === Number(selectedYear.value)
    } else {
      const cumpleInicio = !fechaInicio.value || fecha >= new Date(fechaInicio.value)
      const cumpleFin = !fechaFin.value || fecha <= new Date(fechaFin.value)
      cumple = cumpleInicio && cumpleFin
    }

    if (filtroCierre.value === 'conCierre') return cumple && !!item.cierre
    if (filtroCierre.value === 'sinCierre') return cumple && !item.cierre
    return cumple
  })

  // 🔸 Obtener procesos únicos (si no tiene empleado, se agrupa en "SIN PROCESO")
  const procesos = Array.from(
    new Map(
      dataFiltrada.map(item => {
        let nombreProceso = item.empleado?.proceso?.descr || 'Externo'
        const color = item.empleado?.proceso ? getRandomColor() : '#999999'

        // ✅ Añadir “ - BREMEN” si el empleado pertenece a compañía 2
        if (item.empleado?.idcia === 2) {
          nombreProceso += ' - BREMEN'
        }

        return [nombreProceso, color]
      })
    )
  )

  // 🔸 Contar accidentes por proceso
  const accidentesPorProceso = procesos.map(([nombre]) =>
    dataFiltrada.filter(item => {
      let proc = item.empleado?.proceso?.descr || 'Externo'
      if (item.empleado?.idcia === 2) {
        proc += ' - BREMEN'
      }
      return proc === nombre
    }).length
  )

  // 🔸 Colores
  const colores = procesos.map(([, color]) => color || getRandomColor())

  chartData.value = {
    labels: procesos.map(([nombre]) => nombre),
    datasets: [
      {
        label: usarRangoFechas.value
          ? `Accidentes (${formatoRangoTitulo.value})`
          : `Accidentes — ${selectedYear.value}`,
        data: accidentesPorProceso,
        backgroundColor: colores,
        borderColor: 'rgba(0, 0, 0, 0.5)',
        borderWidth: 1
      }
    ]
  }
}

// 🔄 Watchers para actualizar cuando cambian datos o filtros
watch(
  () => props.dataComplete,
  (newVal) => {
    if (newVal && newVal.length > 0) generarGrafica()
  },
  { immediate: true, deep: true }
)

watch([usarRangoFechas, fechaInicio, fechaFin, selectedYear, filtroCierre], () => generarGrafica())

onMounted(() => generarGrafica())

</script>

<style scoped>
.v-select,
.v-text-field,
.v-number-input,
.v-switch {
  width: 100%;
}
</style>
