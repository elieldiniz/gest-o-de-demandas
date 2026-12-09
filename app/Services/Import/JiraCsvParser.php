<?php

namespace App\Services\Import;

use App\Support\Text;

/**
 * Lê o CSV exportado do Jira: separador ; ou , (detectado), BOM, campos entre
 * aspas (com separador, aspas duplicadas e quebras de linha) e cabeçalho
 * localizado nas 10 primeiras linhas pela coluna "Resumo".
 */
class JiraCsvParser
{
    public const HEADER_SEARCH_LINES = 10;

    /**
     * @return array{rows: list<array{line:int,type:string,title:string,assignee:string,status:string}>, columns: array<string,bool>}
     */
    public function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'ISO-8859-1');
        }

        $records = $this->records($contents, $this->detectDelimiter($contents));

        $headerIdx = null;
        foreach (array_slice($records, 0, self::HEADER_SEARCH_LINES, true) as $i => $rec) {
            if (in_array('resumo', array_map(fn ($c) => Text::fold($c), $rec['cells']), true)) {
                $headerIdx = $i;
                break;
            }
        }

        if ($headerIdx === null) {
            throw new InvalidJiraFile('O CSV precisa ter as colunas Tipo de item, Resumo, Responsável e Status.');
        }

        $index = [];
        foreach ($records[$headerIdx]['cells'] as $col => $name) {
            $index[Text::fold($name)] ??= $col;
        }
        $cols = [
            'type' => $index['tipo de item'] ?? null,
            'title' => $index['resumo'],
            'assignee' => $index['responsavel'] ?? null,
            'status' => $index['status'] ?? null,
        ];

        $rows = [];
        foreach (array_slice($records, $headerIdx + 1) as $rec) {
            $get = fn (?int $c) => $c === null ? '' : Text::normalize($rec['cells'][$c] ?? '');
            $title = $get($cols['title']);
            if ($title === '') {
                continue;
            }
            $rows[] = [
                'line' => $rec['line'],
                'type' => $get($cols['type']),
                'title' => $title,
                'assignee' => $get($cols['assignee']),
                'status' => $get($cols['status']),
            ];
        }

        return ['rows' => $rows, 'columns' => array_map(fn ($c) => $c !== null, $cols)];
    }

    private function detectDelimiter(string $contents): string
    {
        $first = strtok($contents, "\n") ?: '';

        return substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
    }

    /**
     * Máquina de estados: devolve registros com a linha física de início.
     *
     * @return list<array{line:int,cells:list<string>}>
     */
    private function records(string $s, string $d): array
    {
        $records = [];
        $cells = [];
        $field = '';
        $quoted = false;
        $line = 1;
        $start = 1;
        $len = strlen($s);

        $endRecord = function () use (&$records, &$cells, &$field, &$start, &$line) {
            $cells[] = $field;
            if (! (count($cells) === 1 && trim($cells[0]) === '')) {
                $records[] = ['line' => $start, 'cells' => $cells];
            }
            $cells = [];
            $field = '';
            $start = $line + 1;
        };

        for ($i = 0; $i < $len; $i++) {
            $c = $s[$i];
            if ($quoted) {
                if ($c === '"') {
                    if (($s[$i + 1] ?? '') === '"') {
                        $field .= '"';
                        $i++;
                    } else {
                        $quoted = false;
                    }
                } else {
                    if ($c === "\n") {
                        $line++;
                    }
                    $field .= $c;
                }
            } elseif ($c === '"' && $field === '') {
                $quoted = true;
            } elseif ($c === $d) {
                $cells[] = $field;
                $field = '';
            } elseif ($c === "\r") {
                continue;
            } elseif ($c === "\n") {
                $endRecord();
                $line++;
                $start = $line;
            } else {
                $field .= $c;
            }
        }

        if ($field !== '' || $cells !== []) {
            $endRecord();
        }

        return $records;
    }
}
