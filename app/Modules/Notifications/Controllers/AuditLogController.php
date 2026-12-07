<?php

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Models\AuditLog;
use App\Shared\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(
            $request->user()->hasAnyRole([UserRole::SuperAdmin->value, UserRole::OperationsManager->value]),
            403
        );

        $logs = AuditLog::query()
            ->with('actor')
            ->latest('created_at')
            ->paginate(25);

        return view('audit.index', [
            'logs' => $logs,
        ]);
    }
}
