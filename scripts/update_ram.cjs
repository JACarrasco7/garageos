const fs = require('fs');

// Update Ram with more models and detailed specs
const ramData = {
  Ram: {
    "1500": {
      name: "1500",
      description: "Ram 1500 es una camioneta pickup de Ram, lanzada en 1981",
      generations: [
        {
          name: "Ram 1500 (DS)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["FFV"],
          engines: [
            {
              displacement: "3.6",
              fuel_type: "Petrol",
              power_range: [305, 395],
              torque: [410, 550],
              transmission: ["8-Speed AT", "6-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [250, 320],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Petrol",
              power_range: [395, 545],
              torque: [550, 700],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [320, 380],
              consumption: { urban: [16.0], extra_urban: [12.0], combined: [14.0] },
              eco_label: ["G"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "6.4",
              fuel_type: "Petrol",
              power_range: [535, 685],
              torque: [700, 900],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [380, 450],
              consumption: { urban: [18.0], extra_urban: [14.0], combined: [16.0] },
              eco_label: ["H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Big Horn", "Laramie", "Limited", "Rebel", "TRX"]
        }
      ]
    },
    "2500": {
      name: "2500",
      description: "Ram 2500 es una camioneta pickup de alta capacidad de Ram, lanzada en 1994",
      generations: [
        {
          name: "Ram 2500 (DS)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["FFV"],
          engines: [
            {
              displacement: "6.4",
              fuel_type: "Petrol",
              power_range: [685, 800],
              torque: [900, 1000],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [450, 520],
              consumption: { urban: [18.0], extra_urban: [14.0], combined: [16.0] },
              eco_label: ["H"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Diesel",
              power_range: [370, 410],
              torque: [1000, 1200],
              transmission: ["6-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [280, 320],
              consumption: { urban: [12.0], extra_urban: [9.0], combined: [10.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Laramie", "Limited", "Power Wagon", "TRX"]
        }
      ]
    },
    "3500": {
      name: "3500",
      description: "Ram 3500 es una camioneta pickup de alta capacidad de carga de Ram, lanzada en 1994",
      generations: [
        {
          name: "Ram 3500 (DS)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["FFV"],
          engines: [
            {
              displacement: "6.4",
              fuel_type: "Petrol",
              power_range: [685, 800],
              torque: [900, 1000],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [450, 520],
              consumption: { urban: [18.0], extra_urban: [14.0], combined: [16.0] },
              eco_label: ["H"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Diesel",
              power_range: [370, 410],
              torque: [1000, 1200],
              transmission: ["6-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [280, 320],
              consumption: { urban: [12.0], extra_urban: [9.0], combined: [10.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Laramie", "Limited", "Power Wagon", "TRX"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/ram.js', 'export default ' + JSON.stringify(ramData, null, 2) + ';');
console.log('Ram updated with 3 models');
