<?php

// Textes vus par les clients en arabe (accusé de réception du formulaire de contact) ; le reste reprend l'anglais.
return array_replace_recursive(require __DIR__.'/../en/support.php', [
    'too_many' => 'أُرسلت طلبات كثيرة في وقت قصير. يرجى إعادة المحاولة بعد ساعة.',
    'mail' => [
        'ack' => [
            'subject' => 'توصلنا برسالتك (:ref)',
            'title' => 'توصلنا برسالتك :ref',
            'intro' => 'مرحبًا :name، توصلنا برسالتك وسنردّ عليك عبر البريد الإلكتروني. إليك نسخة من طلبك.',
            'client_hint' => 'لأي سؤال عن خدمة أو توقيت أو موعد، توجّه أولًا إلى المؤسسة المعنية: فهي الأسرع في الردّ، خاصةً عبر المراسلة في صفحة متابعة حجزك.',
        ],
        'reply' => [
            'subject' => 'ردّ على طلبك :ref',
            'title' => 'ردّ على طلبك :ref',
            'intro' => 'مرحبًا :name، هذا ردّنا على طلبك.',
            'outro' => 'يمكنك الردّ مباشرةً على هذا البريد إذا احتجت إلى توضيح.',
        ],
    ],
]);
