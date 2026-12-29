<?php
interface WQE_Activity_Type {
    public function slug(): string;
    public function label(): string;
    public function has_correct_answer(): bool;            // true => проверка на сервере
    public function render(array $data, int $id): string;  // публичный HTML, без ответов
    public function validate(array $data, array $response): array;
}