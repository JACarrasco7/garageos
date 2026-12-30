import { useConfirm } from '@/Composables/useConfirm'

export const PHOTO_GUIDE = 'Pon el documento plano, con buena luz y sin sombras. Que se vean los cuatro bordes y el texto nítido. Tapa tu nombre y tu dirección si no hacen falta.'

const fichaFieldMap: Record<string, string> = {
  marca: 'brand',
  modelo: 'model',
  version: 'commercial_name',
  bastidor: 'vin',
  matricula: 'plate',
  fecha_matriculacion: 'registration_date',
  codigo_motor: 'engine_code',
  cilindrada_cc: 'engine_cc',
  cilindros: 'cylinders',
  potencia_cv: 'power_hp',
  potencia_fiscal: 'fiscal_power',
  par_nm: 'torque_nm',
  cambio: 'transmission',
  traccion: 'drive',
  marchas: 'gears',
  puertas: 'doors',
  plazas: 'seats',
  homologacion: 'homologation_code',
  tara_kg: 'kerb_weight',
  mma_kg: 'gross_weight',
  mma_eje_delantero_kg: 'axle_weight_front',
  mma_eje_trasero_kg: 'axle_weight_rear',
  remolque_sin_freno_kg: 'trailer_weight_unbraked',
  remolque_con_freno_kg: 'trailer_weight_braked',
  largo_mm: 'length_mm',
  ancho_mm: 'width_mm',
  alto_mm: 'height_mm',
  batalla_mm: 'wheelbase_mm',
  via_delantera_mm: 'front_track_mm',
  via_trasera_mm: 'rear_track_mm',
  neumaticos_serie: 'tire_size_standard',
  neumaticos_alternativos: 'tire_size_alternate',
}

export const mapFichaToVehicle = (datos: Record<string, unknown>): Record<string, string> => {
  const mapped: Record<string, string> = {}

  for (const [from, to] of Object.entries(fichaFieldMap)) {
    const value = datos[from]
    if (value !== null && value !== undefined && String(value).trim() !== '') {
      mapped[to] = String(value)
    }
  }

  if (mapped.registration_date && /^\d{4}-\d{2}-\d{2}$/.test(mapped.registration_date)) {
    mapped.year = mapped.registration_date.slice(0, 4)
  }

  return mapped
}

export type DocumentConsentResult = 'accepted' | 'cancelled' | 'error'

export const askDocumentConsent = async (alreadyConsented: boolean): Promise<DocumentConsentResult> => {
  if (alreadyConsented) return 'accepted'

  const { confirm } = useConfirm()
  const accepted = await confirm({
    title: 'Leer documento con IA',
    message:
      'El archivo se envía a OpenRouter (su modelo gratuito puede conservar o usar lo enviado) y, si no responde, a DeepSeek (China). ' +
      'Tapa antes tu nombre y tu dirección si no hacen falta. Puedes retirar el permiso en Configuración.',
    confirmLabel: 'Aceptar y leer',
    link: { href: route('privacy'), label: 'Política de privacidad' },
  })

  if (!accepted) return 'cancelled'

  try {
    const response = await fetch(route('ai-document-consent.store'), {
      method: 'POST',
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    return response.ok ? 'accepted' : 'error'
  } catch {
    return 'error'
  }
}
