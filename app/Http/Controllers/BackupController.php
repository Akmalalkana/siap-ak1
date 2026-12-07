<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(DatabaseBackupService $backupService): View
    {
        $summary = $backupService->getSummary();

        return view('admin.backup', compact('summary'));
    }

    public function download(DatabaseBackupService $backupService): StreamedResponse
    {
        return $backupService->streamSqlDownload();
    }
}
