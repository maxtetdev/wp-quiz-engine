<?php
/** Опциональный интерфейс: тип имеет GUI-форму в админке */
interface WQE_Form_Type {
    public function form_html(array $data, int $id): string;
    public function form_parse(array $request): ?array; // [] из $_POST -> данные JSON, либо null
}
