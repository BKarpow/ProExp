<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
@include('layouts.head')
<title> @yield('title') {{ config('app.name', 'Laravel') }}</title>
</head>
<body >
    <div id="app" >


        @include('layouts.nav')
        @if (session('status'))
        <div class="container m-1">
            <div class="row justify-content-center align-items-center">
                <div class="col-md-4">
                        <div class="alert alert-success" role="alert">
                            {{ session('status') }}
                        </div>
                </div>
                <!-- /.col-md-4 -->
            </div>
            <!-- /.row -->
        </div>
        <!-- /.container -->
        @endif
        @auth
        @if(!Auth::user()->isTelegramBind())
        <div class="container m-1">
            <div class="row justify-content-end align-items-center">
                <div class="col-md-4">
                        <div class="p-1">
                            <a href="https://t.me/productexpbot" class="btn btn-success btn-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-telegram" viewBox="0 0 16 16">
<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8.287 5.906q-1.168.486-4.666 2.01-.567.225-.595.442c-.03.243.275.339.69.47l.175.055c.408.133.958.288 1.243.294q.39.01.868-.32 3.269-2.206 3.374-2.23c.05-.012.12-.026.166.016s.042.12.037.141c-.03.129-1.227 1.241-1.846 1.817-.193.18-.33.307-.358.336a8 8 0 0 1-.188.186c-.38.366-.664.64.015 1.088.327.216.589.393.85.571.284.194.568.387.936.629q.14.092.27.187c.331.236.63.448.997.414.214-.02.435-.22.547-.82.265-1.417.786-4.486.906-5.751a1.4 1.4 0 0 0-.013-.315.34.34 0 0 0-.114-.217.53.53 0 0 0-.31-.093c-.3.005-.763.166-2.984 1.09"/>
</svg> Прив'зати Telegram
                            </a> <!-- /.btn btn-success -->
                        </div>
                </div>
                <!-- /.col-md-4 -->
            </div>
            <!-- /.row -->
        </div>
        <!-- /.container -->
        @endif
        @endauth


        <main class="py-4">
            @yield('content')
        </main>
        <div class="container">
             <div class="col-md-4 d-flex align-items-center">
                 <a href="/" class="mb-3 me-2 mb-md-0 text-body-secondary text-decoration-none lh-1" aria-label="Контроль термінів">
                     ProExp </a> <span class="mb-3 mb-md-0 text-body-secondary">© <?=date('Y')?> Розробник Богдан Карпов</span> </div> <ul class="nav col-md-4 justify-content-end list-unstyled d-flex"> <li class="ms-3"><a class="text-body-secondary" href="#" aria-label="Instagram"><svg class="bi" width="24" height="24" aria-hidden="true"><use xlink:href="#instagram"></use></svg></a></li> <li class="ms-3"><a class="text-body-secondary" href="#" aria-label="Facebook"><svg class="bi" width="24" height="24"><use xlink:href="#facebook"></use></svg></a></li> </ul>
        </div>
        @if (!Route::is('date.create'))
            <fab url="{{ route('date.create') }}"> </fab>
        @endif
    </div>
</body>
</html>
