<?php

// Русские сообщения для используемых правил (остальные — из fallback en)
return [
    'accepted' => 'Поле :attribute должно быть принято.',
    'after' => 'Поле :attribute должно быть датой после :date.',
    'array' => 'Поле :attribute содержит недопустимые данные.',
    'between' => [
        'numeric' => 'Поле :attribute должно быть от :min до :max.',
        'string' => 'Длина поля :attribute должна быть от :min до :max символов.',
        'array' => 'Нужно выбрать от :min до :max элементов.',
    ],
    'boolean' => 'Поле :attribute должно быть «да» или «нет».',
    'date' => 'Поле :attribute не является датой.',
    'date_format' => 'Поле :attribute не соответствует формату :format.',
    'distinct' => 'Значения не должны повторяться.',
    'exists' => 'Выбранное значение поля :attribute не существует.',
    'in' => 'Выбрано недопустимое значение поля :attribute.',
    'integer' => 'Поле :attribute должно быть целым числом.',
    'max' => [
        'numeric' => 'Поле :attribute не может быть больше :max.',
        'string' => 'Поле :attribute не может быть длиннее :max символов.',
        'array' => 'Можно выбрать не больше :max.',
    ],
    'min' => [
        'numeric' => 'Поле :attribute должно быть не меньше :min.',
        'string' => 'Поле :attribute должно быть не короче :min символов.',
        'array' => 'Нужно выбрать не меньше :min.',
    ],
    'required' => 'Поле :attribute обязательно.',
    'size' => [
        'string' => 'Поле :attribute должно быть длиной :size символов.',
    ],
    'string' => 'Поле :attribute должно быть строкой.',
    'unique' => 'Такое значение поля :attribute уже существует.',
    'attributes' => [],
];
