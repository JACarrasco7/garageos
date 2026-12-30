<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import WebLayout from '@/layouts/WebLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/Components/ui/dialog';
import { Download, Trash2, AlertTriangle } from 'lucide-vue-next';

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

    <div class="max-w-2xl space-y-6">
      <Card class="panel">
        <CardHeader>
          <CardTitle class="flex items-center gap-2">
            <Download class="h-5 w-5" />
            Exportar mis datos
          </CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <p class="text-sm text-muted-foreground">
            Descarga una copia de todos tus datos en un ZIP: tablas que se abren con Excel y los documentos que has subido.
          </p>
          <Button variant="default" @click="exportData" :disabled="exporting">
            {{ exporting ? 'Generando...' : 'Exportar datos' }}
          </Button>
          <p v-if="exportError" class="text-sm text-destructive">{{ exportError }}</p>
          <a
            v-if="downloadUrl"
            :href="downloadUrl"
            class="block text-sm text-primary underline"
            target="_blank"
            rel="noopener noreferrer"
          >
            Descargar archivo
          </a>
        </CardContent>
      </Card>

      <Card class="panel border-destructive">
        <CardHeader>
          <CardTitle class="flex items-center gap-2 text-destructive">
            <AlertTriangle class="h-5 w-5" />
            Eliminar cuenta
          </CardTitle>
        </CardHeader>
        <CardContent class="space-y-4">
          <p class="text-sm text-muted-foreground">
            Esta acción eliminará permanentemente tu cuenta y todos tus datos.
          </p>
          <Button variant="destructive" @click="confirmDelete">
            <Trash2 class="mr-2 h-4 w-4" />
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
                  autocomplete="current-password"
                  @keyup.enter="deleteAccount"
                />
                <p v-if="form.errors.current_password" class="text-sm text-destructive">{{ form.errors.current_password }}</p>
                <p v-if="subscriptionError" class="text-sm text-destructive">{{ subscriptionError }}</p>
              </div>

              <DialogFooter>
                <Button variant="outline" @click="closeDialog">Cancelar</Button>
                <Button variant="destructive" :disabled="form.processing" @click="deleteAccount">
                  Eliminar cuenta
                </Button>
              </DialogFooter>
            </DialogContent>
          </Dialog>
        </CardContent>
      </Card>
    </div>
  </WebLayout>
</template>
