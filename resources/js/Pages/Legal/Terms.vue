<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import PublicLayout from '@/layouts/PublicLayout.vue'

defineProps<{ controller: { name: string | null; email: string | null } }>()
</script>

<template>
  <Head title="Condiciones de uso" />

  <PublicLayout>
    <article class="mx-auto max-w-2xl space-y-6 px-4 py-8">
      <h1 class="text-3xl font-bold">Condiciones de uso</h1>

      <p class="rounded-lg border border-destructive bg-destructive/10 p-3 text-sm font-medium" role="note">
        Borrador pendiente de revisión por un profesional.
      </p>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Qué es GarageOS</h2>
        <p>
          Es una app para llevar el historial de tus coches: apuntas los trabajos, guardas las facturas, recibes avisos y, si quieres,
          compartes el historial con un enlace. También tiene foro, talleres, guías, rutas, quedadas y anuncios entre usuarios.
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">El historial lo apuntas tú</h2>
        <p>
          Los datos de tus coches y su historial los escribes tú o quien te ayude. GarageOS no comprueba que sean ciertos ni emite un
          certificado: es un resumen de lo que has apuntado.
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Tu contenido</h2>
        <p>
          Lo que publicas en el foro, las reseñas de talleres, el club, las rutas, las quedadas y los anuncios es tuyo y tú respondes de
          él. No publiques datos personales de otras personas ni contenido que no tengas derecho a usar.
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Lo que no está permitido</h2>
        <ul class="list-disc space-y-1 pl-5">
          <li>Insultos, amenazas, acoso o discriminación.</li>
          <li>Contenido ilegal, violento o sexual.</li>
          <li>Spam, publicidad engañosa o estafas.</li>
          <li>Hacerse pasar por otra persona.</li>
          <li>Publicar datos personales de otros sin su permiso.</li>
          <li>Subir archivos con virus o intentar dañar la app.</li>
        </ul>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Denuncias y moderación</h2>
        <p>
          Si ves algo que incumple estas condiciones, puedes denunciarlo desde el foro, las reseñas de talleres, el club, las rutas o
          las quedadas. La moderación revisa las denuncias y puede ocultar el contenido o cerrar un tema.
        </p>
      </section>

      <section class="space-y-2">
        <h2 class="text-xl font-semibold">Quién está detrás</h2>
        <p v-if="controller.name">
          {{ controller.name }}<template v-if="controller.email">. Escríbenos a {{ controller.email }}</template>.
        </p>
        <p v-else class="rounded-lg border border-destructive p-3">
          Pendiente: falta indicar el responsable y su contacto antes de abrir la app al público.
        </p>
      </section>

      <p class="text-sm text-muted-foreground">
        Cómo tratamos tus datos:
        <Link :href="route('privacy')" class="text-primary underline">privacidad</Link>.
      </p>
    </article>
  </PublicLayout>
</template>
