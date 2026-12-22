@php
    $layout = $face['layout'] ?? 'classic';
    $view = $layout === 'classic'
        ? 'prints.id-cards.layouts.classic-back'
        : 'prints.id-cards.layouts.themed-back';
@endphp
@include($view, ['face' => $face])
