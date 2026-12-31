<?php
/** The shared frame of the login and signup pages. */
function account_top(string $title, string $heading, string $error, string $notice = ''): void
{ ?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
    <head>
        <title>B2BURGER | <?= e($title) ?></title>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="login.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
        <link rel="icon" href="images/burger-icon.svg" type="image/svg+xml">
    </head>
    <body>
        <div class="bg-img">
            <div class="content">
                <header><?= e($heading) ?></header>
                <?php if ($notice && !$error): ?>
                <p class="notice" role="status"><?= e($notice) ?></p>
                <?php endif ?>
                <?php if ($error): ?>
                <p class="error" role="alert"><?= e($error) ?></p>
                <?php endif ?>
<?php }

function account_bottom(): void
{ ?>
            </div>
        </div>
        <script>
            const pass_field = document.querySelector('.pass-key');
            const showBtn = document.querySelector('.show');
            showBtn.addEventListener('click', function()
            {
                if(pass_field.type === "password")
                {
                    pass_field.type = "text";
                    showBtn.textContent = "HIDE";
                    showBtn.style.color = "#3498db";
                }
                else
                {
                    pass_field.type = "password";
                    showBtn.textContent = "SHOW";
                    showBtn.style.color = "#222";
                }
            });
        </script>
    </body>
</html>
<?php }
