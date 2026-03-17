<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>403 | Access Denied</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            width: min(92vw, 560px);
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        }
        h1 {
            margin: 0 0 10px;
            font-size: 1.5rem;
        }
        p {
            margin: 0 0 10px;
            line-height: 1.5;
            color: #334155;
        }
        .actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 10px 14px;
            border-radius: 8px;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            background: #fff;
            font-size: 14px;
        }
        .btn.primary {
            background: #0f172a;
            color: #fff;
            border-color: #0f172a;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>Access denied</h1>
        <p>{{ $exception->getMessage() ?: 'You are not allowed to access this resource.' }}</p>
        <p>For security, you can only access records that belong to your own bar account.</p>
        <div class="actions">
            <a href="{{ route('dashboard') }}" class="btn primary">Go to Dashboard</a>
            <a href="{{ url()->previous() }}" class="btn">Go Back</a>
        </div>
    </div>
</body>
</html>
