<?php

namespace Database\Seeders;

use App\Modules\VehicleImport\Models\ImportComparable;
use App\Modules\VehicleImport\Models\ImportContact;
use App\Modules\VehicleImport\Models\ImportInspectionItem;
use App\Modules\VehicleImport\Models\ImportItinerary;
use App\Modules\VehicleImport\Models\VehicleImport;
use Illuminate\Database\Seeder;

class ImportTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $imports = VehicleImport::where('status', 'pending')->limit(3)->get();

        foreach ($imports as $import) {
            $this->seedInspectionItems($import);
            $this->seedComparables($import);
            $this->seedItinerary($import);
            $this->seedContacts($import);
        }
    }

    private function seedInspectionItems(VehicleImport $import): void
    {
        $items = [
            ['section' => 'EXTERIOR', 'order' => 1, 'label' => 'Faros delanteros: sin condensación, sin grietas'],
            ['section' => 'EXTERIOR', 'order' => 2, 'label' => 'Pilotos traseros y antiniebla: encienden bien'],
            ['section' => 'MECÁNICA', 'order' => 16, 'label' => 'Nivel y aspecto del aceite de motor'],
            ['section' => 'INTERIOR', 'order' => 31, 'label' => 'Asientos: tapicería sin roturas ni manchas'],
        ];

        foreach ($items as $item) {
            ImportInspectionItem::create(array_merge($item, ['import_id' => $import->id]));
        }
    }

    private function seedComparables(VehicleImport $import): void
    {
        ImportComparable::create([
            'import_id' => $import->id,
            'portal' => 'Flexicar',
            'motor' => '1.5 TSI DSG',
            'cv' => 150,
            'year' => '2018-2019',
            'km' => 100000,
            'price' => 16500,
            'location' => 'España (varios)',
        ]);
    }

    private function seedItinerary(VehicleImport $import): void
    {
        $segments = [
            ['day' => 'Día 1', 'segment' => 'Trayecto casa -> aeropuerto', 'cost' => 6],
            ['day' => 'Día 1', 'segment' => 'Vuelo/tren al país de origen', 'cost' => 150],
            ['day' => 'Día del cierre', 'segment' => 'Inspección física + firma', 'cost' => 0],
            ['day' => 'Tras llegada', 'segment' => 'ITV española de importación', 'cost' => 125],
        ];

        foreach ($segments as $seg) {
            ImportItinerary::create(array_merge($seg, ['import_id' => $import->id]));
        }
    }

    private function seedContacts(VehicleImport $import): void
    {
        $contacts = [
            ['role' => 'Vendedor', 'name' => 'AlpenDrive', 'notes' => 'Im Gewerbegebiet 1, 83093 Bad Endorf'],
            ['role' => 'ITV', 'notes' => 'Pedir cita antes de volver si es posible'],
            ['role' => 'Gestoría', 'notes' => 'Opcional, solo si no se tramita uno mismo'],
        ];

        foreach ($contacts as $contact) {
            ImportContact::create(array_merge($contact, ['import_id' => $import->id]));
        }
    }
}
