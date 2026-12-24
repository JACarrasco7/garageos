const fs = require('fs');

// Update Skoda with more models and detailed specs
const skodaData = {
  Skoda: {
    Octavia: {
      name: "Octavia",
      description: "Skoda Octavia es un coche familiar compacto de Skoda, lanzado en 1996",
      generations: [
        {
          name: "Octavia (MQB)",
          years: { start: 2013, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.6",
              fuel_type: "Petrol",
              power_range: [110, 150],
              torque: [200, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd", "4x4"],
              emissions: [140, 165],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "2.0",
              fuel_type: "TDI",
              power_range: [150, 190],
              torque: [300, 400],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd", "4x4"],
              emissions: [125, 155],
              consumption: { urban: [5.5], extra_urban: [4.0], combined: [4.8] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Ambiente", "Style", "Sport", "Ambiente Plus", "Style Plus", "Monte Carlo", "Laurin & Klement"]
        }
      ]
    },
    Superb: {
      name: "Superb",
      description: "Skoda Superb es un coche familiar de gran tamaño de Skoda, lanzado en 2001",
      generations: [
        {
          name: "Superb (2015-Present)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MQB"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "TDI",
              power_range: [190, 280],
              torque: [400, 550],
              transmission: ["6AT", "7AT", "DSG"],
              drive_type: ["fwd", "4x4"],
              emissions: [135, 185],
              consumption: { urban: [7.5], extra_urban: [5.0], combined: [6.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Ambiente", "Style", "Ambiente Plus", "Style Plus", "Laurin & Klement", "Sportline"]
        }
      ]
    },
    "Kamiq": {
      name: "Kamiq",
      description: "Skoda Kamiq es un SUV subcompacto de Skoda, lanzado en 2019",
      generations: [
        {
          name: "Kamiq (2019-Present)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "TSI",
              power_range: [110, 150],
              torque: [200, 250],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Ambiente", "Style", "Ambiente Plus", "Style Plus"]
        }
      ]
    },
    Karoq: {
      name: "Karoq",
      description: "Skoda Karoq es un SUV compacto de Skoda, lanzado en 2017",
      generations: [
        {
          name: "Karoq (2017-Present)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MQB A0"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "TSI",
              power_range: [110, 190],
              torque: [200, 320],
              transmission: ["5MT", "6MT", "6AT", "DSG"],
              drive_type: ["fwd", "4x4"],
              emissions: [125, 165],
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [5.8] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Ambiente", "Style", "Ambiente Plus", "Style Plus", "Sportline"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/skoda.js', 'export default ' + JSON.stringify(skodaData, null, 2) + ';');
console.log('Skoda file updated with 4 models');
