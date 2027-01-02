<script setup lang="ts">
import { computed } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PublicLayout from '@/layouts/PublicLayout.vue'
import PageCard from '@/Components/PageCard.vue'

const loggedIn = computed(() => Boolean(usePage().props.auth.user))
const layout = computed(() => (loggedIn.value ? WebLayout : PublicLayout))

const manual = [
  {
    title: '1. Crear la cuenta y entrar',
    steps: [
      'Entra en https://garaje-os.on-forge.com y pulsa «Registrarse».',
      'Escribe tu nombre, tu correo y una contraseña; repite la contraseña y acepta las condiciones y la política de privacidad.',
      'Abre el correo que te llega de GarageOS y pulsa el enlace para verificar tu correo.',
      'Vuelve a la web y entra con tu correo y contraseña.',
      'Si olvidas la contraseña, pulsa «¿Olvidaste tu contraseña?» y sigue el enlace del correo. Al cambiarla se cierran las demás sesiones abiertas.',
    ],
  },
  {
    title: '2. Añadir un coche',
    steps: [
      'En el menú, entra en «Mis coches» y pulsa «Añadir un coche».',
      'Elige cómo empezar: «Foto de la ficha técnica» (sube la foto y pulsa «Leer ficha con IA»; te pedirá permiso la primera vez), «Buscar por matrícula o bastidor» (escribe la matrícula o el bastidor y pulsa «Rellenar datos») o «Rellenar a mano» (escribe tú los datos).',
      'Revisa marca, modelo, año, motor, matrícula y kilómetros. Completa lo que falte y guarda.',
      'El permiso de circulación no se lee con IA: solo se guarda para que lo tengas. Si tienes varios coches, puedes darlos de alta uno a uno o importar un CSV desde la pantalla de importación.',
    ],
  },
  {
    title: '3. Apuntar un trabajo y una factura',
    steps: [
      'Abre tu coche en «Mis coches» y pulsa «Apuntar un trabajo».',
      'Rellena el título, la fecha y los kilómetros del día.',
      'Adjunta la factura (PDF o foto, hasta 10 MB). Es lo que más valor da al historial cuando vendas el coche.',
      'Si quieres, pulsa «Leer la factura» para que la IA rellene fecha, kilómetros, coste, tipo, título y taller. Tapa antes tu nombre, tu dirección y tu matrícula si no quieres enviarlos.',
      'Revisa los datos, añade el coste y guarda.',
      'Para trabajos antiguos, en la pestaña «Historial» pulsa «Pasar trabajos antiguos» y escribe una fila por trabajo. Si no sabes el día exacto, pon el 1 de ese mes; la factura y las fotos se añaden después editando cada trabajo.',
    ],
  },
  {
    title: '4. Leer una factura o un documento con IA',
    steps: [
      'La primera vez que pulses «Leer la factura» o «Leer con IA», la web te pedirá permiso. Acéptalo solo si estás de acuerdo.',
      'La foto o el texto se envía a OpenRouter y, si no responde, a DeepSeek (un servicio de IA en China) para sacar los datos.',
      'Revisa siempre lo que devuelve antes de guardar; si no cuadra, corrige o rellena a mano.',
      'Puedes retirar el permiso cuando quieras en «Configuración», en «Leer facturas con IA» o «Leer documentos con IA».',
      'Sin tu permiso no se envía nada. El permiso de circulación no se lee con IA.',
    ],
  },
  {
    title: '5. Avisos y plan de mantenimiento',
    steps: [
      'Abre tu coche y entra en la pestaña «Historial». En la tarjeta «Plan de mantenimiento» ves las revisiones que toca y puedes proponer un plan según los años y los kilómetros con «Proponer valores».',
      'Confirma o cambia cada intervalo. Cuando apuntas un trabajo, la app prepara el aviso del siguiente.',
      'En la pestaña «Avisos e ITV», en la tarjeta «Avisos», puedes añadir, cambiar o completar avisos (ITV, seguro, aceite y los que quieras); para añadir otro, pulsa «Añadir otro aviso».',
      'En «Avisos» del menú ves todos los avisos de todos tus coches y el calendario.',
      'La fecha de la ITV sale del aviso que tengas puesto o de la caducidad del documento de ITV; si no hay ninguno, se estima con la fecha de matriculación y las reglas de un turismo particular. Confírmala siempre con tu ficha técnica. El apartado siguiente explica la tarjeta «ITV», que está en esa misma pestaña.',
    ],
  },
  {
    title: '6. La ITV',
    steps: [
      'Abre tu coche y entra en la pestaña «Avisos e ITV». En la tarjeta «ITV» ves arriba el estado, la última inspección, la fecha válida hasta y los días que quedan.',
      'Pulsa «Apuntar ITV» y rellena la fecha de la inspección y el resultado: «Favorable», «Favorable con defectos leves» o «Desfavorable». Los kilómetros, la estación, los defectos leves y graves, la próxima ITV y el documento son opcionales; si adjuntas el documento, se guarda también en «Documentos». Al terminar, pulsa «Guardar ITV».',
      'Si no pones la próxima fecha, la app la estima para un turismo particular con la fecha de matriculación: 4 años, cada 2 años hasta los 10 y después cada año. La fecha estimada sale marcada como «Orientativa» y puedes cambiarla con «Guardar fecha» o «Usar la orientativa».',
      'Si tu coche no es un turismo particular, desmarca «Es un turismo particular»: la app deja de estimar la fecha y te pide que la indiques.',
      'Si la ITV sale desfavorable, la app te avisa de la fecha límite para pasar la segunda visita.',
      'En «Historial de ITV» ves las inspecciones que has apuntado, con su resultado, kilómetros, estación, defectos y documento.',
      'Al apuntar la ITV, la app pone la próxima fecha en el aviso de ITV.',
    ],
  },
  {
    title: '7. Kilómetros, gastos y averías',
    steps: [
      'En la pestaña «Resumen», en la tarjeta «Kilómetros», apunta las lecturas de kilómetros y pulsa «Guardar». Si una lectura es mayor que otra posterior, la app avisa de que no cuadran.',
      'En «Gastos», también en la pestaña «Resumen», apunta combustible, seguro, impuestos y otros gastos.',
      'En la pestaña «Avisos e ITV», en la tarjeta «Averías», pulsa «Apuntar una avería» y apunta una avería abierta, con foto si quieres; cuando se arregle, pulsa «Cerrar».',
    ],
  },
  {
    title: '8. Compartir el coche con un enlace',
    steps: [
      'Abre el coche y entra en la pestaña «Compartir».',
      'En la pestaña «Compartir» eliges lo que se enseña. Un enlace nuevo con el ajuste «Para un comprador» enseña de entrada el historial de trabajos, las fotos y los kilómetros, con la matrícula a medias (12•• •BC): se ven las dos primeras cifras y las dos últimas letras. La ITV (con «Mostrar la ITV»), las averías, las facturas, los documentos, los precios y gastos y la matrícula y el bastidor completos solo salen si los marcas. Las notas no se enseñan nunca.',
      'Si quieres, marca «Historial de trabajos», «Facturas», «Documentos» o «Precios y gastos». Las facturas y los documentos pueden llevar tu nombre, DNI y dirección: tapa esos datos al subirlos si no quieres que se vean. Solo se abren desde el enlace si los has marcado.',
      'Copia el enlace o descarga el QR. Quien lo tenga lo abre sin cuenta.',
      'Para cortar el acceso, desmarca las opciones o pulsa «Crear enlace nuevo»: el enlace anterior deja de funcionar al momento. También puedes crear enlaces con permisos distintos en «Enlaces para enseñar el coche».',
    ],
  },
  {
    title: '9. Compartir el coche con alguien de casa',
    steps: [
      'En la pestaña «Compartir», entra en «Compartir con alguien de casa».',
      'Invita a la persona y elige qué puede ver y qué puede hacer.',
      'La otra persona entra en GarageOS, acepta la invitación y ve solo lo que le has permitido. No ve gastos ni documentos si no se lo das.',
      'Puedes cambiar los permisos o retirar la invitación cuando quieras.',
    ],
  },
  {
    title: '10. Traspasar el coche al venderlo',
    steps: [
      'En la pestaña «Compartir», entra en «He vendido el coche».',
      'Crea el enlace de traspaso y pásaselo al comprador.',
      'El comprador lo acepta con su cuenta y recibe el coche con su historial.',
      'Tus gastos, notas y seguro se borran; el historial pasa a ser del nuevo dueño.',
    ],
  },
  {
    title: '11. Foro, club, rutas y quedadas',
    steps: [
      'Foro: en el menú «Foro» puedes leer temas sin cuenta. Para escribir, seguir un tema, marcar una solución o denunciar hace falta tener la cuenta verificada. Pulsa «Nuevo tema» para preguntar.',
      'Club: en «Club» puedes enseñar tu coche. Se ve tu nombre, la marca, el modelo, el año, la potencia, las fotos que no son privadas, lo que escribas y los trabajos apuntados como «Modificación», sin su coste.',
      'Rutas y quedadas: en «Rutas y quedadas» puedes dibujar una ruta, importar un GPX, añadir fotos y crear una quedada indicando con qué coche vas. Las rutas se pueden ver sin cuenta.',
      'Si ves algo que incumple las normas, pulsa «Denunciar». La moderación revisa las denuncias.',
    ],
  },
  {
    title: '12. Talleres y presupuestos',
    steps: [
      'En «Talleres» busca por nombre, ciudad o provincia. Puedes ver reseñas de Google si pulsas «Ver reseñas de Google».',
      'En «Presupuestos» pides un presupuesto a un taller; el taller contesta desde su cuenta y te llega el aviso.',
      'Si eres taller, en «Mi taller» completas tu ficha y puedes confirmar los trabajos que tus clientes te atribuyen.',
    ],
  },
  {
    title: '13. Exportar tus datos o borrar la cuenta',
    steps: [
      'Entra en «Configuración» y busca «Mis datos».',
      'Pulsa «Ver opciones».',
      'Para llevarte una copia, pulsa «Exportar datos» y después «Descargar archivo». Se genera un ZIP con tablas que se abren con Excel y los documentos y fotos que has subido.',
      'Para borrar la cuenta, pulsa «Eliminar cuenta», escribe tu contraseña y confirma. Se borran tus coches, documentos y fotos. Los pagos y facturas se conservan por obligación legal y fiscal; lo que escribiste en el foro se queda sin tu nombre.',
    ],
  },
  {
    title: '14. Apuntar sin conexión',
    steps: [
      'Si se va la cobertura con la app abierta, al guardar kilómetros, un gasto o un trabajo se queda guardado en el móvil y se envía solo cuando vuelva la conexión. Con fotos o factura no se puede guardar sin conexión: quítalas o espera a tener conexión y no se pierde lo escrito.',
      'Si abres la app sin conexión, la página te deja elegir uno de los coches guardados y apuntar kilómetros, un gasto o un trabajo (sin fotos ni facturas). Si nunca has abierto la app con conexión en este móvil, solo verás el aviso de que no hay conexión.',
      'Abajo a la izquierda verás cuántos apuntes quedan sin enviar: pulsa para revisarlos, corregir los rechazados o descartarlos. Los avisos de kilómetros que piden confirmación se confirman a mano.',
      'Si cierras sesión con apuntes sin enviar, la app pregunta antes de borrarlos. Otra cuenta en el mismo móvil no los ve.',
    ],
  },
]

const faqs = [
  {
    question: '1. ¿Quién ve mis facturas y documentos?',
    answer:
      'Por defecto solo tú, con tu sesión iniciada: los documentos no tienen dirección pública. Puedes compartirlos si compartes el coche con un enlace o con una invitación, pero las facturas y los documentos solo se abren si marcas expresamente «Facturas» o «Documentos»; el enlace de comprador no los enseña por defecto. Puedes ocultar el historial o crear un enlace nuevo cuando quieras y el anterior deja de funcionar.',
  },
  {
    question: '2. ¿Sustituye al libro de la DGT o a un informe oficial?',
    answer:
      'No. GarageOS guarda lo que apuntas tú y no emite un certificado. La DGT tiene su libro electrónico de mantenimiento y su informe de vehículo; para un trámite oficial, usa los canales de la DGT. El historial de GarageOS incluye también lo que haces tú o un taller no adherido a la DGT.',
  },
  {
    question: '3. ¿Qué pasa si vendo el coche?',
    answer:
      'Tienes dos caminos en la pestaña «Compartir». Puedes enseñar el historial con un enlace a quien quieras, o crear un enlace de traspaso: el comprador lo acepta con su cuenta y recibe el coche con el historial. Tus gastos, notas y seguro se borran.',
  },
  {
    question: '4. ¿Puedo llevarme mis datos?',
    answer:
      'Sí. En «Configuración» → «Mis datos» → «Ver opciones» puedes exportar un ZIP con tablas que se abren con Excel y los documentos y fotos que has subido. La copia está disponible para descargar y se borra al día siguiente.',
  },
  {
    question: '5. ¿Puedo borrar mi cuenta?',
    answer:
      'Sí. En «Configuración» → «Mis datos» → «Ver opciones», pulsa «Eliminar cuenta», escribe tu contraseña y confirma. Se borran tus coches, documentos y fotos. Los pagos y cuentas de Stripe se conservan por obligación legal y fiscal; lo que escribiste en el foro se queda sin tu nombre.',
  },
  {
    question: '6. ¿De dónde salen los datos del coche al poner la matrícula?',
    answer:
      'Si pulsas «Rellenar datos» en el alta o edición del coche, la matrícula o el bastidor se envían a APIVehiculo para rellenar marca, modelo, año y motor. Si prefieres no consultarlo, elige «Rellenar a mano». La política de privacidad lo explica.',
  },
  {
    question: '7. ¿Qué se envía cuando uso «Leer con IA»?',
    answer:
      'Si aceptas el permiso y pulsas «Leer la factura» o «Leer con IA», la foto o el texto del documento se envía a OpenRouter y, si no responde, a DeepSeek (un servicio de IA en China) para sacar los datos. Se pide permiso la primera vez y puedes retirarlo en «Configuración». Tapa antes tu nombre, dirección y matrícula si no quieres enviarlos. El permiso de circulación no se lee con IA.',
  },
  {
    question: '8. ¿Por qué la fecha de la ITV es una estimación?',
    answer:
      'La app usa la fecha de tu aviso de ITV o la caducidad del documento de ITV si lo hay. Si no hay fecha, la estima con la fecha de matriculación y las reglas de un turismo particular. Puede no coincidir con tu caso: confírmala siempre con tu ficha técnica o con la DGT.',
  },
  {
    question: '9. ¿Está verificado el historial?',
    answer:
      'No. Lo introduce el dueño. El enlace dice qué trabajos tienen factura, cuáles ha confirmado el propio taller y si los kilómetros van en orden, pero GarageOS no comprueba que lo apuntado sea cierto. Las averías las declara el dueño y no están verificadas.',
  },
  {
    question: '10. ¿Cómo comparto el coche con alguien de casa?',
    answer:
      'En la pestaña «Compartir» del coche entra en «Compartir con alguien de casa», invita a la persona y elige qué puede ver y qué puede hacer. La otra persona acepta la invitación con su cuenta y ve solo lo que le has permitido; no ve gastos ni documentos si no se lo das. Puedes cambiar los permisos o retirar la invitación cuando quieras.',
  },
]
</script>

<template>
  <Head title="Ayuda" />

  <component :is="layout">
    <template v-if="loggedIn" #header>Ayuda</template>
    <template v-else #title>Ayuda</template>

    <div class="mx-auto max-w-3xl space-y-6" :class="loggedIn ? '' : 'px-4 py-8'">
      <PageCard title="Manual de uso">
        <div class="space-y-6">
          <section v-for="section in manual" :key="section.title" class="space-y-2">
            <h2 class="font-medium text-foreground">{{ section.title }}</h2>
            <ol class="list-decimal space-y-2 pl-5 text-sm leading-relaxed text-muted-foreground">
              <li v-for="step in section.steps" :key="step">{{ step }}</li>
            </ol>
          </section>
        </div>
      </PageCard>

      <PageCard title="Preguntas frecuentes">
        <div class="divide-y divide-border">
          <details v-for="item in faqs" :key="item.question" class="group py-3">
            <summary class="cursor-pointer font-medium text-foreground">{{ item.question }}</summary>
            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ item.answer }}</p>
          </details>
        </div>
      </PageCard>
    </div>
  </component>
</template>
