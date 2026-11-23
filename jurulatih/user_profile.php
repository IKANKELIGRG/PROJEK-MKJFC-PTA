<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('jurulatih');
?>


<!DOCTYPE html>

<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Coach Profile | MKJFC Portal</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "surface-variant": "#e1e3e4",
                    "surface-container-high": "#e7e8e9",
                    "on-tertiary-container": "#aab1c5",
                    "on-error-container": "#93000a",
                    "on-primary-container": "#80bea6",
                    "secondary": "#735c00",
                    "on-background": "#191c1d",
                    "inverse-primary": "#95d3ba",
                    "on-surface": "#191c1d",
                    "surface-container-highest": "#e1e3e4",
                    "primary-container": "#064e3b",
                    "on-secondary": "#ffffff",
                    "background": "#f8f9fa",
                    "primary-fixed": "#b0f0d6",
                    "primary": "#003527",
                    "on-secondary-fixed": "#241a00",
                    "on-primary-fixed-variant": "#0b513d",
                    "surface-container": "#edeeef",
                    "error-container": "#ffdad6",
                    "outline-variant": "#bfc9c3",
                    "inverse-surface": "#2e3132",
                    "secondary-container": "#fed65b",
                    "on-tertiary-fixed": "#141b2b",
                    "on-tertiary-fixed-variant": "#404758",
                    "surface-container-lowest": "#ffffff",
                    "on-error": "#ffffff",
                    "on-tertiary": "#ffffff",
                    "tertiary-fixed": "#dce2f7",
                    "tertiary": "#272e3e",
                    "surface-tint": "#2b6954",
                    "on-primary": "#ffffff",
                    "on-surface-variant": "#404944",
                    "surface-bright": "#f8f9fa",
                    "surface-dim": "#d9dadb",
                    "on-primary-fixed": "#002117",
                    "primary-fixed-dim": "#95d3ba",
                    "inverse-on-surface": "#f0f1f2",
                    "outline": "#707974",
                    "surface": "#f8f9fa",
                    "on-secondary-fixed-variant": "#574500",
                    "surface-container-low": "#f3f4f5",
                    "secondary-fixed-dim": "#e9c349",
                    "on-secondary-container": "#745c00",
                    "tertiary-fixed-dim": "#c0c6db",
                    "secondary-fixed": "#ffe088",
                    "error": "#ba1a1a",
                    "tertiary-container": "#3d4455"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "gutter": "24px",
                    "header-height": "72px",
                    "margin-desktop": "40px",
                    "sidebar-width": "280px",
                    "margin-mobile": "16px",
                    "stack-sm": "8px",
                    "stack-md": "16px",
                    "stack-lg": "32px"
            },
            "fontFamily": {
                    "label-md": ["Inter"],
                    "headline-lg": ["Inter"],
                    "display-lg": ["Inter"],
                    "label-sm": ["Inter"],
                    "body-md": ["Inter"],
                    "body-lg": ["Inter"],
                    "headline-md": ["Inter"]
            },
            "fontSize": {
                    "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}],
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .active-nav-border {
            border-left: 4px solid #ffe088;
        }
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>
<body class="text-on-surface bg-background">
<!-- SideNavBar -->
<aside class="fixed left-0 top-0 h-screen w-[280px] bg-primary flex flex-col py-stack-lg z-50">
<div class="px-gutter mb-stack-lg flex flex-col gap-2">
<span class="font-headline-md text-headline-md font-bold text-white">MKJFC</span>
<span class="font-label-sm text-label-sm text-white/60 tracking-widest uppercase">Elite Management</span>
</div>
<nav class="flex-grow flex flex-col space-y-1">
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="dashboard_coach.php">
<span class="material-symbols-outlined" data-icon="dashboard">dashboard</span>
<span class="font-label-md text-label-md">Dashboard</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="player_list.php">
<span class="material-symbols-outlined" data-icon="group">group</span>
<span class="font-label-md text-label-md">Player List</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="attendance.php">
<span class="material-symbols-outlined" data-icon="fact_check">fact_check</span>
<span class="font-label-md text-label-md">Attendance</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="training_plan.php">
<span class="material-symbols-outlined" data-icon="fitness_center">fitness_center</span>
<span class="font-label-md text-label-md">Training Plan</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="player_statistik.php">
<span class="material-symbols-outlined" data-icon="leaderboard">leaderboard</span>
<span class="font-label-md text-label-md">Player Statistics</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="lineup_tactical.php">
<span class="material-symbols-outlined" data-icon="tactic">tactic</span>
<span class="font-label-md text-label-md">Line-up &amp; Tactics</span>
</a>
</nav>
<div class="mt-auto px-gutter pt-stack-lg border-t border-white/10">
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="../logout.php">

<span class="material-symbols-outlined" data-icon="logout">logout</span>
<span class="font-label-md text-label-md">Logout</span>
</a>
</div>
</aside>
<!-- TopNavBar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-header-height bg-surface-container-lowest border-b border-outline-variant flex justify-between items-center px-gutter z-40">
<div class="flex items-center gap-4">
<h1 class="font-headline-md text-headline-md text-on-surface">Coach Profile</h1>
</div>
<div class="flex items-center gap-stack-md">
<div class="h-8 w-[1px] bg-outline-variant mx-2"></div>
<div class="flex items-center gap-3 group cursor-pointer">

    <a href="user_profile.php" class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="font-label-md text-label-md text-on-surface">Coach Padhli</p>
<p class="text-[10px] uppercase font-bold text-outline">Head Coach</p>
</div>
<div class="w-10 h-10 rounded-full overflow-hidden border border-outline-variant ml-2">
<img class="w-full h-full object-cover" src="https://ui-avatars.com/api/?background=e5e7eb&color=6b7280&name=User">
</div>
</a>
 </div>
</div>
</header>
<!-- Main Canvas -->
<main class="ml-[280px] mt-header-height p-margin-desktop min-h-[calc(100vh-72px)]">
<div class="max-w-5xl mx-auto space-y-stack-lg">
<div class="grid grid-cols-1 lg:grid-cols-3 gap-stack-lg items-start">
<!-- Left Column: Profile Card -->
<div class="lg:col-span-1 space-y-stack-lg">
<section class="bg-surface-container-lowest border border-outline-variant p-stack-lg rounded-lg shadow-sm">
<div class="flex flex-col items-center text-center gap-stack-md">
<div class="relative group">
<div class="w-32 h-32 rounded-full overflow-hidden border-2 border-primary-container p-1 bg-surface-container">
<div class="w-full h-full rounded-full overflow-hidden">
<img class="w-full h-full object-cover">
</div>
</div>
<label class="absolute bottom-0 right-0 p-2 bg-primary text-white rounded-full cursor-pointer hover:bg-primary-container transition-all shadow-md" for="avatar-upload">
<span class="material-symbols-outlined text-sm" data-icon="edit">edit</span>
<input class="hidden" id="avatar-upload" type="file"/>
</label>
</div>
<div class="space-y-1">
<h2 class="font-headline-md text-headline-md text-on-surface">Padhli Bin Mat Husin</h2>
<p class="font-body-md text-body-md text-on-surface-variant">Lesen Grade B</p>
<div class="flex justify-center gap-2 mt-2">
<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed rounded-full text-[10px] font-bold uppercase tracking-wider">Active</span>
<span class="px-3 py-1 bg-surface-variant text-on-surface-variant rounded-full text-[10px] font-bold uppercase tracking-wider">Since 2024</span>
</div>
</div>
</div>
<div class="mt-stack-lg pt-stack-lg border-t border-outline-variant">
<div class="flex justify-between items-center py-2">
<span class="font-label-sm text-label-sm text-on-surface-variant">Portal Access</span>
<span class="font-label-md text-label-md text-primary font-bold">Admin/Coach</span>
</div>
<div class="flex justify-between items-center py-2">
<span class="font-label-sm text-label-sm text-on-surface-variant">Last Login</span>
<span class="font-label-md text-label-md text-on-surface">2 hours ago</span>
</div>
</div>
</section>


</div>
<!-- Right Column: Forms -->
<div class="lg:col-span-2 space-y-stack-lg">
<!-- Personal Information -->
<section class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden shadow-sm">
<div class="p-stack-lg border-b border-outline-variant bg-surface-container-low/50">
<h3 class="font-headline-md text-headline-md text-on-surface">Personal Information</h3>
<p class="font-body-md text-body-md text-on-surface-variant">Update your professional contact details and primary address.</p>
</div>
<div class="p-stack-lg space-y-stack-md">
<div class="grid grid-cols-1 md:grid-cols-2 gap-stack-md">
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Full Name</label>
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none" type="text" value="Padhli Bin Mat Husin"/>
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Username (Read-only)</label>
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant bg-surface-variant/30 text-on-surface-variant text-body-md cursor-not-allowed outline-none" readonly="" type="text" value="Pochek@77"/>
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Phone Number</label>
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none" type="tel" value="+60-17702-0076"/>
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Email Address</label>
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none" type="email" value="pochek1561@gmail.com"/>
</div>
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Physical Address</label>
<textarea class="w-full p-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none resize-none" rows="3">Taman Wangi,Gua Musang Kelantan</textarea>
</div>
<div class="flex justify-end pt-4">
<button class="px-stack-lg h-12 bg-primary text-white font-label-md text-label-md hover:bg-primary-container transition-all active:opacity-90">
                                    Update Profile
                                </button>
</div>
</div>
</section>
<!-- Security Section -->
<section class="bg-surface-container-lowest border border-outline-variant rounded-lg overflow-hidden shadow-sm">
<div class="p-stack-lg border-b border-outline-variant bg-surface-container-low/50">
<h3 class="font-headline-md text-headline-md text-on-surface">Security</h3>
<p class="font-body-md text-body-md text-on-surface-variant">Manage your password and account protection settings.</p>
</div>
<div class="p-stack-lg space-y-stack-md">
<div class="space-y-stack-md">
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Current Password</label>
<div class="relative">
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none" placeholder="••••••••••••" type="password"/>
<span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-on-surface-variant cursor-pointer" data-icon="visibility">visibility</span>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-stack-md">
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">New Password</label>
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none" type="password"/>
</div>
<div class="space-y-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Confirm New Password</label>
<input class="w-full h-12 px-4 rounded-lg border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary transition-all text-body-md outline-none" type="password"/>
</div>
</div>
</div>
<div class="bg-surface-container-low p-stack-md rounded-lg flex items-start gap-4">
<span class="material-symbols-outlined text-primary mt-1" data-icon="info">info</span>
<div>
<p class="font-label-sm text-label-sm text-on-surface font-bold">Password Requirements:</p>
<ul class="font-label-sm text-label-sm text-on-surface-variant list-disc ml-4 mt-1">
<li>Minimum 8 characters long</li>
<li>At least one uppercase letter</li>
<li>At least one number or symbol</li>
</ul>
</div>
</div>
<div class="flex justify-end pt-4">
<button class="px-stack-lg h-12 bg-white border border-primary text-primary font-label-md text-label-md hover:bg-surface-variant/20 transition-all active:scale-95">
                                    Change Password
                                </button>
</div>
</div>
</section>
<!-- Danger Zone -->
<div class="p-stack-lg border border-error/30 bg-error-container/10 rounded-lg flex justify-between items-center">
<div>
<h4 class="font-label-md text-label-md text-error font-bold">Deactivate Account</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Temporarily disable your portal access. This action can be reversed by club admin.</p>
</div>
<button class="px-stack-md py-2 border border-error text-error font-label-sm text-label-sm hover:bg-error/5 transition-all">
                            Request Deactivation
                        </button>
</div>
</div>
</div>
</div>
</main>
<script>
        // Micro-interactions for form focus states
        const inputs = document.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.querySelector('label')?.classList.add('text-primary');
            });
            input.addEventListener('blur', () => {
                input.parentElement.querySelector('label')?.classList.remove('text-primary');
            });
        });

        // Simple visibility toggle for password
        const passwordToggle = document.querySelector('[data-icon="visibility"]');
        if (passwordToggle) {
            passwordToggle.addEventListener('click', function() {
                const input = this.previousElementSibling;
                if (input.type === 'password') {
                    input.type = 'text';
                    this.innerText = 'visibility_off';
                } else {
                    input.type = 'password';
                    this.innerText = 'visibility';
                }
            });
        }
    </script>
</body></html>