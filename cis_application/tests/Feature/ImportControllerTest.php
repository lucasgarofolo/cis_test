<?php

namespace Tests\Feature;

use App\Models\Aspect;
use App\Models\Module;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    use RefreshDatabase;

    private function csvFor(string $code, string $name): UploadedFile
    {
        $header = $this->csvRow(['H0', 'H1', 'H2', 'H3']);
        $moduleRow = $this->csvRow([$code, $name]);

        $medidoRow = array_fill(0, 11, '');
        $medidoRow[3] = 'M';
        $medidoRow[4] = 'Aspecto Medido';
        $medidoRow[6] = 'Sub Item Teste [1,00]';
        $medidoRow[10] = '1,00';

        $julgRow = array_fill(0, 11, '');
        $julgRow[3] = 'J';
        $julgRow[4] = 'Aspecto Julgamento';
        $julgRow[10] = '2,00';

        $judgDesc1 = array_fill(0, 11, '');
        $judgDesc1[5] = '3';
        $judgDesc1[6] = 'Nivel 3';

        $judgDesc2 = array_fill(0, 11, '');
        $judgDesc2[5] = '2';
        $judgDesc2[6] = 'Nivel 2';

        $content = implode("\n", [
            $header,
            $moduleRow,
            $this->csvRow($medidoRow),
            $this->csvRow($julgRow),
            $this->csvRow($judgDesc1),
            $this->csvRow($judgDesc2),
        ]);

        return UploadedFile::fake()->createWithContent('prova.csv', mb_convert_encoding($content, 'ISO-8859-1', 'UTF-8'));
    }

    /** @param array<int, string> $fields */
    private function csvRow(array $fields): string
    {
        while (count($fields) < 11) {
            $fields[] = '';
        }

        return implode(';', $fields);
    }

    public function test_store_requires_module_id(): void
    {
        Module::create(['name' => 'Módulo A', 'code' => 'A', 'order' => 1]);

        $response = $this->post(route('import.store'), [
            'file' => $this->csvFor('A', 'Módulo A'),
        ]);

        $response->assertSessionHasErrors('module_id');
    }

    /** 8-column UTF-8 format: type at col2, max mark at col7, no blank col, judg descriptors with col0 populated */
    private function csvFor8col(string $code, string $name): UploadedFile
    {
        $header = implode(';', ['Sub Criterion ID', 'Sub Criterion Name', 'Aspect Type', 'Aspect - Description', 'Judg Score', 'Extra Aspect Description', 'WSOS Section', 'Max Mark']);

        // Medido aspect: 8 cols, type at col2, sub-items in col5, max at col7
        $medidoRow = implode(';', [$code, $name, 'M', 'Aspecto Medido UTF8', '', 'Sub Item UTF8 [1,00]', '1', '1,00']);

        // Julgamento aspect
        $julgRow = implode(';', [$code, $name, 'J', 'Aspecto Julgamento UTF8', '', '', '2', '2,00']);

        // Judg descriptors: col0 populated (unlike 11-col format), level at col4, text at col5
        $desc3 = implode(';', [$code, $name, '', '', '3', 'Nivel 3 UTF8', '', '']);
        $desc2 = implode(';', [$code, $name, '', '', '2', 'Nivel 2 UTF8', '', '']);

        $content = implode("\n", [$header, $medidoRow, $julgRow, $desc3, $desc2]);

        // UTF-8 with BOM — simulates files saved from modern Excel/editors
        return UploadedFile::fake()->createWithContent('prova.csv', "\xEF\xBB\xBF".$content);
    }

    public function test_import_8col_utf8_format_creates_aspects_and_sub_items(): void
    {
        $module = Module::create(['name' => 'Módulo A', 'code' => 'A1', 'order' => 1]);

        $response = $this->post(route('import.store'), [
            'module_id' => $module->id,
            'file' => $this->csvFor8col('A1', 'Funcionalidades AM'),
        ]);

        $response->assertRedirect(route('import.index'));
        $this->assertSame('Funcionalidades AM', $module->fresh()->name);
        $this->assertSame(2, Aspect::where('module_id', $module->id)->count());

        $medido = Aspect::where('module_id', $module->id)->where('type', 'medido')->first();
        $this->assertNotNull($medido);
        $this->assertSame(1, $medido->subItems()->count());
        $this->assertEqualsWithDelta(1.0, (float) $medido->subItems()->first()->max_score, 0.001);

        $julg = Aspect::where('module_id', $module->id)->where('type', 'julgamento')->first();
        $this->assertNotNull($julg);
        $this->assertSame(2, $julg->subItems()->count());
        $this->assertEqualsWithDelta(2.0, $julg->max_score, 0.001);
    }

    public function test_import_replaces_only_the_selected_module(): void
    {
        $moduleA = Module::create(['name' => 'Módulo A Antigo', 'code' => 'A', 'order' => 1]);
        $moduleB = Module::create(['name' => 'Módulo B', 'code' => 'B', 'order' => 2]);

        $oldAspect = Aspect::factory()->for($moduleA)->create();
        $untouchedAspect = Aspect::factory()->for($moduleB)->create();

        $response = $this->post(route('import.store'), [
            'module_id' => $moduleA->id,
            'file' => $this->csvFor('A', 'Módulo A Novo'),
        ]);

        $response->assertRedirect(route('import.index'));

        $this->assertDatabaseMissing('aspects', ['id' => $oldAspect->id]);
        $this->assertDatabaseHas('aspects', ['id' => $untouchedAspect->id]);
        $this->assertSame('Módulo A Novo', $moduleA->fresh()->name);
        $this->assertSame('A', $moduleA->fresh()->code);
        $this->assertSame(2, Aspect::where('module_id', $moduleA->id)->count());
        $this->assertSame(1, Aspect::where('module_id', $moduleB->id)->count());
    }
}
