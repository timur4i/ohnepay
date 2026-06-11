<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Полная выписка — ohnePay Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; background: #fff; padding: 36px; color: #1a1a1a; }

        .header { margin-bottom: 10px; border-bottom: 2px solid #1a1a1a; padding-bottom: 14px;
                  display: flex; justify-content: space-between; align-items: flex-end; }
        .header h1 { font-size: 24px; font-weight: 700; letter-spacing: -.5px; }
        .header .admin-tag { font-size: 10px; font-weight: 700; text-transform: uppercase;
                             letter-spacing: .8px; color: #888; }

        .info-grid { display: flex; gap: 40px; margin: 18px 0 26px; }
        .info-item .label { font-size: 10px; text-transform: uppercase; letter-spacing: .9px; color: #888; margin-bottom: 3px; }
        .info-item .value { font-size: 13px; font-weight: 600; }

        .stats-row { display: flex; gap: 0; margin-bottom: 26px; border: 1px solid #e8e8e8; border-radius: 6px; overflow: hidden; }
        .stat { flex: 1; padding: 14px 18px; border-right: 1px solid #e8e8e8; }
        .stat:last-child { border-right: none; }
        .stat .num { font-size: 20px; font-weight: 700; }
        .stat .lbl { font-size: 10px; text-transform: uppercase; letter-spacing: .7px; color: #888; margin-top: 3px; }

        .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .9px;
                         color: #888; margin-bottom: 10px; }

        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 10px; text-transform: uppercase; letter-spacing: .7px; color: #888;
                   border-bottom: 1px solid #ddd; padding: 8px 10px; text-align: left; font-weight: 600; }
        tbody td { font-size: 11px; padding: 9px 10px; border-bottom: 1px solid #f0f0f0; }

        .badge { display: inline-block; border-radius: 3px; padding: 2px 7px; font-size: 10px; font-weight: 700; }
        .badge-debit  { background: #fde8e6; color: #c0392b; }
        .badge-topup  { background: #eef1ff; color: #3a57c4; }

        .footer { margin-top: 32px; padding-top: 12px; border-top: 1px solid #ddd;
                  font-size: 10px; color: #aaa; }
        .no-data { padding: 30px 0; font-size: 13px; color: #aaa; }
    </style>
</head>
<body>

    <div class="header">
        <div>
            <h1>ohnePay</h1>
            <p style="font-size:12px;color:#666;margin-top:3px;">Полная выписка всех транзакций</p>
        </div>
        <div class="admin-tag">Admin Report</div>
    </div>

    <div class="info-grid">
        <div class="info-item">
            <div class="label">Сформировал</div>
            <div class="value"><?php echo htmlspecialchars($adminName); ?></div>
        </div>
        <div class="info-item">
            <div class="label">Email</div>
            <div class="value"><?php echo htmlspecialchars($adminEmail); ?></div>
        </div>
        <div class="info-item">
            <div class="label">Дата выписки</div>
            <div class="value"><?php echo date('d.m.Y H:i'); ?></div>
        </div>
    </div>

    <?php
        $totalAmount   = array_sum(array_column($allTrns, 'Amount'));
        $totalTopup    = array_sum(array_map(fn($t) => $t['Sender'] == 999 ? $t['Amount'] : 0, $allTrns));
        $totalTransfer = $totalAmount - $totalTopup;
    ?>
    <div class="stats-row">
        <div class="stat">
            <div class="num"><?php echo count($allTrns); ?></div>
            <div class="lbl">Всего транзакций</div>
        </div>
        <div class="stat">
            <div class="num"><?php echo number_format($totalAmount, 2); ?></div>
            <div class="lbl">Общий оборот</div>
        </div>
        <div class="stat">
            <div class="num"><?php echo number_format($totalTopup, 2); ?></div>
            <div class="lbl">Пополнений</div>
        </div>
        <div class="stat">
            <div class="num"><?php echo number_format($totalTransfer, 2); ?></div>
            <div class="lbl">Переводов</div>
        </div>
    </div>

    <div class="section-title">Все транзакции</div>

    <?php if (empty($allTrns)): ?>
    <div class="no-data">Транзакции не найдены</div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Тип</th>
                <th>От (отправитель)</th>
                <th>Кому (получатель)</th>
                <th>Сумма</th>
                <th>Примечание</th>
                <th>Дата &amp; Время</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($allTrns as $trn):
            $dt      = date('d.m.Y H:i', strtotime($trn['DateTime']));
            $isTopup = ($trn['Sender'] == 999);
            $badge   = $isTopup ? 'badge-topup' : 'badge-debit';
            $type    = $isTopup ? 'Пополнение' : 'Перевод';
            $from    = $isTopup ? 'Администратор' : htmlspecialchars($trn['SenderName']) . ' (#' . $trn['Sender'] . ')';
            $to      = htmlspecialchars($trn['ReceiverName']) . ' (#' . $trn['Receiver'] . ')';
        ?>
            <tr>
                <td><span class="badge <?php echo $badge; ?>"><?php echo $type; ?></span></td>
                <td><?php echo $from; ?></td>
                <td><?php echo $to; ?></td>
                <td><?php echo number_format($trn['Amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($trn['Remarks']); ?></td>
                <td><?php echo $dt; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="footer">
        Административная выписка &bull; ohnePay &bull; <?php echo date('d.m.Y H:i:s'); ?>
    </div>

</body>
</html>
