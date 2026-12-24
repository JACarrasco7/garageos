const fs = require('fs');

// Update Audi with realistic German car data
const audiData = {
  Audi: {
    A3: {
      name: "A3",
      description: "Audi A3 es un coche compacto de Audi, lanzado en 1996",
      generations: [
        {
          name: "A3 (8V)",
          years: { start: 2013, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "TSI",
              power_range: [122, 190],
              torque: [200, 258],
              transmission: ["5MT", "6MT", "6AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [115, 145],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Sportback", "S line", "Sport", "Prestige", "S3", "RS3"]
        }
      ]
    },
    Q5: {
      name: "Q5",
      description: "Audi Q5 es un SUV compacto de Audi, lanzado en 2008",
      generations: [
        {
          name: "Q5 (FY)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MLB evo"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TDI",
              power_range: [150, 225],
              torque: [320, 450],
              transmission: ["7AT", "S tronic"],
              drive_type: ["fwd", "quattro"],
              emissions: [145, 195],
              consumption: { urban: [8.0], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "S line", "Prestige", "SQ5", "RS Q5"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/audi.js', 'export default ' + JSON.stringify(audiData, null, 2) + ';');
console.log('Audi file updated with realistic German car data');
