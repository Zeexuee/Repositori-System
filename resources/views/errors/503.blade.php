@php
    $maintenance = $maintenance ?? \App\Support\MaintenanceManager::status();
    $currentUser = $currentUser ?? auth()->user();
@endphp
@include('errors.maintenance')

