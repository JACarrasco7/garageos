> ⚠️ **ANTIGUO / OBSOLETO (30/12/2026).** Este documento describe el antiguo
> sistema de cristal (glassmorphism) y la paleta verde/naranja. Ya no se usa:
> el CSS actual tiene fondos lisos y azul de marca `#1F4FBF`. Consulta
> `docs/DESIGN-SYSTEM.md`, que es la fuente de verdad. Se conserva solo como
> histórico.

# Sistema Glass Heritage Motorsport

Guía para implementar el sistema de glassmorphism en otro proyecto.

## 1. CSS Base

```css
/* Panel base (header, sidebar, maincontent) - opacidad 0.20 */
.glass-panel-base {
  border-radius: 0.75rem;
  border: 1px solid rgba(255, 255, 255, 0.22);
  backdrop-filter: blur(12px);
  background: rgba(255, 255, 255, 0.20);  /* Light mode */
  box-shadow: 0 4px 30px rgba(0, 0, 0, 0.06);
}

.dark .glass-panel-base {
  background: rgba(15, 23, 42, 0.25);  /* Dark mode */
  border: 1px solid rgba(255, 255, 255, 0.08);
  box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
}

/* Cards internos - opacidad 0.12, sin borde */
.glass-panel-card {
  width: 100%;
  height: 100%;
  border-radius: 0.75rem;
  border: none;
  backdrop-filter: blur(12px);
  background: rgba(255, 255, 255, 0.12);  /* Light mode */
  box-shadow: none;
}

.dark .glass-panel-card {
  background: rgba(15, 23, 42, 0.15);  /* Dark mode */
  box-shadow: none;
}

/* Compatibilidad - alias */
.glass-panel {
  @apply glass-panel-base;
}
```

## 2. Uso en Vue

```vue
<!-- Panel base -->
<aside class="glass-panel-base">
  <Sidebar />
</aside>

<header class="glass-panel-base">
  ...
</header>

<main class="glass-panel-base">
  ...
</main>

<!-- Cards internas -->
<Card class="glass-panel-card">
  <CardContent>...</CardContent>
</Card>
```

## 3. Paleta Heritage Motorsport

```css
:root {
  --primary: #0A3A2F;    /* Nürburgring Green */
  --accent: #FF8000;     /* Papaya Orange */
  --destructive: #CC0000; /* Ferrari Red */
  --background: #FAFAF9;
  --foreground: #18181B;
}

.dark {
  --primary: #22C55E;    /* Emerald brillante */
  --accent: #FF9233;     /* Papaya cálido */
  --destructive: #F87171;
  --background: #020617;
  --foreground: #F8FAFC;
}
```

## 4. Background Ambiental (Opcional)

```vue
<div class="absolute inset-0 pointer-events-none rounded-3xl">
  <div class="absolute -top-20 -left-20 w-96 h-96 bg-lime-500/25 rounded-full blur-[120px]"></div>
  <div class="absolute top-10 -right-20 w-[500px] h-[500px] bg-yellow-500/15 rounded-full blur-[140px]"></div>
  <div class="absolute top-1/4 left-1/4 w-80 h-80 bg-white/30 rounded-full blur-[90px]"></div>
  <div class="absolute -bottom-20 left-1/3 w-96 h-96 bg-[#006633]/30 rounded-full blur-[120px]"></div>
</div>
```

## 5. Reglas de Uso

| Situación | Clase CSS |
|-----------|-----------|
| Paneles estructurales (sidebar, header, main) | `.glass-panel-base` |
| Cards de contenido interno | `.glass-panel-card` |
| Código legacy | `.glass-panel` |

## 6. Diferencia Clave

- **Paneles base**: 0.20 opacity (light) / 0.25 (dark) - visibles, con borde
- **Cards internos**: 0.12 opacity (light) / 0.15 (dark) - más transparentes, sin borde, w-full h-full

## 7. Requisitos

- Tailwind CSS 4
- Vue 3
- `@apply` directive soportada
