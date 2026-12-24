const fs = require('fs');

// Update Ford with more models and detailed specs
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
              consumption: { urban: [7.0], extra_urban: [5.0], combined: [5.8] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            },
            {
              displacement: "2.0",
              fuel_type: "EcoBoost",
              power_range: [250, 270],
              torque: [350, 380],
              transmission: ["6AT"],
              drive_type: ["fwd"],
              emissions: [185, 210],
              consumption: { urban: [9.0], extra_urban: [6.5], combined: [7.5] },
              eco_label: ["D", "E"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SE", "SEL", "ST", "RS", "Titanium"]
        },
        {
          name: "Focus (C)",
          years: { start: 2012, end: 2018 },
          type_codes: ["A1", "A2"],
          platforms: ["CD"],
          engines: [
            {
              displacement: "1.6",
              fuel_type: "Ti-VCT",
              power_range: [120, 150],
              torque: [170, 200],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [130, 160],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.2] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SE", "SEL", "Titanium", "RS"]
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
              euro_standard: "EURO 6",
              power_details: {
                "2.3 EcoBoost": [310],
                "2.3 EcoBoost Performance Package": [330],
                "2.3 EcoBoost HP": [450]
              }
            },
            {
              displacement: "5.0",
              fuel_type: "V8 Coyote",
              power_range: [450, 526],
              torque: [560, 650],
              transmission: ["6MT", "10AT"],
              drive_type: ["rwd"],
              emissions: [320, 380],
              consumption: { urban: [14.0], extra_urban: [9.5], combined: [12.0] },
              eco_label: ["G", "H"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["EcoBoost", "GT", "Mach 1", "Dark Horse", "50th Anniversary", "Shelby GT350", "Shelby GT500"]
        }
      ]
    },
    Fiesta: {
      name: "Fiesta",
      description: "Ford Fiesta es un coche subcompacto de Ford, lanzado en 1976",
      generations: [
        {
          name: "Fiesta (CB)",
          years: { start: 2017, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CD4"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "EcoBoost",
              power_range: [100, 135],
              torque: [170, 200],
              transmission: ["5MT", "6MT", "6AT"],
              drive_type: ["fwd"],
              emissions: [115, 145],
              consumption: { urban: [6.0], extra_urban: [4.5], combined: [5.0] },
              eco_label: ["B", "C"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SE", "SEL", "Titanium", "ST"]
        }
      ]
    },
    Puma: {
      name: "Puma",
      description: "Ford Puma es un SUV subcompacto de Ford, lanzado en 2020",
      generations: [
        {
          name: "Puma (2020-Present)",
          years: { start: 2020, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["CD4"],
          engines: [
            {
              displacement: "1.0",
              fuel_type: "EcoBoost",
              power_range: [150],
              torque: [230],
              transmission: ["6AT"],
              drive_type: ["fwd"],
              emissions: [145],
              consumption: { urban: [7.5], extra_urban: [5.5], combined: [6.5] },
              eco_label: ["C", "D"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "SE", "SEL", "Titanium", "ST"]
        }
      ]
    },
    Bronco: {
      name: "Bronco",
      description: "Ford Bronco es un SUV todoterreno de Ford, lanzado en 1966",
      generations: [
        {
          name: "Bronco (2021-Present)",
          years: { start: 2021, end: null },
          type_codes: ["A1", "A2"],
          platforms: ["BX"],
          engines: [
            {
              displacement: "2.3",
              fuel_type: "EcoBoost",
              power_range: [270, 300],
              torque: [310, 390],
              transmission: ["10AT"],
              drive_type: ["4x4"],
              emissions: [230, 280],
              consumption: { urban: [12.0], extra_urban: [9.0], combined: [10.5] },
              eco_label: ["F", "G"],
              euro_standard: "EURO 6"
            }
          ],
          trims: ["Base", "S", "Badlands", "Outer Banks", "First Edition", "Heritage"]
        }
      ]
    }
  }
};

fs.writeFileSync('database/json/ford.js', 'export default ' + JSON.stringify(fordData, null, 2) + ';');
console.log('Ford updated with 5 models and more engines');
