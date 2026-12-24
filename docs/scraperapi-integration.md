# ScraperAPI Integration Documentation

## 🚀 ¿Qué es ScraperAPI?

ScraperAPI es un servicio que simplifica el web scraping manejando automáticamente:
- ✅ Rotación de proxies
- ✅ CAPTCHAs y bloqueos de IP
- ✅ JavaScript rendering
- ✅ Headers y user-agent management
- ✅ Geolocalización (países específicos)

**Beneficios:**
- ⚡ 99.99% uptime
- 🌍 1B+ requests procesados
- 💰 Costo: desde $0.00049 por request
- 🆓 5,000 créditos gratuitos al registrarte

---

## 🔧 Configuración en Laravel

### 1. Obtener API Key

1. Regístrate en [scraperapi.com](https://www.scraperapi.com/)
2. Copia tu API key del dashboard
3. Añádelo a `.env`:

```bash
SCRAPERAPI_API_KEY=tu_api_key_aquí
SCRAPERAPI_BASE_URL=https://api.scraperapi.com
```

### 2. Estructura de Archivos Creada

**Servicio principal:**
- `app/Services/ScraperAPIService.php` - Cliente para ScraperAPI con fallback

**Integración existente:**
- `app/Services/WikipediaVehicleScraper.php` - Ya usa ScraperAPI automáticamente
- `app/Console/Commands/ScraperAPITestCommand.php` - Comando de testing

**Configuración:**
- `config/services.php` - Configuración del servicio
- `.env.example` - Variables de entorno documentadas

---

## 📖 Uso del Servicio

### Método Básico

```php
use App\Services\ScraperAPIService;

class MyController extends Controller
{
    public function scrape(ScraperAPIService $scraperApi)
    {
        $url = 'https://en.wikipedia.org/wiki/Volkswagen_Golf';

        // Scrape básico
        $html = $scraperApi->scrape($url);

        // Scrape con JavaScript
        $htmlWithJS = $scraperApi->scrapeWithJS($url);

        // Scrape desde España
        $htmlFromSpain = $scraperApi->scrapeFromCountry($url, 'es');

        // Scrape con rotación de proxies
        $htmlWithProxy = $scraperApi->scrapeWithProxy($url);
    }
}
```

### Batch Scraping

```php
// Scrape múltiples URLs en paralelo
$urls = [
    'https://en.wikipedia.org/wiki/Volkswagen_Golf',
    'https://en.wikipedia.org/wiki/Volkswagen_Polo',
    'https://en.wikipedia.org/wiki/Volkswagen_Passat',
];

$results = $scraperApi->scrapeBatch($urls);

foreach ($results as $url => $result) {
    if ($result['success']) {
        echo "✅ {$url}: {$result['html']}" . PHP_EOL;
    } else {
        echo "❌ {$url}: {$result['error']}" . PHP_EOL;
    }
}
```

### Verificación de Disponibilidad

```php
// Verificar si ScraperAPI está configurado
if ($scraperApi->isAvailable()) {
    echo "✅ ScraperAPI disponible!" . PHP_EOL;

    // Ver créditos
    $accountInfo = $scraperApi->getAccountInfo();
    echo "📊 Créditos: {$accountInfo['remaining_requests']}" . PHP_EOL;
} else {
    echo "⚠️  ScraperAPI no configurado, usando fallback" . PHP_EOL;
}
```

---

## 🎯 Integración con Dataset de Vehículos

### Comando de Scraping Mejorado

```bash
# Scrape con ScraperAPI (si está configurado)
php artisan vehicles:scrape-wikipedia

# Scrape con JavaScript rendering
php artisan vehicles:scrape-wikipedia --render-js

# Scrape desde España
php artisan vehicles:scrape-wikipedia --country=es
```

### Test de Integración

```bash
# Test básico de ScraperAPI
php artisan vehicles:test-scraperapi

# Test con URL específica
php artisan vehicles:test-scraperapi https://en.wikipedia.org/wiki/Seat_Ibiza
```

---

## 🌍 Geolocalización para Dataset Multilenguaje

### Scrape desde diferentes países

```php
// Wikipedia en inglés (default)
$htmlUS = $scraperApi->scrapeFromCountry($url, 'us');

// Wikipedia en español
$htmlES = $scraperApi->scrapeFromCountry($url, 'es');

// Wikipedia en alemán
$htmlDE = $scraperApi->scrapeFromCountry($url, 'de');

// Wikipedia en francés
$htmlFR = $scraperApi->scrapeFromCountry($url, 'fr');
```

### Ejemplo para dataset multilenguaje

```php
$wikiUrl = 'https://es.wikipedia.org/wiki/Volkswagen_Golf';

// Scrape desde España para contenido en español
$htmlSpanish = $scraperApi->scrapeFromCountry($wikiUrl, 'es');

// Scrape desde Alemania para contenido en alemán
$htmlGerman = $scraperApi->scrapeFromCountry(
    'https://de.wikipedia.org/wiki/Volkswagen_Golf',
    'de'
);
```

---

## 💰 Costos y Límites

### Plan Gratis
- 🆓 5,000 requests/mes
- ⏱️ 1 request/segundo
- 🌍 Global proxy rotation
- 🚫 Sin JavaScript rendering

### Plan Pago (desde $29/mes)
- 💰 100,000+ requests/mes
- ⚡ 10+ requests/segundo
- 🌎 Geolocalización
- 🎯 JavaScript rendering
- 🔄 Asynchronous API

### Cálculo de Costos para Dataset

**Ejemplo: Scrapear 10 marcas × 20 modelos**
```
10 marcas × 20 modelos = 200 URLs
200 URLs × 2 páginas cada una = 400 requests
400 requests × $0.00049 = $0.20

Con JavaScript rendering:
400 requests × $0.001 = $0.40
```

**Dataset completo (50 marcas, 10 modelos cada una):**
```
500 models × 3 pages = 1,500 requests
1,500 requests × $0.001 = $1.50
```

---

## 🔒 Fallback Automático

El servicio incluye fallback automático:

1. **Si ScraperAPI no está configurado:**
   - Usa requests HTTP directos
   - Headers de navegador personalizados
   - Log de aviso

2. **Si ScraperAPI falla:**
   - Reintenta con request directo
   - Log del error
   - Continúa con el fallback

3. **Si ambos fallan:**
   - Lanza excepción con detalles
   - Log de error completo

---

## 📊 Monitorización

### Logs Automatizados

```php
// El servicio log automáticamente todos los eventos:
Log::warning('ScraperAPI key not configured, falling back to direct request');
Log::warning('ScraperAPI request failed, falling back to direct request');
Log::error('Direct request fallback failed', ['url' => $url, 'error' => $error]);
```

### Comando de Estado

```bash
# Verificar estado de ScraperAPI
php artisan vehicles:check-scraperapi-status

# Resultado esperado:
# ✅ ScraperAPI configured
# 📊 Credits: 4,231 remaining
# 💰 Cost: $0.001 per request
# 🌍 Available countries: 50+
```

---

## 🎯 Casos de Uso para Dataset de Vehículos

### 1. Scraping de Wikipedia Multilenguaje

```php
// Scrapear desde España (content en español)
$htmlES = $scraperApi->scrapeFromCountry(
    'https://es.wikipedia.org/wiki/Seat_Ibiza',
    'es'
);

// Scrapear desde Alemania (content en alemán)
$htmlDE = $scraperApi->scrapeFromCountry(
    'https://de.wikipedia.org/wiki/Volkswagen_Golf',
    'de'
);
```

### 2. Scraping de Fichas Técnicas

```php
// Fichas técnicas de dealership (PDF)
$htmlSpecs = $scraperApi->scrapeWithJS(
    'https://www.volkswagen.es/models/golf/specs.html'
);
```

### 3. Scraping de Precios

```php
// Scraping de precios de AutoScout24
$htmlPrices = $scraperApi->scrape(
    'https://www.autoscout24.es/list/volkswagen/golf'
);
```

### 4. Batch Scraping para Dataset Completo

```php
$vehicleUrls = [
    'https://en.wikipedia.org/wiki/Volkswagen_Golf',
    'https://en.wikipedia.org/wiki/Volkswagen_Polo',
    'https://en.wikipedia.org/wiki/Seat_Ibiza',
    'https://en.wikipedia.org/wiki/Renault_Clio',
    'https://en.wikipedia.org/wiki/Peugeot_208',
];

$results = $scraperApi->scrapeBatch($vehicleUrls);

// Procesar resultados y añadir al dataset
foreach ($results as $url => $result) {
    if ($result['success']) {
        $this->processVehicleData($result['html'], $url);
    }
}
```

---

## 🚨 Solución de Problemas

### Error 403 Forbidden

**Causa:** IP bloqueada por el sitio web
**Solución:**
```bash
# Usar ScraperAPI para evitar bloqueos
php artisan vehicles:scrape-wikipedia
```

### Error 429 Too Many Requests

**Causa:** Rate limiting del sitio web
**Solución:**
```bash
# Usar proxy rotation de ScraperAPI
php artisan vehicles:scrape-wikipedia --with-proxy
```

### JavaScript No Ejecutado

**Causa:** El sitio requiere JS rendering
**Solución:**
```bash
# Usar ScraperAPI con JS rendering
php artisan vehicles:scrape-wikipedia --render-js
```

---

## 📚 Referencias

- **Documentación oficial:** [docs.scraperapi.com](https://docs.scraperapi.com/)
- **Precios:** [scraperapi.com/pricing](https://www.scraperapi.com/pricing)
- **Soporte:** support@scraperapi.com

---

## ✅ Checklist de Implementación

- [x] Crear servicio ScraperAPIService
- [x] Integrar con WikipediaVehicleScraper
- [x] Añadir configuración en config/services.php
- [x] Documentar en .env.example
- [x] Crear comando de testing
- [x] Documentación completa
- [ ] Probar con dataset real
- [ ] Monitorizar uso de créditos
- [ ] Configurar geolocalización por marca
- [ ] Implementar scraping de fichas técnicas

---

*Última actualización: 2026-07-09*
*Versión: 1.0*
