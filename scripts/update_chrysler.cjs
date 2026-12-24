const fs = require('fs');

// Update Chrysler with more models and detailed specs
const chryslerData = {
  Chrysler: {
    "300": {
      name: "300",
      description: "Chrysler 300 es un coche sedán de lujo de Chrysler, lanzado en 2005",
      generations: [
        {
          name: "300 (LX)",
          years: { start: 2005, end: 2010 },
          type_codes: ["A1", "A2"],
          platforms: ["LJ"],
          engines: [
            {
              displacement: "3.5",
              fuel_type: "Petrol",
              power_range: [250, 300],
              torque: [340, 400],
              transmission: ["5-Speed AT", "6-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [220, 260],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.0] },
              eco_label: ["E"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "5.7",
              fuel_type: "Petrol",
              power_range: [340, 420],
              torque: [450, 550],
              transmission: ["5-Speed AT", "6-Speed AT"],
              drive_type: ["fwd", "awd"],
              emissions: [280, 340],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport", "Luxury", "Limited", "300C"]
        }
      ]
    },
    Pacifica: {
      name: "Pacifica",
      description: "Chrysler Pacifica es una minivan de Chrysler, lanzada en 2001",
      generations: [
        {
          name: "Pacifica (2022-Present)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["STLA Large"],
          engines: [
            {
              displacement: "3.6",
              fuel_type: "Hybrid",
              power_range: [325],
              torque: [500],
              transmission: ["8-Speed AT"],
              drive_type: ["fwd"],
              emissions: [150],
              consumption: { urban: [11.0], extra_urban: [8.0], combined: [9.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["L", "LX", "EX", "Limited", "Touring", "GT"]
        }
      ]
    },
    Voyager: {
      name: "Voyager",
      description: "Chrysler Voyager es una minivan de Chrysler, lanzada en 1983",
      generations: [
        {
          name: "Voyager (2022-Present)",
          years: { start: 2022, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["STLA Small"],
          engines: [
            {
              displacement: "3.6",
              fuel_type: "Petrol",
              power_range: [283],
              torque: [350],
              transmission: ["9-Speed AT"],
              drive_type: ["fwd"],
              emissions: [220],
              consumption: { urban: [12.0], extra_urban: [8.5], combined: [10.0] },
              eco_label: ["E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport", "Limited"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/chrysler.js', 'export default ' + JSON.stringify(chryslerData, null, 2) + ';');
console.log('Chrysler updated with 3 models');
