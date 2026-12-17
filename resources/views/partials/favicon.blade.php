@if(file_exists(public_path('images/logo-sekolah.jpg')))
    @php($faviconVersion = filemtime(public_path('images/logo-sekolah.jpg')))
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-sekolah.jpg') }}?v={{ $faviconVersion }}">
    <link rel="shortcut icon" type="image/jpeg" href="{{ asset('images/logo-sekolah.jpg') }}?v={{ $faviconVersion }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-sekolah.jpg') }}?v={{ $faviconVersion }}">
@endif
