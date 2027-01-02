import test from 'node:test'
import assert from 'node:assert/strict'
import { confirmKmNotice, isKmJumpNotice } from '../../resources/js/lib/kmConfirmation.ts'

const LOWER_NOTICE = 'Es menos que los 80.000 km apuntados. ¿Guardar de todas formas?'
const JUMP_NOTICE = 'Has puesto 900.000 km y antes había 80.000 km. ¿Es correcto?'

test('isKmJumpNotice distingue los avisos de km de otros errores', () => {
  assert.equal(isKmJumpNotice(LOWER_NOTICE), true)
  assert.equal(isKmJumpNotice(JUMP_NOTICE), true)
  assert.equal(isKmJumpNotice('Los kilómetros son obligatorios.'), false)
  assert.equal(isKmJumpNotice(undefined), false)
})

test('al volver en la confirmación se avisa para limpiar el error de km', async () => {
  let cancelled = 0
  let shown = null

  const confirmed = await confirmKmNotice(
    LOWER_NOTICE,
    async (options) => {
      shown = options
      return false
    },
    () => cancelled++,
  )

  assert.equal(confirmed, false)
  assert.equal(cancelled, 1)
  assert.equal(shown.title, 'Revisa los kilómetros')
  assert.equal(shown.confirmLabel, 'Sí, guardar')
})

test('al aceptar la confirmación no se limpia el error de km', async () => {
  let cancelled = 0

  const confirmed = await confirmKmNotice(JUMP_NOTICE, async () => true, () => cancelled++)

  assert.equal(confirmed, true)
  assert.equal(cancelled, 0)
})

test('un error de km que no es de confirmación no abre diálogo ni limpia el mensaje', async () => {
  let cancelled = 0
  let opened = 0

  const confirmed = await confirmKmNotice(
    'Los kilómetros son obligatorios.',
    async () => {
      opened++
      return true
    },
    () => cancelled++,
  )

  assert.equal(confirmed, false)
  assert.equal(opened, 0)
  assert.equal(cancelled, 0)
})
