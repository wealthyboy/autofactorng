<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Holiday Closure | AutoFactorNG</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f0f3f7; color: #17243a; font: 1rem/1.6 system-ui, sans-serif; }
        main { min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; }
        .notice { width: min(100%, 34rem); padding: clamp(1.75rem, 6vw, 3rem); background: #fff; border: 1px solid #d6dfe8; border-radius: 1.25rem; box-shadow: 0 1rem 3rem #18274120; text-align: center; }
        .brand { margin: 0 0 1rem; color: #a02324; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
        h1 { margin: 0 0 .8rem; font-size: clamp(1.8rem, 6vw, 2.6rem); line-height: 1.12; }
        p { margin: 0 0 1.5rem; }
        a { color: #263d69; text-underline-offset: .2em; }
    </style>
</head>
<body>
    <main>
        <section class="notice" aria-labelledby="closure-title">
            <p class="brand">AutoFactorNG</p>
            <h1 id="closure-title">We’re closed for the holidays</h1>
            <p>We’ll reopen on <strong><time datetime="{{ $reopensAt->toDateString() }}">{{ $reopensAt->format('F j, Y') }}</time></strong>. Thanks for your patience, and happy holidays!</p>
            <a href="{{ route('login') }}">Staff login</a>
        </section>
    </main>
</body>
</html>
