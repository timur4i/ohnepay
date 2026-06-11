<?php
session_start();
if (!isset($_SESSION['AccNo'])) {
    header('Location: ../login.php?msg=Пожалуйста, войдите в систему');
    exit;
}
require('../../configs/db.php');
require('pp_check.php');
require('admin_check.php');
if ($isAdmin) { header('Location: index.php'); exit; }
require('../../scripts/get_balance.php');
require('../../scripts/get_userinfo.php');
require('../../scripts/get_analytics.php');
require('../../scripts/get_transactions.php');

$error = '';
if (isset($_GET['msg'])) { $error = $_GET['msg']; }

// ── Расчёт сегментов денежного потока ──
$svcMap = [
    8001 => ['Связь', '#4e73df'],
    8002 => ['Рестораны', '#e74a3b'],
    8003 => ['Такси Яндекс', '#f6c23e'],
    8004 => ['Образование', '#6f42c1'],
    8005 => ['Интернет', '#36b9cc'],
    8006 => ['Электроэнергия', '#f6c23e'],
    8007 => ['Газ', '#fd7e14'],
    8008 => ['Вода', '#17a2b8'],
    8009 => ['ТВ и онлайн-кино', '#6f42c1'],
    8010 => ['Госуслуги и штрафы', '#858796'],
    8011 => ['Погашение кредита', '#1cc88a'],
    8012 => ['Игры и сервисы', '#e83e8c'],
    8013 => ['Благотворительность', '#e74a3b'],
    8014 => ['Парковка', '#4e73df'],
];
$segTopup = 0; $segSentOut = 0; $segRecvIn = 0;
$svcSums = [];
foreach ($svcMap as $code => $info) { $svcSums[$code] = 0; }
foreach ($trns as $t) {
    $sdr = $t['Sender']; $rcv = $t['Receiver']; $amt = (float)$t['Amount'];
    if ($sdr == $accNo && $rcv >= 8000 && $rcv < 9000) {
        if (isset($svcSums[$rcv])) { $svcSums[$rcv] += $amt; }
    } elseif ($sdr == 999 && $rcv == $accNo) {
        $segTopup += $amt;
    } elseif ($sdr == $accNo) {
        $segSentOut += $amt;
    } elseif ($rcv == $accNo) {
        $segRecvIn += $amt;
    }
}
$flowSegments = [];
if ($segTopup   > 0) { $flowSegments[] = ['name' => 'Пополнение',           'amount' => round($segTopup, 2),   'color' => '#1cc88a']; }
if ($segRecvIn  > 0) { $flowSegments[] = ['name' => 'Переводы (входящие)',  'amount' => round($segRecvIn, 2),  'color' => '#36b9cc']; }
if ($segSentOut > 0) { $flowSegments[] = ['name' => 'Переводы (исходящие)', 'amount' => round($segSentOut, 2), 'color' => '#fd7e14']; }
foreach ($svcMap as $code => $info) {
    if ($svcSums[$code] > 0) {
        $flowSegments[] = ['name' => $info[0], 'amount' => round($svcSums[$code], 2), 'color' => $info[1]];
    }
}
$flowTotal = 0;
foreach ($flowSegments as $s) { $flowTotal += $s['amount']; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../../assets/img/pay.png" type="image/x-icon">
    <title>Аналитика — ohnePay</title>
    <link href="./css/index/mainMobile.css" rel="stylesheet">
    <link href="./css/index/table.css" media="(min-width: 600px)" rel="stylesheet">
    <link href="./css/index/desktop.css" media="(min-width: 900px)" rel="stylesheet">
    <link href="./css/profile/mainMobile.css" rel="stylesheet">
    <link href="./css/table/mainMobile.css" rel="stylesheet">
    <link href="./css/table/tablet.css" media="(min-width: 600px)" rel="stylesheet">
    <link href="./css/table/desktop.css" media="(min-width: 900px)" rel="stylesheet">
    <link rel="stylesheet" href="./css/all.min.css"/>
    <link rel="stylesheet" href="./css/common.css"/>
    <style>
        /* ── Денежный поток ── */
        .flow-section { background:#fff; border-radius:12px; box-shadow:0 2px 15px rgba(0,0,0,.07); padding:22px 20px; margin-bottom:24px; }
        .flow-section h6 { font-size:1rem; font-weight:700; color:#555; margin-bottom:16px; }
        /* После 10 пунктов список прокручивается */
        .flow-list { max-height:430px; overflow-y:auto; padding-right:6px; }
        .flow-list::-webkit-scrollbar { width:6px; }
        .flow-list::-webkit-scrollbar-thumb { background:#d1d3e2; border-radius:3px; }
        .flow-list::-webkit-scrollbar-track { background:transparent; }
        .side-item { display:flex; align-items:center; gap:10px; padding:10px 2px; border-bottom:1px dashed #eef0f6; }
        .side-dot { width:12px; height:12px; border-radius:50%; flex-shrink:0; }
        .side-name { flex:1; font-size:.88rem; color:#444; font-weight:600; }
        .side-amount { font-size:.9rem; color:#222; font-weight:800; }
        .side-pct { font-size:.74rem; color:#999; min-width:46px; text-align:right; }
        .side-bar { height:5px; border-radius:3px; background:#f0f2f8; margin:0 2px 2px 24px; overflow:hidden; }
        .side-bar > span { display:block; height:100%; border-radius:3px; }
        .side-total { display:flex; justify-content:space-between; align-items:center; margin-top:12px; padding-top:12px; border-top:2px solid #eef0f6; font-weight:800; color:#333; font-size:.92rem; }
        .side-empty { color:#999; font-size:.88rem; padding:10px 0; }
        .flow-scroll-hint { font-size:.72rem; color:#aab; margin-top:8px; text-align:center; }

        /* ── ИИ-ассистент ── */
        .ai-section { background:#fff; border-radius:12px; box-shadow:0 2px 15px rgba(0,0,0,.07); padding:22px 20px; margin-bottom:24px; }
        .ai-header { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
        .ai-header h6 { font-size:1rem; font-weight:700; color:#555; margin:0; }
        .ai-quick { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; }
        .ai-chip { background:#f4f1fc; color:#6f42c1; border:1px solid #e3dcf5; border-radius:20px; padding:7px 14px; font-size:.78rem; font-weight:700; cursor:pointer; transition:background .2s, transform .15s; }
        .ai-chip:hover { background:#e9e2f8; transform:translateY(-1px); }
        .ai-chat { display:flex; flex-direction:column; gap:10px; max-height:420px; overflow-y:auto; padding:4px 2px; margin-bottom:14px; }
        .ai-chat::-webkit-scrollbar { width:6px; }
        .ai-chat::-webkit-scrollbar-thumb { background:#d1d3e2; border-radius:3px; }
        .ai-msg { max-width:85%; padding:11px 14px; border-radius:14px; font-size:.87rem; line-height:1.5; white-space:pre-wrap; word-break:break-word; }
        .ai-msg.user { align-self:flex-end; background:#4e73df; color:#fff; border-bottom-right-radius:4px; }
        .ai-msg.bot  { align-self:flex-start; background:#f4f6fb; color:#333; border-bottom-left-radius:4px; }
        .ai-msg.bot.error { background:#fde8e6; color:#c0392b; }
        .ai-msg.bot .ai-bot-label { display:flex; align-items:center; gap:6px; font-size:.68rem; font-weight:800; color:#6f42c1; text-transform:uppercase; letter-spacing:.05em; margin-bottom:5px; }
        .ai-typing { align-self:flex-start; display:flex; gap:5px; padding:13px 16px; background:#f4f6fb; border-radius:14px; border-bottom-left-radius:4px; }
        .ai-typing span { width:7px; height:7px; background:#a8b0d3; border-radius:50%; animation:aiBlink 1.2s infinite; }
        .ai-typing span:nth-child(2) { animation-delay:.2s; }
        .ai-typing span:nth-child(3) { animation-delay:.4s; }
        @keyframes aiBlink { 0%,80%,100% { opacity:.3; transform:scale(.85); } 40% { opacity:1; transform:scale(1); } }
        .ai-input-row { display:flex; gap:10px; }
        .ai-input-row input { flex:1; padding:11px 14px; border:1px solid #d1d3e2; border-radius:24px; font-size:.9rem; background:#fafbff; outline:none; }
        .ai-input-row input:focus { border-color:#6f42c1; }
        .ai-send-btn { width:44px; height:44px; border-radius:50%; border:none; background:linear-gradient(135deg,#6f42c1,#4e73df); color:#fff; font-size:1rem; cursor:pointer; flex-shrink:0; transition:opacity .2s, transform .15s; }
        .ai-send-btn:hover { transform:scale(1.06); }
        .ai-send-btn:disabled { opacity:.5; cursor:default; transform:none; }
        .ai-note { font-size:.7rem; color:#bbb; margin-top:8px; }
    </style>
</head>
<body>
<div id="wrapper">
    <div id="content-wrapper">
        <?php require('top_navbar.php'); ?>
        <div class="index-content container-main">
            <div class="dashboard-header d-flex justify-between">
                <h3>Аналитика</h3>
            </div>

            <!-- ════════════ ИИ-ФИНАНСОВЫЙ АССИСТЕНТ (Gemini) ════════════ -->
            <div class="ai-section">
                <div class="ai-header">
                    <h6>ИИ-финансовый ассистент</h6>
                </div>

                <div class="ai-quick">
                    <button type="button" class="ai-chip" data-mode="monthly_report">📊 ИИ-отчёт за месяц</button>
                    <button type="button" class="ai-chip" data-q="Куда я трачу больше всего денег?">💸 Куда я трачу больше всего?</button>
                    <button type="button" class="ai-chip" data-q="Покажи мои расходы за прошлый месяц по категориям">📅 Расходы за прошлый месяц</button>
                    <button type="button" class="ai-chip" data-q="Дай совет, как мне сократить расходы">💡 Как сократить расходы?</button>
                    <button type="button" class="ai-chip" data-q="Какой мой средний расход в день в этом месяце?">📈 Средний расход в день</button>
                </div>

                <div class="ai-chat" id="aiChat">
                    <div class="ai-msg bot">
                        <div class="ai-bot-label">Ассистент</div>Здравствуйте! Я ваш ИИ-финансовый ассистент. Могу проанализировать ваши расходы, доходы и переводы, составить отчёт за месяц или подсказать, на чём можно сэкономить. Выберите быстрый вопрос выше или напишите свой.</div>
                </div>

                <div class="ai-input-row">
                    <input type="text" id="aiInput" placeholder="Например: покажи мои расходы за май..." maxlength="500" autocomplete="off">
                    <button type="button" class="ai-send-btn" id="aiSend" title="Отправить"><i class="fas fa-paper-plane"></i></button>
                </div>
                <div class="ai-note"><i class="fas fa-lock" style="margin-right:4px;"></i>Ассистент видит только ваши операции и отвечает исключительно на финансовые вопросы.</div>
            </div>

            <!-- ════════════ ДЕНЕЖНЫЙ ПОТОК ════════════ -->
            <div class="flow-section">
                <h6><i class="fas fa-stream" style="color:#4e73df;margin-right:6px;"></i>Денежный поток</h6>
                <?php if (empty($flowSegments)): ?>
                <div class="side-empty">Пока нет операций для отображения.</div>
                <?php else: ?>
                <div class="flow-list" id="flowList">
                    <?php foreach ($flowSegments as $s):
                        $pct = $flowTotal > 0 ? round($s['amount'] / $flowTotal * 100, 1) : 0; ?>
                    <div>
                        <div class="side-item" style="border-bottom:none;">
                            <span class="side-dot" style="background:<?php echo $s['color']; ?>;"></span>
                            <span class="side-name"><?php echo htmlspecialchars($s['name']); ?></span>
                            <span class="side-amount"><?php echo number_format($s['amount'], 0, '.', ' '); ?></span>
                            <span class="side-pct"><?php echo $pct; ?>%</span>
                        </div>
                        <div class="side-bar"><span style="width:<?php echo min(100, $pct); ?>%;background:<?php echo $s['color']; ?>;"></span></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if (count($flowSegments) > 10): ?>
                <div class="flow-scroll-hint"><i class="fas fa-arrows-alt-v" style="margin-right:4px;"></i>Прокрутите список, чтобы увидеть все разделы (<?php echo count($flowSegments); ?>)</div>
                <?php endif; ?>
                <div class="side-total"><span>Итого оборот</span><span><?php echo number_format($flowTotal, 0, '.', ' '); ?></span></div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require('bottom_nav.php'); ?>
<script>
(function () {
    var chat   = document.getElementById('aiChat');
    var input  = document.getElementById('aiInput');
    var send   = document.getElementById('aiSend');
    var chips  = document.querySelectorAll('.ai-chip');
    var busy   = false;

    function scrollChat() { chat.scrollTop = chat.scrollHeight; }

    function addMsg(text, who, isError) {
        var div = document.createElement('div');
        div.className = 'ai-msg ' + who + (isError ? ' error' : '');
        if (who === 'bot') {
            var lbl = document.createElement('div');
            lbl.className = 'ai-bot-label';
            lbl.textContent = 'Ассистент';
            div.appendChild(lbl);
        }
        div.appendChild(document.createTextNode(text));
        chat.appendChild(div);
        scrollChat();
    }

    function showTyping() {
        var t = document.createElement('div');
        t.className = 'ai-typing';
        t.id = 'aiTyping';
        t.innerHTML = '<span></span><span></span><span></span>';
        chat.appendChild(t);
        scrollChat();
    }
    function hideTyping() {
        var t = document.getElementById('aiTyping');
        if (t) t.remove();
    }

    function setBusy(b) {
        busy = b;
        send.disabled = b;
        chips.forEach(function (c) { c.disabled = b; c.style.opacity = b ? '.5' : ''; });
    }

    function ask(payload, userLabel) {
        if (busy) return;
        addMsg(userLabel, 'user');
        setBusy(true);
        showTyping();

        fetch('../../scripts/ai_assistant.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            hideTyping();
            if (d.ok) { addMsg(d.answer, 'bot'); }
            else      { addMsg(d.error || 'Произошла ошибка. Попробуйте ещё раз.', 'bot', true); }
        })
        .catch(function () {
            hideTyping();
            addMsg('Не удалось связаться с сервером. Проверьте подключение и попробуйте снова.', 'bot', true);
        })
        .finally(function () { setBusy(false); });
    }

    function sendQuestion() {
        var q = input.value.trim();
        if (!q || busy) return;
        input.value = '';
        ask({ question: q }, q);
    }

    send.addEventListener('click', sendQuestion);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') sendQuestion(); });

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (busy) return;
            if (chip.dataset.mode === 'monthly_report') {
                ask({ mode: 'monthly_report' }, 'ИИ-отчёт за месяц');
            } else {
                ask({ question: chip.dataset.q }, chip.dataset.q);
            }
        });
    });
})();
</script>
</body>
</html>
