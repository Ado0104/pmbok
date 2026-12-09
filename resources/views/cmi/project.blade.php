@extends('layouts.app')

@section('title', 'CMI Proyecto · ' . $project->name)

@section('content')
    <div class="space-y-4">
        <h1 class="text-2xl font-bold text-slate-900">CMI del Proyecto: {{ $project->name }}</h1>
        <p class="text-sm text-slate-700">{{ $summary['phase_label'] }} · {{ $summary['days_in_phase'] }} días en fase · {{ $summary['signal']->label() }}</p>
    </div>
@endsection
