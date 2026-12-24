/**
 * Scraping completo de manuales - todomecanica.com
 * Extrae enlaces de descarga PDF reales
 */

const axios = require('axios');
const cheerio = require('cheerio');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'https://www.todomecanica.com';
const OUTPUT_DIR = path.join(__dirname, '..', 'database', 'json', 'manuals');

/**
 * Obtener enlace de descarga PDF de una página de manual
 */
async function getDownloadLink(manualUrl) {
  try {
    const response = await axios.get(manualUrl, {
      headers: { 'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36' },
      timeout: 10000
    });

    const $ = cheerio.load(response.data);

    // Buscar enlace de descarga
    const downloadLink = $('a[href$=".pdf"], a[download], a:contains("Descargar")').attr('href');

    if (downloadLink) {
      return downloadLink.startsWith('http') ? downloadLink : `${BASE_URL}${downloadLink}`;
    }

    return null;
  } catch (error) {
    return null;
  }
}

/**
 * Buscar todos los manuales de una marca
 */
async function searchBrandManuals(brand) {
  const results = [];
  let page = 1;

  while (page <= 3) { // Limitar a 3 páginas
    try {
      const searchUrl = `${BASE_URL}/manuales.html?buscar=${encodeURIComponent(brand)}&page=${page}`;

      const response = await axios.get(searchUrl, {
        headers: { 'User-Agent': 'Mozilla/5.0' },
        timeout: 10000
      });

      const $ = cheerio.load(response.data);
      let found = false;

      $('article a[href*="/manuales/"]').each((i, elem) => {
        const $link = $(elem);
        const href = $link.attr('href');
        const title = $link.find('h3').text().trim();

        if (href && title && title.toUpperCase().includes(brand.toUpperCase())) {
          found = true;
          results.push({
            title,
            url: href.startsWith('http') ? href : `${BASE_URL}${href}`,
            type: detectType(title)
          });
        }
      });

      if (!found) break;
      page++;

      // Pequeña pausa
      await new Promise(r => setTimeout(r, 500));
    } catch (error) {
      break;
    }
  }

  return results;
}

/**
 * Detectar tipo de manual
 */
function detectType(title) {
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
  console.log('=== Scraping completo todomecanica.com ===\n');

  const brands = ['Ford', 'Toyota', 'Volkswagen', 'BMW', 'Mercedes-Benz', 'Audi'];

  for (const brand of brands) {
    console.log(`\n${brand}:`);
    const manuals = await searchBrandManuals(brand);

    console.log(`  Encontrados: ${manuals.length} manuales`);

    // Guardar resultados
    const output = {};
    manuals.forEach(m => {
      // Extraer modelo del título: "[FORD] Manual de Propietario Ford Mustang 2004"
      // El modelo es la palabra antes del año (4 dígitos)
      const yearMatch = m.title.match(/\s(\d{4})$/);
      let model = 'Unknown';
      if (yearMatch) {
        // Quitar [MARCA], "Manual de Tipo", y el año
        model = m.title
          .replace(/\[[A-Z]+\]\s*/, '')
          .replace(/Manual\s+(?:de\s+)?(?:Taller|Propietario|Motor|Eléctrico)?\s*/, '')
          .replace(/\s+\d{4}$/, '')
          .trim();
      }

      if (!output[model]) output[model] = { manuals: [], wiring: [] };

      if (m.type === 'wiring') {
        output[model].wiring.push(m);
      } else {
        output[model].manuals.push(m);
      }
    });

    const outputFile = path.join(OUTPUT_DIR, `${brand.toLowerCase().replace(/\s+/g, '_')}_real.json`);
    fs.writeFileSync(outputFile, JSON.stringify(output, null, 2));
    console.log(`  Guardado en ${outputFile}`);
  }

  console.log('\n=== Completado ===');
}

main().catch(console.error);
