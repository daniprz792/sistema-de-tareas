(() => {
  'use strict';

  // Marca que hay JS: el CSS solo pliega el menú lateral en celular si esta clase existe
  document.documentElement.classList.add('js');

  const MAX_BYTES = 5 * 1024 * 1024; // 5 MB (el servidor vuelve a validarlo)
  const TIPOS = ['image/jpeg', 'image/png', 'application/pdf'];

  const formatoTamano = (bytes) =>
    bytes < 1024 * 1024
      ? `${Math.max(1, Math.round(bytes / 1024))} KB`
      : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;

  // 1. Archivos: valida tipo y tamaño, y muestra qué se va a subir
  document.querySelectorAll('input[type="file"]').forEach((input) => {
    const lista = document.createElement('div');
    lista.className = 'archivos-lista';
    input.insertAdjacentElement('afterend', lista);

    input.addEventListener('change', () => {
      const archivos = [...input.files];
      const invalido = archivos.find((f) => f.size > MAX_BYTES || !TIPOS.includes(f.type));

      lista.replaceChildren();

      if (invalido) {
        alert(`"${invalido.name}" no es válido. Solo JPG, PNG o PDF de máximo 5 MB.`);
        input.value = '';
        return;
      }

      archivos.forEach((f) => {
        const item = document.createElement('div');
        item.className = 'archivos-lista__item';
        item.textContent = `${f.name} (${formatoTamano(f.size)})`; // textContent: nunca innerHTML con nombres de archivo
        lista.appendChild(item);
      });
    });
  });

  // filtros: los select se aplican al cambiar
  document.querySelectorAll('#filtros select').forEach((select) =>
     {
    select.addEventListener('change', () => select.form.submit());
  });

  // fecha de entrega: no permite   fechas pasadas
  const hoy = new Date().toLocaleDateString('en-CA'); // formato YYYY-MM-DD
  document.querySelectorAll('input[name="fecha_entrega"]').forEach((input) => {
    input.min = hoy;
  });

  //nueva tarea: exigir al menos un responsable
  document.querySelectorAll('form').forEach((form) => {
    const checks = form.querySelectorAll('input[name="responsables[]"]');
    if (!checks.length) return;

    form.addEventListener('submit', (e) => {
      if (![...checks].some((c) => c.checked)) {
        e.preventDefault();
        alert('Selecciona al menos un responsable.');
        checks[0].focus();
      }
    });
  });

  // selector desplegable de responsables
  document.querySelectorAll('.selector-responsables').forEach((selector) => {
    const trigger = selector.querySelector('.selector-responsables__trigger');
    const texto = selector.querySelector('.selector-responsables__texto');
    const lista = selector.querySelector('.selector-responsables__lista');
    const confirmar = selector.querySelector('.selector-responsables__confirmar');
    const checks = selector.querySelectorAll('input[name="responsables[]"]');

    const actualizarTexto = () => {
      const seleccionados = [...checks].filter((check) => check.checked);
      texto.textContent = seleccionados.length
        ? seleccionados.map((check) => check.nextElementSibling.textContent.trim()).join(', ')
        : 'Seleccionar responsables';
    };

    const cerrar = () => {
      lista.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
    };

    trigger.addEventListener('click', () => {
      const abrir = lista.hidden;
      lista.hidden = !abrir;
      trigger.setAttribute('aria-expanded', String(abrir));
    });

    checks.forEach((check) => check.addEventListener('change', actualizarTexto));
    confirmar.addEventListener('click', () => {
      actualizarTexto();
      cerrar();
    });

    document.addEventListener('click', (evento) => {
      if (!selector.contains(evento.target)) cerrar();
    });

    actualizarTexto();
  });

  // menú lateral: en pantallas angostas se abre y cierra con el botón
  const lateral = document.getElementById('lateral');
  const alternarLateral = document.getElementById('lateral-alternar');
  if (lateral && alternarLateral) {
    alternarLateral.addEventListener('click', () => {
      const abierto = lateral.classList.toggle('lateral--abierto');
      alternarLateral.setAttribute('aria-expanded', String(abierto));
      alternarLateral.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
    });
  }

  // login: mostrar u ocultar la contraseña
  document.querySelectorAll('.campo-clave').forEach((campo) => {
    const input = campo.querySelector('input');
    const boton = campo.querySelector('.campo-clave__ver');
    if (!input || !boton) return;

    boton.addEventListener('click', () => {
      const ver = input.type === 'password';
      input.type = ver ? 'text' : 'password';
      boton.setAttribute('aria-pressed', String(ver));
      boton.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
  });

  // devolver para corrección: el botón dice lo que va a pasar y exige escribir las correcciones
  const casillaDevolver = document.getElementById('devolver');
  const botonPublicar = document.getElementById('publicar-observacion');
  const textoObservacion = document.getElementById('texto_observacion');
  if (casillaDevolver && botonPublicar && textoObservacion) {
    const sincronizar = () => {
      botonPublicar.textContent = casillaDevolver.checked ? 'Devolver tarea' : 'Publicar';
      botonPublicar.classList.toggle('boton--acento', casillaDevolver.checked);
      textoObservacion.required = casillaDevolver.checked;
    };
    casillaDevolver.addEventListener('change', sincronizar);
    sincronizar();
  }

  // cambiar estado: confirmar antes de cancelar
  document.querySelectorAll('form select[name="estado_id"]').forEach((select) => {
    const form = select.closest('form');
    if (form.id === 'filtros') return;

    form.addEventListener('submit', (e) => {
      const texto = select.options[select.selectedIndex].text.trim().toLowerCase();
      if (texto === 'cancelado' && !confirm('¿Seguro que quieres cancelar esta tarea?')) {
        e.preventDefault();
      }
    });
  });

  // evita reenviar doble envío (doble clic = tarea duplicada)
  document.querySelectorAll('form[method="post"]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      setTimeout(() => {
        // Si otra validación cancelo el envío, no bloquear el botón
        if (e.defaultPrevented) return;
        const boton = form.querySelector('button:not([type="button"])');
        if (!boton) return;
        boton.disabled = true;
        // botones de solo ícono (p. ej. "Salir"): se desactivan sin cambiar su contenido
        if (!boton.textContent.trim()) return;
        boton.dataset.texto = boton.textContent;
        boton.textContent = 'Enviando…';
      }, 0);
    });
  });


  //si el usuario vuelve atras con el navegador, reactivar los btnes 
  window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[data-texto]').forEach((b) => {
      b.disabled = false;
      b.textContent = b.dataset.texto;
    });
    document.querySelectorAll('form[method="post"] button:disabled').forEach((b) => {
      b.disabled = false;
    });
  });

  //los textarea crecen segun lo que se escribe
  document.querySelectorAll('textarea').forEach((area) => {
    const ajustar = () => {
      area.style.height = 'auto';
      area.style.height = `${area.scrollHeight}px`;
    };
    area.addEventListener('input', ajustar);
    ajustar();
  });

  const abrirModal = (modal) => {
    if (!modal) return;
    if (typeof modal.showModal === 'function') {
      modal.showModal();
      return;
    }
    modal.setAttribute('open', 'open');
  };

  const cerrarModal = (modal) => {
    if (!modal) return;
    if (typeof modal.close === 'function') {
      modal.close();
      return;
    }
    modal.removeAttribute('open');
  };

  const modalAdjunto = document.getElementById('modal-adjunto');
  const cerrarAdjunto = document.getElementById('cerrar-adjunto');
  const imagenAdjunto = document.getElementById('imagen-adjunto');
  const tituloAdjunto = document.getElementById('modal-adjunto-titulo');

  if (modalAdjunto && cerrarAdjunto && imagenAdjunto && tituloAdjunto) {
    document.querySelectorAll('.js-ver-adjunto').forEach((link) => {
      link.addEventListener('click', (evento) => {
        evento.preventDefault();
        imagenAdjunto.src = link.dataset.previewUrl;
        imagenAdjunto.alt = link.dataset.nombre;
        tituloAdjunto.textContent = link.dataset.nombre;
        abrirModal(modalAdjunto);
      });
    });

    cerrarAdjunto.addEventListener('click', () => {
      cerrarModal(modalAdjunto);
      imagenAdjunto.removeAttribute('src');
    });
    modalAdjunto.addEventListener('click', (evento) => {
      if (evento.target === modalAdjunto) {
        cerrarModal(modalAdjunto);
        imagenAdjunto.removeAttribute('src');
      }
    });
  }

  const abrirNuevaTarea = document.getElementById('abrir-nueva-tarea');
  const modalNuevaTarea = document.getElementById('modal-nueva-tarea');
  const cerrarNuevaTarea = document.getElementById('cerrar-nueva-tarea');

  if (abrirNuevaTarea && modalNuevaTarea && cerrarNuevaTarea) {
    abrirNuevaTarea.addEventListener('click', () => abrirModal(modalNuevaTarea));
      
    // el botón "Nueva tarea" del inicio llega con ?nueva=1
    if (new URLSearchParams(window.location.search).has('nueva')) abrirModal(modalNuevaTarea);
    cerrarNuevaTarea.addEventListener('click', () => cerrarModal(modalNuevaTarea));
    modalNuevaTarea.addEventListener('click', (evento) => {
      if (evento.target === modalNuevaTarea) cerrarModal(modalNuevaTarea);
    });
  }

  const modalObservaciones = document.getElementById('modal-observaciones');
  const cerrarObservaciones = document.getElementById('cerrar-observaciones');
  const observacionesContenido = document.getElementById('observaciones-contenido');

  if (modalObservaciones && cerrarObservaciones && observacionesContenido) {
    document.querySelectorAll('.js-ver-observaciones').forEach((link) => {
      link.addEventListener('click', async (evento) => {
        evento.preventDefault();

        const url = link.dataset.url;
        observacionesContenido.textContent = 'Cargando…';
        abrirModal(modalObservaciones);

        try {
          const respuesta = await fetch(url, {
            credentials: 'same-origin',
          });

          if (respuesta.redirected) {
            window.location.assign(respuesta.url);
            return;
          }
          if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);

          observacionesContenido.innerHTML = await respuesta.text();
        } catch {
          observacionesContenido.textContent = 'No se pudo cargar. Intenta de nuevo.';
        }
      });
    });

    cerrarObservaciones.addEventListener('click', () => cerrarModal(modalObservaciones));
    modalObservaciones.addEventListener('click', (evento) => {
      if (evento.target === modalObservaciones) cerrarModal(modalObservaciones);
    });
  }
})();

