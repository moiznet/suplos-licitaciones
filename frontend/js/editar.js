/**
 * editar.js
 * Lógica Vue 2 para el formulario de edición de ofertas.
 * Precarga los datos existentes y soporta carga de documentos (multipart/form-data).
 */
new Vue({
    el: '#app',
    data: {
        ofertaId:           null,
        form: {
            consecutivo:  '',
            objeto:       '',
            descripcion:  '',
            moneda:       '',
            presupuesto:  '',
            actividad_id: '',
            fecha_inicio: '',
            hora_inicio:  '',
            fecha_cierre: '',
            hora_cierre:  '',
        },
        documentos:          [],
        docNuevo: {
            titulo:      '',
            descripcion: '',
            archivo:     null,
        },
        errores:             {},
        actividades:         [],
        cargandoActividades: true,
        cargandoOferta:      true,
        guardando:           false,
        alerta:              { visible: false, tipo: 'success', mensaje: '' },
        API_URL:             API_BASE_URL,
        isOpen:              false,
        actividadQuery:      '',
        scrollTop:           0,
        itemSize:            40,
        visibleCount:        10,
    },
    computed: {
        formularioValido() {
            const f = this.form;
            const camposLlenos = f.objeto && f.descripcion && f.moneda &&
                                 f.presupuesto && f.actividad_id &&
                                 f.fecha_inicio && f.hora_inicio &&
                                 f.fecha_cierre && f.hora_cierre;

            // En edición debe haber al menos 1 documento existente O uno nuevo listo para cargar
            const tieneDocumento = this.documentos.length > 0 || this.docNuevo.archivo !== null;

            const sinErrores = Object.values(this.errores).every(e => !e);
            return camposLlenos && tieneDocumento && sinErrores;
        },
        filteredActividades() {
            const q = (this.actividadQuery || '').trim().toLowerCase();
            if (!q) return this.actividades;
            return this.actividades.filter((a) => {
                const text = `${a.codigo_producto || ''} ${a.producto || ''} ${a.segmento || ''} ${a.familia || ''} ${a.clase || ''}`.toLowerCase();
                return text.includes(q);
            });
        },
        useVirtualScroll() {
            return this.filteredActividades.length > 80;
        },
        totalHeight() {
            return this.filteredActividades.length * this.itemSize;
        },
        startOffset() {
            const maxStart = Math.max(0, this.totalHeight - this.visibleCount * this.itemSize);
            return Math.min(this.scrollTop, maxStart);
        },
        visibleActividades() {
            const start = Math.floor(this.startOffset / this.itemSize);
            const end = start + this.visibleCount + 8;
            return this.filteredActividades.slice(start, end);
        },
        selectedActividadText() {
            const actividad = this.actividades.find((a) => String(a.id) === String(this.form.actividad_id));
            if (!actividad) return '';
            return `[${actividad.codigo_producto}] ${actividad.producto} — ${actividad.clase}`;
        },
    },
    mounted() {
        document.addEventListener('click', this.handleClickOutside);

        // Leer el ID de la URL: editar.html?id=5
        const params   = new URLSearchParams(window.location.search);
        this.ofertaId  = params.get('id');

        if (!this.ofertaId) {
            this.mostrarAlerta('ID de oferta no encontrado. Regresando al listado…', 'danger');
            setTimeout(() => { window.location.href = 'index.html'; }, 2000);
            return;
        }

        Promise.all([this.cargarOferta(), this.cargarActividades()]);
    },
    beforeDestroy() {
        document.removeEventListener('click', this.handleClickOutside);
    },
    methods: {
        toggleDropdown() {
            if (this.cargandoActividades) return;
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.$nextTick(() => {
                    this.scrollTop = 0;
                    if (this.$refs.actividadScroller) {
                        this.$refs.actividadScroller.scrollTop = 0;
                    }
                });
            }
        },

        seleccionarOpcion(actividad) {
            this.form.actividad_id = actividad.id;
            this.isOpen = false;
            this.actividadQuery = '';
            this.scrollTop = 0;
            if (this.$refs.actividadScroller) {
                this.$refs.actividadScroller.scrollTop = 0;
            }
        },

        onScroll() {
            if (!this.$refs.actividadScroller) return;
            this.scrollTop = this.$refs.actividadScroller.scrollTop;
        },

        resetVirtualScroll() {
            this.scrollTop = 0;
            this.$nextTick(() => {
                if (this.$refs.actividadScroller) {
                    this.$refs.actividadScroller.scrollTop = 0;
                }
            });
        },

        handleClickOutside(event) {
            const container = this.$refs.actividadContainer;
            if (container && !container.contains(event.target)) {
                this.isOpen = false;
            }
        },

        async cargarOferta() {
            try {
                const res = await api.get(`/oferta/show/${this.ofertaId}`);
                const o   = res.data;
                this.form = {
                    consecutivo:  o.consecutivo,
                    objeto:       o.objeto,
                    descripcion:  o.descripcion,
                    moneda:       o.moneda,
                    presupuesto:  o.presupuesto,
                    actividad_id: o.actividad_id,
                    fecha_inicio: o.fecha_inicio,
                    hora_inicio:  o.hora_inicio?.slice(0, 5),
                    fecha_cierre: o.fecha_cierre,
                    hora_cierre:  o.hora_cierre?.slice(0, 5),
                };
                this.documentos = o.documentos || [];
            } catch {
                this.mostrarAlerta('No se pudo cargar la oferta.', 'danger');
            } finally {
                this.cargandoOferta = false;
            }
        },

        async cargarActividades() {
            try {
                const res = await api.get('/actividad/index');
                this.actividades = res.data;
            } catch {
                this.mostrarAlerta('No se pudieron cargar las actividades.', 'danger');
            } finally {
                this.cargandoActividades = false;
            }
        },

        seleccionarArchivo(event) {
            const file = event.target.files[0];
            if (!file) { this.docNuevo.archivo = null; return; }

            const ext = file.name.split('.').pop().toLowerCase();
            if (!['pdf', 'zip'].includes(ext)) {
                this.errores = { ...this.errores, archivo: 'Solo se permiten archivos PDF o ZIP.' };
                this.$refs.inputArchivo.value = '';
                this.docNuevo.archivo = null;
                return;
            }
            this.errores = { ...this.errores, archivo: '' };
            this.docNuevo.archivo = file;
        },

        // ---- Validaciones ----

        validarObjeto() {
            const v = this.form.objeto.trim();
            this.errores = { ...this.errores, objeto: !v ? 'Obligatorio.' : v.length > 150 ? 'Máx. 150 caracteres.' : '' };
        },
        validarDescripcion() {
            const v = this.form.descripcion.trim();
            this.errores = { ...this.errores, descripcion: !v ? 'Obligatorio.' : v.length > 400 ? 'Máx. 400 caracteres.' : '' };
        },
        validarPresupuesto() {
            const v = parseFloat(this.form.presupuesto);
            this.errores = { ...this.errores, presupuesto:
                !this.form.presupuesto ? 'Obligatorio.' :
                isNaN(v) || v <= 0   ? 'Debe ser mayor a 0.' :
                !/^\d+(\.\d{1,2})?$/.test(String(this.form.presupuesto)) ? 'Máx. 2 decimales.' : ''
            };
        },
        validarCronograma() {
            const { fecha_inicio, hora_inicio, fecha_cierre, hora_cierre } = this.form;
            this.errores = { ...this.errores, hora_cierre: '' };
            if (fecha_inicio && hora_inicio && fecha_cierre && hora_cierre) {
                const ini = new Date(`${fecha_inicio}T${hora_inicio}`);
                const cie = new Date(`${fecha_cierre}T${hora_cierre}`);
                if (ini >= cie) {
                    this.errores = { ...this.errores, hora_cierre: 'El cierre debe ser posterior al inicio.' };
                }
            }
        },

        contadorClass(texto, max) {
            const l = (texto || '').length;
            return l >= max ? 'danger' : l >= max * 0.85 ? 'warning' : '';
        },

        /** Envía los datos como FormData (necesario para adjuntar el archivo) */
        async guardar() {
            this.validarObjeto();
            this.validarDescripcion();
            this.validarPresupuesto();
            this.validarCronograma();

            // Validar documento si se está intentando adjuntar uno nuevo
            if (this.docNuevo.archivo) {
                if (!this.docNuevo.titulo.trim()) {
                    this.errores = { ...this.errores, doc_titulo: 'El título del documento es obligatorio.' };
                    return;
                }
                if (!this.docNuevo.descripcion.trim()) {
                    this.errores = { ...this.errores, doc_descripcion: 'La descripción del documento es obligatoria.' };
                    return;
                }
            }

            if (!this.formularioValido) {
                this.mostrarAlerta('Por favor corrige los errores antes de guardar.', 'warning');
                return;
            }

            this.guardando = true;

            // Construir FormData para enviar campos de texto + archivo
            const fd = new FormData();
            fd.append('id',           this.ofertaId);
            fd.append('objeto',       this.form.objeto);
            fd.append('descripcion',  this.form.descripcion);
            fd.append('moneda',       this.form.moneda);
            fd.append('presupuesto',  this.form.presupuesto);
            fd.append('actividad_id', this.form.actividad_id);
            fd.append('fecha_inicio', this.form.fecha_inicio);
            fd.append('hora_inicio',  this.form.hora_inicio);
            fd.append('fecha_cierre', this.form.fecha_cierre);
            fd.append('hora_cierre',  this.form.hora_cierre);

            if (this.docNuevo.archivo) {
                fd.append('archivo',         this.docNuevo.archivo);
                fd.append('doc_titulo',      this.docNuevo.titulo);
                fd.append('doc_descripcion', this.docNuevo.descripcion);
            }

            try {
                await axios.post(`${API_BASE_URL}/oferta/update`, fd, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                });
                this.mostrarAlerta('✅ Oferta actualizada correctamente.', 'success');
                setTimeout(() => { window.location.href = `detalle.html?id=${this.ofertaId}`; }, 1800);
            } catch (err) {
                const msg = err.response?.data?.errors?.join('<br>') ||
                            err.response?.data?.message ||
                            'Error al guardar la oferta.';
                this.mostrarAlerta(msg, 'danger');
            } finally {
                this.guardando = false;
            }
        },

        mostrarAlerta(mensaje, tipo = 'success') {
            this.alerta = { visible: true, tipo, mensaje };
            if (tipo === 'success') setTimeout(() => { this.alerta.visible = false; }, 5000);
        },
    },
});
