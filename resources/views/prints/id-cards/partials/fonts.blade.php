@php
    $notoSans = str_replace('\\', '/', resource_path('fonts/NotoSans-Regular.ttf'));
    $notoSansBold = str_replace('\\', '/', resource_path('fonts/NotoSans-Bold.ttf'));
    $notoTamil = str_replace('\\', '/', resource_path('fonts/NotoSansTamil-Regular.ttf'));
    $notoTamilBold = str_replace('\\', '/', resource_path('fonts/NotoSansTamil-Bold.ttf'));
@endphp
<style>
    @font-face {
        font-family: 'Noto Sans';
        font-style: normal;
        font-weight: normal;
        src: url('{{ $notoSans }}') format('truetype');
    }
    @font-face {
        font-family: 'Noto Sans';
        font-style: normal;
        font-weight: bold;
        src: url('{{ $notoSansBold }}') format('truetype');
    }
    @font-face {
        font-family: 'Noto Sans Tamil';
        font-style: normal;
        font-weight: normal;
        src: url('{{ $notoTamil }}') format('truetype');
    }
    @font-face {
        font-family: 'Noto Sans Tamil';
        font-style: normal;
        font-weight: bold;
        src: url('{{ $notoTamilBold }}') format('truetype');
    }
</style>
