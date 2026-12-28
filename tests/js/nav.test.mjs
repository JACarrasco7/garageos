import test from 'node:test'
import assert from 'node:assert/strict'
import { isActivePath } from '../../resources/js/lib/nav.ts'

test('isActivePath marca la sección exacta y sus subpáginas', () => {
  assert.equal(isActivePath('/guias', '/guias'), true)
  assert.equal(isActivePath('/ayuda', '/ayuda'), true)
  assert.equal(isActivePath('/quotes/12?page=2', '/quotes'), true)
  assert.equal(isActivePath('/guias/mi-guia', '/guias'), true)
})

test('isActivePath no confunde secciones que empiezan igual ni la portada', () => {
  assert.equal(isActivePath('/guias-otra', '/guias'), false)
  assert.equal(isActivePath('/quotes', '/guias'), false)
  assert.equal(isActivePath('/dashboard', '/'), false)
  assert.equal(isActivePath('/?utm=1', '/'), true)
})
