<?php

// Messages destinés aux clients en arabe ; ceux des espaces partenaire et administration (FR/EN uniquement) reprennent l'anglais.
return array_replace_recursive(require __DIR__.'/../en/emails.php', [
    'colon' => ':',
    'deadline_format' => 'l j F Y، H:i',
    'created' => [
        'client_deadline' => 'ستتلقى ردًّا في أجل أقصاه :until (بتوقيت المغرب). بعد هذا الأجل ينتهي الطلب تلقائيًا، دون أي رسوم، ونخبرك بذلك عبر البريد الإلكتروني.',
        'client_last_minute_night' => 'طلب في آخر لحظة أُرسل خارج أوقات الخدمة: تردّ عليك المؤسسة ابتداءً من الساعة :open، خلال أول :minutes دقيقة. لا يصبح حجزك ساريًا إلا بعد تأكيده.',
        'client_last_minute' => 'طلب في آخر لحظة: على المؤسسة أن تردّ عليك خلال :minutes دقيقة. لا يصبح حجزك ساريًا إلا بعد تأكيده.',
        'last_minute_subject' => 'آخر لحظة — ',
        'client_referenced' => ['subject' => 'طلب حجز :ref — :spa', 'title' => 'تم تسجيل طلبك :ref', 'intro' => 'شكرًا :name. يتحقق HammamLuxury من التوفر لدى :spa ويردّ عليك عبر البريد الإلكتروني. لا يُستحق أي مبلغ قبل التأكيد.'],
        'client' => ['subject' => 'طلب حجز :ref — :spa', 'title' => 'تم تسجيل طلبك :ref', 'intro' => 'شكرًا :name. ستقبل :spa طلبك أو ترفضه. ستتلقى بريدًا إلكترونيًا فور ردّها؛ لا يصبح حجزك ساريًا إلا بعد تأكيده.'],
    ],
    'confirmed' => [
        'client' => ['subject' => 'تم تأكيد الحجز :ref — :spa', 'title' => 'تم تأكيد حجزك :ref', 'intro' => 'خبر سارّ يا :name: أكّدت :spa حجزك. تجد معلومات الاتصال بالمؤسسة في صفحة متابعة حجزك.'],
    ],
    'declined' => [
        'client_referenced' => ['subject' => 'الطلب :ref لم يُؤكَّد — :spa', 'title' => 'تعذّر تأكيد طلبك :ref', 'intro' => 'نأسف يا :name: لم تتمكن :spa من تأكيد هذا الطلب. لا يُستحق أي مبلغ؛ يمكنك اختيار موعد آخر أو مؤسسة أخرى على HammamLuxury.'],
        'client' => ['subject' => 'الطلب :ref مرفوض — :spa', 'title' => 'تعذّر قبول طلبك :ref', 'intro' => 'نأسف يا :name: لا تستطيع :spa تلبية هذا الطلب. يمكنك اختيار موعد آخر أو مؤسسة أخرى.'],
    ],
    'fee' => [
        'label' => 'المبلغ المستحق',
        'free' => 'إلغاء دون رسوم: لا يوجد أي مبلغ للدفع.',
        'none_due' => 'لا تُستحق أي رسوم عن هذا الطلب.',
        'contact_on_tracking' => 'معلومات الاتصال بالمؤسسة موجودة في صفحة متابعة حجزك.',
        'due' => 'رسوم الإلغاء المستحقة مباشرةً للمؤسسة: :amount. لا يحصّل HammamLuxury أي مبلغ.',
        'settled' => 'رسوم الإلغاء التي صرّحت المؤسسة بتسديدها: :amount. لا يوجد أي مبلغ متبقٍّ.',
    ],
    'cancelled' => [
        'client' => ['subject' => 'تم إلغاء الحجز :ref — :spa', 'title' => 'تم إلغاء الحجز :ref', 'intro' => 'تم إلغاء حجزك لدى :spa.'],
    ],
    'cancelled_request' => [
        'client' => ['subject' => 'تم إلغاء الطلب :ref — :spa', 'title' => 'تم إلغاء الطلب :ref', 'intro' => 'تم إلغاء طلبك لدى :spa، دون رسوم.'],
    ],
    'expired' => [
        'search_other' => 'البحث عن مؤسسة أخرى',
        'client_referenced' => ['subject' => 'انتهت صلاحية الطلب :ref — :spa', 'title' => 'انتهت صلاحية طلبك :ref', 'intro' => 'نأسف يا :name: لم نتمكن من تأكيد طلبك لدى :spa في الأجل المحدد. لا يُستحق أي مبلغ؛ يمكنك تجديد طلبك أو اختيار مؤسسة أخرى.'],
        'client' => ['subject' => 'انتهت صلاحية الطلب :ref — :spa', 'title' => 'انتهت صلاحية طلبك :ref', 'intro' => 'نأسف يا :name: لم تردّ :spa في الأجل المحدد. لا يُستحق أي مبلغ؛ يمكنك تجديد طلبك أو اختيار مؤسسة أخرى.'],
    ],
    'cancellation' => [
        'reason' => 'السبب الذي ذكرته المؤسسة',
        'decision_note' => 'تعليق HammamLuxury',
        'response' => ['accepted' => 'قبِل', 'refused' => 'رفض', 'none' => 'لم يردّ بعد'],
        'button' => ['client' => 'الردّ من صفحة حجزي'],
        'requested' => [
            'client' => ['subject' => 'طلب إلغاء من :spa — الحجز :ref', 'title' => ':spa تطلب إلغاء حجزك :ref', 'intro' => 'مرحبًا :name، طلبت مؤسسة :spa إلغاء حجزك. لم يُلغَ شيء حتى الآن: يبقى حجزك مؤكدًا ما لم يتخذ HammamLuxury قرارًا. يرجى إخبارنا من صفحة متابعة حجزك إن كنت تقبل هذا الإلغاء أو ترفضه.'],
        ],
        'refused' => [
            'client' => ['subject' => 'حجزك :ref قائم — :spa', 'title' => 'حجزك قائم', 'intro' => 'خبر سارّ يا :name: رفض HammamLuxury طلب الإلغاء المقدَّم من :spa. يبقى حجزك مؤكدًا.'],
        ],
        'proposed' => [
            'client' => ['subject' => 'اقتراح موعد جديد — الحجز :ref', 'title' => 'يقترح عليك HammamLuxury موعدًا جديدًا', 'intro' => 'مرحبًا :name، بناءً على طلب :spa، يقترح عليك HammamLuxury نقل حجزك إلى الموعد المبيَّن أدناه. يبقى حجزك الحالي مؤكدًا ما لم تقبل. يمكنك القبول أو الرفض من صفحة متابعة حجزك.'],
        ],
        'rescheduled' => [
            'client' => ['subject' => 'تم نقل حجزك :ref — :spa', 'title' => 'تم تأكيد الموعد الجديد', 'intro' => 'مرحبًا :name، حجزك لدى :spa مؤكد في الموعد الجديد المبيَّن أدناه.'],
        ],
        'proposed_date' => 'الموعد الجديد المقترح',
        'proposal_note' => 'توضيحات HammamLuxury',
    ],
    'message' => [
        'button' => 'فتح المحادثة',
        'footer' => 'لا تردّ على هذا البريد: استعمل مراسلات HammamLuxury ليبقى التواصل مرتبطًا بملفك.',
        'client' => ['subject' => 'رسالة جديدة من :spa — الحجز :ref', 'title' => 'رسالة جديدة من :spa', 'intro' => 'مرحبًا :name، راسلتك المؤسسة بخصوص حجزك:'],
        'client_request' => ['subject' => 'رسالة جديدة من :spa — الطلب :ref', 'title' => 'رسالة جديدة من :spa', 'intro' => 'مرحبًا :name، راسلتك المؤسسة بخصوص طلبك:'],
    ],
    'review_invite' => [
        'subject' => 'كيف كانت تجربتك لدى :spa؟',
        'title' => 'رأيك في :spa',
        'intro' => 'مرحبًا :name، شكرًا على زيارتك لـ :spa يوم :date. شاركنا تجربتك في بضع دقائق: رأيك يفيد الزبائن المقبلين والمؤسسة.',
        'button' => 'إبداء رأيي',
        'footer' => 'هذا الرابط شخصي ومرتبط بحجزك. يتحقق HammamLuxury من الآراء قبل نشرها.',
    ],
]);
