<?php

namespace App\Services\Import;

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\User;
use App\Support\Text;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Prévia (arquivo temporário, nada gravado) e confirmação atômica da importação. */
class ImportService
{
    public const DIR = 'import-tmp';

    public const MODE_FIRST = 'first';

    public const MODE_ALL = 'all';

    public function __construct(private JiraCsvParser $parser, private JiraStatusMapper $mapper)
    {
    }

    /** @return array<string, mixed> */
    public function preview(UploadedFile $file): array
    {
        $contents = (string) file_get_contents($file->getRealPath());
        $parsed = $this->parser->parse($contents);

        if ($parsed['rows'] === []) {
            throw new InvalidJiraFile('O arquivo não tem nenhuma linha com Resumo preenchido.');
        }

        $token = (string) Str::uuid();
        $name = $file->getClientOriginalName();
        $disk = Storage::disk('local');
        $disk->put(self::DIR."/$token.csv", $contents);
        $disk->put(self::DIR."/$token.json", json_encode(['name' => $name, 'size' => $file->getSize()]));

        $rows = $this->classify($parsed['rows']);
        $byStatus = collect($rows)->groupBy('status')->map->count()->all();

        return [
            'token' => $token,
            'file' => ['name' => $name, 'size' => $file->getSize()],
            'columns' => $parsed['columns'],
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'new' => count(array_filter($rows, fn ($r) => $r['flag'] === 'new')),
                'duplicate' => count(array_filter($rows, fn ($r) => $r['flag'] === 'dup')),
                'existing' => count(array_filter($rows, fn ($r) => $r['flag'] === 'existing')),
                'unknownStatus' => count(array_filter($rows, fn ($r) => $r['unknown'])),
                'byStatus' => $byStatus,
            ],
        ];
    }

    /**
     * @param  array<int|string,bool>  $overrides  linha => incluir?
     * @return array{imported:int, skipped:int, batch: ImportBatch}
     */
    public function commit(string $token, string $mode, array $overrides, User $user): array
    {
        $meta = $this->meta($token);
        $rows = $this->classify($this->parser->parse($this->contents($token))['rows']);

        $selected = array_values(array_filter($rows, fn ($r) => self::included($r, $mode, $overrides)));
        if ($selected === []) {
            throw new InvalidJiraFile('Nenhuma linha selecionada para importar.');
        }

        $batch = DB::transaction(function () use ($selected, $rows, $meta, $mode, $user) {
            $batch = ImportBatch::create([
                'user_id' => $user->id,
                'file_name' => $meta['name'],
                'file_size_bytes' => $meta['size'] ?? 0,
                'total_rows' => count($rows),
                'imported_rows' => count($selected),
                'skipped_rows' => count($rows) - count($selected),
                'duplicate_mode' => $mode,
            ]);

            $types = [];
            $assignees = [];
            $now = now();
            $records = [];
            foreach ($selected as $r) {
                $typeKey = DemandType::slugFor($r['type']);
                $types[$typeKey] ??= DemandType::findOrCreateByName($r['type'])->id;
                $assigneeKey = Text::fold($r['assignee']);
                if ($assigneeKey !== '' && $assigneeKey !== '—') {
                    $assignees[$assigneeKey] ??= Assignee::findOrCreateByName($r['assignee'])?->id;
                }

                $records[] = [
                    'title' => $r['title'],
                    'demand_type_id' => $types[$typeKey],
                    'status_id' => $r['status_id'],
                    'assignee_id' => $assignees[$assigneeKey] ?? null,
                    'jira_status' => $r['statusJira'] !== '' ? $r['statusJira'] : null,
                    'import_batch_id' => $batch->id,
                    'source_line' => $r['line'],
                    'created_by' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk($records, 200) as $chunk) {
                Demand::insert($chunk);
            }

            return $batch;
        });

        $this->forget($token);

        return ['imported' => count($selected), 'skipped' => count($rows) - count($selected), 'batch' => $batch];
    }

    /** Regra de seleção: manual > modo; "já cadastrada" nunca entra. */
    public static function included(array $row, string $mode, array $overrides): bool
    {
        if ($row['flag'] === 'existing') {
            return false;
        }
        if (array_key_exists($row['line'], $overrides)) {
            return (bool) $overrides[$row['line']];
        }

        return $mode === self::MODE_ALL || $row['flag'] === 'new';
    }

    /**
     * Classifica as linhas: nova / duplicada no arquivo (dupOf) / já cadastrada.
     *
     * @param  list<array<string,mixed>>  $parsed
     * @return list<array<string,mixed>>
     */
    private function classify(array $parsed): array
    {
        $existing = Demand::query()
            ->join('demand_types', 'demand_types.id', '=', 'demands.demand_type_id')
            ->select(['demand_types.slug as t', 'demands.title', 'demands.status_id'])
            ->cursor()
            ->mapWithKeys(fn ($d) => [$this->key($d->t, $d->title, $d->status_id) => true])
            ->all();

        $seen = [];
        $out = [];
        foreach ($parsed as $r) {
            $st = $this->mapper->map($r['status']);
            $key = $this->key(DemandType::slugFor($r['type']), $r['title'], $st['id']);

            if (isset($existing[$key])) {
                $flag = 'existing';
                $dupOf = null;
            } elseif (isset($seen[$key])) {
                $flag = 'dup';
                $dupOf = $seen[$key];
            } else {
                $flag = 'new';
                $dupOf = null;
                $seen[$key] = $r['line'];
            }

            $out[] = [
                'line' => $r['line'],
                'title' => $r['title'],
                'type' => $r['type'],
                'assignee' => $r['assignee'],
                'statusJira' => $r['status'],
                'status' => $st['name'],
                'status_id' => $st['id'],
                'unknown' => $st['unknown'],
                'flag' => $flag,
                'dupOf' => $dupOf,
            ];
        }

        return $out;
    }

    private function key(string $typeSlug, ?string $title, int $statusId): string
    {
        return $typeSlug.'|'.Text::fold($title).'|'.$statusId;
    }

    // ---- Arquivo temporário ------------------------------------------------

    /** @return array{name:string,size:int} */
    private function meta(string $token): array
    {
        $this->assertToken($token);
        $disk = Storage::disk('local');
        $path = self::DIR."/$token.json";

        if (! $disk->exists($path) || $this->expired($disk->lastModified($path))) {
            $this->forget($token);
            throw new InvalidJiraFile('A prévia expirou ou já foi usada. Envie o arquivo novamente.');
        }

        return json_decode($disk->get($path), true);
    }

    private function contents(string $token): string
    {
        return Storage::disk('local')->get(self::DIR."/$token.csv");
    }

    public function forget(string $token): void
    {
        Storage::disk('local')->delete([self::DIR."/$token.csv", self::DIR."/$token.json"]);
    }

    private function assertToken(string $token): void
    {
        if (! Str::isUuid($token)) {
            throw new InvalidJiraFile('Prévia inválida. Envie o arquivo novamente.');
        }
    }

    private function expired(int $timestamp): bool
    {
        return $timestamp < now()->subMinutes((int) config('demandas.import.tmp_ttl_minutes', 60))->getTimestamp();
    }

    /** Remove arquivos temporários vencidos; devolve quantos foram apagados. */
    public function prune(): int
    {
        $disk = Storage::disk('local');
        $n = 0;
        foreach ($disk->files(self::DIR) as $file) {
            if ($this->expired($disk->lastModified($file))) {
                $disk->delete($file);
                $n++;
            }
        }

        return $n;
    }
}
