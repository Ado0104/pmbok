@extends('layouts.app')

@section('title', 'CMI Portafolio · ' . config('app.name'))

@section('content')
    <div class="space-y-4">
        <h1 class="text-2xl font-bold text-slate-900">CMI del Portafolio</h1>
        <p class="text-sm text-slate-700">Total proyectos: {{ $portfolio['totals']['total_projects'] }}</p>
    </div>
@endsection
