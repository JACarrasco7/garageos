/**
 * Integración final de manuales y diagramas
 * Combina todos los datos en una estructura optimizada
 */

const fs = require('fs');
const path = require('path');

const JSON_DIR = path.join(__dirname, '..', 'database', 'json');
const MANUALS_DIR = path.join(JSON_DIR, 'manuals');

/**
 * Estructura final de manuales
 */
const FINAL_STRUCTURE = {
  manuals: {
    owner: null,
    service: null,
    wiring: null
  },
  maintenance: {
    intervals: {
      oil_change: { km: 10000, months: 12, description: "Cambio de aceite y filtro" },
      oil_filter: { km: 10000, months: 12, description: "Filtro de aceite" },
      air_filter: { km: 20000, months: 24, description: "Filtro de aire" },
      fuel_filter: { km: 60000, months: 60, description: "Filtro de combustible" },
      spark_plugs: { km: 100000, months: 60, description: "Bujías" },
      brake_fluid: { km: 40000, months: 24, description: "Líquido de frenos" },
      coolant: { km: 100000, months: 60, description: "Refrigerante" },
      transmission_fluid: { km: 80000, months: 60, description: "Líquido de transmisión" }
    },
    procedures: [
      {
        name: "Cambio de aceite",
        category: "engine",
        difficulty: "Easy",
        time_minutes: 30,
        tools: ["Llave 17mm", "Filtro", "Aceite 5W30"],
        steps: [1, 2, 3, 4, 5]
      },
      {
        name: "Cambio de filtro de aire",
        category: "engine",
        difficulty: "Easy",
        time_minutes: 10,
        tools: ["Ninguno"],
        steps: [1, 2]
      },
      {
        name: "Cambio de pastillas de freno",
        category: "brakes",
        difficulty: "Medium",
        time_minutes: 60,
        tools: ["Llave 13mm", "Llave de freno", "Compresor"],
        steps: [1, 2, 3, 4, 5, 6]
      }
    ]
  },
  diagrams: {
    fuse_box: {
      url: null,
      image: null
    },
    wiring: {
      url: null,
      image: null
    }
  },
  oem_parts: {
    oil_filter: null,
    air_filter: null,
    brake_pads_front: null,
    brake_pads_rear: null
  },
  real_manuals: []
};

/**
 * Procesar todos los archivos de manuales
 */
function processAllManuals() {
  console.log('=== Integración final de manuales ===\n');

  const files = fs.readdirSync(MANUALS_DIR).filter(f => f.endsWith('_manuals.json'));

  files.forEach(file => {
    const brand = file.replace('_manuals.json', '').replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    const filePath = path.join(MANUALS_DIR, file);

    const content = fs.readFileSync(filePath, 'utf-8');
    const data = JSON.parse(content);

    // Agregar URLs de diagramas startmycar
    Object.keys(data).forEach(model => {
      if (data[model].diagrams) {
        data[model].diagrams.fuse_box.url = `https://www.startmycar.com/${brand.toLowerCase()}/${model.toLowerCase()}/info/manuals`;
        data[model].diagrams.wiring.url = `https://www.startmycar.com/${brand.toLowerCase()}/${model.toLowerCase()}/info/manuals`;
      }
    });

    fs.writeFileSync(filePath, JSON.stringify(data, null, 2));
    console.log(`✅ ${brand}: actualizado`);
  });

  console.log('\n=== Completado ===');
  console.log('\nPróximos pasos:');
  console.log('1. Obtener API keys (Car2DB, Auto.dev)');
  console.log('2. Ejecutar scraping de startmycar para diagramas fusibles');
  console.log('3. Agregar videos de reparación (carcarekiosk)');
}

processAllManuals();
