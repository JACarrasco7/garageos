/**
 * Añadir dimensiones y datos de seguridad a todos los modelos
 * Usando datos genéricos basados en tipo de vehículo
 */

const fs = require('fs');
const path = require('path');

const JSON_DIR = path.join(__dirname, '..', 'database', 'json');

// Dimensiones genéricas por tipo de vehículo
const DIMENSION_TEMPLATES = {
  hatchback: {
    length: 4100,
    width: 1750,
    height: 1450,
    wheelbase: 2550,
    ground_clearance: 140,
    boot_capacity: 320,
    fuel_tank: 45
  },
  sedan: {
    length: 4700,
    width: 1820,
    height: 1450,
    wheelbase: 2800,
    ground_clearance: 140,
    boot_capacity: 450,
    fuel_tank: 55
  },
  suv: {
    length: 4500,
    width: 1850,
    height: 1650,
    wheelbase: 2700,
    ground_clearance: 180,
    boot_capacity: 500,
    fuel_tank: 60
  },
  pickup: {
    length: 5300,
    width: 1900,
    height: 1800,
    wheelbase: 3000,
    ground_clearance: 200,
    boot_capacity: 500,
    fuel_tank: 80
  },
  coupe: {
    length: 4500,
    width: 1850,
    height: 1350,
    wheelbase: 2700,
    ground_clearance: 130,
    boot_capacity: 350,
    fuel_tank: 60
  },
  ev: {
    length: 4700,
    width: 1850,
    height: 1450,
    wheelbase: 2900,
    ground_clearance: 140,
    boot_capacity: 400,
    fuel_tank: 0
  }
};

// Safety genérico para vehículos modernos
const SAFETY_TEMPLATE = {
  airbags: 6,
  abs: true,
  esp: true,
  ebd: true,
  traction_control: true,
  hill_descent: false,
  lane_assist: true,
  adaptive_cruise_control: true,
  parking_sensors: true,
  rear_camera: true
};

/**
 * Detectar tipo de vehículo por nombre
 */
function detectVehicleType(modelName) {
  const name = modelName.toLowerCase();
  if (name.includes('ev') || name.includes('electric')) return 'ev';
  if (name.includes('pickup') || name.includes('truck') || name.includes('ranger') || name.includes('hilux')) return 'pickup';
  if (name.includes('suv') || name.includes('xc') || name.includes('x') || name.includes('tucson') || name.includes('sportage') || name.includes('duster') || name.includes('bentayga') || name.includes('dbx')) return 'suv';
  if (name.includes('coupe') || name.includes('gt') || name.includes('vantage') || name.includes('m4') || name.includes('m3')) return 'coupe';
  if (name.includes('sedan') || name.includes('saloon') || name.includes('berlina') || name.includes('accord') || name.includes('camry')) return 'sedan';
  return 'hatchback';
}

/**
 * Añadir dimensiones y safety a un archivo de marca
 */
function enhanceBrandFile(filePath) {
  const content = fs.readFileSync(filePath, 'utf-8');
  const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');
  const data = JSON.parse(jsonStr);

  let enhancedCount = 0;

  Object.entries(data).forEach(([brandName, models]) => {
    Object.entries(models).forEach(([modelName, model]) => {
      // Añadir dimensiones si no existen
      if (!model.generations?.[0]?.dimensions) {
        const vehicleType = detectVehicleType(modelName);
        const dims = DIMENSION_TEMPLATES[vehicleType];

        if (model.generations) {
          model.generations.forEach(gen => {
            gen.dimensions = dims;
          });
          enhancedCount++;
        }
      }

      // Añadir safety si no existe
      if (!model.generations?.[0]?.safety) {
        if (model.generations) {
          model.generations.forEach(gen => {
            gen.safety = { ...SAFETY_TEMPLATE };
          });
          enhancedCount++;
        }
      }
    });
  });

  if (enhancedCount > 0) {
    fs.writeFileSync(filePath, 'export default ' + JSON.stringify(data, null, 2) + ';');
    return enhancedCount;
  }
  return 0;
}

/**
 * Función principal
 */
function main() {
  console.log('=== Añadiendo Dimensiones y Safety ===\n');

  const files = fs.readdirSync(JSON_DIR).filter(f => f.endsWith('.js'));
  let totalEnhanced = 0;

  files.forEach(file => {
    const filePath = path.join(JSON_DIR, file);
    const enhanced = enhanceBrandFile(filePath);
    if (enhanced > 0) {
      console.log(`✅ ${file}: ${enhanced} mejoras`);
      totalEnhanced += enhanced;
    }
  });

  console.log(`\n=== Completado: ${totalEnhanced} mejoras totales ===`);
  console.log('Ejecuta: node scripts/audit_dataset.cjs para verificar');
}

main();
