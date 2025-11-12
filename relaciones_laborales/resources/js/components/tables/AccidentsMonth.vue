<template>
  <v-container>
    <v-card elevation="1" class="pa-1">
      <v-card-text>
        <v-row>
          <v-col cols="12" class="mx-auto">
            <h4 class="mb-4 text-center" style="font-weight: 500; font-size: large;">
              INDICADOR DÍAS SIN ACCIDENTE POR MES — {{ anioFiltro }}
            </h4>

            <!-- 🔹 Switch para elegir tipo de filtro -->
            <v-row class="mb-4" align="center" justify="center">
              <v-col cols="12" md="4" class="text-center">
                <v-switch
                  v-model="filtroPorAnioActivo"
                  label="Filtrar por Año"
                  inset
                  color="primary"
                ></v-switch>
              </v-col>
            </v-row>

            <!-- 🔹 Campos de filtro -->
            <v-row class="mb-4" justify="center">
              <!-- Filtro por rango -->
              <template v-if="!filtroPorAnioActivo">
                <v-col cols="12" md="4">
                  <v-text-field
                    v-model="fechaInicio"
                    label="Fecha de Inicio"
                    type="date"
                    variant="outlined"
                    density="compact"
                    @input="generarTabla"
                    @update:model-value="generarTabla"
                    clearable
                  />
                </v-col>
                <v-col cols="12" md="4">
                  <v-text-field
                    v-model="fechaFin"
                    label="Fecha de Fin"
                    type="date"
                    variant="outlined"
                    density="compact"
                    @input="generarTabla"
                    @update:model-value="generarTabla"
                    clearable
                  />
                </v-col>
              </template>

              <!-- Filtro por año -->
              <template v-else>
                <v-col cols="12" md="4">
                  <v-number-input
                    v-model.number="anioFiltro"
                    label="Año"
                    type="number"
                    variant="outlined"
                    density="compact"
                    :min="2000"
                    :max="2100"
                    @input="generarTabla"
                    @update:model-value="generarTabla"
                  />
                </v-col>
              </template>
            </v-row>

            <v-divider class="my-6"></v-divider>

            <!-- 🔹 DataTable -->
            <v-data-table
              :headers="headers"
              :items="tablaDatos"
              class="elevation-10 text-center tabla-padding"
              density="comfortable"
              fixed-header
              hover
              dense
              multi-sort
              :items-per-page="20"
            >
              <!-- 🔹 Departamento con color -->
              <template #item.departamento="{ item }">
                <v-chip :color="item.color" dark>
                  {{ item.departamento }}
                </v-chip>
              </template>

              <!-- 🔹 Mostrar chip por cada mes -->
              <template v-for="mes in meses" #[`item.${mes}`]="{ item }" :key="mes">
                <td>
                  <div v-if="item[mes] > 0">
                    <v-chip :color="getColor(item[mes])" dark size="small">
                      {{ item[mes] }}
                    </v-chip>
                  </div>
                  <div v-else>
                    <span>-</span>
                  </div>
                </td>
              </template>

              <!-- 🔹 Fila de totales -->
              <template #body.append>
                <tr class="fw-bold bg-grey-lighten-3 text-center">
                  <td>Total</td>
                  <td v-for="(total, i) in totalesPorMes" :key="'total-' + i">
                    <div v-if="total > 0">
                      <v-chip :color="getColor(total)" dark size="small">
                        {{ total }}
                      </v-chip>
                    </div>
                    <div v-else>
                      <span>0</span>
                    </div>
                  </td>
                </tr>
              </template>
            </v-data-table>
          </v-col>
        </v-row>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script lang="ts" setup>
import { ref, onMounted, watch } from 'vue'
import axios from 'axios'

interface Departamento {
  id: number
  nombre: string
  color?: string
}

interface Accidente {
  id: number
  iddepartamento: number
  descripcion: string
  fecha_accidente: string
}

const filtroPorAnioActivo = ref(true)
const anioFiltro = ref<number>(new Date().getFullYear())
const fechaInicio = ref<string>('')
const fechaFin = ref<string>('')

const departamentos = ref<Departamento[]>([])
const accidentes = ref<Accidente[]>([])
const meses = ref<string[]>([])
const tablaDatos = ref<Array<{ departamento: string; color: string; [key: string]: any }>>([])
const totalesPorMes = ref<number[]>([])
const headers = ref<any[]>([])

const getRandomColor = () => {
  const r = Math.floor(Math.random() * 255)
  const g = Math.floor(Math.random() * 255)
  const b = Math.floor(Math.random() * 255)
  return `rgba(${r}, ${g}, ${b}, 0.7)`
}

const getColor = (accidentes: number) => {
  if (accidentes <= 2) return 'green'
  if (accidentes <= 5) return 'orange'
  return 'red'
}

const fnGetDepartamentos = async () => {
  try {
    const response = await axios.get('/api/departamentos', {
      params: {
        cia: JSON.parse(localStorage.getItem('user') || '{}').idcia
      },
      headers: {
        Authorization: `Bearer ${localStorage.getItem('api_token')}`
      }
    })
    departamentos.value = response.data
  } catch (error) {
    console.error('Error al obtener departamentos:', error)
  }
}

const fnGetAccidentes = async () => {
  try {
    const response = await axios.get('/api/accidentes', {
      params: {
        cia: localStorage.getItem('user')
          ? JSON.parse(localStorage.getItem('user')!).idcia
          : null
      },
      headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${localStorage.getItem('api_token')}`
      }
    })
    accidentes.value = response.data
    generarTabla()
  } catch (error) {
    console.error('Error al obtener accidentes:', error)
  }
}

const generarTabla = () => {
  if (departamentos.value.length === 0 || accidentes.value.length === 0) return

  // 🔹 Filtro por año o por rango
  let accidentesFiltrados = []
  if (filtroPorAnioActivo.value) {
    const year = Number(anioFiltro.value)
    accidentesFiltrados = accidentes.value.filter(acc => {
      const fecha = new Date(acc.fecha_accidente)
      return fecha.getFullYear() === year
    })
  } else if (fechaInicio.value && fechaFin.value) {
    const inicio = new Date(fechaInicio.value)
    const fin = new Date(fechaFin.value)
    accidentesFiltrados = accidentes.value.filter(acc => {
      const fecha = new Date(acc.fecha_accidente)
      return fecha >= inicio && fecha <= fin
    })
  } else {
    accidentesFiltrados = accidentes.value
  }

  const year = Number(anioFiltro.value)
  meses.value = Array.from({ length: 12 }, (_, i) => {
    const fecha = new Date(year, i)
    return fecha.toLocaleString('es-MX', { month: 'long' })
  })

  headers.value = [
    { title: 'Zonas accidente', key: 'departamento', align: 'start' },
    ...meses.value.map(mes => ({ title: mes, key: mes, align: 'center' }))
  ]

  tablaDatos.value = departamentos.value.map(dep => {
    const fila: any = {
      departamento: dep.nombre,
      color: dep.color || getRandomColor()
    }

    meses.value.forEach((_, mesIndex) => {
      const conteo = accidentesFiltrados.filter(acc => {
        const fecha = new Date(acc.fecha_accidente)
        return (
          acc.iddepartamento === dep.id &&
          fecha.getFullYear() === year &&
          fecha.getMonth() === mesIndex
        )
      }).length
      fila[meses.value[mesIndex]] = conteo
    })

    return fila
  })

  totalesPorMes.value = meses.value.map(mes =>
    tablaDatos.value.reduce((sum, fila) => sum + (fila[mes] || 0), 0)
  )
}

watch(filtroPorAnioActivo, generarTabla)

onMounted(async () => {
  await fnGetDepartamentos()
  await fnGetAccidentes()
})
</script>

<style scoped>
.tabla-padding td,
.tabla-padding th {
  padding-top: 15.2px !important;
  padding-bottom: 15.2px !important;
  padding-left: 0 !important;
  padding-right: 0 !important;
}
</style>
