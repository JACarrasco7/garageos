const fs = require('fs');

// Audit script to check which brands need more models
const brands = [
  'audi', 'bmw', 'chevrolet', 'chrysler', 'citroen', 'dodge', 'ds', 'fiat',
  'ford', 'honda', 'hyundai', 'jaguar', 'kia', 'lancia', 'land_rover', 'lexus',
  'mazda', 'mercedes-benz', 'mitsubishi', 'nissan', 'opel', 'peugeot', 'porsche',
  'ram', 'renault', 'seat', 'skoda', 'subaru', 'suzuki', 'tesla', 'toyota',
  'volkswagen', 'volvo', 'alfa_romeo'
];

const brandModels = {};

brands.forEach(brand => {
  try {
    const content = fs.readFileSync(`database/json/${brand}.js`, 'utf8');
    const data = JSON.parse(content.replace('export default ', '').replace(/;\s*$/, ''));
    const brandName = Object.keys(data)[0];
    const models = Object.keys(data[brandName]);
    brandModels[brand] = { count: models.length, models: models };
  } catch (e) {
    console.error(`Error reading ${brand}: ${e.message}`);
  }
});

console.log('Brand Model Count:');
console.log('==================');
Object.entries(brandModels).sort((a, b) => b[1].count - a[1].count).forEach(([brand, info]) => {
  console.log(`${brand.padEnd(20)} ${info.count} models: ${info.models.join(', ')}`);
});
