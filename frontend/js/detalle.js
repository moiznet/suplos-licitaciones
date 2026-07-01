/**
 * detalle.js
 * Lógica Vue 2 para la vista de detalle de oferta (detalle.html).
 * Carga la oferta con sus documentos y actividad usando Eager Loading del backend.
 */
new Vue({
    el: '#app',
    data: {
        oferta:   null,
        cargando: true,
        tab:      'info',  // 'info' | 'cronograma' | 'documentos'
        API_URL:  API_BASE_URL,
    },
    mounted() {
        const params  = new URLSearchParams(window.location.search);
        const id      = params.get('id');

        if (!id) {
            this.cargando = false;
            return;
        }
        this.cargar(id);
    },
    methods: {
        async cargar(id) {
            try {
                const res    = await api.get(`/oferta/show/${id}`);
                this.oferta  = res.data;
            } catch {
                this.oferta = null;
            } finally {
                this.cargando = false;
            }
        },

        formatFecha(fecha) {
            if (!fecha) return '-';
            const [y, m, d] = fecha.split('-');
            return `${d}/${m}/${y}`;
        },

        formatMoneda(valor) {
            return parseFloat(valor).toLocaleString('es-CO', { minimumFractionDigits: 2 });
        },

        estadoClass(estado) {
            return estado === 'Activo' ? 'bg-success' : 'bg-secondary';
        },
    },
});
