<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import WebLayout from '@/layouts/WebLayout.vue'
import PageCard from '@/Components/PageCard.vue'

const groups = [
  {
    title: 'Empezar',
    items: [
      {
        question: '¿Cómo doy de alta un coche?',
        answer: 'En «Mis coches», pulsa «Añadir». Con marca, modelo, año, matrícula y kilómetros basta. El resto lo puedes completar después.',
      },
      {
        question: '¿Puedo traer varios coches de golpe?',
        answer: 'Sí, con un fichero CSV con matrícula, marca, modelo, año, combustible y kilómetros. Lo repetido o incompleto se salta.',
      },
    ],
  },
  {
    title: 'Mantenimiento y avisos',
    items: [
      {
        question: '¿Qué pasa cuando apunto un cambio de aceite?',
        answer: 'Se guarda en el historial y se prepara el aviso del siguiente: a los 10.000 km o a los 12 meses, lo que llegue antes. Puedes cambiarlo en la pestaña «Avisos» del coche.',
      },
      {
        question: '¿Cómo paso los trabajos que hice antes de usar la app?',
        answer: 'En «Mantenimiento», pulsa «Pasar trabajos antiguos» y rellena una fila por trabajo. Las facturas se añaden después, editando cada uno.',
      },
      {
        question: '¿Quién calcula la fecha de la ITV?',
        answer: 'La app la estima con la fecha de matriculación y las reglas de un turismo particular. Confírmala siempre con tu ficha técnica.',
      },
      {
        question: '¿Por qué dice que unos kilómetros no cuadran?',
        answer: 'Porque hay una lectura mayor que otra posterior. Suele ser un número mal escrito: corrígelo en el mantenimiento o borra la lectura en «Kilómetros».',
      },
    ],
  },
  {
    title: 'Vender el coche',
    items: [
      {
        question: '¿Qué ve quien abre mi enlace?',
        answer: 'Las fotos del coche (no las de averías ni documentos), marca, modelo, año, matrícula, kilómetros, motor e ITV. Si tú quieres, también el historial y las facturas. Nunca el bastidor, los costes, lo que pagaste, tus gastos ni tus notas.',
      },
      {
        question: '¿Puedo cortar el acceso?',
        answer: 'Sí. En «Compartir», oculta el historial o crea un enlace nuevo: el anterior deja de funcionar al momento.',
      },
      {
        question: '¿Está verificado el historial?',
        answer: 'Lo introduce el dueño. El enlace dice qué trabajos tienen factura, cuáles ha confirmado el propio taller y si los kilómetros van en orden.',
      },
      {
        question: '¿Y cuando lo venda?',
        answer: 'En «Compartir» puedes crear un enlace de traspaso. El comprador lo acepta con su cuenta y recibe el coche con su historial. Tus gastos, notas y seguro se borran.',
      },
    ],
  },
  {
    title: 'Club',
    items: [
      {
        question: '¿Qué se ve si enseño mi coche en el club?',
        answer: 'Tu nombre, la marca, el modelo, el año, la potencia, las fotos que no son privadas, lo que escribas y los trabajos apuntados como «Modificación», sin su coste. Lo ven quienes tienen cuenta y lo puedes quitar cuando quieras.',
      },
    ],
  },
  {
    title: 'Tus datos',
    items: [
      {
        question: '¿Quién puede ver mis documentos?',
        answer: 'Solo tú, con tu sesión iniciada. Las facturas de mantenimiento también se ven en tu enlace, pero solo si activas esa opción.',
      },
      {
        question: '¿Me puedo llevar mis datos o borrarlos?',
        answer: 'Sí. En «Configuración», en «Mis datos», descargas un ZIP con todo o borras la cuenta con sus coches y ficheros.',
      },
    ],
  },
]
</script>

<template>
  <Head title="Ayuda" />

  <WebLayout>
    <template #header>Ayuda</template>

    <div class="mx-auto max-w-3xl space-y-6">
      <PageCard v-for="group in groups" :key="group.title" :title="group.title">
        <div class="divide-y divide-border">
          <details v-for="item in group.items" :key="item.question" class="group py-3">
            <summary class="cursor-pointer font-medium text-foreground">{{ item.question }}</summary>
            <p class="mt-2 text-sm leading-relaxed text-muted-foreground">{{ item.answer }}</p>
          </details>
        </div>
      </PageCard>
    </div>
  </WebLayout>
</template>
