<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Display a listing of system audit logs (Admin only - Phase 26).
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');
        $action = $request->input('action');
        $date = $request->input('date');

        $query = AuditLog::with('user')->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('user_role', $role);
        }

        if ($action) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($date) {
            $query->whereDate('created_at', $date);
        }

        $auditLogs = $query->paginate(20)->withQueryString();

        // Get distinct action list for quick filtering
        $distinctActions = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        return view('settings.audit_logs', compact('auditLogs', 'search', 'role', 'action', 'date', 'distinctActions'));
    }
}
