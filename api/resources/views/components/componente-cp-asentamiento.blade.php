{{-- Componente oficial reutilizable: buscador unificado SEPOMEX (PLA-056 / PLA-152).
     Delega al buscador de un solo campo usado en la cédula de inscripción del aspirante. --}}
@props([
    'postalResuelto' => false,
    'codigoPostal' => '',
    'idAsentamiento' => '',
    'domicilioResumen' => '',
    'mostrarSugerencias' => false,
    'asentamientosSugeridos' => [],
    'terminoBusqueda' => '',
    'wireTermino' => 'termino_busqueda_domicilio',
    'wireSeleccionar' => 'seleccionarAsentamiento',
    'wireCambiar' => 'cambiarDomicilio',
    'modoBusqueda' => 'rapida',
    'wireCambiarModo' => 'cambiarModoBusquedaDomicilio',
    'estados' => [],
    'municipios' => [],
    'asentamientosMunicipio' => [],
    'filtroEstado' => 'Nayarit',
    'filtroMunicipio' => '',
    'terminoAsentamiento' => '',
    'wireEstado' => 'filtro_estado_domicilio',
    'wireMunicipio' => 'filtro_municipio_domicilio',
    'wireTerminoAsentamiento' => 'termino_asentamiento_municipio',
])

<x-buscador-codigo-postal
    :postal-resuelto="$postalResuelto"
    :codigo-postal="$codigoPostal"
    :id-asentamiento="$idAsentamiento"
    :domicilio-resumen="$domicilioResumen"
    :mostrar-sugerencias="$mostrarSugerencias"
    :asentamientos-sugeridos="$asentamientosSugeridos"
    :termino-busqueda="$terminoBusqueda"
    :wire-termino="$wireTermino"
    :wire-seleccionar="$wireSeleccionar"
    :wire-cambiar="$wireCambiar"
    :modo-busqueda="$modoBusqueda"
    :wire-cambiar-modo="$wireCambiarModo"
    :estados="$estados"
    :municipios="$municipios"
    :asentamientos-municipio="$asentamientosMunicipio"
    :filtro-estado="$filtroEstado"
    :filtro-municipio="$filtroMunicipio"
    :termino-asentamiento="$terminoAsentamiento"
    :wire-estado="$wireEstado"
    :wire-municipio="$wireMunicipio"
    :wire-termino-asentamiento="$wireTerminoAsentamiento"
/>
