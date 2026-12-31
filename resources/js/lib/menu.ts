export interface MenuConfig {
  marketEnabled: boolean
  importEnabled: boolean
  providersEnabled: boolean
}

// Opciones apagadas por defecto en config/features.php: las rutas siguen existiendo y protegidas.
export const menuConfig: MenuConfig = {
  marketEnabled: false,
  importEnabled: false,
  providersEnabled: false,
}

const hiddenUntilContent = ['workshops.public', 'guides.index']

const hiddenRoutes = (config: MenuConfig): string[] => [
  ...hiddenUntilContent,
  ...(config.marketEnabled ? [] : ['marketplace.index', 'marketplace.my-listings', 'marketplace.create', 'marketplace.analyze']),
  ...(config.importEnabled ? [] : ['imports.index', 'imports.calculator.index', 'vehicle-import.requests.index', 'vehicle-import.offers.index']),
  ...(config.providersEnabled ? [] : ['providers.index', 'providers.create']),
]

export function filterNavItems<T extends { route: string }>(items: T[], config: MenuConfig): T[] {
  const hidden = hiddenRoutes(config)

  return items.filter((item) => !hidden.includes(item.route))
}
