const fs = require('fs');

// Update Ford with realistic European car data
const fordData = {
  Ford: {
    Focus: {
      name: "Focus",
      description: "Ford Focus es un coche familiar compacto de Ford, lanzado en 1998",
      generations: [
        {
          name: "Focus (C)",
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
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SE", "SEL", "ST", "RS", "Titanium"]
        }
      ]
    },
    Mustang: {
      name: "Mustang",
      description: "Ford Mustang es un coche deportivo de Ford, lanzado en 1964",
      generations: [
        {
          name: "Mustang (S650)",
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
              euro_standard: "EURO 6"
            }
          ],
          trims: ["EcoBoost", "GT", "Mach 1", "Dark Horse", "50th Anniversary", "Shelby GT350", "Shelby GT500"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/ford.js', 'export default ' + JSON.stringify(fordData, null, 2) + ';');
console.log('Ford file updated with realistic European car data');
