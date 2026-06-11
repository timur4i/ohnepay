<?php
/**
 * Определение платёжной системы и банка-эмитента по номеру карты.
 *
 * Uzcard — начинается на 8600, Humo — на 9860.
 * Банк-эмитент зашифрован в 5-й и 6-й цифрах (после 8600 / 9860).
 * Visa — начинается на 4 (требуется CVV).
 * Mastercard — начинается на 5. Остальное — generic (только система).
 */

// Карта «код банка → [название, файл иконки]» для Uzcard (8600 xx)
$CARD_BANKS_UZCARD = [
    '01' => ['name' => 'Национальный банк ВЭД (NBU)', 'icon' => 'nbu.png'],
    '02' => ['name' => 'Асакабанк',                    'icon' => 'asaka.png'],
    '03' => ['name' => 'Ипотека-банк',                 'icon' => 'ipoteka.png'],
    '04' => ['name' => 'Узпромстройбанк (SQB)',        'icon' => 'sqb.png'],
    '05' => ['name' => 'Агробанк',                     'icon' => 'agrobank.png'],
    '06' => ['name' => 'Халк банк',                    'icon' => 'xalq.png'],
    '07' => ['name' => 'Микрокредитбанк',              'icon' => 'mikrokredit.png'],
    '08' => ['name' => 'Туронбанк',                    'icon' => 'turon.png'],
    '09' => ['name' => 'Ориент Финанс Банк',           'icon' => 'orient.png'],
    '10' => ['name' => 'Ипак Йули Банк',               'icon' => 'ipakyuli.png'],
    '12' => ['name' => 'Капиталбанк',                  'icon' => 'kapital.png'],
    '13' => ['name' => 'Хамкорбанк',                   'icon' => 'hamkor.png'],
    '14' => ['name' => 'Алокабанк',                    'icon' => 'aloqa.png'],
    '16' => ['name' => 'Инфинбанк',                    'icon' => 'infin.png'],
    '17' => ['name' => 'Универсал банк',               'icon' => null],
    '21' => ['name' => 'Трастбанк',                    'icon' => 'trast.png'],
    '22' => ['name' => 'Давр банк',                    'icon' => 'davr.png'],
    '24' => ['name' => 'Ипотека-банк',                 'icon' => 'ipoteka.png'],
    '26' => ['name' => 'Тенге банк',                   'icon' => 'tenge.png'],
    '27' => ['name' => 'Анор банк',                    'icon' => 'anor.png'],
    '28' => ['name' => 'TBC Bank',                     'icon' => 'tbc.png'],
    '29' => ['name' => 'Ипак Йули Банк',               'icon' => 'ipakyuli.png'],
];

// Для Humo (9860 xx) — подмножество эмитентов
$CARD_BANKS_HUMO = [
    '01' => $CARD_BANKS_UZCARD['01'],
    '02' => $CARD_BANKS_UZCARD['02'],
    '03' => $CARD_BANKS_UZCARD['03'],
    '04' => $CARD_BANKS_UZCARD['04'],
    '05' => $CARD_BANKS_UZCARD['05'],
    '06' => $CARD_BANKS_UZCARD['06'],
    '12' => $CARD_BANKS_UZCARD['12'],
    '13' => $CARD_BANKS_UZCARD['13'],
    '14' => $CARD_BANKS_UZCARD['14'],
    '16' => $CARD_BANKS_UZCARD['16'],
    '27' => $CARD_BANKS_UZCARD['27'],
    '28' => $CARD_BANKS_UZCARD['28'],
];

/**
 * Возвращает информацию о карте:
 * [
 *   'system'      => 'uzcard'|'humo'|'visa'|'mastercard'|'other',
 *   'systemName'  => 'Uzcard' | 'Humo' | ...,
 *   'systemIcon'  => 'uzcard.png' | 'visa.svg' | ...,
 *   'bankName'    => 'Капиталбанк' | null,
 *   'bankIcon'    => 'kapital.png' | null,
 *   'needCvv'     => bool  — нужно ли поле CVV
 * ]
 */
function cardBrandInfo($number) {
    global $CARD_BANKS_UZCARD, $CARD_BANKS_HUMO;
    $n = preg_replace('/\D/', '', (string)$number);

    $info = [
        'system'     => 'other',
        'systemName' => 'Карта',
        'systemIcon' => 'generic.svg',
        'bankName'   => null,
        'bankIcon'   => null,
        'needCvv'    => true,
    ];

    if (strpos($n, '8600') === 0) {
        $info['system']     = 'uzcard';
        $info['systemName'] = 'Uzcard';
        $info['systemIcon'] = 'uzcard.png';
        $info['needCvv']    = false;
        $code = substr($n, 4, 2);
        if (strlen($code) === 2 && isset($CARD_BANKS_UZCARD[$code])) {
            $info['bankName'] = $CARD_BANKS_UZCARD[$code]['name'];
            $info['bankIcon'] = $CARD_BANKS_UZCARD[$code]['icon'];
        }
    } elseif (strpos($n, '9860') === 0) {
        $info['system']     = 'humo';
        $info['systemName'] = 'Humo';
        $info['systemIcon'] = 'humo.png';
        $info['needCvv']    = false;
        $code = substr($n, 4, 2);
        if (strlen($code) === 2 && isset($CARD_BANKS_HUMO[$code])) {
            $info['bankName'] = $CARD_BANKS_HUMO[$code]['name'];
            $info['bankIcon'] = $CARD_BANKS_HUMO[$code]['icon'];
        }
    } elseif (strpos($n, '4') === 0) {
        $info['system']     = 'visa';
        $info['systemName'] = 'Visa';
        $info['systemIcon'] = 'visa.svg';
        $info['needCvv']    = true;
    } elseif (strpos($n, '5') === 0) {
        $info['system']     = 'mastercard';
        $info['systemName'] = 'Mastercard';
        $info['systemIcon'] = 'mastercard.svg';
        $info['needCvv']    = true;
    }

    return $info;
}

/**
 * Экспорт справочника банков для JavaScript (определение в реальном времени).
 */
function cardBrandJsMap() {
    global $CARD_BANKS_UZCARD, $CARD_BANKS_HUMO;
    return json_encode([
        'uzcard' => $CARD_BANKS_UZCARD,
        'humo'   => $CARD_BANKS_HUMO,
    ], JSON_UNESCAPED_UNICODE);
}
