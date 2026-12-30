# GarageOS Design System

> Última actualización: 2026-12-30
> Fuente de verdad: `resources/css/app.css`
> Stack: Vue 3.5 + Inertia 3 + Tailwind 4 (CSS-first) + shadcn-vue (reka-ui)

Sin glassmorphism, sin degradados y sin verde de marca: las superficies son
lisas (`--card` sobre `--background`) con un borde fino (`--border`).

## 1. Color

Todos los colores se usan mediante tokens semánticos de Tailwind
(`bg-card`, `text-foreground`, `text-muted-foreground`, `border-border`...),
nunca con clases de color fijas tipo `text-gray-800`.

### 1.1 Tema claro (`:root`)

| Token | Valor | Uso |
|-------|-------|-----|
| `--background` | `#F4F6FA` | Fondo de página |
| `--foreground` | `#132036` | Texto principal |
| `--card` / `--popover` | `#FFFFFF` | Superficies lisas |
| `--primary` | `#1F4FBF` | Azul de marca: CTA, enlaces, foco |
| `--primary-foreground` | `#FFFFFF` | Texto sobre primario |
| `--accent` | `#E8EEFB` | Fondo de hover/selección suave |
| `--secondary` / `--muted` | `#E9EDF5` | Fondos secundarios |
| `--muted-foreground` | `#4A5568` | Texto secundario |
| `--border` / `--input` | `#DCE2EC` / `#B9C3D4` | Bordes |
| `--ring` | `#1F4FBF` | Anillo de foco |
| `--destructive` / `--danger` | `#B91C1C` | Error, eliminar |
| `--success` | `#15803D` | Estado correcto |
| `--warning` | `#B45309` | Aviso |
| `--info` | `#1F4FBF` | Información |
| `--sidebar` | `#FFFFFF` | Sidebar |
| `--sidebar-accent` | `#E8EEFB` | Item activo del sidebar |
| `--plate` | `#003399` | Franja de matrícula |

### 1.2 Tema oscuro (`.dark`)

| Token | Valor |
|-------|-------|
| `--background` | `#0E131C` |
| `--foreground` | `#E8EDF5` |
| `--card` / `--popover` | `#171E2B` |
| `--primary` | `#86A8FF` |
| `--primary-foreground` | `#0B1220` |
| `--accent` | `#222C40` |
| `--secondary` | `#222C40` |
| `--muted` | `#1E2737` |
| `--muted-foreground` | `#A3AFC4` |
| `--border` / `--input` | `#2A3447` / `#475571` |
| `--ring` | `#86A8FF` |
| `--destructive` / `--danger` | `#F87171` / `#EF4444` |
| `--success` / `--warning` | `#4ADE80` / `#FBBF24` |
| `--sidebar` | `#121824` |
| `--sidebar-accent` | `#222C40` |

`--heritage-*` se conservan como alias de la paleta (hoy `--heritage-green`
es el mismo azul `#1F4FBF`); no implican verde ni cristal.

### 1.3 Gráficas

`--chart-1` a `--chart-5`: azul (`#1F4FBF`), cian (`#0E7490`),
ámbar (`#B45309`), violeta (`#6D28D9`) y rojo (`#B91C1C`) en claro;
equivalentes aclarados en oscuro.

## 2. Tipografía

| Token | Fuente | Uso |
|-------|--------|-----|
| `--font-sans` | `Inter` | Texto general |
| `--font-display` / `--font-heading` | `Barlow` (600/700) | Títulos `h1`, `h2`, `h3` |
| `--font-mono` | `JetBrains Mono` | Datos técnicos |

Utilidades propias:

- `.eyebrow`: etiqueta micro en mayúsculas (10px, `letter-spacing: 0.08em`).
- `.data-mono`: monoespaciada con `tabular-nums` para VIN, km, precios.

## 3. Espaciado, radios y movimiento

- Escala base 4 px en tokens `--space-1` (4px) a `--space-12` (96px).
- Radios: `--radius: 0.625rem` con `radius-sm/md/lg/xl` derivados.
- Movimiento: `--duration-fast` 150ms, `--duration-normal` 280ms,
  `--duration-slow` 480ms y curvas `--ease-out-expo`,
  `--ease-in-out-quart`, `--ease-out-back`.
- Se respeta `prefers-reduced-motion` (animaciones y transiciones a ~0).

## 4. Superficies y componentes

- `.panel`: superficie lisa (`background: var(--card)`, borde
  `1px solid var(--border)`, radio `0.75rem`). Es el patrón de paneles y
  tarjetas; no hay clases `.glass-*` en el CSS actual.
- Componentes shadcn-vue en `@/Components/ui/` (button, card, input, label,
  textarea, select, badge, avatar, dropdown-menu, dialog, table, progress,
  skeleton, alert, separator, tabs, tooltip). No se editan a mano: se añaden
  con `npx shadcn-vue@latest add <nombre> --yes`.
- Iconos: `lucide-vue-next`.
- Utilidad `cn()` de `@/lib/utils` para combinar clases.
- Botón que navega: `<Button as-child><Link ...>...</Link></Button>`.
- `accent-color` de checkboxes y radios usa `--primary`; el scrollbar y los
  controles nativos siguen `color-scheme` claro/oscuro.
- Breakpoint oscuro por clase: `@custom-variant dark (&:is(.dark *))`.

## 5. Reglas

1. Usa tokens semánticos (`bg-card`, `text-foreground`, `text-muted-foreground`,
   `border-border`), no colores fijos.
2. Fondos lisos: nada de `backdrop-blur`, cristal ni degradados decorativos.
3. El azul de marca es `--primary` (`#1F4FBF` en claro, `#86A8FF` en oscuro).
4. Respeta la escala de espaciado de 4 px.
5. `docs/GLASS_SYSTEM_GUIDE.md` está obsoleto; no seguirlo.