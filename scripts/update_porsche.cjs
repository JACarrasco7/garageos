const fs = require('fs');

const porscheData = {
  Porsche: {
    "911": {
      name: "911",
      description: "Porsche 911 es un coche deportivo icónico de Porsche, lanzado en 1964",
      generations: [
        {
          name: "992 (MkVII)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["992"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [379, 517],
              torque: [450, 500],
              transmission: ["7-Speed PDK", "6-Speed Manual"],
              drive_type: ["rwd", "awd"],
              emissions: [172, 210],
              consumption: { urban: [10.5], extra_urban: [7.2], combined: [8.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Carrera", "Carrera S", "Carrera 4", "Carrera 4S", "Targa", "Targa 4", "Targa 4S", "Turbo", "Turbo S", "GT3", "GT3 RS", "Speedster"]
        },
        {
          name: "991 (MkVI)",
          years: { start: 2012, end: 2019 },
          type_codes: ["A1", "A2"],
          platforms: ["991"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [350, 580],
              torque: [450, 650],
              transmission: ["7-Speed PDK", "6-Speed Manual"],
              drive_type: ["rwd", "awd"],
              emissions: [165, 220],
              consumption: { urban: [10.0], extra_urban: [6.8], combined: [8.0] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Carrera", "Carrera S", "Carrera 4", "Carrera 4S", "Targa", "Targa 4", "Targa 4S", "Turbo", "Turbo S", "GT3", "GT3 RS"]
        }
      ]
    },
    Cayenne: {
      name: "Cayenne",
      description: "Porsche Cayenne es un SUV deportivo de Porsche, lanzado en 2002",
      generations: [
        {
          name: "Cayenne (971)",
          years: { start: 2018, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["971"],
          engines: [
            {
              displacement: "3.0",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [348, 462],
              torque: [500, 650],
              transmission: ["8-Speed PDK"],
              drive_type: ["awd"],
              emissions: [200, 260],
              consumption: { urban: [12.5], extra_urban: [8.5], combined: [10.5] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "4.0",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [462, 670],
              torque: [650, 900],
              transmission: ["8-Speed PDK"],
              drive_type: ["awd"],
              emissions: [260, 320],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport Turismo", "Turbo", "Turbo S", "Cayenne GTS"]
        },
        {
          name: "Cayenne (955/957)",
          years: { start: 2002, end: 2018 },
          type_codes: ["A1", "A2"],
          platforms: ["955", "957"],
          engines: [
            {
              displacement: "3.6",
              fuel_type: "Naturally Aspirated Petrol",
              power_range: [290, 360],
              torque: [360, 450],
              transmission: ["5-Speed Tiptronic", "6-Speed Tiptronic", "8-Speed PDK"],
              drive_type: ["awd"],
              emissions: [220, 280],
              consumption: { urban: [13.0], extra_urban: [9.0], combined: [11.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Sport Turismo", "Turbo", "Turbo S", "GTS"]
        }
      ]
    },
    Macan: {
      name: "Macan",
      description: "Porsche Macan es un SUV compacto de Porsche, lanzado en 2014",
      generations: [
        {
          name: "Macan (90B)",
          years: { start: 2014, end: 2021 },
          type_codes: ["A1", "A2"],
          platforms: ["MLA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [252, 362],
              torque: [350, 500],
              transmission: ["7-Speed PDK"],
              drive_type: ["awd"],
              emissions: [185, 230],
              consumption: { urban: [11.0], extra_urban: [7.5], combined: [9.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "GTS"]
        },
        {
          name: "Macan (90B Facelift)",
          years: { start: 2021, end: null },
          type_codes: ["A2"],
          platforms: ["MLA"],
          engines: [
            {
              displacement: "2.0",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [252, 362],
              torque: [350, 500],
              transmission: ["8-Speed PDK"],
              drive_type: ["awd"],
              emissions: [185, 230],
              consumption: { urban: [11.0], extra_urban: [7.5], combined: [9.0] },
              eco_label: ["E", "F"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "GTS"]
        }
      ]
    },
    Taycan: {
      name: "Taycan",
      description: "Porsche Taycan es un coche eléctrico de Porsche, lanzado en 2019",
      generations: [
        {
          name: "Taycan (9A0)",
          years: { start: 2019, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["J1"],
          engines: [
            {
              displacement: "Dual Motor",
              fuel_type: "Electric",
              power_range: [395, 761],
              torque: [800, 1050],
              transmission: ["Single Speed"],
              drive_type: ["awd"],
              emissions: [0],
              consumption: { urban: [21.0], extra_urban: [16.0], combined: [18.5] },
              eco_label: ["A"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "Coupe", "Turbo", "Turbo S", "Cross Turismo"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/porsche.js', 'export default ' + JSON.stringify(porscheData, null, 2) + ';');
console.log('Porsche file updated with realistic sports car data');
