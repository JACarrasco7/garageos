/**
 * Scraping de manuales técnicos de todomecanica.com
 * Fuente: Manuales de taller, esquemas eléctricos, catálogos
 */

const axios = require('axios');
const cheerio = require('cheerio');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'https://www.todomecanica.com';
const OUTPUT_DIR = path.join(__dirname, '..', 'database', 'json', 'manuals');

/**
 * Buscar manuales para una marca/modelo
 */
async function searchManuals(brand, model) {
  try {
    const searchUrl = `${BASE_URL}/manuales.html?buscar=${brand}+${model}`;
    console.log(`Buscando: ${searchUrl}`);

    const response = await axios.get(searchUrl, {
      headers: {
        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
      }
    });

    const $ = cheerio.load(response.data);
    const manuals = [];

    $('a[href$=".pdf"]').each((i, elem) => {
      const link = $(elem).attr('href');
      const title = $(elem).text();

      if (link && title) {
        manuals.push({
          title: title.trim(),
          url: link.startsWith('http') ? link : `${BASE_URL}/${link}`,
          type: detectManualType(title)
        });
      }
    });

    return manuals;
  } catch (error) {
    console.error(`Error buscando manuales para ${brand} ${model}:`, error.message);
    return [];
  }
}

/**
 * Detectar tipo de manual por título
 */
function detectManualType(title) {
  const lower = title.toLowerCase();
  if (lower.includes('taller') || lower.includes('service') || lower.includes('repair')) return 'service';
  if (lower.includes('propietario') || lower.includes('owner')) return 'owner';
  if (lower.includes('esquema') || lower.includes('diagrama') || lower.includes('wiring')) return 'wiring';
  if (lower.includes('catálogo') || lower.includes('catalog')) return 'catalog';
  return 'unknown';
}

/**
 * Función principal
 */
async function main() {
  console.log('=== Scraping todomecanica.com ===\n');

  // Marcas prioritarias
  const brands = ['Ford', 'Toyota', 'Volkswagen', 'BMW', 'Mercedes-Benz', 'Audi'];

  for (const brand of brands) {
    console.log(`\nProcesando: ${brand}`);

    // Obtener modelos de GarageOS
    const brandFile = path.join(__dirname, '..', 'database', 'json', `${brand.toLowerCase().replace(/\s+/g, '_')}.js`);

    if (!fs.existsSync(brandFile)) continue;

    const content = fs.readFileSync(brandFile, 'utf-8');
    const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');
    const data = JSON.parse(jsonStr);

    const models = Object.keys(data[brand] || {});

    for (const model of models.slice(0, 3)) { // Limitar a 3 modelos por marca
      console.log(`  Modelo: ${model}`);
      const manuals = await searchManuals(brand, model);

      if (manuals.length > 0) {
        console.log(`    Encontrados: ${manuals.length} manuales`);
      }

      // Pequeña pausa para no saturar
      await new Promise(resolve => setTimeout(resolve, 1000));
    }
  }

  console.log('\n=== Completado ===');
  console.log('Nota: Este script es de ejemplo. Para producción, necesitaría:');
  console.log('- Manejo de rate limiting');
  console.log('- Cache de resultados');
  console.log('- Descarga de PDFs');
  console.log('- Estructura JSON de salida');
}

main().catch(console.error);
