# Base para empezar cualquier proyecto

24 dic 2026 · @JJ Import Motors

## El orden, de un vistazo

Back, front, lógica y flujo son 4 piezas dentro de 12 etapas. Lo que más se olvida está al principio (problema y alcance) y al final (legal, pruebas, marketing y mantenimiento).

*Diagram: Siete etapas se cierran antes de programar, y el marketing avanza desde el principio (orden de trabajo · 12 etapas, 1 control)*

+ Siete etapas antes de programar, y marketing desde el principio
+ 1\. Idea · qué problema y de quién
+ 2\. Alcance · qué entra y qué no
+ 3\. Funcionamiento · roles, flujos y lógica
+ 4\. Diseño · pantallas y estilo
+ 5\. Datos · qué se guarda
+ 6\. Arquitectura · back, front y API
+ 7\. Seguridad, legal · acceso, datos y copias
+ Control: ¿planos cerrados? (highlighted) · si falta algo básico, se vuelve a su etapa antes de escribir código
+ 8\. Construcción · por fases
+ 9\. Pruebas · cálculos y personas
+ 10\. Publicación · salida y soporte
+ 12\. Medir y mejorar · lo aprendido vuelve a la etapa 1
+ 11\. Marketing
  + en paralelo a todo
  + cliente y mensaje
  + precio y marca
  + lista de espera
  + lanzamiento
  + casos y opiniones
+ 1\. Idea → 3. Funcionamiento
+ 3\. Funcionamiento → 6. Arquitectura
+ 6\. Arquitectura → Control: ¿planos cerrados?
+ Control: ¿planos cerrados? → 9. Pruebas
+ 9\. Pruebas → 12. Medir y mejorar

Se decide de arriba abajo. Una decisión de abajo puede obligar a retocar otra de arriba, y es mucho más barato hacerlo antes del control que con la obra empezada.

## Lista completa por etapas

Se recorre en orden. Cada punto se marca, o se anota «no aplica» y por qué. Un proyecto pequeño puede resolver una etapa en una línea, pero no saltársela.

### 1. Idea: el terreno

- [ ] **Problema:** qué duele hoy y a quién, en una frase
- [ ] **Usuarios:** quién lo usa, quién lo paga y quién decide
- [ ] **Entrevistas:** hablar con 3 a 5 personas reales antes de diseñar
- [ ] **Cómo lo resuelven ahora:** Excel, papel, otra app, y por qué lo cambiarían
- [ ] **Problema completo:** qué hacen antes y después de usar tu producto
- [ ] **Resultado esperado:** cómo sabrás que ha funcionado, con un número
- [ ] **Dinero:** cómo se gana o qué ahorra, y cuánto puedes gastar
- [ ] **Competencia:** qué existe ya y en qué te diferencias

### 2. Alcance: los límites de la obra

- [ ] **Primera versión:** lo mínimo que ya sirve a alguien
- [ ] **Fuera de alcance:** lo que no se hará ahora, por escrito
- [ ] **Prioridades:** imprescindible, importante y opcional
- [ ] **Límites:** fecha, presupuesto, personas y dependencias de terceros
- [ ] **Equipo:** quién hace cada cosa y quién tiene la última palabra
- [ ] **Riesgos:** lo que podría tumbar el proyecto, y cómo probarlo pronto
- [ ] **Condición de parada:** qué resultado haría abandonar o cambiar de rumbo

### 3. Funcionamiento: los planos

- [ ] **Vocabulario:** una lista con el nombre exacto de cada cosa, para que todos digan lo mismo
- [ ] **Roles y permisos:** qué puede ver y hacer cada tipo de usuario
- [ ] **Flujos:** cada tarea paso a paso, de principio a fin
- [ ] **Lógica o reglas de negocio:** cálculos, condiciones, límites y excepciones
- [ ] **Casos raros:** datos vacíos, errores, duplicados, sin conexión, cancelaciones
- [ ] **Avisos:** qué se notifica, a quién y por dónde
- [ ] **Panel interno:** qué necesitas tú para gestionar usuarios y resolver problemas

### 4. Diseño: cómo se ve

- [ ] **Lista de pantallas** y cómo se llega a cada una
- [ ] **Boceto** de las pantallas principales, probado con alguien antes de programar
- [ ] **Estilo:** colores, letra, logotipo y tono de los textos
- [ ] **Piezas comunes:** botones, tablas y formularios iguales en toda la app
- [ ] **Estados:** cargando, vacío, error y éxito
- [ ] **Primer uso:** qué ve alguien que entra por primera vez
- [ ] **Móvil y accesibilidad:** tamaños, contraste, teclado y lector de pantalla
- [ ] **Idiomas** y formatos de fecha, moneda y unidades

### 5. Datos: los cimientos

- [ ] **Qué se guarda** y cómo se relaciona
- [ ] **Historial:** qué cambios hay que poder consultar después
- [ ] **Datos de partida:** qué se importa y de dónde
- [ ] **Salida:** qué se puede exportar
- [ ] **Borrado y conservación:** cuánto tiempo se guarda cada cosa

### 6. Arquitectura: los pilares

- [ ] **Tecnología** de cada parte y motivo de la elección
- [ ] **Back:** servidor, base de datos, tareas automáticas y archivos
- [ ] **Front:** web, móvil o ambas, y si funciona sin conexión
- [ ] **API:** cómo se hablan el back y el front
- [ ] **Servicios externos:** pagos, correo, mapas, IA, con su coste y qué pasa si se caen
- [ ] **Calidad exigida:** velocidad, disponibilidad y número de usuarios, con cifras
- [ ] **Crecimiento:** qué se rompe primero si los usuarios se multiplican por 10
- [ ] **Coste mensual** estimado con pocos y con muchos usuarios
- [ ] **Entornos:** pruebas y producción separados
- [ ] **Código:** repositorio desde el primer día, ramas y normas de escritura

### 7. Seguridad y legal: los permisos de obra

- [ ] **Permisos por dato:** nadie abre ni borra algo de otro cambiando un número en la dirección
- [ ] **Acceso:** registro, contraseñas, sesiones y recuperación de cuenta
- [ ] **Claves y contraseñas** fuera del código y de los documentos
- [ ] **Librerías** de fuentes fiables y actualizadas
- [ ] **Registro de seguridad:** qué accesos y cambios quedan anotados, y quién recibe la alerta
- [ ] **Datos personales:** cuáles hay, para qué, consentimiento y derechos del usuario
- [ ] **Proveedores** con acceso a datos, con contrato
- [ ] **Textos legales:** privacidad, condiciones, cookies y contratos
- [ ] **Accesibilidad:** si la ley obliga en tu caso
- [ ] **Propiedad:** nombre, dominio, marca y licencias de imágenes, música y código
- [ ] **Copias de seguridad** y prueba de que se pueden recuperar

### 8. Construcción

- [ ] **Plan por fases,** cada una con algo que se pueda probar
- [ ] **Tareas** pequeñas, con su criterio de «terminado»
- [ ] **Orden:** datos, acceso, función principal, resto y detalles
- [ ] **Un solo camino:** si se cambia de tecnología, se cierra la versión anterior
- [ ] **Decisiones anotadas:** qué se eligió, cuándo y por qué
- [ ] **Deuda apuntada:** lo que se hizo rápido y habrá que rehacer
- [ ] **Revisión** del código antes de darlo por bueno

### 9. Pruebas: la inspección

- [ ] **Automáticas** para la lógica y los cálculos
- [ ] **Recorrido completo** de cada flujo, como lo haría un usuario
- [ ] **Permisos:** intentar entrar en datos de otro usuario
- [ ] **Fallos:** sin red, servicio externo caído y datos absurdos
- [ ] **Carga:** cuántos usuarios a la vez aguanta
- [ ] **Usuarios reales,** 2 o 3, antes de abrirlo a todos

### 10. Publicación: la entrega de llaves

- [ ] **Servidor, dominio y tiendas de apps** preparados
- [ ] **Salida gradual:** primero unos pocos usuarios, luego todos
- [ ] **Marcha atrás:** cómo volver a la versión anterior
- [ ] **Vigilancia:** errores, caídas y alertas que llegan a alguien
- [ ] **Soporte:** por dónde escriben los usuarios y quién responde
- [ ] **Documentación:** cómo se instala, cómo se usa y cómo se cambia
- [ ] **Fecha** con margen, evitando viernes y vísperas de festivo

### 11. Marketing y ventas: que alguien entre en la casa

Empieza en la etapa 1 y avanza en paralelo a la construcción. Si se deja para el final, se publica sin que nadie lo espere.

- [ ] **Cliente ideal:** quién es, dónde está y qué le haría decidirse
- [ ] **Mensaje:** qué dolor quitas y por qué tú, en una frase
- [ ] **Quién influye:** quien usa, quien decide y quien paga pueden ser distintos
- [ ] **Precio:** planes, prueba gratis y qué incluye cada uno
- [ ] **Marca:** nombre, logotipo, tono y perfiles en redes
- [ ] **Página de presentación** con una sola acción clara y lista de espera
- [ ] **Canales:** 1 o 2 al principio, donde ya está tu cliente
- [ ] **Contenido** para cada momento: conocer, comparar y comprar
- [ ] **Buscadores y tiendas:** títulos, descripciones, capturas y palabras clave
- [ ] **Primeros 10 clientes:** nombres concretos y cómo se les contacta
- [ ] **Prueba social:** casos y opiniones reales, con permiso
- [ ] **Plan de lanzamiento:** antes, el día y las 4 semanas siguientes
- [ ] **Mensajes de bienvenida** para que el usuario nuevo llegue a usarlo de verdad
- [ ] **Presupuesto** de captación y máximo que puedes pagar por cliente

### 12. Medir y mejorar: el mantenimiento

- [ ] **Medición preparada antes de publicar,** con permiso del usuario cuando haga falta
- [ ] **Uso:** cuántos entran, cuántos completan la tarea principal y cuántos vuelven
- [ ] **Negocio:** coste de conseguir un cliente, lo que deja y cuántos se van
- [ ] **Opiniones:** una forma fija de recogerlas y revisarlas
- [ ] **Revisión mensual** del resultado esperado de la etapa 1
- [ ] **Actualizaciones** de seguridad y prueba de las copias
- [ ] **Lista de mejoras** ordenada por valor y esfuerzo
- [ ] **Plan de cierre:** cómo se avisa y se devuelven los datos si un día se acaba

## Control antes de programar

Se empieza a escribir código cuando estas 9 respuestas están por escrito. Si falta una, esa es la siguiente tarea.

- [ ] Qué problema resuelve y para quién
- [ ] Qué entra en la primera versión y qué queda fuera
- [ ] Los flujos principales, paso a paso
- [ ] Las reglas y cálculos, con un ejemplo resuelto de cada uno
- [ ] La lista de pantallas y un boceto de las principales
- [ ] Qué datos se guardan y quién puede verlos
- [ ] La tecnología elegida y el motivo
- [ ] Las fases, con lo que se podrá probar al final de cada una
- [ ] Quiénes serán los primeros 10 clientes y cómo se les llega

Lo demás puede quedar anotado como pendiente, con la fase en la que hará falta.

## Quién hace qué

| Etapa | Decides tú | Hace Claude |
| --- | --- | --- |
| 1. Idea | Problema, usuarios y objetivo | Pregunta lo que falte y busca competencia |
| 2. Alcance | Qué entra, presupuesto y fecha | Propone una primera versión pequeña y señala riesgos |
| 3. Funcionamiento | Si los flujos y reglas son correctos | Los escribe, busca contradicciones y casos raros |
| 4. Diseño | Estilo y visto bueno a los bocetos | Dibuja pantallas y propone variantes |
| 5. Datos | Qué hay que conservar | Diseña las tablas y las relaciones |
| 6. Arquitectura | Visto bueno a tecnología y costes | Compara opciones y explica el motivo |
| 7. Seguridad y legal | Contratar la revisión profesional | Prepara la lista de datos y revisa los permisos |
| 8. Construcción | Prioridad de cada fase | Programa por fases y anota decisiones |
| 9. Pruebas | Probar como usuario y traer usuarios reales | Escribe y pasa las pruebas automáticas |
| 10. Publicación | Cuándo sale y a quién primero | Prepara la salida, la vigilancia y la documentación |
| 11. Marketing | Precio, tono, presupuesto y trato con clientes | Redacta mensajes, página, contenidos y plan de lanzamiento |
| 12. Medir y mejorar | Qué se mejora después | Resume los datos y ordena las mejoras |

## Ficha para copiar en cada proyecto

Es el resumen de una página. Va al principio de la documentación de cada proyecto y se actualiza cuando cambia algo.

| Campo | Respuesta |
| --- | --- |
| Nombre del proyecto |  |
| Problema, en una frase |  |
| Para quién y quién paga |  |
| Cómo sabré que funciona |  |
| Primera versión |  |
| Fuera de alcance |  |
| Tecnología: back, front y base de datos |  |
| Dónde está el código |  |
| Servicios externos y coste mensual |  |
| Datos personales que maneja |  |
| Mensaje, en una frase |  |
| Precio |  |
| Canal principal |  |
| Primeros clientes |  |
| Riesgo principal |  |
| Etapa actual |  |
| Siguiente paso |  |

## Fuentes

La lista junta la experiencia habitual en proyectos de software con estas guías, consultadas el 24 de diciembre de 2026:

- [Service Standard del Gobierno británico](https://www.gov.uk/service-manual/service-standard): usuarios, problema completo, accesibilidad y medición (etapas 1, 4 y 12)
- [arc42](https://arc42.org/overview): qué documentar de una arquitectura, con decisiones, riesgos y vocabulario (etapas 3, 6 y 8)
- [AWS Well-Architected](https://docs.aws.amazon.com/wellarchitected/latest/framework/definitions.html): fiabilidad, rendimiento y costes (etapa 6)
- [OWASP Top 10 de 2025](https://owasp.org/Top10/2025/0x00_2025-Introduction/): fallos de seguridad más importantes; el primero es el control de acceso (etapa 7)
- [AEPD, protección de datos desde el diseño](https://www.aepd.es/derechos-y-deberes/cumple-tus-deberes/medidas-de-cumplimiento/proteccion-de-datos-desde-el-diseno) y sus [directrices para apps de salud y actividad física](https://www.aepd.es/prensa-y-comunicacion/notas-de-prensa/la-aepd-publica-unas-directrices-orientadas-aplicaciones) (etapa 7)
- [Ley de accesibilidad en España](https://www.fieldfisher.com/es-es/locations/espana/actualidad/accesibilidad-obligatoria-claves-de-la-transposicion-accesibility-act): afecta a ciertos servicios desde el 28 de junio de 2025, con exención para microempresas de servicios (etapa 7)
- [Lista de lanzamiento de Google](https://sre.google/sre-book/launch-checklist/): capacidad, copias, vigilancia y salida gradual (etapas 9 y 10)
- [Guía de salida al mercado de HubSpot](https://blog.hubspot.com/sales/gtm-strategy): cliente, mensaje, canales, venta y métricas (etapas 11 y 12)
