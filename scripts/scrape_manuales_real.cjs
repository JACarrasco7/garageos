/**
 * Scraping real de todomecanica.com
 * Extrae manuales, diagramas y procedimientos
 */

const axios = require('axios');
const cheerio = require('cheerio');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'https://www.todomecanica.com';
const OUTPUT_DIR = path.join(__dirname, '..', 'database', 'json', 'manuals');

/**
 * Buscar manuales para un vehículo específico
 */
async function searchManuals(brand, model) {
  try {
    // URL de búsqueda directa
    const searchUrl = `${BASE_URL}/manuales.html?buscar=${encodeURIComponent(brand + ' ' + model)}`;

    const response = await axios.get(searchUrl, {
      headers: {
        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
      },
      timeout: 10000
    });

    const $ = cheerio.load(response.data);
    const results = [];

    // Buscar artículos de manuales (estructura: article > link)
    $('article a[href*="/manuales/"]').each((i, elem) => {
      const $link = $(elem);
      const href = $link.attr('href');
      const title = $link.find('h3').text().trim() || $link.attr('title') || $link.text().trim();

      // Filtrar por marca en el título
      if (href && title && title.toUpperCase().includes(brand.toUpperCase())) {
        const sizeMatch = title.match(/([\d.]+)\s*(Mb|KB|Gb)/i);
        const size = sizeMatch ? sizeMatch[1] + ' ' + sizeMatch[2] : null;

        results.push({
          title,
          url: href.startsWith('http') ? href : `${BASE_URL}${href}`,
          type: detectType(title),
          size
        });
      }
    });

    return results;
  } catch (error) {
    console.error(`Error: ${brand} ${model} -`, error.message);
    return [];
  }
}

/**
 * Detectar tipo de manual
 */
function detectType(title) {
  const t = title.toLowerCase();
  if (t.includes('taller') || t.includes('service') || t.includes('motor')) return 'service';
  if (t.includes('propietario') || t.includes('owner')) return 'owner';
  if (t.includes('electrico') || t.includes('cableado') || t.includes('wiring')) return 'wiring';
  if (t.includes('catalogo') || t.includes('piezas')) return 'catalog';
  return 'unknown';
}

/**
 * Función principal - demo con Ford Focus
 */
async function main() {
  console.log('=== Scraping todomecanica.com ===\n');

  // Test con Ford Focus
  console.log('Buscando manuales para Ford Focus...');
  const manuals = await searchManuals('Ford', 'Focus');

  console.log(`Encontrados: ${manuals.length} resultados`);
  manuals.slice(0, 5).forEach(m => {
    console.log(`  - ${m.type}: ${m.title}`);
    console.log(`    ${m.url} (${m.size || 'N/A'})`);
  });

  // Guardar resultados
  if (manuals.length > 0) {
    const output = {
      Ford: {
        Focus: {
          manuals: manuals.filter(m => m.type === 'service' || m.type === 'owner'),
          scraped_at: new Date().toISOString()
        }
      }
    };

    fs.writeFileSync(
      path.join(OUTPUT_DIR, 'ford_focus_real.json'),
      JSON.stringify(output, null, 2)
    );
    console.log('\nGuardado en database/json/manuals/ford_focus_real.json');
  }
}

main().catch(console.error);
