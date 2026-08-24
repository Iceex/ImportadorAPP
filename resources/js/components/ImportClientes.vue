<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';

const archivo = ref(null);
const imports = ref([]);
const selectedImport = ref(null);
const clients = ref([]);
const search = ref('');
const loading = ref(false);
const error = ref(null);
let polling = null;
let searchTimeout = null;


const pagination = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
});

const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

const request = async (url, options = {}) => {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
            'X-CSRF-TOKEN': csrf(),
            ...(options.headers ?? {}),
        },
    });

    const data = await response.json();

    if (!response.ok) {
        throw new Error(data.message ?? 'Ocurrió un error inesperado.');
    }

    return data;
};

const cargarImportaciones = async () => {
    const data = await request('/api/imports');
    imports.value = data.data;
};

const seleccionarArchivo = (event) => {
    archivo.value = event.target.files[0] ?? null;
};

const importar = async () => {
    if (!archivo.value) return;

    loading.value = true;
    error.value = null;

    try {
        const formData = new FormData();
        formData.append('archivo', archivo.value);

        const data = await request('/api/imports', {
            method: 'POST',
            body: formData,
        });

        archivo.value = null;
        document.querySelector('#csv-file').value = '';
        await cargarImportaciones();
        await seleccionarImport(data.import_id);
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
};

const seleccionarImport = async (id) => {
    detenerPolling();
    error.value = null;

    try {
        selectedImport.value = await request(`/api/imports/${id}/status`);
        await cargarClientes();

        if (['pending', 'processing'].includes(selectedImport.value.status)) {
            iniciarPolling(id);
        }
    } catch (err) {
        error.value = err.message;
    }
};

const cargarClientes = async (page = 1) => {
    if (!selectedImport.value) return;

    const params = new URLSearchParams({
        search: search.value,
        page: page.toString(),
    });

    const data = await request(
        `/api/imports/${selectedImport.value.id}/clients?${params}`
    );

    clients.value = data.data;

    pagination.value = {
        current_page: data.current_page,
        last_page: data.last_page,
        total: data.total,
    };
};

const cambiarPagina = (page) => {
    if (
        page < 1 ||
        page > pagination.value.last_page ||
        page === pagination.value.current_page
    ) {
        return;
    }

    cargarClientes(page).catch((err) => {
        error.value = err.message;
    });
};

const consultarEstado = async () => {
    if (!selectedImport.value) return;

    selectedImport.value = await request(`/api/imports/${selectedImport.value.id}/status`);
    await cargarImportaciones();

    if (!['pending', 'processing'].includes(selectedImport.value.status)) {
        detenerPolling();
        await cargarClientes();
    }
};

const iniciarPolling = (id) => {
    detenerPolling();
    polling = setInterval(() => {
        consultarEstado(id).catch((err) => {
            error.value = err.message;
            detenerPolling();
        });
    }, 1500);
};

const detenerPolling = () => {
    if (polling) {
        clearInterval(polling);
        polling = null;
    }
};

watch(search, () => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(() => {
        cargarClientes(1).catch((err) => {
            error.value = err.message;
        });
    }, 300);
});

onMounted(() => {
    cargarImportaciones().catch((err) => (error.value = err.message));
});

onUnmounted(() => {
    detenerPolling();
    clearTimeout(searchTimeout);
});
</script>

<template>
    <div class="min-h-screen bg-gray-100 py-10">
        <div class="mx-auto max-w-6xl space-y-6 px-4">
            <div class="rounded-xl bg-white p-6 shadow">
                <h1 class="mb-5 text-2xl font-bold text-gray-800">Importación de contactos</h1>

                <form class="flex flex-col gap-3 md:flex-row" @submit.prevent="importar">
                    <input id="csv-file" type="file" accept=".csv,.txt" @change="seleccionarArchivo"
                        class="block flex-1 rounded-lg border border-gray-300 bg-white p-3 text-sm">
                    <button type="submit" :disabled="loading || !archivo"
                        class="rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">
                        {{ loading ? 'Enviando...' : 'Crear importación' }}
                    </button>
                </form>

                <div v-if="error" class="mt-4 rounded-lg bg-red-100 p-4 text-red-700">{{ error }}</div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="rounded-xl bg-white p-5 shadow">
                    <h2 class="mb-4 text-lg font-semibold">Mis importaciones</h2>
                    <div v-if="imports.length === 0" class="text-sm text-gray-500">No hay importaciones.</div>
                    <button v-for="item in imports" :key="item.id" type="button"
                        class="mb-2 block w-full rounded-lg border p-3 text-left hover:bg-gray-50"
                        :class="selectedImport?.id === item.id ? 'border-blue-500 bg-blue-50' : 'border-gray-200'"
                        @click="seleccionarImport(item.id)">
                        <div class="flex justify-between">
                            <span class="font-medium">Importación #{{ item.id }}</span>
                            <span class="text-sm">{{ item.estado }}</span>
                        </div>
                        <div class="mt-1 text-xs text-gray-500">{{ item.procesados }} procesados · {{ item.fallidos }} fallidos</div>
                    </button>
                </div>

                <div v-if="selectedImport" class="space-y-6 lg:col-span-2">
                    <div class="rounded-xl bg-white p-5 shadow">
                        <div class="mb-4 flex items-center justify-between gap-4">
                            <h2 class="text-lg font-semibold">Importación #{{ selectedImport.id }}</h2>
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-sm">{{ selectedImport.status }}</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                            <div class="rounded-lg bg-gray-50 p-3"><div class="text-xs text-gray-500">Total</div><strong>{{ selectedImport.total }}</strong></div>
                            <div class="rounded-lg bg-green-50 p-3"><div class="text-xs text-gray-500">Procesados</div><strong>{{ selectedImport.processed }}</strong></div>
                            <div class="rounded-lg bg-yellow-50 p-3"><div class="text-xs text-gray-500">Duplicados</div><strong>{{ selectedImport.duplicates }}</strong></div>
                            <div class="rounded-lg bg-red-50 p-3"><div class="text-xs text-gray-500">Fallidos</div><strong>{{ selectedImport.failed }}</strong></div>
                        </div>


                    </div>

                    <div class="rounded-xl bg-white p-5 shadow">
                        <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <h2 class="text-lg font-semibold">Contactos procesados</h2>
                            <input v-model="search" type="search" placeholder="Buscar email, nombre, apellido o país..."
                                class="w-full rounded-lg border border-gray-300 p-2 text-sm md:max-w-md">
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b text-gray-500">
                                    <tr><th class="p-2">Email</th><th class="p-2">Nombre</th><th class="p-2">Apellido</th><th class="p-2">País</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="client in clients" :key="client.id" class="border-b last:border-0">
                                        <td class="p-2">{{ client.email }}</td>
                                        <td class="p-2">{{ client.nombre }}</td>
                                        <td class="p-2">{{ client.apellido }}</td>
                                        <td class="p-2">{{ client.pais }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-if="pagination.last_page > 1"
                                class="mt-4 flex items-center justify-between">
                                <span class="text-sm text-gray-500">
                                    Página {{ pagination.current_page }}
                                    de {{ pagination.last_page }}
                                    · {{ pagination.total }} contactos
                                </span>

                                <div class="flex gap-2">
                                    <button
                                        type="button"
                                        :disabled="pagination.current_page === 1"
                                        @click="cambiarPagina(pagination.current_page - 1)"
                                        class="rounded-lg border px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50">
                                        Anterior
                                    </button>

                                    <button
                                        type="button"
                                        :disabled="pagination.current_page === pagination.last_page"
                                        @click="cambiarPagina(pagination.current_page + 1)"
                                        class="rounded-lg border px-3 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50">
                                        Siguiente
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
