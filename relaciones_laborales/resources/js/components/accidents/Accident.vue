<template>
    <v-container>
        <!-- Tabla siempre visible -->

        <v-card>
            <v-card-title>
                Lista de Accidentes
                <v-spacer></v-spacer>
                <v-btn color="primary" @click="openForm()">Agregar</v-btn>
            </v-card-title>
            <v-card flat>
                <v-row class="mb-4 mt-4" align="center" justify="space-between">

                    <v-col cols="12" sm="3">
                        <v-text-field v-model="fechaInicio" label="Fecha inicio" type="date"
                            variant="outlined"></v-text-field>
                    </v-col>

                    <v-col cols="12" sm="3">
                        <v-text-field v-model="fechaFin" label="Fecha fin" type="date"
                            variant="outlined"></v-text-field>
                    </v-col>

                    <v-col cols="12" sm="3">
                        <v-select v-model="filtroCierre" :items="[
                            { title: 'Todos', value: 'todos' },
                            { title: 'Con cierre', value: 'con' },
                            { title: 'Sin cierre', value: 'sin' },
                        ]" label="Filtrar por cierre" variant="outlined"></v-select>
                    </v-col>
                </v-row>
                <v-card-title class="d-flex align-center pe-2">
                    <v-icon icon="mdi-account-alert"></v-icon> &nbsp;
                    Accidentes

                    <v-spacer></v-spacer>



                    <v-text-field v-model="search" density="compact" label="Search" prepend-inner-icon="mdi-magnify"
                        variant="outlined" flat hide-details></v-text-field>
                </v-card-title>
                <!-- 🔍 Barra de filtros -->


                <v-divider></v-divider>
                <!-- 🧾 Tabla de datos -->
                <v-data-table v-model:search="search" :headers="headers" :items="filteredItems" :loading="loading"
                    loading-text="Cargando datos..." item-key="id" class="elevation-1" multi-sort>
                    <!-- Columna de acciones -->
                    <template #item.actions="{ item }">
                        <div class="d-flex gap-2">

                            <!-- BOTON PARA ACTUALIZAR FOTO -->
                            <v-btn size="x-small" color="purple" icon :disabled="!!item.url_foto"
                                @click="openFormUpdatePhoto(item.id); Object.assign(editedItem, item)">
                                <v-icon small>mdi-camera</v-icon>
                                <v-tooltip activator="parent" location="top">Actualizar Foto</v-tooltip>
                            </v-btn>

                            <v-btn size="x-small" color="blue" icon
                                :disabled="item.tipo_st7 && item.fecha_st7 && item.calificacion_st7"
                                @click="openFormST7(); Object.assign(editedItem, item)">
                                <v-icon small>mdi-pencil</v-icon>
                                <v-tooltip activator="parent" location="top">Agregar ST-7</v-tooltip>
                            </v-btn>

                            <v-btn size="x-small" color="info" icon
                                @click="openFormPlanAccion(item.id); Object.assign(editedItem, item)">
                                <v-icon small>mdi-file-document-edit</v-icon>
                                <v-tooltip activator="parent" location="top">Plan de Acción</v-tooltip>
                            </v-btn>

                            <v-btn size="x-small" color="green" icon :disabled="!!item.cierre"
                                @click="openFormCierre(item)">
                                <v-icon small>mdi-check-circle</v-icon>
                                <v-tooltip activator="parent" location="top">Cerrar Accidente</v-tooltip>
                            </v-btn>

                            <v-btn size="x-small" color="orange" icon :disabled="item.tipo_st2"
                                @click="openFormUpdateST2(item.id); Object.assign(editedItem, item)">
                                <v-icon small>mdi-pencil</v-icon>
                                <v-tooltip activator="parent" location="top">Actualizar ST-2</v-tooltip>
                            </v-btn>
                        </div>
                    </template>

                    <!-- Columna de foto -->
                    <template #item.url_foto="{ item }">
                        <v-img v-if="'storage/' + item.url_foto" :src="'storage/' + item.url_foto" max-width="50"
                            max-height="50" contain class="cursor-pointer" @click="openImage(item.url_foto)"></v-img>
                        <span v-else>No hay foto</span>
                    </template>

                    <!-- Columna de st-7 -->
                    <template #item.st_7="{ item }">
                        <v-icon v-if="item.st_7 === 1 || item.st_7 === true" color="green">mdi-check-circle</v-icon>
                        <v-icon v-else color="red">mdi-close-circle</v-icon>
                    </template>

                    <!-- Columna de antigüedad -->
                    <template #item.empleado.fecha_ingreso="{ item }">
                        <span v-if="item.empleado && item.empleado.fecha_ingreso">
                            {{ calcularAntiguedad(item.empleado.fecha_ingreso) }}
                        </span>
                        <span v-else-if="item.personal_externo">Personal Externo</span>
                        <span v-else>N/A</span>
                    </template>

                    <!-- Columna de nombre completo -->
                    <template #item.empleado.nombrecompleto="{ item }">
                        <span v-if="item.idpersonal_externos">
                            {{ item.personal_externo.nombre_personal }}
                        </span>
                        <span v-else>
                            {{ item.empleado.nombrecompleto }}
                        </span>
                    </template>

                    <!-- Columna de código -->
                    <template #item.empleado.codigoempleado="{ item }">
                        <span v-if="item.idpersonal_externos">
                            S/N
                        </span>
                        <span v-else>
                            {{ item.empleado.codigoempleado }}
                        </span>
                    </template>

                    <!--  Columna para saber si es externo -->
                    <template #item.externo="{ item }">
                        <span v-if="item.idpersonal_externos">
                            <v-chip color="blue" dark>Sí &nbsp;
                                <span v-if="item.personal_externo.grupo"> (Del grupo)</span>
                                <span v-else></span>
                            </v-chip>
                        </span>
                        <span v-else>
                            <v-chip color="grey" dark>No</v-chip>
                        </span>
                    </template>

                    <template #header.actions="{ header }">
                        <div class="d-flex align-center">
                            <span class="me-2">Acciones</span>
                            <v-spacer></v-spacer>
                            <!-- Botón de ayuda -->
                            <v-menu>

                                <template #activator="{ props }">
                                    <v-icon v-bind="props" size="small" color="primary" class="cursor-pointer">
                                        mdi-help-circle-outline
                                    </v-icon>
                                </template>

                                <!-- Lista de íconos con descripción -->
                                <v-list>
                                    <v-list-item>
                                        <v-list-item-icon>
                                            <v-icon color="blue">mdi-pencil</v-icon>
                                        </v-list-item-icon>
                                        <v-list-item-title>Asignar ST-7</v-list-item-title>
                                    </v-list-item>

                                    <v-list-item>
                                        <v-list-item-icon>
                                            <v-icon color="info">mdi-file-document-edit</v-icon>
                                        </v-list-item-icon>
                                        <v-list-item-title>Plan de Acción</v-list-item-title>
                                    </v-list-item>

                                    <v-list-item>
                                        <v-list-item-icon>
                                            <v-icon color="green">mdi-check-circle</v-icon>
                                        </v-list-item-icon>
                                        <v-list-item-title>Dar cierre al accidente</v-list-item-title>
                                    </v-list-item>

                                    <v-list-item>
                                        <v-list-item-icon>
                                            <v-icon color="orange">mdi-check-circle</v-icon>
                                        </v-list-item-icon>
                                        <v-list-item-title>Dar cierre al accidente</v-list-item-title>
                                    </v-list-item>
                                </v-list>
                            </v-menu>
                        </div>
                    </template>

                </v-data-table>
            </v-card>

            <!-- Dialog para mostrar la imagen en grande -->
            <v-dialog v-model="dialogImage" max-width="800px">
                <v-card>
                    <v-card-title class="d-flex align-center justify-space-between">
                        <span class="text-h5">Foto del Accidente</span>
                        <v-spacer></v-spacer>
                        <v-btn icon @click="dialogImage = false">
                            <v-icon>mdi-close</v-icon>
                        </v-btn>
                    </v-card-title>
                    <v-card-text class="d-flex justify-center">
                        <v-img :src="'storage/' + selectedImage" max-width="100%" max-height="80vh" contain></v-img>
                    </v-card-text>
                </v-card>
            </v-dialog>

        </v-card>

        <!-- Modal / Dialog -->
        <v-dialog v-model="dialog" width="80%" max-width="1300px">

            <v-card>
                <v-card-title class="d-flex align-center justify-space-between">
                    <span class="text-h5">
                        {{ editedItem.id ? 'Editar' : 'Agregar' }} Accidente
                    </span>

                    <!-- Este spacer empuja el botón a la derecha -->
                    <v-spacer></v-spacer>

                    <v-btn icon @click="closeForm()">
                        <v-icon>mdi-close</v-icon>
                    </v-btn>
                </v-card-title>

                <v-card-text>
                    <v-form ref="formRef" v-model="valid">
                        <v-expansion-panels multiple v-model="panelActivo">
                            <!-- Sección 1: Información del empleado -->
                            <v-expansion-panel>
                                <v-expansion-panel-title class="bg-blue-lighten-4">
                                    <span class="font-weight-bold text-black">Información del Empleado
                                        <span>*</span>
                                        (obligatorio)</span>
                                </v-expansion-panel-title>
                                <v-expansion-panel-text>
                                    <v-row>
                                        <v-col cols="12" md="6">
                                            <v-switch v-model="editedItem.personal_externo" label="¿Personal Externo?"
                                                inset :true-value="1" :false-value="0" color="primary" />
                                        </v-col>

                                        <v-col cols="12" md="6">
                                            <v-switch v-model="editedItem.grupo" label="¿Del grupo?" inset
                                                :true-value="1" :false-value="0" color="primary"
                                                v-if="editedItem.personal_externo === 1 || editedItem.personal_externo === true" />
                                        </v-col>

                                        <v-col cols="12" md="6">
                                            <v-text-field v-model="editedItem.empresa"
                                                label="Empresa del Personal Externo" variant="outlined" clearable
                                                v-if="editedItem.personal_externo === 1 || editedItem.personal_externo === true"
                                                :rules="[v => !!v || 'La empresa del personal externo es requerida']"
                                                required />
                                        </v-col>

                                        <v-col cols="12" md="6">
                                            <v-text-field v-model="editedItem.nombre_personal"
                                                label="Nombre del Personal Externo" variant="outlined" clearable
                                                v-if="editedItem.personal_externo === 1 || editedItem.personal_externo === true"
                                                :rules="[v => !!v || 'El nombre del personal externo es requerido']"
                                                required />
                                        </v-col>

                                        <v-col cols="12" md="6">
                                            <v-text-field v-model="editedItem.puesto"
                                                label="Puesto del Personal Externo" variant="outlined" clearable
                                                v-if="editedItem.personal_externo === 1 || editedItem.personal_externo === true"
                                                :rules="[v => !!v || 'El puesto del personal externo es requerido']"
                                                required />
                                        </v-col>
                                    </v-row>
                                    <v-row
                                        v-if="editedItem.personal_externo === 0 || editedItem.personal_externo === false">

                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.idempleado" variant="outlined"
                                                hint="Buscar por nombre o código" persistent-hint
                                                :items="empleados.map(e => ({ ...e, display: `(${e.codigoempleado}) ${e.nombrecompleto}` }))"
                                                clearable label="Empleado" item-title="display" item-value="idempleado"
                                                @update:model-value="fnAsignarEmpleado"
                                                :rules="[v => !!v || 'Selecciona un empleado']" required />
                                        </v-col>
                                        <!-- Campos para solo exhibir información -->
                                        <!-- Campos informativos de proceso y subproceso -->
                                        <v-col cols="12" md="6">
                                            <v-text-field v-model="editedItem.proceso" label="Proceso"
                                                variant="outlined" disabled />
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-text-field v-model="editedItem.subproceso" label="Subproceso"
                                                variant="outlined" disabled />
                                        </v-col>
                                    </v-row>
                                    <v-row>
                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.iddepartamento" :items="departamentos"
                                                clearable hint="Lugar del siniestro" persistent-hint variant="outlined"
                                                label="Zona de Siniestro" item-title="nombre" item-value="id"
                                                :rules="[v => !!v || 'Selecciona un departamento']" required />
                                        </v-col>
                                    </v-row>
                                </v-expansion-panel-text>
                            </v-expansion-panel>

                            <!-- Sección 2: Detalles del accidente -->
                            <v-expansion-panel>
                                <v-expansion-panel-title class="bg-green-lighten-4">
                                    <span class="font-weight-bold text-black">Detalles del Accidente <span>*</span>
                                        (obligatorio)</span>
                                </v-expansion-panel-title>
                                <v-expansion-panel-text>
                                    <v-row>
                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.idmotivo" :items="motivos" clearable
                                                hint="Motivo del accidente" persistent-hint variant="outlined"
                                                label="Motivo del Accidente" item-title="nombre" item-value="id"
                                                :rules="[v => !!v || 'Selecciona un motivo']" required />
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.idtipo_lesion" :items="tiposLesion"
                                                clearable hint="Tipo de lesión" persistent-hint variant="outlined"
                                                label="Tipo de Lesión" item-title="nombre" item-value="id"
                                                :rules="[v => !!v || 'Selecciona un tipo de lesión']" required />
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.idcuerpo_partes" :items="cuerpoPartes"
                                                clearable hint="Parte del cuerpo lesionada" persistent-hint
                                                variant="outlined" label="Cuerpo / Parte" item-title="nombre"
                                                item-value="id" :rules="[v => !!v || 'Selecciona una parte del cuerpo']"
                                                required />
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.idcausante_lesion"
                                                :items="causantesLesion" clearable hint="Causante del accidente"
                                                persistent-hint variant="outlined" label="Causante del Accidente"
                                                item-title="nombre" item-value="id"
                                                :rules="[v => !!v || 'Selecciona un causante']" required />
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-textarea v-model="editedItem.descripcion" label="Descripción" clearable
                                                hint="Descripción del accidente" persistent-hint variant="outlined"
                                                :rules="[v => !!v || 'La descripción es requerida']" required />
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-file-input hint="Selecciona una foto del accidente" persistent-hint
                                                accept="image/png, image/jpeg, image/bmp" label="Foto"
                                                variant="outlined" clearable v-model="editedItem.foto"
                                                prepend-icon="mdi-camera" />
                                        </v-col>
                                    </v-row>
                                </v-expansion-panel-text>
                            </v-expansion-panel>

                            <!-- Sección 3: Fechas -->
                            <v-expansion-panel>
                                <v-expansion-panel-title class="bg-purple-lighten-4">
                                    <span class="font-weight-bold text-black">Fechas y Horarios <span>*</span>
                                        (obligatorio)</span>
                                </v-expansion-panel-title>
                                <v-expansion-panel-text>
                                    <v-row>
                                        <v-col cols="12" md="6">
                                            <v-container>
                                                <v-row justify="space-around">
                                                    <v-date-picker v-model="editedItem.fecha_accidente" elevation="15"
                                                        :rules="[(v: unknown) => !!v || 'La fecha del accidente es requerida']"
                                                        color="primary" />
                                                </v-row>
                                            </v-container>
                                        </v-col>
                                        <v-col cols="12" md="6">
                                            <v-time-picker v-model="editedItem.hora_accidente" elevation="15"
                                                :rules="[(v: unknown) => !!v || 'La hora del accidente es requerida']"
                                                color="primary" />
                                        </v-col>
                                    </v-row>
                                </v-expansion-panel-text>
                            </v-expansion-panel>
                        </v-expansion-panels>
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="closeForm()">Cancelar</v-btn>
                    <v-btn color="primary" text @click="submitForm()">Guardar</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para agregar un ST7 -->
        <!-- Modal / Dialog -->
        <v-dialog v-model="dialogST7" width="80%" max-width="1300px">
            <v-card>
                <v-card-title class="d-flex align-center justify-space-between">
                    <span class="text-h5">
                        {{ editedItem.id ? 'Editar' : 'Agregar' }} Accidente
                    </span>

                    <!-- Este spacer empuja el botón a la derecha -->
                    <v-spacer></v-spacer>

                    <v-btn icon @click="closeFormST7()">
                        <v-icon>mdi-close</v-icon>
                    </v-btn>
                </v-card-title>


                <v-card-text>
                    <v-form ref="formRef" v-model="valid">
                        <v-expansion-panels multiple v-model="panelActivo">
                            <!-- Sección 1: Información del empleado -->
                            <v-expansion-panel>
                                <v-expansion-panel-title class="bg-blue-lighten-4">
                                    <span class="font-weight-bold text-black">Parte 1 del ST-7
                                        <span>*</span>
                                        (obligatorio)</span>
                                </v-expansion-panel-title>
                                <v-expansion-panel-text>
                                    <v-row>
                                        <v-col cols="12" md="6">
                                            <v-switch v-model="editedItem.st_7" label="¿Se generó ST-7?" inset
                                                :true-value="1" :false-value="0" color="primary" />
                                        </v-col>
                                        <v-divider></v-divider>
                                        <v-col cols="12" md="6"
                                            v-if="editedItem.st_7 === 1 || editedItem.st_7 === true">
                                            <v-autocomplete v-model="editedItem.idtipo_st7" variant="outlined"
                                                hint="Selecciona el tipo" persistent-hint :items="tipost7" clearable
                                                label="Tipo de ST-7" item-title="nombre" item-value="id"
                                                :rules="[v => !!v || 'Selecciona un empleado']" required />
                                        </v-col>

                                        <v-col cols="12" md="6"
                                            v-if="editedItem.st_7 === 1 || editedItem.st_7 === true">
                                            <v-container>
                                                <v-row justify="space-around">
                                                    <v-date-picker v-model="editedItem.fecha_st7" elevation="15"
                                                        :rules="[(v: unknown) => !!v || 'La fecha del accidente es requerida']"
                                                        color="primary" />
                                                </v-row>
                                            </v-container>
                                        </v-col>
                                    </v-row>
                                </v-expansion-panel-text>
                            </v-expansion-panel>

                            <!-- Sección 2: Detalles del accidente -->
                            <v-expansion-panel>
                                <v-expansion-panel-title class="bg-green-lighten-4">
                                    <span class="font-weight-bold text-black">Parte 2 del ST-7</span>
                                </v-expansion-panel-title>
                                <v-expansion-panel-text>
                                    <v-row>
                                        <v-col cols="12" md="6">
                                            <v-autocomplete v-model="editedItem.idcalificacion_st7"
                                                :items="calificaciones" clearable hint="Calificación del accidente"
                                                persistent-hint variant="outlined" label="Calificación del Accidente"
                                                item-title="nombre" item-value="id"
                                                :rules="[v => !!v || 'Selecciona una calificación']" required />
                                        </v-col>

                                    </v-row>
                                </v-expansion-panel-text>
                            </v-expansion-panel>

                        </v-expansion-panels>
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="closeFormST7()">Cancelar</v-btn>
                    <v-btn color="primary" text @click="submitFormST7()">Guardar</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog Plan de accion -->
        <v-dialog v-model="dialogPlanAccion" width="80%" max-width="1300px">
            <v-card>
                <v-card-title class="d-flex align-center justify-space-between">
                    <span class="text-h5">
                        {{ editedItem.id ? 'Editar' : 'Agregar' }} Plan de Acción
                    </span>

                    <v-spacer></v-spacer>

                    <v-btn icon @click="closeFormPlanAccion">
                        <v-icon>mdi-close</v-icon>
                    </v-btn>
                </v-card-title>

                <v-card-text>
                    <v-form ref="formRef" v-model="valid">
                        <v-expansion-panels multiple v-model="panelActivo">
                            <!-- Sección Planes de Acción -->
                            <v-expansion-panel>
                                <v-expansion-panel-title class="bg-green-lighten-4">
                                    <span class="font-weight-bold text-black">Planes de Acción</span>
                                </v-expansion-panel-title>

                                <v-expansion-panel-text>
                                    <v-row>
                                        <v-col cols="12">
                                            <v-btn color="primary" class="mb-3" @click="abrirNuevoPlanAccion"
                                                :disabled="todosPlanesValidados()">
                                                <v-icon start>mdi-plus</v-icon> Nuevo Plan de Acción
                                            </v-btn>

                                            <v-data-table :headers="headersPlanesAccion" :items="planesAccion"
                                                item-value="id" class="elevation-1">

                                                <template #item.fecha_implementacion="{ item }">
                                                    <div>
                                                        <v-chip :color="item.fecha_implementacion ? 'blue' : ''"
                                                            text-color="white" small>
                                                            {{ item.fecha_implementacion }}
                                                        </v-chip>
                                                    </div>
                                                </template>

                                                <template #item.fecha_sugerencia="{ item }">
                                                    <div v-if="item.fecha_sugerencia">
                                                        <v-chip :color="getChipColor(item)" text-color="white" small>
                                                            {{ item.fecha_sugerencia }}
                                                        </v-chip>
                                                    </div>
                                                    <div v-else>
                                                        <!-- No color ni chip si es null -->
                                                        N/A
                                                    </div>
                                                </template>


                                                <template #item.implementado="{ item }">
                                                    <v-chip :color="item.implementado ? 'green' : 'red'" dark>
                                                        {{ item.implementado ? 'Sí' : 'No' }}
                                                    </v-chip>
                                                </template>

                                                <template #item.validado="{ item }">
                                                    <v-chip :color="item.validado === 1
                                                        ? 'green'
                                                        : !item.observaciones_rechazo
                                                            ? 'grey'
                                                            : 'red'
                                                        " dark>
                                                        {{
                                                            item.validado === 1
                                                                ? 'Validado'
                                                                : !item.observaciones_rechazo
                                                                    ? 'Pendiente'
                                                                    : 'Rechazado'
                                                        }}
                                                    </v-chip>
                                                </template>

                                                <template #item.fecha_implementacion_aceptada="{ item }">
                                                    <v-chip :color="item.fecha_implementacion_aceptada === 1
                                                        ? 'green'
                                                        : !item.fecha_sugerencia
                                                            ? 'grey'
                                                            : 'red'" dark>
                                                        {{
                                                            item.fecha_implementacion_aceptada === 1
                                                                ? 'Aceptada'
                                                                : !item.fecha_sugerencia
                                                                    ? 'Pendiente'
                                                                    : 'Rechazada'
                                                        }}
                                                    </v-chip>
                                                </template>

                                                <template #item.actionimplementacion="{ item }">
                                                    <div class="d-flex align-center justify-center">
                                                        <v-btn size="x-small" icon color="green"
                                                            @click="actividadRealizada(item)" class="mx-1"
                                                            :disabled="item.fecha_implementacion_aceptada !== 1 || item.implementado === 1">
                                                            <v-icon>mdi-check</v-icon>
                                                        </v-btn>
                                                    </div>
                                                </template>

                                                <template #item.actionvalidacion="{ item }">
                                                    <div class="d-flex align-center justify-center">
                                                        <v-btn size="x-small" icon color="green"
                                                            @click="validarActividad(item)" class="mx-1"
                                                            :disabled="(item.implementado !== 1) || (item.validado === 1)">
                                                            <v-icon>mdi-check</v-icon>
                                                        </v-btn>

                                                        <v-btn size="x-small" icon color="red"
                                                            @click="rechazarActividad(item)" class="mx-1"
                                                            :disabled="(item.implementado !== 1) || (item.validado == 1)">
                                                            <v-icon>mdi-close</v-icon>
                                                        </v-btn>
                                                    </div>
                                                </template>


                                                <template #item.actionfecha="{ item }">
                                                    <div class="d-flex align-center justify-center">
                                                        <v-btn size="x-small" icon color="green"
                                                            @click="aceptarFechaImplementacion(item)" class="mx-1"
                                                            :disabled="item.fecha_implementacion_aceptada === 1">
                                                            <v-icon>mdi-check</v-icon>
                                                        </v-btn>

                                                        <v-btn size="x-small" icon color="red"
                                                            @click="rechazarFechaImplementacion(item)" class="mx-1"
                                                            :disabled="item.fecha_implementacion_aceptada === 1">
                                                            <v-icon>mdi-close</v-icon>
                                                        </v-btn>
                                                    </div>
                                                </template>


                                                <template #item.actions="{ item }">
                                                    <!-- BTN para aceptar fecha de implementación -->

                                                    <div class="d-flex align-center justify-center">
                                                        <v-btn size="x-small" icon color="blue"
                                                            @click="editarPlanAccion(item)" class="mx-1"
                                                            :disabled="item.fecha_implementacion_aceptada === 1">
                                                            <v-icon>mdi-pencil</v-icon>
                                                        </v-btn>
                                                        <v-btn size="x-small" icon color="red"
                                                            @click="eliminarPlanAccion(item.id)" class="mx-1"
                                                            :disabled="item.fecha_implementacion_aceptada === 1">
                                                            <v-icon>mdi-delete</v-icon>
                                                        </v-btn>
                                                    </div>
                                                </template>
                                            </v-data-table>
                                        </v-col>
                                    </v-row>

                                    <!-- Formulario interno -->
                                    <v-dialog v-model="dialogNuevoPlan" width="600px">
                                        <v-card>
                                            <v-card-title>
                                                {{ planAccionEdit.id ? 'Editar Plan' : 'Nuevo Plan' }}
                                            </v-card-title>
                                            <v-card-text>
                                                <v-textarea v-model="planAccionEdit.descripcion_plan_accion"
                                                    variant="outlined" label="Descripción del plan de acción"
                                                    required />
                                                <v-text-field v-model="planAccionEdit.fecha_implementacion"
                                                    variant="outlined" label="Fecha de implementación" type="date"
                                                    :min="fechaMin" :max="fechaMax" required />
                                                <!-- <v-switch v-model="planAccionEdit.implementado"
                                                    label="¿Implementado?" />
                                                <v-switch v-model="planAccionEdit.validado" label="¿Validado?" />
                                                <v-textarea v-model="planAccionEdit.observaciones_rechazo"
                                                    variant="outlined" label="Observaciones o motivo de rechazo" /> -->
                                            </v-card-text>
                                            <v-card-actions>
                                                <v-spacer></v-spacer>
                                                <v-btn text @click="dialogNuevoPlan = false">Cancelar</v-btn>
                                                <v-btn color="primary" @click="guardarPlanAccion">Guardar</v-btn>
                                            </v-card-actions>
                                        </v-card>
                                    </v-dialog>
                                </v-expansion-panel-text>
                            </v-expansion-panel>
                        </v-expansion-panels>
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="closeFormPlanAccion">Cerrar</v-btn>
                    <!-- <v-btn color="primary" text @click="submitFormPlanAccion">Guardar</v-btn> -->
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para aceptar o rechazar fecha de implementación -->
        <v-dialog v-model="dialogFechaImplementacion" width="600px">
            <v-card>
                <v-card-title class="text-h5">Confirmar <span
                        v-if="accionFechaImplementacion === 'aceptar'">Aceptación</span><span
                        v-else>Rechazo</span></v-card-title>
                <v-card-text>
                    ¿Estás seguro de que deseas
                    <span v-if="accionFechaImplementacion === 'aceptar'" class="font-weight-bold text-green">
                        aceptar
                    </span>
                    <span v-else class="font-weight-bold text-red">
                        rechazar
                    </span>
                    la fecha de implementación seleccionada?
                    <br />
                    <v-spacer></v-spacer>
                    <!-- Agregar fecha sugerida -->
                    <v-col cols="12" md="12" v-if="accionFechaImplementacion === 'rechazar'">
                        <v-text-field v-model="planAccionEdit.fecha_sugerencia" label="Fecha Sugerida" type="date" />
                    </v-col>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="dialogFechaImplementacion = false">Cancelar</v-btn>
                    <v-btn color="primary" @click="confirmarAccionFechaImplementacion">
                        Confirmar
                    </v-btn>
                </v-card-actions>
            </v-card>

        </v-dialog>

        <!-- Dialog para confirmar implementación -->
        <v-dialog v-model="dialogConfirmarImplementacion" width="600px">
            <v-card>
                <v-card-title class="text-h5">Confirmar Implementación</v-card-title>
                <v-card-text>
                    ¿Estás seguro de que deseas confirmar la implementación de la actividad?
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="dialogConfirmarImplementacion = false">Cancelar</v-btn>
                    <v-btn color="primary" @click="confirmarImplementacion">
                        Confirmar
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para confirmar o rechazar validación -->
        <v-dialog v-model="dialogConfirmarValidacion" width="600px">
            <v-card>
                <v-card-title class="text-h5"><span v-if="accionValidacion === 'confirmar'"
                        class="font-weight-bold text-green">Confirmar</span><span v-else
                        class="font-weight-bold text-red">Rechazar</span> Validación</v-card-title>
                <v-card-text>
                    ¿Estás seguro de que deseas {{ accionValidacion === 'confirmar' ? 'confirmar' : 'rechazar' }} la
                    validación
                    de la actividad?
                    <v-divider class="my-4"></v-divider>
                    <v-textarea v-if="accionValidacion === 'rechazar'" v-model="observacionesRechazo"
                        label="Observaciones" outlined rows="4" variant="outlined"></v-textarea>
                </v-card-text>

                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="dialogConfirmarValidacion = false">Cancelar</v-btn>
                    <v-btn color="primary" @click="confirmarValidacion">
                        Confirmar
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para confirmar eliminación de plan de acción -->
        <v-dialog v-model="dialogConfirmarEliminarPlan" width="600px">
            <v-card>
                <v-card-title class="text-h5">Confirmar Eliminación</v-card-title>
                <v-card-text>
                    ¿Estás seguro de que deseas eliminar este plan de acción?
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="dialogConfirmarEliminarPlan = false">Cancelar</v-btn>
                    <v-btn color="red" @click="eliminarPlanAccionConfirmado">
                        Eliminar
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para llenar el cierre de la actividad  -->
        <v-dialog v-model="dialogCierreActividad" width="600px">
            <v-card>
                <v-card-title class="text-h5">Cierre de la Actividad</v-card-title>
                <v-card-text>
                    <v-textarea v-model="observacionesCierre" label="Observaciones de Cierre" outlined rows="4"
                        variant="outlined"></v-textarea>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="dialogCierreActividad = false">Cancelar</v-btn>
                    <v-btn color="primary" @click="confirmarCierreActividad">
                        Confirmar
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para actualizar el ST-2 -->
        <v-dialog v-model="dialogST2" width="600px">
            <v-card>
                <v-card-title class="text-h5">Actualizar ST-2</v-card-title>
                <v-card-text>
                    <v-select v-model="editedItem.idtipo_st2" :items="tipoSt2" item-title="nombre" item-value="id"
                        label="Tipo ST-2" outlined></v-select>
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn text @click="dialogST2 = false">Cancelar</v-btn>
                    <v-btn color="primary" @click="updateST2">
                        Confirmar
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- Dialog para actualizar la foto del accidente -->
        <v-dialog v-model="dialogImageUpdate" max-width="600px">
            <v-card>
                <v-card-title class="text-h5">Imagen del Accidente</v-card-title>
                <v-card-text>
                    <v-file-input hint="Selecciona una foto del accidente" persistent-hint
                        accept="image/png, image/jpeg, image/bmp" label="Foto" variant="outlined" clearable
                        v-model="editedItem.foto" prepend-icon="mdi-camera" />
                </v-card-text>
                <v-card-actions>
                    <v-spacer></v-spacer>
                    <v-btn color="grey" text @click="closeFormUpdatePhoto">Cerrar</v-btn>
                    <v-btn color="primary" text @click="submitFormUpdatePhoto">Guardar</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <!-- SNACKBAR GENERAL -->
        <v-snackbar v-model="alertaVisible" :color="alertaColor" timeout="2000" variant="elevated" top right>
            <template #default>
                <span>{{ alertaMensaje }}</span>
            </template>
        </v-snackbar>
    </v-container>

</template>

<script lang="ts">
import axios from 'axios';
import Swal from 'sweetalert2';
import { defineComponent, ref, reactive, onMounted, computed } from 'vue';

const panelActivo = ref<number[]>([0, 1, 2])

interface Accidente {
    id: number | null;
    idempleado: number | null;

    idmotivo: number | null;
    idtipo_lesion: number | null;
    idcuerpo_partes: number | null;
    idcausante_accidente: number | null;
    iddepartamento: number | null;
    idcausante_lesion: number | null;

    descripcion: string | null;
    foto: File | null;
    url_foto: string | null;
    fecha_accidente: string | null;
    hora_accidente: string | null;

    st_7: boolean;
    idtipo_st7: number | null;
    fecha_st7: string | null;
    idcalificacion_st7: number | null;
    idtipo_st2: number | null;

    descripcion_plan_accion: string | null;
    actividades_realizadas: string | null;

    proceso?: string;
    subproceso?: string;
    cierre?: string | null;

    personal_externo?: number;
    grupo?: number;
    empresa?: string | null;
    nombre_personal?: string | null;
    puesto?: string | null;
}


interface Proceso {
    id: number;
    descr: string;
}

interface Subproceso {
    id: number;
    descr: string;
}

interface Empleado {
    idempleado: number;
    nombrecompleto: string;
    codigoempleado: string;
    proceso: Proceso;
    subproceso: Subproceso;
}

interface Departamento {
    id: number;
    nombre: string;
}

interface Motivo {
    id: number;
    name: string;
}

interface TipoLesion {
    id: number;
    name: string;
}

interface CausanteLesion {
    id: number;
    name: string;
}

interface CuerpoParte {
    id: number;
    name: string;
}

interface TipoSt7 {
    id: number;
    nombre: string;
}

interface Calificacion {
    id: number;
    nombre: string;
}

interface TipoSt2 {
    id: number;
    name: string;
}

interface PlanAccion {
    id: number | null
    idaccidente: number | null
    descripcion_plan_accion: string
    fecha_implementacion: string
    fecha_implementacion_aceptada?: boolean
    fecha_sugerencia?: string
    implementado: boolean
    validado: boolean
    observaciones_rechazo?: string
}

export default defineComponent({
    setup() {
        //VARIABLES GLOBALES
        const dialog = ref(false);
        // const valid = ref(false);
        const formRef = ref();

        // VARIABLES EXTRAS
        const menuFecha = ref(false);
        const dialogImage = ref(false);
        const dialogST7 = ref(false);
        // const dialogPlanAccion = ref(false);

        const selectedEmpleado = computed(() =>
            empleados.value.find(e => e.idempleado === editedItem.idempleado)
        );

        const selectedImage = ref('');
        const search = ref('');
        const isEditMode = computed(() => editedItem.id !== null && editedItem.id !== 0);
        const loading = ref(false);

        const fechaInicio = ref('');
        const fechaFin = ref('');
        const filtroCierre = ref('todos');

        const filteredItems = computed(() => {
            return items.value.filter((item) => {
                const fecha = new Date(item.fecha_accidente);

                // Filtro por rango de fechas
                if (fechaInicio.value && fecha < new Date(fechaInicio.value)) return false;
                if (fechaFin.value && fecha > new Date(fechaFin.value)) return false;

                // Filtro por cierre
                if (filtroCierre.value === "con" && !item.cierre) return false;
                if (filtroCierre.value === "sin" && item.cierre) return false;

                return true;
            });
        });

        const alertaVisible = ref(false);
        const alertaMensaje = ref('');
        const alertaColor = ref('success');

        // --- Variables reactivas ---
        const dialogPlanAccion = ref<boolean>(false)
        const dialogNuevoPlan = ref<boolean>(false)
        const dialogConfirmarImplementacion = ref<boolean>(false)
        const dialogConfirmarValidacion = ref<boolean>(false)
        const dialogImageUpdate = ref<boolean>(false)
        const valid = ref<boolean>(true)

        const dialogFechaImplementacion = ref<boolean>(false)
        const accionFechaImplementacion = ref<string>('')
        const dialogConfirmarEliminarPlan = ref<boolean>(false)
        const dialogCierreActividad = ref<boolean>(false)
        const dialogST2 = ref<boolean>(false)

        const accionValidacion = ref<string>('')
        const observacionesCierre = ref<string>('')

        const observacionesRechazo = ref<string>('')

        const headersPlanesAccion = [
            { title: 'Descripción', key: 'descripcion_plan_accion' },
            { title: 'Fecha implementación', key: 'fecha_implementacion' },
            { title: 'Fecha implementacion aceptada', key: 'fecha_implementacion_aceptada' },
            { title: 'Fecha sugerencia', key: 'fecha_sugerencia' },
            { title: 'Implementado', key: 'implementado' },
            { title: 'Validado', key: 'validado' },
            { title: 'Observaciones Rechazo', key: 'observaciones_rechazo' },
            {
                title: 'Acciones',
                align: "center",
                children: [
                    { title: 'Aceptacion de fecha ', key: 'actionfecha' },
                    { title: 'Generales', key: 'actions' },
                    { title: 'Implementación', key: 'actionimplementacion' },
                    { title: 'Validación', key: 'actionvalidacion' },
                ]
            },
        ]

        const planesAccion = ref<PlanAccion[]>([])

        const planAccionEdit = reactive<PlanAccion>({
            id: null,
            idaccidente: null,
            descripcion_plan_accion: '',
            fecha_implementacion: '',
            implementado: false,
            validado: false,
            observaciones_rechazo: ''
        })

        // --- Funciones ---
        const abrirNuevoPlanAccion = (): void => {
            Object.assign(planAccionEdit, {
                id: null,
                idaccidente: editedItem.id,
                descripcion_plan_accion: '',
                fecha_implementacion: '',
                fecha_implementacion_aceptada: false,
                fecha_sugerencia: '',
                implementado: false,
                validado: false,
                observaciones_rechazo: '',
                idcalificacion_st7: null,
                idtipo_st2: null,
                actividades_realizadas: null,
                proceso: null,
                subproceso: null,
                cierre: null,
                personal_externo: null,
                grupo: null,
                empresa: null,
                nombre_personal: null,
                puesto: null
            })
            dialogNuevoPlan.value = true
        }

        const editarPlanAccion = (item: PlanAccion): void => {
            Object.assign(planAccionEdit, item)
            dialogNuevoPlan.value = true
        }

        const guardarPlanAccion = async (): Promise<void> => {

            try {

                if (planAccionEdit.id) {
                    const response = await axios.put(`/api/accidente-plan-accions/${planAccionEdit.id}`, planAccionEdit, {
                        headers: {
                            Accept: 'application/json',
                            Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                        },
                    });

                } else {
                    const response = await axios.post('/api/accidente-plan-accions', planAccionEdit, {
                        headers: {
                            Accept: 'application/json',
                            Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                        },
                    });

                }
                dialogNuevoPlan.value = false

            } catch (error) {
                console.error('Error al guardar el plan de acción:', error)
            } finally {
                await fetchAccidentesAcciones(editedItem.id!)
            }

            // if (planAccionEdit.id) {
            //     const index = planesAccion.value.findIndex(p => p.id === planAccionEdit.id)
            //     if (index !== -1) planesAccion.value[index] = { ...planAccionEdit }
            // } else {
            //     planAccionEdit.id = Date.now()
            //     planesAccion.value.push({ ...planAccionEdit })
            // }
            // dialogNuevoPlan.value = false

        }

        const eliminarPlanAccion = (id: number): void => {
            dialogConfirmarEliminarPlan.value = true
            Object.assign(planAccionEdit, { id: id })

        }

        const closeFormPlanAccion = (): void => {
            dialogPlanAccion.value = false
        }

        const submitFormPlanAccion = (): void => {
            dialogPlanAccion.value = false
        }

        const headers = [
            { title: 'Acciones', key: 'actions' },
            { title: '#', key: 'id' },
            { title: 'Externo', key: 'externo' },
            { title: 'Codigo Empleado', key: 'empleado.codigoempleado' },
            { title: 'Nombre Empleado', key: 'empleado.nombrecompleto' },
            { title: 'Departamento', key: 'departamento.nombre' },
            { title: 'Antiguedad', key: 'empleado.fecha_ingreso' },
            { title: 'Motivo', key: 'motivo.nombre' },
            { title: 'Descripcion', key: 'descripcion' },
            { title: 'Tipo Lesion', key: 'tipo_lesion.nombre' },
            { title: 'Parte Afectada', key: 'cuerpo_partes.nombre' },
            { title: 'Causante de la Lesion', key: 'causante_lesions.nombre' },
            { title: 'Foto', key: 'url_foto' },
            { title: 'Fecha Accidente', key: 'fecha_accidente' },
            { title: 'Hora Accidente', key: 'hora_accidente' },
            { title: 'ST-7', key: 'st_7' },
            {
                title: 'ST-7',
                align: "center",
                children: [
                    { title: 'Tipo ST-7', key: 'tipo_st7.nombre' },
                    { title: 'Fecha ST-7', key: 'fecha_st7' },
                    { title: 'Calificacion', key: 'calificacion_st7.nombre' },
                    { title: 'ST-2', key: 'tipo_st2.nombre' },
                ]
            },
            { title: 'Causante Accidente', key: 'causante_accidente.nombre' },
            {
                title: 'Seguimiento',
                align: "center",
                children: [
                    { title: 'Descripcion Plan de Accion', key: 'descripcion_plan_accion' },
                    { title: 'Cierre', key: 'cierre' },
                ]
            },

        ];

        const items = ref<Accidente[]>([]);

        const empleados = ref<Empleado[]>([]); // Aquí se guardarán los empleados
        const causantesLesion = ref<CausanteLesion[]>([]); // Aquí se guardarán los causantes de lesión
        const departamentos = ref<Departamento[]>([]); // Aquí se guardarán los departamentos
        const motivos = ref<Motivo[]>([]); // Aquí se guardarán los motivos
        const tiposLesion = ref<TipoLesion[]>([]); // Aquí se guardarán los tipos de lesión
        const cuerpoPartes = ref<CuerpoParte[]>([]); // Aquí se guardarán las partes del cuerpo
        const tipost7 = ref<TipoSt7[]>([]); // Aquí se guardarán los tipos de st7
        const calificaciones = ref<Calificacion[]>([]); // Aquí se guardarán las calificaciones
        const tipoSt2 = ref<TipoSt2[]>([]); // Aquí se guardarán los tipos de st2

        const editedItem = reactive<Accidente>({ id: null, idempleado: null, iddepartamento: null, idmotivo: null, idtipo_lesion: null, idcuerpo_partes: null, idcausante_accidente: null, descripcion: '', idcausante_lesion: '', foto: null, url_foto: '',  fecha_accidente: '', hora_accidente: '', st_7: false, idtipo_st7: null, fecha_st7: null, idcalificacion_st7: null, idtipo_st2: null, descripcion_plan_accion: null, actividades_realizadas: null, cierre: null, personal_externo: 0, grupo: 0, empresa: null, nombre_personal: null, puesto: null });

        const fechaFormateada = computed(() => {
            if (!editedItem.fecha_accidente) return ''
            const date = new Date(editedItem.fecha_accidente)
            return date.toLocaleDateString('es-MX', { year: 'numeric', month: '2-digit', day: '2-digit' })
        })

        const formatDate = (date) => {
            const d = new Date(date);
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${d.getFullYear()}-${month}-${day}`;
        }

        // Fecha mínima: 1 semana atrás
        const fechaMin = computed(() => {
            const date = new Date();
            date.setDate(date.getDate() - 7);
            return formatDate(date);
        });

        // Fecha máxima: 3 semanas adelante
        const fechaMax = computed(() => {
            const date = new Date();
            date.setDate(date.getDate() + 21);
            return formatDate(date);
        });

        const openForm = () => {
            fnLimpiarAccidente();
            dialog.value = true;
        };

        const closeForm = () => {
            dialog.value = false;
        };


        function openImage(url: string) {
            selectedImage.value = url;
            dialogImage.value = true;
        }

        function openFormST7() {
            dialogST7.value = true;
        }

        function closeFormST7() {
            dialogST7.value = false;
        }

        function openFormUpdatePhoto() {
            editedItem.foto = null;
            dialogImageUpdate.value = true;
        }

        function closeFormUpdatePhoto() {
            dialogImageUpdate.value = false;
        }

        const openFormPlanAccion = async (idaccidente: number) => {
            planesAccion.value = [];
            await fetchAccidentesAcciones(idaccidente);
            dialogPlanAccion.value = true;
        }

        const openFormCierre = async (item: Accidente) => {
            Object.assign(editedItem, item);
            await fetchAccidentesAcciones(editedItem.id!);
            if (planesAccion.value.length === 0) {
                alertaMensaje.value = 'No hay planes de acción asociados a este accidente.';
                alertaColor.value = 'warning';
                alertaVisible.value = true;
                return;
            }
            // Contar cuantos planes de acción están validados
            const planesNoValidados = planesAccion.value.filter(p => !p.validado);
            if (planesNoValidados.length > 0) {
                alertaMensaje.value = 'No se puede cerrar el accidente. Hay planes de acción que no han sido validados.';
                alertaColor.value = 'info';
                alertaVisible.value = true;
                return;
            }
            observacionesCierre.value = '';
            dialogCierreActividad.value = true;
        }

        // function closeFormPlanAccion() {
        //     dialogPlanAccion.value = false;
        // }

        function openFormUpdateST2(idaccidente: number) {
            dialogST2.value = true;
        }

        function aceptarFechaImplementacion(item: PlanAccion) {
            accionFechaImplementacion.value = 'aceptar';
            dialogFechaImplementacion.value = true;
            Object.assign(planAccionEdit, item);
        }

        function rechazarFechaImplementacion(item: PlanAccion) {
            accionFechaImplementacion.value = 'rechazar';
            dialogFechaImplementacion.value = true;
            Object.assign(planAccionEdit, item);
        }

        function actividadRealizada(item: PlanAccion) {
            Object.assign(planAccionEdit, item);
            dialogConfirmarImplementacion.value = true;
        }

        function validarActividad(item: PlanAccion) {
            accionValidacion.value = 'confirmar';
            Object.assign(planAccionEdit, item);
            dialogConfirmarValidacion.value = true;
        }

        function rechazarActividad(item: PlanAccion) {
            accionValidacion.value = 'rechazar';
            Object.assign(planAccionEdit, item);
            dialogConfirmarValidacion.value = true;
        }

        const fetchAccidentes = async () => {
            try {
                loading.value = true;
                const response = await axios.get('/api/accidentes', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                items.value = response.data; // Asegúrate que tu API devuelve [{id, name, price}, ...]
            } catch (error) {
                console.error('Error al cargar accidentes:', error);
            } finally {
                loading.value = false;
            }
        };

        // 🔹 Traer empleados desde API
        const fetchEmpleados = async () => {
            try {
                const response = await axios.get('/api/empleados', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                empleados.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar empleados:', error);
            }
        };

        // 🔹 Traer departamentos desde API
        const fetchDepartamentos = async () => {
            try {
                const response = await axios.get('/api/departamentos', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                departamentos.value = response.data; // Asegúrate que tu API devuelve [{id, nombre}, ...]
            } catch (error) {
                console.error('Error al cargar departamentos:', error);
            }
        };

        // 🔹 Traer motivo desde API
        const fetchMotivos = async () => {
            try {
                const response = await axios.get('/api/motivos', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                motivos.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar motivos:', error);
            }
        };

        // 🔹 Traer tipos de lesión desde API
        const fetchTiposLesion = async () => {
            try {
                const response = await axios.get('/api/tipo-lesions', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                tiposLesion.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar tipos de lesión:', error);
            }
        };

        // 🔹 Traer tipos de lesión desde API
        const fetchCuerpoPartes = async () => {
            try {
                const response = await axios.get('/api/cuerpo-partes', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                cuerpoPartes.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar partes del cuerpo:', error);
            }
        };

        // 🔹 Traer st7 desde API
        const fetchTiposSt7 = async () => {
            try {
                const response = await axios.get('/api/tipo-st7s', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                tipost7.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar tipos de st7:', error);
            }
        };

        // 🔹 Traer st2 desde API
        const fetchTiposSt2 = async () => {
            try {
                const response = await axios.get('/api/tipo-st2s', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                tipoSt2.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar tipos de st2:', error);
            }
        };

        // 🔹 Traer calificaciones desde API
        const fetchCalificaciones = async () => {
            try {
                const response = await axios.get('/api/calificacion-st7s', {
                    params: {
                        cia: localStorage.getItem('user') ? JSON.parse(localStorage.getItem('user')!).idcia : null,
                    },
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                calificaciones.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar calificaciones:', error);
            }
        };

        const fetchAccidentesAcciones = async (idaccidente: number) => {
            try {
                const response = await axios.get(`/api/accidente-plan-accions/por-accidente/${idaccidente}`, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                planesAccion.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al cargar planes de acción:', error);
            }
        };

        const fetchCausanteLesion = async () => {
            try {
                const response = await axios.get('/api/causante-lesions', {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                causantesLesion.value = response.data; // Asegúrate que tu API devuelve [{id, name}, ...]
            } catch (error) {
                console.error('Error al buscar causante de lesión:', error);
                causantesLesion.value = [];
            }
        };

        const fetchPostAccidentePlanAccion = async () => {
            try {
                const response = await axios.post(`/api/accidente-plan-accions/${planAccionEdit.id}/validar-plan`, {
                    validado: 1,
                }, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                return response.data;
            } catch (error) {
                console.error('Error al guardar el plan de acción:', error);
            }
        };

        const fetchPostAccidenteCierreActividad = async () => {
            try {
                const response = await axios.post(`/api/accidentes/${editedItem.id}/cerrar-accidente`, {
                    cierre: observacionesCierre.value,
                }, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                });
                return response.data;
            } catch (error) {
                console.error('Error al guardar el cierre de la actividad:', error);
            }
        };



        // 🔹 Funcion para enviar el formulario
        const submitForm = async () => {
            const isValid = await formRef.value.validate()

            if (!isValid.valid) {

                alertaMensaje.value = 'Por favor, completa los campos obligatorios.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                return
            }

            if (!editedItem.fecha_accidente) {
                alertaMensaje.value = 'La fecha del accidente es obligatoria.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                return
            }

            if (!editedItem.hora_accidente) {
                alertaMensaje.value = 'La hora del accidente es obligatoria.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                return
            }

            try {
                const formData = new FormData()

                for (const key in editedItem) {
                    const value = editedItem[key as keyof Accidente]

                    if (value !== null && value !== undefined) {
                        let formattedValue = value

                        // 👉 Si es Date, lo convertimos al formato correcto
                        if (value instanceof Date) {
                            if (key.includes('hora')) {
                                formattedValue = formatTime(value)   // HH:mm:ss
                            } else {
                                formattedValue = formatDate(value)  // YYYY-MM-DD
                            }
                        }

                        // 👉 La foto se agrega como File
                        if (key === 'foto' && value instanceof File) {
                            formData.append('foto', value)
                        } else if (key === 'st_7') {
                            formData.append(key, value ? '1' : '0') // boolean a 1 o 0
                        }
                        else {
                            // 👉 Si esta vacio no mandar el form
                            if (String(formattedValue).trim() !== '') {
                                formData.append(key, String(formattedValue))
                            }
                        }
                    }
                }
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Por favor espera un momento',
                    allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                    allowEscapeKey: false,    // evita que se cierre con "Esc"
                    didOpen: () => {
                        Swal.showLoading(); // muestra el spinner
                    }
                });

                dialog.value = false

                const response = await axios.post('/api/accidentes', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                })

                alertaMensaje.value = isEditMode.value ? 'Accidente actualizado correctamente.' : 'Accidente creado correctamente.'
                alertaColor.value = 'success'
                alertaVisible.value = true

                fetchAccidentes()
            } catch (error) {
                dialog.value = false

                alertaMensaje.value = 'Hubo un error al enviar el formulario. Por favor, intenta de nuevo.'
                alertaColor.value = 'error'
                alertaVisible.value = true

                console.error('Error al enviar el formulario:', error)
            } finally {
                Swal.close(); // cierra el Swal de carga
            }
        }

        const submitFormST7 = async () => {
            // Aquí puedes agregar la lógica para enviar el formulario del ST-7

            let fecha_st7_formateada = ''

            if (editedItem.fecha_st7) {
                const fecha = new Date(editedItem.fecha_st7)
                fecha_st7_formateada = fecha.toISOString().split('T')[0] // Formato YYYY-MM-DD
            }

            try {
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Por favor espera un momento',
                    allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                    allowEscapeKey: false,    // evita que se cierre con "Esc"
                    didOpen: () => {
                        Swal.showLoading(); // muestra el spinner
                    }
                });

                dialogST7.value = false

                const response = await axios.post(`/api/accidentes/${editedItem.id}/update-st7`, {
                    st_7: editedItem.st_7 ? 1 : 0,
                    idtipo_st7: editedItem.idtipo_st7,
                    fecha_st7: fecha_st7_formateada,
                    idcalificacion_st7: editedItem.idcalificacion_st7,
                }, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                })

                alertaMensaje.value = 'El ST-7 se ha actualizado correctamente.'
                alertaColor.value = 'success'
                alertaVisible.value = true

                fetchAccidentes()
            } catch (error) {
                dialogST7.value = false
                alertaMensaje.value = 'Hubo un error al actualizar el ST-7. Por favor, intenta de nuevo.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                console.error('Error al actualizar el ST-7:', error)
            } finally {
                Swal.close(); // cierra el Swal de carga
            }
        }

        const confirmarAccionFechaImplementacion = async () => {
            if (accionFechaImplementacion.value === 'aceptar') {
                // Lógica para aceptar la fecha de implementación
                try {
                    Swal.fire({
                        title: 'Cargando...',
                        text: 'Por favor espera un momento',
                        allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                        allowEscapeKey: false,    // evita que se cierre con "Esc"
                        didOpen: () => {
                            Swal.showLoading(); // muestra el spinner
                        }
                    });

                    dialogFechaImplementacion.value = false

                    const response = await axios.post(`/api/accidente-plan-accions/${planAccionEdit.id}/aceptar-fecha`, {
                        fecha_implementacion_aceptada: 1,
                    }, {
                        headers: {
                            Accept: 'application/json',
                            Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                        },
                    })

                    alertaMensaje.value = 'La fecha de implementación ha sido aceptada correctamente.'
                    alertaColor.value = 'success'
                    alertaVisible.value = true

                    await fetchAccidentesAcciones(editedItem.id!)

                } catch (error) {
                    dialogFechaImplementacion.value = false
                    alertaMensaje.value = 'Hubo un error al aceptar la fecha. Por favor, intenta de nuevo.'
                    alertaColor.value = 'error'
                    alertaVisible.value = true
                    console.error('Error al aceptar la fecha de implementación:', error)
                } finally {
                    Swal.close(); // cierra el Swal de carga
                }
            } else {
                // Lógica para rechazar la fecha de implementación
                try {
                    const fechaSugerida = planAccionEdit.fecha_sugerencia;
                    if (!fechaSugerida) {

                        alertaMensaje.value = 'Por favor, ingresa una fecha sugerida para el rechazo.'
                        alertaColor.value = 'error'
                        alertaVisible.value = true

                        return;
                    }

                    Swal.fire({
                        title: 'Cargando...',
                        text: 'Por favor espera un momento',
                        allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                        allowEscapeKey: false,    // evita que se cierre con "Esc"
                        didOpen: () => {
                            Swal.showLoading(); // muestra el spinner
                        }
                    });

                    dialogFechaImplementacion.value = false

                    const response = await axios.post(`/api/accidente-plan-accions/${planAccionEdit.id}/aceptar-fecha`, {
                        fecha_implementacion_aceptada: 0,
                        fecha_sugerencia: fechaSugerida,

                    }, {
                        headers: {
                            Accept: 'application/json',
                            Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                        },
                    })

                    Swal.fire({
                        icon: 'success',
                        title: 'Fecha Rechazada',
                        text: 'La fecha de implementación ha sido rechazada correctamente.',
                        showConfirmButton: false,
                        timer: 3000
                    })

                    await fetchAccidentesAcciones(editedItem.id!)

                } catch (error) {
                    dialogFechaImplementacion.value = false
                    alertaMensaje.value = 'Hubo un error al rechazar la fecha. Por favor, intenta de nuevo.'
                    alertaColor.value = 'error'
                    alertaVisible.value = true

                    console.error('Error al rechazar la fecha de implementación:', error)
                } finally {
                    Swal.close(); // cierra el Swal de carga
                }
            }
        }

        const confirmarImplementacion = async () => {
            try {

                Swal.fire({
                    title: 'Cargando...',
                    text: 'Por favor espera un momento',
                    allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                    allowEscapeKey: false,    // evita que se cierre con "Esc"
                    didOpen: () => {
                        Swal.showLoading(); // muestra el spinner
                    }
                });

                dialogConfirmarImplementacion.value = false

                const response = await axios.post(`/api/accidente-plan-accions/${planAccionEdit.id}/confirmar-implementacion`, {
                    implementado: 1,
                }, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                })

                alertaMensaje.value = 'La actividad ha sido marcada como implementada correctamente.'
                alertaColor.value = 'success'
                alertaVisible.value = true

                await fetchAccidentesAcciones(editedItem.id!)

            } catch (error) {
                dialogConfirmarImplementacion.value = false
                alertaMensaje.value = 'Hubo un error al marcar la actividad como implementada. Por favor, intenta de nuevo.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                console.error('Error al marcar la actividad como implementada:', error)
            } finally {
                Swal.close(); // cierra el Swal de carga
            }
        }

        const updateST2 = async () => {
            try {
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Por favor espera un momento',
                    allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                    allowEscapeKey: false,    // evita que se cierre con "Esc"
                    didOpen: () => {
                        Swal.showLoading(); // muestra el spinner
                    }
                });

                dialogST2.value = false

                const response = await axios.post(`/api/accidentes/${editedItem.id}/update-st2`, {
                    idtipo_st2: editedItem.idtipo_st2,
                }, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                })

                alertaMensaje.value = 'El ST-2 se ha actualizado correctamente.'
                alertaColor.value = 'success'
                alertaVisible.value = true

                fetchAccidentes()
            } catch (error) {
                dialogST2.value = false
                alertaMensaje.value = 'Hubo un error al actualizar el ST-2. Por favor, intenta de nuevo.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                console.error('Error al actualizar el ST-2:', error)
            } finally {
                Swal.close(); // cierra el Swal de carga
            }
        }

        const submitFormUpdatePhoto = async () => {
            try {
                if (!(editedItem.foto instanceof File)) {
                    alertaMensaje.value = 'Por favor, selecciona una foto válida.'
                    alertaColor.value = 'error'
                    alertaVisible.value = true
                    return
                }

                Swal.fire({
                    title: 'Cargando...',
                    text: 'Por favor espera un momento',
                    allowOutsideClick: false, // evita que se cierre al hacer clic fuera
                    allowEscapeKey: false,    // evita que se cierre con "Esc"
                    didOpen: () => {
                        Swal.showLoading(); // muestra el spinner
                    }
                });

                dialogImageUpdate.value = false

                const formData = new FormData()
                formData.append('foto', editedItem.foto)

                const response = await axios.post(`/api/accidentes/${editedItem.id}/update-foto`, formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                })

                alertaMensaje.value = 'La foto se ha actualizado correctamente.'
                alertaColor.value = 'success'
                alertaVisible.value = true

                fetchAccidentes()
            } catch (error) {
                dialogImageUpdate.value = false
                alertaMensaje.value = 'Hubo un error al actualizar la foto. Por favor, intenta de nuevo.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                console.error('Error al actualizar la foto:', error)
            } finally {
                Swal.close(); // cierra el Swal de carga
            }
        }

        const confirmarValidacion = async () => {
            if (accionValidacion.value === 'confirmar') {
                // contar los planes de accion que no han sido validados
                const planesNoValidados = planesAccion.value.filter(plan => !plan.validado);

                try {
                    const response = await fetchPostAccidentePlanAccion();

                    dialogConfirmarValidacion.value = false

                    if (planesNoValidados.length === 1) {
                        // Si este es el último plan de acción no validado, cerrar el accidente
                        dialogCierreActividad.value = true
                    }

                    alertaMensaje.value = 'La actividad ha sido validada correctamente.'
                    alertaColor.value = 'success'
                    alertaVisible.value = true

                    await fetchAccidentesAcciones(editedItem.id!)

                } catch (error) {
                    dialogConfirmarValidacion.value = false
                    alertaMensaje.value = 'Hubo un error al validar la actividad. Por favor, intenta de nuevo.'
                    alertaColor.value = 'error'
                    alertaVisible.value = true
                    console.error('Error al validar la actividad:', error)
                }
            } else {
                const observaciones = observacionesRechazo.value;
                if (!observaciones) {
                    alertaMensaje.value = 'Por favor, ingresa las observaciones para el rechazo.'
                    alertaColor.value = 'error'
                    alertaVisible.value = true
                    return;
                }
                // Lógica para rechazar la validación
                try {
                    const response = await axios.post(`/api/accidente-plan-accions/${planAccionEdit.id}/validar-plan`, {
                        validado: 0,
                        observaciones_rechazo: observaciones,
                    }, {
                        headers: {
                            Accept: 'application/json',
                            Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                        },
                    })

                    dialogConfirmarValidacion.value = false

                    alertaMensaje.value = 'La actividad ha sido rechazada correctamente.'
                    alertaColor.value = 'success'
                    alertaVisible.value = true

                    await fetchAccidentesAcciones(editedItem.id!)

                } catch (error) {
                    dialogConfirmarValidacion.value = false
                    alertaMensaje.value = 'Hubo un error al rechazar la actividad. Por favor, intenta de nuevo.'
                    alertaColor.value = 'error'
                    alertaVisible.value = true
                    console.error('Error al rechazar la actividad:', error)
                }
            }
        }

        const eliminarPlanAccionConfirmado = async () => {
            try {
                const response = await axios.delete(`/api/accidente-plan-accions/${planAccionEdit.id}`, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('api_token')}`,
                    },
                })

                dialogConfirmarEliminarPlan.value = false

                alertaMensaje.value = 'El plan de acción ha sido eliminado correctamente.'
                alertaColor.value = 'success'
                alertaVisible.value = true

                await fetchAccidentesAcciones(editedItem.id!)

            } catch (error) {
                dialogConfirmarEliminarPlan.value = false
                alertaMensaje.value = 'Hubo un error al eliminar el plan de acción. Por favor, intenta de nuevo.'
                alertaColor.value = 'error'
                alertaVisible.value = true
                console.error('Error al eliminar el plan de acción:', error)
            }
        }

        const confirmarCierreActividad = async () => {
            await fetchPostAccidenteCierreActividad();

            dialogCierreActividad.value = false;

            await fetchAccidentes();
        };

        const contarPlanesNoValidados = (): number => {
            return planesAccion.value.filter(plan => !plan.validado).length;
        };

        const contarPlanesValidados = (): number => {
            return planesAccion.value.filter(plan => plan.validado).length;
        };

        const contarPlanesTotales = (): number => {
            return planesAccion.value.length;
        };

        // Comparar los planes y saber si ya todos están validados pero si hay al menos uno no validado
        const todosPlanesValidados = (): boolean => {
            const totalPlanes = contarPlanesTotales();
            const planesValidados = contarPlanesValidados();
            return totalPlanes > 0 && totalPlanes === planesValidados;
        };

        const formatTime = (date: Date): string => {
            // HH:mm:ss
            return date.toTimeString().split(' ')[0]
        }

        const calcularAntiguedad = (fechaIngreso: string): string => {
            if (!fechaIngreso) return '';

            const ingreso = new Date(fechaIngreso);
            const hoy = new Date();

            let años = hoy.getFullYear() - ingreso.getFullYear();
            let meses = hoy.getMonth() - ingreso.getMonth();
            let dias = hoy.getDate() - ingreso.getDate();

            // Ajuste de días negativos
            if (dias < 0) {
                // Obtener el número de días del mes anterior a "hoy"
                const mesAnterior = new Date(hoy.getFullYear(), hoy.getMonth(), 0);
                dias += mesAnterior.getDate();
                meses--;
            }

            // Ajuste de meses negativos
            if (meses < 0) {
                años--;
                meses += 12;
            }

            // Manejo de plurales opcional
            const textoAnios = años === 1 ? 'año' : 'años';
            const textoMeses = meses === 1 ? 'mes' : 'meses';
            const textoDias = dias === 1 ? 'día' : 'días';

            return `${años} ${textoAnios}, ${meses} ${textoMeses}, ${dias} ${textoDias}`;
        };

        const fnAsignarEmpleado = (value: number) => {

            const empleadoSeleccionado = empleados.value.find(e => e.idempleado === value);

            if (empleadoSeleccionado) {

                // Asignamos directamente el descr en editedItem
                editedItem.proceso = empleadoSeleccionado.proceso?.descr || '';
                editedItem.subproceso = empleadoSeleccionado.subproceso?.descr || '';
            } else {
                editedItem.proceso = '';
                editedItem.subproceso = '';
            }

        };

        function getChipColor(item: PlanAccion) {
            if (!item.fecha_sugerencia) return ''
            const fechaImpl = new Date(item.fecha_implementacion).toDateString()
            const fechaSug = new Date(item.fecha_sugerencia).toDateString()
            return fechaImpl === fechaSug ? 'green' : 'orange'
        }

        const fnLimpiarAccidente = () => {
            Object.assign(editedItem, {
                id: null,
                idempleado: null,
                iddepartamento: null,
                idmotivo: null,
                idtipo_lesion: null,
                idcuerpo_partes: null,
                idcausante_accidente: null,
                descripcion: '',
                idcausante_lesion: null,
                foto: null,
                fecha_accidente: '',
                hora_accidente: '',
                st_7: false,
                idtipo_st7: null,
                fecha_st7: null,
                idcalificacion_st7: null,
                idtipo_st2: null,
                descripcion_plan_accion: null,
                actividades_realizadas: null
            });
        };

        onMounted(() => {
            fetchEmpleados();
            fetchDepartamentos();
            fetchMotivos();
            fetchTiposLesion();
            fetchCuerpoPartes();
            fetchAccidentes();
            fetchTiposSt7();
            fetchCalificaciones();
            fetchTiposSt2();
            fetchCausanteLesion();
        });
        return {
            isEditMode,
            search,
            dialog,
            valid,
            formRef,
            menuFecha,
            headers,
            items,
            filteredItems,
            fechaInicio,
            fechaFin,
            filtroCierre,
            empleados,
            departamentos,
            motivos,
            tiposLesion,
            cuerpoPartes,
            causantesLesion,
            tipost7,
            calificaciones,
            editedItem,
            fechaFormateada,
            panelActivo,
            selectedImage,
            dialogImage,
            loading,
            alertaMensaje,
            alertaVisible,
            alertaColor,
            selectedEmpleado,
            dialogST7,
            dialogPlanAccion,
            headersPlanesAccion,
            planesAccion,
            dialogNuevoPlan,
            planAccionEdit,
            dialogFechaImplementacion,
            accionFechaImplementacion,
            dialogConfirmarImplementacion,
            dialogConfirmarValidacion,
            dialogImageUpdate,
            accionValidacion,
            observacionesRechazo,
            dialogConfirmarEliminarPlan,
            dialogCierreActividad,
            observacionesCierre,
            dialogST2,
            tipoSt2,
            closeFormPlanAccion,
            abrirNuevoPlanAccion,
            openForm,
            closeForm,
            submitForm,
            openImage,
            calcularAntiguedad,
            fnAsignarEmpleado,
            openFormST7,
            closeFormST7,
            openFormPlanAccion,
            guardarPlanAccion,
            editarPlanAccion,
            eliminarPlanAccion,
            submitFormPlanAccion,
            submitFormST7,
            aceptarFechaImplementacion,
            rechazarFechaImplementacion,
            confirmarAccionFechaImplementacion,
            actividadRealizada,
            validarActividad,
            rechazarActividad,
            confirmarImplementacion,
            confirmarValidacion,
            getChipColor,
            eliminarPlanAccionConfirmado,
            formatDate,
            confirmarCierreActividad,
            openFormCierre,
            openFormUpdateST2,
            openFormUpdatePhoto,
            closeFormUpdatePhoto,
            submitFormUpdatePhoto,
            updateST2,
            contarPlanesNoValidados,
            todosPlanesValidados,
            contarPlanesValidados,
            fechaMin,
            fechaMax
        };
    },
});
</script>

<style scoped>
.v-data-table {
    margin-top: 20px;
}

.floating-alert {
    position: absolute;
    top: 10px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 3000;
    /* más alto que el v-dialog */
    width: 80%;
    /* opcional: ajustar ancho */
    text-align: center;
}
</style>
