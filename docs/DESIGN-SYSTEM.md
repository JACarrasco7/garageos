# GarageOS Design System

> ⚠️ **Nota (30/12/2026):** `docs/archivo/GLASS_SYSTEM_GUIDE.md` está anticuado. El
> sistema de cristal (glassmorphism) y la paleta verde ya no se usan: el CSS
> actual tiene fondos lisos, azul de marca `#1F4FBF` y tokens semánticos.

> Versión: Heritage Motorspace UI
> Última actualización: 2026-07-08
> Stack: Vue 3.5 + Inertia 2 + Tailwind 4 + shadcn-vue

---

## 1. Filosofía de Diseño

**Heritage Motorspace UI** combina tres estéticas:
- **Glassmorphism**: Profundidad con `backdrop-blur-xl`
- **Minimalismo Space**: Aire, espaciado base 4px, tipografía imponente
- **Motorsport Heritage**: Paleta inspirada en competición FIA

Tono emocional: Entrar al paddock de Nürburgring a las 6am — ordenado, profesional, con historia.

---

## 2. Paleta de Colores Heritage Motorsport

### 2.1 Light Mode (`:root`)

| Token | HEX | Uso |
|-------|-----|-----|
| `--background` | `#FAFAF9` | Fondo general |
| `--foreground` | `#0F172A` | Texto principal |
| `--card` | `#FFFFFF` | Tarjetas |
| `--primary` | `#0A3A2F` | Nürburgring Green |
| `--accent` | `#FF8000` | Papaya Orange |
| `--destructive` | `#CC0000` | Ferrari Red |
| `--muted-foreground` | `#52525B` | Texto secundario |
| `--sidebar` | `rgba(255,255,255,0.65)` | Cristal sidebar |
| `--sidebar-accent` | `rgba(10,58,47,0.08)` | Item activo |

### 2.2 Dark Mode (`.dark`)

| Token | Valor | Uso |
|-------|-------|-----|
| `--background` | `#0A0F1A` | Carbon fiber |
| `--foreground` | `#F8FAFC` | Texto principal |
| `--card` | `rgba(15,23,42,0.6)` | Cristal cards |
| `--primary` | `#22C55E` | Emerald brillante |
| `--accent` | `#FF9233` | Papaya cálido |
| `--destructive` | `#F87171` | Rojo suave |
| `--muted-foreground` | `#94A3B8` | Texto secundario |
| `--sidebar` | `rgba(2,6,23,0.6)` | Cristal sidebar |
| `--sidebar-accent` | `rgba(34,197,94,0.1)` | Item activo |

### 2.3 Reglas de Uso

| Contexto | Color |
|----------|-------|
| Botón primario / CTA | `--primary` |
| Acción "Guardar" / "OK" | `--accent` (Papaya) |
| Error / Eliminar | `--destructive` |
| Estado "Activo" / "ITV pasada" | `--success: #22C55E` |
| Estado "Próximo service" | `--warning: #F59E0B` |
| Info / Ayuda | `--info: #0053A0` (Azul Alpine) |

---

## 3. Glassmorphism System

### 3.1 Fórmulas Exactas

| Componente | Clase CSS | Light | Dark | Notas |
|-----------|-----------|-------|------|-------|
| **Sidebar** | `.glass-panel-base` | `rgba(255,255,255,0.20)` | `rgba(15,23,42,0.25)` | Panel base, con borde |
| **Header** | `.glass-panel-base` | `rgba(255,255,255,0.20)` | `rgba(15,23,42,0.25)` | Panel base, con borde |
| **Main content** | `.glass-panel-base` | `rgba(255,255,255,0.20)` | `rgba(15,23,42,0.25)` | Panel base, con borde |
| **Cards internas** | `.glass-panel-card` | `rgba(255,255,255,0.12)` | `rgba(15,23,42,0.15)` | Cards, sin borde, w-full h-full |

**Detalles técnicos**:
- `blur(12px)` y `backdrop-filter` en todas las variantes
- `border: 1px solid rgba(255,255,255,0.22)` (light) / `0.08` (dark) solo en `.glass-panel-base`
- `border: none` en `.glass-panel-card` (sin borde)
- `transition: all 0.3s ease` en todas las variantes
- `.glass-panel` es alias de `.glass-panel-base` (compatibilidad)

### 3.2 Cuándo usar cada tipo

| Situación | Clase CSS |
|-----------|-----------|
| Paneles estructurales (sidebar, header, main) | `.glass-panel-base` |
| Cards de contenido interno | `.glass-panel-card` |
| Código legacy (mantener compatibilidad) | `.glass-panel` |

### 3.3 Bordes Iluminados (Luz Superior)

```
border-t border-l border-white/[0.12]
border-b-transparent border-r-transparent
```

Este patrón crea un efecto de luz que viene de arriba-izquierda.

### 3.4 Sombras (Depth)

| Nivel | Light | Dark |
|-------|-------|------|
| Standard | `shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]` | `shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]` |
| Glow CTA | `shadow-[0_8px_32px_0_rgba(10,58,47,0.15)]` | `shadow-[0_8px_32px_0_rgba(10,58,47,0.3)]` |
| Glow hover | `shadow-[0_8px_32px_0_rgba(10,58,47,0.2)]` | `shadow-[0_8px_32px_0_rgba(10,58,47,0.4)]` |

---

## 4. Tipografía

### 4.1 Stack

```
--font-sans: 'Inter', ui-sans, system-ui, sans-serif
--font-mono: 'JetBrains Mono', ui-monospace, 'Cascadia Code', monospace
```

### 4.2 Escala

| Token | Weight | Tamaño | Uso |
|-------|--------|--------|-----|
| `text-h1` | 700 | 36px | Hero Dashboard |
| `text-h2` | 700 | 28px | Título página |
| `text-h3` | 700 | 22px | Subsección / card title |
| `text-body` | 400 | 14px | Texto general |
| `text-small` | 500 | 12px | Labels, ayuda |

### 4.3 Reglas

- **Eyebrows**: `text-[10px] font-bold uppercase tracking-widest`
- **Datos técnicos** (VIN, KM, precio): `font-mono tabular-nums`
- **Títulos**: `tracking-tight` (letter-spacing negativo para efecto premium)

---

## 5. Espaciado (Escala 4px)

```
4 · 8 · 12 · 16 · 24 · 32 · 48 · 64 · 96
```

**Prohibido**: valores arbitrarios como `p-[13px]`

**Mínimos**:
- Cards: `p-6` (24px)
- Sections: `p-8` (32px)
- Gap grid: `gap-6` (24px)

---

## 6. Componentes Base

### 6.1 Layout

```vue
<!-- WebLayout.vue -->
<aside class="
  hidden md:flex h-full z-30 shrink-0 transition-all duration-500
  dark:bg-slate-950/60 backdrop-blur-2xl border-r dark:border-white/5
  bg-white/65 backdrop-blur-xl border-r border-white/80
  dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
  shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]
">
  <AppSidebar :collapsed="!sidebarOpen" />
</aside>

<main class="
  flex-1 overflow-y-auto p-6 md:p-8
  dark:bg-[#0f172a]/40 backdrop-blur-xl dark:border dark:border-white/[0.08]
  bg-white/65 backdrop-blur-xl border border-white/80
  dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
  shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]
">
  <slot />
</main>
```

### 6.2 Header

```vue
<!-- WebHeader.vue -->
<header class="
  flex items-center justify-between p-3 gap-4
  dark:bg-[#0f172a]/40 backdrop-blur-xl dark:border dark:border-white/[0.08]
  bg-white/65 backdrop-blur-xl border border-white/80
  dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
  shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]
">
  <!-- Search con glass-input -->
  <Input class="
    pl-9 bg-white/60 border-white/70 focus:bg-white/70
    dark:bg-white/5 dark:border-white/10 dark:focus:bg-white/10
  " />
</header>
```

### 6.3 Sidebar

```vue
<!-- AppSidebar.vue -->
<div class="
  dark:bg-slate-950/60 backdrop-blur-2xl border-r dark:border-white/5
  bg-white/65 backdrop-blur-xl border-r border-white/80
  dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
  shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]
">
  <!-- Logo -->
  <div class="
    flex h-9 w-9 items-center justify-center rounded-xl backdrop-blur-md
    bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20
    dark:bg-[#0A3A2F]/10 dark:text-[#22C55E] dark:border dark:border-[#0A3A2F]/20
  ">
    <Car class="h-4 w-4" />
  </div>

  <!-- Nav items -->
  <Link :class="isActive(item.route) ? '
    bg-[#0A3A2F]/10 text-[#0A3A2F] border-l-2 border-[#0A3A2F]
    dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]
  ' : 'text-muted-foreground hover:bg-white/5 dark:hover:bg-white/5'" />
</div>
```

### 6.4 Cards

```vue
<!-- Card glass-panel -->
<div class="
  rounded-2xl p-6
  dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
  bg-white/65 border-white/80 backdrop-blur-xl shadow-[0_8px_32px_0_rgba(15,23,42,0.03)]
  border-t border-l border-white/[0.12] border-b-transparent border-r-transparent
  hover:bg-white/70 dark:hover:bg-[#0f172a]/50
  transition-all duration-300
">
  <!-- Icon Heritage -->
  <div class="
    h-12 w-12 rounded-xl flex items-center justify-center backdrop-blur-md
    bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20
    dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]/20
  ">
    <Icon class="h-6 w-6" />
  </div>
</div>
```

### 6.5 Botones

```vue
<!-- Botón primario CTA -->
<Button class="
  bg-[#0A3A2F] text-white hover:bg-[#0A3A2F]/90
  border border-[#0A3A2F]/20 backdrop-blur-md
  shadow-[0_8px_32px_0_rgba(10,58,47,0.15)] hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.2)]
  dark:bg-[#0A3A2F] dark:hover:bg-[#0A3A2F]/90
  dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)] dark:hover:shadow-[0_8px_32px_0_rgba(10,58,47,0.4)]
  dark:border dark:border-[#0A3A2F]/20
  transition-all duration-300
">
  Acción
</Button>

<!-- Botón ghost -->
<Button variant="ghost" class="
  hover:bg-slate-100 text-slate-900
  dark:hover:bg-white/5 dark:text-foreground
">
  Acción secundaria
</Button>
```

### 6.6 Iconos Heritage

**PROHIBIDO**: neumorfismo, gradientes, sombras interiores

```vue
<!-- Icon Heritage -->
<div class="
  flex h-9 w-9 items-center justify-center rounded-xl backdrop-blur-md
  bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20
  dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border dark:border-[#0A3A2F]/20
">
  <Icon class="h-4 w-4" />
</div>

<!-- Icon Papaya (Para Suscripciones) -->
<div class="
  bg-[#FF8000]/10 text-[#FF8000] border border-[#FF8000]/20
  dark:bg-[#FF8000]/15 dark:text-[#FF9233] dark:border-[#FF9233]/20
">
  <Icon class="h-4 w-4" />
</div>
```

---

## 7. Estructura HTML de Componentes

### 7.1 Página (Plantilla)

```vue
<template>
  <WebLayout>
    <template #header>
      <div class="flex items-center gap-3">
        <div class="h-8 w-1 rounded-full bg-[#22C55E] shadow-[0_0_8px_rgba(34,197,94,0.6)]"></div>
        <h1 class="text-xl font-bold text-[#0F172A] dark:text-white tracking-tight">
          Título página
        </h1>
      </div>
    </template>

    <!-- Hero panel -->
    <div class="
      relative mb-8
      bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl
      border border-white/80 dark:border-white/[0.08]
      border-t border-l border-white/[0.12] border-b-transparent border-r-transparent
      shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
      rounded-2xl p-8
    ">
      <!-- Contenido -->
    </div>

    <!-- Grid de cards -->
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div class="
        rounded-2xl p-6
        bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl
        border border-white/80 dark:border-white/[0.08]
        border-t border-l border-white/[0.12] border-b-transparent border-r-transparent
        shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
      ">
        <!-- Contenido -->
      </div>
    </div>
  </WebLayout>
</template>
```

### 7.2 Welcome Page

```vue
<template>
  <div class="min-h-screen bg-gradient-to-b from-white to-slate-50 dark:from-slate-950 dark:to-slate-950/95">
    <div class="container mx-auto px-4 py-12 max-w-7xl">

      <!-- Logo -->
      <Link :href="route('dashboard')" class="flex items-center gap-3 mb-16">
        <div class="
          flex h-12 w-12 items-center justify-center rounded-xl backdrop-blur-md
          bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20
          dark:bg-[#0A3A2F]/10 dark:text-[#0A3A2F] dark:border dark:border-[#0A3A2F]/20
        ">
          <Car class="h-7 w-7" />
        </div>
        <div>
          <h1 class="text-2xl font-bold text-[#0F172A] dark:text-white">GarageOS</h1>
          <p class="text-sm text-[#64748B] dark:text-muted-foreground">Gestión inteligente</p>
        </div>
      </Link>

      <!-- Hero -->
      <div class="text-center mb-20">
        <h2 class="
          text-5xl md:text-7xl font-bold text-[#0F172A] dark:text-white mb-6 tracking-tight
        ">
          Gestión inteligente de tu
          <span class="block text-[#0A3A2F] dark:text-[#22C55E]">vehículo</span>
        </h2>
      </div>

      <!-- Features grid -->
      <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="
          rounded-2xl p-6
          bg-white/65 dark:bg-[#0f172a]/40 backdrop-blur-xl
          border border-white/80 dark:border-white/[0.08]
          border-t border-l border-white/[0.12] border-b-transparent border-r-transparent
          shadow-[0_8px_32px_0_rgba(15,23,42,0.03)] dark:shadow-[0_8px_32px_0_rgba(0,0,0,0.35)]
        ">
          <!-- Icon + título + descripción -->
        </div>
      </div>
    </div>
  </div>
</template>
```

---

## 8. Cómo Aplicar Estilos

### 8.1 Checklist de Implementación

Para cada nuevo componente:

1. ✅ Usar variables CSS semánticas (`text-foreground`, NO `text-gray-800`)
2. ✅ Aplicar glassmorphism con fórmulas exactas
3. ✅ Usar escalas de espaciado 4px (`p-6`, NO `p-[13px]`)
4. ✅ Iconos envueltos en `bg-[#0A3A2F]/10 border-[#0A3A2F]/20`
5. ✅ Botones primarios con shadow glow
6. ✅ Transiciones suaves `duration-300`
7. ✅ Dark mode clases inline

### 8.2 Anti-Patterns (NUNCA)

❌ `text-gray-800`, `bg-gray-100` → Usar `text-foreground`, `bg-muted`
❌ `shadow-md`, `shadow-xl` → Usar `shadow-[0_8px_32px_0_rgba(...)]`
❌ `bg-gradient-to-br from-blue-500 to-blue-600` → Usar `bg-[#0A3A2F]` + tokens
❌ Neumorfismo en iconos → Usar `bg-[#0A3A2F]/10 border-[#0A3A2F]/20`
❌ Valores hardcoded → Usar variables CSS
❌ `p-[13px]`, `m-[7px]` → Usar `p-6`, `m-2`

---

## 9. Componentes shadcn-vue Instalados

```
✓ button
✓ card
✓ input
✓ label
✓ textarea
✓ select
✓ badge
✓ avatar
✓ dropdown-menu
✓ dialog
✓ table
✓ progress
✓ skeleton
✓ alert
✓ separator
✓ tabs
✓ toast (vue-sonner)
✓ tooltip
```

---

## 10. Referencia Rápida

| Elemento | Clase Heritage |
|----------|---------------|
| Background página | `bg-gradient-to-b from-white to-slate-50 dark:from-slate-950 dark:to-slate-950/95` |
| Sidebar desktop | `dark:bg-slate-950/60 backdrop-blur-2xl border-r dark:border-white/5`<br>`bg-white/65 backdrop-blur-xl border-r border-white/80` |
| Sidebar item activo | `bg-[#0A3A2F]/10 text-[#0A3A2F] border-l-2 border-[#0A3A2F]`<br>`dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border-[#22C55E]` |
| Header | `dark:bg-[#0f172a]/40 backdrop-blur-xl dark:border dark:border-white/[0.08]`<br>`bg-white/65 backdrop-blur-xl border border-white/80` |
| Main content | `dark:bg-[#0f172a]/40 backdrop-blur-xl dark:border dark:border-white/[0.08]`<br>`bg-white/65 backdrop-blur-xl border border-white/80` |
| Card glass | `dark:bg-[#0f172a]/40 dark:border-white/[0.08] dark:backdrop-blur-xl`<br>`bg-white/65 border-white/80 backdrop-blur-xl` |
| Bordes iluminados | `border-t border-l border-white/[0.12] border-b-transparent border-r-transparent` |
| Botón CTA | `bg-[#0A3A2F] shadow-[0_8px_32px_0_rgba(10,58,47,0.15)]`<br>`dark:bg-[#0A3A2F] dark:shadow-[0_8px_32px_0_rgba(10,58,47,0.3)]` |
| Icon Heritage | `bg-[#0A3A2F]/10 text-[#0A3A2F] border border-[#0A3A2F]/20`<br>`dark:bg-[#0A3A2F]/15 dark:text-[#22C55E] dark:border dark:border-[#0A3A2F]/20` |
| Icon Papaya | `bg-[#FF8000]/10 text-[#FF8000] border border-[#FF8000]/20`<br>`dark:bg-[#FF8000]/15 dark:text-[#FF9233] dark:border-[#FF9233]/20` |

---

**Estado**: ✅ Activo - Versión Heritage Motorspace UI implementada
**Build**: `npm run build` - sin errores
**Documentación**: Este archivo es la única fuente de verdad de diseño
