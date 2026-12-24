const fs = require('fs');

// Update Toyota with realistic Japanese car data
const toyotaData = {
  Toyota: {
    Corolla: {
      name: "Corolla",
      description: "Toyota Corolla es un coche familiar compacto de Toyota, lanzado en 1966",
      generations: [
        {
          name: "Corolla (E210)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["TNGA-C"],
          engines: [
            {
              displacement: "1.8",
              fuel_type: "Petrol",
              power_range: [139, 169],
              torque: [175, 220],
              transmission: ["6MT", "6AT", "CVT"],
              drive_type: ["fwd"],
              emissions: [135, 165],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.2] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "LE", "SE", "XLE", "XSE", "Nightshade", "GR Corolla"]
        }
      ]
    },
    Camry: {
      name: "Camry",
      description: "Toyota Camry es un coche familiar medio de Toyota, lanzado en 1982",
      generations: [
        {
          name: "Camry (XV50)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["TNGA-K"],
          engines: [
            {
              displacement: "2.5",
              fuel_type: "Petrol",
              power_range: [203, 268],
              torque: [250, 330],
              transmission: ["6MT", "8AT", "CVT"],
              drive_type: ["fwd"],
              emissions: [175, 220],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "LE", "SE", "XLE", "XSE", "TRD", "Limited"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/toyota.js', 'export default ' + JSON.stringify(toyotaData, null, 2) + ';');
console.log('Toyota file updated with realistic Japanese car data');
