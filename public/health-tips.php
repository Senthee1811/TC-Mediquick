<?php
require __DIR__ . '/../app/bootstrap.php';
$page_title = 'Health tips';

$tips = [
    ['Finish the whole antibiotic course', 'Stopping early because you feel better leaves the strongest bacteria behind. Take every dose, at even intervals, until the course is done.'],
    ['Read the label before every dose',   'Different packs of the same medicine can hold different strengths. Check the strength, the dose and the time between doses each time.'],
    ['Keep medicines out of the sun',      'Heat and damp shorten the life of tablets and syrups. A cool, dry cupboard is better than a windowsill or a bathroom shelf.'],
    ['Watch the expiry date',              'An expired medicine may be weaker than it says. Bring old packs to the counter and we will dispose of them safely.'],
    ['Tell the pharmacist what else you take', 'Herbal remedies and supplements can change how a medicine works. Bring a list, including anything you buy without a prescription.'],
    ['Store insulin and syrups as directed', 'Some products need a refrigerator after opening, and a date written on the bottle. Ask us if the label is unclear.'],
];

include __DIR__ . '/../app/header.php';
?>
<h1>Health tips</h1>
<p>Short, practical notes from our pharmacists. They do not replace advice from your own doctor.</p>
<div class="tip-list">
  <?php foreach ($tips as [$title, $body]): ?>
    <article class="panel"><h2><?= e($title) ?></h2><p><?= e($body) ?></p></article>
  <?php endforeach; ?>
</div>
<p class="small">If you are unsure about a medicine, <a href="<?= url('/contact.php') ?>">ask us</a> rather than guessing.</p>
<?php include __DIR__ . '/../app/footer.php'; ?>
