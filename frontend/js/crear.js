/**
 * crear.js
 * Lógica Vue 2 para el formulario de creación de ofertas.
 * Valida en frontend antes de enviar al backend vía Axios.
 */
new Vue({
    el: '#app',
    data: {
        form: {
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
        errores:            {},
        actividades:        [],
        cargandoActividades: true,
        guardando:          false,
        alerta:             { visible: false, tipo: 'success', mensaje: '' },
        isOpen:            false,
        actividadQuery:    '',
        scrollTop:         0,
        itemSize:          40,
        visibleCount:      10,
    },
    computed: {
        /** El botón de guardar solo se activa si no hay errores y todos los campos tienen valor */
        formularioValido() {
            const f = this.form;
            const camposLlenos = f.objeto && f.descripcion && f.moneda &&
                                 f.presupuesto && f.actividad_id &&
                                 f.fecha_inicio && f.hora_inicio &&
                                 f.fecha_cierre && f.hora_cierre;
            const sinErrores = Object.values(this.errores).every(e => !e);
            return camposLlenos && sinErrores;
        },

        selectedActividadText() {
            const selected = this.actividades.find(a => String(a.id) === String(this.form.actividad_id));
            return selected ? `[${selected.codigo_producto}] ${selected.producto} — ${selected.clase}` : '';
        },

        filteredActividades() {
            const term = this.actividadQuery.trim().toLowerCase();
            if (!term) return this.actividades;

            const matchesCodigo = [];
            const matchesProducto = [];

            this.actividades.forEach(a => {
                const codigo = String(a.codigo_producto || '').toLowerCase();
                const producto = String(a.producto || '').toLowerCase();

                if (codigo.includes(term)) {
                    matchesCodigo.push(a);
                } else if (producto.includes(term)) {
                    matchesProducto.push(a);
                }
            });

            return matchesCodigo.concat(matchesProducto);
        },

        startIndex() {
            const maxStart = Math.max(0, this.filteredActividades.length - this.visibleCount);
            return Math.min(Math.floor(this.scrollTop / this.itemSize), maxStart);
        },

        visibleActividades() {
            const start = this.startIndex;
            const end = start + this.visibleCount + 4;
            return this.filteredActividades.slice(start, end);
        },

        startOffset() {
            return this.startIndex * this.itemSize;
        },

        totalHeight() {
            return this.filteredActividades.length * this.itemSize;
        },

        useVirtualScroll() {
            return this.filteredActividades.length > this.visibleCount + 4;
        },
    },
    watch: {
        actividadQuery() {
            this.resetVirtualScroll();
        },
    },
    mounted() {
        this.cargarActividades();
        document.addEventListener('click', this.handleClickOutside);
    },
    destroyed() {
        document.removeEventListener('click', this.handleClickOutside);
    },
    methods: {
        /** Carga la maestra de actividades UNSPSC desde la API */
        async cargarActividades() {
            try {
                const res = await api.get('/actividad/index');
                const actividades = res.data || [];
                this.actividades = Object.freeze(actividades.map(item => Object.freeze(item)));
            } catch {
                this.mostrarAlerta('No se pudieron cargar las actividades.', 'danger');
            } finally {
                this.cargandoActividades = false;
            }
        },

        toggleDropdown() {
            if (this.cargandoActividades) return;
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.$nextTick(() => {
                    this.resetVirtualScroll();
                });
            }
        },

        seleccionarOpcion(item) {
            this.form.actividad_id = item.id;
            this.errores.actividad_id = '';
            this.isOpen = false;
        },

        onScroll(event) {
            this.scrollTop = event.target.scrollTop;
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
            if (!container) return;
            if (!container.contains(event.target)) {
                this.isOpen = false;
            }
        },

        // ---- Validaciones individuales ----

        validarObjeto() {
            const val = this.form.objeto.trim();
            if (!val)             this.errores = { ...this.errores, objeto: 'El objeto es obligatorio.' };
            else if (val.length > 150) this.errores = { ...this.errores, objeto: 'Máximo 150 caracteres.' };
            else                  this.errores = { ...this.errores, objeto: '' };
        },

        validarDescripcion() {
            const val = this.form.descripcion.trim();
            if (!val)             this.errores = { ...this.errores, descripcion: 'La descripción es obligatoria.' };
            else if (val.length > 400) this.errores = { ...this.errores, descripcion: 'Máximo 400 caracteres.' };
            else                  this.errores = { ...this.errores, descripcion: '' };
        },

        validarPresupuesto() {
            const val = parseFloat(this.form.presupuesto);
            if (!this.form.presupuesto)    this.errores = { ...this.errores, presupuesto: 'El presupuesto es obligatorio.' };
            else if (isNaN(val) || val <= 0) this.errores = { ...this.errores, presupuesto: 'Debe ser un número mayor a 0.' };
            else if (!/^\d+(\.\d{1,2})?$/.test(String(this.form.presupuesto))) {
                this.errores = { ...this.errores, presupuesto: 'Máximo 2 decimales.' };
            } else {
                this.errores = { ...this.errores, presupuesto: '' };
            }
        },

        /** Valida que inicio < cierre */
        validarCronograma() {
            const { fecha_inicio, hora_inicio, fecha_cierre, hora_cierre } = this.form;
            this.errores = { ...this.errores, fecha_cierre: '', hora_cierre: '' };

            if (fecha_inicio && hora_inicio && fecha_cierre && hora_cierre) {
                const inicio = new Date(`${fecha_inicio}T${hora_inicio}`);
                const cierre = new Date(`${fecha_cierre}T${hora_cierre}`);
                if (inicio >= cierre) {
                    this.errores = {
                        ...this.errores,
                        hora_cierre: 'La fecha/hora de cierre debe ser mayor a la de inicio.',
                    };
                }
            }
        },

        /** Clase del contador de caracteres */
        contadorClass(texto, max) {
            const len = (texto || '').length;
            if (len >= max)         return 'danger';
            if (len >= max * 0.85)  return 'warning';
            return '';
        },

        /** Envía el formulario al backend */
        async guardar() {
            // Re-validar todo antes de enviar
            this.validarObjeto();
            this.validarDescripcion();
            this.validarPresupuesto();
            this.validarCronograma();

            if (!this.formularioValido) {
                this.mostrarAlerta('Por favor corrige los errores antes de guardar.', 'warning');
                return;
            }

            this.guardando = true;
            try {
                const res = await api.post('/oferta/store', this.form);
                this.mostrarAlerta(
                    `✅ Oferta creada exitosamente. Consecutivo: <strong>${res.data.consecutivo}</strong>`,
                    'success'
                );
                setTimeout(() => { window.location.href = 'index.html'; }, 2000);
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
            if (tipo === 'success') {
                setTimeout(() => { this.alerta.visible = false; }, 5000);
            }
        },
    },
});
