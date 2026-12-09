<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use Inertia\Inertia;
use Inertia\Response;

class DemandController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('demandas/index', [
            'lastImport' => ImportBatch::latestOne()?->file_name,
        ]);
    }
}
