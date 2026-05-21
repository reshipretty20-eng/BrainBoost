<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: var(--bg, #f7f7f7);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: var(--container-bg, #fff);
            padding: 2rem 2.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.08);
            text-align: center;
            width: 350px;
        }
        .container img {
            width: 48px;
            margin-bottom: 1rem;
        }
        h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-family: 'Montserrat', Arial, sans-serif;
            font-weight: 700;
            color: var(--heading, #111);
        }
        p {
            color: var(--text, #ffffff);
            margin-bottom: 1.5rem;
        }
        input[type="email"] {
            width: 100%;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid var(--input-border, #d1d1d1);
            margin-bottom: 1.5rem;
            font-size: 1rem;
            background: var(--input-bg, #fff);
            color: var(--input-text, #111);
        }
        button {
            width: 100%;
            padding: 0.9rem;
            background: var(--btn-bg, #2196f3);
            color: var(--btn-text, #fff);
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:hover {
            background: var(--btn-hover, #1769aa);
        }
        a {
            display: block;
            margin-top: 1.2rem;
            color: var(--link, #2196f3);
            text-decoration: none;
            font-size: 1rem;
        }

        /* System theme support */
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #181a1b;
                --container-bg: #23272a;
                --heading: #fff;
                --text: #ffffff;
                --input-bg: #23272a;
                --input-border: #444;
                --input-text: #fff;
                --btn-bg: #2196f3;
                --btn-hover: #1769aa;
                --btn-text: #fff;
                --link: #90caf9;
            }
        }
        @media (prefers-color-scheme: light) {
            :root {
                --bg: #f7f7f7;
                --container-bg: #fff;
                --heading: #111;
                --text: #ffffff;
                --input-bg: #fff;
                --input-border: #d1d1d1;
                --input-text: #111;
                --btn-bg: #2196f3;
                --btn-hover: #1769aa;
                --btn-text: #fff;
                --link: #2196f3;
            }
        }
    </style>
</head>
<body>
    <form class="container" action="send_reset_link.php" method="POST">
        <div style="background:var(--banner-bg, #e3f2fd);color:var(--banner-text, #1565c0);padding:0.75rem 1rem;margin-bottom:1.2rem;border-radius:8px;font-weight:600;">
            <span>Password reset link will be sent to your email. Click the link to set a new password.</span>
        </div>
        <img src="https://img.icons8.com/color/96/000000/key.png" alt="Key Icon" style="width:64px;margin-bottom:1rem;">
        <h2 style="font-family:'Montserrat',Arial,sans-serif;font-weight:700;font-size:2rem;margin-bottom:0.5rem;">Forgot Password?</h2>
        <p style="color:#fff;margin-bottom:1.5rem;">Ilagay ang email address ng iyong account at padadalhan ka namin ng reset link para ma-reset ang iyong password.</p>
        <div style="text-align:left;margin-bottom:1.5rem;">
            <label for="email" style="font-weight:600;display:block;margin-bottom:0.5rem;color:#fff;">Email Address</label>
            <input type="email" id="email" name="email" placeholder="you@email.com" required style="width:100%;padding:0.75rem;border-radius:8px;border:1px solid #d1d1d1;font-size:1rem;">
        </div>
        <button type="submit" style="width:100%;padding:0.9rem;background:#2196f3;color:#fff;border:none;border-radius:8px;font-size:1.1rem;font-weight:600;cursor:pointer;transition:background 0.2s;">Send Reset Link &rarr;</button>
        <a href="index.php" style="display:block;margin-top:1.2rem;color:#2196f3;text-decoration:none;font-size:1rem;">&larr; Back to Login</a>
    </form>
</body>
</html>
