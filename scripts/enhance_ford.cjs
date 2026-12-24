const fs = require('fs');

// Update Ford with more models and detailed specs
const fordData = {
  Ford: {
    Focus: {
      name: "Focus",
      description: "Ford Focus es un coche familiar compacto de Ford, lanzado en 1998",
      generations: [
        {
          name: "C (2018-Present)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CD4"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "EcoBoost",
              power_range: [100, 182],
              torque: [170, 240],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 165],
              consumption: { urban: [6.5], extra_urban: [4.5], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6",
              power_details: {
                "1.0 EcoBoost": [100],
                "1.0 EcoBoost ST": [125],
                "1.5 EcoBoost": [150, 182]
              }
            },
            {
              displacement: "1.5",
              fuel_type: "EcoBoost",
              power_range: [150, 182],
              torque: [200, 240],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [135, 165],
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [6.0] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Comfort", "High", "R-Line", "ST", "RS", "Titanium", "Active"]
        },
        {
          name: "C (2012-2018)",
          years: { start: 2012, end: 2018 },
          type_codes: ["A1", "A2"],
          platforms: ["CD4"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "EcoBoost",
              power_range: [100, 125],
              torque: [170, 200],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.5], extra_urban: [4.5], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Trend", "Sport", "Titanium", "ST", "RS"]
        }
      ]
    },
    Mustang: {
      name: "Mustang",
      description: "Ford Mustang es un coche deportivo de Ford, lanzado en 1964",
      generations: [
        {
          name: "S650 (2015-Present)",
          years: { start: 2015, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["S650"],
          engines: [
            {
              displacement: "2.3",
              fuel_type: "EcoBoost",
              power_range: [310, 450],
              torque: [350, 510],
              transmission: ["6MT", "10AT"],
              drive_type: ["rwd"],
              emissions: [220, 280],
              consumption: { urban: [11.0], extra_urban: [7.5], combined: [9.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6",
              power_details: {
                "EcoBoost": [310],
                "EcoBoost Performance Package": [350],
                "GT": [435],
                "Mach 1": [450],
                "Dark Horse": [470],
                "Shelby GT350": [526],
                "Shelby GT500": [760]
              }
            }
          ],
          trims: ["EcoBoost", "EcoBoost Performance Package", "GT", "Mach 1", "Dark Horse", "Shelby GT350", "Shelby GT500", "50th Anniversary", "60th Anniversary"]
        }
      ]
    },
    Fiesta: {
      name: "Fiesta",
      description: "Ford Fiesta es un coche compacto de Ford, lanzado en 1976",
      generations: [
        {
          name: "Mk7 (2017-Present)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CD4"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "EcoBoost",
              power_range: [100, 150],
              torque: [170, 230],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.5], extra_urban: [4.5], combined: [5.5] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Titanium", "ST", "Vignale"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/ford.js', 'export default ' + JSON.stringify(fordData, null, 2) + ';');
console.log('Ford file updated with enhanced American car data');
