/**
 * Scraping de startmycar.com
 * Enfoque en diagramas de fusibles y manuales
 */

const axios = require('axios');
const cheerio = require('cheerio');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'https://www.startmycar.com';
const OUTPUT_DIR = path.join(__dirname, '..', 'database', 'json', 'manuals');

/**
 * Obtener modelos de una marca
 */
async function getModels(brand) {
  try {
    const response = await axios.get(`${BASE_URL}/${brand.toLowerCase()}/pickmodel`, {
      headers: { 'User-Agent': 'Mozilla/5.0' },
      timeout: 10000
    });

    const $ = cheerio.load(response.data);
    const models = [];

    $('a[href*="/pickmodel"], .model-list a').each((i, elem) => {
      const href = $(elem).attr('href');
      const name = $(elem).text().trim();

      if (href && name) {
        models.push({
          name,
          url: href.startsWith('http') ? href : `${BASE_URL}${href}`
        });
      }
    });

    return models;
  } catch (error) {
    console.error(`Error obteniendo modelos ${brand}:`, error.message);
    return [];
  }
}

/**
 * Obtener diagramas de fusibles para un modelo
 */
async function getFuseDiagrams(brand, model) {
  try {
    const url = `${BASE_URL}/${brand.toLowerCase()}/${model.toLowerCase()}/info/manuals`;

    const response = await axios.get(url, {
      headers: { 'User-Agent': 'Mozilla/5.0' },
      timeout: 10000
    });

    const $ = cheerio.load(response.data);
    const diagrams = [];

    $('a[href*="fuse"], a:contains("Fuse"), img[src*="fuse"]').each((i, elem) => {
      const href = $(elem).attr('href') || $(elem).attr('src');
      const title = $(elem).attr('title') || $(elem).text().trim();

      if (href) {
        diagrams.push({
          title,
          url: href.startsWith('http') ? href : `${BASE_URL}${href}`
        });
      }
    });

    return diagrams;
  } catch (error) {
    return [];
  }
}

/**
 * Función principal
 */
async function main() {
  console.log('=== Scraping startmycar.com ===\n');

  // Test con Ford
  console.log('Ford modelos:');
  const models = await getModels('ford');
  console.log(`  Encontrados: ${models.length} modelos`);

  // Mostrar primeros 5
  models.slice(0, 5).forEach(m => console.log(`    - ${m.name}`));

  // Guardar resultados
  const output = {
    ford_models: models,
    scraped_at: new Date().toISOString()
  };

  fs.writeFileSync(
    path.join(OUTPUT_DIR, 'startmycar_ford_models.json'),
    JSON.stringify(output, null, 2)
  );

  console.log('\nGuardado en database/json/manuals/startmycar_ford_models.json');
}

main().catch(console.error);
