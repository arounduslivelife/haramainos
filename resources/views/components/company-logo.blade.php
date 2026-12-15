@props(['boxClass' => 'w-9 h-9 rounded-xl', 'textClass' => 'text-lg'])

@php
    $logoPath = \App\Models\Setting::getValue('travel_logo_path', '');
    $travelName = \App\Models\Setting::getValue('travel_name', 'HaramainOS');
    $initial = strtoupper(substr(trim($travelName) ?: 'H', 0, 1));
@endphp

@if (! empty($logoPath))
    <img src="{{ asset('storage/' . $logoPath) }}" alt="{{ $travelName }}"
         class="{{ $boxClass }} object-contain bg-white p-0.5 shadow-xs shrink-0">
@else
    <div class="{{ $boxClass }} bg-emerald-600 text-white flex items-center justify-center font-bold {{ $textClass }} shadow-sm shrink-0">
        {{ $initial }}
    </div>
@endif

