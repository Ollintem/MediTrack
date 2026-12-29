{{--
    Actualización automática: la pantalla pregunta cada 8 s si cambió algo en su módulo (GET /cambios), y también
    justo después de cada movimiento propio o de otra pestaña de MediTrack en este navegador.
    - Si cambió y NO estás capturando nada → se recarga sola y conserva tu posición y lo que buscabas.
    - Si estás capturando (formulario o ventana abierta, recibos marcados…) → no muestra nada encima:
      deja el cambio pendiente y se actualiza en cuanto termines (al guardar, cancelar o cerrar la ventana).
    - Solo revisa mientras la pestaña está a la vista; al volver a ella revisa de inmediato.
    Cada pantalla puede definir:
      window.mtOcupado()          → true si hay algo a medias que se perdería al recargar.
      window.mtRefrescar()        → trae los datos nuevos SIN recargar. Devuelve true (listo), false (hay que recargar) o null (esperar).
      window.mtAntesDeRecargar()  → guarda lo elegido para volver a mostrarlo tras la recarga.
    Los módulos y sus tablas están en App\Services\Cambios.
--}}
@php
    $moduloCambios = \App\Services\Cambios::moduloDeRuta(\Illuminate\Support\Facades\Route::currentRouteName());
    $puedeVigilar  = $moduloCambios && auth()->user()?->tienePermiso(\App\Services\Cambios::MODULOS[$moduloCambios][0], 'ver');
@endphp

{{-- En todas las pantallas: avisa de cada guardado a esta página y a las demás pestañas --}}
<script>
(() => {
    const CLAVE_ENVIO = 'mt-envio';
    const canal = 'BroadcastChannel' in window ? new BroadcastChannel('meditrack-cambios') : null;
    const emitir = nombre => window.dispatchEvent(new CustomEvent(nombre));
    if (canal) canal.onmessage = () => emitir('mt:cambio');

    // Guardados por fetch (POST/PUT/PATCH/DELETE). El chatbot y las notificaciones no son movimientos.
    const fetchOriginal = window.fetch.bind(window);
    window.fetch = async (...args) => {
        const respuesta = await fetchOriginal(...args);
        const metodo = String((args[1] && args[1].method) || (args[0] instanceof Request ? args[0].method : 'GET')).toUpperCase();
        if (!['GET', 'HEAD'].includes(metodo) && respuesta.ok && !/\/(chatbot|notificaciones)\//.test(respuesta.url)) {
            emitir('mt:guardado');
            if (canal) canal.postMessage(1);
        }
        return respuesta;
    };

    // Guardados con formulario normal: la página se vuelve a cargar y entonces avisa a las demás pestañas
    document.addEventListener('submit', e => {
        if (!e.defaultPrevented && String(e.target.method).toUpperCase() !== 'GET') { try { sessionStorage.setItem(CLAVE_ENVIO, '1'); } catch (err) {} }
    });
    try { if (sessionStorage.getItem(CLAVE_ENVIO)) { sessionStorage.removeItem(CLAVE_ENVIO); if (canal) canal.postMessage(1); } } catch (e) {}
})();
</script>

@if ($puedeVigilar)
    <script>
    (() => {
        const MODULO = @js($moduloCambios);
        const URL_CAMBIOS = @js(route('cambios')) + '?modulo=' + encodeURIComponent(MODULO);
        const CADA_MS = 8000;             // revisión de cambios
        const ESPERA_MS = 1000;           // con un cambio pendiente: cada cuánto se revisa si ya terminaste
        const RESPIRO_MS = 2500;          // tras un guardado propio: tiempo para ver el aviso antes de recargar
        const CLAVE_SCROLL = 'mt-scroll:' + location.pathname + location.search;
        const CLAVE_BUSCAR = 'mt-buscar:' + location.pathname;
        // La firma con la que se generó esta página: si algo cambió desde entonces, la primera revisión lo nota
        let firma = @js(\App\Services\Cambios::firma($moduloCambios));
        let pendiente = false, trabajando = false, noAntesDe = 0;

        // ¿Quién hace el scroll de la página? (el layout puede desplazar un contenedor y no la ventana)
        const desplazador = () => {
            let el = document.getElementById('main-content');
            while (el && el !== document.body) {
                const o = getComputedStyle(el).overflowY;
                if ((o === 'auto' || o === 'scroll') && el.scrollHeight > el.clientHeight) return el;
                el = el.parentElement;
            }
            return document.scrollingElement || document.documentElement;
        };

        // getClientRects y no offsetParent: las ventanas usan position:fixed y ahí offsetParent siempre es null;
        // un panel oculto con transparencia (como el chatbot cerrado: opacity 0, sin clics) tampoco cuenta,
        // ni el reverso de una ficha volteada (aria-hidden)
        const visible = el => {
            if (!el || !el.getClientRects().length || el.closest('[aria-hidden="true"]')) return false;
            const cs = getComputedStyle(el);
            return cs.visibility !== 'hidden' && Number(cs.opacity) > 0 && cs.pointerEvents !== 'none';
        };

        // Captura sin guardar: campos del contenido cuyo valor es distinto al que tenían antes de escribir y que siguen
        // a la vista (al cancelar o cerrar el formulario dejan de contar). No cuentan los buscadores ni los filtros sueltos.
        const esCaptura = el => {
            if (!el.closest || !el.closest('#main-content') || el.closest('[data-sin-cambios]')) return false;
            if (el.matches('input[type="search"]')) return false;
            if (el.matches('select') && !el.closest('form, [role="dialog"], .fixed')) return false;
            return el.matches('input, textarea, select, [contenteditable="true"]');
        };
        const valorDe = el => el.matches('[type="checkbox"], [type="radio"]') ? String(el.checked) : String(el.isContentEditable ? el.textContent : el.value);
        const inicial = new WeakMap(), tocados = new Set();
        const recordar = e => { if (esCaptura(e.target) && !inicial.has(e.target)) inicial.set(e.target, valorDe(e.target)); };
        ['focusin', 'pointerdown', 'beforeinput'].forEach(ev => document.addEventListener(ev, recordar, true));
        ['input', 'change'].forEach(ev => document.addEventListener(ev, e => { if (e.isTrusted && esCaptura(e.target)) tocados.add(e.target); }, true));
        const capturando = () => {
            for (const el of [...tocados]) {
                if (!el.isConnected) { tocados.delete(el); continue; }
                if (visible(el) && valorDe(el) !== inicial.get(el)) return true;
            }
            return false;
        };

        const ocupado = () => {
            const a = document.activeElement;
            // escribiendo; un campo vacío que solo tiene el cursor (como el lector de Caja) no cuenta
            if (a && a.closest('#main-content, [role="dialog"], .fixed') && a.matches('input:not([type="search"]), textarea, select, [contenteditable="true"]') && valorDe(a) !== '' && visible(a)) return true;
            // alerta que pide respuesta (los avisos pequeños tipo "Periodo creado" no cuentan)
            if (window.Swal && Swal.isVisible && Swal.isVisible() && !(Swal.getPopup() && Swal.getPopup().classList.contains('swal2-toast'))) return true;
            if ([...document.querySelectorAll('.fixed.inset-0, [role="dialog"], [role="menu"]')].some(visible)) return true; // ventana o menú abierto
            if (typeof window.mtOcupado === 'function' && window.mtOcupado()) return true;                       // la pantalla dice que está ocupada
            return capturando();
        };

        const buscadores = () => [...document.querySelectorAll('#main-content input[type="search"]')];
        const recargar = () => {
            try {
                sessionStorage.setItem(CLAVE_SCROLL, String(desplazador().scrollTop));
                sessionStorage.setItem(CLAVE_BUSCAR, JSON.stringify(buscadores().map(b => b.value)));
                if (typeof window.mtAntesDeRecargar === 'function') window.mtAntesDeRecargar();
            } catch (e) {}
            location.reload();
        };

        // Con un cambio pendiente: primero se intenta traer los datos sin recargar; si no, se recarga al quedar libre
        const actualizar = async () => {
            if (!pendiente || trabajando || document.visibilityState !== 'visible') return;
            if (typeof window.mtRefrescar === 'function') {
                trabajando = true;
                let listo = null;
                pendiente = false;                                  // si llega otro cambio mientras tanto, vuelve a quedar pendiente
                try { listo = await window.mtRefrescar(); } catch (e) { /* sin conexión: se intenta en la siguiente vuelta */ }
                trabajando = false;
                if (listo === true) return;
                pendiente = true;
                if (listo === null) return;
            }
            if (Date.now() >= noAntesDe && !ocupado()) recargar();
        };
        setInterval(actualizar, ESPERA_MS);

        const revisar = async () => {
            if (document.visibilityState !== 'visible') return;
            try {
                const r = await fetch(URL_CAMBIOS, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
                const nueva = r.ok ? (await r.json()).firma : null;
                if (!nueva || nueva === firma) return;
                firma = nueva;
                pendiente = true;
                actualizar();
            } catch (e) { /* sin conexión: se vuelve a intentar en la siguiente vuelta */ }
        };

        // Tu propio guardado: lo capturado ya quedó guardado (deja de contar) y la pantalla se pone al día
        window.addEventListener('mt:guardado', () => {
            tocados.forEach(el => inicial.set(el, valorDe(el)));
            tocados.clear();
            noAntesDe = Date.now() + RESPIRO_MS;
            setTimeout(revisar, 300);
        });
        window.addEventListener('mt:cambio', revisar);              // otra pestaña de MediTrack guardó algo

        // Diagnóstico (solo lectura): en la consola, mtCambios() dice qué ve la actualización automática
        window.mtCambios = () => ({ modulo: MODULO, firma, pendiente, capturando: capturando(), ocupado: ocupado() });

        // Al volver a la pestaña o con el botón Atrás, se revisa de inmediato
        document.addEventListener('visibilitychange', revisar);
        window.addEventListener('pageshow', e => { if (e.persisted) revisar(); });

        // Tras una recarga automática se regresa a donde estabas, con la misma búsqueda
        window.addEventListener('load', () => {
            let y = null, textos = [];
            try {
                y = sessionStorage.getItem(CLAVE_SCROLL); sessionStorage.removeItem(CLAVE_SCROLL);
                textos = JSON.parse(sessionStorage.getItem(CLAVE_BUSCAR) || '[]'); sessionStorage.removeItem(CLAVE_BUSCAR);
            } catch (e) {}
            buscadores().forEach((b, i) => { if (textos[i] && !b.value) { b.value = textos[i]; b.dispatchEvent(new Event('input', { bubbles: true })); } });
            if (y !== null) setTimeout(() => { desplazador().scrollTop = Number(y) || 0; }, 350);
        });

        setTimeout(revisar, 1000);
        setInterval(revisar, CADA_MS);
    })();
    </script>
@endif
