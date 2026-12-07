<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#2563eb">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="To Do">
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
        .filters { display: flex; gap: 6px; margin-bottom: 14px; flex-wrap: wrap; }
        .filters a { padding: 6px 12px; border-radius: 16px; background: #e5e7eb; color: #222; font-size: .85rem; }
        .filters a.active { background: #2563eb; color: #fff; }
        .t-menu { background: #ede9fe; color: #5b21b6; }
        .t-have_to_do { background: #dbeafe; color: #1e40af; }
        .t-blank_sheet { background: #f3f4f6; color: #374151; }
        .types { display: flex; gap: 8px; }
        .types label { flex: 1; margin: 0; font-weight: normal; border: 2px solid #e5e7eb; border-radius: 8px; padding: 10px; cursor: pointer; }
        .types label:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
        .types input { margin-right: 6px; }
        .types small { display: block; color: #666; margin-top: 4px; }
        .hint { font-size: .8rem; color: #666; margin-top: 4px; }
        .items { list-style: none; padding: 0; margin: 8px 0; }
        .items li { display: flex; align-items: center; gap: 8px; padding: 6px 0; border-bottom: 1px solid #f0f0f0; }
        .items li form { margin: 0; }
        .items li.done span { text-decoration: line-through; color: #888; }
        .items li span { flex: 1; }
        .add-item { display: flex; gap: 8px; margin-top: 8px; }
        .add-item input { flex: 1; }
        [data-for][hidden] { display: none; }
        .task-title a { color: inherit; }
        .task-title a:hover { color: #2563eb; }
        .note { white-space: pre-wrap; margin-top: 12px; line-height: 1.5; }
        .done-box { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .done-box form { margin: 0; }
        .done-box.is-done { background: #f0fdf4; }
        [data-kind][hidden] { display: none; }
        .inline { display: flex; gap: 8px; align-items: center; }
        .inline input[type=number] { width: 90px; padding: 8px; border: 1px solid #ccc; border-radius: 6px; }
        .inline select { width: auto; }
        details summary { list-style: none; cursor: pointer; }
        details summary::-webkit-details-marker { display: none; }
        input[type=datetime-local] { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 6px; font: inherit; }
        .open-app { background: #fffbeb; border: 1px solid #fde68a; margin-bottom: 14px; }
        .open-app ul { margin: 6px 0 0; padding-left: 20px; }
        code { background: #f3f4f6; padding: 1px 4px; border-radius: 4px; font-size: .85em; }
        .device-list { list-style: none; padding: 0; margin: 8px 0 0; }
        .device-list li { display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-top: 1px solid #f0f0f0; font-size: .85rem; }
        .device-list form { margin: 0; }
        .chain { margin-top: 10px; padding: 10px; border-radius: 6px; background: #f9fafb; }
        .chain.running { background: #eff6ff; }
        .chain form { margin: 8px 0 0; }
        .steps { margin: 6px 0 0; padding-left: 22px; font-size: .9rem; }
        .steps li { padding: 2px 0; }
        .steps .step-skipped { color: #999; }
        .steps .step-sent { color: #111; }
        .radios label { display: inline-flex; align-items: center; gap: 4px; font-weight: normal; margin: 4px 14px 0 0; }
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
<script src="/js/push.js" defer></script>
</body>
</html>
