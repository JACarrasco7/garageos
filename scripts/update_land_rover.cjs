const fs = require('fs');

// Update Land Rover with realistic SUV data
const landRoverData = {
  "Land Rover": {
    "Range Rover": {
      name: "Range Rover",
      description: "Land Rover Range Rover es un SUV de lujo de Land Rover, lanzado en 1970",
      generations: [
        {
          name: "L460 (2022+)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["LR09"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Petrol",
              power_range: [362, 523],
              torque: [500, 600],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [240, 260],
              consumption: { urban: [12.0], extra_urban: [9.0], combined: [10.5] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "4.4",
              fuel_type: "Diesel",
              power_range: [258, 338],
              torque: [600, 700],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [200, 220],
              consumption: { urban: [10.0], extra_urban: [7.5], combined: [9.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "3.0",
              fuel_type: "Hybrid",
              power_range: [395, 536],
              torque: [600, 700],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [180, 200],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [8.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "R-Dynamic", "HSE", "Autobiography", "SVAutobiography"]
        }
      ]
    },
    Defender: {
      name: "Defender",
      description: "Land Rover Defender es un SUV todoterreno de Land Rover, lanzado en 1990",
      generations: [
        {
          name: "Defender (2020+)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["FM90"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Petrol",
              power_range: [395, 500],
              torque: [600, 700],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [250, 300],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "3.0",
              fuel_type: "Diesel",
              power_range: [258, 338],
              torque: [600, 700],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [200, 220],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "X", "X Dynamic", "SE", "SV"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/land_rover.js', 'export default ' + JSON.stringify(landRoverData, null, 2) + ';');
console.log('Land Rover file updated with realistic SUV data');
