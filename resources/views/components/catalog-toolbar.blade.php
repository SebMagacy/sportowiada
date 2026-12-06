@props([
    'actions' => [],
])

@php
    $actions = collect($actions);

    $helpActions = $actions
        ->filter(fn ($action): bool => $action instanceof \Guava\FilamentKnowledgeBase\Actions\HelpAction)
        ->all();

    $mainActions = $actions
        ->reject(fn ($action): bool => $action instanceof \Guava\FilamentKnowledgeBase\Actions\HelpAction)
        ->all();
@endphp

<div {{ $attributes->class(['catalog-toolbar']) }}>
    <x-filament::actions :actions="$mainActions" />

    <div id="catalog-bulk-actions" wire:ignore></div>

    <x-filament::actions :actions="$helpActions" class="catalog-toolbar-end" />
</div>
