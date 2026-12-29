{{--
    IMPRESIÓN DE TICKETS EN PAPEL TÉRMICO DE 80 mm (POS y Caja central).
    Imprime el elemento visible marcado con data-ticket-80, ya sea con el botón Imprimir o con Ctrl+P.
    CSS no acepta "80mm auto" como tamaño de hoja: por eso se copia el ticket, se mide su alto real
    y se define la hoja con esa medida, así el papel sale tan largo como el contenido.
--}}
@verbatim
<style>
/* 80 mm de papel con 4 mm por lado: quedan los 72 mm que imprimen las térmicas */
#mt-impresion { position: fixed; left: -200mm; top: 0; display: block; width: 80mm; margin: 0; padding: 0; background: #fff; animation: none; }
#mt-impresion, #mt-impresion * { box-sizing: border-box; animation: none !important; color: #000 !important; border-color: #000 !important; }
#mt-impresion [data-ticket-80] { width: 80mm; max-height: none; margin: 0; padding: 3mm 4mm 4mm; overflow: visible; background: #fff; box-shadow: none; border-radius: 0; overflow-wrap: anywhere; }
#mt-impresion [data-ticket-80] * { background-color: transparent !important; }
#mt-impresion svg path { fill: #000; }
#mt-impresion [data-ticket-80] dl { margin-top: 3mm; }
</style>
<script>
(() => {
    if (window.mtImpresionTicket) return;
    window.mtImpresionTicket = true;
    const PX_POR_MM = 96 / 25.4;

    const limpiar = () => ['mt-impresion', 'mt-impresion-hoja'].forEach(id => { const n = document.getElementById(id); if (n) n.remove(); });

    window.addEventListener('beforeprint', () => {
        limpiar();
        const ticket = [...document.querySelectorAll('[data-ticket-80]')].find(n => n.getClientRects().length);
        if (!ticket) return; // no hay ticket abierto: la página se imprime normal

        const copia = document.createElement('div');
        copia.id = 'mt-impresion';
        copia.className = ticket.parentElement.className; // conserva las variables de color y tipografía del modal
        copia.setAttribute('x-ignore', '');               // la copia es fija: Alpine no debe procesarla
        const papel = ticket.cloneNode(true);
        papel.removeAttribute('id');
        papel.querySelectorAll('template').forEach(n => n.remove());
        copia.appendChild(papel);
        document.body.appendChild(copia);

        // 1 mm de holgura para que el redondeo no mande una línea a otra hoja; nunca más ancho que alto (saldría girado)
        const alto = Math.max(81, Math.ceil(papel.getBoundingClientRect().height / PX_POR_MM) + 1);
        const hoja = document.createElement('style');
        hoja.id = 'mt-impresion-hoja';
        hoja.textContent = '@page { size: 80mm ' + alto + 'mm; margin: 0; }'
            + '@media print {'
            + 'html, body { display: block !important; width: 80mm !important; min-width: 0 !important; height: auto !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; background: #fff !important; }'
            + 'body > *:not(#mt-impresion) { display: none !important; }'
            + '#mt-impresion { position: static !important; }'
            + '}';
        document.head.appendChild(hoja);
    });
    window.addEventListener('afterprint', limpiar);
})();
</script>
@endverbatim
