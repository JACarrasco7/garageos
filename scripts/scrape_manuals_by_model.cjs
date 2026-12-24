/**
 * Scraping por modelo - busca manuales para cada modelo del dataset
 */

const axios = require('axios');
const cheerio = require('cheerio');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'https://www.todomecanica.com';
const JSON_DIR = path.join(__dirname, '..', 'database', 'json');
const OUTPUT_DIR = path.join(JSON_DIR, 'manuals');

/**
 * Buscar manuales para un modelo específico
 */
async function searchModelManuals(brand, model) {
  const results = [];

  try {
    // Buscar con marca + modelo
    const response = await axios.get(`${BASE_URL}/manuales.html?buscar=${encodeURIComponent(brand + ' ' + model)}`, {
      headers: { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' },
      timeout: 10000
    });

    const $ = cheerio.load(response.data);

    $('article a[href*="/manuales/"]').each((i, elem) => {
      const $link = $(elem);
      const href = $link.attr('href');
      const title = $link.find('h3').text().trim();

      // Filtrar por marca Y modelo en el título
      if (href && title && title.toUpperCase().includes(brand.toUpperCase())) {
        const titleUpper = title.toUpperCase();
        const modelUpper = model.toUpperCase();

        // Verificar si el modelo está en el título
        if (titleUpper.includes(modelUpper) ||
            titleUpper.match(new RegExp(modelUpper.split(' ')[0], 'i'))) {
          results.push({
            title,
            url: href.startsWith('http') ? href : `${BASE_URL}${href}`,
            type: detectManualType(title)
          });
        }
      }
    });
  } catch (error) {
    // Error silencioso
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
 * Procesar todos los archivos de marcas
 */
async function processAllBrands() {
  const consolidated = {};
  const files = fs.readdirSync(JSON_DIR).filter(f => f.endsWith('.js') && f !== 'manuals');

  for (const file of files) {
    const brandName = file.replace('.js', '').replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());

    console.log(`\n${brandName}:`);

    const content = fs.readFileSync(path.join(JSON_DIR, file), 'utf-8');
    const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');
    const data = JSON.parse(jsonStr);

    const models = Object.keys(data[brandName] || {});
    consolidated[brandName] = {};

    for (const model of models.slice(0, 3)) { // Limitar a 3 modelos por marca
      const manuals = await searchModelManuals(brandName, model);

      if (manuals.length > 0) {
        consolidated[brandName][model] = manuals;
        console.log(`  ${model}: ${manuals.length} manuales`);
      }

      // Pequeña pausa
      await new Promise(r => setTimeout(r, 300));
    }
  }

  return consolidated;
}

/**
 * Función principal
 */
async function main() {
  console.log('=== Scraping manuales por modelo ===\n');

  const results = await processAllBrands();

  fs.writeFileSync(
    path.join(OUTPUT_DIR, 'manuals_by_model.json'),
    JSON.stringify(results, null, 2)
  );

  console.log('\nGuardado en database/json/manuals/manuals_by_model.json');
}

main().catch(console.error);
