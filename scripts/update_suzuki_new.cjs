const fs = require('fs');

// Update Suzuki with more models and detailed specs
const suzukiData = {
  Suzuki: {
    Swift: {
      name: "Swift",
      description: "Suzuki Swift es un coche compacto de Suzuki, lanzado en 2005",
      generations: [
        {
          name: "Swift (SP35)",
          years: { start: 2010, end: 2017 },
          type_codes: ["A1", "A2"],
          platforms: ["SP35"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [82, 138],
              torque: [114, 190],
              transmission: ["5MT", "6MT", "4AT"],
              drive_type: ["fwd"],
              emissions: [105, 145],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "Sport S"]
        }
      ]
    },
    Vitara: {
      name: "Vitara",
      description: "Suzuki Vitara es un SUV compacto de Suzuki, lanzado en 1988",
      generations: [
        {
          name: "Vitara (2015+)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SP25"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "Petrol",
              power_range: [138],
              torque: [180],
              transmission: ["5MT", "6MT", "4AT"],
              drive_type: ["fwd", "awd"],
              emissions: [135],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Premium", "All4"]
        }
      ]
    },
    "S-Cross": {
      name: "S-Cross",
      description: "Suzuki S-Cross es un SUV subcompacto de Suzuki, lanzado en 2013",
      generations: [
        {
          name: "S-Cross (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SP25"],
          engines: [
            {
              displacement: "1.4",
              fuel_type: "Petrol",
              power_range: [138, 152],
              torque: [190, 220],
              transmission: ["5MT", "6MT", "4AT"],
              drive_type: ["fwd", "awd"],
              emissions: [135, 155],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Premium", "All4", "Turbo"]
        }
      ]
    },
    Ignis: {
      name: "Ignis",
      description: "Suzuki Ignis es un SUV subcompacto de Suzuki, lanzado en 2016",
      generations: [
        {
          name: "Ignis (2016-Present)",
          years: { start: 2016, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["SP25"],
          engines: [
            {
              displacement: "1.2",
              fuel_type: "Petrol",
              power_range: [90, 138],
              torque: [150, 190],
              transmission: ["5MT", "6MT", "4AT"],
              drive_type: ["fwd"],
              emissions: [110, 145],
              consumption: { urban: [6.5], extra_urban: [4.8], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Style", "Premium", "All4"]
        }
      ]
    },
    Jimny: {
      name: "Jimny",
      description: "Suzuki Jimny es un coche 4x4 subcompacto de Suzuki, lanzado en 1970",
      generations: [
        {
          name: "Jimny (2018-Present)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["Jimny"],
          engines: [
            {
              displacement: "1.5",
              fuel_type: "Petrol",
              power_range: [107],
              torque: [145],
              transmission: ["5MT", "4AT"],
              drive_type: ["4x4"],
              emissions: [125],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "GL", "GLX", "GR4", "Limited"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/suzuki.js', 'export default ' + JSON.stringify(suzukiData, null, 2) + ';');
console.log('Suzuki updated with 5 models');
