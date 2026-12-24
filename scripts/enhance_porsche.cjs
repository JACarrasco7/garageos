const fs = require('fs');

// Update Porsche with more models and detailed specs
const porscheData = {
  Porsche: {
    "911": {
      name: "911",
      description: "Porsche 911 es un coche deportivo icónico de Porsche, lanzado en 1964",
      generations: [
        {
          name: "992 (2019-Present)",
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
              euro_standard: "EURO 6",
              power_details: {
                "Carrera": [379, 450],
                "Carrera S": [450, 517]
              },
              torque_details: {
                "Carrera": [450],
                "Carrera S": [500]
              }
            }
          ],
          trims: ["Carrera", "Carrera S", "Carrera 4", "Carrera 4S", "Targa", "Targa 4", "Targa 4S", "Turbo", "Turbo S", "GT3", "GT3 RS", "Speedster", "Carrera GTS"]
        },
        {
          name: "991 (2012-2019)",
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
          name: "Cayenne (971) (2018-Present)",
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
          trims: ["Base", "S", "Sport Turismo", "Turbo", "Turbo S", "Cayenne GTS", "Cayenne E-Hybrid", "Cayenne Turbo E-Hybrid"]
        },
        {
          name: "Cayenne (955/957) (2002-2018)",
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
          name: "Macan (90B) (2014-2021)",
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
          trims: ["Base", "S", "Sport Turismo", "Turbo", "Macan GTS", "Macan S", "Macan Turbo"]
        },
        {
          name: "Macan (90B Facelift) (2021-Present)",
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
          trims: ["Base", "S", "Sport Turismo", "Turbo", "Macan GTS", "Macan S", "Macan Turbo"]
        }
      ]
    },
    Taycan: {
      name: "Taycan",
      description: "Porsche Taycan es un coche eléctrico de Porsche, lanzado en 2019",
      generations: [
        {
          name: "Taycan (9A0) (2019-Present)",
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
              euro_standard: "EURO 6",
              battery_capacity: "93.4 kWh",
              range: "378-515 km (WLTP)",
              acceleration: "5.5-2.8s (0-100 km/h)"
            }
          ],
          trims: ["Base", "Coupe", "Turbo", "Turbo S", "Cross Turismo", "4D", "Sport Turismo"]
        }
      ]
    },
    Panamera: {
      name: "Panamera",
      description: "Porsche Panamera es un coche sedán de lujo de Porsche, lanzado en 2003",
      generations: [
        {
          name: "Panamera (971) (2017-Present)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["MLB evo"],
          engines: [
            {
              displacement: "2.9",
              fuel_type: "Twin-Turbo Petrol",
              power_range: [454, 640],
              torque: [650, 900],
              transmission: ["8-Speed PDK"],
              drive_type: ["awd"],
              emissions: [230, 320],
              consumption: { urban: [14.0], extra_urban: [10.0], combined: [12.0] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "S E-Hybrid", "Turbo", "Turbo S E-Hybrid", "Turbo S", "GTS", "4.0 E-Hybrid"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/porsche.js', 'export default ' + JSON.stringify(porscheData, null, 2) + ';');
console.log('Porsche file updated with enhanced sports car data');
