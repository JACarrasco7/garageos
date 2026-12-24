const fs = require('fs');

// Update Jaguar with realistic luxury car data
const jaguarData = {
  Jaguar: {
    XE: {
      name: "XE",
      description: "Jaguar XE es un coche sedán de lujo de Jaguar, lanzado en 2015",
      generations: [
        {
          name: "XE (X760)",
          years: { start: 2015, end: 2020 },
          type_codes: ["A1", "A2"],
          platforms: ["Jaguar Land Rover D7a"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Petrol",
              power_range: [247],
              torque: [350],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [175],
              consumption: { urban: [9.5], extra_urban: [6.5], combined: [7.8] },
              eco_label: ["D"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "2.0",
              fuel_type: "Diesel",
              power_range: [180],
              torque: [450],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [145],
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [6.0] },
              eco_label: ["D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport", "Luxury"]
        }
      ]
    },
    XF: {
      name: "XF",
      description: "Jaguar XF es un coche sedán de lujo de Jaguar, lanzado en 2007",
      generations: [
        {
          name: "XF (X250)",
          years: { start: 2007, end: 2015 },
          type_codes: ["A1", "A2"],
          platforms: ["Jaguar Land Rover D3"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Petrol",
              power_range: [340, 420],
              torque: [440, 550],
              transmission: ["6-Speed AT", "8-Speed AT"],
              drive_type: ["awd"],
              emissions: [220, 260],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport", "Luxury", "XFR"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/jaguar.js', 'export default ' + JSON.stringify(jaguarData, null, 2) + ';');
console.log('Jaguar file updated with realistic luxury car data');
