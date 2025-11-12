<template>
    <v-container>
        <v-card elevation="1" class="pa-1">
            <v-card-text>
                <v-row>
                    <v-col cols="12" class="mx-auto">
                        <h4 class="mb-4 text-center" style="font-weight: 500; font-size: large;">
                            INDICADOR DÍAS SIN ACCIDENTE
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
                                        @input="filtrarPorFechas"
                                        @update:model-value="filtrarPorFechas"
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
                                        @input="filtrarPorFechas"
                                        @update:model-value="filtrarPorFechas"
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
                                        @input="filtrarPorAnio"
                                        @update:model-value="filtrarPorAnio"
                                    />
                                </v-col>
                            </template>
                        </v-row>

                        <v-divider class="my-6"></v-divider>

                        <!-- 🔹 Tabla departamentos con accidentes -->
                        <v-data-table
                            :headers="departamentoHeaders"
                            :items="departamentosConAccidentes"
                            class="elevation-10 text-center"
                            item-key="nombre"
                            dense
                            hover
                            multi-sort
                            :items-per-page="20"
                        >
                            <template #headers="{ columns }">
                                <tr>
                                    <th v-for="column in columns" :key="column.value">
                                        {{ column.text }}
                                    </th>
                                </tr>
                            </template>

                            <!-- 🔹 Chip con color del departamento -->
                            <template #item.nombre="{ item }">
                                <v-chip :color="item.color" text-color="white">
                                    {{ item.nombre }}
                                </v-chip>
                            </template>

                            <!-- 🔹 Chip con color según días sin accidente -->
                            <template #item.diasSinAccidente="{ item }">
                                <v-chip :color="getColor(item.diasSinAccidente)" text-color="white" small>
                                    {{ item.diasSinAccidente }}
                                </v-chip>
                            </template>

                            <!-- 🔹 Fila total -->
                            <template #body.append>
                                <tr class="bg-grey-lighten-3 font-weight-bold">
                                    <td class="text-end">TOTAL:</td>
                                    <td>{{ totalAccidentes }}</td>
                                    <td colspan="4"></td>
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
import { ref, onMounted, computed, watch } from 'vue'
import axios from 'axios'

interface Departamento {
    id: number
    nombre: string
    color?: string
}

interface Accidente {
    id: number
    idempleado: number
    iddepartamento: number
    descripcion: string
    fecha_accidente: string
}

const today = new Date()
const startOfYear = new Date(today.getFullYear(), 0, 1)
const days = Math.floor((today.getTime() - startOfYear.getTime()) / (1000 * 60 * 60 * 24)) + 1
const todayDay = today.toLocaleDateString()

// 🔹 Estado del switch
const filtroPorAnioActivo = ref(true)

// 🔹 Año de filtro
const anioFiltro = ref<number>(today.getFullYear())

// 🔹 Fechas de rango
const fechaInicio = ref<string>('')
const fechaFin = ref<string>('')

// Datos base
const departamentos = ref<Departamento[]>([])
const accidentes = ref<Accidente[]>([])
const accidentesFiltrados = ref<Accidente[]>([])

// Encabezados de tabla
const departamentoHeaders = [
    { text: 'Zona accidente', value: 'nombre' },
    { text: 'Accidentes', value: 'accidentes' },
    { text: 'Días', value: 'dias' },
    { text: 'Fecha Último Accidente', value: 'fechaUltimoAccidente' },
    { text: 'Día en Curso', value: 'diaEnCurso' },
    { text: 'Días Sin Accidente', value: 'diasSinAccidente' }
]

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
        console.error('Error fetching departamentos:', error)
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
        aplicarFiltro() // 🔹 Filtrar una vez cargados los datos
    } catch (error) {
        console.error('Error al cargar accidentes:', error)
    }
}

// 🔹 Aplica el filtro dependiendo del modo activo
const aplicarFiltro = () => {
    if (filtroPorAnioActivo.value) {
        filtrarPorAnio()
    } else {
        filtrarPorFechas()
    }
}

// 🔹 Filtrar los accidentes por año
const filtrarPorAnio = () => {
    accidentesFiltrados.value = accidentes.value.filter(a => {
        const fecha = new Date(a.fecha_accidente)
        return fecha.getFullYear() === anioFiltro.value
    })
}

// 🔹 Filtrar los accidentes por rango de fechas
const filtrarPorFechas = () => {
    if (!fechaInicio.value || !fechaFin.value) {
        accidentesFiltrados.value = accidentes.value
        return
    }

    const inicio = new Date(fechaInicio.value)
    const fin = new Date(fechaFin.value)

    accidentesFiltrados.value = accidentes.value.filter(a => {
        const fecha = new Date(a.fecha_accidente)
        return fecha >= inicio && fecha <= fin
    })
}

watch(filtroPorAnioActivo, aplicarFiltro)

const calcularDiasSinAccidente = (fechaUltimoAccidente: string | null) => {
    if (!fechaUltimoAccidente) return days
    const fecha = new Date(fechaUltimoAccidente)
    const diff = today.getTime() - fecha.getTime()
    return diff / (1000 * 60 * 60 * 24)
}

const departamentosConAccidentes = computed(() => {
    return departamentos.value.map(dep => {
        const depAccidentes = accidentesFiltrados.value.filter(a => a.iddepartamento === dep.id)
        const totalAccidentes = depAccidentes.length

        let fechaUltimo: string | null = null
        const colordep = dep.color || '#2196F3'

        if (depAccidentes.length > 0) {
            fechaUltimo = depAccidentes
                .map(a => a.fecha_accidente)
                .sort((a, b) => new Date(b).getTime() - new Date(a).getTime())[0]
        }

        const diasSinAcc = calcularDiasSinAccidente(fechaUltimo)

        return {
            nombre: dep.nombre,
            accidentes: totalAccidentes,
            dias: days,
            fechaUltimoAccidente: fechaUltimo,
            color: colordep,
            diaEnCurso: todayDay,
            diasSinAccidente: Number(Math.ceil(diasSinAcc))
        }
    })
})

const totalAccidentes = computed(() => {
    return departamentosConAccidentes.value.reduce((sum, dep) => sum + dep.accidentes, 0)
})

const getColor = (dias: number) => {
    if (dias > 200) return '#4CAF50'
    if (dias > 150) return '#8BC34A'
    if (dias > 100) return '#FFEB3B'
    if (dias > 50) return '#FF9800'
    return '#F44336'
}

onMounted(() => {
    fnGetDepartamentos()
    fnGetAccidentes()
})
</script>
