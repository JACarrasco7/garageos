# Arquitectura CSS — GarageOS

> Fecha: 2026-07-08
> Archivo: `resources/css/app.css` (723 líneas)
> Stack: Tailwind CSS 4 + Custom Layers + CSS Variables
> Diseño: Heritage Motorsport (Glassmorphism corporativo)

---

## 1 · Estructura General

### 1.1 Organización por Capas (Tailwind CSS v4)

```css
@import "tailwindcss";           /* Base Tailwind */
@custom-variant dark (&:is(.dark *));  /* Variante personalizada */
@theme { ... }                   /* Tokens globales */
@theme inline { ... }            /* Variables CSS para componentes */
@layer base { ... }              /* Reset y estilos base */
@layer utilities { ... }         /* Clases de utilidad custom */
/* Keyframes y @media queries al final */
```

### 1.2 Fuentes del Sistema

```css
--font-sans: 'Inter', ui-sans, system-ui, sans-serif;
--font-mono: 'JetBrains Mono', ui-monospace, 'Cascadia Code', monospace;
--font-display: 'Inter', ui-sans, system-ui, sans-serif;
```

---

## 2 · Tokens CSS (`:root`)

### 2.1 Escala de Espaciado (Base 4 px)

```css
--space-1: 4px;
--space-2: 8px;
--space-3: 12px;
--space-4: 16px;
--space-5: 24px;
--space-6: 32px;
--space-8: 48px;
--space-10: 64px;
--space-12: 96px;
```

### 2.2 Escala de Radio (Bordes)

```css
--radius: 0.625rem;           /* Base: 10px */
--radius-xs: 6px;
--radius-sm: 10px;
--radius-md: 14px;
--radius-lg: 20px;
--radius-xl: 28px;
--radius-2xl: 36px;
```

### 2.3 Motion Tokens (Animaciones)

```css
--ease-out-expo: cubic-bezier(0.16, 1, 0.3, 1);
--ease-in-out-quart: cubic-bezier(0.76, 0, 0.24, 1);
--ease-out-back: cubic-bezier(0.34, 1.56, 0.64, 1);
--duration-fast: 150ms;
--duration-normal: 280ms;
--duration-slow: 480ms;
```

---

## 3 · Paleta Heritage Motorsport

### 3.1 Light Mode (`:root`)

| Categoría | Variable | HEX | Uso |
|-----------|----------|-----|-----|
| **Neutrals** | `--background` | `#FAFAF9` | Fondo general (off-white cálido) |
| | `--foreground` | `#18181B` | Texto principal (Zinc 900) |
| | `--card` | `#FFFFFF` | Tarjetas (blanco puro) |
| | `--muted` | `#F4F4F5` | Fondo secundario |
| | `--muted-foreground` | `#52525B` | Texto secundario |
| | `--border` | `#E4E4E7` | Bordes sutiles |
| **Identidad** | `--primary` | `#0A3A2F` | Verde Nürburgring |
| | `--accent` | `#FF8000` | Papaya Orange |
| | `--destructive` | `#CC0000` | Rojo Ferrari |
| **Semantic** | `--success` | `#16A34A` | Estados éxito |
| | `--warning` | `#FBBF24` | Estados warning |
| | `--info` | `#0053A0` | Azul Alpine |
| | `--danger` | `#CC0000` | Estados danger |
| **Heritage** | `--heritage-green` | `#0A3A2F` | Verde base |
| | `--heritage-green-light` | `#14532D` | Variante clara |
| | `--heritage-silver` | `#CBD5E1` | Plata McLaren |
| | `--heritage-papaya` | `#FF8000` | Naranja McLaren |
| | `--heritage-red` | `#CC0000` | Rojo Ferrari |
| | `--heritage-navy` | `#1E3A8A` | Azul marino |
| | `--heritage-bronze` | `#92400E` | Bronce vintage |
| **Sidebar** | `--sidebar` | `#FFFFFF` | Fondo sidebar |
| | `--sidebar-accent` | `#ECFDF5` | Mint 50 |
| | `--sidebar-ring` | `#059669` | Ring focus |

### 3.2 Dark Mode (`.dark`)

| Categoría | Variable | Valor | Uso |
|-----------|----------|-------|-----|
| **Neutrals** | `--background` | `#0A0F1A` | Carbon fiber oscuro |
| | `--foreground` | `#F8FAFC` | Texto principal |
| | `--card` | `rgba(15,23,42,0.6)` | Tarjetas translúcidas |
| | `--muted` | `#1E293B` | Fondo secundario |
| | `--muted-foreground` | `#94A3B8` | Texto secundario |
| | `--border` | `#1E293B` | Bordes sutiles |
| **Identidad** | `--primary` | `#22C55E` | Emerald brillante |
| | `--accent` | `#FF9233` | Papaya cálido |
| | `--destructive` | `#F87171` | Rojo suave |
| **Heritage (dark)** | `--heritage-green` | `#22C55E` | Verde brillante |
| | `--heritage-green-light` | `#4ADE80` | Variante clara |
| | `--heritage-silver` | `#D4D4D8` | Plata clara |
| | `--heritage-red` | `#F87171` | Rojo claro |
| | `--heritage-navy` | `#3B82F6` | Azul brillante |
| | `--heritage-bronze` | `#D4A574` | Bronce cálido |
| **Sidebar** | `--sidebar` | `#020617` | Fondo sidebar oscuro |
| | `--sidebar-accent` | `#0F172A` | Fondo activo |
| | `--sidebar-ring` | `#22C55E` | Ring focus verde |

---

## 4 · Glassmorphism System

### 4.1 Receta Heritage (Aplicada en commit cf1f6c5)

| Clase | Light Mode | Dark Mode | Uso |
|-------|-----------|-----------|-----|
| `.glass-panel` | `rgba(255,255,255,0.65)`<br>`blur(12px)`<br>`border: rgba(255,255,255,0.7)` | `rgba(15,23,42,0.45)`<br>`blur(16px)`<br>`border: rgba(255,255,255,0.08)` | Sidebar general |
| `.glass-header` | `rgba(255,255,255,0.6)`<br>`blur(16px)`<br>`border-b` sutil | `rgba(15,23,42,0.4)`<br>`blur(16px)`<br>`border-b` sutil | Header con separador inferior |
| `.glass-content` | `rgba(255,255,255,0.5)`<br>`blur(20px)`<br>`saturate(140%)` | `rgba(15,23,42,0.3)`<br>`blur(20px)`<br>`saturate(140%)` | Main content (más translúcido) |
| `.glass-highlight` | `rgba(10,58,47,0.12)`<br>`border: rgba(10,58,47,0.22)` | `rgba(10,58,47,0.18)`<br>`border: rgba(10,58,47,0.28)` | Item activo sidebar |
| `.glass-card` | `rgba(255,255,255,0.5)`<br>`blur(24px)` | `rgba(30,41,59,0.3)`<br>`blur(24px)` | Tarjetas individuales |

### 4.2 Clases Legacy (Mantenidas)

| Clase | Descripción |
|-------|-------------|
| `.glass` | Base: `bg-card/50 backdrop-blur-xl` |
| `.glass-strong` | Más sólido: `bg-card/80` |
| `.glass-strong-solid` | Sólido completo |
| `.glass-minimal` | Minimal blur md |

### 4.3 Clases Advanced (Liquid Glass)

| Clase | Dark Mode | Light Mode | Notas |
|-------|-----------|-----------|-------|
| `.glass-liquid` | `rgba(255,255,255,0.12)`<br>`blur(32px)` | Hero banners |
| `.glass-button` | `rgba(255,255,255,0.15)`<br>`blur(20px)` | Botones de cristal |
| `.glass-kpi` | `rgba(255,255,255,0.1)`<br>`blur(24px)` | Stats cards |
| `.glass-panel-adv` | `rgba(255,255,255,0.12)`<br>`blur(32px)`<br>`border-radius: 32px` | Paneles premium |
| `.glass-item-adv` | `rgba(255,255,255,0.08)`<br>`blur(16px)` | Items de lista |
| `.glass-icon` | `rgba(var(--primary),0.25)`<br>`blur(12px)` | Iconos con tinte |
| `.glass-badge` | `rgba(255,255,255,0.2)`<br>`blur(10px)` | Badges |
| `.glass-alert` | `rgba(245,158,11,0.12)`<br>`blur(16px)` | Alertas warning |
| `.glass-tab` | `rgba(255,255,255,0.12)`<br>`blur(12px)` | Tabs navegación |
| `.glass-badge-outline` | `rgba(255,255,255,0.15)`<br>`blur(8px)` | Badges outline |

---

## 5 · Sombras y Profundidad

### 5.1 Enhanced Floating Shadows

| Clase | Dark Mode | Light Mode | Uso |
|-------|-----------|-----------|-----|
| `.shadow-float-dark` | 4 capas<br>`0 20px 25px -5px rgba(0,0,0,0.5)` | 4 capas<br>`0 20px 25px -5px rgba(0,0,0,0.1)` | Cards estándar |
| `.shadow-float-dark-lg` | 4 capas<br>`0 40px 50px -10px rgba(0,0,0,0.6)` | 4 capas<br>`0 40px 50px -10px rgba(0,0,0,0.15)` | Cards destacados |
| `.shadow-float-light` | No aplica | 4 capas ligeras | Light mode solo |
| `.shadow-float-light-lg` | No aplica | 4 capas pesadas | Light mode solo |

### 5.2 Inner Shadows

| Clase | Efecto |
|-------|--------|
| `.shadow-inner-depth` | `inset 0 2px 4px rgba(0,0,0,0.06)` | Depth effect |
| `.shadow-inner-depth-light` | `inset 0 2px 4px rgba(255,255,255,0.3)` | Light mode |

### 5.3 Glow Shadows

| Clase | Efecto |
|-------|--------|
| `.shadow-glow-primary` | `0 0 30px -5px oklch(0.55 0.22 264 / 0.4)` | Glow verde Nürburgring |
| `.shadow-glow-accent` | `0 0 30px -5px oklch(0.65 0.20 145 / 0.4)` | Glow papaya McLaren |

---

## 6 · Animaciones

### 6.1 Keyframes Definidos

```css
@keyframes slideUp           /* Fade up from 12px */
@keyframes fadeIn            /* Opacity 0 → 1 */
@keyframes scaleIn           /* Scale 0.96 → 1 */
@keyframes shimmer           /* Shimmer effect linear */
@keyframes gradientShift     /* 4-color gradient shift 15s */
@keyframes shine             /* Shine sweep effect */
@keyframes skeleton          /* Skeleton loading */
@keyframes float             /* Float up/down 10px */
@keyframes pulse             /* Opacity 1 → 0.7 → 1 */
```

### 6.2 Clases Animadas

| Clase | Animación | Duración | Uso |
|-------|-----------|----------|-----|
| `.badge-pulse` | Pulse | 2s | Badges de alerta |
| `.badge-shine` | Shine sweep | 2s | Badges destacados |
| `.bg-animated-gradient` | Gradient shift | 15s | Backgrounds animados |
| `.bg-animated-gradient-subtle` | Gradient shift | 20s | Backgrounds sutiles |
| `.shimmer` | Shimmer linear | 2s | Skeleton loading |

### 6.3 Transition Utilities

| Clase | Transición | Duración | Easing |
|-------|-----------|----------|--------|
| `.card-hover` | Scale + translate | 500ms | `ease-out` |
| `.card-hover-glow` | Scale + translate + glow | 500ms | `ease-out` |
| `.interactive-item` | Scale hover/active | 300ms | `ease-out` |
| `.interactive-item-glow` | Scale + glow | 300ms | `ease-out` |
| `.nav-item-hover` | Scale + gradient sweep | 300ms | `ease-out` |
| `.ripple` | Ripple click effect | 500ms + 1s | - |

---

## 7 · Utility Classes

### 7.1 Gradient Utilities

| Clase | Efecto |
|-------|--------|
| `.gradient-primary` | `bg-gradient-to-r from-primary to-primary/80` |
| `.gradient-accent` | `bg-gradient-to-r from-accent to-accent/80` |
| `.gradient-destructive` | `bg-gradient-to-r from-destructive to-destructive/80` |
| `.gradient-mesh` | 3-color radial gradient mesh |
| `.text-gradient` | Text clip con gradiente primary → accent |

### 7.2 Custom Utilities Base

```css
.eyebrow {
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--muted-foreground);
}

.data-mono {
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  letter-spacing: -0.01em;
}
```

### 7.3 Backgrounds Animados

| Clase | Efecto |
|-------|--------|
| `.bg-professional-glass` | 4 radial gradients fixed + solid color |

---

## 8 · Base Layer (`@layer base`)

### 8.1 Reset Global

```css
* {
  @apply border-border outline-ring/50;
}
```

### 8.2 Body Styles

| Modo | Background | Background Image |
|------|-----------|------------------|
| **Light** | `#FAFAF9` | `radial-gradient(top-left, rgba(10,58,47,0.03) → transparent 50%)` |
| **Dark** | `#0A0F1A` | 2 radial gradients (emerald + amber) |

### 8.3 Custom Scrollbar (Space UI Style)

```css
width: 8px;
track: transparent;
thumb: color-mix(var(--muted-foreground), transparent 60%)
thumb hover: transparent 30%
```

---

## 9 · Accessibility

### 9.1 Reduced Motion Media Query

```css
@media (prefers-reduced-motion: reduce) {
  * { animation-duration: 0.01ms !important; }
  .badge-pulse, .badge-shine, .bg-animated-gradient, .bg-animated-gradient-subtle { animation: none !important; }
}
```

---

## 10 · Componentes que Usan Clases Custom

### 10.1 Layout

| Componente | Clases Glass Usadas |
|------------|-------------------|
| `WebLayout.vue` | `.glass-panel` + `border-r` |
| `WebHeader.vue` | `.glass-header` (nuevo en cf1f6c5) |
| `WebMainContent.vue` | `.glass-content` (más translúcido tras cf1f6c5) |
| `AppSidebar.vue` | `.glass-panel` + `.glass-highlight` (item activo) |

### 10.2 Dashboard

| Componente | Clases Usadas |
|------------|--------------|
| `Dashboard.vue` | `.glass-panel`, `.glass-content`, gradiente hero |
| `StatCard.vue` | `bg-white/[0.04] backdrop-blur-md` (post-refactor) |

---

## 11 · Cambios Recientes (Últimos Commits)

### Commit `cf1f6c5` — "complete glassmorphism overhaul Heritage Motorsport"

**Cambios aplicados:**

| Archivo | Cambio |
|---------|--------|
| `app.css` | Eliminado `@media (prefers-reduced-transparency: reduce)` que aplana todo a `var(--card)` sólido |
| `app.css` | `.glass-content` baja a 30% dark / 50% light (más translúcido que sidebar) |
| `app.css` | Nueva `.glass-header` con `border-bottom` distintivo |
| `app.css` | `.glass-highlight` sube a 18% verde + borde 28% (item activo visible) |
| `WebLayout.vue` | Sidebar: `border-r border-white/10` separador sutil |
| `WebHeader.vue` | Usa `.glass-header` (en lugar de `.glass-panel`) |
| `AppSidebar.vue` | Item activo con `border-l-2 border-primary rounded-l-lg` |
| `AppSidebar.vue` | Footer limpio sin gradiente feo `from-muted/30 to-transparent` |

### Commit `eb111f3` — "implement Heritage Motorsport glassmorphism v2"

**Cambios aplicados:**

| Archivo | Cambio |
|---------|--------|
| `app.css` | Fondo light → `#FAFAF9` + gradiente radial sutil verde |
| `app.css` | `.glass-panel` recalibrado con valores RGBA exactos (light 0.65, dark 0.45) |
| `Dashboard.vue` | Hero banner 100% cristal con gradiente `from-white/[0.07]` |
| `StatCard.vue` | Iconos en círculos de cristal con tintes (eliminado neumorfismo) |
| `Dashboard.vue` | Texto "Hola, conductor" uniforme (sin "conductor" en naranja) |

---

## 12 · Problemas Conocidos

### 12.1 Resueltos

- ✅ `prefers-reduced-transparency: reduce` eliminado — ya no aplana los paneles
- ✅ Sidebar/Header/Main monocromáticos — ahora con `.glass-header` y opacidades distintas
- ✅ Item activo invisible — `.glass-highlight` reforzado con borde lateral

### 12.2 Pendientes

- ⚠️ `.light .glass-panel` y `.light .glass-surface` usan `background: rgba(10,58,47,0.08)` (tinte verde muy sutil) —¿debería ser blanco translúcido?
- ⚠️ Varias clases `.glass-*` no tienen variante light explícita (solo se definen para dark mode)
- ⚠️ Algunos `oklch(0.55 0.22 264)` en gradientes mezclados no corresponden a la paleta Heritage
- ⚠️ El CSS no está organizado en secciones claras (todo en `@layer utilities`)

---

## 13 · Recomendaciones de Mantenimiento

### 13.1 Reglas de Oro

1. **Usar variables CSS, no hardcodes**
2. **Clases Tailwind优先, custom utilities solo para glassmorphism**
3. **Opacidades arbitrarias de Tailwind**: `bg-white/[0.04]` es válido
4. **Espaciado múltiplos de 4px**
5. **Bordes ultra finos semitransparentes**: `border-white/10`

### 13.2 Patrones Anti

- ❌ Neumorfismo (sombras dobles, inset highlights)
- ❌ Bordes gruesos sólidos
- ❌ Valores hardcoded de color (usar `var(--primary)`)
- ❌ `text-gray-*` (usar colores semánticos)
- ❌ Inline styles

### 13.3 Verificación

1. `npm run build` (manual del usuario)
2. `vendor/bin/pint --test` (PHP lint)
3. `php artisan test --parallel` (tests)
4. Inspección visual light/dark mode
5. Responsive en móvil/tablet/desktop

---

## 14 · Referencias

- [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) — Sistema de diseño oficial
- [design-system.md](design-system.md) — Memoria repo del diseño
- [memories/session/plan.md](memories/session/plan.md) — Plan de corrección implementado

---

**Última actualización:** 2026-07-08 (tras commits `eb111f3` y `cf1f6c5`)
