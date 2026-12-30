# lrvl2

Практический проект на Laravel для освоения фреймворка и подготовки к поиску работы.

### Дла README.md
- Переносим **fakerphp/faker** в require намеренно. Это не случайная установка dev-пакета на сервере, а осознанная зависимость приложения, т.к. это DEMO
- - Docker Development: Redis, Queue Worker, Reverb, WebSocket.
- - Shared Hosting Production: MariaDB, файловый кеш, сессии, Livewire Batch Worker, Cron при необходимости.
- 

## О проекте

Учебный проект на Laravel.  
Цель — глубже разобраться в современных практиках Laravel, работать с популярными пакетами и создать структуру, близкую к реальным проектам.

## Использованные технологии

### Основное
- **Laravel 13.8**
- **PHP 8.3**
- **MySQL** (миграции + Eloquent)

### Админка и UI
- **FilamentPHP 4** — основная админ-панель
- **Tailwind CSS 4** + Vite
- **Bootstrap 5** + Bootstrap Icons (частично)

### Пакеты
- **spatie/laravel-permission** — управление ролями и правами
- **spatie/laravel-activitylog** — логирование действий пользователей
- **barryvdh/laravel-debugbar** — отладка
- **laravel/pint** — кодстайл

### Инструменты разработки
- **Docker** (работаю в контейнере из предыдущего репозитория [practice_docker](https://github.com/SY-Soft/practice_docker))
- **Vite** + Laravel Vite Plugin
- **Concurrently** — запуск dev-сервера + очередь + vite одновременно

## Что реализовано / изучается

- Полноценная установка Filament 4
- Настройка ролей и разрешений через Spatie Permission
- Activity Log (история изменений)
- Базовая структура моделей, ресурсов Filament, страниц
- Миграции, сиды, фабрики
- Настройка dev-окружения (одновременный запуск сервера, очереди, логов)

## Запуск проекта

```bash
composer install
cp .env.example .env
php artisan key:generate

# Или через скрипт
composer run setup
