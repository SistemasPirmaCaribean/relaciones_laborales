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

              <!-- Filtro de cierre -->
              <v-col cols="12" sm="3">
                <v-select v-model="filtroCierre" :items="[
                  { title: 'Todos', value: 'todos' },
                  { title: 'Con cierre', value: 'conCierre' },
                  { title: 'Sin cierre', value: 'sinCierre' }
                ]" label="Filtrar por cierre" variant="outlined" density="compact"
                  @update:model-value="generarGrafica" />
              </v-col>
            </v-row>
            <!-- 🔹 Controles -->
            <v-row class="mb-4" align="center" justify="center" dense>

              <!-- Año -->
              <v-col cols="12" sm="3" v-if="!usarRangoFechas">
                <v-number-input v-model.number="selectedYear" variant="outlined" label="Año" type="number" :min="2000"
                  :max="2100" density="comfortable" @update:model-value="generarGrafica" />
              </v-col>

              <!-- Rango de fechas -->
              <v-col cols="12" sm="3" v-if="usarRangoFechas">
                <v-text-field v-model="fechaInicio" label="Fecha inicio" type="date" variant="outlined"
                  density="compact" @change="generarGrafica" clearable/>
              </v-col>

              <v-col cols="12" sm="3" v-if="usarRangoFechas">
                <v-text-field v-model="fechaFin" label="Fecha fin" type="date" variant="outlined" density="compact"
                  @change="generarGrafica" clearable/>
              </v-col>


            </v-row>

            <!-- 🔹 Título -->
            <h4 class="mb-4 text-center" style="font-weight: 500; font-size: large;">
              ACCIDENTES POR ZONA EN CADA MES —
              {{ usarRangoFechas ? formatoRangoTitulo : selectedYear }}
            </h4>

            <!-- 📊 Gráfica -->
            <Bar :data="chartData" :options="chartOptions" style="max-height: 400px;" />

            <!-- 📋 Tabla -->
            <!-- <v-table density="comfortable" class="mt-4 text-center">
              <thead>
                <tr>
                  <th>Departamento</th>
                  <th v-for="(mes, index) in meses" :key="index" class="text-center">
                    {{ mes }}
                  </th>
                  <th>Total</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(fila, index) in tablaDatos" :key="index">
                  <td>
                    <span class="fw-bold px-2 py-1 rounded" :style="{
                      backgroundColor: fila.color,
                      color: 'white'
                    }">
                      {{ fila.departamento }}
                    </span>
                  </td>
                  <td v-for="(valor, i) in fila.meses" :key="i">{{ valor }}</td>
                  <td class="fw-bold">{{fila.meses.reduce((a, b) => a + b, 0)}}</td>
                </tr>
              </tbody>
            </v-table> -->
          </v-col>
        </v-row>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script lang="ts" setup>
import { ref, onMounted, watch, computed } from 'vue'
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

const props = defineProps<{
  dataComplete: Array<any>
}>()

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale)

// 📊 Variables principales
const chartData = ref<{ labels: string[]; datasets: any[] }>({
  labels: [],
  datasets: []
})

const chartOptions = {
  responsive: true,
  scales: {
    y: {
      beginAtZero: true,
      ticks: { stepSize: 1 },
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
const filtroCierre = ref('todos')

// 🔹 Tabla y colores
const meses = ref<string[]>([])
const tablaDatos = ref<Array<{ departamento: string; meses: number[]; color: string }>>([])
const coloresPorDepto = ref<Record<string, string>>({})

// 🔹 Texto del título
const formatoRangoTitulo = computed(() => {
  if (!fechaInicio.value && !fechaFin.value) return 'Rango completo'
  if (fechaInicio.value && !fechaFin.value) return `Desde ${fechaInicio.value}`
  if (!fechaInicio.value && fechaFin.value) return `Hasta ${fechaFin.value}`
  return `${fechaInicio.value} a ${fechaFin.value}`
})

// 🎨 Generar color aleatorio
function getRandomColor() {
  const r = Math.floor(Math.random() * 255)
  const g = Math.floor(Math.random() * 255)
  const b = Math.floor(Math.random() * 255)
  return `rgba(${r}, ${g}, ${b}, 0.7)`
}

// 🔹 Generar gráfica y tabla
function generarGrafica() {
  if (!props.dataComplete || props.dataComplete.length === 0) return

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

  const mesesList = Array.from({ length: 12 }, (_, i) => {
    const fecha = new Date(2025, i)
    return fecha.toLocaleString('es-MX', { month: 'long' })
  })

  const departamentos = Array.from(
    new Map(
      dataFiltrada.map(item => [item.departamento.nombre, item.departamento.color])
    )
  )

  const datasets = departamentos.map(([depto, color]) => {
    if (!coloresPorDepto.value[depto]) {
      coloresPorDepto.value[depto] = color || getRandomColor()
    }

    const accidentesPorMes = mesesList.map((_, index) => {
      return dataFiltrada.filter(item => {
        const fecha = new Date(item.fecha_accidente)
        return item.departamento.nombre === depto && fecha.getMonth() === index
      }).length
    })

    return {
      label: depto,
      data: accidentesPorMes,
      backgroundColor: coloresPorDepto.value[depto],
      borderColor: 'rgba(0, 0, 0, 0.4)',
      borderWidth: 1
    }
  })

  chartData.value = { labels: mesesList, datasets }

  // 📋 Generar tabla
  meses.value = mesesList
  tablaDatos.value = departamentos.map(([depto, color]) => {
    const conteos = mesesList.map((_, index) =>
      dataFiltrada.filter(item => {
        const fecha = new Date(item.fecha_accidente)
        return item.departamento.nombre === depto && fecha.getMonth() === index
      }).length
    )

    if (!coloresPorDepto.value[depto]) {
      coloresPorDepto.value[depto] = color || getRandomColor()
    }

    return {
      departamento: depto,
      meses: conteos,
      color: coloresPorDepto.value[depto]
    }
  })
}

// 🔄 Reactividad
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
