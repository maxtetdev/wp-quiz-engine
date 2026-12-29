<?php
/** @var int          $id
 *  @var array        $s
 *  @var array        $groups
 *  @var int          $attempts
 *  @var bool         $highlight
 *  @var string       $fbOk
 *  @var string       $fbFail
 *  @var WQE_Type_SCS $self
 */
$perSet = ($s['points_mode'] === 'per_set');
$groups = is_array($groups ?? null) ? $groups : [];
?>
<style>
    .wqe-form-scs .wqe-form-box { border:1px solid #e3e6ec; border-radius:8px; padding:.9rem 1rem; margin:1rem 0; }
    .wqe-form-scs .wqe-form-row { display:flex; gap:1.2rem; flex-wrap:wrap; margin:.5rem 0; }
    .wqe-form-scs .wqe-form-row label { display:flex; flex-direction:column; gap:.25rem; font-size:.95em; }
    .wqe-form-scs .wqe-form-row input[type="number"] { width:8em; }
    .wqe-form-scs .wqe-form-row input[type="number"]:disabled { opacity:.55; }
    .wqe-form-scs .wqe-form-hint { font-size:.9em; opacity:.75; margin:.4rem 0 0; }
    .wqe-form-scs .wqe-form-check { display:flex; align-items:center; gap:.35rem; }
    .wqe-form-scs .wqe-form-check.is-disabled { opacity:.55; }

    .wqe-form-scs .wqe-scs-group{
        border:1px solid #ccd0d4;border-radius:10px;padding:.8rem;margin:0 0 1rem;
        background:rgba(0,0,0,.015);
    }
    .wqe-form-scs .wqe-scs-group-head{
        display:flex;gap:.5rem;align-items:center;margin:0 0 .7rem;flex-wrap:wrap;
    }
    .wqe-form-scs .wqe-scs-group-title{
        flex:1 1 220px;font-weight:600;min-width:180px;
    }
    .wqe-form-scs .wqe-scs-group-count{font-size:.85em;opacity:.65;white-space:nowrap;}
    .wqe-form-scs .wqe-scs-group-pick{
        display:flex;align-items:center;gap:.35rem;font-size:.9em;white-space:nowrap;
    }
    .wqe-form-scs .wqe-scs-group-pick input{width:5em;}

    .wqe-form-scs .wqe-scs-row { border:1px solid #e3e6ec; border-radius:8px; padding:.7rem; margin-bottom:.7rem; background:#fff; }
    .wqe-form-scs .wqe-scs-row.is-collapsed .wqe-scs-body { display:none; }
    .wqe-form-scs .wqe-scs-row.is-collapsed .wqe-scs-head { margin-bottom:0; }
    .wqe-form-scs .wqe-scs-head { display:flex; gap:.5rem; align-items:center; margin-bottom:.5rem; flex-wrap:wrap; }
    .wqe-form-scs .wqe-scs-collapse { padding:0 .45rem; line-height:1.6; }
    .wqe-form-scs .wqe-scs-collapse .wqe-scs-icon { display:inline-block; transition:transform .15s; }
    .wqe-form-scs .wqe-scs-row.is-collapsed .wqe-scs-icon { transform:rotate(-90deg); }
    .wqe-form-scs .wqe-scs-snippet { display:none; color:#50575e; font-size:.85em;
        max-width:360px; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
    .wqe-form-scs .wqe-scs-row.is-collapsed .wqe-scs-snippet { display:inline-block; }
    .wqe-form-scs .wqe-scs-toolbar { display:flex; gap:.4rem; margin:0 0 .6rem; flex-wrap:wrap; }
    .wqe-form-scs .wqe-scs-opt { display:flex; gap:.4rem; margin:.4rem 0; align-items:flex-start; }
    .wqe-form-scs .wqe-scs-opt > input[type="radio"] { margin-top:.55rem; }
    .wqe-form-scs .wqe-scs-opt textarea { flex:1 1 40%; min-height:2.4em; font-family:inherit; }
    .wqe-form-scs .wqe-scs-opt .wqe-scs-fb { flex:1 1 30%; font-size:.9em; }
    .wqe-form-scs .wqe-scs-opt .wqe-scs-media,
    .wqe-form-scs .wqe-scs-opt .wqe-scs-formula { padding:0 .5rem; height:2.4em; }
</style>

<div class="wqe-form-scs" data-post="<?php echo (int) $id; ?>">
    <div class="wqe-form-box">
        <p><strong>Параметры набора</strong></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[shuffle_questions]" value="1" <?php checked($s['shuffle_questions']); ?>>
            Перемешивать вопросы</label></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[shuffle_options]" value="1" <?php checked($s['shuffle_options']); ?>>
            Перемешивать варианты ответов</label></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[auto_next]" value="1" <?php checked($s['auto_next']); ?>>
            Автоматический переход к следующему вопросу после ответа</label></p>
        <p class="wqe-form-hint">Проверка выполняется сразу после выбора варианта. Вопросы всегда показываются по одному.</p>

        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[nav_panel]" value="1" data-wqe-nav-panel <?php checked($s['nav_panel']); ?>>
            Включить панель навигации</label></p>
        <p class="wqe-form-hint">Панель с номерами вопросов сверху. При включении отключается режим «Вопрос X из Y».</p>

        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[allow_nav]" value="1" data-wqe-allow-nav <?php checked($s['allow_nav']); ?>>
            Разрешить навигацию по вопросам</label></p>
            <span class="wqe-form-hint">Недоступно при таймере на каждый вопрос: переключение сбрасывало бы время.</span>
        <p class="wqe-form-hint">Доступно только при включённой панели навигации и выключенном автопереходе.</p>

        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[show_progress]" value="1" data-wqe-progress <?php checked($s['show_progress']); ?>>
            Показывать прогресс «Вопрос X из Y»</label></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[highlight]" value="1" <?php checked($highlight); ?>>
            Подсвечивать правильные ответы ученику</label></p>
    </div>

    <div class="wqe-form-box">
        <p><strong>Оценивание</strong></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[points_per_set]" value="1" <?php checked($perSet); ?>>
            Давать 1 балл за весь набор</label></p>
        <div class="wqe-form-row">
            <label>Баллов за вопрос
                <input type="number" min="1" step="1" name="wqe_form[points]" value="<?php echo (int) $s['points']; ?>" <?php echo $perSet ? 'disabled' : ''; ?>></label>
            <label>Проходной балл (%)
                <input type="number" min="0" max="100" step="1" name="wqe_form[pass_percent]" value="<?php echo (int) $s['pass_percent']; ?>"></label>
            <label>Максимум попыток
                <input type="number" min="0" step="1" name="wqe_form[attempts]" value="<?php echo (int) $attempts; ?>"></label>
        </div>
        <p class="wqe-form-hint">Если вопросов 10 и проходной балл 80%, тест считается пройденным при 8 и более верных ответах.</p>
        <p class="wqe-form-hint">«1 балл за весь набор»: баллы за вопрос не настраиваются. Тест пройден — 1 балл, не пройден — 0 баллов.</p>
    </div>

    <div class="wqe-form-box">
        <p><label style="display:flex;align-items:center;gap:.35rem">
            <input type="checkbox" name="wqe_form[timer_enabled]" value="1" <?php checked(!empty($s['timer'])); ?>>
            Включить таймер</label></p>
        <div class="wqe-form-row" data-timer-fields>
            <label>Таймер (сек)
                <input type="number" min="1" step="1" name="wqe_form[timer]" value="<?php echo (int) $s['timer']; ?>"></label>
            <label>Таймер считает
                <select name="wqe_form[timer_mode]">
                    <option value="set" <?php selected($s['timer_mode'], 'set'); ?>>На весь набор</option>
                    <option value="question" <?php selected($s['timer_mode'], 'question'); ?>>На каждый вопрос</option>
                </select></label>
        </div>
    </div>

    <div class="wqe-form-box">
        <p><strong>Результаты</strong></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[show_results]" value="1" <?php checked($s['show_results']); ?>>
            Показывать блок результатов после завершения</label></p>
        <p><label class="wqe-form-check">
            <input type="checkbox" name="wqe_form[allow_retry]" value="1" <?php checked($s['allow_retry']); ?>>
            Разрешать «Пройти заново» (в пределах лимита попыток)</label></p>
    </div>

    <div class="wqe-scs-toolbar">
        <button type="button" class="button wqe-scs-collapse-all" data-mode="collapse">Свернуть все</button>
        <button type="button" class="button wqe-scs-collapse-all" data-mode="expand">Развернуть все</button>
    </div>

    <div id="wqe-scs-groups" data-post="<?php echo (int) $id; ?>">
    <?php foreach ($groups as $g => $grp):
        $gItems = (is_array($grp) && is_array($grp['items'] ?? null)) ? $grp['items'] : [];
        $gTitle = is_array($grp) ? (string) ($grp['title'] ?? '') : '';
        $gPick  = is_array($grp) ? (int) ($grp['pick'] ?? 0) : 0;
        $gEnabled = is_array($grp) ? (array_key_exists('enabled', $grp) ? !empty($grp['enabled']) : true) : true;
    ?>
        <div class="wqe-scs-group" data-g="<?php echo (int) $g; ?>">
            <div class="wqe-scs-group-head">
                <input type="text" class="wqe-scs-group-title"
                       name="wqe_form[groups][<?php echo (int) $g; ?>][title]"
                       value="<?php echo esc_attr($gTitle); ?>"
                       placeholder="Название группы (необязательно)">
                <label class="wqe-form-check" title="Снимайте, чтобы вопросы группы не выводились">
                    <input type="hidden" name="wqe_form[groups][<?php echo (int) $g; ?>][enabled]" value="0">
                    <input type="checkbox" class="wqe-scs-group-enabled"
                           name="wqe_form[groups][<?php echo (int) $g; ?>][enabled]" value="1" <?php checked($gEnabled); ?>>
                    Выводить
                </label>
                <label class="wqe-scs-group-pick" title="Сколько вопросов выдавать из этой группы (0 — все)">
                    Показывать вопросов:
                    <input type="number" min="0" step="1"
                           class="wqe-scs-group-pick-input"
                           name="wqe_form[groups][<?php echo (int) $g; ?>][pick]"
                           value="<?php echo (int) $gPick; ?>"
                           data-g="<?php echo (int) $g; ?>">
                </label>
                <span class="wqe-scs-group-count"><?php echo count($gItems); ?> вопр.</span>
                <button type="button" class="button wqe-scs-del-group" title="Удалить группу вместе с вопросами">Удалить группу</button>
            </div>
            <div class="wqe-scs-group-items">
            <?php foreach ($gItems as $i => $it): ?>
                <?php echo $self->item_block((int) $g, (int) $i, (array) $it, (int) $id); ?>
            <?php endforeach; ?>
            </div>
            <p style="margin:.2rem 0 0">
                <button type="button" class="button wqe-scs-add-item" data-g="<?php echo (int) $g; ?>">+ Вопрос в группу</button>
            </p>
        </div>
    <?php endforeach; ?>
    </div>
    <p><button type="button" class="button button-primary" id="wqe-scs-add-group">+ Добавить группу</button></p>

    <details class="wqe-form-box" open>
        <summary style="cursor:pointer;font-weight:600">Обратная связь</summary>
        <p><strong>Если тест пройден</strong></p>
        <textarea name="wqe_form[feedback][correct]" rows="2" style="width:100%"><?php echo esc_textarea($fbOk); ?></textarea>
        <p><strong>Если тест не пройден</strong></p>
        <textarea name="wqe_form[feedback][incorrect]" rows="2" style="width:100%"><?php echo esc_textarea($fbFail); ?></textarea>
    </details>
</div>
