/**
 * Integración con Auto.dev API
 * https://www.auto.dev/
 *
 * Starter Plan: $0/mes con 1000 llamadas gratis
 * Datos: VIN decoding, vehicle specifications, equipment, colors, MSRP
 */

const axios = require('axios');
const fs = require('fs');
const path = require('path');

// Configuración
const AUTODEV_API_KEY = process.env.AUTODEV_API_KEY || 'YOUR_API_KEY_HERE';
const BASE_URL = 'https://auto.dev/api/v1';
const OUTPUT_DIR = path.join(__dirname, '..', 'database', 'json');

// Headers para la API
const headers = {
  'Authorization': `Bearer ${AUTODEV_API_KEY}`,
  'Content-Type': 'application/json'
};

/**
 * Obtener todas las marcas
 */
async function getAllMakes() {
  try {
    console.log('Obteniendo makes de Auto.dev...');
    const response = await axios.get(`${BASE_URL}/makes`, { headers });
    return response.data;
  } catch (error) {
    console.error('Error obteniendo makes:', error.message);
    return null;
  }
}

/**
 * Obtener modelos por marca
 */
async function getModelsByMake(make) {
  try {
    console.log(`Obteniendo modelos para ${make}...`);
    const response = await axios.get(`${BASE_URL}/models`, {
      headers,
      params: { make }
    });
    return response.data;
  } catch (error) {
    console.error(`Error obteniendo modelos para ${make}:`, error.message);
    return null;
  }
}

/**
 * Obtener especificaciones por VIN
 */
async function getSpecificationsByVin(vin) {
  try {
    console.log(`Obteniendo specs para VIN ${vin}...`);
    const response = await axios.get(`${BASE_URL}/vin/${vin}`, { headers });
    return response.data;
  } catch (error) {
    console.error(`Error obteniendo specs para VIN ${vin}:`, error.message);
    return null;
  }
}

/**
 * Obtener especificaciones por año/make/model
 */
async function getSpecifications(year, make, model) {
  try {
    console.log(`Obteniendo specs para ${year} ${make} ${model}...`);
    const response = await axios.get(`${BASE_URL}/specifications`, {
      headers,
      params: { year, make, model }
    });
    return response.data;
  } catch (error) {
    console.error(`Error obteniendo specs:`, error.message);
    return null;
  }
}

/**
 * Transformar datos de Auto.dev al formato GarageOS
 */
function transformToGarageOS(data) {
  const result = {
    dimensions: {
      length: data.lengthMm ? data.lengthMm / 1000 : null,
      width: data.widthMm ? data.widthMm / 1000 : null,
      height: data.heightMm ? data.heightMm / 1000 : null,
      wheelbase: data.wheelbaseMm ? data.wheelbaseMm / 1000 : null,
      curb_weight: data.curbWeightKg || null,
      fuel_tank: data.fuelTankCapacityLiters || null,
      boot_capacity: data.luggageCapacitySeating5Liters || null
    },
    performance: {
      0_100_kmh: data.zeroToHundredSeconds || null,
      top_speed: data.topSpeedKph || null,
      drag_coefficient: data.dragCoefficient || null
    },
    safety: {
      airbags: data.airbagCount || null,
      abs: data.hasAbs || false,
      esp: data.hasEsp || false,
      lane_assist: data.hasLaneAssist || false,
      adaptive_cruise_control: data.hasAdaptiveCruiseControl || false
    }
  };

  return result;
}

/**
 * Función principal
 */
async function main() {
  console.log('=== Integración Auto.dev API ===\n');

  if (!AUTODEV_API_KEY || AUTODEV_API_KEY === 'YOUR_API_KEY_HERE') {
    console.log('⚠️  Necesitas obtener una API key de Auto.dev');
    console.log('   Visita: https://www.auto.dev/pricing');
    console.log('   Starter Plan: $0 con 1000 llamadas/mes');
    console.log('   O agrega AUTODEV_API_KEY al .env');
    return;
  }

  // Obtener makes
  const makes = await getAllMakes();
  if (makes) {
    console.log('Makes disponibles:', makes.length);
  }

  // Ejemplo: obtener specs para Ford Focus 2024
  const specs = await getSpecifications(2024, 'Ford', 'Focus');
  if (specs) {
    console.log('Specs obtenidas:', JSON.stringify(specs, null, 2).substring(0, 500));
  }
}

main().catch(console.error);
