/**
 * Script to search for free vehicle technical data APIs
 * and integrate them into the GarageOS vehicle database
 */

import axios from 'axios';

// List of potential free APIs for vehicle technical data
const FREE_APIS = [
  {
    name: 'NHTSA Vehicle API',
    url: 'https://vpic.nhtsa.dot.gov/api/vehicles',
    description: 'Free US National Highway Traffic Safety Administration API',
    endpoints: [
      '/MakeAll.json',
      '/ModelYearsByMake/ModelYear/2024',
      '/GetModelsByMakeModelYear/Make/FORD/Model/CORSA/Year/2024',
      '/GetFullVehicleInfoByVIN/{vin}',
      '/GetVehicleTypesByMakeModelYear/Make/FORD/Model/MUSTANG/Year/2024'
    ],
    rate_limit: 'No limit',
    auth_required: false,
    data_available: [
      'Vehicle specifications',
      'Safety ratings',
      'Recalls',
      'VIN decoding'
    ]
  },
  {
    name: 'Car API',
    url: 'https://car-api2.p.rapidapi.com',
    description: 'Vehicle specifications API (requires RapidAPI key)',
    endpoints: [
      '/api/v1/models',
      '/api/v1/trims',
      '/api/v1/makes',
      '/api/v1/vehicles',
      '/api/v1/specifications'
    ],
    rate_limit: '100 requests/day free',
    auth_required: true,
    data_available: [
      'Make/Model data',
      'Vehicle specifications',
      'Trim information',
      'Engine specs'
    ]
  },
  {
    name: 'Vehicle Specs API',
    url: 'https://vehicle-specs-api.p.rapidapi.com',
    description: 'Comprehensive vehicle specifications',
    endpoints: [
      '/vehicles',
      '/makes',
      '/models',
      '/specs'
    ],
    rate_limit: 'Free tier available',
    auth_required: true,
    data_available: [
      'Technical specifications',
      'Engine details',
      'Dimensions',
      'Performance data'
    ]
  },
  {
    name: 'OpenCarData',
    url: 'https://github.com/OpenCarData',
    description: 'Open source vehicle data project',
    endpoints: [],
    rate_limit: 'N/A',
    auth_required: false,
    data_available: [
      'Open vehicle database',
      'Community maintained'
    ]
  },
  {
    name: 'CarQuery',
    url: 'https://www.carqueryapi.com',
    description: 'Free vehicle API with make/model data',
    endpoints: [
      '/api/0.4/?cmd=getTrims',
      '/api/0.4/?cmd=getMakes',
      '/api/0.4/?cmd=getModelYears'
    ],
    rate_limit: 'No limit',
    auth_required: false,
    data_available: [
      'Vehicle makes',
      'Models',
      'Years',
      'Trims'
    ]
  }
];

// Function to test NHTSA API
async function testNHTSA() {
  try {
    console.log('Testing NHTSA Vehicle API...');

    // Get all makes
    const response = await axios.get('https://vpic.nhtsa.dot.gov/api/vehicles/GetAllMakes?format=json');

    console.log('NHTSA API Response (first 10 makes):');
    const makes = response.data?.Results?.slice(0, 10) || [];
    console.log(JSON.stringify(makes, null, 2));

    // Get Ford models
    const fordResponse = await axios.get('https://vpic.nhtsa.dot.gov/api/vehicles/GetModelsForMake/Ford?format=json');
    console.log('\nFord Models:');
    console.log(JSON.stringify(fordResponse.data?.Results?.slice(0, 5), null, 2));

    return response.data;
  } catch (error) {
    console.error('Error testing NHTSA API:', error.message);
    return null;
  }
}

// Function to test CarQuery API
async function testCarQuery() {
  try {
    console.log('Testing CarQuery API...');

    const response = await axios.get('https://www.carqueryapi.com/api/0.4/?cmd=getTrims&year=2024&sold_in_us=1&make=Ford&model=Mustang');

    console.log('CarQuery API Response:');
    console.log(JSON.stringify(response.data, null, 2));

    return response.data;
  } catch (error) {
    console.error('Error testing CarQuery API:', error.message);
    return null;
  }
}

// Main function
async function main() {
  console.log('=== Vehicle Technical Data API Research ===\n');

  console.log('Available Free APIs:');
  FREE_APIS.forEach(api => {
    console.log(`\n${api.name}`);
    console.log(`  URL: ${api.url}`);
    console.log(`  Description: ${api.description}`);
    console.log(`  Auth Required: ${api.auth_required}`);
    console.log(`  Data Available: ${api.data_available.join(', ')}`);
  });

  console.log('\n=== Testing APIs ===\n');

  await testNHTSA();
  await testCarQuery();

  console.log('\n=== Recommendations ===');
  console.log('1. Use NHTSA API for US vehicle data (free, no auth)');
  console.log('2. Use CarQuery for make/model data (free, no auth)');
  console.log('3. Consider RapidAPI options for more detailed specs (requires key)');
  console.log('4. Combine multiple sources for complete dataset');
}

main().catch(console.error);
