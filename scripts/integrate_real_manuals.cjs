/**
 * Integrar manuales reales con la estructura existente
 * Combina datos scrapeados con la estructura base generada
 */

const fs = require('fs');
const path = require('path');

const JSON_DIR = path.join(__dirname, '..', 'database', 'json');
const MANUALS_DIR = path.join(JSON_DIR, 'manuals');

/**
 * Cargar manuales scrapeados
 */
function loadScrapedManuals() {
  const scrapedFile = path.join(MANUALS_DIR, 'manuals_by_model.json');
  if (!fs.existsSync(scrapedFile)) return {};

  const content = fs.readFileSync(scrapedFile, 'utf-8');
  return JSON.parse(content);
}

/**
 * Integrar manuales reales con la estructura base
 */
function integrateManuals() {
  const scraped = loadScrapedManuals();
  const brands = fs.readdirSync(JSON_DIR).filter(f => f.endsWith('.js'));

  console.log('=== Integrando manuales reales ===\n');

  brands.forEach(file => {
    const brandName = file.replace('.js', '').replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());

    // Cargar estructura base
    const baseFile = path.join(MANUALS_DIR, `${brandName.toLowerCase().replace(/\s+/g, '_')}_manuals.json`);
    if (!fs.existsSync(baseFile)) return;

    const baseContent = fs.readFileSync(baseFile, 'utf-8');
    const baseData = JSON.parse(baseContent);

    // Agregar manuales reales si existen
    if (scraped[brandName]) {
      Object.keys(scraped[brandName]).forEach(model => {
        if (baseData[model]) {
          baseData[model].real_manuals = scraped[brandName][model];
        }
      });

      fs.writeFileSync(baseFile, JSON.stringify(baseData, null, 2));
      console.log(`✅ ${brandName}: actualizado`);
    }
  });

  console.log('\n=== Completado ===');
}

integrateManuals();
