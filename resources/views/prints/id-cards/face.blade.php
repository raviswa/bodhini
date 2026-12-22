@php
    $layout = $face['layout'] ?? 'classic';
    $view = view()->exists('prints.id-cards.layouts.'.$layout.'-face')
        ? 'prints.id-cards.layouts.'.$layout.'-face'
        : 'prints.id-cards.layouts.classic-face';
@endphp
@include($view, ['face' => $face])
