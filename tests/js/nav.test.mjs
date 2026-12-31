import test from 'node:test'
import assert from 'node:assert/strict'
import { isActivePath } from '../../resources/js/lib/nav.ts'
import { filterNavItems, menuConfig } from '../../resources/js/lib/menu.ts'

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

test('filterNavItems quita las secciones aparcadas y mantiene Talleres y Guias', () => {
  const items = [
    { route: 'dashboard' },
    { route: 'marketplace.index' },
    { route: 'imports.index' },
    { route: 'providers.index' },
    { route: 'workshops.public' },
    { route: 'guides.index' },
  ]

  assert.deepEqual(
    filterNavItems(items, menuConfig).map((item) => item.route),
    ['dashboard', 'workshops.public', 'guides.index'],
  )
})

test('filterNavItems enciende cada seccion solo con su opcion', () => {
  const items = [
    { route: 'marketplace.index' },
    { route: 'providers.index' },
    { route: 'vehicle-import.requests.index' },
  ]

  assert.deepEqual(
    filterNavItems(items, { marketEnabled: true, importEnabled: false, providersEnabled: false }).map((item) => item.route),
    ['marketplace.index'],
  )
})
