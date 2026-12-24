const fs = require('fs');

// Update Volkswagen with realistic German car data
const volkswagenData = {
  Volkswagen: {
    Golf: {
      name: "Golf",
      description: "Volkswagen Golf es un coche familiar compacto de Volkswagen, lanzado en 1974",
      generations: [
        {
          name: "Golf (MK7)",
          years: { start: 2012, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["MQB"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "TSI",
              power_range: [95, 190],
              torque: [200, 320],
              transmission: ["5MT", "6MT", "6AT", "DSG"],
              drive_type: ["fwd", "4MOTION"],
              emissions: [105, 145],
              consumption: { urban: [6.5], extra_urban: [4.5], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Comfort", "High", "R-Line", "GTI", "GTD", "R"]
        }
      ]
    },
    Passat: {
      name: "Passat",
      description: "Volkswagen Passat es un coche familiar medio de Volkswagen, lanzado en 1973",
      generations: [
        {
          name: "Passat (B8)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MLB evo"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TSI",
              power_range: [190, 280],
              torque: [320, 400],
              transmission: ["7AT", "DSG"],
              drive_type: ["fwd", "4MOTION"],
              emissions: [155, 210],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Comfort", "High", "R-Line", "GTS", "R-Line R"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/volkswagen.js', 'export default ' + JSON.stringify(volkswagenData, null, 2) + ';');
console.log('Volkswagen file updated with realistic German car data');
