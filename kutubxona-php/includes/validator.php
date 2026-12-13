<?php
/**
 * Server tomonidagi validatsiya.
 * Qoidalar: required | min:N | max:N | email | username | password | int | between:A,B | in:a,b,c | year
 * Natija: ['maydon' => 'xato matni'] (bo'sh massiv — xato yo'q)
 */
function validate(array $data, array $rules, array $labels = []): array
{
    $errors = [];
    foreach ($rules as $field => $ruleList) {
        $label = $labels[$field] ?? $field;
        $value = $data[$field] ?? '';
        $value = is_string($value) ? $value : (is_scalar($value) ? (string)$value : '');

        foreach (explode('|', $ruleList) as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $len = mb_strlen($value, 'UTF-8');
            $msg = null;

            if ($name !== 'required' && $value === '') {
                continue; // majburiy bo'lmagan bo'sh maydon — tekshirilmaydi
            }
            switch ($name) {
                case 'required':
                    if (trim($value) === '') $msg = "$label kiritilishi shart.";
                    break;
                case 'min':
                    if ($len < (int)$arg) $msg = "$label kamida $arg ta belgidan iborat bo'lishi kerak.";
                    break;
                case 'max':
                    if ($len > (int)$arg) $msg = "$label $arg ta belgidan oshmasligi kerak.";
                    break;
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) $msg = "$label noto'g'ri formatda (masalan: ism@domen.uz).";
                    break;
                case 'username':
                    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{2,29}$/', $value))
                        $msg = "$label lotin harfidan boshlanib, faqat harf, raqam va _ dan iborat bo'lishi kerak (3–30 belgi).";
                    break;
                case 'password':
                    if (strlen($value) < 8 || !preg_match('/[A-Za-z]/', $value) || !preg_match('/\d/', $value))
                        $msg = "$label kamida 8 belgi bo'lib, harf va raqam qatnashishi kerak.";
                    break;
                case 'int':
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) $msg = "$label butun son bo'lishi kerak.";
                    break;
                case 'between':
                    [$a, $b] = array_map('floatval', explode(',', (string)$arg));
                    if (!is_numeric($value) || $value < $a || $value > $b) $msg = "$label $a dan $b gacha bo'lishi kerak.";
                    break;
                case 'in':
                    if (!in_array($value, explode(',', (string)$arg), true)) $msg = "$label uchun noto'g'ri qiymat tanlangan.";
                    break;
                case 'name':
                    if (!preg_match('/^[\p{L}\p{M}\'‘’ʻʼ`\-. ]{2,}$/u', $value)) $msg = "$label faqat harflardan iborat bo'lishi kerak.";
                    break;
            }
            if ($msg !== null) {
                $errors[$field] = $msg;
                break; // bitta maydon uchun birinchi xato yetarli
            }
        }
    }
    return $errors;
}
