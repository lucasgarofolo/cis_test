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
    /** @var array{aspects: int, sub_items: int} */
    private array $stats = ['aspects' => 0, 'sub_items' => 0];

    public function __construct(
        private readonly Module $module,
        private readonly string $encoding = 'ISO-8859-1'
    ) {}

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
            'input_encoding' => $this->encoding,
        ];
    }

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            $this->module->aspects()->delete();

            // Detect column layout: 8-column (type at col2) vs 11-column (type at col3)
            $is8col = false;
            foreach ($rows as $row) {
                $c2 = trim($this->cell($row, 2));
                $c3 = trim($this->cell($row, 3));
                if ($c3 === 'M' || $c3 === 'J') {
                    break;
                }
                if ($c2 === 'M' || $c2 === 'J') {
                    $is8col = true;
                    break;
                }
            }

            // Column index mapping per format
            $iType = $is8col ? 2 : 3;   // Aspect type (M / J)
            $iDesc = $is8col ? 3 : 4;   // Aspect description
            $iJudg = $is8col ? 4 : 5;   // Judg-descriptor level score (0–3)
            $iExtra = $is8col ? 5 : 6;   // Sub-item text (Medido) or descriptor text (Julgamento)
            $iMax = $is8col ? 7 : 10;  // Max Mark

            $currentAspect = null;
            $aspectOrder = 0;
            $subItemOrder = 0;
            $moduleNameUpdated = false;

            foreach ($rows as $row) {
                $col0 = trim($this->cell($row, 0));
                $col1 = trim($this->cell($row, 1));

                // 8-col format has no standalone module row; grab name from the first data row
                if ($is8col && ! $moduleNameUpdated && $col1 !== '') {
                    $this->module->update(['name' => $col1]);
                    $moduleNameUpdated = true;
                }
                $colType = trim($this->cell($row, $iType));
                $colDesc = trim($this->cell($row, $iDesc));
                $colJudg = trim($this->cell($row, $iJudg));
                $colExtra = $this->cell($row, $iExtra);
                $colMax = trim($this->cell($row, $iMax));

                $isAspect = $colType === 'M' || $colType === 'J';
                $isDescJudg = ! $isAspect
                    && $colJudg !== ''
                    && is_numeric(str_replace(',', '.', $colJudg))
                    && ($is8col || $col0 === '');
                $isModule = ! $isAspect && ! $isDescJudg && $col0 !== '';

                if ($isModule) {
                    $this->module->update(['name' => $col1]);
                    $currentAspect = null;
                    $aspectOrder = 0;
                    $subItemOrder = 0;

                } elseif ($isAspect) {
                    $type = $colType === 'M' ? AspectType::Medido : AspectType::Julgamento;
                    $aspectMaxScore = $colMax !== '' ? (float) str_replace(',', '.', $colMax) : null;

                    $currentAspect = Aspect::create([
                        'module_id' => $this->module->id,
                        'name' => $colDesc,
                        'type' => $type,
                        'order' => ++$aspectOrder,
                        'max_score' => $aspectMaxScore,
                    ]);
                    $this->stats['aspects']++;
                    $subItemOrder = 0;

                    if ($type === AspectType::Medido && trim($colExtra) !== '') {
                        foreach (preg_split('/\r\n|\n|\r/', $colExtra) as $line) {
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
                        'description' => trim($colExtra),
                        'max_score' => (float) str_replace(',', '.', $colJudg),
                        'order' => ++$subItemOrder,
                    ]);
                    $this->stats['sub_items']++;
                }
            }
        });
    }

    /** @return array{aspects: int, sub_items: int} */
    public function getStats(): array
    {
        return $this->stats;
    }

    private function cell(Collection $row, int $index): string
    {
        return (string) ($row[$index] ?? '');
    }
}
