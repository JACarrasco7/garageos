import test from 'node:test'
import assert from 'node:assert/strict'
import { menuConfig, filterNavItems } from '../../resources/js/lib/menu.ts'

test('por defecto no se enseña mercado, importar ni proveedores', () => {
  assert.equal(menuConfig.marketEnabled, false)
  assert.equal(menuConfig.importEnabled, false)
  assert.equal(menuConfig.providersEnabled, false)
})

test('filterNavItems quita las secciones aparcadas y deja el resto, con Talleres y Guias', () => {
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

test('filterNavItems enseña cada sección solo con su opción encendida', () => {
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
