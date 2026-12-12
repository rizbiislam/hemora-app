<?php

namespace App\Http\Controllers;

use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function export(Request $request): StreamedResponse
    {
        AuditEvent::create([
            'actor_id' => $request->user()->id,
            'action' => 'backup.exported',
            'created_at' => now(),
        ]);

        $tables = [
            'users' => fn () => DB::table('users')->select(
                'id', 'name', 'email', 'role', 'requested_role', 'account_status',
                'blood_group', 'city', 'last_donation_date', 'donor_opt_in',
                'unavailable_until', 'created_at', 'updated_at'
            )->orderBy('id'),
            'blood_requests' => fn () => DB::table('blood_requests')->orderBy('id'),
            'request_messages' => fn () => DB::table('request_messages')->orderBy('id'),
            'donation_records' => fn () => DB::table('donation_records')->orderBy('id'),
            'audit_events' => fn () => DB::table('audit_events')->orderBy('id'),
        ];

        return response()->streamDownload(function () use ($tables): void {
            echo '{"format":"roktodesk-data-export-v1","exported_at":"'.now()->toIso8601String().'","tables":{';
            $firstTable = true;

            foreach ($tables as $name => $queryFactory) {
                if (! $firstTable) {
                    echo ',';
                }

                echo json_encode($name, JSON_THROW_ON_ERROR).':[';
                $firstRow = true;
                $queryFactory()->chunk(200, function ($rows) use (&$firstRow): void {
                    foreach ($rows as $row) {
                        if (! $firstRow) {
                            echo ',';
                        }

                        echo json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $firstRow = false;
                    }
                });
                echo ']';
                $firstTable = false;
            }

            echo '}}';
        }, 'roktodesk-export-'.now()->format('Ymd-His').'.json', [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
