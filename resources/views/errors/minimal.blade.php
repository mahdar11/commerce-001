{{--
    Cadangan bila halaman error Inertia tidak bisa dibuat, dan halaman pemeliharaan (`php artisan down`).
    Semua halaman error bawaan Laravel memakai layout ini. Tanpa database, Vite, dan JavaScript.
--}}
@php
    $status = (int) trim($__env->yieldContent('code'));
    $admin = request()->is('admin', 'admin/*');
    $text = App\Http\ErrorPage::text($status, $admin);
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $text['title'] }}</title>
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #fafafa; color: #171717; font-family: ui-sans-serif, system-ui, sans-serif; line-height: 1.5; }
            main { max-width: 28rem; padding: 2.5rem 1rem; text-align: center; }
            h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
            p { margin: .5rem 0 1.5rem; color: #525252; }
            a { display: inline-block; padding: .625rem 1rem; border-radius: .375rem; background: #171717; color: #fff; font-size: .875rem; font-weight: 500; text-decoration: none; }
        </style>
    </head>
    <body>
        <main>
            <h1>{{ $text['title'] }}</h1>
            <p>{{ $text['message'] }}</p>
            @if ($status !== 503)
                <a href="{{ $admin ? '/admin' : '/' }}">{{ $admin ? 'Ke dasbor' : 'Ke beranda' }}</a>
            @endif
        </main>
    </body>
</html>
