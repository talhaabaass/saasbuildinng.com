<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin · {{ \App\Models\Setting::get('site_name', 'Backylinks') }}</title>
    @include('partials.design-head')
    {{-- The blog editor (CKEditor) sits inside Tailwind, whose reset removes list/heading styles: restore them for the editing area --}}
    <style>
        .ck.ck-editor__editable_inline{min-height:420px;max-height:70vh;overflow-y:auto;color:#191c1b;font-size:16px;line-height:1.7}
        .ck.ck-editor__editable:not(.ck-editor__nested-editable).ck-focused{border-color:#121714!important;box-shadow:none!important}
        .ck-content h2{font-family:Epilogue,sans-serif;font-size:28px;line-height:36px;font-weight:600;margin:1.5rem 0 .75rem}
        .ck-content h3{font-family:Epilogue,sans-serif;font-size:21px;font-weight:600;margin:1.25rem 0 .5rem}
        .ck-content h4{font-family:Epilogue,sans-serif;font-size:17px;font-weight:600;margin:1rem 0 .5rem}
        .ck-content p{margin:0 0 1rem}
        .ck-content ul{list-style:disc;padding-left:1.5rem;margin:0 0 1rem}
        .ck-content ol{list-style:decimal;padding-left:1.5rem;margin:0 0 1rem}
        .ck-content a{color:#006c49;text-decoration:underline}
        .ck-content blockquote{border-left:3px solid #10b981;padding-left:1rem;margin:1rem 0;color:#525954}
        .ck-content img{max-width:100%;height:auto}
        .ck-content table{border-collapse:collapse}
        .ck-content th,.ck-content td{border:1px solid #e5e7eb;padding:.4rem .6rem}
        .ck-body-wrapper{position:relative;z-index:200}
        .ck.ck-balloon-panel{z-index:300!important}
    </style>
</head>
<body class="bg-surface-ivory font-body-md text-body-md text-on-surface antialiased">
    <div id="app" class="min-h-screen flex items-center justify-center text-secondary">Loading admin panel…</div>
    <div id="toasts" class="fixed bottom-6 right-6 z-[100] flex flex-col gap-2"></div>
    <script src="{{ asset('assets/admin.js') }}?v={{ filemtime(public_path('assets/admin.js')) }}"></script>
</body>
</html>
