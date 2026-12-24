const fs = require('fs');

// Update Lexus with realistic luxury car data
const lexusData = {
  Lexus: {
    IS: {
      name: "IS",
      description: "Lexus IS es una serie de coches sedán de lujo de Lexus, lanzada en 2005",
      generations: [
        {
          name: "IS (FSP)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GA-F"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Hybrid",
              power_range: [235],
              torque: [350],
              transmission: ["E-CVT"],
              drive_type: ["awd"],
              emissions: [75],
              consumption: { urban: [5.8], extra_urban: [4.2], combined: [4.9] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "3.5",
              fuel_type: "Petrol",
              power_range: [311, 467],
              torque: [400, 550],
              transmission: ["8-Speed AT"],
              drive_type: ["awd"],
              emissions: [220, 230],
              consumption: { urban: [11.0], extra_urban: [8.5], combined: [10.0] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Sport", "Luxury", "F Sport"]
        }
      ]
    },
    ES: {
      name: "ES",
      description: "Lexus ES es una serie de coches sedán de lujo de Lexus, lanzada en 1990",
      generations: [
        {
          name: "ES (XX20)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["GA-K"],
          engines: [
            {
              displacement: "2.5",
              fuel_type: "Hybrid",
              power_range: [215],
              torque: [350],
              transmission: ["E-CVT"],
              drive_type: ["fwd"],
              emissions: [85],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.2] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Luxury", "F Sport", "L"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/lexus.js', 'export default ' + JSON.stringify(lexusData, null, 2) + ';');
console.log('Lexus file updated with realistic luxury car data');
