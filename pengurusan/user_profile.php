<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('pengurusan');
?>

<!DOCTYPE html><html lang="en" class="light" style=""><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet"><script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script><meta charset="utf-8"><script id="tailwind-config">try{
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "tertiary-container": "#3d4455",
                    "inverse-primary": "#95d3ba",
                    "error-container": "#ffdad6",
                    "on-secondary-fixed": "#241a00",
                    "surface-container": "#edeeef",
                    "inverse-on-surface": "#f0f1f2",
                    "tertiary": "#272e3e",
                    "secondary-fixed-dim": "#e9c349",
                    "on-secondary": "#ffffff",
                    "primary": "#003527",
                    "on-tertiary-container": "#aab1c5",
                    "surface-variant": "#e1e3e4",
                    "on-primary-fixed": "#002117",
                    "on-error-container": "#93000a",
                    "on-surface": "#191c1d",
                    "surface-tint": "#2b6954",
                    "surface-container-high": "#e7e8e9",
                    "on-primary-fixed-variant": "#0b513d",
                    "tertiary-fixed-dim": "#c0c6db",
                    "surface-dim": "#d9dadb",
                    "surface-container-low": "#f3f4f5",
                    "surface-container-highest": "#e1e3e4",
                    "primary-fixed-dim": "#95d3ba",
                    "on-secondary-fixed-variant": "#574500",
                    "background": "#f8f9fa",
                    "secondary-container": "#fed65b",
                    "on-surface-variant": "#404944",
                    "on-background": "#191c1d",
                    "error": "#ba1a1a",
                    "on-tertiary-fixed-variant": "#404758",
                    "surface-container-lowest": "#ffffff",
                    "on-primary-container": "#80bea6",
                    "on-error": "#ffffff",
                    "on-primary": "#ffffff",
                    "secondary-fixed": "#ffe088",
                    "outline": "#707974",
                    "on-tertiary": "#ffffff",
                    "surface-bright": "#f8f9fa",
                    "primary-fixed": "#b0f0d6",
                    "on-tertiary-fixed": "#141b2b",
                    "surface": "#f8f9fa",
                    "inverse-surface": "#2e3132",
                    "tertiary-fixed": "#dce2f7",
                    "secondary": "#735c00",
                    "outline-variant": "#bfc9c3",
                    "on-secondary-container": "#745c00",
                    "primary-container": "#064e3b"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "sidebar-width": "280px",
                    "stack-lg": "32px",
                    "gutter": "24px",
                    "margin-desktop": "40px",
                    "stack-md": "16px",
                    "margin-mobile": "16px",
                    "stack-sm": "8px",
                    "header-height": "72px"
            },
            "fontFamily": {
                    "label-sm": ["Inter"],
                    "label-md": ["Inter"],
                    "body-md": ["Inter"],
                    "headline-md": ["Inter"],
                    "headline-lg": ["Inter"],
                    "body-lg": ["Inter"],
                    "display-lg": ["Inter"]
            },
            "fontSize": {
                    "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}],
                    "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500"}],
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}]
            }
          },
        },
      }
    }catch(_e){}</script></head><body class="bg-background text-on-surface">
<!-- SideNavBar -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- TopNavBar -->
<header class="fixed top-0 right-0 h-[72px] w-[calc(100%-280px)] bg-surface-container-lowest border-b border-outline-variant flex justify-between items-center px-gutter z-40">
<div class="flex items-center bg-surface-container-low rounded-lg px-4 py-2 w-96">
</div>
<div class="flex items-center space-x-6">
<button class="relative text-on-surface-variant hover:bg-surface-container-low p-2 rounded-full transition-colors duration-200">
<span class="material-symbols-outlined" data-icon="notifications">notifications</span>
<span class="absolute top-1 right-1 w-2 h-2 bg-error rounded-full"></span>
</button><button class="text-on-surface-variant hover:bg-surface-container-low p-2 rounded-full transition-colors duration-200">
<span class="material-symbols-outlined" data-icon="dark_mode">dark_mode</span>
</button>

<div class="flex items-center gap-3 pl-6 border-l border-outline-variant">
<a href="user_profile.php" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="text-label-md font-bold text-on-surface">Admin User</p>
<p class="text-label-sm text-on-surface-variant opacity-70">Club Administrator</p>
</div>
<div class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed font-bold border border-outline-variant">
AU
</div>
</a>
</div>
</header>
<!-- Main Canvas -->
<main class="ml-[280px] pt-[72px] p-margin-desktop min-h-screen bg-background">
<div class="max-w-5xl mx-auto">
<header class="mb-stack-lg">
<h2 class="font-headline-lg text-headline-lg text-primary">User Profile</h2>
<p class="font-body-md text-body-md text-on-surface-variant">Manage your account settings and security preferences.</p>
</header>
<!-- Profile Header Card (Avatar) -->
<section class="mb-stack-lg bg-surface-container-lowest border border-outline-variant rounded-xl p-gutter flex items-center space-x-8">
<div class="relative group">
<div class="w-32 h-32 rounded-full overflow-hidden border-4 border-primary-fixed shadow-sm">
<img class="w-full h-full object-cover" >
</div>
<button class="absolute bottom-0 right-0 bg-primary text-on-primary p-2 rounded-full shadow-lg hover:bg-on-primary-fixed-variant transition-all">
<span class="material-symbols-outlined text-[20px]" data-icon="photo_camera">photo_camera</span>
</button>
</div>
<div class="flex-grow">
<h3 class="font-headline-md text-headline-md text-on-surface">Admin User</h3>
<p class="font-body-md text-body-md text-on-surface-variant">admin@mkjfc-portal.com</p>

</div>
</div>
</section>
<!-- Grid for Sections -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter">
<!-- Personal Information -->
<section class="bg-surface-container-lowest border border-outline-variant rounded-xl p-gutter flex flex-col h-full">
<div class="flex items-center space-x-3 mb-stack-lg">
<div class="w-10 h-10 rounded-lg bg-primary-fixed flex items-center justify-center text-primary">
<span class="material-symbols-outlined" data-icon="badge">badge</span>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface">Personal Information</h3>
</div>
<div class="space-y-stack-md flex-grow">
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant block">Full Name</label>
<input class="w-full bg-background border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary transition-all" type="text" value="Padhli Bin Mat Husin">
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant block">Email Address</label>
<input class="w-full bg-background border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary transition-all" placeholder="admin@mkjfc-portal.com" type="email">
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant block">Phone Number</label>
<input class="w-full bg-background border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary transition-all" placeholder="+60 19699 7084" type="tel">
</div>
</div>
<div class="mt-stack-lg pt-stack-lg border-t border-outline-variant flex justify-end">
<button class="px-gutter py-3 bg-primary text-on-primary rounded-lg font-label-md text-label-md hover:bg-on-primary-fixed-variant transition-colors duration-200">
                            Save Changes
                        </button>
</div>
</section>
<!-- Security & Password -->
<section class="bg-surface-container-lowest border border-outline-variant rounded-xl p-gutter flex flex-col h-full">
<div class="flex items-center space-x-3 mb-stack-lg">
<div class="w-10 h-10 rounded-lg bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed">
<span class="material-symbols-outlined" data-icon="lock_reset">lock_reset</span>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface">Security &amp; Password</h3>
</div>
<div class="space-y-stack-md flex-grow">
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant block">Current Password</label>
<div class="relative">
<input class="w-full bg-background border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary transition-all" placeholder="••••••••••••" type="password">
<span class="material-symbols-outlined absolute right-3 top-3 text-on-surface-variant cursor-pointer hover:text-primary transition-colors" data-icon="visibility">visibility</span>
</div>
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant block">New Password</label>
<input class="w-full bg-background border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary transition-all" placeholder="Min. 8 characters" type="password">
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant block">Confirm New Password</label>
<input class="w-full bg-background border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary transition-all" placeholder="Re-enter password" type="password">
</div>
</div>
<div class="mt-stack-lg pt-stack-lg border-t border-outline-variant flex justify-end">
<button class="px-gutter py-3 bg-primary text-on-primary rounded-lg font-label-md text-label-md hover:bg-on-primary-fixed-variant transition-colors duration-200">
                            Update Security
                        </button>
</div>
</section>


<script>
        // Simple micro-interaction for password visibility toggling
        document.querySelectorAll('[data-icon="visibility"]').forEach(icon => {
            icon.addEventListener('click', function() {
                const input = this.previousElementSibling;
                if (input.type === 'password') {
                    input.type = 'text';
                    this.textContent = 'visibility_off';
                } else {
                    input.type = 'password';
                    this.textContent = 'visibility';
                }
            });
        });

        // Add a subtle scroll shadow to the header
        window.addEventListener('scroll', () => {
            const header = document.querySelector('header');
            if (window.scrollY > 10) {
                header.classList.add('shadow-sm');
            } else {
                header.classList.remove('shadow-sm');
            }
        });
    </script>

</body></html>