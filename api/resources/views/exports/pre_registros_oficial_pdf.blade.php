<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cédula Oficial de Pre-Registros — Reto Iguana 2027 | ITNN</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                font-size: 11pt !important;
            }
            .page-break {
                page-break-after: always;
            }
        }
    </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 p-4 sm:p-8">

    <!-- Barra de Control para Descarga / Impresión (Oculta al imprimir) -->
    <div class="no-print max-w-5xl mx-auto mb-6 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></span>
            <div>
                <h1 class="text-sm font-bold text-slate-900">Cédula Oficial de Pre-Registros para Directores EMS</h1>
                <p class="text-xs text-slate-500">Formato oficial con validez institucional para trámites y acreditación de participación.</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-itnn-teal text-white hover:bg-teal-800 font-bold text-xs flex items-center gap-2 shadow-sm transition">
                <i class="fas fa-print"></i>
                <span>Imprimir / Guardar como PDF</span>
            </button>
            <a href="{{ route('exportar.pre_registros.excel') }}" class="px-5 py-2.5 rounded-xl bg-emerald-700 text-white hover:bg-emerald-800 font-bold text-xs flex items-center gap-2 shadow-sm transition">
                <i class="fas fa-file-excel"></i>
                <span>Descargar en Excel</span>
            </a>
            <button onclick="window.close()" class="px-3 py-2.5 rounded-xl bg-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-300">
                Cerrar
            </button>
        </div>
    </div>

    <!-- Hoja Cédula Oficial (Formato Carta) -->
    <div class="max-w-5xl mx-auto bg-white p-8 sm:p-12 rounded-3xl border border-slate-200 shadow-md">
        
        <!-- Membrete Oficial -->
        <div class="flex items-center justify-between border-b-2 border-slate-800 pb-6 mb-6">
            <div class="flex items-center gap-4">
                <img src="{{ asset('img/TecNM.png') }}" alt="TecNM" class="h-14 w-auto object-contain">
                <div class="h-10 w-px bg-slate-300"></div>
                <img src="{{ asset('img/logo_itnn.png') }}" alt="ITNN" class="h-14 max-w-[180px] object-contain">
            </div>
            <div class="text-right">
                <img src="{{ asset('img/logo_reto_iguana_oficial.png') }}" alt="Reto Iguana" class="h-16 w-auto object-contain ml-auto">
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Olimpiada del Conocimiento 2027</p>
            </div>
        </div>

        <!-- Título del Documento -->
        <div class="text-center mb-8">
            <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Instituto Tecnológico del Norte de Nayarit</p>
            <h2 class="font-montserrat font-extrabold text-xl sm:text-2xl text-slate-900 mt-1 uppercase">
                Cédula Oficial de Alumnos Pre-Registrados
            </h2>
            <p class="text-xs font-semibold text-emerald-800 mt-0.5">
                Olimpiada Regional del Conocimiento • "Descubre tu talento, impulsa tu futuro"
            </p>
        </div>

        <!-- Ficha del Plantel y Metadatos -->
        <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 mb-6 text-xs grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <p class="text-slate-400 uppercase font-bold text-[10px]">Plantel / CCT</p>
                <p class="font-bold text-slate-900 mt-0.5">{{ $plantel?->clave_plantel ?? 'Planteles Varios' }}</p>
            </div>
            <div>
                <p class="text-slate-400 uppercase font-bold text-[10px]">Nombre de la Escuela</p>
                <p class="font-bold text-slate-900 mt-0.5">{{ $plantel?->nombre ?? 'Listado General' }}</p>
            </div>
            <div>
                <p class="text-slate-400 uppercase font-bold text-[10px]">Subsistema</p>
                <p class="font-bold text-slate-900 mt-0.5">{{ $plantel?->subsistema?->siglas ?? 'Medio Superior' }}</p>
            </div>
            <div>
                <p class="text-slate-400 uppercase font-bold text-[10px]">Fecha de Emisión</p>
                <p class="font-bold text-slate-900 mt-0.5">{{ date('d/m/Y H:i') }} hrs</p>
            </div>
        </div>

        <!-- Tabla Oficial de Aspirantes -->
        <div class="overflow-x-auto mb-8">
            <table class="w-full text-left text-xs border border-slate-300">
                <thead>
                    <tr class="bg-slate-800 text-white font-bold">
                        <th class="py-2.5 px-3 border border-slate-700">#</th>
                        <th class="py-2.5 px-3 border border-slate-700">Folio Evento</th>
                        <th class="py-2.5 px-3 border border-slate-700">CURP</th>
                        <th class="py-2.5 px-3 border border-slate-700">Nombre del Alumno</th>
                        <th class="py-2.5 px-3 border border-slate-700">Semestre</th>
                        <th class="py-2.5 px-3 border border-slate-700">Fecha Registro</th>
                        <th class="py-2.5 px-3 border border-slate-700 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($inscripciones as $idx => $ins)
                        <tr class="{{ $idx % 2 === 0 ? 'bg-white' : 'bg-slate-50' }}">
                            <td class="py-2 px-3 font-bold border border-slate-200 text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-2 px-3 font-mono font-bold border border-slate-200 text-slate-900">
                                {{ $ins->folio_participante_evento ?? $ins->folio_inscripcion }}
                            </td>
                            <td class="py-2 px-3 font-mono border border-slate-200 text-slate-700">{{ $ins->curp_alumno }}</td>
                            <td class="py-2 px-3 font-bold border border-slate-200 text-slate-900">
                                {{ $ins->alumno?->persona?->nombre_completo ?? 'N/A' }}
                            </td>
                            <td class="py-2 px-3 border border-slate-200 text-slate-700 text-center">
                                {{ $ins->alumno?->semestre ? "{$ins->alumno->semestre}º" : 'N/A' }}
                            </td>
                            <td class="py-2 px-3 border border-slate-200 text-slate-600">
                                {{ $ins->fecha_inscripcion ? $ins->fecha_inscripcion->format('d/m/Y') : 'N/A' }}
                            </td>
                            <td class="py-2 px-3 border border-slate-200 text-center font-bold">
                                @if ($ins->codigo_estado === 'CONF')
                                    <span class="text-emerald-700">Confirmado</span>
                                @else
                                    <span class="text-blue-700">Pre-Registrado</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 italic">
                                No se encontraron pre-registros activos para los criterios seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="text-xs text-slate-500 mb-12">
            Total de Aspirantes Registrados: <strong class="text-slate-800">{{ $inscripciones->count() }}</strong> estudiantes.
        </div>

        <!-- Firmas Oficiales de Conformidad -->
        <div class="grid grid-cols-2 gap-12 pt-8 border-t border-slate-200 text-center text-xs">
            <div>
                <div class="h-16"></div>
                <div class="border-t border-slate-800 pt-2 font-bold text-slate-900">
                    {{ $plantel ? 'Director(a) del Plantel EMS' : 'Autoridad Educativa EMS' }}
                </div>
                <p class="text-slate-500 text-[11px]">{{ $plantel?->nombre ?? 'Educación Media Superior' }}</p>
                <p class="text-slate-400 text-[10px] mt-0.5">Sello y Firma Oficial</p>
            </div>
            <div>
                <div class="h-16"></div>
                <div class="border-t border-slate-800 pt-2 font-bold text-slate-900">
                    Comité Organizador Reto Iguana 2027
                </div>
                <p class="text-slate-500 text-[11px]">Instituto Tecnológico del Norte de Nayarit</p>
                <p class="text-slate-400 text-[10px] mt-0.5">Dirección y Subdirección Académica ITNN</p>
            </div>
        </div>

    </div>

</body>
</html>
