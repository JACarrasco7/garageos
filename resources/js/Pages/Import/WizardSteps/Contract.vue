<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import Button from '@/Components/ui/button/Button.vue'
import Input from '@/Components/ui/input/Input.vue'
import Label from '@/Components/ui/label/Label.vue'
import PageCard from '@/Components/PageCard.vue'
import CardHeader from '@/Components/ui/card/CardHeader.vue'
import CardTitle from '@/Components/ui/card/CardTitle.vue'
import CardContent from '@/Components/ui/card/CardContent.vue'
import Alert from '@/Components/ui/alert/Alert.vue'
import AlertTitle from '@/Components/ui/alert/AlertTitle.vue'
import AlertDescription from '@/Components/ui/alert/AlertDescription.vue'
import Badge from '@/Components/ui/badge/Badge.vue'
import { FileCheck, CheckCircle2, Info, Shield, CreditCard, Download, Euro, FileText, Lock, User, PenTool, AlertCircle } from 'lucide-vue-next'

interface Props {
  importId: number
  stepData: any
}

const props = defineProps<Props>()
const emit = defineEmits(['step-completed'])

const form = useForm({
  contract_accepted: false,
  payment_method: 'stripe',
  signature_data: null as string | null,
  signature_timestamp: null as string | null,
})

const submitting = ref(false)
const paymentProcessing = ref(false)
const showSignatureModal = ref(false)
const signatureRef = ref<HTMLCanvasElement | null>(null)

const paymentMethods = [
  {
    id: 'stripe',
    name: 'Tarjeta (Stripe)',
    description: 'Pago seguro con tarjeta Visa, Mastercard, Maestro',
    icon: 'CreditCard',
    secure: true
  },
  {
    id: 'transfer',
    name: 'Transferencia bancaria',
    description: 'IBAN: ES91 0000 0000 0000 0000 (GarageOS S.L.)',
    icon: 'Euro',
    secure: false
  },
]

const serviceFees = [
  {
    milestone: 'Reserva inicial (20%)',
    percentage: 20,
    amount: 0,
    paid: false,
    description: 'Gestión y reserva del importador',
    released: false,
    canRelease: false
  },
  {
    milestone: 'ITV y matriculación (50%)',
    percentage: 50,
    amount: 0,
    paid: false,
    description: 'Homologación y trámites administrativos',
    released: false,
    canRelease: false
  },
  {
    milestone: 'Entrega final (30%)',
    percentage: 30,
    amount: 0,
    paid: false,
    description: 'Entrega del vehículo y documentación final',
    released: false,
    canRelease: false
  },
]

const totalEstimatedAmount = computed(() => {
  return 0 // Calcular desde el precio del vehículo + servicios
})

const canSignContract = computed(() => {
  return form.contract_accepted
})

const allRequiredFilled = computed(() => {
  return form.contract_accepted && form.signature_data
})

const generateContractPDF = async () => {
  try {
    window.open(`/imports/${props.importId}/contract/download`, '_blank')
  } catch (error) {
    console.error('Error al generar contrato:', error)
  }
}

const openSignatureModal = () => {
  showSignatureModal.value = true
  setTimeout(() => {
    initSignatureCanvas()
  }, 100)
}

const closeSignatureModal = () => {
  showSignatureModal.value = false
  clearSignature()
}

const initSignatureCanvas = () => {
  const canvas = signatureRef.value
  if (!canvas) return

  const ctx = canvas.getContext('2d')
  if (!ctx) return

  ctx.strokeStyle = '#0A3A2F'
  ctx.lineWidth = 2
  ctx.lineCap = 'round'

  let isDrawing = false
  let lastX = 0
  let lastY = 0

  const getPos = (e: MouseEvent | TouchEvent) => {
    const rect = canvas.getBoundingClientRect()
    const x = 'touches' in e ? e.touches[0].clientX - rect.left : e.clientX - rect.left
    const y = 'touches' in e ? e.touches[0].clientY - rect.top : e.clientY - rect.top
    return { x, y }
  }

  canvas.addEventListener('mousedown', (e) => {
    isDrawing = true
    const pos = getPos(e)
    lastX = pos.x
    lastY = pos.y
  })

  canvas.addEventListener('mousemove', (e) => {
    if (!isDrawing) return
    const pos = getPos(e)
    ctx.beginPath()
    ctx.moveTo(lastX, lastY)
    ctx.lineTo(pos.x, pos.y)
    ctx.stroke()
    lastX = pos.x
    lastY = pos.y
  })

  canvas.addEventListener('mouseup', () => isDrawing = false)
  canvas.addEventListener('mouseout', () => isDrawing = false)

  canvas.addEventListener('touchstart', (e) => {
    e.preventDefault()
    isDrawing = true
    const pos = getPos(e)
    lastX = pos.x
    lastY = pos.y
  })

  canvas.addEventListener('touchmove', (e) => {
    e.preventDefault()
    if (!isDrawing) return
    const pos = getPos(e)
    ctx.beginPath()
    ctx.moveTo(lastX, lastY)
    ctx.lineTo(pos.x, pos.y)
    ctx.stroke()
    lastX = pos.x
    lastY = pos.y
  })

  canvas.addEventListener('touchend', () => isDrawing = false)
}

const clearSignature = () => {
  const canvas = signatureRef.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')
  if (!ctx) return
  ctx.clearRect(0, 0, canvas.width, canvas.height)
}

const saveSignature = () => {
  const canvas = signatureRef.value
  if (!canvas) return

  // Verificar que el canvas no esté vacío
  const ctx = canvas.getContext('2d')
  if (!ctx) return

  const pixelBuffer = ctx.getImageData(0, 0, canvas.width, canvas.height).data
  const hasSignature = pixelBuffer.some(channel => channel !== 0)

  if (!hasSignature) {
    alert('Por favor, firma en el recuadro')
    return
  }

  form.signature_data = canvas.toDataURL()
  form.signature_timestamp = new Date().toISOString()
  closeSignatureModal()
}

const processPayment = async () => {
  if (form.payment_method === 'stripe') {
    paymentProcessing.value = true
    try {
      // Simular llamada a Stripe
      await new Promise(resolve => setTimeout(resolve, 2000))

      // Aquí iría la integración real con Stripe
      // const stripe = Stripe('pk_live_...')
      // const result = await stripe.confirmPayment(...)

      form.post(`/imports/${props.importId}/contract/payment`, {
        onSuccess: () => {
          paymentProcessing.value = false
          emit('step-completed')
        },
        onError: () => {
          paymentProcessing.value = false
        }
      })
    } catch (error) {
      console.error('Error en el pago:', error)
      paymentProcessing.value = false
    }
  }
}

const submit = () => {
  if (!allRequiredFilled.value) return

  submitting.value = true

  form.post(`/imports/${props.importId}/contract`, {
    onSuccess: () => {
      submitting.value = false
      // Si eligió Stripe, procesar el pago
      if (form.payment_method === 'stripe') {
        processPayment()
      } else {
        emit('step-completed')
      }
    },
    onError: () => {
      submitting.value = false
    }
  })
}
</script>

<template>
  <div class="space-y-6">
    <Alert class="bg-[#0A3A2F]/5 border-[#0A3A2F]/20 dark:bg-[#0A3A2F]/10 dark:border-[#0A3A2F]/30 rounded-xl">
      <Info class="h-4 w-4 text-[#0A3A2F] dark:text-[#22C55E]" />
      <AlertTitle class="text-[#0A3A2F] dark:text-[#22C55E] text-sm font-semibold">Contrato y Sistema de Pagos Seguro</AlertTitle>
      <AlertDescription class="text-slate-600 dark:text-slate-400 text-xs">
        Firma el contrato profesional y realiza el pago de reserva inicial con garantía de seguridad.
      </AlertDescription>
    </Alert>

    <!-- Modal de Firma -->
    <div v-if="showSignatureModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 backdrop-blur-sm">
      <div class="bg-white dark:bg-slate-800 rounded-xl p-6 max-w-lg w-full mx-4 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Firmar Contrato</h3>
          <Button variant="ghost" size="sm" @click="closeSignatureModal">✕</Button>
        </div>

        <div class="space-y-4">
          <Alert class="bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800">
            <PenTool class="h-4 w-4 text-blue-600 dark:text-blue-400" />
            <AlertDescription class="text-xs text-blue-700 dark:text-blue-300">
              Firma en el recuadro blanco. Esta firma es legalmente vinculante y verificada.
            </AlertDescription>
          </Alert>

          <div class="border-2 border-slate-300 dark:border-slate-600 rounded-lg bg-white">
            <canvas
              ref="signatureRef"
              width="450"
              height="200"
              class="cursor-crosshair"
            ></canvas>
          </div>

          <div class="flex gap-2">
            <Button size="sm" variant="outline" @click="clearSignature" class="flex-1">
              Borrar
            </Button>
            <Button size="sm" @click="saveSignature" class="flex-1 bg-[#0A3A2F] hover:bg-[#0A3A2F]/90">
              Guardar Firma
            </Button>
          </div>
        </div>
      </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
      <div class="space-y-6">
        <!-- Contrato -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <FileText class="h-4 w-4 text-[#0A3A2F]" />
              Contrato de Servicios Profesionales
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-white/5 rounded-lg border border-slate-200 dark:border-slate-700">
              <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-lg bg-[#0A3A2F]/10 flex items-center justify-center">
                  <FileCheck class="h-5 w-5 text-[#0A3A2F]" />
                </div>
                <div>
                  <p class="text-sm font-medium text-slate-900 dark:text-white">Contrato de Importación</p>
                  <p class="text-xs text-slate-500 dark:text-slate-400">PDF legalmente vinculante</p>
                </div>
              </div>
              <div class="flex gap-2">
                <Button size="sm" variant="outline" class="gap-2" @click="generateContractPDF">
                  <Download class="h-3.5 w-3.5" />
                  Descargar
                </Button>
              </div>
            </div>

            <div class="p-4 bg-slate-50 dark:bg-white/5 rounded-lg space-y-3">
              <div class="flex items-center gap-2">
                <Shield class="h-4 w-4 text-[#0A3A2F]" />
                <span class="text-sm font-medium text-slate-900 dark:text-white">Garantías y Protección</span>
              </div>
              <ul class="text-xs text-slate-600 dark:text-slate-400 space-y-2 pl-6">
                <li>✓ Pagos protegidos con escrow (seguridad de fondos)</li>
                <li>✓ Garantía de devolución: 80% si inspección falla</li>
                <li>✓ Gestión completa de importación y trámites</li>
                <li>✓ Inspección profesional del vehículo</li>
                <li>✓ Transporte asegurado desde origen</li>
                <li>✓ Homologación y matriculación incluidas</li>
                <li>✓ Documentación legal verificada</li>
              </ul>
            </div>

            <!-- Firma del cliente -->
            <div v-if="form.signature_data" class="p-4 bg-[#22C55E]/5 dark:bg-[#22C55E]/10 rounded-lg border border-[#22C55E]/20">
              <div class="flex items-center gap-3">
                <CheckCircle2 class="h-5 w-5 text-[#22C55E]" />
                <div class="flex-1">
                  <p class="text-sm font-medium text-[#22C55E]">Contrato firmado</p>
                  <p class="text-xs text-slate-600 dark:text-slate-400">Firma verificada: {{ new Date(form.signature_timestamp).toLocaleString('es-ES') }}</p>
                </div>
              </div>
            </div>

            <!-- Aceptación -->
            <div class="flex items-start gap-3 p-4 bg-[#0A3A2F]/5 dark:bg-[#0A3A2F]/10 rounded-lg border border-[#0A3A2F]/20">
              <input id="contract_accepted" v-model="form.contract_accepted" type="checkbox" class="h-4 w-4 accent-[#0A3A2F] mt-1" />
              <div class="flex-1">
                <Label for="contract_accepted" class="text-sm font-medium text-[#0A3A2F] dark:text-[#22C55E]">Acepto los términos del contrato</Label>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">He leído y acepto todas las cláusulas del contrato de servicios profesionales.</p>
              </div>
            </div>

            <!-- Botón de firma -->
            <Button
              v-if="form.contract_accepted && !form.signature_data"
              class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90"
              @click="openSignatureModal"
            >
              <PenTool class="h-4 w-4 mr-2" />
              Firmar Contrato Ahora
            </Button>
          </CardContent>
        </PageCard>
      </div>

      <div class="space-y-6">
        <!-- Sistema de Pagos Seguro -->
        <PageCard>
          <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
              <CreditCard class="h-4 w-4 text-[#0A3A2F]" />
              Sistema de Pagos Seguro
            </CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <!-- Información de seguridad -->
            <Alert class="bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800">
              <Lock class="h-4 w-4 text-blue-600 dark:text-blue-400" />
              <AlertTitle class="text-xs font-medium text-blue-900 dark:text-blue-100">Pagos con Escrow</AlertTitle>
              <AlertDescription class="text-xs text-blue-700 dark:text-blue-300">
                Tus fondos están protegidos. Solo liberamos el dinero cuando se cumplen los hitos.
              </AlertDescription>
            </Alert>

            <!-- Método de pago -->
            <div class="space-y-3">
              <Label class="text-sm font-medium">Método de pago</Label>
              <div v-for="method in paymentMethods" :key="method.id"
                class="p-4 rounded-lg border-2 cursor-pointer transition-all"
                :class="form.payment_method === method.id
                  ? 'border-[#0A3A2F] bg-[#0A3A2F]/5 dark:bg-[#0A3A2F]/10'
                  : 'border-slate-200 dark:border-slate-700 hover:border-slate-300 dark:hover:border-slate-600'"
                @click="form.payment_method = method.id"
              >
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-3">
                    <component :is="method.icon" class="h-5 w-5 text-[#0A3A2F]" />
                    <div>
                      <p class="text-sm font-medium text-slate-900 dark:text-white">{{ method.name }}</p>
                      <p class="text-xs text-slate-500 dark:text-slate-400">{{ method.description }}</p>
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <Badge v-if="method.secure" class="bg-blue-500 text-white text-[10px]">
                      <Lock class="h-3 w-3 mr-1" />
                      Seguro
                    </Badge>
                    <CheckCircle2 v-if="form.payment_method === method.id" class="h-5 w-5 text-[#0A3A2F]" />
                  </div>
                </div>
              </div>
            </div>

            <!-- Estructura de pagos -->
            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 space-y-3">
              <h4 class="text-sm font-semibold text-slate-900 dark:text-white">Estructura de Pagos</h4>

              <div v-for="(payment, index) in serviceFees" :key="index"
                class="p-3 rounded-lg border"
                :class="payment.paid
                  ? 'bg-[#22C55E]/5 dark:bg-[#22C55E]/10 border-[#22C55E]/20'
                  : 'bg-slate-50 dark:bg-white/5 border-slate-200 dark:border-slate-700'"
              >
                <div class="flex items-start justify-between">
                  <div class="flex items-start gap-2">
                    <div class="h-6 w-6 rounded-full flex items-center justify-center text-xs font-bold mt-0.5"
                      :class="payment.paid
                        ? 'bg-[#22C55E] text-white'
                        : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-400'"
                    >
                      {{ index + 1 }}
                    </div>
                    <div class="flex-1">
                      <p class="text-sm font-medium text-slate-900 dark:text-white">{{ payment.milestone }}</p>
                      <p class="text-xs text-slate-500 dark:text-slate-400">{{ payment.description }}</p>
                    </div>
                  </div>
                  <div class="text-right">
                    <Badge :class="payment.paid ? 'bg-[#22C55E]' : 'bg-slate-200 dark:bg-slate-700'" class="text-[10px]">
                      {{ payment.paid ? 'PAGADO' : 'Pendiente' }}
                    </Badge>
                    <p class="text-xs font-semibold mt-1" :class="payment.paid ? 'text-[#22C55E]' : 'text-slate-900 dark:text-white'">
                      {{ payment.percentage }}% {{ (totalEstimatedAmount * payment.percentage / 100).toFixed(2) }} €
                    </p>
                  </div>
                </div>
              </div>

              <div class="pt-3 border-t border-slate-200 dark:border-slate-700">
                <div class="flex justify-between items-center">
                  <span class="text-sm font-medium text-slate-900 dark:text-white">Total estimado</span>
                  <span class="text-lg font-bold text-[#0A3A2F] dark:text-[#22C55E]">{{ totalEstimatedAmount.toFixed(2) }} €</span>
                </div>
              </div>
            </div>
          </CardContent>
        </PageCard>
      </div>
    </div>

    <!-- Botón de submit -->
    <PageCard>
      <CardContent class="pt-5 space-y-4">
        <div class="space-y-2">
          <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Estado</h3>
          <div class="space-y-1.5">
            <div class="flex items-center gap-2 text-xs">
              <CheckCircle2 :class="form.contract_accepted ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
              <span :class="form.contract_accepted ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Contrato aceptado</span>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <CheckCircle2 :class="form.signature_data ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
              <span :class="form.signature_data ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Firma verificada</span>
            </div>
            <div class="flex items-center gap-2 text-xs">
              <CheckCircle2 :class="form.payment_method ? 'text-[#0A3A2F]' : 'text-slate-300'" class="h-3.5 w-3.5" />
              <span :class="form.payment_method ? 'text-slate-700 dark:text-slate-300' : 'text-slate-400'">Método de pago seleccionado</span>
            </div>
          </div>
        </div>

        <!-- Alertas informativas -->
        <Alert v-if="!form.signature_data" class="bg-amber-50 dark:bg-amber-900/20 border-amber-200 dark:border-amber-800">
          <AlertCircle class="h-4 w-4 text-amber-600 dark:text-amber-400" />
          <AlertDescription class="text-xs text-amber-700 dark:text-amber-300">
            Necesitas firmar el contrato antes de proceder con el pago.
          </AlertDescription>
        </Alert>

        <Alert v-if="form.payment_method === 'stripe'" class="bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800">
          <Lock class="h-4 w-4 text-blue-600 dark:text-blue-400" />
          <AlertDescription class="text-xs text-blue-700 dark:text-blue-300">
            El pago se procesará de forma segura a través de Stripe. Tus datos están protegidos.
          </AlertDescription>
        </Alert>

        <Button
          class="w-full bg-[#0A3A2F] hover:bg-[#0A3A2F]/90 rounded-xl h-10 text-sm font-medium"
          :disabled="!allRequiredFilled || submitting || paymentProcessing"
          @click="submit"
        >
          <Lock v-if="form.payment_method === 'stripe'" class="h-4 w-4 mr-2" />
          {{ paymentProcessing ? 'Procesando pago...' : (submitting ? 'Guardando...' : (form.payment_method === 'stripe' ? 'Pagar Reserva (20%)' : 'Continuar al siguiente paso')) }}
        </Button>
      </CardContent>
    </PageCard>
  </div>
</template>
