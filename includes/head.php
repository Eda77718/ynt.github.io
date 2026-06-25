<!DOCTYPE html>
<html class="light" lang="tr" translate="no">
<head>
    <meta name="google" content="notranslate">
    <meta name="notranslate" content="true">
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= (isset($page_title) ? $page_title : 'YNTech | Teknoloji ve İnovasyon') ?></title>
    <meta name="description" content="<?= (isset($meta_desc) ? htmlspecialchars($meta_desc) : 'YNTech, geleceği şekillendiren yenilikçi teknoloji ve kurumsal çözümler sunar.') ?>">
    <meta name="keywords" content="<?= (isset($meta_keys) ? htmlspecialchars($meta_keys) : 'teknoloji, inovasyon, kurumsal çözümler, YNTech') ?>">
    
    <!-- Open Graph / Social Media -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]" ?>">
    <meta property="og:title" content="<?= (isset($page_title) ? $page_title : 'YNTech | Teknoloji ve İnovasyon') ?>">
    <meta property="og:description" content="<?= (isset($meta_desc) ? htmlspecialchars($meta_desc) : 'YNTech, geleceği şekillendiren yenilikçi teknoloji ve kurumsal çözümler sunar.') ?>">
    <meta property="og:image" content="<?= (isset($page_image) ? $page_image : (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/assets/img/og-image.jpg") ?>">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:title" content="<?= (isset($page_title) ? $page_title : 'YNTech | Teknoloji ve İnovasyon') ?>">
    <meta property="twitter:description" content="<?= (isset($meta_desc) ? htmlspecialchars($meta_desc) : 'YNTech, geleceği şekillendiren yenilikçi teknoloji ve kurumsal çözümler sunar.') ?>">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "tertiary": "#006689",
                        "surface-dim": "#d8dadd",
                        "error": "#ba1a1a",
                        "surface-bright": "#f7f9fc",
                        "surface-container": "#eceef1",
                        "inverse-surface": "#2d3133",
                        "secondary": "#984700",
                        "on-tertiary": "#ffffff",
                        "on-secondary-container": "#662d00",
                        "secondary-fixed-dim": "#ffb68a",
                        "on-primary-fixed": "#001e2f",
                        "surface-tint": "#006492",
                        "on-background": "#191c1e",
                        "primary": "#006492",
                        "outline-variant": "#bec8d1",
                        "secondary-fixed": "#ffdbc8",
                        "primary-container": "#239fe0",
                        "outline": "#6f7881",
                        "background": "#f7f9fc",
                        "tertiary-fixed": "#c3e8ff",
                        "on-surface": "#191c1e",
                        "error-container": "#ffdad6",
                        "tertiary-container": "#539fc5",
                        "primary-fixed-dim": "#8bceff",
                        "on-secondary-fixed": "#321300",
                        "tertiary-fixed-dim": "#86d0f8",
                        "surface-container-lowest": "#ffffff",
                        "on-error-container": "#93000a",
                        "surface-container-highest": "#e0e3e6",
                        "on-tertiary-fixed": "#001e2c",
                        "surface-container-high": "#e6e8eb",
                        "secondary-container": "#ff8933",
                        "on-tertiary-fixed-variant": "#004c68",
                        "surface": "#f7f9fc",
                        "surface-container-low": "#f2f4f7",
                        "on-tertiary-container": "#003347",
                        "on-primary-fixed-variant": "#004b6f",
                        "inverse-on-surface": "#eff1f4",
                        "on-primary-container": "#00324b",
                        "on-error": "#ffffff",
                        "surface-variant": "#e0e3e6",
                        "on-secondary": "#ffffff",
                        "primary-fixed": "#c9e6ff",
                        "on-secondary-fixed-variant": "#743500",
                        "inverse-primary": "#8bceff",
                        "on-primary": "#ffffff",
                        "on-surface-variant": "#3f4850"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "fontFamily": {
                        "headline": ["Inter"],
                        "body": ["Inter"],
                        "label": ["Inter"]
                    },
                    "keyframes": {
                        "fade-in": {
                            "0%": { "opacity": "0", "transform": "translateY(10px)" },
                            "100%": { "opacity": "1", "transform": "translateY(0)" }
                        }
                    },
                    "animation": {
                        "fade-in": "fade-in 0.3s ease-out forwards"
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="assets/css/main.css">
    <style>
        /* Modern SweetAlert2 Customization */
        .swal2-popup {
            border-radius: 2.5rem !important;
            padding: 2.5rem !important;
            font-family: 'Inter', sans-serif !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            background: #ffffff !important;
        }
        .dark .swal2-popup {
            background: #0f172a !important;
            border-color: rgba(255,255,255,0.05) !important;
            color: #f1f5f9 !important;
        }
        .swal2-title {
            font-weight: 900 !important;
            letter-spacing: -0.025em !important;
            color: #0f172a !important;
            font-size: 1.5rem !important;
            margin-bottom: 0.5rem !important;
        }
        .dark .swal2-title { color: #f8fafc !important; }
        .swal2-html-container {
            font-weight: 600 !important;
            color: #64748b !important;
            line-height: 1.6 !important;
            font-size: 0.95rem !important;
        }
        .dark .swal2-html-container { color: #94a3b8 !important; }
        .swal2-confirm {
            background-color: #006492 !important;
            border-radius: 1.25rem !important;
            padding: 1rem 2rem !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.1em !important;
            font-size: 0.75rem !important;
            box-shadow: 0 10px 20px -5px rgba(0, 100, 146, 0.4) !important;
            transition: all 0.3s !important;
        }
        .swal2-confirm:hover {
            transform: scale(1.05) !important;
            background-color: #0077b6 !important;
        }
        .swal2-cancel {
            border-radius: 1.25rem !important;
            padding: 1rem 2rem !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.1em !important;
            font-size: 0.75rem !important;
            background: #f1f5f9 !important;
            color: #64748b !important;
        }
        .swal2-backdrop-show {
            backdrop-filter: blur(12px) !important;
            background: rgba(15, 23, 42, 0.7) !important;
        }
        .swal2-icon {
            border-width: 2px !important;
            margin-top: 0.5rem !important;
            margin-bottom: 1.5rem !important;
            transform: scale(0.9) !important;
        }

        /* Prevent Horizontal Scroll */
        html, body {
            max-width: 100%;
            overflow-x: hidden;
            position: relative;
        }
    </style>
</head>
