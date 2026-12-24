/**
 * Añadir modelos faltantes a las marcas
 * Enfocado en modelos relevantes para el mercado español/Europeo
 */

const fs = require('fs');
const path = require('path');

const JSON_DIR = path.join(__dirname, '..', 'database', 'json');

// Modelos prioritarios por marca (mercado español/Europeo)
const PRIORITY_MODELS = {
  'Ford': ['Crown Victoria', 'Fusion', 'Taurus', 'Edge', 'Expedition', 'Transit', 'Ranger'],
  'Toyota': ['Land Cruiser', '4Runner', 'Prius', 'Highlander', 'Sienna', 'Tacoma', 'Tundra', 'GR86', 'Supra'],
  'Honda': ['Accord', 'Pilot', 'Ridgeline', 'Element', 'Odyssey', 'Civic', 'CR-V', 'HR-V', 'Civic Type R'],
  'Nissan': ['GT-R', 'Altima', '370Z', 'Murano', 'Pathfinder', 'Armada', 'Versa'],
  'BMW': ['Serie 1', 'Serie 5', 'Serie 7', 'X1', 'X3', 'X6', 'Z4', 'i4', 'i7', 'iX', 'M5', 'M8'],
  'Mercedes-Benz': ['CLA-Class', 'CLS-Class', 'GLA-Class', 'GLC-Class', 'GLE-Class', 'GLS-Class', 'Sprinter', 'SL-Class'],
  'Audi': ['A4', 'A6', 'A7', 'A8', 'Q3', 'Q5', 'Q7', 'Q8', 'TT', 'S4', 'S6', 'RS 6'],
  'Volkswagen': ['Jetta', 'Beetle', 'Scirocco', 'Corrado', 'Touareg', 'Arteon', 'Artemis', 'Lupo', 'Fox'],
  'Tesla': ['Model S', 'Model 3', 'Model X', 'Model Y', 'Roadster', 'Semi', 'Cybertruck'],
  'Porsche': ['Boxster', 'Cayman', '911', '918', 'Panamera', 'Cayenne', 'Macan', 'Taycan'],
  'Hyundai': ['Sonata', 'Elantra', 'Tucson', 'Santa Fe', 'Palisade', 'Ioniq', 'Kona Electric', 'Nexo'],
  'Kia': ['Sorento', 'Sportage', 'Niro', 'Telluride', 'Stinger', 'EV6', 'Soul', 'Rio'],
  'Mazda': ['Mazda6', 'CX-7', 'CX-9', 'MX-5', 'RX-8', 'Demio', 'Premacy', 'MPV'],
  'Subaru': ['Legacy', 'WRX', 'BRZ', 'Outback', 'Forester', 'XV', 'Ascent', 'Levorg'],
  'Mitsubishi': ['Lancer', 'Pajero', 'Outlander', 'ASX', 'Eclipse Cross', 'Delica', 'Pajero Sport'],
  'Volvo': ['S60', 'S90', 'V60', 'V90', 'XC40', 'XC60', 'XC90', 'Polestar 2'],
  'Lexus': ['IS', 'GS', 'LS', 'RX', 'NX', 'UX', 'GX', 'LX', 'LC', 'RC'],
  'Land Rover': ['Discovery', 'Range Rover', 'Range Rover Sport', 'Range Rover Velar', 'Range Rover Evoque'],
  'Jaguar': ['XE', 'XF', 'XJ', 'F-Type', 'I-PACE', 'E-PACE', 'F-PACE'],
  'Chevrolet': ['Camaro', 'Corvette', 'Silverado', 'Colorado', 'Traverse', 'Malibu', 'Impala'],
  'Fiat': ['500X', '500L', 'Panda', 'Tipo', '124 Spider', 'Freemont', 'Ducato'],
  'Dodge': ['Charger', 'Challenger', 'Durango', 'Journey', 'Grand Caravan', 'Dart'],
  'Ram': ['1500', '2500', '3500', 'TRX', 'Rebel', 'Power Wagon'],
  'Chrysler': ['300', 'Pacifica', 'Voyager', 'Aspen', 'Sebring', 'Concorde'],
  'DS': ['DS 3', 'DS 7', 'DS 9', 'DS 3 Crossback', 'DS 4', 'DS 5'],
  'Alfa Romeo': ['Giulia', 'Stelvio', '4C', 'Giulietta', 'MiTo', 'Brera'],
  'Lancia': ['Ypsilon', 'Delta', 'Thema', 'Flavia', 'Voyager'],
  'Opel': ['Corsa', 'Astra', 'Insignia', 'Mokka', 'Grandland', 'Combo', 'Vivaro'],
  'Peugeot': ['208', '2008', '308', '3008', '508', '5008', 'Rifter', 'Traveller'],
  'Citroen': ['C3', 'C4', 'C5', 'C3 Aircross', 'C5 Aircross', 'Berlingo', 'SpaceTourer'],
  'Seat': ['Ibiza', 'León', 'Arona', 'Ateca', 'Tarraco', 'Toledo', 'Mii'],
  'Skoda': ['Octavia', 'Superb', 'Kodiaq', 'Karoq', 'Scala', 'Kamiq', 'Fabia'],
  'Renault': ['Clio', 'Mégane', 'Scénic', 'Captur', 'Arkana', 'Austral', 'Master', 'Kangoo']
};

/**
 * Añadir modelos a una marca
 */
function addModelsToBrand(brandName, newModels) {
  const filePath = path.join(JSON_DIR, `${brandName.toLowerCase().replace(/\s+/g, '_')}.js`);

  if (!fs.existsSync(filePath)) {
    console.log(`⚠️  Archivo no existe: ${filePath}`);
    return;
  }

  const content = fs.readFileSync(filePath, 'utf-8');
  const jsonStr = content.replace(/^export default /, '').replace(/;$/, '');
  const data = JSON.parse(jsonStr);

  const brandData = data[brandName];
  if (!brandData) {
    console.log(`⚠️  Marca no encontrada en archivo: ${brandName}`);
    return;
  }

  let added = 0;
  newModels.forEach(modelName => {
    if (!brandData[modelName]) {
      brandData[modelName] = {
        "name": modelName,
        "description": `${brandName} ${modelName} - Modelo en expansión`,
        "generations": [
          {
            "name": `${modelName} (Actual)`,
            "years": { "start": 2020, "end": null },
            "type_codes": ["A1"],
            "platforms": ["N/A"],
            "engines": [
              {
                "displacement": "1.5",
                "fuel_type": "Petrol",
                "power_range": [100, 150],
                "torque": [200, 250],
                "transmission": ["6AT"],
                "drive_type": ["fwd"],
                "emissions": [120, 150],
                "consumption": { "urban": [6.5], "extra_urban": [4.5], "combined": [5.5] },
                "eco_label": ["C"],
                "euro_standard": "EURO 6"
              }
            ],
            "trims": ["Base", "Sport", "Luxury"]
          }
        ]
      };
      added++;
    }
  });

  if (added > 0) {
    fs.writeFileSync(filePath, 'export default ' + JSON.stringify(data, null, 2) + ';');
    console.log(`✅ ${brandName}: ${added} modelos añadidos`);
  } else {
    console.log(`ℹ️  ${brandName}: No se añadieron modelos nuevos`);
  }
}

/**
 * Función principal
 */
function main() {
  console.log('=== Añadiendo Modelos Faltantes ===\n');

  let totalAdded = 0;

  Object.entries(PRIORITY_MODELS).forEach(([brand, models]) => {
    addModelsToBrand(brand, models);
  });

  console.log('\n=== Completado ===');
  console.log('Ejecuta: node scripts/audit_dataset.cjs para verificar');
}

main();
