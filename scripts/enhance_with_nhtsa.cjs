/**
 * Enriquecer dataset con datos de NHTSA vPIC API
 * https://vpic.nhtsa.dot.gov/api/
 *
 * 100% GRATIS - Ya verificado que funciona
 */

const axios = require('axios');
const fs = require('fs');
const path = require('path');

const BASE_URL = 'https://vpic.nhtsa.dot.gov/api/vehicles';
const JSON_DIR = path.join(__dirname, '..', 'database', 'json');

/**
 * Obtener todos los makes
 */
async function getAllMakes() {
  try {
    const response = await axios.get(`${BASE_URL}/GetAllMakes?format=json`);
    return response.data.Results;
  } catch (error) {
    console.error('Error obteniendo makes:', error.message);
    return [];
  }
}

/**
 * Obtener modelos por make
 */
async function getModelsForMake(make) {
  try {
    const response = await axios.get(`${BASE_URL}/GetModelsForMake/${make}?format=json`);
    return response.data.Results;
  } catch (error) {
    console.error(`Error obteniendo modelos para ${make}:`, error.message);
    return [];
  }
}

/**
 * Mapeo de marcas GarageOS → NHTSA
 */
const BRAND_MAPPING = {
  'Volkswagen': 'VOLKSWAGEN',
  'Ford': 'FORD',
  'Toyota': 'TOYOTA',
  'BMW': 'BMW',
  'Mercedes-Benz': 'MERCEDES-BENZ',
  'Audi': 'AUDI',
  'Honda': 'HONDA',
  'Nissan': 'NISSAN',
  'Mazda': 'MAZDA',
  'Hyundai': 'HYUNDAI',
  'Kia': 'KIA',
  'Chevrolet': 'CHEVROLET',
  'Fiat': 'FIAT',
  'Renault': 'RENAULT',
  'Peugeot': 'PEUGEOT',
  'Citroen': 'CITROEN',
  'Opel': 'OPEL',
  'Seat': 'SEAT',
  'Skoda': 'SKODA',
  'Volvo': 'VOLVO',
  'Jaguar': 'JAGUAR',
  'Land Rover': 'LAND ROVER',
  'Lexus': 'LEXUS',
  'Mitsubishi': 'MITSUBISHI',
  'Suzuki': 'SUZUKI',
  'Subaru': 'SUBARU',
  'Dodge': 'DODGE',
  'Ram': 'RAM',
  'Chrysler': 'CHRYSLER',
  'DS': 'DS',
  'Alfa Romeo': 'ALFA ROMEO',
  'Lancia': 'LANCIA',
  'Porsche': 'PORSCHE',
  'Tesla': 'TESLA'
};

/**
 * Verificar modelos faltantes
 */
async function checkMissingModels() {
  console.log('=== Verificando Modelos Faltantes con NHTSA ===\n');

  const allMakes = await getAllMakes();
  const makesMap = {};
  allMakes.forEach(m => {
    makesMap[m.Make_Name.toUpperCase()] = m.Make_ID;
  });

  const files = fs.readdirSync(JSON_DIR).filter(f => f.endsWith('.js'));
  const missingModels = {};

  for (const file of files) {
    const content = fs.readFileSync(path.join(JSON_DIR, file), 'utf-8');
    const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');
    const data = JSON.parse(jsonStr);

    const brandName = Object.keys(data)[0];
    const nhtsaName = BRAND_MAPPING[brandName];

    if (!nhtsaName) continue;

    const models = Object.keys(data[brandName]);
    const nhtsaModels = await getModelsForMake(nhtsaName);
    const nhtsaModelNames = nhtsaModels.map(m => m.Model_Name);

    const missing = nhtsaModelNames.filter(m => !models.includes(m));

    if (missing.length > 0) {
      missingModels[brandName] = missing;
      console.log(`${brandName}: ${missing.length} modelos faltantes`);
      console.log(`  Faltan: ${missing.slice(0, 5).join(', ')}${missing.length > 5 ? '...' : ''}\n`);
    }
  }

  return missingModels;
}

/**
 * Función principal
 */
async function main() {
  const missing = await checkMissingModels();

  console.log('\n=== Resumen ===');
  const totalMissing = Object.values(missing).reduce((sum, arr) => sum + arr.length, 0);
  console.log(`Total modelos faltantes: ${totalMissing}`);
  console.log('\nPróximos pasos:');
  console.log('1. Revisar modelos faltantes');
  console.log('2. Añadir modelos usando scripts existentes');
  console.log('3. Enriquecer con specs técnicas');
}

main().catch(console.error);
