<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $moduleName }} Activity Logs</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #333;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #17a2b8;
        }
        .header h1 {
            font-size: 18px;
            color: #17a2b8;
            margin: 0 0 5px 0;
        }
        .header p {
            margin: 0;
            color: #666;
            font-size: 9px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th {
            background-color: #343a40;
            color: white;
            padding: 8px 5px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
        }
        td {
            padding: 6px 5px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: top;
            font-size: 9px;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
            color: white;
        }
        .badge-created { background-color: #28a745; }
        .badge-updated { background-color: #ffc107; color: #212529; }
        .badge-deleted { background-color: #dc3545; }
        .badge-other { background-color: #6c757d; }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #666;
            padding-top: 10px;
            border-top: 1px solid #dee2e6;
        }
        .text-muted {
            color: #6c757d;
        }
        .summary {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .summary-item {
            display: inline-block;
            margin-right: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $moduleName }} Activity Logs</h1>
        <p>Generated on {{ $generatedAt }} | AIS Agent CRM</p>
    </div>

    <div class="summary">
        <span class="summary-item"><strong>Total Records:</strong> {{ $logs->count() }}</span>
        <span class="summary-item"><strong>Module:</strong> {{ $moduleName }}</span>
    </div>

    @if($logs->count() > 0)
    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Date/Time</th>
                <th style="width: 15%;">User</th>
                <th style="width: 10%;">Role</th>
                <th style="width: 10%;">Action</th>
                <th style="width: 20%;">Entity</th>
                <th style="width: 30%;">Description</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
            <tr>
                <td>{{ $log->created_at->setTimezone('Asia/Kolkata')->format('M d, Y H:i') }}</td>
                <td>{{ $log->user_name }}</td>
                <td>{{ $log->user_role ? ucfirst(str_replace('_', ' ', $log->user_role)) : 'N/A' }}</td>
                <td>
                    @php
                        $badgeClass = match($log->action) {
                            'created' => 'badge-created',
                            'updated' => 'badge-updated',
                            'deleted' => 'badge-deleted',
                            default => 'badge-other'
                        };
                    @endphp
                    <span class="badge {{ $badgeClass }}">
                        {{ \App\Models\ActivityLog::getActionLabel($log->action) }}
                    </span>
                </td>
                <td>
                    {{ $log->entity_name ?? 'N/A' }}
                    @if($log->entity_id)
                    <br><span class="text-muted">(ID: {{ $log->entity_id }})</span>
                    @endif
                </td>
                <td>{{ Str::limit($log->description ?? $log->getChangesSummary(), 80) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p style="text-align: center; color: #666; padding: 20px;">No activity logs found for the selected criteria.</p>
    @endif

    <div class="footer">
        Page {PAGE_NUM} of {PAGE_COUNT} | AIS Agent CRM - Activity Logs Report
    </div>
</body>
</html>

