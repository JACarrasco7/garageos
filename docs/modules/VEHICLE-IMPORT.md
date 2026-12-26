# Importar un coche

Lista de pasos, papeles y fechas para traer un coche de Alemania, y una calculadora de coste. Al terminar, el coche pasa al garaje con sus papeles.

Los demás `VEHICLE-IMPORT-*.md` son planes anteriores. Si algo no coincide, manda este.

## Qué hace

| Pantalla | Ruta | Para qué |
|---|---|---|
| Importaciones | `/imports` | Ver las tuyas y empezar una |
| Una importación | `/imports/{id}` | Marcar pasos, subir papeles, fechas, matrícula temporal y pasar el coche al garaje |
| Calculadora | `/imports/calculator` | Impuesto de matriculación más tus gastos |

- Los pasos son una guía: se pueden marcar en cualquier orden y ningún papel es obligatorio. Están en `Enums/ImportStep.php`.
- Los papeles se guardan en el disco privado y solo los abre el dueño. Entran en la copia de datos y se borran con la cuenta.
- `import:check-plates-expiry` (a diario) escribe cuando la matrícula temporal caduca en 7 días o mañana.

## Impuesto de matriculación

`Services/RegistrationTaxCalculator.php`, con el método de las órdenes anuales de precios medios:

1. Precio de las tablas del BOE, que copia el usuario. No se estima nunca.
2. × porcentaje del anexo IV según los años desde la primera matriculación.
3. ÷ (1 + IVA + tipo del impuesto), los que había el día de la primera matriculación. Da la base.
4. × tipo según el CO₂ y la comunidad.

Ejemplo (a 15/06/2026): 40.000 € de tablas, matriculado en marzo de 2020 (34 %), 170 g/km (9,75 %), IVA del 21 %. Valor 13.600 €, base 10.401,53 €, impuesto 1.014,15 €.

Cada enero, comprobar que siguen iguales el anexo IV y los tipos propios de las comunidades en el tramo de 200 g/km. El tramo de 160 a 199 usa el tipo estatal: falta comprobar qué comunidades tienen el suyo.

No cubre Canarias, Ceuta, Melilla, País Vasco ni Navarra, ni coches que cuentan como nuevos. En coches anteriores a 2008 es aproximado.

## Lo que sigue pero no se usa en ninguna pantalla

- Hitos de pago (`ImportPaymentController`).
- Lectura de anuncios de mobile.de (`MobileDeScraperService` y los comandos `scrape:*`).
- Solicitudes y ofertas entre usuarios (`/vehicle-import/*`): funciona, sin enlace en el menú.
