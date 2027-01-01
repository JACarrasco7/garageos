<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import PageCard from '@/Components/PageCard.vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { AlertTriangle } from 'lucide-vue-next';

const exporting = ref(false);
const downloadUrl = ref<string | null>(null);
const exportError = ref<string | null>(null);

const dialogOpen = ref(false);
const passwordInput = ref<HTMLInputElement | null>(null);

const form = useForm({
  current_password: '',
});

const subscriptionError = computed(() => (form.errors as Record<string, string | undefined>).subscription);

const exportData = async () => {
  exporting.value = true;
  exportError.value = null;
  try {
    const response = await fetch(route('data-export.export'), {
      headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
      throw new Error('No se pudieron exportar tus datos. Inténtalo de nuevo.');
    }

    const data = await response.json();
    downloadUrl.value = data.url;
  } catch (error) {
    exportError.value = error instanceof Error ? error.message : 'No se pudieron exportar tus datos. Inténtalo de nuevo.';
  } finally {
    exporting.value = false;
  }
};

const confirmDelete = () => {
  dialogOpen.value = true;
  nextTick(() => passwordInput.value?.focus());
};

const closeDialog = () => {
  dialogOpen.value = false;
  form.clearErrors();
  form.reset();
};

const deleteAccount = () => {
  form.delete(route('account.delete'), {
    preserveScroll: true,
    onSuccess: () => closeDialog(),
    onError: () => passwordInput.value?.focus(),
    onFinish: () => form.reset('current_password'),
  });
};
</script>

<template>
  <Head title="Exportar datos" />

  <WebLayout>
    <template #header>
      Exportar datos
    </template>

    <div class="mx-auto max-w-2xl space-y-6">
      <Link :href="route('profile.edit')" class="inline-flex min-h-11 w-fit items-center text-[15px] text-link underline">
        Volver a mi perfil
      </Link>

      <PageCard title="Exportar mis datos">
        <div class="space-y-4 pt-1">
          <p class="text-[15px] text-muted-foreground">
            Descarga una copia de todos tus datos en un ZIP: tablas que se abren con Excel y los documentos que has subido.
          </p>
          <Button variant="default" class="min-h-14 w-full rounded-[10px] font-bold" :disabled="exporting" @click="exportData">
            {{ exporting ? 'Generando...' : 'Exportar datos' }}
          </Button>
          <p v-if="exportError" class="text-sm text-destructive" role="alert">{{ exportError }}</p>
          <a
            v-if="downloadUrl"
            :href="downloadUrl"
            class="inline-flex min-h-11 items-center text-[15px] font-bold text-primary underline"
            target="_blank"
            rel="noopener noreferrer"
          >
            Descargar archivo
          </a>
        </div>
      </PageCard>

      <PageCard title="Eliminar cuenta" class-name="border-destructive">
        <div class="space-y-4 pt-1">
          <p class="flex items-start gap-2 text-[15px] text-muted-foreground">
            <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-destructive" aria-hidden="true" />
            <span>Esta acción eliminará permanentemente tu cuenta y todos tus datos.</span>
          </p>
          <Button variant="destructive" class="min-h-14 w-full rounded-[10px] text-lg font-bold" @click="confirmDelete">
            Eliminar cuenta
          </Button>

          <Dialog v-model:open="dialogOpen">
            <DialogContent>
              <DialogHeader>
                <DialogTitle>¿Eliminar tu cuenta?</DialogTitle>
                <DialogDescription>
                  Esta acción eliminará permanentemente tu cuenta y todos tus datos. Escribe tu contraseña para confirmarlo.
                </DialogDescription>
              </DialogHeader>

              <div class="mt-4 space-y-2">
                <Label for="current_password">Contraseña actual</Label>
                <Input
                  id="current_password"
                  ref="passwordInput"
                  v-model="form.current_password"
                  type="password"
                  class="h-11"
                  autocomplete="current-password"
                  @keyup.enter="deleteAccount"
                />
                <p v-if="form.errors.current_password" class="text-sm text-destructive">{{ form.errors.current_password }}</p>
                <p v-if="subscriptionError" class="text-sm text-destructive">{{ subscriptionError }}</p>
              </div>

              <DialogFooter class="gap-2">
                <Button variant="outline" class="min-h-11" @click="closeDialog">Cancelar</Button>
                <Button variant="destructive" class="min-h-11" :disabled="form.processing" @click="deleteAccount">
                  Eliminar cuenta
                </Button>
              </DialogFooter>
            </DialogContent>
          </Dialog>
        </div>
      </PageCard>
    </div>
  </WebLayout>
</template>