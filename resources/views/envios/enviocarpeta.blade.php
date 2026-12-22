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

            const formulario =
                document.getElementById('formCarga');

            const inputArchivos =
                document.getElementById('documentacion');

            const periodo =
                document.getElementById('periodo');

            const btnEnviar =
                document.getElementById('btnEnviar');

            const informacionCarga =
                document.getElementById('informacionCarga');

            const cantidadArchivos =
                document.getElementById('cantidadArchivos');

            const estadoCarga =
                document.getElementById('estadoCarga');

            const barraProgreso =
                document.getElementById('barraProgreso');

            const porcentaje =
                document.getElementById('porcentaje');


            /*
            |--------------------------------------------------------------------------
            | TAMAÑO MÁXIMO DE CADA LOTE
            |--------------------------------------------------------------------------
            |
            | 15 MB por petición.
            |
            | Esto ayuda a evitar el timeout del hosting.
            |
            */

            const TAMANIO_MAXIMO_LOTE =
                15 * 1024 * 1024;


            /*
            |--------------------------------------------------------------------------
            | MOSTRAR CANTIDAD DE ARCHIVOS
            |--------------------------------------------------------------------------
            */

            inputArchivos.addEventListener(
                'change',
                function () {

                    const archivos =
                        Array.from(this.files);

                    informacionCarga.style.display =
                        'block';

                    cantidadArchivos.innerText =
                        'Archivos seleccionados: ' +
                        archivos.length;

                    estadoCarga.innerText =
                        'Listo para comenzar la carga.';

                    barraProgreso.style.width =
                        '0%';

                    porcentaje.innerText =
                        '0%';
                }
            );


            /*
            |--------------------------------------------------------------------------
            | CREAR LOTES
            |--------------------------------------------------------------------------
            */

            function crearLotes(archivos) {

                const lotes = [];

                let loteActual = [];

                let tamanioActual = 0;


                archivos.forEach(function (archivo) {

                    /*
                    | Si agregar este archivo supera los
                    | 15 MB, cerramos el lote actual.
                    */

                    if (
                        loteActual.length > 0 &&
                        tamanioActual + archivo.size >
                        TAMANIO_MAXIMO_LOTE
                    ) {

                        lotes.push(loteActual);

                        loteActual = [];

                        tamanioActual = 0;
                    }


                    loteActual.push(archivo);

                    tamanioActual += archivo.size;
                });


                /*
                | Agregar el último lote
                */

                if (loteActual.length > 0) {

                    lotes.push(loteActual);
                }


                return lotes;
            }


            /*
            |--------------------------------------------------------------------------
            | SUBMIT
            |--------------------------------------------------------------------------
            */

            formulario.addEventListener(
                'submit',
                async function (event) {

                    /*
                    | Evitamos que el formulario mande
                    | todos los archivos juntos.
                    */

                    event.preventDefault();


                    const archivos =
                        Array.from(inputArchivos.files);


                    /*
                    |--------------------------------------------------------------------------
                    | VALIDACIONES
                    |--------------------------------------------------------------------------
                    */

                    if (archivos.length === 0) {

                        alert(
                            'Debe seleccionar una carpeta.'
                        );

                        return;
                    }


                    if (periodo.value.trim() === '') {

                        alert(
                            'Debe ingresar el periodo.'
                        );

                        return;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | CREAR LOTES
                    |--------------------------------------------------------------------------
                    */

                    const lotes =
                        crearLotes(archivos);


                    console.log(
                        'Cantidad de archivos:',
                        archivos.length
                    );

                    console.log(
                        'Cantidad de lotes:',
                        lotes.length
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | BLOQUEAR BOTÓN
                    |--------------------------------------------------------------------------
                    */

                    btnEnviar.disabled = true;

                    informacionCarga.style.display =
                        'block';


                    let archivosProcesados = 0;


                    try {

                        /*
                        |--------------------------------------------------------------------------
                        | RECORRER LOS LOTES
                        |--------------------------------------------------------------------------
                        */

                        for (
                            let numeroLote = 0;
                            numeroLote < lotes.length;
                            numeroLote++
                        ) {

                            const lote =
                                lotes[numeroLote];


                            const formData =
                                new FormData();


                            /*
                            |--------------------------------------------------------------------------
                            | TOKEN CSRF
                            |--------------------------------------------------------------------------
                            */

                            formData.append(
                                '_token',
                                '{{ csrf_token() }}'
                            );


                            /*
                            |--------------------------------------------------------------------------
                            | PERIODO
                            |--------------------------------------------------------------------------
                            */

                            formData.append(
                                'periodo',
                                periodo.value
                            );


                            /*
                            |--------------------------------------------------------------------------
                            | ARCHIVOS
                            |--------------------------------------------------------------------------
                            */

                            lote.forEach(
                                function (archivo) {

                                    formData.append(
                                        'documentacion[]',
                                        archivo,
                                        archivo.name
                                    );

                                }
                            );


                            /*
                            |--------------------------------------------------------------------------
                            | INFORMAR LOTE
                            |--------------------------------------------------------------------------
                            */

                            estadoCarga.innerText =
                                'Enviando lote ' +
                                (numeroLote + 1) +
                                ' de ' +
                                lotes.length +
                                '...';


                            /*
                            |--------------------------------------------------------------------------
                            | ENVIAR A LARAVEL
                            |--------------------------------------------------------------------------
                            */

                            const respuesta =
                                await fetch(
                                    formulario.action,
                                    {
                                        method: 'POST',

                                        headers: {

                                            'Accept':
                                                'application/json',

                                            'X-Requested-With':
                                                'XMLHttpRequest'
                                        },

                                        body: formData
                                    }
                                );


                            /*
                            |--------------------------------------------------------------------------
                            | ERROR DEL SERVIDOR
                            |--------------------------------------------------------------------------
                            */

                            if (!respuesta.ok) {

                                let mensaje =
                                    'Error al procesar el lote.';


                                try {

                                    const error =
                                        await respuesta.json();


                                    if (error.message) {

                                        mensaje =
                                            error.message;
                                    }


                                    if (error.errors) {

                                        const errores =
                                            Object.values(
                                                error.errors
                                            ).flat();

                                        mensaje =
                                            errores.join('\n');
                                    }

                                } catch (e) {

                                    mensaje =
                                        await respuesta.text();

                                }


                                throw new Error(
                                    mensaje
                                );
                            }


                            /*
                            |--------------------------------------------------------------------------
                            | ACTUALIZAR PROGRESO
                            |--------------------------------------------------------------------------
                            */

                            archivosProcesados +=
                                lote.length;


                            const progreso =
                                Math.round(
                                    (
                                        archivosProcesados /
                                        archivos.length
                                    ) * 100
                                );


                            barraProgreso.style.width =
                                progreso + '%';


                            porcentaje.innerText =
                                progreso + '%';


                            estadoCarga.innerText =
                                'Procesados ' +
                                archivosProcesados +
                                ' de ' +
                                archivos.length +
                                ' archivos.';

                        }


                        /*
                        |--------------------------------------------------------------------------
                        | FINALIZÓ CORRECTAMENTE
                        |--------------------------------------------------------------------------
                        */

                        barraProgreso.style.width =
                            '100%';

                        porcentaje.innerText =
                            '100%';


                        estadoCarga.innerText =
                            'Todos los archivos fueron procesados correctamente.';


                        alert(
                            'La carpeta se cargó correctamente.'
                        );


                        /*
                        |--------------------------------------------------------------------------
                        | REDIRECCIONAR AL LISTADO
                        |--------------------------------------------------------------------------
                        |
                        | Puedes cambiar esta URL si tu ruta
                        | de listado tiene otro nombre.
                        |
                        */

                        setTimeout(
                            function () {

                                window.location.reload();

                            },
                            1000
                        );


                    } catch (error) {

                        console.error(error);


                        estadoCarga.innerText =
                            'Error durante la carga.';


                        alert(
                            'Ocurrió un error:\n\n' +
                            error.message
                        );

                    } finally {

                        /*
                        |--------------------------------------------------------------------------
                        | HABILITAR BOTÓN
                        |--------------------------------------------------------------------------
                        */

                        btnEnviar.disabled = false;

                    }

                }
            );

        });

    </script>


</x-app-layout>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const formulario = document.getElementById('formCarga');
    const inputArchivos = document.getElementById('documentacion');
    const periodo = document.getElementById('periodo');
    const btnEnviar = document.getElementById('btnEnviar');
    const informacionCarga = document.getElementById('informacionCarga');
    const cantidadArchivos = document.getElementById('cantidadArchivos');
    const estadoCarga = document.getElementById('estadoCarga');
    const barraProgreso = document.getElementById('barraProgreso');
    const porcentaje = document.getElementById('porcentaje');

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    const CONCURRENCIA = 1;

    let errores = [];
    let cargando = false;

    /*
    |--------------------------------------------------------------------------
    | CREAR PANEL DE RESULTADOS
    |--------------------------------------------------------------------------
    */

    const resultadoCarga =
        document.getElementById('resultadoCarga')
        || document.createElement('div');

    resultadoCarga.id = 'resultadoCarga';

    resultadoCarga.className = 'mt-4';

    resultadoCarga.style.display = 'none';

    resultadoCarga.innerHTML = `
        <h3 class="font-bold">RESULTADO DE LA CARGA</h3>

        <p id="resumenCarga" class="mt-2"></p>

        <ul id="listaErrores"
            class="mt-2 text-sm text-red-600"
            style="max-height:250px; overflow-y:auto;">
        </ul>

        <button
            type="button"
            id="btnDescargarErrores"
            class="mt-4 px-4 py-2 bg-red-600 text-white rounded"
            style="display:none;">
            DESCARGAR REPORTE DE ERRORES
        </button>
    `;

    if (!resultadoCarga.isConnected) {
        formulario.appendChild(resultadoCarga);
    }

    const resumenCarga = document.getElementById('resumenCarga');
    const listaErrores = document.getElementById('listaErrores');
    const btnDescargarErrores =
        document.getElementById('btnDescargarErrores');

    /*
    |--------------------------------------------------------------------------
    | SELECCIONAR CARPETA
    |--------------------------------------------------------------------------
    */

    inputArchivos.addEventListener('change', function () {

        errores = [];

        informacionCarga.style.display = 'block';

        cantidadArchivos.innerText =
            'Archivos seleccionados: ' + this.files.length;

        estadoCarga.innerText = 'Listo para comenzar.';

        barraProgreso.style.width = '0%';

        porcentaje.innerText = '0%';

        resultadoCarga.style.display = 'none';

        listaErrores.innerHTML = '';
    });

    /*
    |--------------------------------------------------------------------------
    | SUBIR UN ARCHIVO
    |--------------------------------------------------------------------------
    */

    async function subirArchivo(archivo, periodoCarga, token) {

        const formData = new FormData();

        formData.append('_token', token);

        formData.append('periodo', periodoCarga);

        formData.append(
            'documentacion[]',
            archivo,
            archivo.name
        );

        let respuesta;

        try {

            respuesta = await fetch(formulario.action, {

                method: 'POST',

                credentials: 'same-origin',

                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },

                body: formData
            });

        } catch (error) {

            return {
                ok: false,
                motivo: 'Error de conexión. Registro no confirmado.',
                detener: false
            };
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR SESIÓN
        |--------------------------------------------------------------------------
        */

        if (
            respuesta.status === 419 ||
            respuesta.status === 401 ||
            respuesta.redirected
        ) {

            return {
                ok: false,
                motivo: 'Sesión vencida o redirección inesperada.',
                detener: true
            };
        }

        if (respuesta.status === 429) {

            return {
                ok: false,
                motivo: 'Servidor temporalmente saturado.',
                detener: true
            };
        }

        /*
        |--------------------------------------------------------------------------
        | LEER RESPUESTA DEL SERVIDOR
        |--------------------------------------------------------------------------
        */

        const datos = await respuesta.json().catch(() => null);

        if (!respuesta.ok) {

            let mensaje = 'Error HTTP ' + respuesta.status;

            if (respuesta.status === 422 && datos) {

                if (datos.errors) {

                    mensaje = Object.values(datos.errors)
                        .flat()
                        .join(' | ');

                } else if (datos.message) {

                    mensaje = datos.message;
                }
            }

            return {
                ok: false,
                motivo: mensaje,
                detener: false
            };
        }

        if (
            !datos ||
            datos.success !== true ||
            Number(datos.cantidad) !== 1
        ) {

            return {
                ok: false,
                motivo: 'No se pudo confirmar el registro del archivo.',
                detener: false
            };
        }

        return {
            ok: true,
            detener: false
        };
    }

    /*
    |--------------------------------------------------------------------------
    | ENVIAR FORMULARIO
    |--------------------------------------------------------------------------
    */

    formulario.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (cargando) {
            return;
        }

        const archivos = Array.from(inputArchivos.files);

        if (archivos.length === 0) {

            estadoCarga.innerText = 'Debe seleccionar una carpeta.';

            return;
        }

        if (periodo.value.trim() === '') {

            estadoCarga.innerText = 'Debe ingresar el periodo.';

            return;
        }

        const token = formulario
            .querySelector('input[name="_token"]').value;

        const periodoCarga = periodo.value;

        errores = [];

        let indice = 0;
        let procesados = 0;
        let exitosos = 0;
        let detener = false;

        cargando = true;

        btnEnviar.disabled = true;
        inputArchivos.disabled = true;
        periodo.disabled = true;

        resultadoCarga.style.display = 'none';
        listaErrores.innerHTML = '';

        informacionCarga.style.display = 'block';

        /*
        |--------------------------------------------------------------------------
        | REGISTRAR ARCHIVO CON ERROR
        |--------------------------------------------------------------------------
        */

        function registrarError(archivo, motivo) {

            errores.push({

                archivo: archivo.name,

                ruta: archivo.webkitRelativePath || archivo.name,

                motivo: motivo

            });
        }

        /*
        |--------------------------------------------------------------------------
        | ACTUALIZAR PROGRESO
        |--------------------------------------------------------------------------
        */

        function actualizarProgreso() {

            const progreso = Math.round(
                (procesados / archivos.length) * 100
            );

            barraProgreso.style.width = progreso + '%';

            porcentaje.innerText = progreso + '%';

            estadoCarga.innerText =
                'Procesados: ' + procesados +
                ' de ' + archivos.length +
                ' | Exitosos: ' + exitosos +
                ' | Errores: ' + errores.length;
        }

        /*
        |--------------------------------------------------------------------------
        | WORKER DE CARGA
        |--------------------------------------------------------------------------
        */

        async function worker() {

            while (!detener && indice < archivos.length) {

                const posicion = indice++;

                const archivo = archivos[posicion];

                try {

                    const resultado = await subirArchivo(
                        archivo,
                        periodoCarga,
                        token
                    );

                    if (resultado.ok) {

                        exitosos++;

                    } else {

                        registrarError(archivo, resultado.motivo);

                        if (resultado.detener) {
                            detener = true;
                        }
                    }

                } catch (error) {

                    registrarError(
                        archivo,
                        'Error inesperado. Registro no confirmado.'
                    );

                } finally {

                    procesados++;

                    actualizarProgreso();
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | INICIAR CARGA
        |--------------------------------------------------------------------------
        */

        try {

            const workers = [];

            for (let i = 0; i < CONCURRENCIA; i++) {

                workers.push(worker());
            }

            await Promise.all(workers);

            /*
            |--------------------------------------------------------------------------
            | REGISTRAR ARCHIVOS NO INTENTADOS
            |--------------------------------------------------------------------------
            */

            while (indice < archivos.length) {

                registrarError(
                    archivos[indice++],
                    'No intentado: carga interrumpida.'
                );
            }

        } finally {

            /*
            |--------------------------------------------------------------------------
            | MOSTRAR RESULTADO FINAL
            |--------------------------------------------------------------------------
            */

            resultadoCarga.style.display = 'block';

            resumenCarga.innerText =
                'Total: ' + archivos.length +
                ' | Exitosos: ' + exitosos +
                ' | Pendientes o con errores: ' + errores.length;

            estadoCarga.innerText = errores.length === 0
                ? 'Todos los archivos fueron cargados correctamente.'
                : 'Carga finalizada. Revise el reporte.';

            listaErrores.innerHTML = '';

            errores.forEach(function (error) {

                const elemento = document.createElement('li');

                elemento.textContent =
                    error.archivo + ' - ' + error.motivo;

                listaErrores.appendChild(elemento);
            });

            btnDescargarErrores.style.display =
                errores.length > 0 ? 'inline-block' : 'none';

            cargando = false;

            btnEnviar.disabled = false;
            inputArchivos.disabled = false;
            periodo.disabled = false;
        }
    });

    /*
    |--------------------------------------------------------------------------
    | DESCARGAR REPORTE DE ERRORES
    |--------------------------------------------------------------------------
    */

    btnDescargarErrores.addEventListener('click', function () {

        let contenido = 'REPORTE DE ARCHIVOS CON ERRORES\n';

        contenido +=
            'Fecha: ' + new Date().toLocaleString() + '\n';

        contenido +=
            'Cantidad: ' + errores.length + '\n\n';

        errores.forEach(function (error, indice) {

            contenido += 'ARCHIVO N° ' + (indice + 1) + '\n';

            contenido += 'Nombre: ' + error.archivo + '\n';

            contenido += 'Ruta: ' + error.ruta + '\n';

            contenido += 'Motivo: ' + error.motivo + '\n';

            contenido += '-------------------------------------\n\n';
        });

        const blob = new Blob(
            [contenido],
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
