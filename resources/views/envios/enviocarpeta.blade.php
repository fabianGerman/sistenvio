<x-app-layout>

    <x-slot name="header">
    </x-slot>

    <div class="py-12">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">

                <x-jet-authentication-card>

                    <x-slot name="logo">

                        <br><br/>
                        <br><br/>

                        <x-jet-authentication-card-logo />

                    </x-slot>


                    <x-jet-validation-errors class="mb-4" />

                    <h1 class="text-center">
                        FORMULARIO DE CARGA
                    </h1>


                    <form
                        id="formCarga"
                        method="POST"
                        action="{{ route('envio.registrar') }}"
                        enctype="multipart/form-data"
                    >

                        @csrf


                        {{-- CARPETA --}}

                        <div class="mt-4">

                            <x-jet-label
                                for="documentacion"
                                value="{{ __('SELECCIONAR CARPETA') }}"
                            />

                            <x-jet-input
                                id="documentacion"
                                class="block mt-1 w-full"
                                type="file"
                                webkitdirectory
                                directory
                                multiple
                                name="documentacion[]"
                                accept=".pdf,.zip,.rar"
                                required
                            />

                        </div>


                        {{-- PERIODO --}}

                        <div class="mt-4">

                            <x-jet-label
                                for="periodo"
                                value="{{ __('PERIODO') }}"
                            />

                            <x-jet-input
                                id="periodo"
                                class="block mt-1 w-full"
                                type="text"
                                name="periodo"
                                :value="old('periodo')"
                                required
                                placeholder="mm/yyyy"
                            />

                        </div>


                        {{-- INFORMACIÓN DE LA CARGA --}}

                        <div
                            id="informacionCarga"
                            class="mt-4"
                            style="display:none;"
                        >

                            <p id="cantidadArchivos"></p>

                            <p id="estadoCarga"></p>

                            <div
                                style="
                                    width:100%;
                                    background:#e5e7eb;
                                    height:20px;
                                    border-radius:5px;
                                    overflow:hidden;
                                    margin-top:10px;
                                "
                            >

                                <div
                                    id="barraProgreso"
                                    style="
                                        width:0%;
                                        height:100%;
                                        background:#2563eb;
                                        transition:width .3s;
                                    "
                                >
                                </div>

                            </div>

                            <p
                                id="porcentaje"
                                style="margin-top:5px;"
                            >
                                0%
                            </p>

                        </div>


                        <div id="resultadoCarga" class="mt-4" style="display:none;">

                            <h3 class="font-bold">Resultado de la carga</h3>

                            <p id="resumenCarga"></p>

                            <ul id="listaErrores"
                                class="mt-2 text-sm text-red-600"
                                style="max-height:250px; overflow-y:auto;">
                            </ul>

                            <button
                                type="button"
                                id="btnDescargarErrores"
                                class="mt-4 px-4 py-2 bg-red-600 text-white rounded"
                                style="display:none;"
                            >
                                DESCARGAR REPORTE DE ERRORES
                            </button>

                        </div>


                        {{-- BOTÓN --}}

                        <div class="flex items-center justify-end mt-4">

                            <x-jet-button
                                id="btnEnviar"
                                type="submit"
                                class="ml-4"
                            >
                                {{ __('ENVIAR') }}
                            </x-jet-button>

                        </div>


                    </form>

                </x-jet-authentication-card>

            </div>

        </div>

    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const $ = id => document.getElementById(id);

        const formulario = $('formCarga');
        const inputArchivos = $('documentacion');
        const periodo = $('periodo');
        const btnEnviar = $('btnEnviar');
        const informacionCarga = $('informacionCarga');
        const cantidadArchivos = $('cantidadArchivos');
        const estadoCarga = $('estadoCarga');
        const barraProgreso = $('barraProgreso');
        const porcentaje = $('porcentaje');
        const resultadoCarga = $('resultadoCarga');
        const resumenCarga = $('resumenCarga');
        const listaErrores = $('listaErrores');
        const btnDescargarErrores = $('btnDescargarErrores');

        // Una sola inicialización de este script por formulario.
        if (!formulario || formulario.dataset.cargaInicializada === '1') {
            return;
        }

        formulario.dataset.cargaInicializada = '1';

        // Una petición por archivo. Evita esperar indefinidamente.
        const MAX_ESPERA_MS = 300000; // 5 minutos por archivo.
        let cargando = false;
        let errores = [];

        estadoCarga.setAttribute('aria-live', 'polite');
        barraProgreso.setAttribute('role', 'progressbar');
        barraProgreso.setAttribute('aria-valuemin', '0');
        barraProgreso.setAttribute('aria-valuemax', '100');
        barraProgreso.setAttribute('aria-label', 'Progreso de procesamiento');

        function fijarProgreso(valor) {
            barraProgreso.style.width = valor + '%';
            barraProgreso.setAttribute('aria-valuenow', String(valor));
            porcentaje.textContent = valor + '%';
        }

        function registrarError(archivo, estado, motivo) {
            errores.push({
                archivo: archivo.name,
                ruta: archivo.webkitRelativePath || archivo.name,
                estado: estado,
                motivo: motivo
            });
        }

        function resultadoError(estado, motivo) {
            return { ok: false, estado: estado, motivo: motivo };
        }

        // Conservar el reporte anterior hasta que inicie otra carga.
        inputArchivos.addEventListener('change', function () {
            if (cargando) return;

            informacionCarga.style.display = 'block';
            cantidadArchivos.textContent =
                'Archivos seleccionados: ' + this.files.length;
            estadoCarga.textContent = 'Listo para comenzar.';
            fijarProgreso(0);
        });

        /*
        |--------------------------------------------------------------------------
        | SUBIR UN ARCHIVO Y CONFIRMAR EL REGISTRO
        |--------------------------------------------------------------------------
        */
        async function subirArchivo(archivo, periodoCarga, token) {
            const formData = new FormData();
            formData.append('_token', token);
            formData.append('periodo', periodoCarga);
            formData.append('documentacion[]', archivo, archivo.name);

            const controlador = new AbortController();

            const temporizador = setTimeout(
                () => controlador.abort(),
                MAX_ESPERA_MS
            );

            try {
                const respuesta = await fetch(formulario.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    redirect: 'manual',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token
                    },
                    body: formData,
                    signal: controlador.signal
                });

                if (respuesta.type === 'opaqueredirect' ||
                    respuesta.redirected ||
                    (respuesta.status >= 300 && respuesta.status < 400)) {
                    return resultadoError(
                        'NO CONFIRMADO',
                        'Redirección inesperada. Compruebe la sesión.'
                    );
                }

                if (respuesta.status === 419 || respuesta.status === 401) {
                    return resultadoError(
                        'RECHAZADO',
                        'HTTP ' + respuesta.status +
                        ': sesión vencida o token CSRF inválido.'
                    );
                }

                if (respuesta.status === 422) {
                    const datos = await respuesta.json().catch(() => null);
                    let mensaje = 'El archivo no superó la validación.';

                    if (datos && datos.errors) {
                        mensaje = Object.values(datos.errors).flat().join(' | ');
                    } else if (datos && datos.message) {
                        mensaje = datos.message;
                    }

                    return resultadoError('RECHAZADO', 'HTTP 422: ' + mensaje);
                }

                if (respuesta.status === 429) {
                    return resultadoError(
                        'NO CONFIRMADO',
                        'HTTP 429: límite de peticiones del servidor.'
                    );
                }

                if (!respuesta.ok) {
                    return resultadoError(
                        'NO CONFIRMADO',
                        'Error HTTP ' + respuesta.status +
                        '. Compruebe si el envío se registró.'
                    );
                }

                // Solo contabilizar como exitoso un registro confirmado por Laravel.
                const datos = await respuesta.json().catch(() => null);

                if (!datos ||
                    datos.success !== true ||
                    Number(datos.cantidad) !== 1) {
                    return resultadoError(
                        'NO CONFIRMADO',
                        'Laravel no confirmó el registro de un archivo.'
                    );
                }

                return { ok: true };

            } catch (error) {
                if (controlador.signal.aborted) {
                    return resultadoError(
                        'NO CONFIRMADO',
                        'Se agotó el tiempo de espera. Verifique el registro.'
                    );
                }

                return resultadoError(
                    'NO CONFIRMADO',
                    'Error de comunicación con el servidor. Verifique el registro.'
                );

            } finally {
                clearTimeout(temporizador);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PROCESAR LA CARPETA COMPLETA SIN INTERRUPCIONES POR ARCHIVO
        |--------------------------------------------------------------------------
        */
        formulario.addEventListener('submit', async function (event) {
            event.preventDefault();

            if (cargando) return;

            const archivos = Array.from(inputArchivos.files);
            const periodoCarga = periodo.value.trim();
            const campoToken = formulario.querySelector('input[name="_token"]');

            informacionCarga.style.display = 'block';

            if (archivos.length === 0) {
                estadoCarga.textContent = 'Debe seleccionar una carpeta.';
                return;
            }

            if (!periodoCarga) {
                estadoCarga.textContent = 'Debe ingresar el periodo.';
                return;
            }

            if (!campoToken || !campoToken.value) {
                estadoCarga.textContent = 'No se encontró el token CSRF.';
                return;
            }

            const token = campoToken.value;

            cargando = true;
            btnEnviar.disabled = true;
            inputArchivos.disabled = true;
            periodo.disabled = true;

            errores = [];
            let exitosos = 0;
            let procesados = 0;

            resultadoCarga.style.display = 'none';
            btnDescargarErrores.style.display = 'none';
            listaErrores.textContent = '';
            fijarProgreso(0);

            try {
                // Un único archivo en curso por usuario.
                for (let i = 0; i < archivos.length; i++) {
                    const archivo = archivos[i];

                    estadoCarga.textContent =
                        'Enviando archivo ' + (i + 1) +
                        ' de ' + archivos.length + '...';

                    try {
                        const resultado = await subirArchivo(
                            archivo, periodoCarga, token
                        );

                        if (resultado.ok) {
                            exitosos++;
                        } else {
                            registrarError(
                                archivo, resultado.estado, resultado.motivo
                            );
                        }

                    } catch (error) {
                        registrarError(
                            archivo,
                            'NO CONFIRMADO',
                            'Error inesperado. Verifique el registro.'
                        );

                    } finally {
                        procesados++;
                        fijarProgreso(Math.round(
                            procesados / archivos.length * 100
                        ));

                        estadoCarga.textContent =
                            'Procesados: ' + procesados +
                            ' de ' + archivos.length +
                            ' | Exitosos: ' + exitosos +
                            ' | Con incidencias: ' + errores.length;
                    }

                    // No se usa break ni return ante errores individuales.
                    // Se continúa con el siguiente archivo.
                }

            } finally {
                const rechazados = errores.filter(
                    error => error.estado === 'RECHAZADO'
                ).length;
                const noConfirmados = errores.length - rechazados;

                resultadoCarga.style.display = 'block';
                resumenCarga.textContent =
                    'Total: ' + archivos.length +
                    ' | Procesados: ' + procesados +
                    ' | Exitosos: ' + exitosos +
                    ' | Rechazados: ' + rechazados +
                    ' | No confirmados: ' + noConfirmados;

                estadoCarga.textContent = errores.length === 0
                    ? 'Todos los archivos fueron registrados correctamente.'
                    : 'Procesamiento finalizado. Descargue el reporte de incidencias.';

                listaErrores.textContent = '';

                // textContent evita interpretar nombres de archivos como HTML.
                for (const error of errores) {
                    const elemento = document.createElement('li');
                    elemento.textContent = '[' + error.estado + '] ' +
                        error.ruta + ' — ' + error.motivo;
                    listaErrores.appendChild(elemento);
                }

                btnDescargarErrores.style.display =
                    errores.length > 0 ? 'inline-block' : 'none';

                cargando = false;
                btnEnviar.disabled = false;
                inputArchivos.disabled = false;
                periodo.disabled = false;

                // Evitar repetir por accidente toda la selección.
                // El reporte sigue visible y se puede seleccionar otra carpeta.
                inputArchivos.value = '';
            }
        });

        /*
        |--------------------------------------------------------------------------
        | DESCARGAR REPORTE DE INCIDENCIAS
        |--------------------------------------------------------------------------
        */
        btnDescargarErrores.addEventListener('click', function () {
            if (errores.length === 0) return;

            const lineas = [
                'REPORTE DE ARCHIVOS CON INCIDENCIAS',
                'Fecha: ' + new Date().toLocaleString(),
                'Cantidad: ' + errores.length,
                '',
                'Los registros NO CONFIRMADOS deben verificarse antes de reintentar.',
                ''
            ];

            errores.forEach(function (error, indice) {
                lineas.push(
                    'ARCHIVO N° ' + (indice + 1),
                    'Nombre: ' + error.archivo,
                    'Ruta: ' + error.ruta,
                    'Estado: ' + error.estado,
                    'Motivo: ' + error.motivo,
                    '-------------------------------------',
                    ''
                );
            });

            const blob = new Blob(
                ['\uFEFF', lineas.join('\r\n')],
                { type: 'text/plain;charset=utf-8' }
            );

            const url = URL.createObjectURL(blob);
            const enlace = document.createElement('a');
            enlace.href = url;
            enlace.download = 'archivos_con_errores.txt';

            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();

            setTimeout(() => URL.revokeObjectURL(url), 1000);
        });
    });
    </script>
</x-app-layout>
