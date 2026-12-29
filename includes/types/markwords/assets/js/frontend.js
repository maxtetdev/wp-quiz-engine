// Базовая логика кликов. Основной REST-вызов, вероятно, уже обрабатывается глобальным скриптом плагина по классу .wqe-submit
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.wqe-markwords').forEach(container => {
        const words = container.querySelectorAll('.wqe-word');
        const selected = new Set();

        words.forEach(word => {
            word.addEventListener('click', function() {
                const idx = this.getAttribute('data-i');
                if (selected.has(idx)) {
                    selected.delete(idx);
                    this.setAttribute('aria-pressed', 'false');
                    this.classList.remove('is-selected');
                } else {
                    selected.add(idx);
                    this.setAttribute('aria-pressed', 'true');
                    this.classList.add('is-selected');
                }
            });
        });
    });
});
