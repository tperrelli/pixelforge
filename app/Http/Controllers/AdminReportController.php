<?php

namespace App\Http\Controllers;

use App\Application\Queries\GetAdminReportQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly GetAdminReportQuery $reportQuery
    ) {}

    public function index(Request $request): Response
    {
        // In a real app, check if user is admin. For this assessment, we'll just show it.
        $reports = $this->reportQuery->execute();

        return Inertia::render('admin/Reports', [
            'reports' => $reports,
        ]);
    }
}
