<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5, user-scalable=yes">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="theme-color" content="#0ea5e9">
    <title>PT. Artha Solusi Aditama - Solusi Teknologi Terdepan</title>
    <link rel="icon" href="public/assets/images/logo.png" type="image/x-icon">
    <meta name="description" content="PT. Artha Solusi Aditama - Menyediakan solusi teknologi terdepan untuk bisnis Anda">
    <meta name="keywords" content="teknologi, solusi bisnis, IT solutions, Artha Solusi Aditama">
    <meta name="author" content="PT. Artha Solusi Aditama">
    
    <!-- Open Graph / Social Media -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="PT. Artha Solusi Aditama">
    <meta property="og:description" content="Solusi Teknologi Terdepan untuk Bisnis Anda">
    <meta property="og:image" content="public/assets/images/logo.png">
    
    <!-- DNS Prefetch for faster loading -->
    <link rel="dns-prefetch" href="//cdn.tailwindcss.com">
    <link rel="dns-prefetch" href="//cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .hero-bg {
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 25%, #7dd3fc 50%, #38bdf8 75%, #0ea5e9 100%);
            position: relative;
            overflow: hidden;
        }

        /* More aggressive footer and spacing reductions (mobile + slight desktop tightening) */
        @media (max-width: 480px) {
            /* Reduce overall footer vertical padding and inner gaps */
            footer.bg-gradient-to-br {
                padding-top: 0.6rem !important;
                padding-bottom: 0.6rem !important;
            }
            footer .max-w-7xl { padding-left: 0.5rem !important; padding-right: 0.5rem !important; }
            footer .grid.md\:grid-cols-4 > * { margin-bottom: 0.35rem !important; }
            footer .h-12 { height: 2rem !important; }
            footer img.h-12 { height: 1.8rem !important; }
            footer .text-gray-300, footer .text-sm { font-size: 0.78rem !important; line-height: 1 !important; }
            footer .w-10.h-10 { width: 1.9rem !important; height: 1.9rem !important; }
            footer .w-10.h-10 i { font-size: 0.75rem !important; }
            footer .border-t { padding-top: 0.4rem !important; }
            footer .pt-8 { padding-top: 0.4rem !important; }
            footer .space-y-4 { gap: 0.25rem !important; }
            footer .space-x-4 { gap: 0.25rem !important; }
            /* Reduce contact item padding inside footer */
            footer .flex.items-start, footer .flex.items-center { padding-top: 0.15rem !important; padding-bottom: 0.15rem !important; }
        }

        /* Slight desktop tightening so footer doesn't look overly tall on medium screens */
        footer.bg-gradient-to-br {
            padding-top: 3rem;
            padding-bottom: 3rem;
        }
        @media (min-width: 768px) and (max-width: 1024px) {
            footer.bg-gradient-to-br { padding-top: 2rem; padding-bottom: 2rem; }
        }

        /* Allow contact text to break on desktop to prevent icon squishing */
        footer .flex.items-start span { flex: 1; min-width: 0; word-break: break-word; }
        /* Center icons vertically in contact items */
        footer .flex.items-start { align-items: center !important; }
        /* Make contact text smaller to prevent icon squishing */
        footer .text-sm { font-size: 0.8rem !important; line-height: 1.2 !important; }
        /* Prevent squishing of icons in contact section above footer */
        #contact .w-12.h-12 { flex-shrink: 0 !important; }
        #contact .w-12.h-12 i { font-size: 1.5rem !important; }

        /* Make footer logo larger on desktop and mobile */
        footer img.h-12 { height: 2.5rem !important; }
        header img.h-12 { height: 2.75rem !important; }

        /* Increase margin for contact icon on desktop to move text right */
        footer .w-8.h-8 { margin-right: 1rem !important; }

        @media (max-width: 640px) {
            footer img.h-12 { height: 2.8rem !important; }
            header img.h-12 { height: 2.25rem !important; }
        }

        /* Mobile footer layout: logo above, two columns (Services | Contact), social links under a divider, copyright below */
        @media (max-width: 640px) {
            /* Make footer relative so absolutely-positioned icons can be placed relative to it */
                footer { position: relative; padding-top: 1.2rem !important; padding-bottom: 3.2rem !important; }

            footer .max-w-7xl .grid {
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                grid-auto-rows: auto;
                gap: 0.75rem !important;
                position: static;
                padding-top: 0.5rem !important;
            }

            /* Logo full width on top, left-aligned (not centered) */
            footer .max-w-7xl .grid > :nth-child(1) {
                grid-column: 1 / -1;
                display: flex;
                flex-direction: column;
                align-items: flex-start; 
                text-align: left;
                gap: 0.25rem;
                padding-left: 0.25rem;
            }
            /* Hide the long description in the logo column to save space */
            footer .max-w-7xl .grid > :nth-child(1) p { display: none !important; }

            /* Two column layout: Services (2nd child) left, Contact (4th child) right */
            footer .max-w-7xl .grid > :nth-child(2) { grid-column: 1 / 2; }
            footer .max-w-7xl .grid > :nth-child(4) { grid-column: 2 / 3; }

            /* Remove the Company column */
            footer .max-w-7xl .grid > :nth-child(3) { display: none !important; }

            /* Social links are moved outside the grid; no absolute positioning needed here */

            /* Ensure divider and grid have modest spacing so icons and logo don't overlap */
            footer > .max-w-7xl > .border-t { margin-top: 1rem !important; }
            footer > .max-w-7xl > .border-t.pt-8 { padding-top: 0.6rem !important; }

            /* Slightly smaller social icon sizes on narrow screens */
            footer .w-10.h-10 { width: 1.9rem !important; height: 1.9rem !important; }
            footer .w-10.h-10 i { font-size: 0.78rem !important; }
            /* Increase contact icon size on mobile to prevent squishing */
            footer .w-8.h-8 { width: 2rem !important; height: 2rem !important; }
            /* Ensure contact text wraps properly */
            footer .text-sm { white-space: normal !important; word-wrap: break-word !important; }
            /* Remove visible border/separator between header and nav on mobile */
            #main-header { border-bottom: 0 !important; }
            #main-nav { border-top: 0 !important; }
            /* Reduce header/nav background contrast and shadow on mobile */
            #main-header, #main-nav { box-shadow: none !important; background: rgba(255,255,255,0.95) !important; }
            /* Enlarge header logo text slightly on mobile */
            #main-header h1 { font-size: 1.25rem !important; }
            /* Enlarge hero title text slightly on mobile */
            #home h1 { font-size: 2rem !important; }
            /* Adjust hero content to fit on mobile without cutting */
            #home .text-2xl { font-size: 0.9rem !important; line-height: 1.3 !important; }
            #home .text-lg { font-size: 0.8rem !important; line-height: 1.2 !important; }
            #home .mb-12 { margin-bottom: 0.5rem !important; }
            #home .px-10 { padding-left: 0.75rem !important; padding-right: 0.75rem !important; }
            #home .py-4 { padding-top: 0.375rem !important; padding-bottom: 0.375rem !important; }
            /* Hide the long description paragraph on mobile */
            #home p.opacity-90 { display: none !important; }
            /* Adjust hero padding on mobile to center content better */
            #home { padding-top: 4rem !important; }
            /* Enlarge contact section title on mobile */
            #contact h2 { font-size: 3rem !important; padding-bottom: 0.5rem !important; }
        }
        .hero-bg::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 80%, rgba(14, 165, 233, 0.15) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(59, 130, 246, 0.1) 0%, transparent 50%),
                        radial-gradient(circle at 40% 40%, rgba(6, 182, 212, 0.08) 0%, transparent 50%);
            animation: gradientShift 20s ease-in-out infinite;
        }
        /* Sidebar overlay: hidden by default, shown when parent has .open
           - Use display:none + transparent background so no dark blur appears when closed
           - Only apply panel shadow when sidebar is open to avoid persistent right-side shadow */
        #mobile-sidebar { pointer-events: none; }
        #mobile-sidebar #sidebar-overlay {
            display: none; /* keep it out of flow when closed */
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s;
            z-index: 40;
            pointer-events: none;
            background-color: transparent; /* no dark background when closed */
            backdrop-filter: none !important;
        }
        #mobile-sidebar.open { pointer-events: auto; }
        #mobile-sidebar.open #sidebar-overlay {
            display: block;
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: none !important; /* avoid browser-specific blur artifacts */
        }
        #mobile-sidebar-panel { z-index: 50; pointer-events: auto; box-shadow: none !important; }
        #mobile-sidebar.open #mobile-sidebar-panel { box-shadow: 0 25px 50px rgba(0,0,0,0.25) !important; }
        @keyframes gradientShift {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(120deg); }
            66% { transform: translate(-20px, 20px) rotate(240deg); }
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .service-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(14, 165, 233, 0.1);
            border-radius: 24px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(14, 165, 233, 0.08);
        }
        .service-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(14, 165, 233, 0.05), transparent);
            transition: left 0.6s;
        }
        .service-card:hover::before {
            left: 100%;
        }
        .service-card:hover {
            transform: translateY(-12px) scale(1.03);
            box-shadow: 0 20px 40px rgba(14, 165, 233, 0.15), 0 0 40px rgba(14, 165, 233, 0.1);
            border-color: rgba(14, 165, 233, 0.2);
        }

        .client-logo {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            filter: grayscale(100%) contrast(0.8);
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(14, 165, 233, 0.15);
            border-radius: 20px;
        }
        .client-logo:hover {
            transform: scale(1.1) rotate(2deg);
            filter: grayscale(0%) contrast(1.2);
            box-shadow: 0 15px 35px rgba(14, 165, 233, 0.2);
            border-color: rgba(14, 165, 233, 0.3);
        }

        .fade-in {
            animation: fadeIn 1.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .slide-up {
            opacity: 0;
            transform: translateY(50px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .slide-up.animate {
            opacity: 1;
            transform: translateY(0);
        }

        .staggered-slide-up .client-logo {
            opacity: 0;
            transform: translateY(150px) scale(0.8);
            transition: opacity 1s ease-out, transform 1s ease-out;
        }
        .staggered-slide-up .client-logo.animate {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
        .bounce-in {
            animation: bounceIn 1.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }
        .floating {
            animation: floating 4s ease-in-out infinite 1.2s;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(60px) scale(0.9); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes bounceIn {
            0% { opacity: 0; transform: scale(0.3) rotate(-10deg); }
            50% { opacity: 1; transform: scale(1.05) rotate(2deg); }
            70% { transform: scale(0.95) rotate(-1deg); }
            100% { opacity: 1; transform: scale(1) rotate(0deg); }
        }
        @keyframes slideInFromBottom {
            0% { opacity: 0; transform: translateY(200px) scale(0.5); }
            50% { opacity: 0.5; transform: translateY(100px) scale(0.7); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes floating {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            25% { transform: translateY(-15px) rotate(1deg); }
            50% { transform: translateY(-10px) rotate(-0.5deg); }
            75% { transform: translateY(-5px) rotate(0.5deg); }
        }

        .glow-text {
            text-shadow: 0 0 20px rgba(59, 130, 246, 0.5), 0 0 40px rgba(59, 130, 246, 0.3);
        }

        .particle {
            position: absolute;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 50%;
            animation: particleFloat 8s linear infinite;
        }

        @keyframes particleFloat {
            from { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            to { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
        }

        .nav-blur {
            backdrop-filter: blur(20px);
            background: rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 50;
        }

        .text-gradient {
            background: linear-gradient(135deg, #0ea5e9, #3b82f6, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .button-glow {
            position: relative;
            overflow: hidden;
        }
        .button-glow::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.5s;
        }
        .service-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
        .service-card:hover .fa {
            transform: scale(1.1);
            transition: transform 0.3s ease;
        }

        /* Contact info hover effects */
        .contact-item:hover {
            transform: translateX(8px);
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.1);
        }
        .contact-item:hover .fa {
            transform: scale(1.1);
            transition: transform 0.3s ease;
        }

        /* Page Transition Styles */
        .page-transition {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.5s ease;
        }

        .page-transition.active {
            opacity: 1;
            visibility: visible;
        }

        .transition-content {
            text-align: center;
            color: white;
        }

        .loading-spinner {
            width: 60px;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #06b6d4, #3b82f6);
            background-size: 200% 100%;
            animation: loading-bar 1.5s ease-in-out infinite;
            margin: 0 auto 20px;
            border-radius: 2px;
        }

        /* Additional focused mobile tweaks: further reduce fonts and footer spacing */
        @media (max-width: 480px) {
            html, body { font-size: 13px !important; }

            /* Reduce hero headings and general large text */
            h1.text-5xl, h1.text-4xl, .text-5xl, .text-4xl { font-size: 1.6rem !important; line-height: 1.1 !important; }
            h2.text-4xl, h2.text-3xl, .text-3xl, .text-2xl { font-size: 1.1rem !important; }

            /* Make buttons smaller on mobile */
            .button-glow, .inline-flex, .inline-flex.items-center { padding-left: .75rem !important; padding-right: .75rem !important; padding-top: .5rem !important; padding-bottom: .5rem !important; }

            /* Reduce footer vertical padding to make it less tall */
            footer { padding-top: 1rem !important; padding-bottom: 1rem !important; }
            footer .py-16 { padding-top: 1rem !important; padding-bottom: 1rem !important; }

            /* Tighter spacing for cards */
            .service-card, .glass-card, .project-card { padding: .75rem !important; }

            /* Slightly reduce the hero section min height on very small screens */
            .hero-bg.min-h-screen { min-height: 60vh !important; }
            /* Hide the third footer column (Company) on small screens to reduce height/clutter */
            footer .max-w-7xl > .grid > :nth-child(3) { display: none !important; }
        }

        @keyframes loading-bar {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        .fade-out {
            animation: fadeOut 0.3s ease-out forwards;
        }

        .fade-in {
            animation: fadeIn 0.3s ease-in forwards;
        }

        @keyframes fadeOut {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }

        @keyframes fadeIn {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">

    <!-- Header -->
    <header class="fixed w-full z-40 bg-white/80 backdrop-blur-md border-b border-white/20 transition-transform duration-300 opacity-100" id="main-header">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <div class="flex items-center gap-4">
                    <div class="bg-white p-2 rounded-full shadow-sm border border-white/30">
                        <img class="h-12 w-auto block" src="public/assets/images/logo.png" alt="PT. Artha Solusi Aditama">
                    </div>
                    <div>
                        <h1 class="text-xl font-bold bg-gradient-to-r from-blue-600 via-slate-800 to-blue-500 bg-clip-text text-transparent">PT. Artha Solusi Aditama</h1>
                        <p class="text-sm text-slate-600 font-medium">PROVIDING SOLUTION WITH CARE</p>
                    </div>
                </div>
                <div class="hidden md:flex items-center space-x-4">
                    <a href="src/auth/login.php" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-full text-sm font-medium transition">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login</span>
                    </a>
                </div>
                <div class="md:hidden ml-3">
                    <button class="text-slate-700 hover:text-blue-600 p-2" id="mobile-menu-button-header">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="fixed w-full z-50 bg-white/90 backdrop-blur-md border-b border-white/10 transition-transform duration-300 hidden md:block" id="main-nav" style="top: 80px;">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center h-16">
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="text-slate-700 hover:text-blue-600 transition font-medium relative group">
                        Home
                        <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </a>
                    <a href="pages/about.php" class="text-slate-700 hover:text-blue-600 transition font-medium relative group">
                        About Us
                        <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </a>
                    <a href="pages/service.php" class="text-slate-700 hover:text-blue-600 transition font-medium relative group">
                        Services
                        <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </a>
                    <a href="pages/project.php" class="text-slate-700 hover:text-blue-600 transition font-medium relative group">
                        Project Reference
                        <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </a>
                    <a href="pages/contact.php" class="text-slate-700 font-medium">
                        Contact Us
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Sidebar -->
    <div id="mobile-sidebar" class="fixed inset-0 z-50 md:hidden">
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" id="sidebar-overlay"></div>
        <div id="mobile-sidebar-panel" class="absolute right-0 top-0 h-full w-80 bg-white shadow-2xl transform translate-x-full transition-transform duration-300 ease-in-out">
            <div class="flex flex-col h-full">
                <!-- Header -->
                <div class="flex items-center justify-between p-6 border-b border-gray-200">
                    <div class="flex items-center gap-3">
                        <img class="h-10 w-auto" src="public/assets/images/logo.png" alt="PT. Artha Solusi Aditama">
                        <div>
                            <h2 class="text-sm font-bold text-gray-900">PT. Artha Solusi Aditama</h2>
                            <p class="text-xs text-gray-600">Menu</p>
                        </div>
                    </div>
                    <button class="text-gray-500 hover:text-gray-700 p-2" id="close-sidebar">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>

                <!-- Navigation Links -->
                <div class="flex-1 overflow-y-auto py-6">
                    <nav class="px-6 space-y-2">
                        <a href="index.php" class="flex items-center gap-3 px-4 py-3 font-semibold text-blue-600 bg-blue-50 rounded-xl transition-colors">
                            <i class="fas fa-home w-5"></i>
                            <span>Home</span>
                        </a>
                        <a href="pages/about.php" class="flex items-center gap-3 px-4 py-3 font-semibold text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-xl transition-colors">
                            <i class="fas fa-info-circle w-5"></i>
                            <span>About Us</span>
                        </a>
                        <a href="pages/service.php" class="flex items-center gap-3 px-4 py-3 font-semibold text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-xl transition-colors">
                            <i class="fas fa-cogs w-5"></i>
                            <span>Services</span>
                        </a>
                        <a href="pages/project.php" class="flex items-center gap-3 px-4 py-3 font-semibold text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-xl transition-colors">
                            <i class="fas fa-project-diagram w-5"></i>
                            <span>Project Reference</span>
                        </a>
                        <a href="pages/contact.php" class="flex items-center gap-3 px-4 py-3 font-semibold text-gray-700 hover:bg-blue-50 hover:text-blue-600 rounded-xl transition-colors">
                            <i class="fas fa-phone w-5"></i>
                            <span>Contact Us</span>
                        </a>
                    </nav>

                    <!-- Contact Info in Sidebar -->
                    <div class="px-6 mt-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Get In Touch</h3>
                        <div class="space-y-3">
                            <a href="tel:+628117710113" class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl hover:bg-gray-100 transition-colors">
                                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-phone text-white"></i>
                                </div>
                                <span class="text-sm">+62 811-7710-113</span>
                            </a>
                            <a href="mailto:artha@artha.co.id" class="flex items-center gap-3 p-3 bg-gray-50 rounded-xl hover:bg-gray-100 transition-colors">
                                <div class="w-10 h-10 bg-sky-500 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-envelope text-white"></i>
                                </div>
                                <span class="text-sm">artha@artha.co.id</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section id="home" class="hero-bg pt-32 relative flex items-center overflow-hidden" style="height: 75vw;">
        <!-- Background Image with Overlay -->
        <div class="absolute inset-0">
            <img src="public/assets/images/hero-section.jpg" alt="HVACR Solutions" class="w-full h-full object-cover" onerror="this.src='https://images.unsplash.com/photo-1581094794329-c8112a89af12?ixlib=rb-4.0.3&auto=format&fit=crop&w=2070&q=80'">
            <div class="absolute inset-0 bg-gradient-to-r from-sky-500/20 via-blue-500/15 to-cyan-500/20"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-white/10 via-transparent to-transparent"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 relative z-10">
            <div class="text-center fade-in">
                <h1 class="text-5xl md:text-7xl font-bold text-white mb-6 glow-text">
                    PT. <span class="text-gradient">Artha Solusi Aditama</span>
                </h1>
                <p class="text-2xl md:text-3xl text-white mb-4 font-semibold tracking-wide">
                    HVACR Contractor and Specialist
                </p>
                <p class="text-lg md:text-xl text-white/90 mb-8 max-w-4xl mx-auto leading-relaxed font-light">
                    Providing solution with care
                </p>
                <p class="text-lg text-white/80 mb-12 max-w-4xl mx-auto leading-relaxed opacity-90">
                    From office towers to industrial plants, discover how we bring comfort, efficiency, and innovation to every space we touch.
                </p>
                <div class="flex flex-col sm:flex-row gap-6 justify-center">
                    <a href="pages/service.php" class="button-glow bg-gradient-to-r from-sky-500 via-blue-500 to-cyan-500 hover:from-sky-600 hover:via-blue-600 hover:to-cyan-600 text-white px-10 py-4 rounded-full text-lg font-semibold transition duration-300 shadow-2xl hover:shadow-sky-500/25 transform hover:scale-105">
                        Our Services
                        <i class="fas fa-arrow-right ml-3"></i>
                    </a>
                    <a href="pages/contact.php" class="glass-card text-white px-10 py-4 rounded-full text-lg font-semibold transition duration-300 hover:bg-white/30 border-2 border-white/40 hover:border-white/60">
                        Get In Touch
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Partners Section -->
    <section class="py-20 bg-gradient-to-br from-gray-50 via-blue-50 to-purple-50 relative overflow-hidden">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-5">
            <div class="absolute top-10 left-10 w-32 h-32 bg-sky-400 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 right-10 w-40 h-40 bg-blue-400 rounded-full blur-3xl"></div>
            <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-48 h-48 bg-cyan-400 rounded-full blur-3xl"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-16">
                <h2 class="text-4xl md:text-5xl font-bold bg-gradient-to-r from-sky-500 via-blue-500 to-cyan-500 bg-clip-text text-transparent mb-4 slide-up">
                    Our Trusted Partners
                </h2>
            </div>
            <div class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-6 items-center staggered-slide-up">
                <!-- Partner logos with enhanced floating animation -->
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 0s;">
                        <img src="public/assets/images/sponsor/alcon.png" alt="Alcon Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/3b82f6/ffffff?text=Alcon'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 0.5s;">
                        <img src="public/assets/images/sponsor/Batam Aero Technic.png" alt="Batam Aero Technic Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/06b6d4/ffffff?text=BAT'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 1s;">
                        <img src="public/assets/images/sponsor/daiho.png" alt="Daiho Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/8b5cf6/ffffff?text=Daiho'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 1.5s;">
                        <img src="public/assets/images/sponsor/DHL.png" alt="DHL Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/10b981/ffffff?text=DHL'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 2s;">
                        <img src="public/assets/images/sponsor/Formosa Residence.png" alt="Formosa Residence Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/f59e0b/ffffff?text=Formosa'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 2.5s;">
                        <img src="public/assets/images/sponsor/GIS.png" alt="GIS Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/ef4444/ffffff?text=GIS'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 3s;">
                        <img src="public/assets/images/sponsor/GMS.png" alt="GMS Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/3b82f6/ffffff?text=GMS'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 3.5s;">
                        <img src="public/assets/images/sponsor/Infineon.png" alt="Infineon Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/06b6d4/ffffff?text=Infineon'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 4s;">
                        <img src="public/assets/images/sponsor/MSP.png" alt="MSP Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/8b5cf6/ffffff?text=MSP'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 4.5s;">
                        <img src="public/assets/images/sponsor/Nirwana Gardens.png" alt="Nirwana Gardens Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/10b981/ffffff?text=Nirwana'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 5s;">
                        <img src="public/assets/images/sponsor/Pokpand.png" alt="Pokpand Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/f59e0b/ffffff?text=Pokpand'">
                    </div>
                </div>
                <div class="flex justify-center group">
                    <div class="client-logo p-6 rounded-2xl shadow-xl floating hover:shadow-2xl" style="animation-delay: 5.5s;">
                        <img src="public/assets/images/sponsor/TDK.png" alt="TDK Partner" class="w-16 h-16 object-contain group-hover:scale-110 transition-transform duration-300" onerror="this.src='https://via.placeholder.com/64x64/ef4444/ffffff?text=TDK'">
                    </div>
                </div>
            </div>
            <!-- AND MORE indicator for mobile -->
            <div class="text-center mt-8">
                <div class="flex flex-col items-center gap-1 text-gray-600 font-medium">
                    <span class="text-lg">AND MORE</span>
                    <i class="fas fa-ellipsis-h text-2xl"></i>
                </div>
                <p class="text-sm text-gray-500 mt-2">We have many more trusted partners</p>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-24 bg-gradient-to-br from-white via-sky-50/30 to-blue-50/30 relative overflow-hidden">
        <!-- Background Elements -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-20 right-20 w-64 h-64 bg-sky-400 rounded-full blur-3xl"></div>
            <div class="absolute bottom-20 left-20 w-48 h-48 bg-blue-400 rounded-full blur-3xl"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-20">
                <h2 class="text-4xl md:text-5xl font-bold bg-gradient-to-r from-sky-500 via-blue-500 to-cyan-500 bg-clip-text text-transparent mb-6 slide-up">
                    About PT. Artha Solusi Aditama
                </h2>
                <p class="text-xl text-gray-600 max-w-5xl mx-auto slide-up leading-relaxed">
                    Established in 2023, PT. Artha Solusi Aditama is a general contractor company based in Batam, Indonesia, specializing in HVACR (Heating, Ventilation, Air Conditioning, and Refrigeration) systems. We serve a wide range of commercial and industrial clients with innovative, efficient, and reliable climate control solutions.
                </p>
            </div>
            <div class="grid md:grid-cols-2 gap-16 items-center">
                <div class="fade-in">
                    <div class="glass-card p-8 rounded-3xl shadow-2xl">
                        <img src="public/assets/images/ourteam.jpg" alt="Our HVACR Team" class="rounded-2xl shadow-lg mb-6">
                        <h3 class="text-2xl font-bold text-gray-900 mb-6 text-gradient">Our Expertise</h3>
                        <div class="space-y-4">
                            <div class="flex items-start">
                                <i class="fas fa-cogs text-blue-600 text-xl mr-4 mt-1"></i>
                                <div>
                                    <h4 class="text-lg font-semibold text-gray-900 mb-2">Equipment Supply & Installation</h4>
                                    <p class="text-gray-600">
                                        Single split units, multi split systems, VRV/VRF systems, AHU/FCU units, chillers, cooling towers, pumps, exhaust/fresh air fans, heat exchangers, cold storage systems, and complete building management systems.
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-tools text-green-600 text-xl mr-4 mt-1"></i>
                                <div>
                                    <h4 class="text-lg font-semibold text-gray-900 mb-2">Comprehensive Services</h4>
                                    <ul class="text-gray-600 space-y-1 ml-4">
                                        <li>• HVAC installation</li>
                                        <li>• Ducting system fabrication and installation</li>
                                        <li>• Chiller piping installation</li>
                                        <li>• Energy-efficiency optimization</li>
                                        <li>• Preventive & corrective maintenance</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="fade-in">
                    <div class="space-y-8">
                        <div class="glass-card p-6 rounded-2xl shadow-xl">
                            <div class="flex items-center mb-4">
                                <i class="fas fa-eye text-sky-500 text-2xl mr-4"></i>
                                <h3 class="text-xl font-bold text-gray-900">Our Vision</h3>
                            </div>
                            <p class="text-gray-600 leading-relaxed">
                                PT. Artha Solusi Aditama aims to be the finest HVACR solution provider that highly values accuracy, efficiency, and customer satisfaction.
                            </p>
                        </div>
                        <div class="glass-card p-6 rounded-2xl shadow-xl">
                            <div class="flex items-center mb-4">
                                <i class="fas fa-bullseye text-blue-500 text-2xl mr-4"></i>
                                <h3 class="text-xl font-bold text-gray-900">Our Mission</h3>
                            </div>
                            <p class="text-gray-600 leading-relaxed">
                                Encourage the Company's ability to master the latest technology through the development of facilities and the quality of human resources.
                            </p>
                        </div>
                        <div class="text-center">
                            <a href="pages/about.php" class="button-glow inline-flex items-center px-8 py-4 bg-gradient-to-r from-sky-500 to-blue-500 hover:from-sky-600 hover:to-blue-600 text-white rounded-full text-lg font-semibold transition duration-300 shadow-xl hover:shadow-2xl transform hover:scale-105">
                                Learn More About Us
                                <i class="fas fa-arrow-right ml-3"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-24 bg-gradient-to-br from-slate-50 via-white to-blue-50/20 relative overflow-hidden">
        <!-- Soft Background Elements -->
        <div class="absolute inset-0 opacity-3">
            <div class="absolute top-1/4 left-1/4 w-64 h-64 bg-blue-400 rounded-full blur-3xl"></div>
            <div class="absolute bottom-1/4 right-1/4 w-80 h-80 bg-purple-400 rounded-full blur-3xl"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-20">
                <h2 class="text-4xl md:text-5xl font-bold bg-gradient-to-r from-sky-500 via-blue-500 to-cyan-500 bg-clip-text text-transparent mb-6 slide-up">
                    Our HVACR Services
                </h2>
                <p class="text-xl text-gray-600 max-w-4xl mx-auto slide-up leading-relaxed">
                    Comprehensive climate control solutions for commercial and industrial applications with cutting-edge technology
                </p>
            </div>
            <div class="grid md:grid-cols-3 gap-8">
                <div class="service-card group bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg transition-all duration-500 fade-in border border-white/50 hover:shadow-2xl hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-sky-400 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-wind text-3xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 group-hover:text-blue-600 transition-colors duration-300">Air Conditioning Systems</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Complete installation of split units, multi-split systems, VRV/VRF systems, and central air conditioning for optimal comfort.
                        </p>
                    </div>
                </div>
                <div class="service-card group bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg transition-all duration-500 fade-in border border-white/50 hover:shadow-2xl hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-sky-400 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-cogs text-3xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 group-hover:text-sky-600 transition-colors duration-300">HVAC Installation</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Professional installation of AHU/FCU units, chillers, cooling towers, and complete building management systems.
                        </p>
                    </div>
                </div>
                <div class="service-card group bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg transition-all duration-500 fade-in border border-white/50 hover:shadow-2xl hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-sky-400 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-tools text-3xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 group-hover:text-sky-600 transition-colors duration-300">Maintenance & Repair</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Preventive maintenance, corrective repairs, and emergency services to keep your systems running efficiently.
                        </p>
                    </div>
                </div>
                <div class="service-card group bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg transition-all duration-500 fade-in border border-white/50 hover:shadow-2xl hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-sky-400 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-route text-3xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 group-hover:text-sky-600 transition-colors duration-300">Ducting Systems</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Custom fabrication and installation of ducting systems for optimal air distribution throughout your facility.
                        </p>
                    </div>
                </div>
                <div class="service-card group bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg transition-all duration-500 fade-in border border-white/50 hover:shadow-2xl hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-sky-400 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-leaf text-3xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 group-hover:text-sky-600 transition-colors duration-300">Energy Optimization</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Energy-efficient solutions and optimization services to reduce operational costs and environmental impact.
                        </p>
                    </div>
                </div>
                <div class="service-card group bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg transition-all duration-500 fade-in border border-white/50 hover:shadow-2xl hover:-translate-y-2">
                    <div class="text-center">
                        <div class="w-20 h-20 bg-gradient-to-br from-sky-400 to-blue-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-lg group-hover:scale-110 transition-transform duration-300">
                            <i class="fas fa-thermometer-half text-3xl text-white"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-900 mb-4 group-hover:text-sky-600 transition-colors duration-300">Cold Storage Systems</h3>
                        <p class="text-gray-600 leading-relaxed">
                            Specialized refrigeration systems for cold storage facilities, ensuring optimal temperature control for perishable goods.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-24 bg-gradient-to-br from-white via-gray-50 to-blue-50/30 relative overflow-hidden">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-5">
            <div class="absolute top-1/3 left-1/3 w-80 h-80 bg-sky-400 rounded-full blur-3xl"></div>
            <div class="absolute bottom-1/3 right-1/3 w-96 h-96 bg-blue-400 rounded-full blur-3xl"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-20 pb-8">
                <h2 class="text-4xl md:text-5xl font-bold bg-gradient-to-r from-sky-500 via-blue-500 to-cyan-500 bg-clip-text text-transparent mb-6 slide-up">
                    Hubungi Kami
                </h2>
                <p class="text-xl text-gray-600 max-w-4xl mx-auto slide-up leading-relaxed">
                    Siap untuk membawa bisnis Anda ke level berikutnya? Hubungi kami untuk konsultasi gratis.
                </p>
            </div>
            <div class="grid md:grid-cols-2 gap-12">
                <div class="fade-in">
                    <div class="bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg border border-white/50">
                        <h3 class="text-2xl font-bold text-gray-900 mb-6">Informasi Kontak</h3>
                        <div class="space-y-6">
                            <div class="flex items-center p-4 bg-gradient-to-r from-sky-50 to-blue-50 rounded-2xl border border-white/20 contact-item transition-all duration-300">
                                <div class="w-12 h-12 bg-gradient-to-br from-sky-400 to-blue-500 rounded-xl flex items-center justify-center mr-4 shadow-lg">
                                    <i class="fas fa-map-marker-alt text-white"></i>
                                </div>
                                <span class="text-gray-700 font-medium">Ruko Botania 2, Blok B27 No. 6, Belian, Batam Centre, Kota Batam, Kepulauan Riau 29464</span>
                            </div>
                            <div class="flex items-center p-4 bg-gradient-to-r from-sky-50 to-blue-50 rounded-2xl border border-white/20 contact-item transition-all duration-300">
                                <div class="w-12 h-12 bg-gradient-to-br from-sky-400 to-blue-500 rounded-xl flex items-center justify-center mr-4 shadow-lg">
                                    <i class="fas fa-phone text-white"></i>
                                </div>
                                <span class="text-gray-700 font-medium">+62 811-7710-113</span>
                            </div>
                            <div class="flex items-center p-4 bg-gradient-to-r from-sky-50 to-blue-50 rounded-2xl border border-white/20 contact-item transition-all duration-300">
                                <div class="w-12 h-12 bg-gradient-to-br from-sky-400 to-blue-500 rounded-xl flex items-center justify-center mr-4 shadow-lg">
                                    <i class="fas fa-envelope text-white"></i>
                                </div>
                                <span class="text-gray-700 font-medium">info@pt-asa.com
                                    <p>finance@pt-asa.com</p></span>
                            </div>
                            <div class="flex items-center p-4 bg-gradient-to-r from-sky-50 to-blue-50 rounded-2xl border border-white/20 contact-item transition-all duration-300">
                                <div class="w-12 h-12 bg-gradient-to-br from-sky-400 to-blue-500 rounded-xl flex items-center justify-center mr-4 shadow-lg">
                                    <i class="fas fa-clock text-white"></i>
                                </div>
                                <span class="text-gray-700 font-medium">Senin - Jum'at: 08:30 - 17:00 WIB</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="fade-in">
                    <form class="bg-white/70 backdrop-blur-sm p-8 rounded-3xl shadow-lg border border-white/50">
                        <div class="mb-6">
                            <label for="name" class="block text-gray-700 font-semibold mb-2">Nama Lengkap</label>
                            <input type="text" id="name" name="name" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white/50 backdrop-blur-sm transition duration-300" required>
                        </div>
                        <div class="mb-6">
                            <label for="email" class="block text-gray-700 font-semibold mb-2">Email</label>
                            <input type="email" id="email" name="email" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white/50 backdrop-blur-sm transition duration-300" required>
                        </div>
                        <div class="mb-6">
                            <label for="message" class="block text-gray-700 font-semibold mb-2">Pesan</label>
                            <textarea id="message" name="message" rows="4" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white/50 backdrop-blur-sm transition duration-300" required></textarea>
                        </div>
                        <button type="submit" class="w-full bg-gradient-to-r from-sky-500 to-blue-500 hover:from-sky-600 hover:to-blue-600 text-white font-semibold py-3 px-6 rounded-xl transition duration-300 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                            Kirim Pesan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gradient-to-br from-slate-900 via-blue-900 to-slate-800 text-white py-16 relative overflow-hidden">
        <!-- Background Pattern -->
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-br from-sky-500/20 to-blue-500/20"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid md:grid-cols-4 gap-8 mb-12">
                <div class="fade-in">
                    <div class="flex items-center gap-4 mb-6">
                        <img src="public/assets/images/logo.png" alt="PT. Artha Solusi Aditama" class="h-12 w-auto filter drop-shadow-lg">
                        <span class="text-xl font-bold text-white">PT. ARTHA SOLUSI ADITAMA</span>
                    </div>
                    <p class="text-gray-300 leading-relaxed mb-6">
                        HVACR Contractor and Specialist - Providing solution with care
                    </p>
                </div>
                <div class="fade-in">
                    <h4 class="text-xl font-bold mb-6 bg-gradient-to-r from-sky-400 to-blue-400 bg-clip-text text-transparent">Services</h4>
                    <ul class="space-y-3 text-gray-300">
                        <li><a href="#services" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            Air Conditioning Systems
                        </a></li>
                        <li><a href="#services" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            HVAC Installation
                        </a></li>
                        <li><a href="#services" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            Maintenance & Repair
                        </a></li>
                        <li><a href="#services" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            Energy Optimization
                        </a></li>
                    </ul>
                </div>
                <div class="fade-in">
                    <h4 class="text-xl font-bold mb-6 bg-gradient-to-r from-sky-400 to-blue-400 bg-clip-text text-transparent">Company</h4>
                    <ul class="space-y-3 text-gray-300">
                        <li><a href="#home" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            Home
                        </a></li>
                        <li><a href="pages/about.php" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            About Us
                        </a></li>
                        <li><a href="pages/contact.php" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            Contact
                        </a></li>
                        <li><a href="src/auth/login.php" class="hover:text-white transition duration-300 flex items-center group">
                            <span class="w-1 h-1 bg-sky-400 rounded-full mr-3 group-hover:w-2 transition-all duration-300"></span>
                            Login
                        </a></li>
                    </ul>
                </div>
                <div class="fade-in">
                    <h4 class="text-xl font-bold mb-6 bg-gradient-to-r from-sky-400 to-blue-400 bg-clip-text text-transparent">Contact Info</h4>
                    <div class="space-y-4 text-gray-300">
                        <div class="flex items-start">
                            <div class="w-8 h-8 bg-white/10 backdrop-blur-sm rounded-lg flex items-center justify-center mr-3 mt-0.5 border border-white/20">
                                <i class="fas fa-map-marker-alt text-green-400 text-sm"></i>
                            </div>
                            <span class="text-sm leading-relaxed">Ruko Botania 2, Blok B27 No. 6, Belian, Batam Centre, Kota Batam, Kepulauan Riau 29464</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-white/10 backdrop-blur-sm rounded-lg flex items-center justify-center mr-3 border border-white/20">
                                <i class="fas fa-phone text-blue-400 text-sm"></i>
                            </div>
                            <span class="text-sm">+62 21 1234 5678</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-white/10 backdrop-blur-sm rounded-lg flex items-center justify-center mr-3 border border-white/20">
                                <i class="fas fa-envelope text-purple-400 text-sm"></i>
                            </div>
                            <span class="text-sm">info@arthasolusiaditama.com</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Social links moved here so they appear under the grid and above the divider -->
            <div class="social-links text-center mb-4">
                <a href="#" class="inline-flex mx-2 w-10 h-10 bg-white/10 backdrop-blur-sm rounded-xl items-center justify-center hover:bg-white/20 transition duration-300 border border-white/20">
                    <i class="fab fa-facebook-f text-blue-400"></i>
                </a>
                <a href="#" class="inline-flex mx-2 w-10 h-10 bg-white/10 backdrop-blur-sm rounded-xl items-center justify-center hover:bg-white/20 transition duration-300 border border-white/20">
                    <i class="fab fa-twitter text-blue-300"></i>
                </a>
                <a href="#" class="inline-flex mx-2 w-10 h-10 bg-white/10 backdrop-blur-sm rounded-xl items-center justify-center hover:bg-white/20 transition duration-300 border border-white/20">
                    <i class="fab fa-linkedin-in text-blue-500"></i>
                </a>
                <a href="#" class="inline-flex mx-2 w-10 h-10 bg-white/10 backdrop-blur-sm rounded-xl items-center justify-center hover:bg-white/20 transition duration-300 border border-white/20">
                    <i class="fab fa-instagram text-pink-400"></i>
                </a>
            </div>

            <div class="border-t border-white/10 pt-8 text-center">
                <p class="text-gray-400">&copy; 2025 PT. Artha Solusi Aditama. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Page Transition Overlay -->
    <div id="page-transition" class="page-transition">
        <div class="transition-content">
            <div class="loading-spinner"></div>
            <h3 class="text-xl font-semibold mb-2">Loading...</h3>
            <p class="text-gray-300 text-sm">Preparing your experience</p>
        </div>
    </div>

    <script>
        // Page transition functionality
        function showPageTransition() {
            const transition = document.getElementById('page-transition');
            if (!transition) return; // defensive: element may be missing
            transition.classList.add('active');
        }

        function hidePageTransition() {
            const transition = document.getElementById('page-transition');
            if (!transition) return;
            transition.classList.remove('active');
        }

        // Enhanced link handling for smooth page transitions
        function handlePageTransition(event) {
            const link = event.currentTarget;
            const href = link && link.getAttribute ? link.getAttribute('href') : null;
            // Defensive guard: ensure href exists and is a string
            if (!href || typeof href !== 'string') return;

            // Skip if it's an internal anchor link or external link
            if (href.startsWith('#') || href.startsWith('http') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                return;
            }

            event.preventDefault();
            showPageTransition();

            // Add fade-out effect to body
            document.body.classList.add('fade-out');

            // Navigate after animation
            setTimeout(() => {
                window.location.href = href;
            }, 800);
        }

        // Apply page transition to all internal links
        function initializePageTransitions() {
            // Get all links that are not external or special links
            const internalLinks = document.querySelectorAll('a[href]:not([href^="http"]):not([href^="mailto:"]):not([href^="tel:"]):not([href^="#"])');
            internalLinks.forEach(link => {
                try {
                    // only attach when href is present
                    const href = link.getAttribute('href');
                    if (href && typeof href === 'string') link.addEventListener('click', handlePageTransition);
                } catch (e) {
                    // ignore malformed link nodes
                }
            });

            // Check if page was loaded from navigation (not refresh)
            let isFromNavigation = false;
            try {
                const navigationType = performance.getEntriesByType('navigation')[0]?.type;
                isFromNavigation = navigationType === 'navigate' || (document.referrer && document.referrer.includes(window.location.hostname) && document.referrer !== window.location.href);
            } catch (e) {
                // Fallback for browsers that don't support performance API
                isFromNavigation = document.referrer && document.referrer.includes(window.location.hostname) && document.referrer !== window.location.href;
            }

            // Ensure header is visible immediately
            const header = document.getElementById('main-header');
            const navbar = document.getElementById('main-nav');
            if (header) header.style.opacity = '1';
            if (navbar) navbar.style.opacity = '1';

            if (isFromNavigation) {
                // Show transition briefly when coming from another page
                showPageTransition();
                setTimeout(() => {
                    hidePageTransition();
                    document.body.classList.add('fade-in');
                }, 300);
            } else {
                // Normal page load
                hidePageTransition();
                document.body.classList.add('fade-in');
            }
        }

        // Initialize on both DOMContentLoaded and load events for better compatibility
        document.addEventListener('DOMContentLoaded', initializePageTransitions);
        window.addEventListener('load', function() {
            // Ensure initialization happens even if DOMContentLoaded already fired
            if (!document.body.classList.contains('fade-in')) {
                initializePageTransitions();
            }
            // Enhanced loading animation - hide transition after initialization
            setTimeout(() => {
                hidePageTransition();
            }, 500);
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const href = this.getAttribute && this.getAttribute('href') ? this.getAttribute('href') : null;
                if (!href) return;
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Add fade-in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.classList.contains('staggered-slide-up')) {
                        // Animate children sequentially
                        const children = entry.target.querySelectorAll('.client-logo');
                        children.forEach((child, index) => {
                            setTimeout(() => {
                                child.classList.add('animate');
                            }, index * 400); // 400ms delay between each
                        });
                    } else {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                }
            });
        }, observerOptions);

        // Observe all elements with fade-in class
        document.querySelectorAll('.fade-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 1s ease, transform 1s ease';
            observer.observe(el);
        });

        // Observe all elements with slide-up class
        document.querySelectorAll('.slide-up').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(50px)';
            el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(el);
        });

        // Observe staggered-slide-up and animate children sequentially
        document.querySelectorAll('.staggered-slide-up').forEach(container => {
            observer.observe(container);
        });

        // Scroll behavior for header and navbar
        let lastScrollTop = 0;
        const header = document.getElementById('main-header');
        const navbar = document.getElementById('main-nav');

        window.addEventListener('scroll', function() {
            let scrollTop = window.pageYOffset || document.documentElement.scrollTop;

            if (scrollTop > lastScrollTop && scrollTop > 80) {
                // Scrolling down - hide header
                if (header) header.style.transform = 'translateY(-100%)';
                if (navbar) navbar.style.transform = 'translateY(-80px)';
            } else {
                // Scrolling up - show header
                if (header) header.style.transform = 'translateY(0)';
                if (navbar) navbar.style.transform = 'translateY(0)';
            }

            lastScrollTop = scrollTop <= 0 ? 0 : scrollTop;
        });

        // Handle browser back/forward buttons
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                hidePageTransition();
            }
        });

        // Mobile menu toggle functionality
        const mobileMenuButton = document.getElementById('mobile-menu-button-header');
        const mobileSidebar = document.getElementById('mobile-sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        const closeSidebar = document.getElementById('close-sidebar');
        const mobileSidebarPanel = document.getElementById('mobile-sidebar-panel');

        function openSidebar() {
            if (mobileSidebar && mobileSidebarPanel) {
                mobileSidebar.classList.add('open');
                mobileSidebarPanel.classList.remove('translate-x-full');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeSidebarFunc() {
            if (mobileSidebar && mobileSidebarPanel) {
                mobileSidebar.classList.remove('open');
                mobileSidebarPanel.classList.add('translate-x-full');
                document.body.style.overflow = '';
            }
        }

        if (mobileMenuButton) {
            mobileMenuButton.addEventListener('click', function() {
                if (mobileSidebar && mobileSidebar.classList.contains('open')) {
                    closeSidebarFunc();
                } else {
                    openSidebar();
                }
            });
        }

        if (closeSidebar) closeSidebar.addEventListener('click', closeSidebarFunc);
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebarFunc);

        // Close sidebar when clicking on a link inside it
        const sidebarLinks = document.querySelectorAll('#mobile-sidebar a');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', closeSidebarFunc);
        });
    </script>

</body>
</html></content>
