# R29 — изображения профильных систем в карточках /shop

## Исправление
Карточки больше не подставляют фотографии интерьеров/категорий вместо фотографии профиля.
Приоритет изображения:
1. Проверенное изображение профильной системы по названию модели (`store_profile_image`).
2. Заполненное в админке изображение товара (`product_content.image_url`) как резерв.
3. Если оба источника отсутствуют — штатная иллюстрация/заглушка карточки; чужое сечение другой серии не подставляется.

Карточка товара `/product/...` использует тот же приоритет.

## Источники, подтверждённые в текущем архиве R28
- PROPLEX BASIS 58 — `https://okna-pro.com/image/proplex_basis58.jpg`
- PROPLEX HIT 70 — официальный технический разрез производителя: `https://www.proplex.ru/upload/webp/upload/medialibrary/a70/propleks-premium-1_070.webp`
- KBE Engine 58 — `https://okna-pro.com/image/kbe_engine58.jpg`
- KBE Master 70 — `https://okna-pro.com/image/kbe_master701.jpg`
- BRUSBOX AERO 60 — `https://okcomf.ru/image/cache/catalog/okna/brusbox/brusbox-aero-500x500.jpg`
- BRUSBOX SUPER AERO 70 — `https://okna-pro.com/image/brusbox_super_aero701.jpg`
- NOVOTEX TECHNO 58 — `https://okna-pro.com/image/novotex_techno58.jpg`
- REHAU BLITZ — `https://kupiokno.ru/uploads/ckeditor/pictures/16415/content_Kartinka_Rehau_blits.png`
- REHAU DELIGHT — `https://okna-pro.com/image/rehau_delight2.jpg`
- KÖMMERLING 76 — `https://www.fenetre24.com/fileadmin/images/fr/fenetre/Koemmerling/koemmerling-76-md-profile.jpg`

## Что не следует выдавать за точное фото серии
В прайс-листе также есть KNIPPING 58, PROPLEX HIT (теперь есть технический разрез), NOVOTEX TECHNO 70, KBE EXPERT 70, REHAU TERMO, GRAZIO, INTELIO, KÖMMERLING 70, DIAMAND 80 и другие варианты.
Для моделей, где в архиве не было проверенного изображения конкретной серии, не назначается изображение соседней/похожей серии. Для них требуется получить точный визуал у поставщика/производителя или заполнить `product_content.image_url` в админке.
REHAU технические материалы доступны на странице https://poz-sar.com/catalog/details/18/ (PDF-разрезы Thermo, Intelio, Grazio, Blitz New, Delight).
BRUSBOX AERO / SUPER AERO — официальные страницы производителя:
https://www.brusbox.ru/professionalam/products/profili-brusbox/brusbox-aero/
https://www.brusbox.ru/professionalam/products/profili-brusbox/profil-brusbox-super-aero/
PROPLEX BASIS / HIT — официальные страницы производителя:
https://www.proplex.ru/b2b/content/sistema_profiley_proplex_basis/
https://www.proplex.ru/b2b/content/sistema_profiley_proplex_hit/

## Примечание по правам
Изображения брендов и производителей остаются их материалами. Перед коммерческой публикацией нужно проверить условия использования или получить изображения у официального поставщика/производителя. Источники не означают автоматическое разрешение на коммерческое копирование.
