@extends('layouts.master')

@section('pageTitle', 'AI Assistant')

@section('headerBlock')
<style>
    :root {
            /* ===== Theme: change these to recolor the whole page ===== */
            --ai-primary: #6366f1;          /* indigo */
            --ai-primary-dark: #4f46e5;
            --ai-accent: #8b5cf6;           /* violet (gradient end) */
            --ai-accent-2: #a855f7;         /* purple (header gradient end) */
            --ai-primary-soft: #eef2ff;
            --ai-primary-border: #c7d2fe;
            --ai-shadow: 99, 102, 241;      /* RGB of primary, used in shadows */
            --ai-gradient: linear-gradient(135deg, var(--ai-primary), var(--ai-accent));

            --ai-bg: #f8fafc;
            --ai-card: #ffffff;
            --ai-border: #e2e8f0;
            --ai-text: #1e293b;
            --ai-muted: #64748b;
        }
    /* Shell: sidebar + chat */
    .ai-shell {
        position: relative; display: flex; max-width: 1180px; margin: 0px auto; height: calc(100vh - 40px);
        border-radius: 16px; overflow: hidden; background: var(--ai-card);
        box-shadow: 0 6px 24px rgba(20, 30, 60, .12); border: 1px solid var(--ai-border);
    }
    .ai-wrap { flex: 1; min-width: 0; display: flex; flex-direction: column; }

    /* Sidebar (history) */
    .ai-side {
        width: 280px; flex: 0 0 280px; display: flex; flex-direction: column;
        background: #fff; border-right: 1px solid var(--ai-border); transition: transform .25s ease; z-index: 5;
    }
    .ai-side-top { padding: 14px; border-bottom: 1px solid var(--ai-border); }
    .ai-side-title {
        display: flex; align-items: center; justify-content: space-between;
        font-weight: 600; color: var(--ai-text); margin-bottom: 12px; font-size: 15px;
    }
    .ai-side-title span { display: flex; align-items: center; gap: 8px; }
    .ai-side-title span i { color: var(--ai-primary); }
    .ai-clear {
        background: transparent; border: 0; color: var(--ai-muted); cursor: pointer; font-size: 13px; padding: 4px 6px; border-radius: 10px;
    }
    .ai-clear:hover { color: #d33; background: #fff0f0; }
    .ai-new {
        width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px;
        background: var(--ai-gradient); color: #fff; border: 0;
        border-radius: 24px; padding: 10px; cursor: pointer; font-size: 14px;
        box-shadow: 0 3px 10px rgba(var(--ai-shadow), .28); transition: transform .15s;
    }
    .ai-new:hover { transform: translateY(-1px); }
    .ai-new i { transition: transform .25s; }
    .ai-new:hover i { transform: rotate(90deg); }

    .ai-hist { flex: 1; overflow-y: auto; padding: 8px 10px 14px; }
    .ai-hist::-webkit-scrollbar { width: 6px; }
    .ai-hist::-webkit-scrollbar-thumb { background: #d9dce6; border-radius: 6px; }
    .ai-hist-group {
        font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; color: var(--ai-muted);
        padding: 12px 8px 6px;
    }
    .ai-hist-item {
        display: flex; align-items: center; gap: 4px; border-radius: 10px; margin: 2px 0; transition: background .15s;
        animation: aiSlideIn .3s ease both;
    }
    @keyframes aiSlideIn { from { opacity: 0; transform: translateX(-10px); } to { opacity: 1; transform: none; } }
    .ai-hist-item:hover { background: #f5f6fa; }
    .ai-hist-item.active { background: var(--ai-primary-soft); }
    .ai-hist-open {
        flex: 1; min-width: 0; display: flex; align-items: center; gap: 10px; text-align: left;
        background: transparent; border: 0; cursor: pointer; padding: 9px 10px; color: var(--ai-text); font-size: 14px;
    }
    .ai-hist-open i { color: var(--ai-muted); font-size: 13px; flex: 0 0 auto; }
    .ai-hist-item.active .ai-hist-open i { color: var(--ai-primary); }
    .ai-hist-open .t { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ai-hist-del {
        background: transparent; border: 0; color: var(--ai-muted); cursor: pointer;
        padding: 8px 10px; border-radius: 8px; opacity: 0; transition: opacity .15s;
    }
    .ai-hist-item:hover .ai-hist-del, .ai-hist-item.active .ai-hist-del { opacity: 1; }
    .ai-hist-del:hover { color: #d33; background: #fff0f0; }
    .ai-hist-empty { text-align: center; color: var(--ai-muted); font-size: 13px; padding: 36px 14px; }
    .ai-hist-empty i { display: block; font-size: 26px; margin-bottom: 10px; opacity: .5; }

    /* Header */
    .ai-head {
        display: flex; justify-content: space-between; align-items: center; gap: 10px;
        background: linear-gradient(135deg, var(--ai-primary), var(--ai-accent-2));
        color: #fff; padding: 14px 18px;
    }
    .ai-title { display: flex; align-items: center; gap: 12px; }

    /* Animated robot logo */
    .ai-title .ai-logo {
        position: relative; width: 42px; height: 42px; border-radius: 50%;
        background: rgba(255, 255, 255, .22); display: flex; align-items: center; justify-content: center;
        font-size: 20px; animation: aiFloat 3.2s ease-in-out infinite;
    }
    .ai-title .ai-logo::before,
    .ai-title .ai-logo::after {
        content: ''; position: absolute; inset: 0; border-radius: 50%;
        border: 2px solid rgba(255, 255, 255, .55); opacity: 0;
        animation: aiRing 2.6s ease-out infinite;
    }
    .ai-title .ai-logo::after { animation-delay: 1.3s; }
    .ai-title .ai-logo i { display: inline-block; transform-origin: 50% 80%; animation: aiWiggle 6s ease-in-out infinite; }

    @keyframes aiFloat  { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
    @keyframes aiRing   { 0% { transform: scale(1); opacity: .7; } 100% { transform: scale(1.7); opacity: 0; } }
    @keyframes aiWiggle {
        0%, 70%, 100% { transform: rotate(0); }
        74% { transform: rotate(-14deg); } 78% { transform: rotate(12deg); }
        82% { transform: rotate(-9deg); }  86% { transform: rotate(6deg); }  90% { transform: rotate(0); }
    }

    /* While the AI is thinking: faster, more excited */
    .ai-shell.busy .ai-logo { animation: aiFloat .8s ease-in-out infinite; background: rgba(255, 255, 255, .32); }
    .ai-shell.busy .ai-logo::before,
    .ai-shell.busy .ai-logo::after { animation-duration: 1.1s; }
    .ai-shell.busy .ai-logo::after { animation-delay: .55s; }
    .ai-shell.busy .ai-logo i { animation: aiThink .9s ease-in-out infinite; }
    @keyframes aiThink { 0%, 100% { transform: rotate(-8deg) scale(1); } 50% { transform: rotate(8deg) scale(1.12); } }

    .ai-title h2 { margin: 0; font-size: 18px; font-weight: 600; line-height: 1.2; }
    .ai-title small { display: flex; align-items: center; gap: 6px; opacity: .9; font-size: 12px; }
    .ai-title small::before {
        content: ''; width: 8px; height: 8px; border-radius: 50%; background: #5dff9a;
        box-shadow: 0 0 0 3px rgba(93, 255, 154, .3); animation: aiOnline 2s ease-in-out infinite;
    }
    @keyframes aiOnline {
        0%, 100% { box-shadow: 0 0 0 3px rgba(93, 255, 154, .35); }
        50% { box-shadow: 0 0 0 6px rgba(93, 255, 154, 0); }
    }

    .ai-head button {
        background: rgba(255, 255, 255, .2); border: 1px solid rgba(255, 255, 255, .45);
        color: #fff; border-radius: 999px; padding: 7px 14px; cursor: pointer;
        display: inline-flex; align-items: center; gap: 7px; font-size: 14px; transition: background .2s;
    }
    .ai-head button:hover { background: rgba(255, 255, 255, .35); }
    .ai-head #aiReset i { transition: transform .5s; }
    .ai-head #aiReset:hover i { transform: rotate(360deg); }
    .ai-head-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .ai-toggle { display: none !important; }

    .ai-viewing {
        display: none; align-items: center; gap: 8px; padding: 8px 18px; font-size: 13px;
        background: #fff8e6; color: #8a6200; border-bottom: 1px solid #f3e3b3;
    }

    /* Chat log */
    .ai-log {
        flex: 1; overflow-y: auto; padding: 18px; background: var(--ai-bg); scroll-behavior: smooth;
    }
    .ai-log::-webkit-scrollbar { width: 8px; }
    .ai-log::-webkit-scrollbar-thumb { background: #d3d6e0; border-radius: 8px; }

    .ai-row { display: flex; align-items: flex-end; gap: 10px; margin: 12px 0; animation: aiIn .3s ease; }
    .ai-row.user { flex-direction: row-reverse; animation-name: aiInRight; }
    @keyframes aiIn      { from { opacity: 0; transform: translate(-12px, 6px); } to { opacity: 1; transform: none; } }
    @keyframes aiInRight { from { opacity: 0; transform: translate(12px, 6px); }  to { opacity: 1; transform: none; } }

    .ai-avatar {
        flex: 0 0 34px; width: 34px; height: 34px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; font-size: 15px;
    }
    .ai-row.bot .ai-avatar { background: var(--ai-primary-soft); color: var(--ai-primary); border: 1px solid var(--ai-primary-border); }
    .ai-row.user .ai-avatar { background: var(--ai-primary); color: #fff; }

    .ai-msg {
        max-width: 78%; padding: 11px 15px; border-radius: 16px; line-height: 1.6;
        white-space: pre-wrap; word-wrap: break-word; font-size: 15px;
        box-shadow: 0 1px 3px rgba(20, 30, 60, .08);
    }
    .ai-msg.user {
        background: var(--ai-gradient); color: #fff;
        border-bottom-right-radius: 4px;
    }
    .ai-msg.bot {
        background: var(--ai-card); color: var(--ai-text);
        border: 1px solid var(--ai-border); border-bottom-left-radius: 4px;
    }
    .ai-msg.err { background: #fff0f0; border-color: #f3b3b3; color: #a12a2a; animation: aiShake .4s ease; }
    @keyframes aiShake { 0%, 100% { transform: translateX(0); } 25% { transform: translateX(-5px); } 75% { transform: translateX(5px); } }
    .ai-msg ul { margin: 6px 0 0 18px; padding: 0; white-space: normal; }
    .ai-msg li { margin: 3px 0; }
    .ai-msg.bot strong { color: var(--ai-primary-dark); }

    /* Typing indicator */
    .ai-typing { display: inline-flex; align-items: center; gap: 4px; color: var(--ai-muted); }
    .ai-typing i { width: 7px; height: 7px; border-radius: 50%; background: var(--ai-primary); opacity: .35; animation: aiDot 1.2s infinite; }
    .ai-typing i:nth-child(2) { animation-delay: .2s; }
    .ai-typing i:nth-child(3) { animation-delay: .4s; }
    .ai-typing span { margin-left: 8px; font-size: 13px; }
    @keyframes aiDot { 0%, 80%, 100% { opacity: .25; transform: scale(.8); } 40% { opacity: 1; transform: scale(1.15); } }

    /* Suggestion chips */
    .ai-chips {
        display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; padding: 12px 18px;
        background: var(--ai-card); border-top: 1px solid var(--ai-border);
    }
    .ai-chips button {
        min-width: 0; justify-content: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        background: var(--ai-card); border: 1px solid var(--ai-primary-border); color: var(--ai-primary-dark);
        border-radius: 999px; padding: 7px 13px; cursor: pointer; font-size: 13.5px;
        display: inline-flex; align-items: center; gap: 7px; transition: all .18s;
        animation: aiChipIn .4s ease both;
    }
    .ai-chips button:nth-child(2) { animation-delay: .06s; }
    .ai-chips button:nth-child(3) { animation-delay: .12s; }
    .ai-chips button:nth-child(4) { animation-delay: .18s; }
    .ai-chips button:nth-child(5) { animation-delay: .24s; }
    .ai-chips button:nth-child(6) { animation-delay: .30s; }
    .ai-chips button:nth-child(7) { animation-delay: .36s; }
    .ai-chips button:nth-child(8) { animation-delay: .42s; }
    @keyframes aiChipIn { from { opacity: 0; transform: translateY(10px) scale(.95); } to { opacity: 1; transform: none; } }
    .ai-chips button i { color: var(--ai-primary); font-size: 13px; transition: transform .2s; }
    .ai-chips button:hover {
        background: var(--ai-primary); color: #fff; border-color: var(--ai-primary);
        transform: translateY(-1px); box-shadow: 0 3px 8px rgba(var(--ai-shadow), .3);
    }
    .ai-chips button:hover i { color: #fff; transform: scale(1.25) rotate(-8deg); }

    /* Input form */
    .ai-form {
        display: flex; gap: 10px; padding: 14px 18px;
        background: var(--ai-card); border-top: 1px solid var(--ai-border);
    }
    .ai-input-box { position: relative; flex: 1; }
    .ai-input-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--ai-muted); transition: color .2s; }
    .ai-input-box:focus-within i { color: var(--ai-primary); }
    .ai-form input {
        width: 100%; padding: 13px 16px 13px 42px; border: 1px solid #d9dce6; border-radius: 999px;
        font-size: 15px; outline: none; background: #fafbfd; transition: all .2s;
    }
    .ai-form input:focus { border-color: var(--ai-primary); background: #fff; box-shadow: 0 0 0 3px rgba(var(--ai-shadow), .15); }
    .ai-form button {
        padding: 0 22px; border: 0; border-radius: 999px; cursor: pointer;
        background: var(--ai-gradient); color: #fff; font-size: 15px;
        display: inline-flex; align-items: center; gap: 8px; transition: all .2s;
        box-shadow: 0 3px 10px rgba(var(--ai-shadow), .3);
    }
    .ai-form button i { transition: transform .25s; }
    .ai-form button:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 5px 14px rgba(var(--ai-shadow), .4); }
    .ai-form button:hover:not(:disabled) i { transform: translate(3px, -3px) rotate(8deg); }
    .ai-form button:disabled { opacity: .55; cursor: wait; }

    /* Footer note */
    .ai-note {
        display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--ai-muted);
        padding: 10px 18px; background: #fbfbfd; border-top: 1px solid var(--ai-border);
    }
    .ai-note i { color: var(--ai-primary); }

    .ai-backdrop { display: none; }

    @media (max-width: 800px) {
        .ai-shell { margin: 8px; height: calc(100vh - 16px); }
        .ai-side { position: absolute; top: 0; bottom: 0; left: 0; transform: translateX(-100%); box-shadow: 4px 0 20px rgba(0,0,0,.15); }
        .ai-shell.open .ai-side { transform: none; }
        .ai-shell.open .ai-backdrop { display: block; position: absolute; inset: 0; background: rgba(0,0,0,.35); z-index: 4; }
        .ai-toggle { display: inline-flex !important; }
        .ai-msg { max-width: 88%; }
        .ai-chips { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ai-form button span, .ai-head #aiReset span { display: none; }
    }

    /* Respect users who prefer less motion */
    @media (prefers-reduced-motion: reduce) {
        .ai-shell *, .ai-shell *::before, .ai-shell *::after { animation: none !important; transition: none !important; }
    }
</style>
@endsection

@section('content')
<div class="ai-shell" id="aiShell">

    {{-- Left: history --}}
    <aside class="ai-side">
        <div class="ai-side-top">
            <div class="ai-side-title">
                <span><i class="fas fa-clock-rotate-left"></i>ប្រវត្តិសន្ទនា</span>
                <button type="button" class="ai-clear" id="aiClearAll" title="លុបទាំងអស់"><i class="fas fa-trash-can"></i></button>
            </div>
            <button type="button" class="ai-new" id="aiNew"><i class="fas fa-plus"></i>សន្ទនាថ្មី</button>
        </div>
        <div class="ai-hist" id="aiHist"></div>
    </aside>
    <div class="ai-backdrop" id="aiBackdrop"></div>

    {{-- Right: chat --}}
    <div class="ai-wrap">
        <div class="ai-head">
            <div class="ai-head-left">
                <button type="button" class="ai-toggle" id="aiToggle" title="ប្រវត្តិ"><i class="fas fa-bars"></i></button>
                <div class="ai-title">
                    <div class="ai-logo"><i class="fas fa-robot"></i></div>
                    <div>
                        <h2>AI Assistant</h2>
                        <small>POS Data Analyst</small>
                    </div>
                </div>
            </div>
            <button type="button" id="aiReset" title="សន្ទនាថ្មី"><i class="fas fa-rotate-right"></i><span>សន្ទនាថ្មី</span></button>
        </div>

        <div class="ai-viewing" id="aiViewing"><i class="fas fa-eye"></i>កំពុងមើលសន្ទនាចាស់ — វាយសំណួរថ្មីដើម្បីចាប់ផ្តើមសន្ទនាថ្មី។</div>

        <div class="ai-log" id="aiLog"></div>

        <div class="ai-chips" id="aiChips">
            <button type="button" data-q="ថ្ងៃនេះលក់បានប៉ុន្មាន?" title="ថ្ងៃនេះលក់បានប៉ុន្មាន?"><i class="fas fa-sun"></i>លក់ថ្ងៃនេះ</button>
            <button type="button" data-q="ម្សិលមិញលក់បានប៉ុន្មាន?" title="ម្សិលមិញលក់បានប៉ុន្មាន?"><i class="fas fa-calendar-day"></i>លក់ម្សិលមិញ</button>
            <button type="button" data-q="មឺនុយអ្វីលក់ដាច់ជាងគេក្នុងខែនេះ?" title="មឺនុយអ្វីលក់ដាច់ជាងគេក្នុងខែនេះ?"><i class="fas fa-trophy"></i>មឺនុយលក់ដាច់</button>
            <button type="button" data-q="សប្តាហ៍នេះធៀបនឹងសប្តាហ៍មុនយ៉ាងម៉េច?" title="សប្តាហ៍នេះធៀបនឹងសប្តាហ៍មុនយ៉ាងម៉េច?"><i class="fas fa-chart-line"></i>ធៀបសប្តាហ៍</button>
            <button type="button" data-q="ម៉ោងប៉ុន្មានលក់ដាច់ជាងគេ?" title="ម៉ោងប៉ុន្មានលក់ដាច់ជាងគេ?"><i class="fas fa-clock"></i>ម៉ោងលក់ដាច់</button>
            <button type="button" data-q="មានអ្វីជិតអស់ស្តុកទេ?" title="មានអ្វីជិតអស់ស្តុកទេ?"><i class="fas fa-boxes-stacked"></i>ជិតអស់ស្តុក</button>
            <button type="button" data-q="KHQR ឬ Cash ច្រើនជាងក្នុងខែនេះ?" title="KHQR ឬ Cash ច្រើនជាងក្នុងខែនេះ?"><i class="fas fa-qrcode"></i>KHQR / Cash</button>
            <button type="button" data-q="មឺនុយអ្វីលក់មិនសូវដាច់ក្នុងខែនេះ?" title="មឺនុយអ្វីលក់មិនសូវដាច់ក្នុងខែនេះ?"><i class="fas fa-arrow-trend-down"></i>មឺនុយលក់យឺត</button>
        </div>

        <form class="ai-form" id="aiForm" autocomplete="off">
            <div class="ai-input-box">
                <i class="fas fa-comment-dots"></i>
                <input type="text" id="aiInput" maxlength="500" placeholder="វាយសំណួរ..." required>
            </div>
            <button type="submit" id="aiSend"><i class="fas fa-paper-plane"></i><span>ផ្ញើ</span></button>
        </form>
        <div class="ai-note"><i class="fas fa-shield-halved"></i>AI ឆ្លើយពីទិន្នន័យពិតរបស់ POS ប៉ុណ្ណោះ (អានតែប៉ុណ្ណោះ)។ សូមផ្ទៀងផ្ទាត់លេខសំខាន់ៗជាមួយរបាយការណ៍។</div>
    </div>
</div>

<script>
(function () {
    const shell = document.getElementById('aiShell');
    const log = document.getElementById('aiLog');
    const form = document.getElementById('aiForm');
    const input = document.getElementById('aiInput');
    const send = document.getElementById('aiSend');
    const histEl = document.getElementById('aiHist');
    const viewingEl = document.getElementById('aiViewing');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());

    const WELCOME = 'សួស្តី! ខ្ញុំអាចជួយវិភាគការលក់ និងស្តុករបស់ហាង។ សាកសួរបានតាមខាងក្រោម ឬវាយសំណួរខ្លួនឯង។';
    const KEY = 'ai_history_v1';
    const MAX_CONVS = 50;

    // ---------- History storage (this browser only) ----------
    function load() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } }
    function persist() { try { localStorage.setItem(KEY, JSON.stringify(hist.slice(0, MAX_CONVS))); } catch (e) {} }

    let hist = load();
    let cur = null;        // current conversation object
    let viewing = false;   // true while looking at an old conversation

    function newConv() {
        cur = { id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6), title: '', ts: Date.now(), msgs: [] };
        viewing = false;
        viewingEl.style.display = 'none';
    }

    function record(role, text) {
        if (!cur.msgs.length) cur.title = text.replace(/\s+/g, ' ').slice(0, 60);
        cur.msgs.push({ role, text });
        cur.ts = Date.now();
        if (!hist.includes(cur)) hist.unshift(cur);
        hist.sort((a, b) => b.ts - a.ts);
        persist();
        renderHist();
    }

    function dayLabel(ts) {
        const d = new Date(ts), t = new Date();
        const start = x => new Date(x.getFullYear(), x.getMonth(), x.getDate()).getTime();
        const diff = Math.round((start(t) - start(d)) / 86400000);
        if (diff <= 0) return 'ថ្ងៃនេះ';
        if (diff === 1) return 'ម្សិលមិញ';
        if (diff < 7) return '7 ថ្ងៃចុងក្រោយ';
        return 'ចាស់ជាងនេះ';
    }

    function renderHist() {
        histEl.innerHTML = '';
        if (!hist.length) {
            histEl.innerHTML = '<div class="ai-hist-empty"><i class="fas fa-comments"></i>មិនទាន់មានប្រវត្តិសន្ទនា</div>';
            return;
        }
        let lastGroup = '';
        hist.forEach(c => {
            const g = dayLabel(c.ts);
            if (g !== lastGroup) {
                const h = document.createElement('div');
                h.className = 'ai-hist-group'; h.textContent = g;
                histEl.appendChild(h);
                lastGroup = g;
            }
            const item = document.createElement('div');
            item.className = 'ai-hist-item' + (cur && c.id === cur.id ? ' active' : '');

            const open = document.createElement('button');
            open.type = 'button'; open.className = 'ai-hist-open'; open.title = c.title;
            open.innerHTML = '<i class="fas fa-message"></i><span class="t"></span>';
            open.querySelector('.t').textContent = c.title || '…';
            open.addEventListener('click', () => openConv(c.id));

            const del = document.createElement('button');
            del.type = 'button'; del.className = 'ai-hist-del'; del.title = 'លុប';
            del.innerHTML = '<i class="fas fa-xmark"></i>';
            del.addEventListener('click', e => { e.stopPropagation(); removeConv(c.id); });

            item.appendChild(open); item.appendChild(del);
            histEl.appendChild(item);
        });
    }

    // ---------- Chat rendering ----------
    // Safe mini-renderer: escape everything first, then allow **bold** and "- " bullets.
    function render(text) {
        const esc = s => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const bold = s => s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        let html = '', inList = false;
        for (const raw of text.split('\n')) {
            const m = raw.match(/^\s*[-*•]\s+(.*)$/);
            if (m) { if (!inList) { html += '<ul>'; inList = true; } html += '<li>' + bold(esc(m[1])) + '</li>'; }
            else { if (inList) { html += '</ul>'; inList = false; } html += bold(esc(raw)) + '\n'; }
        }
        return html + (inList ? '</ul>' : '');
    }

    // Adds a row (avatar + bubble). Returns the bubble element.
    function add(cls, text, asHtml) {
        const row = document.createElement('div');
        row.className = 'ai-row ' + cls;

        const av = document.createElement('div');
        av.className = 'ai-avatar';
        av.innerHTML = cls === 'user' ? '<i class="fas fa-user"></i>' : '<i class="fas fa-robot"></i>';

        const d = document.createElement('div');
        d.className = 'ai-msg ' + cls;
        if (asHtml) d.innerHTML = text; else d.textContent = text;

        row.appendChild(av);
        row.appendChild(d);
        log.appendChild(row);
        log.scrollTop = log.scrollHeight;
        return d;
    }

    function closeSide() { shell.classList.remove('open'); }

    async function resetServer() {
        try {
            await fetch(@json(route('ai.reset')), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        } catch (e) {}
    }

    async function startNew(message) {
        await resetServer();
        newConv();
        log.innerHTML = '';
        add('bot', message || WELCOME);
        renderHist();
        closeSide();
        input.focus();
    }

    function openConv(id) {
        const c = hist.find(x => x.id === id);
        if (!c) return;
        cur = c;
        viewing = true;
        viewingEl.style.display = 'flex';
        log.innerHTML = '';
        c.msgs.forEach(m => {
            if (m.role === 'user') add('user', m.text);
            else add('bot', render(m.text), true);
        });
        renderHist();
        closeSide();
        log.scrollTop = log.scrollHeight;
    }

    function removeConv(id) {
        const wasCurrent = cur && cur.id === id;
        hist = hist.filter(c => c.id !== id);
        persist();
        if (wasCurrent) startNew(); else renderHist();
    }

    // ---------- Ask ----------
    async function ask(q) {
        // Asking while viewing an old chat starts a fresh conversation
        if (viewing) { await startNew(); }

        add('user', q);
        record('user', q);
        const wait = add('bot', '<span class="ai-typing"><i></i><i></i><i></i><span>កំពុងវិភាគ</span></span>', true);
        send.disabled = true; input.disabled = true;
        shell.classList.add('busy');   // robot logo animates faster while thinking
        try {
            const r = await fetch(@json(route('ai.ask')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ question: q })
            });
            const j = await r.json().catch(() => ({}));
            if (r.status === 429) { wait.className = 'ai-msg bot err'; wait.textContent = 'សួរញឹកពេក សូមរង់ចាំបន្តិច។'; }
            else if (r.status === 403) { wait.className = 'ai-msg bot err'; wait.textContent = 'អ្នកមិនមានសិទ្ធិប្រើ AI ទេ។'; }
            else if (!r.ok) { wait.className = 'ai-msg bot err'; wait.textContent = j.answer || 'មានបញ្ហា សូមព្យាយាមម្តងទៀត។'; }
            else {
                const ans = j.answer || '';
                wait.innerHTML = render(ans);
                record('bot', ans);
            }
        } catch (e) {
            wait.className = 'ai-msg bot err'; wait.textContent = 'មិនអាចភ្ជាប់បានទេ។';
        } finally {
            shell.classList.remove('busy');
            send.disabled = false; input.disabled = false; input.focus();
            log.scrollTop = log.scrollHeight;
        }
    }

    // ---------- Events ----------
    form.addEventListener('submit', e => {
        e.preventDefault();
        const q = input.value.trim();
        if (q.length < 2) return;
        input.value = '';
        ask(q);
    });

    document.getElementById('aiChips').addEventListener('click', e => {
        const btn = e.target.closest('button');
        if (btn) ask(btn.dataset.q || btn.textContent.trim());
    });

    document.getElementById('aiReset').addEventListener('click', () => startNew('បានចាប់ផ្តើមសន្ទនាថ្មី។'));
    document.getElementById('aiNew').addEventListener('click', () => startNew('បានចាប់ផ្តើមសន្ទនាថ្មី។'));

    document.getElementById('aiClearAll').addEventListener('click', () => {
        if (!hist.length) return;
        if (!confirm('លុបប្រវត្តិសន្ទនាទាំងអស់?')) return;
        hist = []; persist();
        startNew();
    });

    document.getElementById('aiToggle').addEventListener('click', () => shell.classList.toggle('open'));
    document.getElementById('aiBackdrop').addEventListener('click', closeSide);

    // ---------- Init ----------
    // Start each page load as a fresh conversation (server context reset to match).
    newConv();
    add('bot', WELCOME);
    renderHist();
    resetServer();
})();
</script>
@endsection