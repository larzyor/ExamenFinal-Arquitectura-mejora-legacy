<header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ Route::has('estado') ? route('estado') : '#' }}">
                <i class="bi bi-leaf-fill me-2" aria-hidden="true"></i>Market Campo Verde
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal" aria-controls="menuPrincipal"
                    aria-expanded="false" aria-label="Mostrar u ocultar el menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                @include('partials.menu')

                <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 ms-lg-auto py-3 py-lg-0">
                    <div class="text-white text-lg-end">
                        <span class="d-block fw-semibold">{{ auth()->user()?->nombre ?: (auth()->user()?->nick ?: 'Usuario') }}</span>
                        <small class="opacity-75">{{ data_get(auth()->user(), config('acceso.campo_rol')) ?? 'Sin rol asignado' }}</small>
                    </div>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-light w-100" type="submit">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
</header>
