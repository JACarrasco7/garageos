/**
 * Audit current vehicle dataset
 * Count brands, models, generations, engines
 */

const fs = require('fs');
const path = require('path');

const jsonDir = path.join(__dirname, '..', 'database', 'json');
const files = fs.readdirSync(jsonDir).filter(f => f.endsWith('.js') && f !== 'vehicle_database.js');

let totalModels = 0;
let totalGenerations = 0;
let totalEngines = 0;
let brandStats = [];

files.forEach(file => {
  const filePath = path.join(jsonDir, file);
  const content = fs.readFileSync(filePath, 'utf-8');

  // Parse the JS export default
  const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');

  try {
    const data = JSON.parse(jsonStr);

    Object.entries(data).forEach(([brand, models]) => {
      let modelCount = 0;
      let genCount = 0;
      let engineCount = 0;

      Object.entries(models).forEach(([modelName, model]) => {
        modelCount++;

        if (model.generations) {
          model.generations.forEach(gen => {
            genCount++;
            if (gen.engines) {
              engineCount += gen.engines.length;
            }
          });
        }
      });

      totalModels += modelCount;
      totalGenerations += genCount;
      totalEngines += engineCount;

      const brandName = brand.replace(/"/g, '');
      brandStats.push({
        brand: brandName,
        models: modelCount,
        generations: genCount,
        engines: engineCount,
        fileSize: fs.statSync(filePath).size
      });
    });
  } catch (e) {
    console.log(`Error parsing ${file}: ${e.message}`);
  }
});

console.log('=== VEHICLE DATASET AUDIT ===\n');
console.log(`Total brands: ${brandStats.length}`);
console.log(`Total models: ${totalModels}`);
console.log(`Total generations: ${totalGenerations}`);
console.log(`Total engines: ${totalEngines}\n`);

console.log('=== PER BRAND ===');
brandStats.sort((a, b) => b.models - a.models).forEach(s => {
  console.log(`${s.brand.padEnd(20)} ${s.models} models, ${s.generations} gens, ${s.engines} engines, ${(s.fileSize/1024).toFixed(1)} KB`);
});

// Check what data fields exist
console.log('\n=== DATA FIELDS AUDIT ===');
let fieldsCount = {
  dimensions: 0,
  safety: 0,
  emissions: 0,
  consumption: 0,
  torque: 0,
  power_details: 0,
  eco_label: 0,
  euro_standard: 0,
  platforms: 0,
  type_codes: 0
};

files.forEach(file => {
  const content = fs.readFileSync(path.join(jsonDir, file), 'utf-8');
  Object.keys(fieldsCount).forEach(field => {
    if (content.includes(`"${field}"`) || content.includes(`"${field}":`)) {
      // Count actual occurrences, not just file presence
      const regex = new RegExp(`"${field}":`, 'g');
      const matches = content.match(regex);
      fieldsCount[field] += matches ? matches.length : 0;
    }
  });
});

Object.entries(fieldsCount).sort((a, b) => b[1] - a[1]).forEach(([field, count]) => {
  console.log(`${field.padEnd(20)} ${count} occurrences`);
});
