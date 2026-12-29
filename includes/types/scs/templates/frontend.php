<?php
/** @var int   $id  @var array $s  @var array $flat  @var int $total */
$autoNext    = !empty($s['auto_next']);
$navPanel    = !empty($s['nav_panel']);
$allowNav    = $navPanel && !empty($s['allow_nav']);
$timer       = (int) $s['timer'];
$timerMode   = $s['timer_mode'];
$startScreen = !empty($s['start_screen']);
?>
<style>
    .wqe-scs{
        --wqe-line:    rgba(128,128,128,.45);
        --wqe-line-2:  rgba(128,128,128,.65);
        --wqe-soft:    rgba(128,128,128,.12);
        --wqe-soft-2:  rgba(128,128,128,.20);
        --wqe-acc:     #2563eb;
        --wqe-acc-2:   #3b82f6;
        --wqe-ok:      #16a34a;
        --wqe-ok-t:    #22c55e;
        --wqe-ok-bg:   rgba(22,163,74,.20);
        --wqe-err:     #dc2626;
        --wqe-err-t:   #ef4444;
        --wqe-err-bg:  rgba(220,38,38,.20);
        --wqe-warn:    #f59e0b;
        --wqe-warn-bg: rgba(245,158,11,.20);
    }
    .wqe-scs .wqe-scs-timer{font-weight:600;margin-bottom:.6rem;}
    .wqe-scs .wqe-scs-timer.is-warning{color:var(--wqe-err-t);}
    .wqe-scs .wqe-scs-dots{display:flex;flex-wrap:wrap;gap:.4rem;margin:0 0 .8rem;}
    .wqe-scs .wqe-scs-dots[hidden]{display:none;}
    .wqe-scs .wqe-scs-dot{
        min-width:34px;height:34px;padding:0 .5rem;border-radius:10px;
        border:1px solid var(--wqe-line);background:var(--wqe-soft);
        color:inherit;font:inherit;font-size:.9em;font-weight:600;cursor:pointer;
        transition:background .12s,border-color .12s;
    }
    .wqe-scs .wqe-scs-dots.is-static .wqe-scs-dot{cursor:default;}
    .wqe-scs .wqe-scs-dots:not(.is-static) .wqe-scs-dot:hover{border-color:var(--wqe-acc-2);}
    .wqe-scs .wqe-scs-dot.is-active{background:var(--wqe-acc);border-color:var(--wqe-acc);color:#fff;box-shadow:0 0 0 2px var(--wqe-acc);}
    .wqe-scs .wqe-scs-dot.is-correct{background:var(--wqe-ok);border-color:var(--wqe-ok);color:#fff;}
    .wqe-scs .wqe-scs-dot.is-wrong{background:var(--wqe-err);border-color:var(--wqe-err);color:#fff;}
    .wqe-scs .wqe-scs-progress{font-size:.85em;opacity:.7;margin-bottom:.4rem;}
    .wqe-scs .wqe-scs-nav{display:flex;gap:.5rem;margin-top:1rem;align-items:center;}
    .wqe-scs .wqe-scs-nav[hidden]{display:none;}
    .wqe-scs .wqe-scs-nav button{
        border:1px solid var(--wqe-line);background:var(--wqe-soft);color:inherit;
        border-radius:6px;padding:.5rem 1rem;cursor:pointer;font:inherit;
    }
    .wqe-scs .wqe-scs-nav button:hover:not(:disabled){background:var(--wqe-soft-2);}
    .wqe-scs .wqe-scs-nav button:disabled{opacity:.45;cursor:not-allowed;}
    .wqe-scs .wqe-scs-nav .wqe-scs-next{background:var(--wqe-acc);border-color:var(--wqe-acc);color:#fff;font-weight:600;}
    .wqe-scs .wqe-scs-nav .wqe-scs-next:hover:not(:disabled){background:#1d4ed8;border-color:#1d4ed8;}
    .wqe-scs .wqe-scs-nav .wqe-scs-next:disabled{background:var(--wqe-soft);border-color:var(--wqe-line);color:inherit;opacity:.45;}
    .wqe-scs .wqe-scs-start{border:1px solid var(--wqe-line);border-radius:10px;padding:1rem 1.2rem;margin:0 0 1rem;background:var(--wqe-soft);}
    .wqe-scs .wqe-scs-start[hidden]{display:none;}
    .wqe-scs .wqe-scs-start p{margin:0 0 .8rem;}
    .wqe-scs .wqe-scs-start-btn{padding:.6rem 1.2rem;border-radius:8px;border:1px solid var(--wqe-acc);background:var(--wqe-acc);color:#fff;font:inherit;font-weight:600;cursor:pointer;}
    .wqe-scs .wqe-scs-start-btn:hover{background:#1d4ed8;border-color:#1d4ed8;}
    .wqe-scs .wqe-scs-results{margin-top:1.2rem;border:1px solid var(--wqe-line);border-radius:10px;padding:1rem 1.2rem;background:var(--wqe-soft);}
    .wqe-scs .wqe-scs-results[hidden]{display:none;}
    .wqe-scs .wqe-scs-results h3{margin:0 0 .6rem;font-size:1.05em;}
    .wqe-scs .wqe-scs-results > div{margin:.25rem 0;}
    .wqe-scs .wqe-scs-res-feedback{margin-top:.7rem;padding:.6rem .8rem;border-radius:6px;border:1px solid var(--wqe-line);background:var(--wqe-soft-2);}
    .wqe-scs .wqe-scs-retry{margin-top:.9rem;padding:.55rem 1.1rem;border-radius:8px;border:1px solid var(--wqe-acc-2);background:var(--wqe-soft);color:inherit;font:inherit;cursor:pointer;}
    .wqe-scs .wqe-scs-retry:hover{background:var(--wqe-soft-2);}
    .wqe-scs .wqe-scs-pass{color:var(--wqe-ok-t);font-weight:600;}
    .wqe-scs .wqe-scs-fail{color:var(--wqe-err-t);font-weight:600;}
    .wqe-scs-item.is-locked .wqe-opt{cursor:default;}
    .wqe-scs-item .wqe-opt-wrap.is-correct .wqe-opt{border-color:var(--wqe-ok);background:var(--wqe-ok-bg);color:inherit;}
    .wqe-scs-item .wqe-opt-wrap.is-missed .wqe-opt{border-color:var(--wqe-warn);background:var(--wqe-warn-bg);color:inherit;}
    .wqe-scs-item .wqe-opt-wrap.is-wrong .wqe-opt{border-color:var(--wqe-err);background:var(--wqe-err-bg);color:inherit;}
    .wqe-scs .wqe-opt-feedback{color:inherit;}
    .wqe-scs-item .wqe-opt-wrap.is-chosen .wqe-opt{border-color:var(--wqe-acc);background:var(--wqe-soft-2);color:inherit;}
</style>

<div class="wqe-q wqe-scs"
     data-auto-next="<?php echo $autoNext ? '1' : '0'; ?>"
     data-nav-panel="<?php echo $navPanel ? '1' : '0'; ?>"
     data-allow-nav="<?php echo $allowNav ? '1' : '0'; ?>"
     data-show-progress="<?php echo $s['show_progress'] ? '1' : '0'; ?>"
     data-timer="<?php echo (int) $timer; ?>"
     data-timer-mode="<?php echo esc_attr($timerMode); ?>"
     data-start-screen="<?php echo $startScreen ? '1' : '0'; ?>"
     data-show-results="<?php echo $s['show_results'] ? '1' : '0'; ?>"
     data-allow-retry="<?php echo $s['allow_retry'] ? '1' : '0'; ?>">

<?php if ($timer > 0): ?>
    <div class="wqe-scs-timer" aria-live="polite">
        <?php echo $timerMode === 'question' ? 'Осталось на вопрос: ' : 'Осталось: '; ?><b><?php echo (int) $timer; ?></b> сек.
    </div>
<?php endif; ?>

<?php if ($navPanel): ?>
    <div class="wqe-scs-dots<?php echo $allowNav ? '' : ' is-static'; ?>" hidden aria-label="Навигация по вопросам">
        <?php foreach ($flat as $pos => $f): ?>
            <button type="button" class="wqe-scs-dot"
                    data-pos="<?php echo (int) $pos; ?>"
                    data-item="<?php echo esc_attr($f['key']); ?>"
                    aria-label="К вопросу <?php echo (int) $pos + 1; ?>"><?php echo (int) $pos + 1; ?></button>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($startScreen): ?>
    <div class="wqe-scs-start">
        <p>Тест начнётся после нажатия кнопки. Таймер запустится вместе с тестом.</p>
        <button type="button" class="wqe-scs-start-btn">Начать тест</button>
    </div>
<?php endif; ?>

<?php foreach ($flat as $pos => $f):
    $opts   = (array) ($f['it']['options'] ?? []);
    $oOrder = WQE_Type_SCS::orderFor($opts, $id . '|' . $f['key'], $s['shuffle_options']);
    $hide   = !($pos === 0 && !$startScreen);
?>
    <div class="wqe-scs-item" data-item="<?php echo esc_attr($f['key']); ?>" data-pos="<?php echo (int) $pos; ?>"<?php echo $hide ? ' style="display:none"' : ''; ?>>
        <?php if (!empty($s['show_progress'])): ?>
            <div class="wqe-scs-progress">Вопрос <?php echo $pos + 1; ?> из <?php echo (int) $total; ?></div>
        <?php endif; ?>
        <div class="wqe-scs-q"><?php echo wp_kses_post(wpautop((string) ($f['it']['question'] ?? ''))); ?></div>
        <div class="wqe-options" role="radiogroup">
        <?php foreach ($oOrder as $optIdx):
            $o = $opts[$optIdx] ?? []; ?>
            <div class="wqe-opt-wrap" data-opt="<?php echo (int) $optIdx; ?>">
                <label class="wqe-opt">
                    <input type="radio" name="wqe-<?php echo (int) $id; ?>-<?php echo esc_attr($f['key']); ?>" value="<?php echo (int) $optIdx; ?>">
                    <span><?php echo WQE_Type_SCS::optFor((string) ($o['text'] ?? '')); ?></span>
                </label>
                <div class="wqe-opt-feedback" data-for="<?php echo (int) $optIdx; ?>" hidden></div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!$autoNext): ?>
    <div class="wqe-scs-nav" hidden>
        <button type="button" class="wqe-scs-prev" disabled>Назад</button>
        <button type="button" class="wqe-scs-next" disabled>Далее</button>
    </div>
<?php endif; ?>

    <div class="wqe-scs-results" hidden></div>
</div>
