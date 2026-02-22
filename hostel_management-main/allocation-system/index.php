<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - HCU Hostel</title>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --primary-color: #006400; /* HCU Green */
            --secondary-color: #FFD700; /* Gold */
            --accent-color: #008000; /* Lighter green */
            --text-color: #333;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
        }
        
        body {
            background-color: var(--light-color);
            color: var(--text-color);
            line-height: 1.6;
        }
        
        /* Header Styles */
        header {
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            padding: 0.8rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        
        .logo img {
            height: 60px;
            margin-right: 15px;
            transition: transform 0.5s ease;
        }
        
        .logo:hover img {
            transform: scale(1.05);
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--text-color);
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-links a:not(.apply-btn)::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background-color: var(--primary-color);
            transition: width 0.3s ease;
        }
        
        .nav-links a:not(.apply-btn):hover::after {
            width: 100%;
        }
        
        .nav-links a:hover {
            color: var(--primary-color);
        }
        
        .apply-btn {
            background-color: var(--primary-color);
            color: #fff;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.5s ease;
            box-shadow: 0 4px 15px rgba(0, 100, 0, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
            z-index: 1;
            text-decoration-line: none;
        }
        
        .apply-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.6s ease;
            z-index: -1;
        }
        
        .apply-btn:hover::before {
            left: 100%;
        }
        
        .apply-btn:hover {
            background-color: var(--accent-color);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(0, 100, 0, 0.4);
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .apply-btn {
            animation: pulse 2s infinite;
        }
        
        .apply-btn:hover {
            animation: none;
        }
        
        /* Hero Section Styles */
        .hero {
            margin-top: 80px;
            height: 85vh;
            position: relative;
            overflow: hidden;
        }
        
        .slider {
            width: 100%;
            height: 100%;
            position: relative;
        }
        
        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .slide.active {
            opacity: 1;
        }
        
        .slide-content {
            text-align: center;
            color: white;
            max-width: 800px;
            padding: 2.5rem;
            background-color: rgba(0, 100, 0, 0.75);
            border-radius: 10px;
            transform: translateY(50px);
            opacity: 0;
            transition: all 1s ease 0.5s;
            border-left: 5px solid var(--secondary-color);
        }
        
        .slide.active .slide-content {
            transform: translateY(0);
            opacity: 1;
        }
        
        .slide-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .slide-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
        }
        
        .cta-btn {
            background-color: var(--secondary-color);
            color: var(--primary-color);
            border: none;
            padding: 1rem 2rem;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
            z-index: 1;
            display: inline-block;
            text-decoration-line: none;
        }
        
        .cta-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: all 0.6s ease;
            z-index: -1;
        }
        
        .cta-btn:hover::before {
            left: 100%;
        }
        
        .cta-btn:hover {
            background-color: #e6c200;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }
        
        /* Features Section */
        .features {
            padding: 6rem 2rem;
            background-color: #fff;
            position: relative;
        }
        
        .features::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: linear-gradient(to bottom right, var(--primary-color) 0%, transparent 50%, var(--secondary-color) 100%);
            opacity: 0.1;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 4rem;
            position: relative;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }
        
        .section-title h2::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 4px;
            background-color: var(--secondary-color);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .section-title p {
            color: #7f8c8d;
            max-width: 700px;
            margin: 1.5rem auto 0;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2.5rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .feature-card {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 2.5rem;
            text-align: center;
            transition: all 0.4s ease;
            border-bottom: 4px solid transparent;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .feature-card:hover {
            transform: translateY(-15px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            border-bottom: 4px solid var(--primary-color);
        }
        
        .feature-icon {
            font-size: 3.5rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(5deg);
            color: var(--accent-color);
        }
        
        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
            transition: all 0.3s ease;
        }
        
        .feature-card:hover h3 {
            color: var(--primary-color);
        }
        
        .feature-card p {
            transition: all 0.3s ease;
        }
        
        /* Footer */
        footer {
            background-color: var(--primary-color);
            color: #ecf0f1;
            padding: 4rem 2rem;
            text-align: center;
            position: relative;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 10px;
            background: var(--secondary-color);
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .footer-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .footer-logo img {
            height: 50px;
            margin-right: 15px;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .footer-links a {
            color: #ecf0f1;
            text-decoration: none;
            transition: color 0.3s ease;
            position: relative;
            text-decoration: none;
        }
        
        .footer-links a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background-color: var(--secondary-color);
            transition: width 0.3s ease;
        }
        
        .footer-links a:hover::after {
            width: 100%;
        }
        
        .footer-links a:hover {
            color: var(--secondary-color);
        }
        
        .social-links {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            margin: 2rem 0;
        }
        
        .social-links a {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .social-links a:hover {
            background-color: var(--secondary-color);
            color: var(--primary-color);
            transform: translateY(-3px);
        }
        
        .copyright {
            margin-top: 2rem;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }
        
        .contact-info {
            margin: 2rem 0;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Slider Navigation */
        .slider-nav {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 12px;
            z-index: 10;
        }
        
        .slider-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .slider-dot.active {
            background-color: var(--secondary-color);
            transform: scale(1.2);
            border-color: #fff;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .nav-links a:not(.apply-btn) {
                display: none;
            }
            
            .logo {
                font-size: 1.4rem;
            }
            
            .logo img {
                height: 45px;
            }
            
            .slide-content h1 {
                font-size: 2rem;
            }
            
            .slide-content p {
                font-size: 1rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .contact-info {
                flex-direction: column;
                align-items: center;
                gap: 1rem;
            }
        }
        
        /* Animation Classes */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        @keyframes slideInLeft {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideInRight {
            from { transform: translateX(50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .animate-fadeIn {
            opacity: 0;
            animation: fadeIn 1s ease forwards;
        }
        
        .animate-slideUp {
            opacity: 0;
            transform: translateY(50px);
            animation: slideUp 1s ease forwards;
        }
        
        .animate-slideInLeft {
            opacity: 0;
            transform: translateX(-50px);
            animation: slideInLeft 1s ease forwards;
        }
        
        .animate-slideInRight {
            opacity: 0;
            transform: translateX(50px);
            animation: slideInRight 1s ease forwards;
        }
        
        /* Delay classes */
        .delay-1 {
            animation-delay: 0.2s;
        }
        
        .delay-2 {
            animation-delay: 0.4s;
        }
        
        .delay-3 {
            animation-delay: 0.6s;
        }
        
        .delay-4 {
            animation-delay: 0.8s;
        }
        
        /* About Section Styles */
        .about {
            padding: 6rem 2rem;
            background-color: #f8f9fa;
            position: relative;
        }
        
        .about::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: linear-gradient(to bottom right, var(--secondary-color) 0%, transparent 50%, var(--primary-color) 100%);
            opacity: 0.1;
        }
        
        .about-container {
            display: flex;
            flex-wrap: wrap;
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
            align-items: center;
        }
        
        .about-image {
            flex: 1;
            min-width: 300px;
        }
        
        .about-image img {
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 5px solid #fff;
            transition: all 0.3s ease;
        }
        
        .about-image img:hover {
            transform: scale(1.02);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }
        
        .about-content {
            flex: 1;
            min-width: 300px;
        }
        
        .about-content h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 1.5rem;
            position: relative;
            padding-left: 15px;
        }
        
        .about-content h3::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 5px;
            background-color: var(--secondary-color);
            border-radius: 2px;
        }
        
        .about-content p {
            margin-bottom: 1.5rem;
            color: #555;
        }
        
        .about-content ul {
            list-style: none;
            margin-bottom: 2rem;
        }
        
        .about-content ul li {
            margin-bottom: 0.8rem;
            display: flex;
            align-items: center;
        }
        
        .about-content ul li i {
            color: var(--primary-color);
            margin-right: 10px;
        }
        
        .about-btn {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 100, 0, 0.3);
            border: 2px solid var(--primary-color);
        }
        
        .about-btn:hover {
            background-color: transparent;
            color: var(--primary-color);
            transform: translateY(-3px);
        }
        
        /* Contact Section Styles */
        .contact {
            padding: 6rem 2rem;
            background-color: #fff;
            position: relative;
        }
        
        .contact::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: linear-gradient(to bottom right, var(--primary-color) 0%, transparent 50%, var(--secondary-color) 100%);
            opacity: 0.1;
        }
        
        .contact-container {
            display: flex;
            flex-wrap: wrap;
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .contact-info-container {
            flex: 1;
            min-width: 300px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
        }
        
        .contact-info-card {
            background-color: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            text-align: center;
            border-bottom: 3px solid transparent;
        }
        
        .contact-info-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            border-bottom: 3px solid var(--primary-color);
        }
        
        .contact-icon {
            width: 60px;
            height: 60px;
            background-color: rgba(0, 100, 0, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            transition: all 0.3s ease;
        }
        
        .contact-info-card:hover .contact-icon {
            background-color: var(--primary-color);
        }
        
        .contact-icon i {
            font-size: 1.5rem;
            color: var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .contact-info-card:hover .contact-icon i {
            color: white;
        }
        
        .contact-info-card h3 {
            font-size: 1.2rem;
            margin-bottom: 0.8rem;
            color: var(--dark-color);
        }
        
        .contact-info-card p {
            color: #555;
            margin-bottom: 0.5rem;
        }
        
        .contact-map {
            flex: 1;
            min-width: 300px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 5px solid #fff;
            transition: all 0.3s ease;
        }
        
        .contact-map:hover {
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }
        
        @media (max-width: 768px) {
            .about-container, .contact-container {
                flex-direction: column;
            }
            
            .contact-info-container {
                grid-template-columns: 1fr;
            }
        }
        
        /* Footer */
        footer {
            background-color: var(--primary-color);
            color: #ecf0f1;
            padding: 4rem 2rem;
            text-align: center;
            position: relative;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 10px;
            background: var(--secondary-color);
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .footer-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .footer-logo img {
            height: 50px;
            margin-right: 15px;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .footer-links a {
            color: #ecf0f1;
            text-decoration: none;
            transition: color 0.3s ease;
            position: relative;
        }
        
        .footer-links a::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 0;
            background-color: var(--secondary-color);
            transition: width 0.3s ease;
        }
        
        .footer-links a:hover::after {
            width: 100%;
        }
        
        .footer-links a:hover {
            color: var(--secondary-color);
        }
        
        .social-links {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            margin: 2rem 0;
        }
        
        .social-links a {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .social-links a:hover {
            background-color: var(--secondary-color);
            color: var(--primary-color);
            transform: translateY(-3px);
        }
        
        .copyright {
            margin-top: 2rem;
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9rem;
        }
        
        .contact-info {
            margin: 2rem 0;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 2rem;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Slider Navigation */
        .slider-nav {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 12px;
            z-index: 10;
        }
        
        .slider-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        
        .slider-dot.active {
            background-color: var(--secondary-color);
            transform: scale(1.2);
            border-color: #fff;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .nav-links a:not(.apply-btn) {
                display: none;
            }
            
            .logo {
                font-size: 1.4rem;
            }
            
            .logo img {
                height: 45px;
            }
            
            .slide-content h1 {
                font-size: 2rem;
            }
            
            .slide-content p {
                font-size: 1rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .contact-info {
                flex-direction: column;
                align-items: center;
                gap: 1rem;
            }
        }
        
        /* Animation Classes */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        @keyframes slideInLeft {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideInRight {
            from { transform: translateX(50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .animate-fadeIn {
            opacity: 0;
            animation: fadeIn 1s ease forwards;
        }
        
        .animate-slideUp {
            opacity: 0;
            transform: translateY(50px);
            animation: slideUp 1s ease forwards;
        }
        
        .animate-slideInLeft {
            opacity: 0;
            transform: translateX(-50px);
            animation: slideInLeft 1s ease forwards;
        }
        
        .animate-slideInRight {
            opacity: 0;
            transform: translateX(50px);
            animation: slideInRight 1s ease forwards;
        }
        
        /* Delay classes */
        .delay-1 {
            animation-delay: 0.2s;
        }
        
        .delay-2 {
            animation-delay: 0.4s;
        }
        
        .delay-3 {
            animation-delay: 0.6s;
        }
        
        .delay-4 {
            animation-delay: 0.8s;
        }
    </style>
</head>
<body>
    <!-- Header Section -->
    <header>
        <a class="logo animate-fadeIn">
            <img src="assets/images/logo.png" alt="HCU Logo">
            <span class="animate-slideInRight delay-1">HCU Hostel Allocation</span>
        </a>
        <div class="nav-links">
            <a href="#home" class="animate-fadeIn delay-1">Home</a>
            <a href="#features" class="animate-fadeIn delay-2">Features</a>
            <a href="#about" class="animate-fadeIn delay-3">About</a>
            <a href="#contact" class="animate-fadeIn delay-4">Contact</a>
            <a href="auth/login.php" class="apply-btn animate-slideInRight delay-2">
                <i class="fas fa-sign-in-alt text-color-white"></i> Apply Now
            </a>
        </div>
    </header>

    <!-- Hero Section with Slider -->
    <section id= "home" class="hero">
        <div class="slider">
            <div class="slide active" style="background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1555854877-bab0e564b8d5?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80');">
                <div class="slide-content">
                    <h1>HCU Hostel Allocation Made Simple</h1>
                    <p>Our system streamlines the process of allocating hostel rooms, making it efficient and transparent for all students.</p>
                    <a href="auth/login.php" class="cta-btn">Apply Now</a>
                </div>
            </div>
            <div class="slide" style="background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80');">
                <div class="slide-content">
                    <h1>Comfortable Campus Living</h1>
                    <p>Experience the best of campus life with our well-maintained and strategically located hostel facilities.</p>
                    <a href="auth/login.php" class="cta-btn">Learn More</a>
                </div>
            </div>
            <div class="slide" style="background-image: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1541339907198-e08756dedf3f?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80');">
                <div class="slide-content">
                    <h1>Secure Your Spot Today</h1>
                    <p>Don't miss out on your preferred accommodation. Apply early to secure your spot in our campus hostels.</p>
                    <a href="auth/login.php" class="cta-btn">Apply Now</a>
                </div>
            </div>
            <div class="slider-nav">
                <div class="slider-dot active"></div>
                <div class="slider-dot"></div>
                <div class="slider-dot"></div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="section-title">
            <h2 class="animate-fadeIn">Why Choose Our Hostels</h2>
            <p class="animate-fadeIn delay-1">Discover how our hostel allocation system can transform your campus living experience</p>
        </div>
        <div class="features-grid">
            <div class="feature-card animate-slideUp delay-1">
                <div class="feature-icon">
                    <i class="fas fa-home"></i>
                </div>
                <h3>Quality Accommodation</h3>
                <p>Enjoy comfortable, well-maintained rooms designed to enhance your academic experience and campus life.</p>
            </div>
            <div class="feature-card animate-slideUp delay-2">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3>Safe & Secure</h3>
                <p>Our hostels feature 24/7 security systems and personnel to ensure your safety throughout your stay.</p>
            </div>
            <div class="feature-card animate-slideUp delay-3">
                <div class="feature-icon">
                    <i class="fas fa-wifi"></i>
                </div>
                <h3>Modern Amenities</h3>
                <p>Access to high-speed internet, study areas, and recreational facilities to support both academic and social life.</p>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about">
        <div class="section-title">
            <h2 class="animate-fadeIn">About Our Hostels</h2>
            <p class="animate-fadeIn delay-1">Learn more about our accommodation facilities and what makes them special</p>
        </div>
        <div class="about-container">
            <div class="about-image animate-slideInLeft delay-1">
                <img src="https://images.unsplash.com/photo-1555854877-bab0e564b8d5?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1470&q=80" alt="HCU Hostel Building">
            </div>
            <div class="about-content animate-slideInRight delay-2">
                <h3>Modern Campus Living</h3>
                <p>At Heritage Christian University, we believe that comfortable accommodation is essential for academic success. Our hostels are designed to provide students with a conducive environment for both studying and relaxation.</p>
                <p>We offer a range of accommodation options to suit different preferences and budgets, all maintained to the highest standards.</p>
                <ul>
                    <li><i class="fas fa-check-circle"></i> Spacious and well-ventilated rooms</li>
                    <li><i class="fas fa-check-circle"></i> 24/7 security and support staff</li>
                    <li><i class="fas fa-check-circle"></i> High-speed internet connectivity</li>
                    <li><i class="fas fa-check-circle"></i> Regular maintenance and cleaning services</li>
                    <li><i class="fas fa-check-circle"></i> Proximity to academic buildings and facilities</li>
                </ul>
                <a href="#" class="about-btn">Learn More <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact">
        <div class="section-title">
            <h2 class="animate-fadeIn">Get In Touch</h2>
            <p class="animate-fadeIn delay-1">Have questions about our hostel allocation process? We're here to help!</p>
        </div>
        <div class="contact-container">
            <div class="contact-info-container animate-slideUp delay-1">
                <div class="contact-info-card">
                    <div class="contact-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <h3>Our Location</h3>
                    <p>Amasaman, Stadium-road</p>
                    <p>Accra, Ghana</p>
                </div>
                <div class="contact-info-card">
                    <div class="contact-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <h3>Call Us</h3>
                    <p>+233 (0) 312 090 091</p>
                    <p>+233 (0) 312 090 092</p>
                </div>
                <div class="contact-info-card">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3>Email Us</h3>
                    <p>info@hcu.edu.gh</p>
                    <p>hostels@hcu.edu.gh</p>
                </div>
                <div class="contact-info-card">
                    <div class="contact-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Office Hours</h3>
                    <p>Monday - Friday: 8am - 5pm</p>
                    <p>Saturday: 9am - 1pm</p>
                </div>
            </div>
            <div class="contact-map animate-slideUp delay-2">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3969.976361460953!2d-0.2956280367979656!3d5.7165432207063684!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xfdf9ff055a7b545%3A0x2cddcd718e7362e5!2sHeritage%20Christian%20University!5e0!3m2!1sen!2sgh!4v1747389062079!5m2!1sen!2sgh" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>            
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-logo">
                <img src="assets/images/logo.png" alt="HCU Logo">
                <h2>Heritage Christian University</h2>
            </div>
            
            <div class="contact-info">
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <span>Amasaman-Staduim-road, Accra, Ghana</span>
                </div>
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <span>+233 (0) 312 090 091</span>
                </div>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <span>info@hcu.edu.gh</span>
                </div>
            </div>
            
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
            
            <div class="footer-links">
                <a href="#">Home</a>
                <a href="#features">Features</a>
                <a href="#">About</a>
                <a href="#contact">Contact</a>
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
            </div>
            
            <div class="copyright">
                &copy; <?php echo date('Y'); ?> Heritage Christian University. All rights reserved.
            </div>
        </div>
    </footer>

    <script>
        // Slider functionality
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.slide');
            const dots = document.querySelectorAll('.slider-dot');
            let currentSlide = 0;
            
            // Function to change slide
            function changeSlide(n) {
                slides[currentSlide].classList.remove('active');
                dots[currentSlide].classList.remove('active');
                
                currentSlide = (n + slides.length) % slides.length;
                
                slides[currentSlide].classList.add('active');
                dots[currentSlide].classList.add('active');
            }
            
            // Auto slide change
            setInterval(() => {
                changeSlide(currentSlide + 1);
            }, 5000);
            
            // Click event for dots
            dots.forEach((dot, index) => {
                dot.addEventListener('click', () => {
                    changeSlide(index);
                });
            });
            
            // Animate elements when they come into view
            const animateElements = document.querySelectorAll('.animate-fadeIn, .animate-slideUp, .animate-slideInLeft, .animate-slideInRight');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        // Get the animation class
                        const animationClass = Array.from(entry.target.classList).find(cls => 
                            cls.startsWith('animate-')
                        );
                        
                        if (animationClass) {
                            // Get the base animation name without the 'animate-' prefix
                            const baseAnimation = animationClass.replace('animate-', '');
                            
                            // Add the animation class
                            entry.target.style.animation = `${baseAnimation} 1s ease forwards`;
                            
                            // Handle delay if present
                            const delayClass = Array.from(entry.target.classList).find(cls => 
                                cls.startsWith('delay-')
                            );
                            
                            if (delayClass) {
                                const delayNumber = delayClass.replace('delay-', '');
                                entry.target.style.animationDelay = `${delayNumber * 0.2}s`;
                            }
                        }
                    }
                });
            }, { threshold: 0.1 });
            
            animateElements.forEach(element => {
                observer.observe(element);
            });
            
            // Smooth scrolling for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>