<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SaveCoin - Sistema de Restaurante')</title>
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
    
    <!-- Tipografía -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tema SaveCoin -->
    <link rel="stylesheet" href="{{ asset('css/savecoin.css') }}?v={{ @filemtime(public_path('css/savecoin.css')) }}">
    <script>
        // Si la página se recarga por un filtro en vivo, no repetir la animación de entrada
        if (sessionStorage.getItem('sc-filtro-foco')) document.documentElement.classList.add('sc-recargando');
    </script>
    
    @stack('styles')
</head>
<body>
    <!-- Menú lateral -->
    <nav class="sidebar" id="sidebar">
        <div class="brand">
            <i class="bi bi-cash-coin"></i> SaveCoin
        </div>

        <div class="user-info">
            <span class="sc-avatar">{{ Auth::check() ? mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) : 'U' }}</span>
            <div class="sc-usuario">
                <strong>{{ Auth::check() ? Auth::user()->name : 'Usuario' }}</strong>
                <small>{{ Auth::check() ? Auth::user()->email : '' }}</small>
            </div>
        </div>

        <ul class="nav flex-column">
            <li class="sc-seccion">Principal</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard.*') ? 'active' : '' }}"
                   href="{{ route('dashboard.index') }}">
                    <i class="bi bi-grid-1x2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('recibos.*') ? 'active' : '' }}"
                   href="{{ route('recibos.index') }}">
                    <i class="bi bi-receipt"></i> Recibos
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('clientes.*') ? 'active' : '' }}"
                   href="{{ route('clientes.index') }}">
                    <i class="bi bi-people"></i> Clientes
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}"
                   href="{{ route('reportes.ventas-productos') }}">
                    <i class="bi bi-bar-chart-line"></i> Ventas por producto
                </a>
            </li>

            <li class="sc-seccion">Catálogo y stock</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('productos.*') ? 'active' : '' }}"
                   href="{{ route('productos.index') }}">
                    <i class="bi bi-basket"></i> Productos
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('inventario.*') && ! request()->routeIs('inventario.bitacora') ? 'active' : '' }}"
                   href="{{ route('inventario.index') }}">
                    <i class="bi bi-box-seam"></i> Inventario
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('inventario.bitacora') ? 'active' : '' }}"
                   href="{{ route('inventario.bitacora') }}">
                    <i class="bi bi-journal-text"></i> Bitácora
                </a>
            </li>

            <li class="sc-seccion">Finanzas</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('libro-contable.*') ? 'active' : '' }}"
                   href="{{ route('libro-contable.index') }}">
                    <i class="bi bi-book"></i> Libro Contable
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('cuentas-por-pagar.*') ? 'active' : '' }}"
                   href="{{ route('cuentas-por-pagar.index') }}">
                    <i class="bi bi-wallet2"></i> Cuentas por Pagar
                </a>
            </li>

            <li class="sc-seccion">Administración</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}"
                   href="{{ route('usuarios.index') }}">
                    <i class="bi bi-person-gear"></i> Usuarios
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('configuracion.*') ? 'active' : '' }}"
                   href="{{ route('configuracion.index') }}">
                    <i class="bi bi-gear"></i> Configuración
                </a>
            </li>
        </ul>

        <div class="sc-pie">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión
                </button>
            </form>
        </div>
    </nav>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Contenido Principal -->
    <div class="main-content">
        <div class="topbar mb-3 rounded">
            <button type="button" class="btn btn-sm" id="btnMenu" aria-label="Abrir menú">
                <i class="bi bi-list fs-5"></i>
            </button>
            <strong><i class="bi bi-cash-coin text-warning"></i> SaveCoin POS</strong>
        </div>
        @yield('content')
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        (function () {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const alternar = (abrir) => {
                sidebar.classList.toggle('show', abrir);
                overlay.classList.toggle('show', abrir);
            };
            document.getElementById('btnMenu').addEventListener('click', () => alternar(!sidebar.classList.contains('show')));
            overlay.addEventListener('click', () => alternar(false));
            sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', () => alternar(false)));
        })();
    </script>

    <script>
        // Filtros en vivo: las tablas filtran al cambiar un select o una fecha,
        // y al escribir en un buscador (con una pausa corta para no recargar en cada tecla).
        (function () {
            const KEY = 'sc-filtro-foco';
            // Solo formularios GET declarados explícitamente, fuera de modales:
            // un form sin atributo method o dentro de un modal (p. ej. cobrar un abono)
            // nunca debe enviarse al cambiar un campo.
            const esFiltro = (el) => el.form
                && (el.form.getAttribute('method') || '').toLowerCase() === 'get'
                && el.form.closest('.main-content')
                && !el.closest('.modal')
                && !el.closest('[data-no-live]')
                && el.name
                && !['submit', 'button', 'hidden'].includes(el.type);

            // Devuelve el foco y el cursor al campo de texto que se estaba escribiendo
            try {
                const guardado = sessionStorage.getItem(KEY);
                sessionStorage.removeItem(KEY);
                if (guardado) {
                    const { name, pos } = JSON.parse(guardado);
                    const el = document.querySelector('.main-content form[method="get" i] [name="' + CSS.escape(name) + '"]');
                    if (el) {
                        el.focus();
                        if (typeof pos === 'number' && el.setSelectionRange) el.setSelectionRange(pos, pos);
                    }
                }
            } catch (e) { /* sin sessionStorage: se mantiene el comportamiento normal */ }

            const enviar = (el, conFoco) => {
                try {
                    if (conFoco) {
                        sessionStorage.setItem(KEY, JSON.stringify({ name: el.name, pos: el.selectionStart }));
                    } else {
                        sessionStorage.removeItem(KEY);
                    }
                } catch (e) { /* ignorar */ }
                el.form.requestSubmit();
            };

            const timers = new WeakMap();

            document.addEventListener('input', (e) => {
                const el = e.target;
                if (!esFiltro(el) || !['text', 'search'].includes(el.type)) return;
                clearTimeout(timers.get(el));
                timers.set(el, setTimeout(() => {
                    if (el.value === el.defaultValue) return; // no cambió respecto a lo mostrado
                    enviar(el, true);
                }, 350));
            });

            document.addEventListener('change', (e) => {
                const el = e.target;
                if (!esFiltro(el) || ['text', 'search'].includes(el.type)) return;
                if (el.value === el.defaultValue && el.type !== 'checkbox') return;
                enviar(el, false);
            });
        })();
    </script>

    <script>
        // Orden por columna. Tablas con data-orden-servidor se ordenan en el servidor (todas las páginas);
        // las demás ordenan las filas que se ven en pantalla.
        (function () {
            const params = new URLSearchParams(location.search);
            const ordenActual = params.get('orden');
            const dirActual = (params.get('dir') || '').toLowerCase();

            document.querySelectorAll('table[data-orden-servidor]').forEach((tabla) => {
                tabla.querySelectorAll('thead th[data-orden]').forEach((th) => {
                    const clave = th.dataset.orden;
                    th.classList.add('sc-sortable');
                    th.title = 'Ordenar por esta columna';
                    if (clave === ordenActual) th.classList.add(dirActual === 'asc' ? 'sc-asc' : 'sc-desc');
                    th.addEventListener('click', () => {
                        const url = new URL(location.href);
                        const dir = (clave === ordenActual && dirActual === 'asc') ? 'desc' : 'asc';
                        url.searchParams.set('orden', clave);
                        url.searchParams.set('dir', dir);
                        url.searchParams.delete('page');
                        location.href = url.toString();
                    });
                });
            });

            const valorCelda = (texto) => {
                const t = texto.trim();
                const fecha = t.match(/^(\d{2})\/(\d{2})\/(\d{4})/);
                if (fecha) return { n: Number(fecha[3] + fecha[2] + fecha[1]) };
                const limpio = t.replace(/[$\s]/g, '').replace(/,/g, '');
                if (/^-?\d+(\.\d+)?$/.test(limpio)) return { n: parseFloat(limpio) };
                return { s: t.toLowerCase() };
            };

            const ordenarFilas = (tabla, idx, dir) => {
                const tbody = tabla.tBodies[0];
                if (!tbody) return;
                const filas = Array.from(tbody.rows);
                const datos = filas.filter((f) => f.cells.length > 1 && !f.querySelector('td[colspan]'));
                const resto = filas.filter((f) => !datos.includes(f));
                datos.sort((a, b) => {
                    const va = valorCelda(a.cells[idx] ? a.cells[idx].textContent : '');
                    const vb = valorCelda(b.cells[idx] ? b.cells[idx].textContent : '');
                    const r = (va.n !== undefined && vb.n !== undefined)
                        ? va.n - vb.n
                        : (va.s ?? String(va.n)).localeCompare(vb.s ?? String(vb.n), 'es', { numeric: true });
                    return dir === 'asc' ? r : -r;
                });
                [...datos, ...resto].forEach((f) => tbody.appendChild(f));
            };

            document.querySelectorAll('table:not([data-orden-servidor]):not([data-no-sort])').forEach((tabla) => {
                const ths = Array.from(tabla.querySelectorAll('thead th'));
                ths.forEach((th, idx) => {
                    const texto = th.textContent.trim();
                    if (!texto || /acciones/i.test(texto)) return;
                    th.classList.add('sc-sortable');
                    th.title = 'Ordenar por esta columna';
                    th.addEventListener('click', () => {
                        const dir = th.dataset.dir === 'asc' ? 'desc' : 'asc';
                        ths.forEach((o) => { delete o.dataset.dir; o.classList.remove('sc-asc', 'sc-desc'); });
                        th.dataset.dir = dir;
                        th.classList.add(dir === 'asc' ? 'sc-asc' : 'sc-desc');
                        ordenarFilas(tabla, idx, dir);
                    });
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
