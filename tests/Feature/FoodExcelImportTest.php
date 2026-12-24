<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodExchangeGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class FoodExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleXlsx(): string
    {
        $dir = storage_path('framework/testing');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $path = $dir . DIRECTORY_SEPARATOR . 'test_foods_' . uniqid() . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $sharedStrings = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="12" uniqueCount="12">
  <si><t>Categoría</t></si>
  <si><t>Subcategoría</t></si>
  <si><t>Alimento</t></si>
  <si><t>Estado</t></si>
  <si><t>Tipo de Porción</t></si>
  <si><t>Detalle de Porción</t></si>
  <si><t>Calorías</t></si>
  <si><t>Proteína</t></si>
  <si><t>Carbohidratos</t></si>
  <si><t>Grasas</t></si>
  <si><t>Frutas</t></si>
  <si><t>Toronja</t></si>
  <si><t>Fresco / Crudo</t></si>
  <si><t>1 pieza</t></si>
  <si><t>Media toronja (120g)</t></si>
</sst>
XML;

        $sheet1 = <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetData>
    <row r="1">
      <c r="A1" t="s"><v>0</v></c>
      <c r="B1" t="s"><v>1</v></c>
      <c r="C1" t="s"><v>2</v></c>
      <c r="D1" t="s"><v>3</v></c>
      <c r="E1" t="s"><v>4</v></c>
      <c r="F1" t="s"><v>5</v></c>
      <c r="G1" t="s"><v>6</v></c>
      <c r="H1" t="s"><v>7</v></c>
      <c r="I1" t="s"><v>8</v></c>
      <c r="J1" t="s"><v>9</v></c>
    </row>
    <row r="2">
      <c r="A2" t="s"><v>10</v></c>
      <c r="B2" t="s"><v>10</v></c>
      <c r="C2" t="s"><v>11</v></c>
      <c r="D2" t="s"><v>12</v></c>
      <c r="E2" t="s"><v>13</v></c>
      <c r="F2" t="s"><v>14</v></c>
      <c r="G2"><v>50.4</v></c>
      <c r="H2"><v>1.0</v></c>
      <c r="I2"><v>12.8</v></c>
      <c r="J2"><v>0.1</v></c>
    </row>
  </sheetData>
</worksheet>
XML;

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>');
        $zip->addFromString('xl/sharedStrings.xml', $sharedStrings);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
        $zip->close();

        return $path;
    }

    public function test_admin_can_upload_and_import_foods_excel(): void
    {
        FoodExchangeGroup::create([
            'name' => 'Frutas',
            'short_name' => 'Frutas',
            'slug' => 'frutas',
            'calories_per_eq' => 60,
            'protein_per_eq' => 0,
            'carbs_per_eq' => 15,
            'fat_per_eq' => 0,
            'fiber_per_eq' => 2,
            'color' => '#ec4899',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $coach = User::factory()->create(['role' => 'coach', 'is_active' => true]);

        $xlsxPath = $this->createSampleXlsx();

        try {
            // Coach no puede importar
            $this->actingAs($coach)
                ->post(route('admin.foods.import-excel'), [
                    'excel_file' => new UploadedFile($xlsxPath, 'alimentos.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
                ])
                ->assertForbidden();

            // Admin sí puede importar
            $this->actingAs($admin)
                ->post(route('admin.foods.import-excel'), [
                    'excel_file' => new UploadedFile($xlsxPath, 'alimentos.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
                ])
                ->assertRedirect(route('admin.foods.index'))
                ->assertSessionHas('success');

            $food = Food::where('name', 'Toronja')->first();
            $this->assertNotNull($food);
            $this->assertSame('Media toronja (120g)', $food->portion_detail);
            $this->assertEquals(120.0, (float) $food->gram_weight);
            $this->assertEquals(50.4, (float) $food->calories);
            $this->assertEquals(12.8, (float) $food->carbs);
        } finally {
            @unlink($xlsxPath);
        }
    }
}
