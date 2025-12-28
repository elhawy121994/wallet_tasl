<?php

return [
    'wallet' => [
        'created' => 'تم إنشاء المحفظة بنجاح',
        'not_found' => 'المحفظة غير موجودة',
        'retrieved' => 'تم استرجاع المحفظة بنجاح',
        'listed' => 'تم استرجاع المحافظ بنجاح',
    ],
    'transaction' => [
        'deposit_success' => 'تم الإيداع بنجاح',
        'withdraw_success' => 'تم السحب بنجاح',
        'transfer_success' => 'تم التحويل بنجاح',
        'history_retrieved' => 'تم استرجاع سجل المعاملات بنجاح',
    ],
    'error' => [
        'wallet_not_found' => 'المحفظة غير موجودة',
        'insufficient_funds' => 'رصيد غير كافٍ',
        'invalid_amount' => 'مبلغ غير صحيح. يجب أن يكون المبلغ عدداً صحيحاً موجباً',
        'self_transfer' => 'التحويل الذاتي غير مسموح',
        'currency_mismatch' => 'عدم تطابق العملة بين المحافظ',
        'idempotency_key_required' => 'مفتاح Idempotency-Key مطلوب في الرأس',
        'invalid_idempotency_key' => 'تنسيق مفتاح idempotency غير صحيح. يجب أن يكون UUID صالحاً',
        'invalid_currency' => 'تنسيق العملة غير صحيح. يجب أن يكون رمز ISO 4217 صالحاً (3 أحرف كبيرة)',
        'validation_failed' => 'فشل التحقق',
        'server_error' => 'حدث خطأ أثناء معالجة طلبك',
    ],
    'validation' => [
        'owner_name_required' => 'اسم المالك (اسم المستخدم) مطلوب',
        'owner_name_string' => 'اسم المالك يجب أن يكون نصاً',
        'owner_name_english_only' => 'اسم المالك يجب أن يكون بالإنجليزية فقط (أحرف وأرقام وشرطة سفلية)',
        'owner_name_not_found' => 'اسم المستخدم غير موجود',
        'wallet_already_exists' => 'المحفظة موجودة بالفعل لهذا المستخدم والعملة',
        'wallet_already_exists_for_owner' => 'المحفظة موجودة بالفعل لهذا المستخدم والعملة',
        'amount_required' => 'المبلغ مطلوب',
        'amount_integer' => 'المبلغ يجب أن يكون رقماً صحيحاً',
        'amount_min' => 'المبلغ يجب أن يكون على الأقل 1',
        'from_wallet_required' => 'معرف المحفظة المصدر مطلوب',
        'from_wallet_exists' => 'المحفظة المصدر غير موجودة',
        'to_wallet_required' => 'معرف المحفظة الوجهة مطلوب',
        'to_wallet_exists' => 'المحفظة الوجهة غير موجودة',
        'wallets_different' => 'المحفظة المصدر والوجهة يجب أن تكونا مختلفتين',
        'name_required' => 'الاسم مطلوب',
        'email_required' => 'البريد الإلكتروني مطلوب',
        'email_invalid' => 'البريد الإلكتروني يجب أن يكون عنوان بريد إلكتروني صالح',
        'email_exists' => 'البريد الإلكتروني موجود بالفعل',
        'username_required' => 'اسم المستخدم مطلوب',
        'username_english_only' => 'اسم المستخدم يجب أن يكون بالإنجليزية فقط (أحرف وأرقام وشرطة سفلية)',
        'username_exists' => 'اسم المستخدم موجود بالفعل',
        'password_required' => 'كلمة المرور مطلوبة',
        'password_min' => 'كلمة المرور يجب أن تكون على الأقل 8 أحرف',
        'national_id_size' => 'الهوية الوطنية يجب أن تكون 10 أحرف بالضبط',
        'national_id_exists' => 'الهوية الوطنية موجودة بالفعل',
    ],
];



