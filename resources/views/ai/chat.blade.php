@extends('layouts.master')

@section('pageTitle', 'AI Assistant')

@section('headerBlock')
<style>
    .ai-wrap { max-width: 860px; margin: 0 auto; padding: 20px; display: flex; flex-direction: column; height: calc(100vh - 40px); }
    .ai-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .ai-head h2 { margin: 0; }
    .ai-head button { background: transparent; border: 1px solid #bbb; border-radius: 6px; padding: 6px 12px; cursor: pointer; }
    .ai-log { flex: 1; overflow-y: auto; border: 1px solid #e3e3e3; border-radius: 10px; padding: 14px; background: #fafafa; }
    .ai-msg { max-width: 85%; margin: 8px 0; padding: 10px 14px; border-radius: 12px; line-height: 1.55; white-space: pre-wrap; word-wrap: break-word; }
    .ai-msg.user { margin-left: auto; background: #ff5a05; color: #fff; border-bottom-right-radius: 3px; }
    .ai-msg.bot  { background: #fff; border: 1px solid #e3e3e3; border-bottom-left-radius: 3px; }
    .ai-msg.err  { background: #fff0f0; border-color: #f3b3b3; }
    .ai-msg ul { margin: 6px 0 0 18px; padding: 0; white-space: normal; }
    .ai-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 12px 0; }
    .ai-chips button { background: #fff; border: 1px solid #ff5a05; color: #ff5a05; border-radius: 999px; padding: 6px 12px; cursor: pointer; font-size: 14px; }
    .ai-chips button:hover { background: #fff3ec; }
    .ai-form { display: flex; gap: 8px; margin-top: 12px; }
    .ai-form input { flex: 1; padding: 12px; border: 1px solid #ccc; border-radius: 8px; font-size: 15px; }
    .ai-form button { padding: 0 22px; border: 0; border-radius: 8px; background: #ff5a05; color: #fff; font-size: 15px; cursor: pointer; }
    .ai-form button:disabled { opacity: .5; cursor: wait; }
    .ai-note { font-size: 12px; color: #888; margin-top: 6px; }
</style>
@endsection

@section('content')
<div class="ai-wrap">
    <div class="ai-head">
        <h2><i class="fas fa-robot"></i> AI Assistant</h2>
        <button type="button" id="aiReset">សន្ទនាថ្មី</button>
    </div>

    <div class="ai-log" id="aiLog">
        <div class="ai-msg bot">សួស្តី! ខ្ញុំអាចជួយវិភាគការលក់ និងស្តុករបស់ហាង។ សាកសួរបានតាមខាងក្រោម ឬវាយសំណួរខ្លួនឯង។</div>
    </div>

    <div class="ai-chips" id="aiChips">
        <button type="button">ម្សិលមិញលក់បានប៉ុន្មាន?</button>
        <button type="button">មឺនុយអ្វីលក់ដាច់ជាងគេក្នុងខែនេះ?</button>
        <button type="button">សប្តាហ៍នេះធៀបនឹងសប្តាហ៍មុនយ៉ាងម៉េច?</button>
        <button type="button">ម៉ោងប៉ុន្មានលក់ដាច់ជាងគេ?</button>
        <button type="button">មានអ្វីជិតអស់ស្តុកទេ?</button>
        <button type="button">KHQR ឬ Cash ច្រើនជាងក្នុងខែនេះ?</button>
    </div>

    <form class="ai-form" id="aiForm" autocomplete="off">
        <input type="text" id="aiInput" maxlength="500" placeholder="វាយសំណួរ..." required>
        <button type="submit" id="aiSend">ផ្ញើ</button>
    </form>
    <div class="ai-note">AI ឆ្លើយពីទិន្នន័យពិតរបស់ POS ប៉ុណ្ណោះ (អានតែប៉ុណ្ណោះ)។ សូមផ្ទៀងផ្ទាត់លេខសំខាន់ៗជាមួយរបាយការណ៍។</div>
</div>

<script>
(function () {
    const log = document.getElementById('aiLog');
    const form = document.getElementById('aiForm');
    const input = document.getElementById('aiInput');
    const send = document.getElementById('aiSend');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());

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

    function add(cls, text, asHtml) {
        const d = document.createElement('div');
        d.className = 'ai-msg ' + cls;
        if (asHtml) d.innerHTML = text; else d.textContent = text;
        log.appendChild(d);
        log.scrollTop = log.scrollHeight;
        return d;
    }

    async function ask(q) {
        add('user', q);
        const wait = add('bot', '… កំពុងវិភាគ');
        send.disabled = true; input.disabled = true;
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
            else { wait.innerHTML = render(j.answer || ''); }
        } catch (e) {
            wait.className = 'ai-msg bot err'; wait.textContent = 'មិនអាចភ្ជាប់បានទេ។';
        } finally {
            send.disabled = false; input.disabled = false; input.focus();
            log.scrollTop = log.scrollHeight;
        }
    }

    form.addEventListener('submit', e => {
        e.preventDefault();
        const q = input.value.trim();
        if (q.length < 2) return;
        input.value = '';
        ask(q);
    });

    document.getElementById('aiChips').addEventListener('click', e => {
        if (e.target.tagName === 'BUTTON') ask(e.target.textContent);
    });

    document.getElementById('aiReset').addEventListener('click', async () => {
        await fetch(@json(route('ai.reset')), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        log.innerHTML = '';
        add('bot', 'បានចាប់ផ្តើមសន្ទនាថ្មី។');
    });
})();
</script>
@endsection
