<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $q = strtolower($request->string('q')->toString());
        $module = $request->string('module')->toString();

        $logs = AuditLog::query()
            ->when($q, fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->whereRaw('LOWER(actor_label) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(action) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(module) like ?', ["%{$q}%"]);
            }))
            ->when($module && $module !== 'all', fn ($query) => $query->where('module', $module))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('superadmin.audit.index', [
            'activeView' => 'adminAudit',
            'pageTitle' => 'Audit Logs',
            'logs' => $logs,
            'filters' => ['q' => $request->get('q'), 'module' => $module ?: 'all'],
        ]);
    }
}