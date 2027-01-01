<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#5c4033">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <title>عذراً، حدث خطأ غير متوقع | موقع د. عبد الكريم الشويطر</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap">
    <style>
        :root {
            --primary-color: #5c4033;
            --secondary-color: #c19b6c;
            --bg-color: #fcf8f2;
            --text-main: #4a3e36;
            --text-muted: #8c7c70;
            --surface-color: #ffffff;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 100%;
            overflow-x: clip;
        }

        body {
            font-family: 'Tajawal', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            line-height: 1.8;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .error-header {
            background-color: var(--surface-color);
            border-bottom: 3px solid var(--secondary-color);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            padding: 0.9rem 1.25rem;
            text-align: center;
        }

        .error-brand {
            font-family: 'Amiri', Georgia, serif;
            font-size: 1.7rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
        }

        .error-main {
            flex: 1 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem 1rem;
        }

        .error-card {
            width: 100%;
            max-width: 620px;
            background-color: var(--surface-color);
            border-radius: 18px;
            border: 1px solid rgba(193, 155, 108, 0.28);
            border-top: 4px solid var(--secondary-color);
            box-shadow: 0 14px 36px rgba(92, 64, 51, 0.08);
            padding: 3rem 2.25rem;
            text-align: center;
        }

        .error-code {
            font-family: 'Amiri', Georgia, serif;
            font-size: clamp(3.75rem, 10vw, 5.5rem);
            font-weight: 700;
            line-height: 1;
            color: var(--secondary-color);
            margin: 0 0 0.5rem;
        }

        .error-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin: 1.25rem auto 1.5rem;
            max-width: 320px;
        }

        .error-divider span {
            flex: 1;
            height: 1px;
            background: linear-gradient(to left, var(--secondary-color), transparent);
        }

        .error-divider span:first-child {
            background: linear-gradient(to right, var(--secondary-color), transparent);
        }

        .error-divider-mark {
            width: 8px;
            height: 8px;
            background-color: var(--secondary-color);
            transform: rotate(45deg);
            flex: 0 0 auto;
        }

        .error-title {
            font-family: 'Amiri', Georgia, serif;
            font-size: clamp(1.6rem, 4vw, 2.2rem);
            font-weight: 700;
            color: var(--primary-color);
            margin: 0 0 1rem;
        }

        .error-message {
            color: var(--text-muted);
            font-size: 1.05rem;
            line-height: 1.9;
            max-width: 34rem;
            margin: 0 auto 2rem;
        }

        .error-btn {
            display: inline-block;
            background-color: var(--secondary-color);
            color: #ffffff;
            font-weight: 500;
            text-decoration: none;
            border-radius: 30px;
            padding: 0.65rem 1.75rem;
            transition: background-color 0.25s ease, transform 0.25s ease;
        }

        .error-btn:hover,
        .error-btn:focus-visible {
            background-color: #a98354;
            transform: scale(1.03);
        }

        .error-footer {
            background-color: var(--primary-color);
            color: #ffffff;
            text-align: center;
            padding: 1.5rem 1rem;
            margin-top: auto;
            font-size: 0.95rem;
        }

        .error-footer p {
            margin: 0;
        }

        @media (max-width: 576px) {
            .error-main {
                padding: 2.5rem 1rem;
            }

            .error-card {
                padding: 2.25rem 1.5rem;
                border-radius: 14px;
            }

            .error-brand {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body>
    <header class="error-header">
        <a class="error-brand" href="/">د. عبد الكريم الشويطر</a>
    </header>

    <main class="error-main" role="main">
        <section class="error-card" aria-labelledby="error-heading">
            <p class="error-code" aria-hidden="true">500</p>
            <div class="error-divider" aria-hidden="true">
                <span></span>
                <div class="error-divider-mark"></div>
                <span></span>
            </div>
            <h1 id="error-heading" class="error-title">عذراً، حدث خطأ غير متوقع</h1>
            <p class="error-message">
                واجه الموقع خللاً تقنياً مؤقتاً أثناء معالجة طلبك. يرجى المحاولة مرة أخرى بعد قليل أو العودة إلى الصفحة الرئيسية.
            </p>
            <a href="/" class="error-btn">العودة إلى الصفحة الرئيسية</a>
        </section>
    </main>

    <footer class="error-footer">
        <p>&copy; {{ date('Y') }} د. عبد الكريم الشويطر. جميع الحقوق محفوظة.</p>
    </footer>
</body>
</html>
