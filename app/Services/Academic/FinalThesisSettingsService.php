<?php

namespace App\Services\Academic;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinalThesisSettingsService
{
    public function read(bool $lock = false): array
    {
        $query = DB::table('final_thesis_settings')->where('id', 1);
        $row = ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
        $defaults = FinalThesisService::defaultStageDefinitions();

        return ['revision' => $row->revision] + json_decode($row->configuration, true, flags: JSON_THROW_ON_ERROR) + [
            'stages' => array_map(fn ($stage) => array_intersect_key($stage, array_flip(['name', 'has_exam'])), $defaults),
            'elements' => [],
            'requirements' => [],
            'published' => $defaults,
        ];
    }

    public function rules(array $config): array
    {
        $published = array_column($config['published'], null, 'name');
        $rows = [];
        foreach ($config['stages'] as $stage) {
            $old = $published[$stage['name']] ?? [];
            $rows[] = [
                'weight_pct' => $old['weight_pct'] ?? 0,
                'requirements' => array_values(array_intersect($old['requirements'] ?? [], array_column($config['requirements'], 'name'))),
                'elements' => array_values(array_filter($old['elements'] ?? [],
                    fn ($item) => in_array($item['name'], array_column($config['elements'], 'name'), true))),
            ];
        }

        return $rows;
    }

    public function save(string $section, array $items, int $revision): void
    {
        DB::transaction(function () use ($section, $items, $revision) {
            $config = $this->read(true);
            if ($config['revision'] !== $revision) {
                $this->fail('stale');
            }
            unset($config['revision']);
            $items = array_values($items);
            if ($section === 'rules') {
                $config['published'] = $this->compile($config, $items);
            } else {
                abort_unless(in_array($section, ['stages', 'elements', 'requirements'], true), 422);
                foreach ($items as &$row) {
                    $row['name'] = trim((string) ($row['name'] ?? ''));
                }
                unset($row);
                $rules = [
                    'data.items' => ['array', $section === 'stages' ? 'min:1' : 'min:0'],
                    'data.items.*' => [$section === 'stages' ? 'array:name,has_exam' : 'array:name'],
                    'data.items.*.name' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
                ];
                if ($section === 'stages') {
                    $rules['data.items.*.has_exam'] = ['required', 'boolean'];
                }
                Validator::make(['data' => ['items' => $items]], $rules)->validate();
                $config[$section] = $items;
            }

            DB::table('final_thesis_settings')->where('id', 1)->update([
                'revision' => $revision + 1,
                'configuration' => json_encode($config, JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        });
    }

    private function compile(array $config, array $items): array
    {
        $weight = ['required', 'numeric', 'decimal:0,2', 'between:0,100'];
        Validator::make(['data' => ['items' => $items]], [
            'data.items' => ['required', 'array', 'size:'.count($config['stages'])],
            'data.items.*.weight_pct' => $weight,
            'data.items.*.requirements' => ['nullable', 'array'],
            'data.items.*.requirements.*' => ['string', Rule::in(array_column($config['requirements'], 'name'))],
            'data.items.*.elements' => ['nullable', 'array'],
            'data.items.*.elements.*.name' => ['required', 'string', Rule::in(array_column($config['elements'], 'name'))],
            'data.items.*.elements.*.weight_pct' => $weight,
        ])->validate();
        $this->checkWeights($items);
        $definitions = [];
        foreach ($config['stages'] as $i => $stage) {
            $row = $items[$i];
            $elements = array_values($row['elements'] ?? []);
            $requirements = array_values(array_unique($row['requirements'] ?? []));
            if ($requirements && ! $stage['has_exam']) {
                $this->fail('exam_only');
            }
            if ($elements) {
                $this->checkWeights($elements);
                if (count(array_unique(array_column($elements, 'name'))) !== count($elements)) {
                    $this->fail('duplicate');
                }
            }
            $definitions[] = [
                'order' => $i + 1,
                'name' => $stage['name'],
                'has_exam' => (bool) $stage['has_exam'],
                'weight_pct' => (float) $row['weight_pct'],
                'requirements' => $requirements,
                'elements' => array_map(fn ($e) => ['name' => $e['name'], 'weight_pct' => (float) $e['weight_pct']], $elements),
            ];
        }

        return $definitions;
    }

    private function checkWeights(array $rows): void
    {
        if (array_sum(array_map(fn ($row) => (int) round($row['weight_pct'] * 100), $rows)) !== 10000) {
            $this->fail('total');
        }
    }

    private function fail(string $key): never
    {
        throw ValidationException::withMessages(['data.items' => __('academic.thesis_settings.'.$key)]);
    }

    public function checklist(array $stages, array $existing = []): array
    {
        $names = array_column($existing, 'name');
        foreach ($stages as $stage) {
            foreach ($stage['requirements'] ?? [] as $name) {
                if (! in_array($name, $names, true)) {
                    $existing[] = ['name' => $name, 'met' => false, 'notes' => null];
                    $names[] = $name;
                }
            }
        }

        return $existing;
    }
}
