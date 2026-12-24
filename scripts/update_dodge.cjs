const fs = require('fs');

// Update Dodge with more models and detailed specs
const dodgeData = {
  Dodge: {
    Charger: {
      name: "Charger",
      description: "Dodge Charger es un coche sedán deportivo de Dodge, lanzado en 1966",
      generations: [
        {
          name: "Charger (LX)",
          years: { start: 2006, end: 2010 },
          type_codes: ["A1", "A2"],
          platforms: ["LJ"],
          engines: [
            {
              displacement: "3.5",
              fuel_type: "Petrol",
              power_range: [292, 425],
              torque: [398, 570],
              transmission: ["5-Speed AT", "6-Speed AT", "8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [240, 320],
              consumption: { urban: [13.5], extra_urban: [9.5], combined: [11.5] },
              eco_label: ["F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Petrol",
              power_range: [370, 470],
              torque: [500, 600],
              transmission: ["5-Speed AT", "6-Speed AT", "8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [280, 350],
              consumption: { urban: [15.0], extra_urban: [11.0], combined: [13.0] },
              eco_label: ["G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "SXT", "RT", "R/T", "GT", "Hellcat", "Scat Pack"]
        }
      ]
    },
    Challenger: {
      name: "Challenger",
      description: "Dodge Challenger es un coche deportivo de Dodge, lanzado en 1970",
      generations: [
        {
          name: "Challenger (LX)",
          years: { start: 2008, end: 2023 },
          type_codes: ["A1", "A2"],
          platforms: ["LJ"],
          engines: [
            {
              displacement: "3.6",
              fuel_type: "Petrol",
              power_range: [305, 375],
              torque: [400, 500],
              transmission: ["5-Speed MT", "6-Speed MT", "8-Speed AT"],
              drive_type: ["fwd"],
              emissions: [250, 300],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Petrol",
              power_range: [370, 485],
              torque: [500, 650],
              transmission: ["5-Speed MT", "6-Speed MT", "8-Speed AT"],
              drive_type: ["fwd"],
              emissions: [280, 350],
              consumption: { urban: [15.5], extra_urban: [11.5], combined: [13.5] },
              eco_label: ["G"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "6.4",
              fuel_type: "Petrol",
              power_range: [485, 717],
              torque: [650, 900],
              transmission: ["6-Speed MT", "8-Speed AT"],
              drive_type: ["fwd"],
              emissions: [320, 400],
              consumption: { urban: [17.0], extra_urban: [13.0], combined: [15.0] },
              eco_label: ["H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "SXT", "RT", "R/T", "GT", "Hellcat", "Widebody"]
        }
      ]
    },
    Durango: {
      name: "Durango",
      description: "Dodge Durango es un SUV de tres filas de asientos de Dodge, lanzado en 1998",
      generations: [
        {
          name: "Durango (2011-Present)",
          years: { start: 2011, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MJ"],
          engines: [
            {
              displacement: "3.6",
              fuel_type: "Petrol",
              power_range: [290, 305],
              torque: [350, 370],
              transmission: ["6-Speed AT", "8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [250, 280],
              consumption: { urban: [13.0], extra_urban: [9.0], combined: [11.0] },
              eco_label: ["F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Petrol",
              power_range: [395, 470],
              torque: [550, 650],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [320, 380],
              consumption: { urban: [15.5], extra_urban: [11.5], combined: [13.5] },
              eco_label: ["G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "SXT", "GT", "Limited", "TRX"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/dodge.js', 'export default ' + JSON.stringify(dodgeData, null, 2) + ';');
console.log('Dodge updated with 3 models');
