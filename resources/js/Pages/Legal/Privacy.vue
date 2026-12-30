<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PublicLayout from '@/layouts/PublicLayout.vue'

defineProps<{
  controller: { name: string | null; email: string | null }
  invoiceReader: boolean
  documentReader: boolean
  googleReviews: boolean
  assistant: boolean
  vehicleLookup: boolean
}>()
</script>

<template>
  <Head title="Privacidad" />

  <PublicLayout>
    <article class="mx-auto max-w-2xl space-y-6 px-4 py-8">
      <h1 class="text-3xl font-bold">Privacidad</h1>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Quién responde de tus datos</h2>
        <p v-if="controller.name">
          {{ controller.name }}<template v-if="controller.email">. Escríbenos a {{ controller.email }}</template>.
        </p>
        <p v-else class="rounded-lg border border-destructive p-3">
          Pendiente: falta indicar el responsable y su contacto antes de abrir la app al público.
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Qué guardamos</h2>
        <ul class="list-disc space-y-1 pl-5">
          <li>Tu nombre, tu correo y tu contraseña cifrada.</li>
          <li>Los datos de tus coches: matrícula, bastidor si lo pones, kilómetros, mantenimientos y gastos.</li>
          <li>Los documentos y fotos que subes. Una factura puede llevar tu DNI o tu dirección: tápalos si no hacen falta.</li>
          <li>Lo que publicas en el club, el foro, las rutas, las quedadas y los anuncios, con tu nombre.</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Para qué</h2>
        <p>Para darte el servicio: guardar el historial, avisarte y compartir lo que tú decidas.</p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Quién los ve</h2>
        <ul class="list-disc space-y-1 pl-5">
          <li>Tú. Los documentos no tienen dirección pública.</li>
          <li>Quien tenga el enlace de un coche ve la ficha y, solo si lo activas, el historial y las facturas.</li>
          <li v-if="assistant">
            Si escribes al asistente, tu mensaje se envía a Mistral AI, que genera la respuesta. No le mandes datos personales.
          </li>
          <li v-if="invoiceReader">
            Si aceptas el permiso y pulsas «Leer la factura», la foto se envía a DeepSeek, un servicio de IA en China, para sacar los
            datos; puedes retirar el permiso cuando quieras en «Configuración».
          </li>
          <li v-if="documentReader">
            Si aceptas el permiso y pulsas «Leer con IA» en un documento (ficha técnica, factura o informe de ITV), la foto o el texto
            del PDF se envía a un servicio externo de IA para sacar los datos: primero a OpenRouter (su modelo gratuito puede conservar
            o usar lo enviado) y, si no responde, a DeepSeek, un servicio de IA en China. Tapa antes tu nombre y tu dirección si no
            hacen falta; puedes retirar el permiso cuando quieras en «Configuración». Sin tu permiso no se envía nada.
          </li>
          <li v-if="documentReader">
            El permiso de circulación no se lee con IA: solo lo guardamos para que lo tengas; no lo leemos ni lo usamos.
          </li>
          <li v-if="googleReviews">
            Si pulsas «Ver reseñas de Google», la app pide a Google las reseñas del taller y tu navegador carga las fotos de sus autores
            desde Google.
          </li>
          <li v-if="vehicleLookup">
            Si pulsas «Rellenar datos» en un coche, la matrícula o el bastidor se envían a un servicio externo de datos de vehículos solo
            para esa consulta.
          </li>
          <li>Los mapas de rutas y talleres se cargan de OpenStreetMap, que recibe tu dirección IP al verlos.</li>
          <li>Los pagos, si contratas un plan, los gestiona Stripe. No guardamos el número de tu tarjeta.</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Cuánto tiempo y cómo borrarlos</h2>
        <p>
          Mientras tengas la cuenta. En «Configuración», en «Mis datos», puedes descargar una copia o borrar la cuenta con todos sus
          coches y ficheros.
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Tus derechos</h2>
        <p>
          Puedes pedir acceso, rectificación, supresión, oposición, limitación y portabilidad. Si crees que no te hemos atendido bien,
          puedes reclamar ante la Agencia Española de Protección de Datos.
        </p>
      </section>
    </article>
  </PublicLayout>
</template>
