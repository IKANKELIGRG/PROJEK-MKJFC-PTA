<?php
// Templat atas untuk halaman awam (login, lupa & reset kata laluan)
// Tetapkan $judul dan $subtajuk sebelum include fail ini.
?>
<!DOCTYPE html>

<html class="dark" lang="ms"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?= htmlspecialchars($judul) ?> | MKJ FC Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&amp;family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "on-secondary-fixed-variant": "#544600",
                    "on-error-container": "#ffdad6",
                    "background": "#111415",
                    "on-background": "#e1e3e4",
                    "error-container": "#93000a",
                    "on-primary-container": "#75958a",
                    "tertiary": "#c6c6c6",
                    "surface-bright": "#373a3b",
                    "inverse-surface": "#e1e3e4",
                    "on-tertiary-fixed": "#1b1b1b",
                    "surface-dim": "#111415",
                    "outline-variant": "#414845",
                    "surface-variant": "#323536",
                    "on-secondary-container": "#725f00",
                    "on-tertiary-container": "#8e8e8e",
                    "surface-container-lowest": "#0c0f10",
                    "on-surface-variant": "#c1c8c4",
                    "tertiary-container": "#272727",
                    "surface-container-high": "#282a2b",
                    "inverse-primary": "#46645b",
                    "secondary-container": "#ffdb3c",
                    "on-tertiary": "#303030",
                    "outline": "#8b928f",
                    "secondary": "#fff9ef",
                    "secondary-fixed": "#ffe16d",
                    "surface-container-highest": "#323536",
                    "error": "#ffb4ab",
                    "primary-container": "#0d2c24",
                    "surface-tint": "#adcec1",
                    "on-primary-fixed": "#012019",
                    "primary": "#adcec1",
                    "on-primary": "#18362d",
                    "on-surface": "#e1e3e4",
                    "on-error": "#690005",
                    "surface-container": "#1d2021",
                    "surface": "#111415",
                    "tertiary-fixed": "#e2e2e2",
                    "surface-container-low": "#191c1d",
                    "inverse-on-surface": "#2e3132",
                    "primary-fixed": "#c8eadd",
                    "primary-fixed-dim": "#adcec1",
                    "on-secondary-fixed": "#221b00",
                    "on-tertiary-fixed-variant": "#474747",
                    "tertiary-fixed-dim": "#c6c6c6",
                    "secondary-fixed-dim": "#e9c400",
                    "on-secondary": "#3a3000",
                    "on-primary-fixed-variant": "#2f4c43"
            },
            "borderRadius": {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "full": "9999px"
            },
            "spacing": {
                    "container-margin": "24px",
                    "base": "4px",
                    "gutter": "16px",
                    "sidebar-width": "280px",
                    "section-gap": "32px"
            },
            "fontFamily": {
                    "label-bold": ["Inter"],
                    "display-lg": ["Montserrat"],
                    "headline-lg-mobile": ["Montserrat"],
                    "body-md": ["Inter"],
                    "headline-md": ["Montserrat"],
                    "headline-lg": ["Montserrat"],
                    "label-sm": ["Inter"],
                    "body-lg": ["Inter"],
                    "headline-xl": ["Montserrat"]
            },
            "fontSize": {
                    "label-bold": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "800"}],
                    "headline-lg-mobile": ["20px", {"lineHeight": "28px", "fontWeight": "700"}],
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "headline-md": ["20px", {"lineHeight": "28px", "fontWeight": "600"}],
                    "headline-lg": ["24px", {"lineHeight": "32px", "fontWeight": "700"}],
                    "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "500"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "headline-xl": ["32px", {"lineHeight": "40px", "fontWeight": "700"}]
            }
          },
        },
      }
    </script>
<style>
        .glass-panel {
            background: rgba(17, 20, 21, 0.6);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .stadium-overlay {
            background: linear-gradient(180deg, rgba(17, 20, 21, 0.4) 0%, rgba(17, 20, 21, 0.9) 100%);
        }
        .role-card input:checked + div {
            border-color: #ffe16d;
            background: rgba(255, 225, 109, 0.1);
            box-shadow: 0 0 15px rgba(255, 225, 109, 0.2);
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>
<body class="bg-background text-on-background font-body-md min-h-screen flex items-center justify-center">
<div class="fixed inset-0 z-0">
<div class="w-full h-full bg-cover bg-center scale-105" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuBuFhScMQHswo8wOHBeF2KpZnQqoetX5iBFPmp84lB31-S0tcpkaICYfDlcQN9tqKOI3WBLiO2MKMWoPcEMhmKWcmYpk-lvSWbUlI0NJpHzGbeOSFsPNJTM2Rt8P8jy9_OSe_Ho4equ8nZgNsfgHrPHxP2D68jEjWGhkJcUJ7TafCsF0GHmN9Gt8eJDqvA1raglW-jges8kem_KywV7t7v_P8XKLLRhDQqccnulrWUkOEayQbK8ZaQfcjWS9Fni201uOiX9p5k2I_P0')"></div>
<div class="absolute inset-0 stadium-overlay"></div>
</div>
<main class="relative z-10 w-full max-w-lg px-container-margin py-section-gap">
<div class="glass-panel rounded-xl p-8 md:p-12 shadow-2xl flex flex-col items-center">
<div class="mb-8 text-center">
<img alt="Musang King Junior FC Logo" class="w-32 h-32 md:w-40 md:h-40 mx-auto drop-shadow-[0_0_20px_rgba(255,225,109,0.3)]" src="assets/img/logo_muse_king.png"/>
<h1 class="mt-6 font-headline-xl text-headline-xl text-secondary-fixed uppercase tracking-tight">MKJ FC</h1>
<p class="font-label-bold text-label-bold text-on-surface-variant uppercase tracking-widest opacity-80"><?= htmlspecialchars($subtajuk) ?></p>
</div>
