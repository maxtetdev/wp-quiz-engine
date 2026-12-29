<?php /** @var int $id  @var string $question  @var bool|null $show_retry */ ?>
<div class="wqe-q"><?php echo $question; ?></div>
<div class="wqe-options" role="radiogroup">
    <div class="wqe-opt-wrap" data-opt="1">
        <label class="wqe-opt"><input type="radio" name="wqe-<?php echo (int) $id; ?>" value="1"><span>Верно</span></label>
        <div class="wqe-opt-feedback" data-for="1" hidden></div>
    </div>
    <div class="wqe-opt-wrap" data-opt="0">
        <label class="wqe-opt"><input type="radio" name="wqe-<?php echo (int) $id; ?>" value="0"><span>Неверно</span></label>
        <div class="wqe-opt-feedback" data-for="0" hidden></div>
    </div>
</div>

<div class="wqe-actions">
    <button type="button" class="wqe-submit" disabled>Проверить</button>
    <?php if ($show_retry ?? true): ?>
        <button type="button" class="wqe-retry" hidden>Повторить</button>
    <?php endif; ?>
</div>

<style>
.wqe .wqe-actions{display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;margin:.8rem 0;}
.wqe .wqe-submit,.wqe .wqe-retry{padding:.5rem 1.1rem;border-radius:8px;border:1px solid #2563eb;background:#2563eb;color:#fff;cursor:pointer;font:inherit;font-weight:600;}
.wqe .wqe-submit:hover:not(:disabled),.wqe .wqe-retry:hover{background:#1d4ed8;border-color:#1d4ed8;}
.wqe .wqe-submit:disabled{opacity:.5;cursor:not-allowed;}
</style>
