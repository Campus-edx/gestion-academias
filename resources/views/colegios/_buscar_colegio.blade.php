{{-- NUEVO (SCRUM-514, mejora): el desplegable de colegios se convierte en UN SOLO recuadro donde se escribe
     y debajo van saliendo los colegios que coinciden (como un buscador).
     Se pone justo ENCIMA del <select> de colegios:
         @include('colegios._buscar_colegio', ['selectId' => 'col_colegio_id'])
     Cómo funciona (todo en el navegador, sin ir al servidor):
       - El <select> de siempre sigue en la página, pero OCULTO: es el que envía colegio_id al guardar,
         así que el controlador no cambia. Si el navegador no tuviera JavaScript, se vería el <select> normal.
       - Al pulsar en el recuadro sale la lista; al escribir se queda solo con los que coinciden.
       - No distingue mayúsculas ni tildes ("jose" encuentra "José") y admite varias palabras en
         cualquier orden ("jose getafe", "ies madrid").
       - Se elige con el ratón o con las flechas ↑ ↓ y Enter. Esc cierra la lista.
       - Si se escribe algo y no se elige de la lista, no se guarda ningún colegio y sale "Elige el colegio.". --}}
<style>
    .buscar-colegio { position: relative; }
    .buscar-colegio-lista {
        position: absolute; left: 0; right: 0; top: calc(100% + 2px); z-index: 50;
        max-height: 16rem; overflow-y: auto; margin: 0; padding: 0.25rem 0; list-style: none;
        background: var(--card-bg, #fff); border: 1px solid var(--border, #e5e7eb); border-radius: 0.5rem;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }
    .buscar-colegio-lista li { padding: 0.45rem 0.75rem; cursor: pointer; }
    .buscar-colegio-lista li.activo, .buscar-colegio-lista li:hover { background: var(--body-bg, #f4f6f9); }
    .buscar-colegio-lista li.vacio { color: var(--muted, #6b7280); cursor: default; background: none; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById(@json($selectId));
        if (!select) return;

        // Quita tildes y pasa a minúsculas, para comparar "José" con "jose".
        const normalizar = texto => texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();

        // Todas las opciones del <select> (menos la primera, "— Elige —").
        const opciones = Array.from(select.options).slice(1).map(o => ({
            valor: o.value, texto: o.text.trim(), buscable: normalizar(o.text),
        }));

        // Se crea el recuadro de texto y la lista, y se oculta el <select>.
        const caja = document.createElement('div');
        caja.className = 'buscar-colegio';
        const entrada = document.createElement('input');
        entrada.type = 'text';
        entrada.className = 'form-control';
        entrada.id = select.id + '_buscar';
        entrada.autocomplete = 'off';
        entrada.placeholder = 'Escribe para buscar: nombre o municipio';
        entrada.value = select.value ? select.options[select.selectedIndex].text.trim() : '';
        const lista = document.createElement('ul');
        lista.className = 'buscar-colegio-lista';
        lista.hidden = true;
        caja.append(entrada, lista);
        select.before(caja);
        select.hidden = true;

        // La etiqueta "Colegio *" pasa a apuntar al recuadro nuevo.
        const etiqueta = document.querySelector('label[for="' + select.id + '"]');
        if (etiqueta) etiqueta.htmlFor = entrada.id;

        let encontradas = [];
        let marcada = -1;

        // filtro = lo que hay que buscar ('' = todos).
        let filtro = '';

        function pintar() {
            const palabras = normalizar(filtro).split(/\s+/).filter(Boolean);
            encontradas = opciones.filter(o => palabras.every(p => o.buscable.includes(p)));
            lista.innerHTML = '';
            if (!encontradas.length) {
                const li = document.createElement('li');
                li.className = 'vacio';
                li.textContent = 'No hay ningún colegio con ese texto';
                lista.append(li);
            }
            encontradas.forEach((o, i) => {
                const li = document.createElement('li');
                li.textContent = o.texto;
                if (i === marcada) li.className = 'activo';
                // mousedown (y no click) para que se elija antes de que el recuadro pierda el foco.
                li.addEventListener('mousedown', e => { e.preventDefault(); elegir(o); });
                lista.append(li);
            });
            lista.hidden = false;
        }

        function elegir(o) {
            select.value = o.valor;
            entrada.value = o.texto;
            lista.hidden = true;
        }

        // Al entrar en el recuadro salen TODOS y el texto queda seleccionado: se escribe encima para buscar.
        entrada.addEventListener('focus', () => { filtro = ''; marcada = -1; pintar(); entrada.select(); });
        entrada.addEventListener('input', () => {
            select.value = '';            // si cambia lo escrito, hay que volver a elegir
            filtro = entrada.value;
            marcada = 0;                  // el primero de la lista queda marcado (Enter lo elige)
            pintar();
        });
        entrada.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown' && encontradas.length) {
                e.preventDefault(); marcada = Math.min(marcada + 1, encontradas.length - 1); pintar();
            } else if (e.key === 'ArrowUp' && encontradas.length) {
                e.preventDefault(); marcada = Math.max(marcada - 1, 0); pintar();
            } else if (e.key === 'Enter' && !lista.hidden) {
                e.preventDefault();       // Enter elige de la lista, no envía el formulario
                if (encontradas[marcada]) elegir(encontradas[marcada]);
            } else if (e.key === 'Escape') {
                lista.hidden = true;
            }
        });
        entrada.addEventListener('blur', () => {
            // Si al salir solo queda un colegio que coincide, se elige solo.
            if (!select.value && entrada.value.trim() && encontradas.length === 1) elegir(encontradas[0]);
            lista.hidden = true;
        });

        // Para que la lista se vea entera aunque la tarjeta recorte lo que sobresale.
        const tarjeta = caja.closest('.card, .card-body, .table-wrap');
        if (tarjeta && getComputedStyle(tarjeta).overflow !== 'visible') tarjeta.style.overflow = 'visible';
    });
</script>
