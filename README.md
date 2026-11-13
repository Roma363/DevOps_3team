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

## Джерела

https://www.tvmaze.com (CC BY-SA)