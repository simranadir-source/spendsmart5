<?php
session_start();
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SpendSmart - Find Affordable Options</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --secondary-blue: #3b82f6;
            --accent-purple: #a855f7;
            --deep-purple: #7c3aed;
            --light-purple: #c4b5fd;
            --location-red: #ff4757;
            --dark-bg: #0f0f23;
            --darker-bg: #0a0a1a;
            --card-bg: #1a1a2e;
            --card-hover: #252547;
            --white: #ffffff;
            --light-text: #e2e8f0;
            --text-primary: #ffffff;
            --text-secondary: #f1f5f9;
            --gradient: linear-gradient(135deg, var(--primary-purple) 0%, var(--deep-purple) 100%);
            --gradient-hover: linear-gradient(135deg, var(--accent-purple) 0%, var(--primary-purple) 100%);
            --glow: 0 0 20px rgba(139, 92, 246, 0.5);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--dark-bg);
            color: var(--text-primary);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        
        /* Advanced Animated Background */
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: 
                radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.25) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(168, 85, 247, 0.2) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(124, 58, 237, 0.15) 0%, transparent 50%);
        }
        
        .floating-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        
        .particle {
            position: absolute;
            background: var(--gradient);
            border-radius: 50%;
            animation: floatParticle 15s infinite linear;
            opacity: 0.3;
        }
        
        @keyframes floatParticle {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.3;
            }
            90% {
                opacity: 0.3;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }
        
        .navbar {
            background: rgba(10, 10, 26, 0.95) !important;
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(139, 92, 246, 0.4);
            padding: 1rem 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .navbar-scrolled {
            background: rgba(10, 10, 26, 0.98) !important;
            box-shadow: 0 4px 30px rgba(139, 92, 246, 0.3);
            padding: 0.5rem 0;
        }
        
        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .navbar-brand:hover {
            transform: scale(1.05);
            filter: drop-shadow(var(--glow));
        }
        
        .logo-container {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: var(--gradient);
            box-shadow: var(--glow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .logo-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient-hover);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
        }

        .navbar-brand:hover .logo-container::before {
            left: 0;
        }
        
        .logo-icon {
            color: white;
            font-size: 1.3rem;
            font-weight: 900;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .nav-link {
            color: var(--white) !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
            border-radius: 25px;
        }
        
        .nav-link:hover::before {
            left: 0;
        }
        
        .nav-link:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--glow);
        }

        /* User Welcome Styles */
        .user-welcome {
            color: var(--white) !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            background: rgba(139, 92, 246, 0.2);
            border: 1px solid rgba(139, 92, 246, 0.4);
            transition: all 0.3s ease;
        }

        .user-welcome:hover {
            background: rgba(139, 92, 246, 0.3);
            transform: translateY(-2px);
        }

        .logout-btn {
            color: var(--white) !important;
            font-weight: 600;
            margin: 0 0.5rem;
            padding: 0.5rem 1.5rem !important;
            border-radius: 25px;
            background: rgba(255, 71, 87, 0.2);
            border: 1px solid rgba(255, 71, 87, 0.4);
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 71, 87, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 0 15px rgba(255, 71, 87, 0.4);
        }
        
        /* Enhanced Hero Section */
        .hero-section {
            background: var(--gradient);
            color: var(--white);
            padding: 150px 0 120px;
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
        }
        
        .hero-bg-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }
        
        .floating-shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: floatShape 8s ease-in-out infinite;
        }
        
        .shape-1 {
            width: 200px;
            height: 200px;
            top: 10%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .shape-2 {
            width: 150px;
            height: 150px;
            top: 60%;
            right: 10%;
            animation-delay: 2s;
        }
        
        .shape-3 {
            width: 100px;
            height: 100px;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        
        @keyframes floatShape {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.3;
            }
            50% {
                transform: translateY(-30px) rotate(180deg);
                opacity: 0.6;
            }
        }
        
        .hero-section h1 {
            font-size: 4rem;
            font-weight: 900;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.3);
            background: linear-gradient(45deg, #fff, #e2e8f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-section .lead {
            font-size: 1.4rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            font-weight: 300;
        }
        
        .btn-glow {
            background: var(--white);
            color: var(--primary-purple);
            border: none;
            padding: 18px 45px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(255, 255, 255, 0.2);
        }
        
        .btn-glow::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
        }
        
        .btn-glow:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 20px 40px rgba(255, 255, 255, 0.3);
            color: var(--white);
        }
        
        .btn-glow:hover::before {
            left: 0;
        }
        
        /* Enhanced Search Section */
        .search-section {
            padding: 100px 0;
            position: relative;
        }
        
        .search-card {
            background: rgba(26, 26, 46, 0.7);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(139, 92, 246, 0.4);
            border-radius: 25px;
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        
        .search-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient);
            animation: shimmer 3s infinite;
        }
        
        @keyframes shimmer {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .search-card:hover {
            transform: translateY(-15px) scale(1.02);
            border-color: var(--primary-purple);
            box-shadow: 
                0 35px 70px rgba(139, 92, 246, 0.3),
                var(--glow),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }
        
        .form-select {
            background: rgba(26, 26, 46, 0.9) !important;
            border: 1px solid rgba(139, 92, 246, 0.4) !important;
            color: var(--text-primary) !important;
            padding: 15px 25px;
            border-radius: 15px;
            transition: all 0.3s ease;
            font-weight: 500;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-select:focus {
            background: rgba(26, 26, 46, 0.95) !important;
            border-color: var(--primary-purple) !important;
            box-shadow: 
                0 0 0 3px rgba(139, 92, 246, 0.2),
                inset 0 2px 4px rgba(0,0,0,0.1) !important;
            color: var(--text-primary) !important;
            transform: scale(1.02);
        }
        
        .form-control {
            background: rgba(26, 26, 46, 0.9) !important;
            border: 1px solid rgba(139, 92, 246, 0.4) !important;
            color: var(--text-primary) !important;
            padding: 15px 25px;
            border-radius: 15px;
            transition: all 0.3s ease;
            font-weight: 500;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-control:focus {
            background: rgba(26, 26, 46, 0.95) !important;
            border-color: var(--primary-purple) !important;
            box-shadow: 
                0 0 0 3px rgba(139, 92, 246, 0.2),
                inset 0 2px 4px rgba(0,0,0,0.1) !important;
            color: var(--text-primary) !important;
            transform: scale(1.02);
        }
        
        .range-container {
            position: relative;
            padding: 25px 0;
        }
        
        .form-range {
            height: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            border: none;
            transition: all 0.3s ease;
        }
        
        .form-range:focus {
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.2);
        }
        
        .form-range::-webkit-slider-thumb {
            width: 28px;
            height: 28px;
            background: var(--gradient);
            border: 4px solid var(--white);
            box-shadow: var(--glow);
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .form-range::-webkit-slider-thumb:hover {
            transform: scale(1.3);
            box-shadow: 0 0 25px rgba(139, 92, 246, 0.8);
        }
        
        .budget-value {
            background: var(--gradient);
            color: var(--white);
            padding: 12px 25px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.2rem;
            box-shadow: var(--glow);
            animation: pulse 2s infinite;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        @keyframes pulse {
            0%, 100% { 
                transform: scale(1);
                box-shadow: var(--glow);
            }
            50% { 
                transform: scale(1.05);
                box-shadow: 0 0 30px rgba(139, 92, 246, 0.7);
            }
        }
        
        .btn-primary {
            background: var(--gradient);
            border: none;
            padding: 18px 50px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(139, 92, 246, 0.3);
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient-hover);
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: -1;
        }
        
        .btn-primary:hover::before {
            left: 0;
        }
        
        .btn-primary:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 
                0 20px 40px rgba(139, 92, 246, 0.5),
                var(--glow);
        }
        
        /* Enhanced Results Section */
        .results-section {
            padding: 100px 0;
        }

        .result-card {
            background: var(--card-bg);
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 20px;
            margin-bottom: 30px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            color: var(--white) !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .result-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient);
            opacity: 0.1;
            transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 0;
        }
        
        .result-card:hover::before {
            left: 0;
        }
        
        .result-card:hover {
            transform: translateY(-10px) scale(1.02);
            border-color: var(--primary-purple);
            box-shadow: 
                0 25px 50px rgba(139, 92, 246, 0.3),
                var(--glow);
        }
        
        .result-card > * {
            position: relative;
            z-index: 1;
            color: var(--white) !important;
        }

        /* Result Image Styles */
        .result-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 20px 20px 0 0;
            transition: all 0.4s ease;
        }

        .result-card:hover .result-image {
            transform: scale(1.05);
        }

        .no-image {
            width: 100%;
            height: 250px;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(59, 130, 246, 0.2));
            border-radius: 20px 20px 0 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            border-bottom: 2px solid rgba(139, 92, 246, 0.3);
        }

        .no-image i {
            font-size: 3rem;
            margin-bottom: 10px;
            display: block;
        }

        .result-content {
            padding: 25px;
        }

        .result-name {
            color: var(--white) !important;
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 12px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
        }

        .result-card:hover .result-name {
            transform: translateX(10px);
        }

        /* RED LOCATION ICON */
        .result-address {
            color: var(--white) !important;
            font-size: 1.1rem;
            margin-bottom: 15px;
            line-height: 1.5;
            opacity: 0.95;
            transition: all 0.3s ease;
        }

        .location-icon {
            color: var(--location-red) !important;
            margin-right: 8px;
            font-size: 1.1rem;
            animation: pulse-red 2s infinite;
            text-shadow: 0 0 10px rgba(255, 71, 87, 0.5);
        }

        .app-ad h2 {
    color: white !important;
    -webkit-text-fill-color: white !important;
    background: none !important;
}

        @keyframes pulse-red {
            0%, 100% { 
                transform: scale(1);
                text-shadow: 0 0 10px rgba(255, 71, 87, 0.5);
            }
            50% { 
                transform: scale(1.1);
                text-shadow: 0 0 15px rgba(255, 71, 87, 0.8);
            }
        }

        .result-card:hover .result-address {
            transform: translateX(10px);
        }

        .result-area {
            color: var(--white) !important;
            font-weight: 700;
            background: rgba(139, 92, 246, 0.3);
            padding: 8px 18px;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 15px;
            border: 1px solid rgba(139, 92, 246, 0.5);
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .result-card:hover .result-area {
            background: rgba(139, 92, 246, 0.5);
            transform: scale(1.05);
        }

        /* WHITE DESCRIPTION TEXT */
        .result-description {
            color: var(--white) !important;
            font-size: 1.05rem;
            line-height: 1.6;
            margin-bottom: 20px;
            opacity: 0.9;
            transition: all 0.3s ease;
            font-weight: 400;
        }

        .card-text {
            color: var(--white) !important;
            font-size: 1.05rem;
            line-height: 1.6;
            margin-bottom: 20px;
            opacity: 0.9;
            transition: all 0.3s ease;
            font-weight: 400;
        }

        .result-card:hover .result-description {
            transform: translateX(10px);
        }

        .price-tag {
            background: var(--gradient);
            color: var(--white);
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 800;
            font-size: 1.1rem;
            box-shadow: var(--glow);
            border: none;
            transition: all 0.3s ease;
        }

        .result-card:hover .price-tag {
            transform: scale(1.1);
        }
        
        .rating-badge {
            background: rgba(255, 255, 255, 0.95);
            color: #000 !important;
            padding: 8px 18px;
            border-radius: 20px;
            font-weight: 800;
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .result-card:hover .rating-badge {
            transform: scale(1.1);
        }

        .result-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        /* Enhanced App Advertisement with RESTORED ROTATION */
        .app-ad {
            background: var(--card-bg);
            border-radius: 30px;
            padding: 80px 50px;
            margin: 100px 0;
            border: 1px solid rgba(139, 92, 246, 0.4);
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 30px 60px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }
        
        /* RESTORED ROTATION ANIMATION */
        .app-ad::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: conic-gradient(
                from 0deg,
                transparent,
                rgba(139, 92, 246, 0.2),
                rgba(59, 130, 246, 0.2),
                rgba(168, 85, 247, 0.2),
                transparent
            );
            animation: rotate 20s linear infinite;
            z-index: 0;
        }
        
        .app-ad::after {
            content: '';
            position: absolute;
            top: -100%;
            left: -100%;
            width: 300%;
            height: 300%;
            background: conic-gradient(
                from 180deg,
                transparent,
                rgba(255, 71, 87, 0.1),
                rgba(59, 130, 246, 0.1),
                transparent
            );
            animation: rotate-reverse 25s linear infinite;
            z-index: 0;
        }
        
        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes rotate-reverse {
            0% { transform: rotate(360deg); }
            100% { transform: rotate(0deg); }
        }
        
        .app-ad > * {
            position: relative;
            z-index: 1;
        }
        
        .app-ad h2 {
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 2rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 5px 15px rgba(139, 92, 246, 0.3);
        }
        
        .feature-list li {
            padding: 15px 0;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 20px;
            color: var(--white) !important;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .feature-list li:hover {
            transform: translateX(15px);
            border-bottom-color: rgba(139, 92, 246, 0.5);
        }
        
        .feature-list strong {
            color: var(--white) !important;
        }
        
        .feature-list i {
            width: 50px;
            height: 50px;
            background: var(--gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
            box-shadow: var(--glow);
            transition: all 0.3s ease;
        }

        .feature-list li:hover i {
            transform: scale(1.2) rotate(10deg);
        }
        
        footer {
            background: var(--darker-bg);
            color: var(--white);
            padding: 50px 0;
            border-top: 1px solid rgba(139, 92, 246, 0.3);
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: var(--gradient);
        }
        
        /* Advanced Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .fade-in {
            animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) both;
        }
        
        .stagger-animation > * {
            opacity: 0;
            animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }
        
        .stagger-animation > *:nth-child(1) { animation-delay: 0.1s; }
        .stagger-animation > *:nth-child(2) { animation-delay: 0.2s; }
        .stagger-animation > *:nth-child(3) { animation-delay: 0.3s; }
        .stagger-animation > *:nth-child(4) { animation-delay: 0.4s; }
        .stagger-animation > *:nth-child(5) { animation-delay: 0.5s; }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 12px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--darker-bg);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--gradient);
            border-radius: 6px;
            border: 3px solid var(--darker-bg);
            transition: all 0.3s ease;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--gradient-hover);
            transform: scale(1.1);
        }
        
        /* New Visual Enhancements */
        .sparkle {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: sparkle 3s infinite;
            opacity: 0;
        }
        
        @keyframes sparkle {
            0%, 100% { opacity: 0; transform: scale(0); }
            50% { opacity: 1; transform: scale(1); }
        }
        
        .gradient-border {
            position: relative;
            background: var(--card-bg);
            padding: 2px;
            border-radius: 20px;
        }
        
        .gradient-border::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: var(--gradient);
            border-radius: 22px;
            z-index: -1;
            animation: border-glow 3s infinite;
        }
        
        @keyframes border-glow {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        /* Login Required Modal */
        .login-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .login-modal-content {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 3rem;
            text-align: center;
            border: 1px solid rgba(139, 92, 246, 0.5);
            box-shadow: var(--glow);
            max-width: 400px;
            width: 90%;
            animation: modalAppear 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes modalAppear {
            from {
                opacity: 0;
                transform: scale(0.8) translateY(-50px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .login-modal h3 {
            color: var(--white);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .login-modal p {
            color: var(--light-text);
            margin-bottom: 2rem;
        }

        .login-modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
        }

        .login-modal-btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .login-modal-btn.primary {
            background: var(--gradient);
            color: white;
            border: none;
        }

        .login-modal-btn.secondary {
            background: transparent;
            color: var(--light-text);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .login-modal-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--glow);
        }

        /* Budget Input Styles */
        .budget-input-container {
            position: relative;
        }

        .budget-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: var(--light-text);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .budget-toggle:hover {
            color: var(--primary-purple);
        }

        .budget-input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .budget-input {
            flex: 1;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2.8rem;
            }
            
            .hero-section .lead {
                font-size: 1.2rem;
            }
            
            .app-ad {
                padding: 50px 25px;
            }
            
            .app-ad h2 {
                font-size: 2.2rem;
            }
            /* Ensure proper column alignment */
.app-ad .row {
    align-items: center;
}

/* Make heading responsive */
.app-ad h2 {
    font-size: 2.5rem;
    line-height: 1.2;
}

@media (max-width: 768px) {
    .app-ad h2 {
        font-size: 2rem;
    }
}
            
            .result-name {
                font-size: 1.3rem;
            }
            
            .result-address {
                font-size: 1rem;
            }

            .btn-glow, .btn-primary {
                padding: 15px 30px;
                font-size: 1.1rem;
            }
            
            .logo-container {
                width: 35px;
                height: 35px;
            }
            
            .logo-icon {
                font-size: 1.1rem;
            }

            .result-image, .no-image {
                height: 200px;
            }

            .result-content {
                padding: 20px;
            }

            .result-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .login-modal-buttons {
                flex-direction: column;
            }

            .budget-input-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Advanced Animated Background -->
    <div class="bg-animation"></div>
    <div class="floating-particles" id="particles"></div>
    
    <!-- Login Required Modal -->
    <div class="login-modal" id="loginModal">
        <div class="login-modal-content">
            <h3><i class="fas fa-lock me-2"></i>Login Required</h3>
            <p>Please login to access the Record and Track features.</p>
            <div class="login-modal-buttons">
                <a href="login.php" class="login-modal-btn primary">Login Now</a>
                <a href="signup.php" class="login-modal-btn secondary">Create Account</a>
                <button class="login-modal-btn secondary" onclick="closeLoginModal()">Cancel</button>
            </div>
        </div>
    </div>
    
   <!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <img src="spendsmart_logo_2-removebg-preview.png" 
                 alt="SpendSmart Logo" 
                 style="height: 40px; margin-right: 10px;
                        filter: brightness(0) saturate(100%) invert(24%) sepia(97%) saturate(2135%) hue-rotate(250deg) brightness(93%) contrast(93%);">
            <span style="color:#8b5cf6">SpendSmart</span>
        </a>

        <div class="navbar-nav ms-auto">
            <?php if(isset($_SESSION['user_id'])): ?>
                <!-- Show when user is logged in -->
                <a class="nav-link" href="record.php">
                    <i class="fas fa-plus-circle me-2"></i>Record
                </a>
                <a class="nav-link" href="track.php">
                    <i class="fas fa-chart-line me-2"></i>Track
                </a>
                <a class="nav-link" href="report.php">
                    <i class="fas fa-chart-bar me-2"></i>Report
                </a>
                <a class="nav-link" href="generate_budget.php">
                    <i class="fas fa-calculator me-2"></i>Generate Budget
                </a>
                <span class="nav-link user-welcome">
                    <i class="fas fa-user me-2"></i>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </span>
                <a class="nav-link logout-btn" href="logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            <?php else: ?>
                <!-- Show when user is not logged in -->
                <a class="nav-link" href="record.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-plus-circle me-2"></i>Record
                </a>
                <a class="nav-link" href="track.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-chart-line me-2"></i>Track
                </a>
                <a class="nav-link" href="report.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-chart-bar me-2"></i>Report
                </a>
                <a class="nav-link" href="generate_budget.php" onclick="showLoginModal(); return false;">
                    <i class="fas fa-calculator me-2"></i>Generate Budget
                </a>
                <a class="nav-link" href="login.php">Login</a>
                <a class="nav-link" href="signup.php">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

    <!-- Enhanced Hero Section -->
    <section class="hero-section">
        <div class="hero-bg-elements">
            <div class="floating-shape shape-1"></div>
            <div class="floating-shape shape-2"></div>
            <div class="floating-shape shape-3"></div>
        </div>
        <div class="container hero-content">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <h1 data-aos="fade-up" data-aos-duration="1000">Smart Spending Starts Here</h1>
                    <p class="lead" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="200">
                        Discover schools, hospitals, and rental properties that fit your budget across Pakistan's major cities
                    </p>
                    <a href="#search" class="btn btn-glow btn-lg" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="400">
                        <i class="fas fa-rocket me-2"></i>Explore Now
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Enhanced Search Section -->
    <section id="search" class="search-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="search-card" data-aos="fade-up" data-aos-duration="1200">
                        <div class="card-body p-5">
                            <h3 class="text-center mb-5" style="color: white !important; font-size: 2.2rem; font-weight: 800; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                                Find Your Perfect Match
                            </h3>
                            <form id="searchForm">
                                <div class="row g-4 stagger-animation">
                                    <div class="col-md-4" data-aos="fade-right" data-aos-delay="100">
                                        <label class="form-label">Category</label>
                                        <select class="form-select" id="category" required>
                                            <option value="">Select Category</option>
                                            <option value="school">🏫 Schools</option>
                                            <option value="hospital">🏥 Hospitals</option>
                                            <option value="house">🏠 Houses for Rent</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-right" data-aos-delay="200">
                                        <label class="form-label">City</label>
                                        <select class="form-select" id="city" required>
                                            <option value="">Select City</option>
                                            <option value="Karachi">Karachi</option>
                                            <option value="Lahore">Lahore</option>
                                            <option value="Islamabad">Islamabad</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4" data-aos="fade-right" data-aos-delay="300">
                                        <label class="form-label">Max Budget (PKR)</label>
                                        <div class="range-container">
                                            <div class="budget-input-group">
                                                <input type="number" class="form-control budget-input" id="budgetInput" min="0" step="1000" value="5000" placeholder="Enter budget amount">
                                                <span class="budget-value" id="budgetValue">PKR 5,000</span>
                                            </div>
                                            <div class="mt-3">
                                                <input type="range" class="form-range" id="budgetRange" min="0" max="1000000" step="1000" value="5000">
                                                <div class="d-flex justify-content-between mt-2">
                                                    <small class="text-light">0</small>
                                                    <small class="text-light">1,000,000+</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center mt-5" data-aos="fade-up" data-aos-delay="400">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-search me-2"></i> Find Options
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Enhanced Results Section -->
    <section id="results" class="results-section" style="display: none;">
        <div class="container">
            <h2 class="text-center mb-5 fade-in" style="color: white !important; font-size: 2.5rem;" data-aos="fade-up">
                Search Results
            </h2>
            <div id="resultsContainer" class="row"></div>
        </div>
    </section>

   <!-- Enhanced App Advertisement with RESTORED ROTATION -->
<section class="app-ad" data-aos="fade-up" data-aos-duration="1200">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <!-- FIXED: Shorter heading that fits in one line -->
                <h2 style="color: white !important; text-shadow: 0 2px 10px rgba(0,0,0,0.5);">Control Your Finances with SpendSmart</h2>
                <p class="lead mb-4" style="color: white !important; font-size: 1.3rem;">
                    Experience the future of personal finance management with our AI-powered mobile application
                </p>
                <ul class="feature-list list-unstyled">
                    <li data-aos="fade-right" data-aos-delay="100">
                        <i class="fas fa-robot"></i> 
                        <div>
                            <strong>AI Budget Generation</strong> - Smart budget recommendations
                        </div>
                    </li>
                    <li data-aos="fade-right" data-aos-delay="200">
                        <i class="fas fa-chart-line"></i>
                        <div>
                            <strong>Interactive Charts</strong> - Visualize your spending patterns
                        </div>
                    </li>
                    <li data-aos="fade-right" data-aos-delay="300">
                        <i class="fas fa-calendar-check"></i> 
                        <div>
                            <strong>Calendar View</strong> - Track expenses by date
                        </div>
                    </li>
                    <li data-aos="fade-right" data-aos-delay="400">
                        <i class="fas fa-gamepad"></i> 
                        <div>
                            <strong>Financial Games</strong> - Learn while having fun
                        </div>
                    </li>
                    <li data-aos="fade-right" data-aos-delay="500">
                        <i class="fas fa-bell"></i> 
                        <div>
                            <strong>Smart Alerts</strong> - Never miss to record data
                        </div>
                    </li>
                </ul>
                <button class="btn btn-primary btn-lg mt-4" data-aos="fade-up" data-aos-delay="600">
                    <i class="fab fa-google-play me-2"></i> Download Now
                </button>
            </div>
            <!-- FIXED: Logo column - properly positioned on the right -->
            <div class="col-md-4 text-center" data-aos="zoom-in" data-aos-delay="400">
                <div class="phone-mockup">
                    <img src="spendsmart_logo_2-removebg-preview.png" 
                         alt="SpendSmart App" 
                         style="height: 200px; width: auto; 
                                filter: brightness(0) saturate(100%) invert(24%) sepia(97%) saturate(2135%) hue-rotate(250deg) brightness(93%) contrast(93%)">
                </div>
            </div>
        </div>
    </div>
</section>

    <!-- Enhanced Footer -->
    <footer data-aos="fade-up">
        <div class="container text-center">
            <p style="color: white !important; font-size: 1.1rem;">
                  SpendSmart, Empowering your financial journey.
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 1000,
            once: true,
            offset: 100
        });

        // Login Modal Functions
        function showLoginModal() {
            document.getElementById('loginModal').style.display = 'flex';
        }

        function closeLoginModal() {
            document.getElementById('loginModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('loginModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeLoginModal();
            }
        });

        // Create floating particles
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 15;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                // Random properties
                const size = Math.random() * 8 + 2;
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 20 + 10;
                const animationDelay = Math.random() * 5;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${left}%`;
                particle.style.animationDuration = `${animationDuration}s`;
                particle.style.animationDelay = `${animationDelay}s`;
                
                particlesContainer.appendChild(particle);
            }
        }

        // Create sparkle effects
        function createSparkles() {
            const sparklesContainer = document.createElement('div');
            sparklesContainer.className = 'sparkles-container';
            sparklesContainer.style.position = 'fixed';
            sparklesContainer.style.top = '0';
            sparklesContainer.style.left = '0';
            sparklesContainer.style.width = '100%';
            sparklesContainer.style.height = '100%';
            sparklesContainer.style.pointerEvents = 'none';
            sparklesContainer.style.zIndex = '1';
            
            document.body.appendChild(sparklesContainer);
            
            setInterval(() => {
                const sparkle = document.createElement('div');
                sparkle.className = 'sparkle';
                
                const size = Math.random() * 4 + 1;
                const left = Math.random() * 100;
                const top = Math.random() * 100;
                const delay = Math.random() * 2;
                
                sparkle.style.width = `${size}px`;
                sparkle.style.height = `${size}px`;
                sparkle.style.left = `${left}%`;
                sparkle.style.top = `${top}%`;
                sparkle.style.animationDelay = `${delay}s`;
                
                sparklesContainer.appendChild(sparkle);
                
                // Remove sparkle after animation
                setTimeout(() => {
                    sparkle.remove();
                }, 3000);
            }, 200);
        }

        $(document).ready(function() {
            createParticles();
            createSparkles();
            
            // Budget range and input synchronization
            function updateBudgetDisplay(value) {
                const formattedValue = Number(value).toLocaleString();
                $('#budgetValue').text(`PKR ${formattedValue}`);
                $('#budgetInput').val(value);
                $('#budgetRange').val(value);
            }

            // Budget range display
            $('#budgetRange').on('input', function() {
                updateBudgetDisplay($(this).val());
            });

            // Budget input display
            $('#budgetInput').on('input', function() {
                let value = $(this).val();
                if (value === '') value = '0';
                if (value < 0) value = '0';
                updateBudgetDisplay(value);
                
                // Update slider max if value exceeds current max
                const currentMax = $('#budgetRange').attr('max');
                if (parseInt(value) > parseInt(currentMax)) {
                    $('#budgetRange').attr('max', parseInt(value) + 10000);
                }
            });

            // Enhanced smooth scrolling
            $('a[href^="#"]').on('click', function(e) {
                e.preventDefault();
                const target = $($(this).attr('href'));
                if (target.length) {
                    $('html, body').animate({
                        scrollTop: target.offset().top - 80
                    }, 1000, 'easeInOutCubic');
                }
            });

            // Enhanced navbar scroll effect
            $(window).scroll(function() {
                if ($(window).scrollTop() > 50) {
                    $('.navbar').addClass('navbar-scrolled');
                } else {
                    $('.navbar').removeClass('navbar-scrolled');
                }
            });

            // Enhanced search form submission
            $('#searchForm').on('submit', function(e) {
                e.preventDefault();
                
                const category = $('#category').val();
                const city = $('#city').val();
                const budget = $('#budgetInput').val();

                if (!category || !city) {
                    // Enhanced alert with animation
                    const alert = $('<div class="alert alert-danger position-fixed top-0 start-50 translate-middle-x mt-5" style="z-index: 9999; color: white !important; background: rgba(220, 53, 69, 0.9); border: none; border-radius: 15px; padding: 15px 25px; backdrop-filter: blur(10px);">Please select both category and city</div>');
                    $('body').append(alert);
                    alert.hide().fadeIn(300).delay(3000).fadeOut(300, function() {
                        $(this).remove();
                    });
                    return;
                }

                // Enhanced loading animation
                $('#results').show().addClass('fade-in');
                $('#resultsContainer').html(`
                    <div class="col-12 text-center" data-aos="fade-up">
                        <div class="spinner-border text-primary mb-3" style="width: 4rem; height: 4rem; border-width: 0.3em;"></div>
                        <p style="color: white !important; font-size: 1.2rem;">Searching for the best options...</p>
                    </div>
                `);

                // Smooth scroll to results
                $('html, body').animate({
                    scrollTop: $('#results').offset().top - 100
                }, 1000, 'easeInOutCubic');

                // AJAX request to fetch results
                $.ajax({
                    url: 'search.php',
                    method: 'POST',
                    data: {
                        category: category,
                        city: city,
                        budget: budget
                    },
                    success: function(response) {
                        $('#resultsContainer').html(response);
                        
                        // Add location icons and ensure white text
                        $('#resultsContainer .card-text').css('color', 'white');
                        $('#resultsContainer .result-description').css('color', 'white');
                        $('#resultsContainer .text-muted').css('color', 'white');
                        
                        // Add location icons to addresses
                        $('#resultsContainer .result-address').each(function() {
                            if (!$(this).find('.location-icon').length) {
                                $(this).html('<i style="color: red;" class="fas fa-map-marker-alt location-icon" ></i>' + $(this).html());
                            }
                        });
                        
                        // Re-initialize AOS for new elements
                        AOS.refresh();
                        
                        // Add enhanced animations to results
                        $('#resultsContainer .col-md-6').each(function(i) {
                            $(this).css('opacity', '0')
                                .delay(i * 150)
                                .queue(function(next) {
                                    $(this).addClass('fade-in')
                                        .css('opacity', '1')
                                        .dequeue();
                                    next();
                                });
                        });
                    },
                    error: function() {
                        $('#resultsContainer').html(`
                            <div class="col-12" data-aos="fade-up">
                                <div class="alert alert-danger text-center" style="color: white !important; background: rgba(220, 53, 69, 0.9); border: none; border-radius: 15px; padding: 20px;">
                                    <i class="fas fa-exclamation-triangle me-2 fa-lg"></i>
                                    <strong>Error loading results. Please try again.</strong>
                                </div>
                            </div>
                        `);
                    }
                });
            });

            // Enhanced hover effects
            $('.card').hover(
                function() {
                    $(this).addClass('shadow-lg');
                },
                function() {
                    $(this).removeClass('shadow-lg');
                }
            );

            // Add easing function
            jQuery.easing.easeInOutCubic = function (x, t, b, c, d) {
                if ((t /= d / 2) < 1) return c / 2 * t * t * t + b;
                return c / 2 * ((t -= 2) * t * t + 2) + b;
            };
        });
    </script>
</body>
</html>