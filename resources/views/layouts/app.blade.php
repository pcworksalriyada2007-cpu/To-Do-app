<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tasks') · {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; background: #f4f5f7; color: #222; margin: 0; }
        .container { max-width: 760px; margin: 40px auto; padding: 0 16px; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 1.6rem; }
        a { color: #2563eb; text-decoration: none; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 6px; border: 0; cursor: pointer;
               background: #2563eb; color: #fff; font-size: .9rem; }
        .btn-light { background: #e5e7eb; color: #222; }
        .btn-danger { background: #dc2626; }
        .btn-sm { padding: 4px 10px; font-size: .8rem; }
        .card { background: #fff; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .status { background: #dcfce7; color: #166534; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .errors { background: #fee2e2; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .task { display: flex; gap: 12px; align-items: flex-start; padding: 12px 0; border-bottom: 1px solid #eee; }
        .task:last-child { border-bottom: 0; }
        .task-body { flex: 1; }
        .task.done .task-title { text-decoration: line-through; color: #888; }
        .meta { font-size: .8rem; color: #666; margin-top: 4px; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: .75rem; }
        .p-low { background: #e0f2fe; color: #075985; }
        .p-medium { background: #fef9c3; color: #854d0e; }
        .p-high { background: #fee2e2; color: #991b1b; }
        .actions { display: flex; gap: 6px; }
        .actions form { margin: 0; }
        label { display: block; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=password], input[type=date], textarea, select {
            width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 6px; font: inherit; }
        .check label { display: inline; font-weight: normal; }
        .form-actions { margin-top: 18px; display: flex; gap: 8px; }
        .userbar { display: flex; justify-content: flex-end; align-items: center; gap: 10px; font-size: .85rem; color: #555; margin-bottom: 12px; }
        .userbar form { margin: 0; }
        .auth-box { max-width: 400px; margin: 60px auto 0; }
    </style>
</head>
<body>
<div class="container">
    @auth
        <div class="userbar">
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-light btn-sm">Log out</button>
            </form>
        </div>
    @endauth
    @if (session('status'))
        <div class="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</div>
</body>
</html>
