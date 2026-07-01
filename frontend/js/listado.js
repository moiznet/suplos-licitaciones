/**
 * listado.js
 * Lógica Vue 2 para la vista de listado de ofertas (index.html).
 * Funcionalidades: búsqueda con debounce, paginación, exportar Excel.
 */
new Vue({
    el: '#app',
    data: {
        ofertas:     [],
        cargando:    true,
        exportando:  false,
        filtro:      '',
        porPagina:   10,
        paginacion:  {},
        alerta:      { visible: false, tipo: 'success', mensaje: '' },
        debounceTimer: null,
    },
    computed: {
        /** Genera el rango de páginas para la paginación */
        paginas() {
            const total  = this.paginacion.last_page || 1;
            const actual = this.paginacion.current_page || 1;
            const delta  = 2;
            const rango  = [];
            for (let i = Math.max(1, actual - delta); i <= Math.min(total, actual + delta); i++) {
                rango.push(i);
            }
            return rango;
        },
    },
    mounted() {
        this.cargar(1);
    },
    methods: {
        /** Carga el listado de ofertas paginado */
        async cargar(pagina = 1) {
            this.cargando = true;
            try {
                const res = await api.get('/oferta/index', {
                    params: {
                        search:   this.filtro,
                        page:     pagina,
                        per_page: this.porPagina,
                    },
                });
                this.ofertas    = res.data.data || [];
                this.paginacion = {
                    current_page: res.data.current_page,
                    last_page:    res.data.last_page,
                    total:        res.data.total,
                };
            } catch (err) {
                this.mostrarAlerta('Error al cargar las ofertas.', 'danger');
            } finally {
                this.cargando = false;
            }
        },

        /** Búsqueda con debounce de 400ms para no disparar en cada tecla */
        buscarConDebounce() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.cargar(1), 400);
        },

        limpiarFiltro() {
            this.filtro = '';
            this.cargar(1);
        },

        /** Descarga el reporte Excel desde el backend */
        async exportarExcel() {
            this.exportando = true;
            try {
                const res = await axios.get(`${API_BASE_URL}/oferta/excel`, {
                    params:       { search: this.filtro },
                    responseType: 'blob',
                });
                const url  = window.URL.createObjectURL(new Blob([res.data]));
                const link = document.createElement('a');
                link.href  = url;
                link.setAttribute('download', `licitaciones_${new Date().toISOString().slice(0,10)}.xlsx`);
                document.body.appendChild(link);
                link.click();
                link.remove();
            } catch {
                this.mostrarAlerta('Error al generar el reporte Excel.', 'danger');
            } finally {
                this.exportando = false;
            }
        },

        /** Trunca texto largo para la tabla */
        truncar(texto, max) {
            return texto && texto.length > max ? texto.slice(0, max) + '…' : texto;
        },

        /** Formatea fecha YYYY-MM-DD a DD/MM/YYYY */
        formatFecha(fecha) {
            if (!fecha) return '-';
            const [y, m, d] = fecha.split('-');
            return `${d}/${m}/${y}`;
        },

        /** Clase Bootstrap según estado de la oferta */
        estadoClass(estado) {
            const mapa = { 'Activo': 'badge-activo', 'Inactivo': 'badge-inactivo' };
            return mapa[estado] || 'badge-borrador';
        },

        mostrarAlerta(mensaje, tipo = 'success') {
            this.alerta = { visible: true, tipo, mensaje };
            setTimeout(() => { this.alerta.visible = false; }, 4000);
        },
    },
});
