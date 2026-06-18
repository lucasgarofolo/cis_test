<?php

namespace App\Imports;

use App\Enums\AspectType;
use App\Models\Aspect;
use App\Models\Module;
use App\Models\SubItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithStartRow;

class ProvaImport implements ToCollection, WithCustomCsvSettings, WithStartRow
{
    /** @var array{modules: int, aspects: int, sub_items: int} */
    private array $stats = ['modules' => 0, 'aspects' => 0, 'sub_items' => 0];

    public function startRow(): int
    {
        return 2;
    }

    /** @return array<string, string> */
    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ';',
            'enclosure' => '"',
            'input_encoding' => 'ISO-8859-1',
        ];
    }

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            $currentModule = null;
            $currentAspect = null;
            $moduleOrder = 0;
            $aspectOrder = 0;
            $subItemOrder = 0;

            foreach ($rows as $row) {
                $col0 = trim($this->cell($row, 0));
                $col1 = trim($this->cell($row, 1));
                $col3 = trim($this->cell($row, 3));
                $col4 = trim($this->cell($row, 4));
                $col5 = trim($this->cell($row, 5));
                $col6 = $this->cell($row, 6);
                $col10 = trim($this->cell($row, 10));

                $isModule = $col0 !== '' && $col3 === '';
                $isAspect = $col3 === 'M' || $col3 === 'J';
                $isDescJudg = $col3 === '' && $col0 === '' && $col5 !== '' && is_numeric(str_replace(',', '.', $col5));

                if ($isModule) {
                    $currentModule = Module::create([
                        'name' => $col1,
                        'code' => $col0,
                        'order' => ++$moduleOrder,
                    ]);
                    $this->stats['modules']++;
                    $currentAspect = null;
                    $aspectOrder = 0;
                    $subItemOrder = 0;

                } elseif ($isAspect && $currentModule !== null) {
                    $type = $col3 === 'M' ? AspectType::Medido : AspectType::Julgamento;
                    $aspectMaxScore = $col10 !== '' ? (float) str_replace(',', '.', $col10) : null;

                    $currentAspect = Aspect::create([
                        'module_id' => $currentModule->id,
                        'name' => $col4,
                        'type' => $type,
                        'order' => ++$aspectOrder,
                        'max_score' => $aspectMaxScore,
                    ]);
                    $this->stats['aspects']++;
                    $subItemOrder = 0;

                    if ($type === AspectType::Medido && trim($col6) !== '') {
                        foreach (preg_split('/\r\n|\n|\r/', $col6) as $line) {
                            $line = trim($line);
                            if (preg_match('/^(.+?)\s*\[([0-9,\.]+)\]\s*;?\s*$/', $line, $matches)) {
                                SubItem::create([
                                    'aspect_id' => $currentAspect->id,
                                    'description' => trim($matches[1]),
                                    'max_score' => (float) str_replace(',', '.', $matches[2]),
                                    'order' => ++$subItemOrder,
                                ]);
                                $this->stats['sub_items']++;
                            }
                        }
                    }

                } elseif ($isDescJudg && $currentAspect?->type === AspectType::Julgamento) {
                    SubItem::create([
                        'aspect_id' => $currentAspect->id,
                        'description' => trim($col6),
                        'max_score' => (float) str_replace(',', '.', $col5),
                        'order' => ++$subItemOrder,
                    ]);
                    $this->stats['sub_items']++;
                }
            }
        });
    }

    /** @return array{modules: int, aspects: int, sub_items: int} */
    public function getStats(): array
    {
        return $this->stats;
    }

    private function cell(Collection $row, int $index): string
    {
        return (string) ($row[$index] ?? '');
    }
}
