# GarageOS

PHP 8.4 + Laravel 13 + Inertia 3 + Vue 3.5 + shadcn-vue (reka-ui) + Tailwind 4. Módulos: Vehicle, Maintenance, Alerts, Documents, Identity, Marketplace.

Antes de planificar o programar: sigue `docs/BASE_PROYECTOS.md` y `.ai/rules/calidad-codigo.md`.

## Convenciones
- FormRequests para validación (no inline)
- Eager loading obligatorio
- Tests: happy path + validación + edge cases
- Código sin comentarios obvios

## Anti-bucle — REGLAS ESTRICTAS
Estas reglas son OBLIGATORIAS. Ignorarlas causa bucles.

1. **Nunca leer el mismo archivo dos veces en un turno.** Si ya lo leíste y necesitas releer, PRIMERO pregunta al usuario.
2. **Máximo 2 ediciones al mismo archivo.** Si en 2 intentos no lo arreglaste → PARA y di "Bucle — ¿qué hago exactamente?"
3. **Si detectas que estás repitiendo una acción** (mismo `git checkout`, mismo `read_file`, mismo edit que ya hiciste) → DETENTE al instante. Di "Bucle detectado — resumo: [1 línea]".
4. **Prohibido auto-corregir en cadena.** Si haces un edit y el error persiste, no re-intentes sin preguntar antes.
5. **Usa `/compact` si ves >3 turnos sin progreso real.**

## Frontend
- **shadcn-vue** componentes en `@/Components/ui/` — NO editar directamente, usar CLI
- **Tailwind 4** CSS-first config — NO tailwind.config.js
- Colores semánticos: `text-foreground`, `bg-card`, `text-muted-foreground`, etc. — NUNCA `text-gray-800`
- Iconos: `lucide-vue-next`
- `cn()` de `@/lib/utils` para merge de clases
- Botones como Link: `<Button as-child><Link ...>...</Link></Button>`
- Añadir componentes: `npx shadcn-vue@latest add [name] --yes`

## Mapeo legacy → shadcn-vue
| Legacy | shadcn-vue |
|---|---|
| PrimaryButton | Button (default) |
| DangerButton | Button (destructive) |
| SecondaryButton | Button (secondary) |
| Card (custom) | Card + CardHeader + CardContent |
| Modal | Dialog + DialogContent |
| TextInput | Input |
| Badge (custom) | Badge |
| Dropdown | DropdownMenu |
| Table (custom) | Table + subcomponentes |

## Tokens
- `#file:` en vez de pegar contenido
- `/compact` tras 30 mensajes
- `codebase-memory-mcp` para exploración estructural
