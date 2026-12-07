@extends('admin.templates.partials.default')

@section('title', 'Server Logs')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-server"></i> Server Logs</h1>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h3 class="card-title">
                                <i class="fas fa-server"></i> Server Logs Viewer
                            </h3>
                        </div>

                        <div class="card-body">
                            <!-- Filter Section -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <form method="GET" action="{{ route('logs.server') }}" class="form-inline">
                                        <label class="mr-2">Log Type:</label>
                                        <select name="type" class="form-control mr-2" onchange="this.form.submit()">
                                            @foreach ($availableTypes as $value => $label)
                                                <option value="{{ $value }}" @selected($logType === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>

                                        <label class="mr-2 ml-3">Lines:</label>
                                        <input type="number" name="lines" class="form-control mr-2" style="width: 100px;"
                                            value="{{ $lines }}" min="1" max="1000" placeholder="100">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-sync"></i> Refresh
                                        </button>
                                    </form>
                                </div>
                                <div class="col-md-6 text-right">
                                    <a href="{{ route('logs.download', ['type' => $logType]) }}" class="btn btn-success">
                                        <i class="fas fa-download"></i> Download Log
                                    </a>
                                </div>
                            </div>

                            <!-- Log Path Info -->
                            <div class="alert alert-info">
                                <strong>Log Path:</strong> <code>{{ $logPath }}</code>
                            </div>

                            <!-- Logs Display -->
                            <div class="log-viewer" style="max-height: 600px; overflow-y: auto; background-color: #1e1e1e; padding: 15px; border-radius: 4px; font-family: 'Courier New', monospace;">
                                @if (is_array($logs) && isset($logs['error']))
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-circle"></i> {{ $logs['error'] }}
                                    </div>
                                @elseif (is_array($logs) && isset($logs['info']))
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> {{ $logs['info'] }}
                                    </div>
                                @elseif (empty($logs))
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle"></i> No logs found
                                    </div>
                                @else
                                    @php
                                        $getLevelColor = function ($level) {
                                            $colors = [
                                                'error' => '#dc3545',
                                                'warning' => '#ffc107',
                                                'notice' => '#17a2b8',
                                                'debug' => '#6c757d',
                                                'info' => '#28a745',
                                            ];
                                            return $colors[$level] ?? '#6c757d';
                                        };
                                    @endphp
                                    @foreach ($logs as $log)
                                        <div class="log-line" style="margin-bottom: 8px; border-left: 3px solid {{ $getLevelColor($log['level']) }}; padding-left: 10px;">
                                            <span style="color: #888;">{{ $log['timestamp'] }}</span>
                                            <span class="badge" style="background-color: {{ $getLevelColor($log['level']) }}; margin: 0 10px;">
                                                {{ strtoupper($log['level']) }}
                                            </span>
                                            <span style="color: #fff;">{!! $log['message'] !!}</span>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            <!-- Legend -->
                            <div class="mt-4">
                                <small class="text-muted">
                                    <strong>Legend:</strong>
                                    <span class="badge" style="background-color: #dc3545;">ERROR</span>
                                    <span class="badge" style="background-color: #ffc107;">WARNING</span>
                                    <span class="badge" style="background-color: #17a2b8;">NOTICE</span>
                                    <span class="badge" style="background-color: #6c757d;">DEBUG</span>
                                    <span class="badge" style="background-color: #28a745;">INFO</span>
                                </small>
                            </div>
                        </div>

                        <div class="card-footer">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                Last updated: {{ now()->format('Y-m-d H:i:s') }} |
                                Showing last {{ count($logs) }} log entries (Max 1000) |
                                Only IT role can access this page
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .content-wrapper {
        margin-left: 250px;
    }

    .log-viewer::-webkit-scrollbar {
        width: 8px;
    }

    .log-viewer::-webkit-scrollbar-track {
        background: #333;
    }

    .log-viewer::-webkit-scrollbar-thumb {
        background: #666;
        border-radius: 4px;
    }

    .log-viewer::-webkit-scrollbar-thumb:hover {
        background: #888;
    }

    .log-line {
        font-size: 12px;
        line-height: 1.4;
        word-break: break-word;
    }

    .badge {
        font-size: 10px;
        padding: 3px 6px;
    }

    code {
        background-color: #f4f4f4;
        padding: 2px 6px;
        border-radius: 3px;
        color: #d63384;
    }

    @media (max-width: 768px) {
        .content-wrapper {
            margin-left: 0;
        }
    }
</style>
@endsection
