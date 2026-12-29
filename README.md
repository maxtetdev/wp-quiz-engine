# wp-quiz-engine
Конструктор тестов для WordPress
# WP Quiz Engine — документация

Версия плагина: **0.3.0**. Требуется PHP 7.4+.

Плагин регистрирует CPT `wqe_activity`, набор модульных типов упражнений и общий механизм проверки через REST. Типы добавляются автоматически: положил папку в `includes/types/<slug>/` — тип появился в списке «Добавить упражнение» без правок основного файла.

## Структура плагина

```
wqe-quiz-engine.php
includes/
  core/
    class-abstract-type.php
    class-registry.php
    class-cpt.php
    class-render.php
    class-rest.php
    class-assets.php
  interfaces/
    interface-wqe-type.php
    interface-wqe-form.php
  types/
    mcq/
    scs/
    truefalse/
    gapfill/
    dragwords/
```

`wqe-quiz-engine.php` отвечает только за константы, подключение ядра и инициализацию. В нём нет `wp_enqueue_*`, `filemtime` и ручной регистрации модульных типов.

## Ядро

| Файл | Ответственность |
| --- | --- |
| `class-registry.php` | Реестр типов и автоподключение модулей |
| `class-abstract-type.php` | Базовый тип: `template()`, `editor_field()`, `editor_html()`, `fnv1a()`, `order()`, `opt_text()` |
| `class-cpt.php` | CPT, таксономии, метабокс, сохранение |
| `class-render.php` | Вывод упражнения на фронте |
| `class-rest.php` | Эндпоинт проверки |
| `class-assets.php` | Единственное место `wp_enqueue_*`, версии по `filemtime` |

Интерфейсы:

- `WQE_Activity_Type` — `slug()`, `label()`, `has_correct_answer()`
- `WQE_Form_Type` — `form_html()`, `form_parse()`

## Модуль типа

Модуль — это папка:

```
includes/types/<slug>/
  class-type-<slug>.php
  templates/
    frontend.php
    admin-form.php
  assets/
    js/
      frontend.js
      admin.js
    css/
      frontend.css
      admin.css
```

`<slug>` совпадает с `slug()` и мета-ключом `wqe_type`.

Файл класса обязан возвращать инстанс в конце:

```php
return new WQE_Type_MyType();
```

Без `return` регистрация провалится молча.

## Контракт модуля

Обязательные публичные методы в классе типа:

- `slug(): string`
- `label(): string`
- `has_correct_answer(): bool`
- `dir(): string` — путь к папке модуля
- `url(): string` — URL папки модуля
- `assets(): array` — `['js' => [...], 'admin_js' => [...], 'css' => [...], 'admin_css' => [...]]`
- `render(array $data, int $id): string`

Если тип имеет админ-форму — дополнительно `form_html()` и `form_parse()`. Если есть проверка — `validate()`.

Метод, нужный шаблону, — `public` с комментарием `/** @used-by template */`. Внутри шаблона обращение к методам только через `$self->`.

Класс `wqe-submit` и блок `.wqe-feedback` в `frontend.php` обязательны.

`editor_field()` и `editor_html()` уже есть в `WQE_Abstract_Type` — не дублировать в модулях.

## Ассеты

Все `wp_enqueue_*` живут только в `WQE_Assets`. Он подключает:

- фронт: `js` и `css` всех типов при выводе шорткода;
- админку: `admin_js` и `admin_css` на странице редактирования `wqe_activity`.

Версии — `filemtime`, а не константа `WQE_VER`. В PHP-шаблонах нет `<style>` и `<script>`.

## Автоподключение

`WQE_Registry::autoload()` обходит `includes/types/*/class-type-*.php`, требует файл и регистрирует тип, если он реализует `WQE_Activity_Type`. Нарушение контракта ловится через `_doing_it_wrong()`.

## Алгоритм добавления нового типа

1. Создай папку `includes/types/<slug>/`.
2. Создай `class-type-<slug>.php` с обязательными методами и `return new ...`.
3. Создай `templates/frontend.php` и `templates/admin-form.php`.
4. Вынеси поведение в `assets/js/frontend.js` и `assets/js/admin.js`.
5. Вынеси стили в `assets/css/frontend.css` и `assets/css/admin.css`.
6. Укажи все файлы в `assets()`.
7. Проверь, что тип появился в реестре без правок `wqe-quiz-engine.php`.

## Чек-лист приёмки модуля

- [ ] `WQE_Registry::get('<slug>')` возвращает инстанс.
- [ ] Тип появляется в списке «Добавить упражнение» без правок основного файла.
- [ ] Метабокс показывает форму, не пустой белый блок.
- [ ] Сохранение не падает, `wqe_error=form` не появляется.
- [ ] После перезагрузки данные формы не теряются.
- [ ] Шорткод `[wqe id=N]` выводит блок.
- [ ] «Проверить» возвращает вердикт, REST-ответ без ошибок.
- [ ] Панель «Предпросмотр» показывает содержимое.
- [ ] Кнопки, зависящие от настроек, исчезают при выключении настройки.
- [ ] На фронте работают верный ответ, неверный ответ, повтор.

## Текущее состояние типов

| Тип | Статус |
| --- | --- |
| `mcq` | Модульный |
| `scs` | Модульный |
| `truefalse` | Модульный |
| `gapfill` | Модульный |
| `dragwords` | Модульный |
| `markwords` | Старый формат |
| `dialogcards` | Старый формат |
| `questionset` | Старый формат |

Старые типы можно переводить по алгоритму выше.

