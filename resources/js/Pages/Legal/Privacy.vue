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
  sentry: boolean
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
          <li>Quien tenga el enlace de un coche ve la ficha y, solo si lo activas, el historial, las facturas y los documentos.</li>
          <li v-if="assistant">
            Si escribes al asistente, tu mensaje se envía primero a OpenRouter (su modelo gratuito puede conservar o usar lo enviado) y, si
            no responde, a DeepSeek, un servicio de IA en China, que genera la respuesta. No le mandes datos personales.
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
        <h2 class="text-xl font-semibold">Proveedores que tratan tus datos</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="border-b border-border">
                <th class="py-2 pr-3 font-medium">Proveedor</th>
                <th class="py-2 pr-3 font-medium">Qué dato recibe</th>
                <th class="py-2 pr-3 font-medium">Para qué</th>
                <th class="py-2 font-medium">Cuándo</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="assistant" class="border-b border-border">
                <td class="py-2 pr-3">OpenRouter y DeepSeek</td>
                <td class="py-2 pr-3">El texto que escribes al asistente y sus respuestas recientes.</td>
                <td class="py-2 pr-3">Generar la respuesta del asistente.</td>
                <td class="py-2">Cuando usas el asistente.</td>
              </tr>
              <tr v-if="invoiceReader" class="border-b border-border">
                <td class="py-2 pr-3">DeepSeek</td>
                <td class="py-2 pr-3">La foto de la factura que decides leer.</td>
                <td class="py-2 pr-3">Extraer los datos de la factura.</td>
                <td class="py-2">Cuando aceptas el permiso y pulsas «Leer la factura».</td>
              </tr>
              <tr v-if="documentReader" class="border-b border-border">
                <td class="py-2 pr-3">OpenRouter y DeepSeek</td>
                <td class="py-2 pr-3">La foto o el texto del documento que decides leer.</td>
                <td class="py-2 pr-3">Extraer los datos de la ficha, factura o ITV.</td>
                <td class="py-2">Cuando aceptas el permiso y pulsas «Leer con IA».</td>
              </tr>
              <tr v-if="vehicleLookup" class="border-b border-border">
                <td class="py-2 pr-3">APIVehiculo</td>
                <td class="py-2 pr-3">La matrícula o el bastidor que consultas.</td>
                <td class="py-2 pr-3">Rellenar los datos del coche.</td>
                <td class="py-2">Cuando pulsas «Rellenar datos».</td>
              </tr>
              <tr v-if="googleReviews" class="border-b border-border">
                <td class="py-2 pr-3">Google</td>
                <td class="py-2 pr-3">La IP del navegador y, al cargar fotos de reseñas, su origen.</td>
                <td class="py-2 pr-3">Enseñar las reseñas y fotos del taller.</td>
                <td class="py-2">Cuando pulsas «Ver reseñas de Google».</td>
              </tr>
              <tr v-if="sentry" class="border-b border-border">
                <td class="py-2 pr-3">Sentry</td>
                <td class="py-2 pr-3">El error técnico y la página, sin tu contraseña ni el cuerpo de la petición.</td>
                <td class="py-2 pr-3">Detectar y corregir fallos de la app.</td>
                <td class="py-2">Cuando ocurre un error.</td>
              </tr>
              <tr class="border-b border-border">
                <td class="py-2 pr-3">Brevo</td>
                <td class="py-2 pr-3">Tu correo y el contenido del aviso.</td>
                <td class="py-2 pr-3">Enviarte correos de verificación, avisos y seguridad.</td>
                <td class="py-2">Cuando la app te envía un correo.</td>
              </tr>
              <tr class="border-b border-border">
                <td class="py-2 pr-3">OpenStreetMap</td>
                <td class="py-2 pr-3">Tu dirección IP y las zonas del mapa que miras.</td>
                <td class="py-2 pr-3">Cargar los mapas de rutas y talleres.</td>
                <td class="py-2">Cuando abres un mapa.</td>
              </tr>
              <tr class="border-b border-border">
                <td class="py-2 pr-3">Stripe</td>
                <td class="py-2 pr-3">Tus datos de pago y de identidad para cobrar.</td>
                <td class="py-2 pr-3">Gestionar suscripciones y pagos.</td>
                <td class="py-2">Cuando contratas un plan o cobras por la app.</td>
              </tr>
              <tr class="border-b border-border">
                <td class="py-2 pr-3">Laravel Forge</td>
                <td class="py-2 pr-3">Los datos de la app alojados en el servidor.</td>
                <td class="py-2 pr-3">Alojar y mantener la aplicación.</td>
                <td class="py-2">Siempre.</td>
              </tr>
            </tbody>
          </table>
        </div>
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
