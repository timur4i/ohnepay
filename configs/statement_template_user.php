<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Выписка по счёту — ohnePay</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; background: #fff; padding: 36px; color: #1a1a1a; }

        .header { margin-bottom: 28px; border-bottom: 2px solid #1a1a1a; padding-bottom: 14px; }
        .header h1 { font-size: 24px; font-weight: 700; letter-spacing: -.5px; }
        .header p  { font-size: 12px; color: #666; margin-top: 3px; }

        .info-grid { display: flex; gap: 40px; margin-bottom: 28px; }
        .info-item .label { font-size: 10px; text-transform: uppercase; letter-spacing: .9px; color: #888; margin-bottom: 3px; }
        .info-item .value { font-size: 13px; font-weight: 600; color: #1a1a1a; }

        .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .9px;
                         color: #888; margin-bottom: 10px; }

        table { width: 100%; border-collapse: collapse; }
        thead th { font-size: 10px; text-transform: uppercase; letter-spacing: .7px; color: #888;
                   border-bottom: 1px solid #ddd; padding: 8px 10px; text-align: left; font-weight: 600; }
        tbody td { font-size: 12px; padding: 10px 10px; border-bottom: 1px solid #f0f0f0; color: #1a1a1a; }

        .badge { display: inline-block; border-radius: 3px; padding: 2px 7px; font-size: 10px; font-weight: 700; }
        .badge-debit  { background: #fde8e6; color: #c0392b; }
        .badge-credit { background: #e6f9f1; color: #1a8a5a; }
        .badge-topup  { background: #eef1ff; color: #3a57c4; }

        .footer { margin-top: 32px; padding-top: 12px; border-top: 1px solid #ddd;
                  font-size: 10px; color: #aaa; }
        .no-data { padding: 30px 0; font-size: 13px; color: #aaa; }
    </style>
</head>
<body>

    <div class="header">
        <h1>ohnePay</h1>
        <p>Выписка по счёту</p>
    </div>

    <div class="info-grid">
        <div class="info-item">
            <div class="label">Владелец счёта</div>
            <div class="value"><?php echo htmlspecialchars($name); ?></div>
        </div>
        <div class="info-item">
            <div class="label">Номер счёта</div>
            <div class="value">#<?php echo htmlspecialchars($accNo); ?></div>
        </div>
        <div class="info-item">
            <div class="label">Email</div>
            <div class="value"><?php echo htmlspecialchars($email); ?></div>
        </div>
        <div class="info-item">
            <div class="label">Дата выписки</div>
            <div class="value"><?php echo date('d.m.Y H:i'); ?></div>
        </div>
    </div>

    <div class="section-title">История транзакций</div>

    <?php if (empty($trns)): ?>
    <div class="no-data">Транзакции не найдены</div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Тип</th>
                <th>Описание</th>
                <th>Сумма</th>
                <th>Примечание</th>
                <th>Дата &amp; Время</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($trns as $trn):
            $dt      = date('d.m.Y H:i', strtotime($trn['DateTime']));
            $isTopup = ($trn['Sender'] == 999);
            $isDebit = ($trn['Sender'] == $accNo);
            if ($isTopup) {
                $badge = 'badge-topup'; $type = 'Пополнение'; $desc = 'Пополнение от Администратора';
            } elseif ($isDebit) {
                $badge = 'badge-debit'; $type = 'Дебет'; $desc = 'Перевод получателю #' . $trn['Receiver'];
            } else {
                $badge = 'badge-credit'; $type = 'Кредит'; $desc = 'Перевод от #' . $trn['Sender'];
            }
        ?>
            <tr>
                <td><span class="badge <?php echo $badge; ?>"><?php echo $type; ?></span></td>
                <td><?php echo htmlspecialchars($desc); ?></td>
                <td><?php echo number_format($trn['Amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($trn['Remarks']); ?></td>
                <td><?php echo $dt; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="footer">
        Выписка сформирована автоматически системой ohnePay &bull; <?php echo date('d.m.Y H:i:s'); ?>
    </div>

</body>
</html>
