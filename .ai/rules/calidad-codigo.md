# Calidad de código (obligatorio en cada encargo del bus)

- Antes de escribir, busca si ya existe y reúsalo o amplíalo. Sigue la estructura de los ficheros vecinos.
- Arregla la causa en el punto común, no el síntoma en cada pantalla.
- Lógica de negocio fuera de controladores y vistas. Sin números ni textos mágicos.
- Sin abstracciones ni opciones que nadie ha pedido.
- Valida toda entrada en servidor y comprueba permisos. Sin consultas N+1; pagina los listados.
- Llamadas externas e IA con timeout, error claro y tope de coste. Nunca digas «éxito» si no se guardó nada.
- Cada fallo arreglado lleva un test que antes habría fallado, con casos negativos.
- Revisa tu propio `git diff` antes de terminar: fuera depuración, código muerto y cambios ajenos.
