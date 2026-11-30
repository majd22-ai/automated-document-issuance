<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>بطاقة شخصية تجريبية</title>
    <style>
        @page{margin:8pt}
        body{font-family:"DejaVu Sans",Tahoma,Arial,sans-serif;margin:2rem;color:#172e35}
        .sheet{width:max-content;max-width:100%;margin:auto}
        .card{box-sizing:border-box;width:85.6mm;min-height:54mm;max-width:100%;border:1px solid #28666b;border-radius:3mm;padding:3mm}
        header{border-bottom:1px solid #28666b;padding-bottom:1.5mm;margin-bottom:2mm}
        h1{font-size:11pt;margin:0} header span,footer{font-size:8pt}
        section{display:grid;grid-template-columns:1fr 21mm;gap:2mm}
        img{width:21mm;height:26mm;object-fit:contain}
        dl{display:grid;grid-template-columns:auto 1fr;gap:.8mm 2mm;font-size:8pt;margin:0}
        dt{font-weight:bold}dd{margin:0;overflow-wrap:anywhere}
        footer{margin-top:2mm;font-weight:bold}
        button{margin-top:1rem;padding:.5rem 1rem;cursor:pointer}
        @media print{body{margin:0}.sheet{margin:0}button{display:none}.card{break-inside:avoid}}
    </style>
    <script src="/js/print-identity-card.js" defer></script>
</head>
<body>
    <main class="sheet">
        <article class="card">
            <header><h1>بطاقة شخصية تجريبية</h1><span>منصة الإصدار الآلي للوثائق</span></header>
            <section>
                <dl>
                    <dt>الاسم</dt><dd><?php echo e($document->holder_snapshot['name']); ?></dd>
                    <dt>رقم البطاقة</dt><dd><bdi><?php echo e($document->document_number); ?></bdi></dd>
                    <dt>تاريخ الإصدار</dt><dd><bdi><?php echo e($document->issued_at->format('Y-m-d')); ?></bdi></dd>
                    <?php if($document->expires_at): ?>
                        <dt>تاريخ الانتهاء</dt><dd><bdi><?php echo e($document->expires_at->format('Y-m-d')); ?></bdi></dd>
                    <?php endif; ?>
                </dl>
                <img src="<?php echo e($identityPhoto); ?>" alt="صورة صاحب البطاقة المحفوظة وقت الإصدار">
            </section>
            <footer>نموذج أكاديمي تجريبي · غير صالح لإثبات الهوية</footer>
        </article>
        <button type="button" id="print-identity-card" hidden>طباعة البطاقة</button>
    </main>
</body>
</html>
<?php /**PATH C:\Users\w3h333\e-issuance\resources\views/documents/copies/identity-card.blade.php ENDPATH**/ ?>