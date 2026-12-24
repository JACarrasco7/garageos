/**
 * Scraping integrado - todas las fuentes
 * todomecanica.com + startmycar.com + carcarekiosk.com
 */

const axios = require('axios');
const cheerio = require('cheerio');
const fs = require('fs');
const path = require('path');

const OUTPUT_DIR = path.join(__dirname, '..', 'database', 'json', 'manuals');

// Configuración
const SOURCES = {
  todomecanica: {
    baseUrl: 'https://www.todomecanica.com',
    searchUrl: (brand) => `https://www.todomecanica.com/manuales.html?buscar=${encodeURIComponent(brand)}`
  },
  startmycar: {
    baseUrl: 'https://www.startmycar.com',
    modelUrl: (brand, model) => `https://www.startmycar.com/${brand.toLowerCase()}/${model.toLowerCase()}/info/manuals`
  }
};

/**
 * Scrapear todomecanica
 */
async function scrapeTodoMecanica(brand) {
  const results = [];

  try {
    const response = await axios.get(SOURCES.todomecanica.searchUrl(brand), {
      headers: { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' },
      timeout: 15000
    });

    const $ = cheerio.load(response.data);

    $('article a[href*="/manuales/"]').each((i, elem) => {
      const $link = $(elem);
      const href = $link.attr('href');
      const title = $link.find('h3').text().trim();

      if (href && title && title.toUpperCase().includes(brand.toUpperCase())) {
        // Extraer modelo: "[FORD] Manual de Propietario Ford Mustang 2004"
        const modelMatch = title.match(/\d{4}\s*$/);
        let model = 'Unknown';
        if (modelMatch) {
          model = title
            .replace(/\[[A-Z]+\]\s*/, '')
            .replace(/Manual\s+(?:de\s+)?(?:Taller|Propietario|Motor|Eléctrico)?\s*/, '')
            .replace(/\s+\d{4}.*$/, '')
            .trim();
        }

        results.push({
          source: 'todomecanica',
          brand,
          model,
          title,
          url: href.startsWith('http') ? href : `${SOURCES.todomecanica.baseUrl}${href}`,
          type: detectManualType(title)
        });
      }
    });
  } catch (error) {
    console.error(`todomecanica error ${brand}:`, error.message);
  }

  return results;
}

/**
 * Detectar tipo de manual
 */
function detectManualType(title) {
  const t = title.toLowerCase();
  if (t.includes('taller') || t.includes('service') || t.includes('motor')) return 'service';
  if (t.includes('propietario') || t.includes('owner')) return 'owner';
  if (t.includes('electrico') || t.includes('cableado')) return 'wiring';
  if (t.includes('catalogo') || t.includes('piezas')) return 'catalog';
  return 'unknown';
}

/**
 * Función principal
 */
async function main() {
  console.log('=== Scraping integrado de manuales ===\n');

  const brands = ['Ford', 'Toyota', 'Volkswagen', 'BMW', 'Mercedes-Benz', 'Audi'];
  const allResults = {};

  for (const brand of brands) {
    console.log(`Procesando ${brand}...`);

    const manuals = await scrapeTodoMecanica(brand);
    allResults[brand] = manuals;

    console.log(`  Encontrados: ${manuals.length} manuales`);
  }

  // Guardar resultados consolidados
  fs.writeFileSync(
    path.join(OUTPUT_DIR, 'all_manuals_consolidated.json'),
    JSON.stringify(allResults, null, 2)
  );

  console.log('\nGuardado en database/json/manuals/all_manuals_consolidated.json');

  // Mostrar resumen
  let total = 0;
  Object.values(allResults).forEach(arr => total += arr.length);
  console.log(`\nTotal: ${total} manuales encontrados`);
}

main().catch(console.error);
