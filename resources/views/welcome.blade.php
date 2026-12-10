@extends('layouts.public')

@section('content')
@php
    $targetIso = $upcomingEvent?->celebration_date
        ? $upcomingEvent->celebration_date->copy()->setTimezone('America/Lima')->toIso8601String()
        : \Carbon\Carbon::create((int) date('Y'), 12, 25, 0, 0, 0, 'America/Lima')->toIso8601String();
@endphp

<style>
    @keyframes tree-blink {
        0%, 100% {
            opacity: 0.08;
            transform: scale(0.75);
            box-shadow: 0 0 2px currentColor;
        }
        45%, 60% {
            opacity: 1;
            transform: scale(1.3);
            box-shadow: 0 0 12px 4px currentColor, 0 0 24px 8px rgba(255, 244, 194, 0.45);
        }
    }
    @keyframes sparkle-burst {
        0% { opacity: 1; transform: translate(0, 0) scale(0.6); }
        100% { opacity: 0; transform: translate(var(--tx, 0px), var(--ty, -45px)) scale(1.3); }
    }
    @keyframes sky-twinkle {
        0%, 100% { opacity: 0.2; transform: scale(0.8); }
        50% { opacity: 0.9; transform: scale(1.2); }
    }
    .tree-blink-bulb {
        position: absolute;
        border-radius: 9999px;
        animation: tree-blink 1.9s ease-in-out infinite;
        cursor: pointer;
        transition: transform 0.15s ease;
    }
    .tree-blink-bulb:hover {
        transform: scale(1.65);
    }
    .tree-mode-party .tree-blink-bulb {
        animation-duration: 0.65s !important;
    }
    .tree-mode-calm .tree-blink-bulb {
        animation-duration: 3.2s !important;
    }
    .sky-star {
        animation: sky-twinkle ease-in-out infinite;
    }
    .christmas-sparkle {
        position: fixed;
        pointer-events: none;
        z-index: 60;
        animation: sparkle-burst 0.9s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    .countdown-horizontal {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.4rem;
    }
    .countdown-num {
        font-size: clamp(1.2rem, 5vw, 2.35rem);
        line-height: 1.1;
    }
    @media (min-width: 640px) {
        .countdown-horizontal {
            gap: 1.15rem;
        }
    }

    /* Aurora boreal suave de fondo */
    @keyframes aurora-drift {
        0%, 100% { transform: translate3d(-6%, -2%, 0) scale(1); opacity: 0.28; }
        50% { transform: translate3d(6%, 4%, 0) scale(1.18); opacity: 0.55; }
    }
    .aurora {
        position: absolute;
        inset: -25%;
        border-radius: 45%;
        filter: blur(60px);
        mix-blend-mode: screen;
        pointer-events: none;
    }
    .aurora-a {
        background:
            radial-gradient(ellipse at 30% 22%, rgba(34, 197, 94, 0.55), transparent 62%),
            radial-gradient(ellipse at 72% 30%, rgba(243, 211, 107, 0.32), transparent 60%);
        animation: aurora-drift 18s ease-in-out infinite;
    }
    .aurora-b {
        background:
            radial-gradient(ellipse at 62% 12%, rgba(56, 189, 248, 0.28), transparent 58%),
            radial-gradient(ellipse at 22% 42%, rgba(232, 121, 249, 0.18), transparent 62%);
        animation: aurora-drift 26s ease-in-out infinite reverse;
    }

    /* Estrellas fugaces */
    @keyframes shooting-star {
        0% { opacity: 0; transform: rotate(215deg) translateX(0) scaleX(0.4); }
        2% { opacity: 1; }
        18% { opacity: 1; transform: rotate(215deg) translateX(320px) scaleX(1); }
        20%, 100% { opacity: 0; transform: rotate(215deg) translateX(380px) scaleX(1); }
    }
    .shooting-star {
        position: absolute;
        width: 120px;
        height: 2px;
        border-radius: 9999px;
        background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.85) 75%, #FFF7D6 100%);
        box-shadow: 0 0 12px 2px rgba(243, 211, 107, 0.55);
        transform-origin: right center;
        animation: shooting-star 9s ease-in infinite;
    }

    /* Trineo de Papá Noel cruzando el cielo */
    @keyframes sleigh-fly {
        0% { transform: translate3d(0, 0, 0) rotate(-4deg); opacity: 0; }
        6% { opacity: 1; }
        50% { transform: translate3d(60vw, -3vh, 0) rotate(2deg); }
        94% { opacity: 1; }
        100% { transform: translate3d(125vw, 3vh, 0) rotate(5deg); opacity: 0; }
    }
    @keyframes reindeer-gallop {
        0%, 100% { transform: translateY(0) rotate(-4deg); }
        50% { transform: translateY(-4px) rotate(4deg); }
    }
    .sleigh {
        position: fixed;
        top: 9%;
        left: -24vw;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 1px;
        font-size: clamp(24px, 5vw, 44px);
        line-height: 1;
        pointer-events: none;
        filter: drop-shadow(0 0 18px rgba(243, 211, 107, 0.7)) drop-shadow(0 6px 12px rgba(0, 0, 0, 0.4));
        animation: sleigh-fly 20s linear infinite;
        animation-delay: 3s;
    }
    .sleigh span {
        display: inline-block;
    }
    .sleigh-reindeer {
        animation: reindeer-gallop 0.55s ease-in-out infinite alternate;
        transform-origin: bottom center;
    }
    .sleigh-reindeer + .sleigh-reindeer {
        animation-delay: 0.18s;
    }
    .sleigh-body {
        margin-left: -3px;
    }
    .sleigh::after {
        content: '';
        position: absolute;
        top: 55%;
        right: 100%;
        width: clamp(70px, 12vw, 150px);
        height: 3px;
        border-radius: 9999px;
        background: linear-gradient(90deg, transparent, rgba(243, 211, 107, 0.9));
        filter: blur(1px);
    }
    .sleigh::before {
        content: '✦  ✧  ✦';
        position: absolute;
        top: 50%;
        right: calc(100% + 10px);
        font-size: 10px;
        letter-spacing: 8px;
        color: #FFF7D6;
        text-shadow: 0 0 10px rgba(243, 211, 107, 0.95);
        opacity: 0.85;
        white-space: nowrap;
    }

    /* Adornos flotantes */
    @keyframes ornament-float {
        0%, 100% { transform: translateY(0) rotate(-6deg); }
        50% { transform: translateY(-22px) rotate(6deg); }
    }
    .floating-ornament {
        position: fixed;
        z-index: 1;
        opacity: 0.5;
        pointer-events: none;
        animation: ornament-float ease-in-out infinite;
        filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.45));
    }

    /* Banco de nieve inferior */
    .snow-bank {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        height: 72px;
        pointer-events: none;
        z-index: 1;
        background:
            radial-gradient(ellipse 60% 100% at 18% 100%, rgba(255, 255, 255, 0.18), transparent 70%),
            radial-gradient(ellipse 55% 100% at 48% 100%, rgba(255, 255, 255, 0.22), transparent 70%),
            radial-gradient(ellipse 60% 100% at 82% 100%, rgba(255, 255, 255, 0.16), transparent 70%),
            linear-gradient(to top, rgba(255, 255, 255, 0.14), transparent 75%);
        filter: blur(2px);
    }

    /* Pulso y destello del contador */
    @keyframes card-pulse {
        0%, 100% { box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35), 0 0 22px rgba(212, 175, 55, 0.12); }
        50% { box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35), 0 0 38px rgba(212, 175, 55, 0.32); }
    }
    .countdown-card {
        animation: card-pulse 4.5s ease-in-out infinite;
    }
    @keyframes card-shimmer {
        0% { background-position: 150% 0; }
        60%, 100% { background-position: -60% 0; }
    }
    .countdown-card::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        background: linear-gradient(115deg, transparent 34%, rgba(255, 255, 255, 0.16) 48%, transparent 62%);
        background-size: 240% 100%;
        animation: card-shimmer 6.5s ease-in-out infinite;
    }

    /* Estela de copos al mover el cursor */
    @keyframes cursor-drift {
        0% { opacity: 0.9; transform: translate(-50%, -50%) scale(1) rotate(0deg); }
        100% { opacity: 0; transform: translate(-50%, -170%) scale(0.25) rotate(120deg); }
    }
    .cursor-snow {
        position: fixed;
        z-index: 55;
        pointer-events: none;
        color: rgba(255, 255, 255, 0.92);
        text-shadow: 0 0 8px rgba(243, 211, 107, 0.75);
        animation: cursor-drift 0.85s ease-out forwards;
    }

    /* Adornos colgantes interactivos */
    @keyframes ornament-swing {
        0%, 100% { transform: rotate(-5deg); }
        50% { transform: rotate(5deg); }
    }
    @keyframes bauble-glow {
        0%, 100% { box-shadow: 0 0 10px 1px var(--glow, rgba(212, 175, 55, 0.5)), inset 0 -2px 4px rgba(0, 0, 0, 0.35); }
        50% { box-shadow: 0 0 20px 4px var(--glow, rgba(212, 175, 55, 0.8)), inset 0 -2px 4px rgba(0, 0, 0, 0.35); }
    }
    .hanging-ornament {
        position: absolute;
        top: 0;
        transform-origin: top center;
        animation: ornament-swing 4.5s ease-in-out infinite;
        pointer-events: none;
    }
    .hanging-ornament::before {
        content: '';
        display: block;
        width: 1px;
        margin: 0 auto;
        height: var(--string, 60px);
        background: linear-gradient(to bottom, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.85));
    }
    .hanging-bauble {
        display: flex;
        align-items: center;
        justify-content: center;
        width: var(--size, 22px);
        height: var(--size, 22px);
        border-radius: 9999px;
        pointer-events: auto;
        cursor: pointer;
        padding: 0;
        background: radial-gradient(circle at 30% 25%, #ffffff 0%, var(--bauble, #A82032) 42%, rgba(0, 0, 0, 0.55) 100%);
        border: 1px solid rgba(255, 255, 255, 0.4);
        animation: bauble-glow 3s ease-in-out infinite;
        transition: transform 0.2s ease;
    }
    .hanging-bauble:hover {
        transform: scale(1.3);
    }

    /* Chimenea: resplandor y brasas */
    @keyframes fireplace-flicker {
        0%, 100% { opacity: 0.45; transform: scale(1); }
        25% { opacity: 0.8; transform: scale(1.06); }
        50% { opacity: 0.58; transform: scale(0.98); }
        75% { opacity: 0.88; transform: scale(1.04); }
    }
    .fireplace-glow {
        position: fixed;
        bottom: -50px;
        width: 280px;
        height: 210px;
        z-index: 2;
        pointer-events: none;
        background: radial-gradient(ellipse at 50% 100%, rgba(255, 138, 46, 0.5), rgba(255, 84, 20, 0.18) 45%, transparent 72%);
        filter: blur(18px);
        animation: fireplace-flicker 3.6s ease-in-out infinite;
    }
    .fireplace-glow.left { left: -70px; }
    .fireplace-glow.right { right: -70px; animation-delay: -1.3s; }

    @keyframes ember-rise {
        0% { opacity: 0; transform: translate3d(0, 0, 0) scale(0.6); }
        12% { opacity: 1; }
        100% { opacity: 0; transform: translate3d(var(--ex, 10px), -150px, 0) scale(1.2); }
    }
    .ember {
        position: fixed;
        bottom: 30px;
        z-index: 3;
        width: 3px;
        height: 3px;
        border-radius: 9999px;
        background: #FFB347;
        box-shadow: 0 0 8px 2px rgba(255, 140, 40, 0.85);
        pointer-events: none;
        animation: ember-rise linear infinite;
    }

    /* Modo tormenta de nieve */
    #storm-snow { display: none; }
    .snow-storm #storm-snow { display: block; }
    .snow-storm .snowflake { animation-duration: 3s !important; opacity: 0.9 !important; }
    .storm-flake { animation: snow-fall linear infinite; }

    /* Salpicadura de bola de nieve */
    @keyframes snow-splash {
        0% { opacity: 1; transform: translate(-50%, -50%) translate(0, 0) scale(0.4); }
        100% { opacity: 0; transform: translate(-50%, -50%) translate(var(--sx), var(--sy)) scale(0.15); }
    }
    .snow-splash-dot {
        position: fixed;
        z-index: 58;
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #ffffff;
        box-shadow: 0 0 8px 2px rgba(255, 255, 255, 0.7);
        pointer-events: none;
        animation: snow-splash 0.8s ease-out forwards;
    }

    /* Regalo sorpresa */
    @keyframes gift-bob {
        0%, 100% { transform: translateY(0) rotate(-2deg); }
        50% { transform: translateY(-6px) rotate(2deg); }
    }
    .gift-launcher {
        position: fixed;
        left: 14px;
        bottom: 16px;
        z-index: 45;
        width: 52px;
        height: 52px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        background: linear-gradient(135deg, #A82032, #7A1524);
        border: 2px solid #D4AF37;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45), 0 0 18px rgba(212, 175, 55, 0.35);
        cursor: pointer;
        animation: gift-bob 3.4s ease-in-out infinite;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .gift-launcher:hover {
        transform: scale(1.1) rotate(-4deg);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5), 0 0 26px rgba(212, 175, 55, 0.55);
    }
    .gift-message-card {
        position: fixed;
        left: 78px;
        bottom: 18px;
        z-index: 46;
        max-width: 240px;
        padding: 12px 14px;
        border-radius: 14px;
        background: rgba(16, 26, 24, 0.95);
        border: 1px solid rgba(212, 175, 55, 0.6);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.55);
        opacity: 0;
        transform: translateY(8px) scale(0.96);
        pointer-events: none;
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
    .gift-message-card.is-open {
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    /* Fuegos artificiales del contador */
    @keyframes firework-text {
        0% { opacity: 0; transform: scale(0.7); }
        15%, 70% { opacity: 1; transform: scale(1); }
        100% { opacity: 0; transform: scale(1.1); }
    }
    .firework-banner {
        position: fixed;
        left: 50%;
        top: 30%;
        z-index: 70;
        transform: translate(-50%, -50%);
        pointer-events: none;
        text-align: center;
        animation: firework-text 5s ease-in-out forwards;
    }

    /* Papá Noel: brazo que saluda (reutilizado en todas las figuras) */
    @keyframes santa-wave {
        0%, 100% { transform: rotate(0deg); }
        50% { transform: rotate(-24deg); }
    }
    .santa-arm {
        transform-box: view-box;
        transform-origin: 94px 94px;
        animation: santa-wave 1.15s ease-in-out infinite;
    }

    /* Papá Noel asomándose por un costado */
    @keyframes santa-peek-cycle {
        0%, 6% { transform: translateX(-112%); }
        10%, 25% { transform: translateX(0); }
        31%, 100% { transform: translateX(-112%); }
    }
    .santa-peek {
        position: fixed;
        top: clamp(118px, 17vh, 190px);
        left: -6px;
        z-index: 45;
        width: clamp(72px, 9vw, 110px);
        pointer-events: none;
        filter: drop-shadow(0 12px 18px rgba(0, 0, 0, 0.45));
        transform: translateX(-112%);
        animation: santa-peek-cycle 21s ease-in-out infinite;
    }
    .santa-peek .santa-svg,
    .santa-by-tree .santa-svg {
        display: block;
        width: 100%;
        height: auto;
    }
    @keyframes santa-bubble-pop {
        0%, 10% { opacity: 0; transform: translateX(-8px) scale(0.7); }
        14%, 24% { opacity: 1; transform: translateX(0) scale(1); }
        29%, 100% { opacity: 0; transform: translateX(4px) scale(0.92); }
    }
    .santa-bubble {
        position: absolute;
        left: calc(100% - 4px);
        top: 18%;
        white-space: nowrap;
        padding: 4px 9px;
        border-radius: 9999px;
        background: rgba(16, 26, 24, 0.92);
        border: 1px solid rgba(212, 175, 55, 0.65);
        color: #F3D36B;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.03em;
        box-shadow: 0 8px 18px rgba(0, 0, 0, 0.4);
        opacity: 0;
        animation: santa-bubble-pop 21s ease-in-out infinite;
    }
    .santa-bubble::before {
        content: '';
        position: absolute;
        left: -5px;
        top: 50%;
        width: 8px;
        height: 8px;
        background: rgba(16, 26, 24, 0.92);
        border-left: 1px solid rgba(212, 175, 55, 0.65);
        border-bottom: 1px solid rgba(212, 175, 55, 0.65);
        transform: translateY(-50%) rotate(45deg);
    }

    /* Papá Noel junto al árbol */
    @keyframes santa-idle {
        0%, 100% { transform: translateY(0) rotate(-2deg); }
        50% { transform: translateY(-9px) rotate(2deg); }
    }
    .santa-by-tree {
        position: absolute;
        top: 12%;
        right: clamp(2px, 4vw, 52px);
        z-index: 5;
        width: clamp(58px, 8vw, 96px);
        pointer-events: none;
        filter: drop-shadow(0 10px 16px rgba(0, 0, 0, 0.45));
        animation: santa-idle 4s ease-in-out infinite;
    }

    /* Chimenea con humo y regalos */
    @keyframes chimney-smoke-rise {
        0% { opacity: 0; transform: translateY(10px) scale(0.55); }
        25% { opacity: 0.45; }
        100% { opacity: 0; transform: translateY(-42px) scale(1.7); }
    }
    @keyframes chimney-flame-flicker {
        0% { transform: scale(1, 1); opacity: 0.9; }
        50% { transform: scale(0.94, 1.12); opacity: 1; }
        100% { transform: scale(1.06, 0.94); opacity: 0.92; }
    }
    .chimney-scene {
        position: relative;
        width: clamp(110px, 22vw, 160px);
        margin: 0 auto;
        pointer-events: none;
        filter: drop-shadow(0 10px 18px rgba(0, 0, 0, 0.4));
    }
    .chimney-scene svg {
        display: block;
        width: 100%;
        height: auto;
        overflow: visible;
    }
    .chimney-smoke circle {
        transform-box: fill-box;
        transform-origin: center;
        animation: chimney-smoke-rise 4.4s ease-out infinite;
    }
    .chimney-smoke .smoke-2 { animation-delay: 1.4s; }
    .chimney-smoke .smoke-3 { animation-delay: 2.8s; }
    .chimney-flames {
        transform-box: fill-box;
        transform-origin: bottom center;
        animation: chimney-flame-flicker 1.15s ease-in-out infinite alternate;
    }
    .chimney-gift {
        transform-box: fill-box;
        transform-origin: bottom center;
        animation: gift-bob 3.2s ease-in-out infinite;
    }
    .chimney-gift.gift-two {
        animation-delay: 0.7s;
    }

    /* Trineo que desciende con el scroll */
    #scroll-sleigh-track {
        position: fixed;
        top: 17%;
        right: 7px;
        z-index: 35;
        width: 28px;
        height: 60vh;
        pointer-events: none;
    }
    #scroll-sleigh-track::before {
        content: '';
        position: absolute;
        right: 11px;
        top: 0;
        bottom: 0;
        width: 2px;
        border-radius: 9999px;
        background: linear-gradient(to bottom, rgba(243, 211, 107, 0.05), rgba(243, 211, 107, 0.45), rgba(243, 211, 107, 0.05));
    }
    #scroll-sleigh {
        position: absolute;
        right: 0;
        top: 0;
        display: block;
        font-size: clamp(16px, 2.2vw, 22px);
        line-height: 1;
        filter: drop-shadow(0 0 9px rgba(243, 211, 107, 0.7));
        transition: transform 0.12s linear;
        will-change: transform;
    }

    .parallax-target {
        transition: transform 0.35s ease-out;
        will-change: transform;
    }

    @media (prefers-reduced-motion: reduce) {
        .aurora,
        .shooting-star,
        .sleigh,
        .floating-ornament,
        .countdown-card,
        .countdown-card::after,
        .hanging-ornament,
        .hanging-bauble,
        .fireplace-glow,
        .ember,
        .gift-launcher,
        .santa-arm,
        .santa-peek,
        .santa-by-tree,
        .santa-bubble,
        .chimney-smoke circle,
        .chimney-flames,
        .chimney-gift {
            animation: none !important;
        }
        .shooting-star,
        .sleigh,
        .santa-peek,
        .santa-by-tree,
        .santa-bubble,
        #scroll-sleigh-track {
            display: none;
        }
    }
</style>

<section class="relative overflow-hidden py-5 sm:py-12 px-3 sm:px-6 lg:px-8 min-h-[calc(100dvh-9rem)] flex flex-col justify-center">
    <!-- Full-Screen Christmas Tree PNG Backdrop (covers entire mobile viewport) -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 z-0 flex items-center justify-center overflow-hidden">
        <img
            id="tree-parallax-image"
            src="{{ asset('images/christmas-tree-bg.png') }}"
            alt="Árbol de Navidad"
            class="parallax-target w-full h-full object-cover object-center sm:object-contain"
        >
        <div
            class="absolute inset-0"
            style="background: radial-gradient(circle at 50% 45%, rgba(10, 20, 17, 0.08) 0%, rgba(10, 20, 17, 0.35) 72%, rgba(10, 20, 17, 0.65) 100%);"
        ></div>
    </div>

    <!-- Twinkling Night Sky Stars -->
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden">
        @for ($st = 0; $st < 16; $st++)
            <span
                class="sky-star absolute text-[#F3D36B] select-none"
                style="
                    left: {{ ($st * 19 + 5) % 96 }}%;
                    top: {{ ($st * 13 + 4) % 78 }}%;
                    font-size: {{ 8 + ($st % 3) * 4 }}px;
                    animation-duration: {{ 2.2 + ($st % 4) * 0.9 }}s;
                    animation-delay: -{{ ($st * 0.4) }}s;
                "
            >✦</span>
        @endfor
    </div>

    <!-- Aurora Boreal Suave -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 h-[58vh] z-0 overflow-hidden">
        <div class="aurora aurora-a"></div>
        <div class="aurora aurora-b"></div>
    </div>

    <!-- Estrellas Fugaces -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 z-0 overflow-hidden">
        @for ($ss = 0; $ss < 4; $ss++)
            <span
                class="shooting-star"
                style="
                    top: {{ 8 + $ss * 11 }}%;
                    left: {{ 58 + ($ss % 2) * 20 }}%;
                    animation-delay: {{ 3 + $ss * 6.2 }}s;
                "
            ></span>
        @endfor
    </div>

    <!-- Trineo de Papá Noel volando -->
    <div aria-hidden="true" class="sleigh select-none">
        <span class="sleigh-reindeer">🦌</span>
        <span class="sleigh-reindeer">🦌</span>
        <span class="sleigh-santa">🎅</span>
        <span class="sleigh-body">🛷</span>
    </div>

    <!-- Papá Noel asomándose y saludando -->
    <div aria-hidden="true" class="santa-peek">
        <span class="santa-bubble">¡Ho, ho, ho!</span>
        @include('partials.santa-figure')
    </div>

    <!-- Papá Noel junto al árbol -->
    <div aria-hidden="true" class="santa-by-tree">
        @include('partials.santa-figure')
    </div>

    <!-- Trineo que acompaña el scroll -->
    <div id="scroll-sleigh-track" aria-hidden="true">
        <span id="scroll-sleigh">🛷</span>
    </div>

    <!-- Adornos flotantes -->
    <div aria-hidden="true" class="hidden sm:block">
        @php
            $floatingOrnaments = [
                ['🎁', 6, 62, 26, 7.5, 0.0],
                ['🔔', 90, 38, 24, 9.0, 1.4],
                ['⭐', 12, 30, 20, 8.2, 2.6],
                ['🎄', 82, 74, 28, 10.5, 0.8],
                ['❄', 20, 84, 22, 7.0, 3.2],
            ];
        @endphp
        @foreach ($floatingOrnaments as [$oIcon, $oLeft, $oTop, $oSize, $oDuration, $oDelay])
            <span
                class="floating-ornament"
                style="
                    left: {{ $oLeft }}%;
                    top: {{ $oTop }}%;
                    font-size: {{ $oSize }}px;
                    animation-duration: {{ $oDuration }}s;
                    animation-delay: -{{ $oDelay }}s;
                "
            >{{ $oIcon }}</span>
        @endforeach
    </div>

    <!-- Banco de nieve inferior -->
    <div aria-hidden="true" class="snow-bank"></div>

    <!-- Adornos colgantes interactivos -->
    <div class="hidden sm:block pointer-events-none fixed inset-x-0 top-0 z-[12] h-40">
        @php
            $hangingBaubles = [
                [4, 74, 26, '#A82032'],
                [13, 96, 20, '#D4AF37'],
                [25, 62, 24, '#22C55E'],
                [76, 68, 22, '#D4AF37'],
                [88, 92, 26, '#A82032'],
                [96, 58, 18, '#E11D48'],
            ];
        @endphp
        @foreach ($hangingBaubles as $bi => [$bLeft, $bString, $bSize, $bColor])
            <div
                class="hanging-ornament"
                style="
                    left: {{ $bLeft }}%;
                    animation-delay: -{{ $bi * 0.7 }}s;
                    --string: {{ $bString }}px;
                "
            >
                <button
                    type="button"
                    class="hanging-bauble"
                    style="
                        --size: {{ $bSize }}px;
                        --bauble: {{ $bColor }};
                        --glow: {{ $bColor }}aa;
                        animation-delay: -{{ $bi * 0.5 }}s;
                    "
                    onclick="window.triggerChristmasMagic(event)"
                    aria-label="Adorno navideño {{ $bi + 1 }}"
                    title="¡Toca el adorno!"
                ></button>
            </div>
        @endforeach
    </div>

    <!-- Chimenea: resplandor cálido y brasas -->
    <div aria-hidden="true" class="fireplace-glow left"></div>
    <div aria-hidden="true" class="fireplace-glow right"></div>
    @for ($em = 0; $em < 14; $em++)
        @php
            $isRight = $em % 2 === 1;
            $emberLeft = $isRight ? 92 + ($em % 3) * 2.4 : 2 + ($em % 3) * 2.4;
        @endphp
        <span
            aria-hidden="true"
            class="ember"
            style="
                left: {{ $emberLeft }}%;
                animation-duration: {{ 2.8 + ($em % 5) * 0.7 }}s;
                animation-delay: -{{ ($em * 0.45) }}s;
                --ex: {{ ($em % 2 === 0 ? 1 : -1) * (6 + ($em % 4) * 5) }}px;
            "
        ></span>
    @endfor

    <!-- Capa extra de nieve para el modo tormenta -->
    <div id="storm-snow" aria-hidden="true" class="pointer-events-none fixed inset-0 z-40 overflow-hidden">
        @for ($sn = 0; $sn < 50; $sn++)
            <div
                class="storm-flake absolute text-white select-none"
                style="
                    left: {{ ($sn * 8.3 + ($sn % 5) * 2.1) % 100 }}%;
                    font-size: {{ 10 + ($sn % 5) * 3 }}px;
                    opacity: 0.85;
                    text-shadow: 0 0 10px rgba(255, 255, 255, 0.8);
                    animation-duration: {{ 2.4 + ($sn % 6) * 0.35 }}s;
                    animation-delay: -{{ ($sn * 0.27) }}s;
                "
            >{{ ['❄', '❅', '❆', '•', '✦'][$sn % 5] }}</div>
        @endfor
    </div>

    <!-- Regalo sorpresa con mensaje -->
    <button
        type="button"
        id="gift-launcher"
        class="gift-launcher"
        aria-label="Abrir regalo sorpresa"
        title="¡Ábreme!"
    >🎁</button>
    <div id="gift-message-card" class="gift-message-card" role="status" aria-live="polite">
        <p id="gift-message-text" class="text-sm text-white/90 leading-snug"></p>
    </div>

    <!-- Banner de fuegos artificiales -->
    <div id="firework-banner" class="firework-banner hidden">
        <p class="text-3xl sm:text-5xl font-extrabold text-gold-gradient drop-shadow-[0_4px_20px_rgba(0,0,0,0.8)]">🎉 ¡Feliz Navidad! 🎄</p>
        <p class="mt-2 text-sm sm:text-base text-white/90">Que la magia llegue a toda la familia</p>
    </div>

    <!-- Interactive Blinking Lights Overlay (prenden y apagan sobre el árbol) -->
    <div id="interactive-tree-wrapper" class="pointer-events-none fixed inset-0 z-0 flex justify-center">
        <div class="parallax-target relative w-full max-w-[460px] h-full">
            @php
                // [left%, top%, color, sizePx, delaySec]
                $treeLights = [
                    [51, 5, '#FFF7D6', 11, 0.0],
                    [49, 13, '#F3D36B', 8, 0.4],
                    [54, 15, '#FFF7D6', 8, 0.9],
                    [45, 22, '#F3D36B', 9, 0.2],
                    [56, 23, '#FFF7D6', 8, 1.1],
                    [41, 29, '#FFF7D6', 9, 0.6],
                    [50, 30, '#F3D36B', 9, 1.3],
                    [60, 31, '#FF8FA3', 8, 0.3],
                    [37, 38, '#F3D36B', 9, 0.8],
                    [47, 39, '#FFF7D6', 10, 1.5],
                    [58, 40, '#F3D36B', 9, 0.1],
                    [65, 42, '#FFF7D6', 8, 0.7],
                    [33, 47, '#FFF7D6', 9, 1.2],
                    [44, 49, '#F3D36B', 10, 0.5],
                    [54, 48, '#FFF7D6', 9, 1.4],
                    [67, 50, '#F3D36B', 9, 0.2],
                    [29, 57, '#F3D36B', 10, 0.9],
                    [40, 59, '#FFF7D6', 9, 0.3],
                    [52, 58, '#FF8FA3', 9, 1.1],
                    [63, 60, '#FFF7D6', 10, 0.6],
                    [73, 61, '#F3D36B', 9, 1.4],
                    [25, 68, '#FFF7D6', 10, 0.4],
                    [37, 69, '#F3D36B', 10, 1.0],
                    [49, 70, '#FFF7D6', 10, 0.2],
                    [61, 71, '#F3D36B', 10, 0.8],
                    [75, 72, '#FFF7D6', 9, 1.3],
                    [20, 78, '#F3D36B', 10, 0.5],
                    [8, 86, '#FFF7D6', 11, 0.7],
                ];
            @endphp
            @foreach ($treeLights as [$lx, $ly, $lColor, $lSize, $lDelay])
                <span
                    class="tree-blink-bulb pointer-events-auto"
                    style="
                        left: {{ $lx }}%;
                        top: {{ $ly }}%;
                        width: {{ $lSize }}px;
                        height: {{ $lSize }}px;
                        background-color: {{ $lColor }};
                        color: {{ $lColor }};
                        animation-delay: {{ $lDelay }}s;
                    "
                    onclick="window.sparkleAtPoint(event, '{{ $lColor }}')"
                    title="¡Destello navideño!"
                ></span>
            @endforeach
        </div>
    </div>

    <div class="relative z-10 text-center w-full max-w-4xl mx-auto space-y-4 sm:space-y-5">
        <h1 class="text-2xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight drop-shadow-[0_4px_20px_rgba(0,0,0,0.65)]">
            <span class="block text-white">Intercambio Navideño</span>
            <span class="block text-gold-gradient mt-0.5">2026</span>
        </h1>

        <!-- Primary Action Buttons -->
        <div class="pt-1 sm:pt-3 flex flex-col sm:flex-row items-center justify-center gap-2.5 sm:gap-3">
            <a
                href="{{ route('roulette') }}"
                class="w-full max-w-xs sm:max-w-none sm:w-auto px-6 sm:px-8 py-3.5 sm:py-4 rounded-2xl bg-gradient-to-r from-[#123D32] to-[#1A5C4A] border-2 border-[#D4AF37] text-white font-extrabold text-sm sm:text-base shadow-2xl shadow-[#123D32]/50 hover:scale-105 transition flex items-center justify-center gap-2.5 sm:gap-3"
                onclick="window.triggerChristmasMagic(event)"
            >
                <span class="text-xl sm:text-2xl">🎡</span>
                <span>SORTEAR LA CASA</span>
            </a>
            <a
                href="{{ route('participate') }}"
                class="w-full max-w-xs sm:max-w-none sm:w-auto px-6 sm:px-8 py-3.5 sm:py-4 rounded-2xl bg-gradient-to-r from-[#A82032] to-[#C92A3E] border-2 border-[#D4AF37] text-white font-extrabold text-sm sm:text-base shadow-2xl shadow-[#A82032]/40 hover:scale-105 transition flex items-center justify-center gap-2.5 sm:gap-3"
                onclick="window.triggerChristmasMagic(event)"
            >
                <span class="text-xl sm:text-2xl">🎁</span>
                <span>INGRESA TU DNI</span>
            </a>
        </div>
    </div>

    <!-- Live Horizontal Transparent Countdown Card -->
    <div
        class="countdown-card relative z-10 mt-6 sm:mt-12 w-full max-w-xl lg:max-w-3xl mx-auto rounded-2xl sm:rounded-3xl p-3.5 sm:p-6 shadow-2xl text-center"
        style="background: rgba(10, 20, 17, 0.28); backdrop-filter: blur(4px); border: 1px solid rgba(212, 175, 55, 0.45);"
    >
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 mb-3">
            <p class="text-[11px] sm:text-xs uppercase tracking-[0.16em] sm:tracking-[0.2em] text-[#F3D36B] font-bold drop-shadow">
                ⏳ {{ $upcomingEvent->name ?? 'Nochebuena Familiar' }}
            </p>
            <div class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2">
                <button
                    type="button"
                    id="tree-lights-mode-btn"
                    onclick="window.cycleTreeLightsMode(event)"
                    class="px-3 py-1 rounded-full border border-[#D4AF37]/50 text-[11px] font-bold text-[#F3D36B] hover:border-[#D4AF37] transition"
                    style="background: rgba(10, 20, 17, 0.45);"
                >
                    ✨ Luces: Clásico
                </button>
                <button
                    type="button"
                    id="snow-mode-btn"
                    onclick="window.toggleSnowStorm(event)"
                    class="px-3 py-1 rounded-full border border-[#D4AF37]/50 text-[11px] font-bold text-[#F3D36B] hover:border-[#D4AF37] transition"
                    style="background: rgba(10, 20, 17, 0.45);"
                    aria-pressed="false"
                >
                    ❄ Que nieve
                </button>
            </div>
        </div>

        <div id="landing-countdown" data-target="{{ $targetIso }}" class="countdown-horizontal mt-2 sm:mt-3">
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-days" class="countdown-num block font-extrabold text-[#F3D36B] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Días</span>
            </div>
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-hours" class="countdown-num block font-extrabold text-[#F3D36B] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Horas</span>
            </div>
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-minutes" class="countdown-num block font-extrabold text-[#F3D36B] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Min</span>
            </div>
            <div class="rounded-xl sm:rounded-2xl border border-[#D4AF37]/40 py-2.5 px-1.5 sm:p-4" style="background: rgba(10, 20, 17, 0.36);">
                <span id="cd-seconds" class="countdown-num block font-extrabold text-[#FF6B7F] drop-shadow">00</span>
                <span class="text-[9px] sm:text-[11px] uppercase tracking-wider text-white/85">Seg</span>
            </div>
        </div>
    </div>
</section>

<!-- Chimenea navideña con humo y regalos -->
<div aria-hidden="true" class="relative z-10 -mt-2 mb-1 flex justify-center px-4">
    <div class="chimney-scene">
        <svg viewBox="0 0 180 200" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <!-- Humo -->
            <g class="chimney-smoke">
                <circle class="smoke-1" cx="84" cy="50" r="9" fill="#E8EDEA"/>
                <circle class="smoke-2" cx="96" cy="36" r="12" fill="#E8EDEA"/>
                <circle class="smoke-3" cx="80" cy="20" r="8" fill="#E8EDEA"/>
            </g>

            <!-- Regalos -->
            <g class="chimney-gift gift-one">
                <rect x="8" y="158" width="40" height="34" rx="3" fill="#A82032"/>
                <rect x="8" y="163" width="40" height="7" fill="#D4AF37"/>
                <rect x="24" y="158" width="7" height="34" fill="#D4AF37"/>
                <path d="M27 158c-9-11-18-2 1 0 17-2 8-11-1 0Z" fill="#F3D36B"/>
            </g>
            <g class="chimney-gift gift-two">
                <rect x="132" y="151" width="36" height="41" rx="3" fill="#1A5C4A"/>
                <rect x="132" y="157" width="36" height="7" fill="#F3D36B"/>
                <rect x="146" y="151" width="7" height="41" fill="#F3D36B"/>
                <path d="M149 151c-9-11-18-2 1 0 17-2 8-11-1 0Z" fill="#F3D36B"/>
            </g>

            <!-- Cuerpo de la chimenea -->
            <rect x="52" y="72" width="76" height="118" rx="4" fill="#7A2E22"/>
            <rect x="45" y="58" width="90" height="18" rx="4" fill="#8F3A2B"/>
            <rect x="45" y="52" width="90" height="9" rx="4" fill="#B25A47"/>
            <g fill="#63231A" opacity="0.65">
                <rect x="60" y="86" width="24" height="8" rx="2"/>
                <rect x="96" y="86" width="22" height="8" rx="2"/>
                <rect x="60" y="102" width="18" height="8" rx="2"/>
                <rect x="86" y="102" width="32" height="8" rx="2"/>
                <rect x="58" y="118" width="30" height="8" rx="2"/>
                <rect x="96" y="118" width="22" height="8" rx="2"/>
            </g>

            <!-- Hogar y fuego -->
            <path d="M67 190v-38c0-13 10-23 23-23s23 10 23 23v38H67Z" fill="#160F0C"/>
            <g class="chimney-flames">
                <path d="M90 190c-10 0-17-8-17-18 0-11 8-15 10-24 2 8 5 8 8 14 3-5 2-10 2-10 7 7 14 13 14 22 0 9-7 16-17 16Z" fill="#FF8A2E"/>
                <path d="M90 190c-5 0-9-5-9-11 0-6 4-9 6-14 1 5 3 5 5 8 1-2 1-5 1-5 4 4 7 7 7 12 0 6-4 10-10 10Z" fill="#FFD166"/>
            </g>
            <ellipse cx="90" cy="190" rx="55" ry="6" fill="#3A1B14" opacity="0.6"/>
        </svg>
    </div>
</div>

<script>
    (function () {
        const container = document.getElementById('landing-countdown');
        if (container) {
            const targetTime = new Date(container.dataset.target).getTime();
            let celebrated = false;

            function updateTimer() {
                const now = Date.now();
                const diff = Math.max(0, targetTime - now);
                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
                const minutes = Math.floor((diff / (1000 * 60)) % 60);
                const seconds = Math.floor((diff / 1000) % 60);

                document.getElementById('cd-days').textContent = String(days).padStart(2, '0');
                document.getElementById('cd-hours').textContent = String(hours).padStart(2, '0');
                document.getElementById('cd-minutes').textContent = String(minutes).padStart(2, '0');
                document.getElementById('cd-seconds').textContent = String(seconds).padStart(2, '0');

                if (diff === 0 && !celebrated) {
                    celebrated = true;
                    setTimeout(() => {
                        if (typeof window.celebrateChristmas === 'function') {
                            window.celebrateChristmas();
                        }
                    }, 300);
                }
            }

            updateTimer();
            setInterval(updateTimer, 1000);
        }

        const lightModes = [
            { key: 'classic', label: '✨ Luces: Clásico', className: '' },
            { key: 'party', label: '🎉 Luces: Fiesta', className: 'tree-mode-party' },
            { key: 'calm', label: '🕯️ Luces: Nochebuena', className: 'tree-mode-calm' },
        ];
        let currentModeIndex = 0;

        window.sparkleAtPoint = function (event, color) {
            const x = event?.clientX ?? (window.innerWidth / 2);
            const y = event?.clientY ?? (window.innerHeight / 3);
            const symbols = ['✦', '❄', '✨', '★'];

            for (let i = 0; i < 8; i++) {
                const el = document.createElement('span');
                el.className = 'christmas-sparkle';
                el.textContent = symbols[i % symbols.length];
                el.style.left = `${x}px`;
                el.style.top = `${y}px`;
                el.style.color = color || '#F3D36B';
                el.style.fontSize = `${12 + (i % 3) * 4}px`;
                const angle = (Math.PI * 2 * i) / 8;
                const dist = 28 + Math.random() * 34;
                el.style.setProperty('--tx', `${Math.round(Math.cos(angle) * dist)}px`);
                el.style.setProperty('--ty', `${Math.round(Math.sin(angle) * dist)}px`);
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 950);
            }
        };

        window.triggerChristmasMagic = function (event) {
            const colors = ['#F3D36B', '#E11D48', '#34D399', '#FFFFFF'];
            colors.forEach((c, idx) => {
                setTimeout(() => window.sparkleAtPoint(event, c), idx * 70);
            });
        };

        window.cycleTreeLightsMode = function (event) {
            const wrapper = document.getElementById('interactive-tree-wrapper');
            const btn = document.getElementById('tree-lights-mode-btn');
            currentModeIndex = (currentModeIndex + 1) % lightModes.length;
            const mode = lightModes[currentModeIndex];

            if (wrapper) {
                wrapper.classList.remove('tree-mode-party', 'tree-mode-calm');
                if (mode.className) {
                    wrapper.classList.add(mode.className);
                }
            }
            if (btn) {
                btn.textContent = mode.label;
            }
            window.triggerChristmasMagic(event);
        };

        // Estela de copos al mover el cursor (solo dispositivos con ratón)
        if (window.matchMedia('(pointer: fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            let lastTrail = 0;
            document.addEventListener('mousemove', (event) => {
                const now = Date.now();
                if (now - lastTrail < 75) {
                    return;
                }
                lastTrail = now;

                const el = document.createElement('span');
                el.className = 'cursor-snow';
                el.textContent = Math.random() > 0.5 ? '❄' : '✦';
                el.style.left = `${event.clientX}px`;
                el.style.top = `${event.clientY}px`;
                el.style.fontSize = `${9 + Math.random() * 7}px`;
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 900);
            }, { passive: true });
        }

        // Destello de bienvenida al cargar la página
        window.addEventListener('load', () => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            setTimeout(() => {
                window.triggerChristmasMagic({
                    clientX: window.innerWidth / 2,
                    clientY: window.innerHeight * 0.28,
                });
            }, 700);
        });

        // Destellos automáticos sobre luces aleatorias del árbol
        setInterval(() => {
            if (document.hidden || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            const bulbs = document.querySelectorAll('.tree-blink-bulb');
            if (!bulbs.length) {
                return;
            }
            const bulb = bulbs[Math.floor(Math.random() * bulbs.length)];
            const rect = bulb.getBoundingClientRect();
            window.sparkleAtPoint(
                { clientX: rect.left + rect.width / 2, clientY: rect.top + rect.height / 2 },
                '#F3D36B'
            );
        }, 9000);

        // Modo tormenta de nieve
        window.toggleSnowStorm = function (event) {
            const active = !document.body.classList.contains('snow-storm');
            document.body.classList.toggle('snow-storm', active);

            const btn = document.getElementById('snow-mode-btn');
            if (btn) {
                btn.textContent = active ? '🌤️ Calmar nieve' : '❄ Que nieve';
                btn.setAttribute('aria-pressed', String(active));
            }
            if (active) {
                window.triggerChristmasMagic(event);
            }
        };

        // Salpicadura de bola de nieve al hacer clic en el fondo
        window.snowSplashAt = function (x, y) {
            for (let i = 0; i < 10; i++) {
                const dot = document.createElement('span');
                dot.className = 'snow-splash-dot';
                dot.style.left = `${x}px`;
                dot.style.top = `${y}px`;
                const angle = (Math.PI * 2 * i) / 10 + Math.random() * 0.4;
                const dist = 18 + Math.random() * 40;
                dot.style.setProperty('--sx', `${Math.round(Math.cos(angle) * dist)}px`);
                dot.style.setProperty('--sy', `${Math.round(Math.sin(angle) * dist)}px`);
                document.body.appendChild(dot);
                setTimeout(() => dot.remove(), 820);
            }
        };

        document.addEventListener('click', (event) => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            if (event.target.closest('a, button, input, textarea, select, label, .tree-blink-bulb')) {
                return;
            }
            window.snowSplashAt(event.clientX, event.clientY);
        }, { passive: true });

        // Parallax suave del árbol y sus luces
        const parallaxImage = document.getElementById('tree-parallax-image');
        const parallaxLights = document.querySelector('#interactive-tree-wrapper .parallax-target');
        if (
            parallaxImage &&
            parallaxLights &&
            window.matchMedia('(pointer: fine)').matches &&
            !window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            let frame = null;
            let offsetX = 0;
            let offsetY = 0;

            const applyParallax = () => {
                frame = null;
                const transform = `translate3d(${offsetX}px, ${offsetY}px, 0)`;
                parallaxImage.style.transform = transform;
                parallaxLights.style.transform = transform;
            };

            window.addEventListener('pointermove', (event) => {
                offsetX = (event.clientX / window.innerWidth - 0.5) * -22;
                offsetY = (event.clientY / window.innerHeight - 0.5) * -14;
                if (!frame) {
                    frame = requestAnimationFrame(applyParallax);
                }
            }, { passive: true });

            window.addEventListener('pointerleave', () => {
                offsetX = 0;
                offsetY = 0;
                applyParallax();
            });
        }

        // Regalo sorpresa con mensaje navideño
        const giftMessages = [
            'Que la magia de la Navidad llene de alegría tu hogar. 🎄',
            'El mejor regalo es compartir en familia. ❤️',
            'Que nunca te falte un deseo por cumplir. ⭐',
            '¡Ho, ho, ho! Papá Noel ya tiene tu nombre en su lista. 🎅',
            'Que esta Navidad esté llena de abrazos y buenos momentos. ✨',
            'Un año más juntos, un recuerdo más para el corazón. 🎁',
        ];
        const giftLauncher = document.getElementById('gift-launcher');
        const giftCard = document.getElementById('gift-message-card');
        const giftText = document.getElementById('gift-message-text');
        let giftTimer = null;

        if (giftLauncher && giftCard && giftText) {
            giftLauncher.addEventListener('click', (event) => {
                giftText.textContent = giftMessages[Math.floor(Math.random() * giftMessages.length)];
                giftCard.classList.add('is-open');
                window.triggerChristmasMagic(event);

                clearTimeout(giftTimer);
                giftTimer = setTimeout(() => giftCard.classList.remove('is-open'), 6500);
            });
        }

        // Trineo que desciende acompañando el scroll
        const scrollSleighTrack = document.getElementById('scroll-sleigh-track');
        const scrollSleigh = document.getElementById('scroll-sleigh');
        if (
            scrollSleighTrack &&
            scrollSleigh &&
            !window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            const updateScrollSleigh = () => {
                const maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
                const progress = maxScroll > 0 ? Math.min(1, Math.max(0, window.scrollY / maxScroll)) : 0;
                const travel = Math.max(0, scrollSleighTrack.clientHeight - scrollSleigh.offsetHeight);
                scrollSleigh.style.transform = `translate3d(0, ${Math.round(progress * travel)}px, 0)`;
            };

            window.addEventListener('scroll', updateScrollSleigh, { passive: true });
            window.addEventListener('resize', updateScrollSleigh);
            window.addEventListener('load', updateScrollSleigh);
            updateScrollSleigh();
        }

        // Fuegos artificiales cuando el contador llega a cero
        window.celebrateChristmas = function () {
            const banner = document.getElementById('firework-banner');
            if (banner) {
                banner.classList.remove('hidden');
                banner.style.animation = 'none';
                void banner.offsetWidth;
                banner.style.animation = 'firework-text 5s ease-in-out forwards';
                setTimeout(() => banner.classList.add('hidden'), 5200);
            }

            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            const colors = ['#F3D36B', '#E11D48', '#34D399', '#38BDF8', '#F472B6', '#FFFFFF'];
            for (let i = 0; i < 12; i++) {
                setTimeout(() => {
                    window.sparkleAtPoint({
                        clientX: window.innerWidth * (0.15 + Math.random() * 0.7),
                        clientY: window.innerHeight * (0.15 + Math.random() * 0.45),
                    }, colors[i % colors.length]);
                }, i * 420);
            }
        };
    })();
</script>
@endsection
