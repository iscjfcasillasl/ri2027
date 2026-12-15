@extends('layouts.dashboard')

@php
    $userActual = $user ?? (auth('web')->user() ?? auth('api')->user());
    $esAlumnoActual = in_array(strtoupper((string) ($userActual?->codigo_rol ?? '')), ['ALUM', 'ALUMNO', 'STUDENT'], true);
@endphp

@section('title', $esAlumnoActual ? 'Mi Portal de Participación' : 'Panel de Administración')
@section('topbar-title', $esAlumnoActual ? 'Portal del Estudiante' : 'Panel de Administración')

@section('content')
    @if($esAlumnoActual)
        @include('dashboard.modulos.seccion_dashboard_alumno')
    @else
        @include('dashboard.modulos.seccion_dashboard')
    @endif
@endsection
