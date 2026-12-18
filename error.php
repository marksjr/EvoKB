<?php
$error_msg = isset($_GET['msg']) ? htmlspecialchars($_GET['msg']) : 'Ocorreu um erro desconhecido.';
$siteName = 'Evo KB'; // Hardcoded or fetch from config if possible without DB if DB failed
?>
<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erro - <?php echo $siteName; ?></title>
    <?php 
    require_once 'config/db.php';
    require_once 'includes/functions.php';
    $primaryColor = getConfig('primary_color', '#2563eb'); 
    ?>
    <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
    <script>
        const primaryHex = '<?php echo htmlspecialchars($primaryColor ?? '#2563eb', ENT_QUOTES, 'UTF-8'); ?>';
        function adjustColor(hex, percent) {
            const num = parseInt(hex.replace("#", ""), 16);
            const amt = Math.round(2.55 * percent);
            const R = (num >> 16) + amt;
            const G = (num >> 8 & 0x00FF) + amt;
            const B = (num & 0x0000FF) + amt;
            return "#" + (0x1000000 + (R < 255 ? R < 0 ? 0 : R : 255) * 0x10000 + (G < 255 ? G < 0 ? 0 : G : 255) * 0x100 + (B < 255 ? B < 0 ? 0 : B : 255)).toString(16).slice(1);
        }
        window.tailwind = window.tailwind || {}; window.tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: adjustColor(primaryHex, 90),
                            100: adjustColor(primaryHex, 80),
                            200: adjustColor(primaryHex, 60),
                            300: adjustColor(primaryHex, 40),
                            400: adjustColor(primaryHex, 20),
                            500: primaryHex, 
                            600: primaryHex,
                            700: adjustColor(primaryHex, -15),
                            800: adjustColor(primaryHex, -30),
                            900: adjustColor(primaryHex, -45),
                            950: adjustColor(primaryHex, -60)
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="h-full bg-slate-50 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 text-center">
        <div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-zinc-900">
                Ops! Algo deu errado.
            </h2>
            <p class="mt-2 text-center text-sm text-slate-600">
                <?php echo $error_msg; ?>
            </p>
        </div>
        <div class="mt-5">
            <a href="<?php echo BASE_URL; ?>" class="font-medium text-primary-600 ">
                Voltar para a Home
            </a>
        </div>
    </div>
</body>
</html>

