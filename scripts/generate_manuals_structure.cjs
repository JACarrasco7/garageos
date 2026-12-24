/**
 * Generar estructura base para manuales y procedimientos
 * Crea archivos JSON con estructura vacía para rellenar después
 */

const fs = require('fs');
const path = require('path');

const JSON_DIR = path.join(__dirname, '..', 'database', 'json');
const MANUALS_DIR = path.join(JSON_DIR, 'manuals');

// Crear directorio si no existe
if (!fs.existsSync(MANUALS_DIR)) {
  fs.mkdirSync(MANUALS_DIR, { recursive: true });
}

// Plantillas de datos
const MAINTENANCE_INTERVALS = {
  oil_change: { km: 10000, months: 12, description: "Cambio de aceite y filtro" },
  oil_filter: { km: 10000, months: 12, description: "Filtro de aceite" },
  air_filter: { km: 20000, months: 24, description: "Filtro de aire" },
  fuel_filter: { km: 60000, months: 60, description: "Filtro de combustible" },
  spark_plugs: { km: 100000, months: 60, description: "Bujías" },
  brake_fluid: { km: 40000, months: 24, description: "Líquido de frenos" },
  coolant: { km: 100000, months: 60, description: "Refrigerante" },
  transmission_fluid: { km: 80000, months: 60, description: "Líquido de transmisión" }
};

const COMMON_PROCEDURES = [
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
  },
  {
    name: "Cambio de amortiguadores",
    category: "suspension",
    difficulty: "Hard",
    time_minutes: 120,
    tools: ["Llave 19mm", "Martillo", "Elevador"],
    steps: [1, 2, 3, 4, 5, 6, 7, 8]
  }
];

/**
 * Generar estructura de manuales para una marca
 */
function generateManualsStructure(brand, models) {
  const manuals = {};

  models.forEach(model => {
    manuals[model] = {
      manuals: {
        owner_manual: {
          url: `https://manuales.todomecanica.com/${brand.toLowerCase()}/${model.toLowerCase()}/owner.pdf`,
          pages: 200,
          language: "es"
        },
        service_manual: {
          url: `https://manuales.todomecanica.com/${brand.toLowerCase()}/${model.toLowerCase()}/service.pdf`,
          pages: 600,
          language: "es"
        }
      },
      maintenance: {
        intervals: MAINTENANCE_INTERVALS,
        procedures: COMMON_PROCEDURES
      },
      diagrams: {
        fuse_box: {
          url: `https://startmycar.com/${brand.toLowerCase()}/${model.toLowerCase()}/fusebox`,
          image: null
        },
        wiring: {
          url: `https://manualesdemecanico.com/${brand.toLowerCase()}/${model.toLowerCase()}/wiring`,
          image: null
        }
      }
    };
  });

  return manuals;
}

/**
 * Función principal
 */
function main() {
  console.log('=== Generando Estructura de Manuales ===\n');

  const files = fs.readdirSync(JSON_DIR).filter(f => f.endsWith('.js'));

  files.forEach(file => {
    const filePath = path.join(JSON_DIR, file);
    const content = fs.readFileSync(filePath, 'utf-8');
    const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');
    const data = JSON.parse(jsonStr);

    const brandName = Object.keys(data)[0];
    const models = Object.keys(data[brandName] || {});

    const manuals = generateManualsStructure(brandName, models);
    const outputPath = path.join(MANUALS_DIR, `${brandName.toLowerCase().replace(/\s+/g, '_')}_manuals.json`);

    fs.writeFileSync(outputPath, JSON.stringify(manuals, null, 2));
    console.log(`✅ ${brandName}: ${models.length} modelos → ${outputPath}`);
  });

  console.log('\n=== Completado ===');
  console.log('Archivos generados en database/json/manuals/');
}

main();
