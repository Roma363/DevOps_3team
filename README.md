# SProject

## Склад

- `series-list/` плагін
- `series-darkblue/` тема
- `data/top100.csv` топ 100, не оф рейтинг

## Можливості

- Статуси: watching, watched, planned, dropped
- Улюблене (♥) та оцінка 1-10
- Публічні профілі з можливістю їх приховати
- Імпорт топу з CSV, постери та опис з TVmaze

## Шорткоди

- `[series_top]` сітка карток із фільтрами
- `[series_profile]` профіль користувача
- `[series_members]` список учасників

## Встановлення

1. Запакувати `series-list` у zip, `series-darkblue` у zip
2. WordPress -> Plugins -> Add New -> Upload, потім Appearance -> Themes -> Add New -> Upload -> Активувати обидва
3. Series -> CSV Import -> завантажте `data/top100.csv`
4. Series -> Posters -> підтягнути постери і дані 

## Вимоги

PHP 8.2, MySQL 8.4, WordPress 7.1.4.
(я ставив через local https://localwp.com/)


## Запуск через Docker

```bash
git clone https://github.com/sinxtyy/DevOps_3team.git
cd DevOps_3team
cp .env.example .env        # для тесту інфа однакова
docker compose up -d --build
docker compose --profile setup run --rm wpcli   # встановлення WP, активація плагіна й теми
```

Сайт: `http://localhost:8080` (порт задається змінною `WP_PORT` у `.env`).
Адмінка: `/wp-admin`, логін і пароль — `WP_ADMIN_USER` / `WP_ADMIN_PASSWORD` з `.env`.
### Наповнення даними
1. Адмін Панель → Series → CSV Import → завантажити `data/top100.csv`
2. Series → Posters → підтягнути постери й описи
### Корисні команди

```bash
docker compose ps          # стан контейнерів
docker compose logs -f     # логи
docker compose down        # зупинити 
docker compose down -v     # зупинити і видалити 
```
## Сервіси

| Сервіс       | Образ                               | Призначення                              |
| ------------ | ----------------------------------- | ---------------------------------------- |
| `db`         | `mysql:8.4`                         | база даних                               |
| `wordpress`  | збирається з `Dockerfile` (PHP 8.2) | сайт                                     |
| `wpcli`      | `wordpress:cli`                     | разова інсталяція WP (профіль `setup`)   |
| `phpmyadmin` | `phpmyadmin`                        | за бажанням, порт 8081 (профіль `tools`) |

## Джерела

https://www.tvmaze.com (CC BY-SA)
