<?php /** @var int $id  @var string $question  @var array $options  @var array $order  @var bool $multi  @var WQE_Type_MCQ $self */ ?>
<style>
/* Кнопки */
.wqe .wqe-actions{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin:.8rem 0;}
.wqe .wqe-submit,
.wqe .wqe-retry{
    padding:.5rem 1.1rem;
    border-radius:8px;
    border:1px solid #2563eb;
    background:#2563eb;
    color:#fff;
    cursor:pointer;
    font:inherit;
    font-weight:600;
}
.wqe .wqe-submit:hover,
.wqe .wqe-retry:hover{background:#1d4ed8;border-color:#1d4ed8;}
.wqe .wqe-mcq-note{font-size:.9em;opacity:.8;}
.wqe .wqe-mcq-note.is-exhausted{opacity:1;color:#b32d2e;font-weight:600;}

/* Варианты ответа -- общая база, работает и в светлой, и в тёмной теме */
.wqe .wqe-opt-wrap{margin:0 0 .6rem;}
.wqe .wqe-opt{
    display:flex;gap:.6rem;align-items:flex-start;
    padding:.7rem .9rem;
    border:1px solid rgba(128,128,128,.45);
    border-radius:10px;
    background:rgba(128,128,128,.08);
    color:inherit;
    cursor:pointer;
    transition:background .12s,border-color .12s;
}
.wqe .wqe-opt:hover{border-color:rgba(128,128,128,.7);}
.wqe .wqe-opt input{flex:0 0 auto;margin-top:.2rem;}
.wqe .wqe-opt span{flex:1 1 auto;}

/* Подсветка после проверки -- полупрозрачные заливки, читаются в обеих темах */
.wqe .wqe-opt-wrap.is-correct .wqe-opt{border-color:#16a34a;background:rgba(22,163,74,.18);color:inherit;}
.wqe .wqe-opt-wrap.is-wrong   .wqe-opt{border-color:#dc2626;background:rgba(220,38,38,.18);color:inherit;}
.wqe .wqe-opt-wrap.is-missed  .wqe-opt{border-color:#d97706;background:rgba(245,158,11,.18);color:inherit;}
.wqe .wqe-opt-wrap.is-chosen  .wqe-opt{border-color:#2563eb;background:rgba(37,99,235,.18);color:inherit;}

/* Фидбэк варианта */
.wqe .wqe-opt-feedback{
    margin-top:.4rem;padding:.5rem .75rem;
    border-left:3px solid #2563eb;
    border-radius:6px;
    background:rgba(128,128,128,.12);
    color:inherit;
}

/* Заблокированные поля -- не гасим до нечитаемости */
.wqe .wqe-options input:disabled,
.wqe .wqe-options input:disabled + span{cursor:default;opacity:1;}
</style>

<div class="wqe-q"><?php echo $question; ?></div>
<div class="wqe-options" role="group">
<?php foreach ($order as $i): $o = $options[$i] ?? []; ?>
    <div class="wqe-opt-wrap" data-opt="<?php echo (int) $i; ?>">
        <label class="wqe-opt">
            <input type="<?php echo $multi ? 'checkbox' : 'radio'; ?>"
                   name="wqe-<?php echo (int) $id; ?>" value="<?php echo (int) $i; ?>">
            <span><?php echo $self->optFor((string) ($o['text'] ?? '')); ?></span>
        </label>
        <div class="wqe-opt-feedback" data-for="<?php echo (int) $i; ?>" hidden></div>
    </div>
<?php endforeach; ?>
</div>

<div class="wqe-actions">
    <button type="button" class="wqe-submit">Проверить</button>
    <button type="button" class="wqe-retry" hidden>Повторить</button>
    <span class="wqe-mcq-note" hidden></span>
</div>
