<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lignes de langage de validation (arabe)
    |--------------------------------------------------------------------------
    */

    'accepted'             => 'يجب قبول حقل :attribute.',
    'active_url'           => 'حقل :attribute ليس رابطاً صالحاً.',
    'after'                => 'يجب أن يكون حقل :attribute تاريخاً لاحقاً لـ :date.',
    'after_or_equal'       => 'يجب أن يكون حقل :attribute تاريخاً لاحقاً لـ :date أو مساوياً له.',
    'alpha'                => 'يجب ألا يحتوي حقل :attribute إلا على حروف.',
    'alpha_dash'           => 'يجب ألا يحتوي حقل :attribute إلا على حروف وأرقام وشرطات.',
    'alpha_num'            => 'يجب ألا يحتوي حقل :attribute إلا على حروف وأرقام.',
    'array'                => 'يجب أن يكون حقل :attribute مصفوفة.',
    'before'               => 'يجب أن يكون حقل :attribute تاريخاً سابقاً لـ :date.',
    'before_or_equal'      => 'يجب أن يكون حقل :attribute تاريخاً سابقاً لـ :date أو مساوياً له.',
    'between'              => [
        'numeric' => 'يجب أن تكون قيمة :attribute بين :min و:max.',
        'file'    => 'يجب أن يكون حجم ملف :attribute بين :min و:max كيلوبايت.',
        'string'  => 'يجب أن يحتوي نص :attribute على ما بين :min و:max حرفاً.',
        'array'   => 'يجب أن تحتوي :attribute على ما بين :min و:max عنصراً.',
    ],
    'boolean'              => 'يجب أن تكون قيمة حقل :attribute صحيحة أو خاطئة.',
    'confirmed'            => 'تأكيد حقل :attribute غير مطابق.',
    'date'                 => 'حقل :attribute ليس تاريخاً صالحاً.',
    'date_equals'          => 'يجب أن يكون حقل :attribute تاريخاً مساوياً لـ :date.',
    'date_format'          => 'حقل :attribute لا يطابق الصيغة :format.',
    'different'            => 'يجب أن يكون الحقلان :attribute و:other مختلفين.',
    'digits'               => 'يجب أن يحتوي حقل :attribute على :digits أرقام.',
    'digits_between'       => 'يجب أن يحتوي حقل :attribute على ما بين :min و:max رقماً.',
    'email'                => 'يجب أن يكون حقل :attribute عنوان بريد إلكتروني صالحاً.',
    'ends_with'            => 'يجب أن ينتهي حقل :attribute بإحدى القيم التالية: :values.',
    'exists'               => 'قيمة حقل :attribute المختارة غير صالحة.',
    'file'                 => 'يجب أن يكون حقل :attribute ملفاً.',
    'filled'               => 'يجب أن يحتوي حقل :attribute على قيمة.',
    'gt'                   => [
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من :value.',
        'file'    => 'يجب أن يكون حجم ملف :attribute أكبر من :value كيلوبايت.',
        'string'  => 'يجب أن يحتوي نص :attribute على أكثر من :value حرفاً.',
        'array'   => 'يجب أن تحتوي :attribute على أكثر من :value عنصراً.',
    ],
    'gte'                  => [
        'numeric' => 'يجب أن تكون قيمة :attribute أكبر من :value أو مساوية لها.',
        'file'    => 'يجب أن يكون حجم ملف :attribute :value كيلوبايت على الأقل.',
        'string'  => 'يجب أن يحتوي نص :attribute على :value حرفاً على الأقل.',
        'array'   => 'يجب أن تحتوي :attribute على :value عنصراً على الأقل.',
    ],
    'image'                => 'يجب أن يكون حقل :attribute صورة.',
    'in'                   => 'قيمة حقل :attribute المختارة غير صالحة.',
    'integer'              => 'يجب أن يكون حقل :attribute عدداً صحيحاً.',
    'ip'                   => 'يجب أن يكون حقل :attribute عنوان IP صالحاً.',
    'json'                 => 'يجب أن يكون حقل :attribute نص JSON صالحاً.',
    'lt'                   => [
        'numeric' => 'يجب أن تكون قيمة :attribute أصغر من :value.',
        'file'    => 'يجب أن يكون حجم ملف :attribute أصغر من :value كيلوبايت.',
        'string'  => 'يجب أن يحتوي نص :attribute على أقل من :value حرفاً.',
        'array'   => 'يجب أن تحتوي :attribute على أقل من :value عنصراً.',
    ],
    'lte'                  => [
        'numeric' => 'يجب أن تكون قيمة :attribute أصغر من :value أو مساوية لها.',
        'file'    => 'يجب ألا يتجاوز حجم ملف :attribute :value كيلوبايت.',
        'string'  => 'يجب ألا يتجاوز نص :attribute :value حرفاً.',
        'array'   => 'يجب ألا تحتوي :attribute على أكثر من :value عنصراً.',
    ],
    'max'                  => [
        'numeric' => 'يجب ألا تتجاوز قيمة :attribute :max.',
        'file'    => 'يجب ألا يتجاوز حجم ملف :attribute :max كيلوبايت.',
        'string'  => 'يجب ألا يتجاوز نص :attribute :max حرفاً.',
        'array'   => 'يجب ألا تحتوي :attribute على أكثر من :max عنصراً.',
    ],
    'mimes'                => 'يجب أن يكون حقل :attribute ملفاً من نوع: :values.',
    'mimetypes'            => 'يجب أن يكون حقل :attribute ملفاً من نوع: :values.',
    'min'                  => [
        'numeric' => 'يجب أن تكون قيمة :attribute :min على الأقل.',
        'file'    => 'يجب أن يكون حجم ملف :attribute :min كيلوبايت على الأقل.',
        'string'  => 'يجب أن يحتوي نص :attribute على :min أحرف على الأقل.',
        'array'   => 'يجب أن تحتوي :attribute على :min عناصر على الأقل.',
    ],
    'not_in'               => 'قيمة حقل :attribute المختارة غير صالحة.',
    'not_regex'            => 'صيغة حقل :attribute غير صالحة.',
    'numeric'              => 'يجب أن يحتوي حقل :attribute على رقم.',
    'present'              => 'يجب أن يكون حقل :attribute موجوداً.',
    'regex'                => 'صيغة حقل :attribute غير صالحة.',
    'required'             => 'حقل :attribute إلزامي.',
    'required_if'          => 'حقل :attribute إلزامي عندما تكون قيمة :other هي :value.',
    'required_unless'      => 'حقل :attribute إلزامي ما لم تكن قيمة :other ضمن :values.',
    'required_with'        => 'حقل :attribute إلزامي عند وجود :values.',
    'required_with_all'    => 'حقل :attribute إلزامي عند وجود :values.',
    'required_without'     => 'حقل :attribute إلزامي عند غياب :values.',
    'required_without_all' => 'حقل :attribute إلزامي عند غياب جميع :values.',
    'same'                 => 'يجب أن يتطابق الحقلان :attribute و:other.',
    'size'                 => [
        'numeric' => 'يجب أن تكون قيمة :attribute مساوية لـ :size.',
        'file'    => 'يجب أن يكون حجم ملف :attribute :size كيلوبايت.',
        'string'  => 'يجب أن يحتوي نص :attribute على :size حرفاً.',
        'array'   => 'يجب أن تحتوي :attribute على :size عنصراً.',
    ],
    'starts_with'          => 'يجب أن يبدأ حقل :attribute بإحدى القيم التالية: :values.',
    'string'               => 'يجب أن يكون حقل :attribute نصاً.',
    'timezone'             => 'يجب أن يكون حقل :attribute منطقة زمنية صالحة.',
    'unique'               => 'قيمة حقل :attribute مستخدمة مسبقاً.',
    'uploaded'             => 'تعذّر رفع ملف حقل :attribute.',
    'url'                  => 'صيغة رابط :attribute غير صالحة.',
    'uuid'                 => 'يجب أن يكون حقل :attribute معرّف UUID صالحاً.',

    /*
    |--------------------------------------------------------------------------
    | Messages de validation personnalisés
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Attributs de validation personnalisés
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'name'    => 'الاسم الكامل',
        'email'   => 'البريد الإلكتروني',
        'phone'   => 'الهاتف',
        'company' => 'الشركة',
        'volume'  => 'الحجم الشهري للطرود',
        'subject' => 'الموضوع',
        'message' => 'الرسالة',
    ],

];
